import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import MarketplaceLayout from '@/Layouts/MarketplaceLayout';
import { UserPlus, Mail, Lock } from 'lucide-react';
import { safeRoute } from '@/Utils/safeRoute';

export default function CustomerRegister() {
    const { data, setData, post, processing, errors } = useForm({
        first_name: '',
        last_name: '',
        email: '',
        phone: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(safeRoute('marketplace.customer.register.post', undefined, '/marketplace/customer/register'));
    };

    return (
        <MarketplaceLayout>
            <Head title="Create Guest Account | THE INNS Marketplace" />

            <div className="max-w-md mx-auto px-4 py-12">
                <div className="bg-white p-8 rounded-3xl border border-slate-200 shadow-xl">
                    <div className="text-center mb-6">
                        <div className="w-12 h-12 rounded-2xl bg-[#123D32]/10 text-[#123D32] flex items-center justify-center mx-auto mb-3">
                            <UserPlus className="w-6 h-6 text-[#123D32]" />
                        </div>
                        <h1 className="font-serif font-black text-2xl text-[#123D32] tracking-tight">Create Customer Account</h1>
                        <p className="text-xs text-slate-500 mt-1">Book hotels faster and track all your reservations</p>
                    </div>

                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-bold uppercase text-slate-600 mb-1">First Name *</label>
                                <input 
                                    type="text"
                                    required
                                    value={data.first_name}
                                    onChange={(e) => setData('first_name', e.target.value)}
                                    className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3 focus:ring-2 focus:ring-[#123D32]"
                                />
                                {errors.first_name && <p className="text-xs text-rose-600 mt-1">{errors.first_name}</p>}
                            </div>
                            <div>
                                <label className="block text-xs font-bold uppercase text-slate-600 mb-1">Last Name *</label>
                                <input 
                                    type="text"
                                    required
                                    value={data.last_name}
                                    onChange={(e) => setData('last_name', e.target.value)}
                                    className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3 focus:ring-2 focus:ring-[#123D32]"
                                />
                                {errors.last_name && <p className="text-xs text-rose-600 mt-1">{errors.last_name}</p>}
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold uppercase text-slate-600 mb-1">Email Address *</label>
                            <input 
                                type="email"
                                required
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3 focus:ring-2 focus:ring-[#123D32]"
                            />
                            {errors.email && <p className="text-xs text-rose-600 mt-1">{errors.email}</p>}
                        </div>

                        <div>
                            <label className="block text-xs font-bold uppercase text-slate-600 mb-1">Mobile Phone Number</label>
                            <input 
                                type="tel"
                                value={data.phone}
                                onChange={(e) => setData('phone', e.target.value)}
                                placeholder="+255 7XX XXX XXX"
                                className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3 focus:ring-2 focus:ring-[#123D32]"
                            />
                            {errors.phone && <p className="text-xs text-rose-600 mt-1">{errors.phone}</p>}
                        </div>

                        <div>
                            <label className="block text-xs font-bold uppercase text-slate-600 mb-1">Password *</label>
                            <input 
                                type="password"
                                required
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3 focus:ring-2 focus:ring-[#123D32]"
                            />
                            {errors.password && <p className="text-xs text-rose-600 mt-1">{errors.password}</p>}
                        </div>

                        <div>
                            <label className="block text-xs font-bold uppercase text-slate-600 mb-1">Confirm Password *</label>
                            <input 
                                type="password"
                                required
                                value={data.password_confirmation}
                                onChange={(e) => setData('password_confirmation', e.target.value)}
                                className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3 focus:ring-2 focus:ring-[#123D32]"
                            />
                        </div>

                        <button 
                            type="submit"
                            disabled={processing}
                            className="w-full py-3 bg-[#123D32] hover:bg-[#0c2b23] text-white font-bold rounded-xl text-sm shadow-md transition cursor-pointer disabled:opacity-50"
                        >
                            {processing ? 'Creating Account...' : 'Register Account'}
                        </button>
                    </form>

                    <div className="mt-6 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
                        Already have an account?{' '}
                        <Link 
                            href={safeRoute('marketplace.customer.login', undefined, '/marketplace/customer/login')} 
                            className="font-bold text-[#D99A32] hover:underline"
                        >
                            Sign In
                        </Link>
                    </div>
                </div>
            </div>
        </MarketplaceLayout>
    );
}
