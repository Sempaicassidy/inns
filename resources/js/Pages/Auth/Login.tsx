import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowRight,
    Eye,
    EyeOff,
    Lock,
    User as UserIcon,
    CheckCircle2,
} from 'lucide-react';
import { FormEventHandler, useState } from 'react';
import GuestLayout from '@/Layouts/GuestLayout';
import PwaInstallButton from '@/Components/PwaInstallButton';
import { safeRoute } from '@/Utils/safeRoute';

interface Props {
    status?: string;
    canResetPassword?: boolean;
    branches?: Array<{ id: number; name: string; code: string; city: string }>;
}

export default function Login({
    status,
    canResetPassword,
}: Props) {
    const [showPassword, setShowPassword] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(safeRoute('login', undefined, '/login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout
            title="Sign In"
            subtitle="Enter your email or username to access your portal"
            cardMaxWidth="max-w-md"
        >
            <Head title="Sign In - THE INNS" />

            {status && (
                <div className="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 p-3 rounded-xl flex items-center gap-2">
                    <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
                    <span>{status}</span>
                </div>
            )}

            {/* Form */}
            <form onSubmit={submit} className="space-y-4 pt-1" autoComplete="off">
                {/* Username or Email Input */}
                <div className="space-y-1.5">
                    <label className="block text-xs font-bold text-slate-700">
                        Email Address or Username
                    </label>
                    <div className="relative">
                        <UserIcon className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            type="text"
                            required
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            placeholder="Enter your email or username"
                            autoComplete="username"
                            autoFocus
                            className="w-full pl-10 pr-4 py-3 bg-white border border-slate-200 rounded-2xl text-slate-900 text-sm placeholder:text-slate-400 focus:outline-none focus:border-[#D4AF37] focus:ring-4 focus:ring-[#D4AF37]/20 transition"
                        />
                    </div>
                    {errors.email && (
                        <p className="text-xs text-rose-500 font-medium">{errors.email}</p>
                    )}
                </div>

                {/* Password Input */}
                <div className="space-y-1.5">
                    <label className="block text-xs font-bold text-slate-700">
                        Password
                    </label>
                    <div className="relative">
                        <Lock className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            type={showPassword ? 'text' : 'password'}
                            required
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            placeholder="••••••••••"
                            autoComplete="current-password"
                            className="w-full pl-10 pr-10 py-3 bg-white border border-slate-200 rounded-2xl text-slate-900 text-sm placeholder:text-slate-400 focus:outline-none focus:border-[#D4AF37] focus:ring-4 focus:ring-[#D4AF37]/20 transition tracking-wide"
                        />
                        <button
                            type="button"
                            onClick={() => setShowPassword(!showPassword)}
                            className="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                            title={showPassword ? 'Hide password' : 'Show password'}
                        >
                            {showPassword ? (
                                <EyeOff className="w-4 h-4" />
                            ) : (
                                <Eye className="w-4 h-4" />
                            )}
                        </button>
                    </div>
                    {errors.password && (
                        <p className="text-xs text-rose-500 font-medium">{errors.password}</p>
                    )}
                </div>

                {/* Remember & Forgot password */}
                <div className="flex items-center justify-between text-xs pt-1">
                    <label className="flex items-center gap-2 text-slate-600 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            checked={data.remember}
                            onChange={(e) => setData('remember', e.target.checked)}
                            className="w-4 h-4 rounded text-[#123D32] focus:ring-[#D4AF37]/20 border-slate-300"
                        />
                        <span>Remember me</span>
                    </label>
                    {canResetPassword && (
                        <Link
                            href={route('password.request')}
                            className="text-[#D4AF37] hover:text-[#B8960C] font-semibold hover:underline"
                        >
                            Forgot password?
                        </Link>
                    )}
                </div>

                {/* Submit Button */}
                <button
                    type="submit"
                    disabled={processing}
                    className="w-full py-3.5 px-4 rounded-2xl bg-[#0F2922] hover:bg-black text-[#D4AF37] font-bold text-sm shadow-md shadow-[#0F2922]/20 active:scale-[0.99] transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                >
                    <span>{processing ? 'Signing In...' : 'Sign In'}</span>
                    <ArrowRight className="w-4 h-4 stroke-[2.5]" />
                </button>
            </form>

            {/* PWA App Install Action */}
            <PwaInstallButton className="pt-1" />

            {/* Footer Registration & Property Listing Links */}
            <div className="pt-2 text-center space-y-2 border-t border-slate-100">
                <div className="text-xs text-slate-500">
                    Guest looking to book stays?{' '}
                    <Link
                        href={safeRoute('marketplace.customer.register', undefined, '/marketplace/customer/register')}
                        className="font-bold text-[#D4AF37] hover:underline"
                    >
                        Create an account
                    </Link>
                </div>
                <div className="text-[11px] text-slate-400">
                    Hotel Owner?{' '}
                    <Link
                        href={safeRoute('owner.index', undefined, '/owner')}
                        className="font-semibold text-slate-600 hover:text-[#0F2922] underline"
                    >
                        List your property
                    </Link>
                </div>
            </div>
        </GuestLayout>
    );
}
