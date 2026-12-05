import React from 'react';
import { Head, Link } from '@inertiajs/react';
import MarketplaceLayout from '@/Layouts/MarketplaceLayout';
import { 
    Headphones, 
    Mail, 
    Phone, 
    HelpCircle, 
    ShieldCheck, 
    Clock, 
    MessageSquare, 
    FileText 
} from 'lucide-react';

interface Props {
    customer?: any;
}

export default function Support({ customer }: Props) {
    return (
        <MarketplaceLayout customer={customer}>
            <Head title="Guest Support & FAQ | THE INNS Marketplace" />

            <div className="bg-slate-900 text-white py-12 border-b border-slate-800 text-center">
                <div className="max-w-4xl mx-auto px-4">
                    <div className="w-12 h-12 rounded-2xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center mx-auto mb-3">
                        <Headphones className="w-6 h-6" />
                    </div>
                    <h1 className="text-3xl font-black tracking-tight">How Can We Help You?</h1>
                    <p className="text-sm text-slate-400 mt-2">
                        24/7 dedicated support for guests, online reservations, payments and cancellations.
                    </p>
                </div>
            </div>

            <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
                    <div className="bg-white p-6 rounded-2xl border border-slate-200 text-center shadow-sm">
                        <Phone className="w-8 h-8 text-indigo-600 mx-auto mb-3" />
                        <h3 className="font-bold text-slate-900 text-base">Telephone Support</h3>
                        <p className="text-xs text-slate-500 mt-1">Direct contact with booking agents</p>
                        <a href="tel:+255222110000" className="mt-3 block text-sm font-bold text-indigo-600 hover:underline">
                            +255 22 211 0000
                        </a>
                    </div>

                    <div className="bg-white p-6 rounded-2xl border border-slate-200 text-center shadow-sm">
                        <Mail className="w-8 h-8 text-emerald-600 mx-auto mb-3" />
                        <h3 className="font-bold text-slate-900 text-base">Email Concierge</h3>
                        <p className="text-xs text-slate-500 mt-1">Reservations, receipts & refunds</p>
                        <a href="mailto:support@theinns.co.tz" className="mt-3 block text-sm font-bold text-emerald-600 hover:underline">
                            support@theinns.co.tz
                        </a>
                    </div>

                    <div className="bg-white p-6 rounded-2xl border border-slate-200 text-center shadow-sm">
                        <MessageSquare className="w-8 h-8 text-amber-600 mx-auto mb-3" />
                        <h3 className="font-bold text-slate-900 text-base">WhatsApp Support</h3>
                        <p className="text-xs text-slate-500 mt-1">Instant chat assistance</p>
                        <span className="mt-3 block text-sm font-bold text-amber-600">
                            +255 754 000 111
                        </span>
                    </div>
                </div>

                {/* FAQ section */}
                <div className="bg-white p-8 rounded-2xl border border-slate-200 shadow-sm space-y-6">
                    <h2 className="text-xl font-bold text-slate-900 mb-6 flex items-center gap-2">
                        <HelpCircle className="w-5 h-5 text-indigo-600" />
                        <span>Frequently Asked Questions</span>
                    </h2>

                    <div className="space-y-4 text-xs">
                        <div className="p-4 rounded-xl bg-slate-50 border border-slate-100">
                            <h4 className="font-bold text-sm text-slate-900 mb-1">How does real-time room availability work?</h4>
                            <p className="text-slate-600 leading-relaxed">
                                THE INNS operates a synchronized inventory engine connecting the hotel's on-site property management system with our public marketplace. Rooms reserved via walk-in or phone at the front desk immediately reduce available quantity on the marketplace.
                            </p>
                        </div>

                        <div className="p-4 rounded-xl bg-slate-50 border border-slate-100">
                            <h4 className="font-bold text-sm text-slate-900 mb-1">What payment methods are supported?</h4>
                            <p className="text-slate-600 leading-relaxed">
                                We support instant mobile money payments across Tanzania (Vodacom M-Pesa, Tigo Pesa, Airtel Money, HaloPesa) as well as Visa, MasterCard, and direct bank transfers.
                            </p>
                        </div>

                        <div className="p-4 rounded-xl bg-slate-50 border border-slate-100">
                            <h4 className="font-bold text-sm text-slate-900 mb-1">How do I cancel or request a refund?</h4>
                            <p className="text-slate-600 leading-relaxed">
                                Log in to your Customer Booking History, select the booking, and click "Cancel Booking". If cancelled within the property's cancellation window (e.g. 48 hours prior), your refund is automatically processed and inventory is released.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </MarketplaceLayout>
    );
}
