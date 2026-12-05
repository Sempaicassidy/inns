import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import MarketplaceLayout from '@/Layouts/MarketplaceLayout';
import { 
    Calendar, 
    MapPin, 
    Eye
} from 'lucide-react';
import { safeRoute } from '@/Utils/safeRoute';

interface Props {
    customer: any;
    bookings: any[];
}

export default function CustomerBookings({ customer, bookings }: Props) {
    const [cancellingRef, setCancellingRef] = useState<string | null>(null);
    const [cancelReason, setCancelReason] = useState('');

    const handleCancel = (refNo: string) => {
        if (!confirm(`Are you sure you want to cancel booking ${refNo}? Any refund will be calculated and processed according to the hotel's cancellation policy.`)) {
            return;
        }

        router.post(safeRoute('marketplace.customer.cancel', { refNo }, `/marketplace/customer/bookings/${refNo}/cancel`), {
            reason: cancelReason || 'Cancelled by guest via customer portal',
        }, {
            onSuccess: () => {
                setCancellingRef(null);
                setCancelReason('');
            },
        });
    };

    return (
        <MarketplaceLayout customer={customer}>
            <Head title="My Bookings | THE INNS Marketplace" />

            <div className="bg-[#0F2922] text-white py-8 border-b border-emerald-950">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between">
                    <div>
                        <h1 className="font-serif text-2xl font-black tracking-tight">Customer Booking History</h1>
                        <p className="text-xs text-white/70 mt-1">
                            Logged in as: <span className="text-[#D99A32] font-semibold">{customer.email}</span>
                        </p>
                    </div>
                    <Link 
                        href={safeRoute('marketplace.search', undefined, '/marketplace/search')}
                        className="px-4 py-2 bg-[#E5A93C] hover:bg-[#D99A32] text-slate-950 rounded-xl text-xs font-bold transition shadow-sm"
                    >
                        Book New Stay
                    </Link>
                </div>
            </div>

            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
                {bookings.length === 0 ? (
                    <div className="bg-white p-12 rounded-3xl border border-slate-200 text-center shadow-sm">
                        <Calendar className="w-12 h-12 text-slate-300 mx-auto mb-3" />
                        <h3 className="font-serif text-lg font-bold text-slate-800">No Reservations Found</h3>
                        <p className="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                            You have not booked any stays yet. Explore our premier hotel marketplace to reserve your next stay.
                        </p>
                        <Link 
                            href={safeRoute('marketplace.index', undefined, '/marketplace')}
                            className="mt-4 inline-block px-5 py-2.5 bg-[#0F2922] hover:bg-black text-white rounded-xl text-xs font-bold shadow-sm transition"
                        >
                            Explore Marketplace
                        </Link>
                    </div>
                ) : (
                    <div className="space-y-4">
                        {bookings.map((b) => (
                            <div key={b.id} className="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition">
                                <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                                    <div>
                                        <div className="flex items-center gap-2 mb-1">
                                            <span className="font-mono font-bold text-xs text-[#0F2922] bg-emerald-50 px-2 py-0.5 rounded border border-emerald-100">
                                                {b.ref_no}
                                            </span>
                                            <span className={`text-[10px] font-bold uppercase px-2 py-0.5 rounded ${
                                                b.status === 'confirmed' 
                                                    ? 'bg-emerald-100 text-emerald-800'
                                                    : b.status === 'cancelled'
                                                    ? 'bg-rose-100 text-rose-800'
                                                    : 'bg-slate-100 text-slate-800'
                                            }`}>
                                                {b.status}
                                            </span>
                                            <span className="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-blue-100 text-blue-800">
                                                Payment: {b.payment_status}
                                            </span>
                                        </div>

                                        <h3 className="font-bold text-base text-slate-900">{b.property?.name || 'Hotel Stay'}</h3>
                                        <p className="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                                            <MapPin className="w-3.5 h-3.5 text-slate-400" />
                                            <span>{b.property?.city || 'Tanzania'}</span>
                                        </p>

                                        <div className="flex flex-wrap items-center gap-4 text-xs text-slate-600 mt-2 font-medium">
                                            <span>Dates: <strong>{b.check_in}</strong> to <strong>{b.check_out}</strong></span>
                                            <span>Guests: <strong>{b.adults} Adults</strong></span>
                                            <span>Total: <strong>TZS {Number(b.total_minor / 100).toLocaleString()}</strong></span>
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-2 w-full md:w-auto justify-end">
                                        <Link 
                                            href={safeRoute('marketplace.confirmation', { refNo: b.ref_no }, `/marketplace/booking/confirmation/${b.ref_no}`)}
                                            className="px-3.5 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center gap-1"
                                        >
                                            <Eye className="w-3.5 h-3.5" />
                                            <span>View Voucher</span>
                                        </Link>

                                        {b.status !== 'cancelled' && b.status !== 'checked_out' && (
                                            <button 
                                                onClick={() => handleCancel(b.ref_no)}
                                                className="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition cursor-pointer"
                                            >
                                                Cancel Booking
                                            </button>
                                        )}
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </MarketplaceLayout>
    );
}
