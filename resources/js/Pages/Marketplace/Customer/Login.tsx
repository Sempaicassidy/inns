import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import MarketplaceLayout from '@/Layouts/MarketplaceLayout';
import { Lock, Mail, User, Building2, ArrowRight } from 'lucide-react';
import { safeRoute } from '@/Utils/safeRoute';

export default function CustomerLogin() {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(safeRoute('marketplace.customer.login.post', undefined, '/marketplace/customer/login'));
    };

    return (
        <MarketplaceLayout>
            <Head title="Guest Login | THE INNS Marketplace" />

            <div className="max-w-md mx-auto px-4 py-16">
                <div className="bg-white p-8 rounded-3xl border border-slate-200 shadow-xl">
                    <div className="text-center mb-6">
                        <div className="w-12 h-12 rounded-2xl bg-[#123D32]/10 text-[#123D32] flex items-center justify-center mx-auto mb-3">
                            <User className="w-6 h-6 text-[#123D32]" />
                        </div>
                        <h1 className="font-serif font-black text-2xl text-[#123D32] tracking-tight">Sign In to THE INNS</h1>
                        <p className="text-xs text-slate-500 mt-1">Access your bookings or hotel management portal</p>
                    </div>

                    {/* Quick Portal Switch Notice */}
                    <div className="mb-6 p-3 rounded-2xl bg-amber-50/90 border border-amber-200/90 flex items-center justify-between text-xs">
                        <div className="flex items-center gap-2 text-slate-800">
                            <Building2 className="w-4 h-4 text-[#D99A32] shrink-0" />
                            <span>Hotelier, Manager or Super Admin?</span>
                        </div>
                        <Link 
                            href={safeRoute('login', undefined, '/login')}
                            className="px-3 py-1.5 rounded-xl bg-[#0F2922] text-white font-bold hover:bg-black transition shrink-0 whitespace-nowrap ml-2 shadow-xs"
                        >
                            Staff Login →
                        </Link>
                    </div>

                    <form onSubmit={submit} className="space-y-4">
                        <div>
                            <label className="block text-xs font-bold uppercase text-slate-600 mb-1">Email Address or Username</label>
                            <div className="relative">
                                <Mail className="w-4 h-4 text-slate-400 absolute left-3 top-3" />
                                <input 
                                    type="text"
                                    required
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    className="w-full text-sm rounded-xl border-slate-200 pl-10 pr-3 py-2.5 focus:ring-2 focus:ring-[#123D32]"
                                    placeholder="Enter your email or username"
                                />
                            </div>
                            {errors.email && <p className="text-xs text-rose-600 mt-1">{errors.email}</p>}
                        </div>

                        <div>
                            <label className="block text-xs font-bold uppercase text-slate-600 mb-1">Password</label>
                            <div className="relative">
                                <Lock className="w-4 h-4 text-slate-400 absolute left-3 top-3" />
                                <input 
                                    type="password"
                                    required
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    className="w-full text-sm rounded-xl border-slate-200 pl-10 pr-3 py-2.5 focus:ring-2 focus:ring-[#123D32]"
                                />
                            </div>
                            {errors.password && <p className="text-xs text-rose-600 mt-1">{errors.password}</p>}
                        </div>

                        <button 
                            type="submit"
                            disabled={processing}
                            className="w-full py-3 bg-[#123D32] hover:bg-[#0c2b23] text-white font-bold rounded-xl text-sm shadow-md transition cursor-pointer disabled:opacity-50"
                        >
                            {processing ? 'Signing In...' : 'Sign In'}
                        </button>
                    </form>

                    <div className="mt-6 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
                        Don't have an account yet?{' '}
                        <Link 
                            href={safeRoute('marketplace.customer.register', undefined, '/marketplace/customer/register')} 
                            className="font-bold text-[#D99A32] hover:underline"
                        >
                            Register here
                        </Link>
                    </div>
                </div>
            </div>
        </MarketplaceLayout>
    );
}
