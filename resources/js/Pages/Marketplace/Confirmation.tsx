import React from 'react';
import { Head, Link } from '@inertiajs/react';
import MarketplaceLayout from '@/Layouts/MarketplaceLayout';
import { 
    CheckCircle2, 
    Printer, 
    Download, 
    Calendar, 
    MapPin, 
    Building2, 
    User, 
    Receipt, 
    CreditCard, 
    ArrowRight,
    Clock,
    Phone
} from 'lucide-react';
import { safeRoute } from '@/Utils/safeRoute';

interface Props {
    reservation: any;
    property: any;
    guest: any;
    rooms: any[];
    folio: any;
    customer?: any;
}

export default function Confirmation({ reservation, property, guest, rooms, folio, customer }: Props) {
    const handlePrint = () => {
        window.print();
    };

    return (
        <MarketplaceLayout customer={customer}>
            <Head title={`Booking Confirmed #${reservation.ref_no} | THE INNS`} />

            <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                {/* Success Card Header */}
                <div className="bg-white rounded-3xl border border-slate-200 shadow-xl overflow-hidden p-6 sm:p-10 mb-8 text-center relative">
                    <div className="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-4">
                        <CheckCircle2 className="w-10 h-10" />
                    </div>
                    <span className="text-xs font-bold uppercase tracking-widest text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200">
                        Payment Verified & Confirmed
                    </span>
                    <h1 className="text-2xl sm:text-3xl font-black text-slate-900 mt-3 tracking-tight">
                        Your Stay is Officially Booked!
                    </h1>
                    <p className="text-sm text-slate-500 mt-1 max-w-md mx-auto">
                        A confirmation receipt has been generated and dispatched to your email and the hotel's reservation front desk.
                    </p>

                    <div className="mt-6 inline-block bg-slate-50 border border-slate-200 rounded-2xl p-4 px-6 text-left">
                        <span className="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Booking Reference Number</span>
                        <span className="text-2xl font-mono font-black text-[#1E3A5F] tracking-wider">{reservation.ref_no}</span>
                    </div>

                    <div className="mt-6 flex justify-center gap-3">
                        <button 
                            onClick={handlePrint}
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition shadow-sm"
                        >
                            <Printer className="w-4 h-4 text-slate-500" />
                            <span>Print Voucher</span>
                        </button>
                        <Link 
                            href={safeRoute('marketplace.customer.bookings', undefined, '/marketplace/customer/bookings')}
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#1E3A5F] hover:bg-[#152a45] text-white text-xs font-bold transition shadow-sm"
                        >
                            <span>Manage My Bookings</span>
                            <ArrowRight className="w-4 h-4 text-[#D4AF37]" />
                        </Link>
                    </div>
                </div>

                {/* Printable Booking Details Sheet */}
                <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-8">
                    {/* Hotel Info */}
                    <div className="flex flex-col sm:flex-row justify-between items-start gap-4 pb-6 border-b border-slate-100">
                        <div>
                            <span className="text-[11px] font-bold uppercase text-slate-400">Accommodating Property</span>
                            <h2 className="text-xl font-black text-slate-900 mt-0.5">{property.name}</h2>
                            <p className="text-xs text-slate-500 flex items-center gap-1 mt-1">
                                <MapPin className="w-3.5 h-3.5 text-slate-400" />
                                <span>{property.address || property.city}, {property.city}, Tanzania</span>
                            </p>
                            <p className="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                                <Phone className="w-3.5 h-3.5 text-slate-400" />
                                <span>{property.phone || '+255 22 211 0000'}</span>
                            </p>
                        </div>

                        <div className="text-right">
                            <span className="text-[11px] font-bold uppercase text-slate-400">Payment Status</span>
                            <div className="mt-1">
                                <span className="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 uppercase">
                                    PAID (FULL DEPOSIT)
                                </span>
                            </div>
                            <span className="text-xs text-slate-500 block mt-1">Receipt: {reservation.receipt_no || reservation.ref_no}</span>
                        </div>
                    </div>

                    {/* Stay & Room Grid */}
                    <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                        <div>
                            <span className="text-slate-400 font-semibold block">Check-in Date</span>
                            <span className="font-bold text-slate-800 text-sm mt-0.5 block">{reservation.check_in}</span>
                            <span className="text-slate-500">From 14:00</span>
                        </div>
                        <div>
                            <span className="text-slate-400 font-semibold block">Check-out Date</span>
                            <span className="font-bold text-slate-800 text-sm mt-0.5 block">{reservation.check_out}</span>
                            <span className="text-slate-500">Until 10:00 AM</span>
                        </div>
                        <div>
                            <span className="text-slate-400 font-semibold block">Guests</span>
                            <span className="font-bold text-slate-800 text-sm mt-0.5 block">{reservation.adults} Adults, {reservation.children} Children</span>
                        </div>
                        <div>
                            <span className="text-slate-400 font-semibold block">Channel</span>
                            <span className="font-bold text-slate-800 text-sm mt-0.5 block uppercase">Marketplace</span>
                        </div>
                    </div>

                    {/* Guest Information */}
                    <div>
                        <h3 className="font-bold text-sm text-slate-900 uppercase tracking-wider mb-3">Primary Guest Information</h3>
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                            <div className="p-3 rounded-xl border border-slate-100 bg-white">
                                <span className="text-slate-400 block font-medium">Guest Name</span>
                                <span className="font-bold text-slate-800 mt-0.5 block">{guest.first_name} {guest.last_name}</span>
                            </div>
                            <div className="p-3 rounded-xl border border-slate-100 bg-white">
                                <span className="text-slate-400 block font-medium">Contact Email</span>
                                <span className="font-bold text-slate-800 mt-0.5 block">{guest.email || 'N/A'}</span>
                            </div>
                            <div className="p-3 rounded-xl border border-slate-100 bg-white">
                                <span className="text-slate-400 block font-medium">Contact Phone</span>
                                <span className="font-bold text-slate-800 mt-0.5 block">{guest.phone || 'N/A'}</span>
                            </div>
                        </div>
                    </div>

                    {/* Room Category Breakdown */}
                    <div>
                        <h3 className="font-bold text-sm text-slate-900 uppercase tracking-wider mb-3">Reserved Accommodations</h3>
                        <div className="border border-slate-200 rounded-2xl overflow-hidden">
                            <table className="w-full text-left text-xs">
                                <thead className="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="p-3">Room Category</th>
                                        <th className="p-3">Assigned Physical Room</th>
                                        <th className="p-3">Rate / Night</th>
                                        <th className="p-3 text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {rooms.map((r) => (
                                        <tr key={r.id}>
                                            <td className="p-3 font-bold text-slate-900">{r.room_type?.name || 'Standard Room'}</td>
                                            <td className="p-3 text-slate-600">
                                                {r.room ? (
                                                    <span className="font-mono font-bold text-indigo-600">Room {r.room.room_number}</span>
                                                ) : (
                                                    <span className="text-slate-400 italic">Assigned automatically on check-in</span>
                                                )}
                                            </td>
                                            <td className="p-3 text-slate-600">TZS {Number(r.rate_price_minor / 100).toLocaleString()}</td>
                                            <td className="p-3 text-right font-black text-slate-900">
                                                TZS {Number(reservation.total_minor / 100).toLocaleString()}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {/* Folio & Payment Summary */}
                    <div className="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs">
                        <div>
                            <span className="font-bold text-emerald-900 block">Total Amount Paid</span>
                            <span className="text-slate-600">Method: {reservation.payment_method?.toUpperCase()} • Ref: {reservation.receipt_no}</span>
                        </div>
                        <div className="text-right">
                            <span className="text-xl font-black text-emerald-700">TZS {Number(reservation.total_minor / 100).toLocaleString()}</span>
                            <span className="block text-[10px] text-emerald-600 font-medium">Folio: {folio?.folio_number || 'N/A'}</span>
                        </div>
                    </div>
                </div>
            </div>
        </MarketplaceLayout>
    );
}
