<?php

namespace App\Console\Commands;

use App\Models\SmsMessage;
use App\Models\Tenant;
use App\Services\ManagerNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendOwnerDailyReportsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inns:send-owner-daily-reports
        {--force : Send immediately regardless of 08:00 AM EAT schedule window}
        {--tenant= : Specific Tenant UUID}
        {--date= : Report date in Y-m-d (defaults to yesterday in Africa/Dar_es_Salaam)}
        {--billing=wallet_with_master_fallback : wallet_with_master_fallback, wallet_only, or master_only}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically generate and SMS daily executive reports to every active tenant owner at 08:00 AM EAT';

    public function handle(ManagerNotificationService $notificationService): int
    {
        $tz = 'Africa/Dar_es_Salaam';
        $nowEat = Carbon::now($tz);
        $force = (bool) $this->option('force');
        $tenantId = $this->option('tenant');
        $billingMode = (string) ($this->option('billing') ?: 'wallet_with_master_fallback');

        if (! in_array($billingMode, ['wallet_with_master_fallback', 'wallet_only', 'master_only'], true)) {
            $billingMode = 'wallet_with_master_fallback';
        }

        // Scheduled window: 08:00 to 08:15 EAT (handles 1-min or 5-min cPanel cron intervals safely)
        if (! $force) {
            $currentMinutes = ($nowEat->hour * 60) + $nowEat->minute;
            $targetMinutes = 8 * 60; // 08:00 AM EAT
            if ($currentMinutes < $targetMinutes || $currentMinutes > ($targetMinutes + 15)) {
                return Command::SUCCESS;
            }
        }

        $reportDate = $this->option('date')
            ? Carbon::parse((string) $this->option('date'), $tz)
            : $nowEat->copy()->subDay();
        $reportDateStr = $reportDate->toDateString();

        $this->info("Running 08:00 AM EAT Owner Daily Report dispatch for {$reportDateStr} (EAT now: {$nowEat->format('Y-m-d H:i')})...");

        $tenants = Tenant::where('is_active', true)
            ->when($tenantId, fn ($q) => $q->where('id', $tenantId))
            ->get();

        if ($tenants->isEmpty()) {
            $this->comment('No active tenants matched.');

            return Command::SUCCESS;
        }

        $sentTenants = 0;
        $skippedTenants = 0;
        $failedTenants = 0;

        foreach ($tenants as $tenant) {
            if (! $force) {
                $alreadySent = SmsMessage::where('tenant_id', $tenant->id)
                    ->where('context_type', 'owner_daily_report')
                    ->where('context_id', $reportDateStr)
                    ->whereIn('status', ['sent', 'delivered', 'queued'])
                    ->exists();

                if ($alreadySent) {
                    $skippedTenants++;
                    continue;
                }
            }

            $report = $notificationService->buildOwnerDailySmsReport($tenant, null, $reportDate);
            $phones = $report['owner']['phones'] ?? [];

            if (empty($phones)) {
                $this->warn("Skipped [{$tenant->name}]: No owner phone number configured.");
                $skippedTenants++;
                continue;
            }

            $result = $notificationService->dispatchOwnerReportSms(
                tenant: $tenant,
                message: $report['sms_text'],
                phones: $phones,
                sentByUserId: null,
                billingMode: $billingMode,
                contextType: 'owner_daily_report',
                reportDateStr: $reportDateStr
            );

            if ($result['success']) {
                $sentTenants++;
                $this->info("Sent report SMS for [{$tenant->name}] to ".implode(', ', $phones)." ({$result['billing_used']}).");
            } else {
                $failedTenants++;
                $this->warn("Failed [{$tenant->name}]: ".implode('; ', $result['errors'] ?? ['Unknown error']));
            }
        }

        $this->info("Owner daily reports finished. Sent: {$sentTenants}, Skipped: {$skippedTenants}, Failed: {$failedTenants}.");

        return Command::SUCCESS;
    }
}
