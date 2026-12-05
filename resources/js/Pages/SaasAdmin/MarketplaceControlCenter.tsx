import React, { useState } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { safeRoute } from '@/Utils/safeRoute';
import { 
    Building2, 
    Globe, 
    DollarSign, 
    CheckCircle2, 
    XCircle, 
    AlertCircle, 
    Clock, 
    ShieldCheck, 
    Users, 
    Calendar, 
    FileText, 
    Percent, 
    CreditCard, 
    RotateCcw, 
    TrendingUp, 
    Check, 
    X,
    Eye,
    Plus,
    Image,
    Upload,
    Trash2,
    Edit3,
    MapPin,
    Sparkles
} from 'lucide-react';

interface Props extends PageProps {
    kpis: {
        published_properties: number;
        pending_approvals: number;
        total_bookings: number;
        confirmed_bookings: number;
        pending_payments: number;
        cancelled_bookings: number;
        gross_booking_value_minor: number;
        commission_earned_minor: number;
        commission_pending_minor: number;
        tenant_payable_minor: number;
        refund_totals_minor: number;
    };
    pendingListings: any[];
    allListings: any;
    globalReservations: any;
    commissionRules: any[];
    webhookEvents: any[];
    payoutRequests: any[];
    refunds: any[];
    customers: any;
    auditLogs: any[];
    topProperties: any[];
    allTenants: any[];
    destinations?: any[];
}

export default function MarketplaceControlCenter({
    auth,
    kpis,
    pendingListings,
    allListings,
    globalReservations,
    commissionRules,
    webhookEvents,
    payoutRequests,
    refunds,
    customers,
    auditLogs,
    topProperties,
    allTenants,
    destinations = [],
}: Props) {
    const [activeSection, setActiveSection] = useState<
        'approvals' | 'reservations' | 'commissions' | 'payouts' | 'reconciliation' | 'audits' | 'destinations'
    >('approvals');

    const [ruleModalOpen, setRuleModalOpen] = useState(false);
    const [selectedReservation, setSelectedReservation] = useState<any>(null);

    // Destination CMS Modal & Form State
    const [destModalOpen, setDestModalOpen] = useState(false);
    const [editingDest, setEditingDest] = useState<any | null>(null);
    const [coverPreview, setCoverPreview] = useState<string | null>(null);

    const { data: destData, setData: setDestData, post: postDest, processing: savingDest, reset: resetDest } = useForm<{
        name: string;
        slug: string;
        tagline: string;
        description: string;
        category: string;
        cover_image: File | null;
        cover_image_url: string;
        focal_point: string;
        is_featured: boolean;
        is_active: boolean;
        display_order: number;
        remove_cover_image: boolean;
    }>({
        name: '',
        slug: '',
        tagline: '',
        description: '',
        category: 'Beach',
        cover_image: null,
        cover_image_url: '',
        focal_point: 'center',
        is_featured: true,
        is_active: true,
        display_order: 1,
        remove_cover_image: false,
    });

    const openCreateDestModal = () => {
        setEditingDest(null);
        setCoverPreview(null);
        resetDest();
        setDestData({
            name: '',
            slug: '',
            tagline: '',
            description: '',
            category: 'Beach',
            cover_image: null,
            cover_image_url: '',
            focal_point: 'center',
            is_featured: true,
            is_active: true,
            display_order: (destinations.length || 0) + 1,
            remove_cover_image: false,
        });
        setDestModalOpen(true);
    };

    const openEditDestModal = (dest: any) => {
        setEditingDest(dest);
        setCoverPreview(dest.cover_image_url || dest.cover_image || null);
        setDestData({
            name: dest.name || '',
            slug: dest.slug || '',
            tagline: dest.tagline || '',
            description: dest.description || '',
            category: dest.category || 'General',
            cover_image: null,
            cover_image_url: dest.cover_image && dest.cover_image.startsWith('http') ? dest.cover_image : '',
            focal_point: dest.focal_point || 'center',
            is_featured: Boolean(dest.is_featured),
            is_active: Boolean(dest.is_active),
            display_order: Number(dest.display_order || 1),
            remove_cover_image: false,
        });
        setDestModalOpen(true);
    };

    const handleCoverImageChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (file) {
            setDestData('cover_image', file);
            setCoverPreview(URL.createObjectURL(file));
        }
    };

    const submitDestination = (e: React.FormEvent) => {
        e.preventDefault();
        if (editingDest) {
            postDest(safeRoute('saas-admin.marketplace.destinations.update', { id: editingDest.id }, `/saas-admin/marketplace/destinations/${editingDest.id}`), {
                forceFormData: true,
                onSuccess: () => {
                    setDestModalOpen(false);
                    resetDest();
                },
            });
        } else {
            postDest(safeRoute('saas-admin.marketplace.destinations.store', undefined, '/saas-admin/marketplace/destinations'), {
                forceFormData: true,
                onSuccess: () => {
                    setDestModalOpen(false);
                    resetDest();
                },
            });
        }
    };

    const handleDeleteDest = (dest: any) => {
        if (!confirm(`Are you sure you want to permanently delete destination "${dest.name}" and its uploaded assets?`)) return;
        router.delete(safeRoute('saas-admin.marketplace.destinations.destroy', { id: dest.id }, `/saas-admin/marketplace/destinations/${dest.id}`));
    };

    const handleToggleDest = (dest: any, field: 'is_active' | 'is_featured') => {
        router.post(safeRoute('saas-admin.marketplace.destinations.toggle', { id: dest.id }, `/saas-admin/marketplace/destinations/${dest.id}/toggle`), { field });
    };

    // Rule Creation Form
    const { data: ruleData, setData: setRuleData, post: postRule, processing: savingRule, reset: resetRule } = useForm({
        scope: 'global',
        tenant_id: '',
        commission_type: 'percentage',
        rate: 10.00,
        effective_from: new Date().toISOString().split('T')[0],
        effective_to: '',
        promo_name: '',
    });

    const submitRule = (e: React.FormEvent) => {
        e.preventDefault();
        postRule(safeRoute('saas-admin.marketplace.commission-rules.store', undefined, '/saas-admin/marketplace/commission-rules'), {
            onSuccess: () => {
                setRuleModalOpen(false);
                resetRule();
            },
        });
    };

    const handleApproval = (listingId: string, action: 'approve' | 'reject') => {
        const reason = action === 'reject' ? prompt('Enter rejection reason:') : null;
        if (action === 'reject' && !reason) return;

        router.post(safeRoute('saas-admin.marketplace.listings.approve', { id: listingId }, `/saas-admin/marketplace/listings/${listingId}/approve`), {
            action,
            reason,
        });
    };

    const handlePayoutApproval = (payoutId: string) => {
        if (!confirm('Are you sure you want to approve and record disbursement for this payout?')) return;
        router.post(safeRoute('saas-admin.marketplace.payouts.approve', { id: payoutId }, `/saas-admin/marketplace/payouts/${payoutId}/approve`));
    };

    const handleRefund = (resId: string) => {
        const reason = prompt('Enter reason for administrative refund:');
        if (!reason) return;
        router.post(safeRoute('saas-admin.marketplace.reservations.refund', { id: resId }, `/saas-admin/marketplace/reservations/${resId}/refund`), { reason });
    };

    return (
        <AuthenticatedLayout>
            <Head title="Haula Marketplace Control Center | SaaS Super Admin" />

            <div className="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">
                {/* Header */}
                <div className="bg-slate-900 text-white rounded-3xl p-6 sm:p-8 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-6 border border-slate-800">
                    <div>
                        <div className="flex items-center gap-2 mb-2">
                            <span className="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                Haula Enterprises Control Center
                            </span>
                            <span className="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                                Super Admin Global Ecosystem
                            </span>
                        </div>
                        <h1 className="text-2xl sm:text-3xl font-black tracking-tight">Marketplace & Commission Administration</h1>
                        <p className="text-xs sm:text-sm text-slate-400 mt-1">
                            Central oversight for multi-tenant hotel publishing, marketplace reservations, split settlements and gateway transactions.
                        </p>
                    </div>

                    <div className="flex items-center gap-3">
                        <button 
                            onClick={() => setRuleModalOpen(true)}
                            className="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs transition flex items-center gap-1.5 shadow-md shadow-indigo-900/40"
                        >
                            <Plus className="w-3.5 h-3.5" />
                            <span>Configure Commission Rule</span>
                        </button>
                    </div>
                </div>

                {/* Global KPI Metrics */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span className="text-[11px] font-bold uppercase text-slate-400 block tracking-wider">Gross Booking Value</span>
                        <div className="text-xl font-black text-slate-900 mt-1">
                            TZS {Number(kpis.gross_booking_value_minor / 100).toLocaleString()}
                        </div>
                        <span className="text-[11px] text-slate-500 block mt-1">{kpis.confirmed_bookings} Confirmed Bookings</span>
                    </div>

                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span className="text-[11px] font-bold uppercase text-slate-400 block tracking-wider">Haula Commission Earned</span>
                        <div className="text-xl font-black text-emerald-600 mt-1">
                            TZS {Number(kpis.commission_earned_minor / 100).toLocaleString()}
                        </div>
                        <span className="text-[11px] text-slate-500 block mt-1">Net platform earnings</span>
                    </div>

                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span className="text-[11px] font-bold uppercase text-slate-400 block tracking-wider">Tenant Payable Balance</span>
                        <div className="text-xl font-black text-indigo-600 mt-1">
                            TZS {Number(kpis.tenant_payable_minor / 100).toLocaleString()}
                        </div>
                        <span className="text-[11px] text-slate-500 block mt-1">Total across all tenants</span>
                    </div>

                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span className="text-[11px] font-bold uppercase text-slate-400 block tracking-wider">Published Properties</span>
                        <div className="text-xl font-black text-slate-900 mt-1">
                            {kpis.published_properties}
                        </div>
                        <span className="text-[11px] text-amber-600 font-bold block mt-1">{kpis.pending_approvals} Pending Review</span>
                    </div>

                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span className="text-[11px] font-bold uppercase text-slate-400 block tracking-wider">Refunds Reversal</span>
                        <div className="text-xl font-black text-rose-600 mt-1">
                            TZS {Number(kpis.refund_totals_minor / 100).toLocaleString()}
                        </div>
                        <span className="text-[11px] text-slate-500 block mt-1">{kpis.cancelled_bookings} Cancelled</span>
                    </div>
                </div>

                {/* Section Navigation Tabs */}
                <div className="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-2">
                    {[
                        { id: 'approvals', title: `Property Approvals (${pendingListings.length})` },
                        { id: 'reservations', title: 'Global Reservation Monitoring' },
                        { id: 'commissions', title: 'Commission Rules' },
                        { id: 'payouts', title: `Tenant Payouts (${payoutRequests.filter(p => p.status === 'pending').length})` },
                        { id: 'reconciliation', title: 'Payment Webhook Reconciliation' },
                        { id: 'destinations', title: `Destination Visual CMS (${destinations.length})` },
                        { id: 'audits', title: 'Marketplace Audit Trail' },
                    ].map((tab) => (
                        <button
                            key={tab.id}
                            onClick={() => setActiveSection(tab.id as any)}
                            className={`px-4 py-2 text-xs font-bold rounded-xl transition ${
                                activeSection === tab.id
                                    ? 'bg-slate-900 text-white shadow-sm'
                                    : 'text-slate-600 hover:bg-slate-100'
                            }`}
                        >
                            {tab.title}
                        </button>
                    ))}
                </div>

                {/* SECTION A: PROPERTY APPROVAL */}
                {activeSection === 'approvals' && (
                    <div className="space-y-4">
                        <div className="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
                            <h3 className="font-bold text-base text-slate-900 mb-2">Pending Marketplace Property Approvals</h3>
                            <p className="text-xs text-slate-500 mb-4">
                                Every hotel listing submitted by a tenant must be vetted and approved before exposure on the public marketplace.
                            </p>

                            {pendingListings.length === 0 ? (
                                <p className="text-xs text-slate-400 py-6 italic text-center">No pending property submissions to review.</p>
                            ) : (
                                <div className="space-y-3">
                                    {pendingListings.map((listing) => (
                                        <div key={listing.id} className="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 text-xs">
                                            <div>
                                                <div className="flex items-center gap-2">
                                                    <h4 className="font-bold text-sm text-slate-900">{listing.title}</h4>
                                                    <span className="bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded uppercase text-[10px]">
                                                        {listing.property_category}
                                                    </span>
                                                </div>
                                                <span className="text-slate-500 block mt-1">Tenant: <strong>{listing.property?.tenant?.name}</strong> • Destination: {listing.destination}</span>
                                                <p className="text-slate-600 line-clamp-1 mt-1">{listing.headline || listing.description}</p>
                                            </div>

                                            <div className="flex items-center gap-2">
                                                <button 
                                                    onClick={() => handleApproval(listing.id, 'approve')}
                                                    className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition shadow-sm"
                                                >
                                                    Approve & Publish
                                                </button>
                                                <button 
                                                    onClick={() => handleApproval(listing.id, 'reject')}
                                                    className="px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold rounded-xl text-xs transition"
                                                >
                                                    Reject
                                                </button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                )}

                {/* SECTION C: GLOBAL RESERVATION MONITORING */}
                {activeSection === 'reservations' && (
                    <div className="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                        <div className="flex justify-between items-center">
                            <div>
                                <h3 className="font-bold text-base text-slate-900">Global Marketplace Reservations</h3>
                                <p className="text-xs text-slate-500">Live multi-tenant marketplace bookings with drilldown financial transaction inspection</p>
                            </div>
                        </div>

                        <div className="border border-slate-200 rounded-2xl overflow-hidden">
                            <table className="w-full text-left text-xs">
                                <thead className="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="p-3">Ref No</th>
                                        <th className="p-3">Tenant / Hotel</th>
                                        <th className="p-3">Guest</th>
                                        <th className="p-3">Dates</th>
                                        <th className="p-3">Gross Value</th>
                                        <th className="p-3">Haula Commission</th>
                                        <th className="p-3">Status</th>
                                        <th className="p-3 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {globalReservations.data?.map((res: any) => (
                                        <tr key={res.id}>
                                            <td className="p-3 font-mono font-bold text-indigo-600">{res.ref_no}</td>
                                            <td className="p-3">
                                                <span className="font-bold text-slate-900 block">{res.property?.name}</span>
                                                <span className="text-[10px] text-slate-400">{res.property?.tenant?.name}</span>
                                            </td>
                                            <td className="p-3 text-slate-700">{res.guest?.first_name} {res.guest?.last_name}</td>
                                            <td className="p-3 text-slate-600">{res.check_in} to {res.check_out}</td>
                                            <td className="p-3 font-bold text-slate-900">TZS {Number(res.total_minor / 100).toLocaleString()}</td>
                                            <td className="p-3 font-bold text-emerald-600">
                                                {res.commission ? `TZS ${Number(res.commission.commission_amount_minor / 100).toLocaleString()}` : 'N/A'}
                                            </td>
                                            <td className="p-3">
                                                <span className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase ${
                                                    res.status === 'confirmed' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'
                                                }`}>
                                                    {res.status}
                                                </span>
                                            </td>
                                            <td className="p-3 text-right">
                                                {res.status === 'confirmed' && (
                                                    <button 
                                                        onClick={() => handleRefund(res.id)}
                                                        className="px-2.5 py-1 text-[11px] font-bold text-rose-600 hover:bg-rose-50 rounded-lg transition"
                                                    >
                                                        Refund
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {/* SECTION D: COMMISSION CONFIGURATION */}
                {activeSection === 'commissions' && (
                    <div className="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                        <div className="flex justify-between items-center">
                            <div>
                                <h3 className="font-bold text-base text-slate-900">Configured Commission Rules</h3>
                                <p className="text-xs text-slate-500">Haula commission tiers (Global, Tenant-specific, and Property-specific)</p>
                            </div>
                            <button 
                                onClick={() => setRuleModalOpen(true)}
                                className="px-3.5 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold"
                            >
                                Add Rule
                            </button>
                        </div>

                        <div className="border border-slate-200 rounded-2xl overflow-hidden">
                            <table className="w-full text-left text-xs">
                                <thead className="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="p-3">Scope</th>
                                        <th className="p-3">Target Entity</th>
                                        <th className="p-3">Type</th>
                                        <th className="p-3">Commission Rate</th>
                                        <th className="p-3">Effective Range</th>
                                        <th className="p-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {commissionRules.map((r) => (
                                        <tr key={r.id}>
                                            <td className="p-3 font-bold uppercase text-slate-900">{r.scope}</td>
                                            <td className="p-3 text-slate-700">{r.tenant?.name || r.property?.name || 'All Platform Tenants (Global Default)'}</td>
                                            <td className="p-3 uppercase">{r.commission_type}</td>
                                            <td className="p-3 font-black text-indigo-600">{r.rate}%</td>
                                            <td className="p-3 text-slate-500">{r.effective_from} {r.effective_to ? `to ${r.effective_to}` : '(Indefinite)'}</td>
                                            <td className="p-3">
                                                <span className="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">
                                                    Active
                                                </span>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {/* SECTION F: TENANT PAYOUTS */}
                {activeSection === 'payouts' && (
                    <div className="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                        <h3 className="font-bold text-base text-slate-900">Tenant Settlement Payout Disbursements</h3>
                        <div className="border border-slate-200 rounded-2xl overflow-hidden">
                            <table className="w-full text-left text-xs">
                                <thead className="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="p-3">Reference</th>
                                        <th className="p-3">Tenant</th>
                                        <th className="p-3">Amount</th>
                                        <th className="p-3">Method</th>
                                        <th className="p-3">Recipient Details</th>
                                        <th className="p-3">Status</th>
                                        <th className="p-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {payoutRequests.map((p) => (
                                        <tr key={p.id}>
                                            <td className="p-3 font-mono font-bold text-indigo-600">{p.payout_reference}</td>
                                            <td className="p-3 font-bold text-slate-800">{p.tenant?.name}</td>
                                            <td className="p-3 font-black text-slate-900">TZS {Number(p.amount_minor / 100).toLocaleString()}</td>
                                            <td className="p-3 uppercase font-semibold">{p.payout_method}</td>
                                            <td className="p-3 text-slate-600">
                                                {p.recipient_details?.account_name} ({p.recipient_details?.account_number})
                                            </td>
                                            <td className="p-3">
                                                <span className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase ${
                                                    p.status === 'processed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'
                                                }`}>
                                                    {p.status}
                                                </span>
                                            </td>
                                            <td className="p-3 text-right">
                                                {p.status === 'pending' && (
                                                    <button 
                                                        onClick={() => handlePayoutApproval(p.id)}
                                                        className="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition"
                                                    >
                                                        Approve & Disburse
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {/* SECTION E: WEBHOOK RECONCILIATION */}
                {activeSection === 'reconciliation' && (
                    <div className="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                        <h3 className="font-bold text-base text-slate-900">Payment Gateway Webhook Events</h3>
                        <p className="text-xs text-slate-500">Audit trail of verified incoming webhooks and idempotency checks</p>

                        <div className="border border-slate-200 rounded-2xl overflow-hidden">
                            <table className="w-full text-left text-xs">
                                <thead className="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="p-3">Event ID</th>
                                        <th className="p-3">Provider</th>
                                        <th className="p-3">Status</th>
                                        <th className="p-3">Processed At</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 font-mono">
                                    {webhookEvents.map((w) => (
                                        <tr key={w.id}>
                                            <td className="p-3 font-bold text-indigo-600">{w.event_id}</td>
                                            <td className="p-3 uppercase text-slate-700">{w.provider}</td>
                                            <td className="p-3">
                                                <span className="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                                    {w.status}
                                                </span>
                                            </td>
                                            <td className="p-3 text-slate-500">{w.processed_at || w.created_at}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {/* SECTION L: AUDIT TRAIL */}
                {activeSection === 'audits' && (
                    <div className="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                        <h3 className="font-bold text-base text-slate-900">Marketplace & Financial Audit Trail</h3>
                        <div className="space-y-2">
                            {auditLogs.map((log) => (
                                <div key={log.id} className="p-3 rounded-xl bg-slate-50 border border-slate-100 text-xs flex justify-between items-center">
                                    <div>
                                        <span className="font-bold text-slate-800 block">{log.description}</span>
                                        <span className="text-[10px] text-slate-400">Action: {log.action_type || log.action} • IP: {log.ip_address || 'System'}</span>
                                    </div>
                                    <span className="text-slate-400 font-mono text-[10px]">{log.created_at}</span>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                {/* SECTION: DESTINATION VISUAL CMS */}
                {activeSection === 'destinations' && (
                    <div className="space-y-6">
                        <div className="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div>
                                <h3 className="font-bold text-lg text-slate-900 flex items-center gap-2">
                                    <Sparkles className="w-5 h-5 text-amber-500" />
                                    <span>Destination Visual & Content CMS</span>
                                </h3>
                                <p className="text-xs text-slate-500 mt-1 max-w-2xl">
                                    Manage Tanzania destinations displayed on the public marketplace. Upload high-resolution cover photos, set display order, and configure discovery tags.
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={openCreateDestModal}
                                className="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs flex items-center gap-2 shadow-md transition shrink-0 cursor-pointer"
                            >
                                <Plus className="w-4 h-4" />
                                <span>Add New Destination</span>
                            </button>
                        </div>

                        {destinations.length === 0 ? (
                            <div className="bg-white p-12 rounded-3xl border border-slate-200 text-center space-y-3">
                                <Image className="w-12 h-12 text-slate-300 mx-auto" />
                                <h4 className="font-bold text-slate-700 text-sm">No Destinations Configured</h4>
                                <p className="text-xs text-slate-400">Add primary regions like Zanzibar, Serengeti, Arusha, and Dar es Salaam.</p>
                                <button
                                    type="button"
                                    onClick={openCreateDestModal}
                                    className="px-4 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold"
                                >
                                    Create First Destination
                                </button>
                            </div>
                        ) : (
                            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                                {destinations.map((dest: any) => (
                                    <div
                                        key={dest.id}
                                        className="bg-white rounded-2xl overflow-hidden border border-slate-200 shadow-sm hover:shadow-lg transition-all flex flex-col"
                                    >
                                        {/* Cover Image Thumbnail */}
                                        <div className="relative aspect-[16/10] bg-slate-100 overflow-hidden">
                                            <img
                                                src={dest.cover_image_url || dest.cover_image || 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=600&auto=format&fit=crop&q=80'}
                                                alt={dest.name}
                                                className="w-full h-full object-cover"
                                            />
                                            <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent" />

                                            {/* Status Badges */}
                                            <div className="absolute top-2.5 left-2.5 flex items-center gap-1.5 z-10">
                                                <span className={`px-2 py-0.5 rounded-md text-[10px] font-bold ${
                                                    dest.is_active ? 'bg-emerald-600 text-white' : 'bg-slate-700 text-slate-200'
                                                }`}>
                                                    {dest.is_active ? 'Active' : 'Inactive'}
                                                </span>
                                                {dest.is_featured && (
                                                    <span className="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-500 text-slate-950">
                                                        Featured
                                                    </span>
                                                )}
                                            </div>

                                            <div className="absolute top-2.5 right-2.5 z-10">
                                                <span className="px-2 py-0.5 rounded-md text-[10px] font-bold bg-black/60 backdrop-blur-md text-white border border-white/20">
                                                    #{dest.display_order}
                                                </span>
                                            </div>

                                            <div className="absolute bottom-2.5 left-2.5 right-2.5 z-10 text-white">
                                                <span className="font-bold text-sm block leading-tight">{dest.name}</span>
                                                <span className="text-[10px] text-white/80 block mt-0.5">{dest.category} · {dest.properties_count || 0} Hotels</span>
                                            </div>
                                        </div>

                                        {/* Card Details */}
                                        <div className="p-4 flex-1 flex flex-col justify-between space-y-3">
                                            <p className="text-xs text-slate-600 line-clamp-2">
                                                {dest.tagline || dest.description || 'No tagline set.'}
                                            </p>

                                            <div className="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                                                <div className="flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEditDestModal(dest)}
                                                        className="p-1.5 rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-slate-100 transition"
                                                        title="Edit destination"
                                                    >
                                                        <Edit3 className="w-4 h-4" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => handleToggleDest(dest, 'is_active')}
                                                        className={`p-1.5 rounded-lg transition ${
                                                            dest.is_active ? 'text-emerald-600 hover:bg-emerald-50' : 'text-slate-400 hover:bg-slate-100'
                                                        }`}
                                                        title={dest.is_active ? 'Deactivate' : 'Activate'}
                                                    >
                                                        <CheckCircle2 className="w-4 h-4" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => handleToggleDest(dest, 'is_featured')}
                                                        className={`p-1.5 rounded-lg transition ${
                                                            dest.is_featured ? 'text-amber-500 hover:bg-amber-50' : 'text-slate-400 hover:bg-slate-100'
                                                        }`}
                                                        title={dest.is_featured ? 'Unmark featured' : 'Mark featured'}
                                                    >
                                                        <Sparkles className="w-4 h-4" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => handleDeleteDest(dest)}
                                                        className="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition"
                                                        title="Delete destination"
                                                    >
                                                        <Trash2 className="w-4 h-4" />
                                                    </button>
                                                </div>

                                                <a
                                                    href={`/marketplace/search?destination=${encodeURIComponent(dest.name)}`}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="text-[11px] font-bold text-indigo-600 hover:text-indigo-800"
                                                >
                                                    Preview →
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                )}

                {/* DESTINATION CREATE / EDIT MODAL */}
                {destModalOpen && (
                    <div className="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 overflow-y-auto">
                        <div className="bg-white rounded-3xl p-6 sm:p-8 max-w-xl w-full shadow-2xl border border-slate-200 my-8">
                            <div className="flex justify-between items-center mb-5 pb-3 border-b border-slate-100">
                                <div>
                                    <h3 className="font-bold text-lg text-slate-900">
                                        {editingDest ? `Edit Destination: ${editingDest.name}` : 'Create New Destination'}
                                    </h3>
                                    <p className="text-xs text-slate-500">Configure visual discovery card, cover image, and metadata.</p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setDestModalOpen(false)}
                                    className="text-slate-400 hover:text-slate-600 p-1"
                                >
                                    <X className="w-5 h-5" />
                                </button>
                            </div>

                            <form onSubmit={submitDestination} className="space-y-4 text-xs">
                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label className="block font-bold uppercase text-slate-600 mb-1">Destination Name *</label>
                                        <input
                                            type="text"
                                            required
                                            value={destData.name}
                                            onChange={(e) => setDestData('name', e.target.value)}
                                            placeholder="e.g. Zanzibar, Serengeti"
                                            className="w-full text-xs sm:text-sm rounded-xl border-slate-200 py-2 px-3 font-semibold"
                                        />
                                    </div>
                                    <div>
                                        <label className="block font-bold uppercase text-slate-600 mb-1">Category</label>
                                        <select
                                            value={destData.category}
                                            onChange={(e) => setDestData('category', e.target.value)}
                                            className="w-full text-xs sm:text-sm rounded-xl border-slate-200 py-2 px-3"
                                        >
                                            <option value="Beach">Beach & Island</option>
                                            <option value="Safari">Safari & Wildlife</option>
                                            <option value="City">Metropolitan & City</option>
                                            <option value="Mountain">Mountain & Highland</option>
                                            <option value="Cultural">Cultural & Historic</option>
                                            <option value="General">General Discovery</option>
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Tagline</label>
                                    <input
                                        type="text"
                                        value={destData.tagline}
                                        onChange={(e) => setDestData('tagline', e.target.value)}
                                        placeholder="e.g. Tropical beaches, spice tours & coral reefs"
                                        className="w-full text-xs sm:text-sm rounded-xl border-slate-200 py-2 px-3"
                                    />
                                </div>

                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Description</label>
                                    <textarea
                                        rows={3}
                                        value={destData.description}
                                        onChange={(e) => setDestData('description', e.target.value)}
                                        placeholder="Editorial overview of this destination..."
                                        className="w-full text-xs rounded-xl border-slate-200 py-2 px-3"
                                    />
                                </div>

                                {/* Cover Image Upload Section */}
                                <div className="space-y-2 p-3.5 bg-slate-50 rounded-2xl border border-slate-200">
                                    <label className="block font-bold uppercase text-slate-700">Cover Photograph (JPG, PNG, WebP — Max 8MB)</label>
                                    
                                    {coverPreview && (
                                        <div className="relative aspect-[16/9] w-full max-h-40 rounded-xl overflow-hidden mb-2 border border-slate-200">
                                            <img src={coverPreview} alt="Preview" className="w-full h-full object-cover" />
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    setCoverPreview(null);
                                                    setDestData('cover_image', null);
                                                    setDestData('remove_cover_image', true);
                                                }}
                                                className="absolute top-2 right-2 p-1 rounded-full bg-rose-600 text-white shadow-xs hover:bg-rose-700"
                                            >
                                                <X className="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    )}

                                    <div className="flex items-center gap-3">
                                        <input
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            onChange={handleCoverImageChange}
                                            className="text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800"
                                        />
                                    </div>
                                    <div className="pt-1">
                                        <span className="text-[10px] text-slate-400 block">Or enter external high-resolution Image URL:</span>
                                        <input
                                            type="url"
                                            value={destData.cover_image_url}
                                            onChange={(e) => {
                                                setDestData('cover_image_url', e.target.value);
                                                if (e.target.value) setCoverPreview(e.target.value);
                                            }}
                                            placeholder="https://images.unsplash.com/..."
                                            className="w-full text-xs rounded-xl border-slate-200 py-1.5 px-3 mt-1"
                                        />
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
                                    <div>
                                        <label className="block font-bold uppercase text-slate-600 mb-1">Display Order</label>
                                        <input
                                            type="number"
                                            min="1"
                                            value={destData.display_order}
                                            onChange={(e) => setDestData('display_order', Number(e.target.value))}
                                            className="w-full text-xs rounded-xl border-slate-200 py-2 px-3 font-mono font-bold"
                                        />
                                    </div>

                                    <div className="flex items-center gap-2 pt-6">
                                        <input
                                            type="checkbox"
                                            id="is_featured"
                                            checked={destData.is_featured}
                                            onChange={(e) => setDestData('is_featured', e.target.checked)}
                                            className="rounded text-amber-500 focus:ring-amber-500"
                                        />
                                        <label htmlFor="is_featured" className="font-bold text-slate-700 cursor-pointer">
                                            Featured
                                        </label>
                                    </div>

                                    <div className="flex items-center gap-2 pt-6">
                                        <input
                                            type="checkbox"
                                            id="is_active"
                                            checked={destData.is_active}
                                            onChange={(e) => setDestData('is_active', e.target.checked)}
                                            className="rounded text-emerald-600 focus:ring-emerald-600"
                                        />
                                        <label htmlFor="is_active" className="font-bold text-slate-700 cursor-pointer">
                                            Active
                                        </label>
                                    </div>
                                </div>

                                <div className="pt-3">
                                    <button
                                        type="submit"
                                        disabled={savingDest}
                                        className="w-full py-3 bg-[#0F2922] hover:bg-black text-white font-bold rounded-xl text-xs sm:text-sm shadow-md transition disabled:opacity-50 cursor-pointer"
                                    >
                                        {savingDest ? 'Saving Destination Assets...' : (editingDest ? 'Update Destination' : 'Publish Destination')}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                )}

                {/* Create Commission Rule Modal */}
                {ruleModalOpen && (
                    <div className="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                        <div className="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-slate-200">
                            <div className="flex justify-between items-center mb-4">
                                <h3 className="font-bold text-lg text-slate-900">New Commission Rule</h3>
                                <button onClick={() => setRuleModalOpen(false)} className="text-slate-400 hover:text-slate-600">
                                    <X className="w-5 h-5" />
                                </button>
                            </div>

                            <form onSubmit={submitRule} className="space-y-4 text-xs">
                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Scope</label>
                                    <select 
                                        value={ruleData.scope}
                                        onChange={(e) => setRuleData('scope', e.target.value)}
                                        className="w-full text-sm rounded-xl border-slate-200 py-2 px-3"
                                    >
                                        <option value="global">Global Default (All Platform Hotels)</option>
                                        <option value="tenant">Tenant Specific</option>
                                    </select>
                                </div>

                                {ruleData.scope === 'tenant' && (
                                    <div>
                                        <label className="block font-bold uppercase text-slate-600 mb-1">Select Tenant</label>
                                        <select 
                                            value={ruleData.tenant_id}
                                            onChange={(e) => setRuleData('tenant_id', e.target.value)}
                                            className="w-full text-sm rounded-xl border-slate-200 py-2 px-3"
                                        >
                                            <option value="">Choose Tenant...</option>
                                            {allTenants.map((t) => (
                                                <option key={t.id} value={t.id}>{t.name}</option>
                                            ))}
                                        </select>
                                    </div>
                                )}

                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Commission Percentage (%) *</label>
                                    <input 
                                        type="number"
                                        step="0.1"
                                        required
                                        min="0"
                                        max="100"
                                        value={ruleData.rate}
                                        onChange={(e) => setRuleData('rate', Number(e.target.value))}
                                        className="w-full text-sm rounded-xl border-slate-200 py-2 px-3 font-bold"
                                    />
                                </div>

                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Effective From *</label>
                                    <input 
                                        type="date"
                                        required
                                        value={ruleData.effective_from}
                                        onChange={(e) => setRuleData('effective_from', e.target.value)}
                                        className="w-full text-sm rounded-xl border-slate-200 py-2 px-3"
                                    />
                                </div>

                                <button 
                                    type="submit" 
                                    disabled={savingRule}
                                    className="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-sm shadow-md transition"
                                >
                                    {savingRule ? 'Saving Rule...' : 'Save Commission Rule'}
                                </button>
                            </form>
                        </div>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
