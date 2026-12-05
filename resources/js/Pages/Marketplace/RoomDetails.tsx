import React from 'react';
import { Head, Link } from '@inertiajs/react';
import MarketplaceLayout from '@/Layouts/MarketplaceLayout';
import { safeRoute } from '@/Utils/safeRoute';
import { 
    Calendar as CalendarIcon, 
    Users, 
    BedDouble, 
    Check, 
    ArrowLeft, 
    ShieldCheck, 
    Coffee, 
    AlertCircle 
} from 'lucide-react';

interface Props {
    hotel: any;
    roomType: any;
    calendar: Array<{
        date: string;
        day_number: number;
        available: number;
        is_sold_out: boolean;
        price_minor: number;
    }>;
    currency: string;
    customer?: any;
}

export default function RoomDetails({ hotel, roomType, calendar, currency, customer }: Props) {
    return (
        <MarketplaceLayout customer={customer}>
            <Head title={`${roomType.name} - ${hotel.title} | THE INNS`} />

            <div className="bg-slate-900 text-white py-6 border-b border-slate-800">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <Link href={safeRoute('marketplace.hotel', { slug: hotel.slug }, `/marketplace/hotels/${hotel.slug}`)} className="text-xs text-indigo-400 hover:text-indigo-300 flex items-center gap-1 font-semibold mb-2">
                        <ArrowLeft className="w-3.5 h-3.5" />
                        <span>Back to {hotel.title}</span>
                    </Link>
                    <h1 className="text-2xl font-black">{roomType.name}</h1>
                    <p className="text-xs text-slate-400 mt-1">{hotel.title} • {hotel.destination}, Tanzania</p>
                </div>
            </div>

            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    {/* Left 2 Cols: Details and Month Calendar */}
                    <div className="lg:col-span-2 space-y-8">
                        <div className="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                            <h2 className="text-lg font-bold text-slate-900 mb-3">Room Specifications</h2>
                            <p className="text-xs text-slate-600 leading-relaxed">
                                {roomType.description || 'Delight in spacious, impeccably designed rooms with plush bedding, dedicated workspace, and en-suite modern bathroom.'}
                            </p>

                            <div className="grid grid-cols-2 sm:grid-cols-3 gap-4 mt-6 text-xs text-slate-700">
                                <div className="p-3 bg-slate-50 rounded-xl border border-slate-100">
                                    <span className="text-slate-400 font-medium block">Occupancy</span>
                                    <span className="font-bold text-slate-800 mt-0.5 block">{roomType.max_adults} Adults, {roomType.max_children} Children</span>
                                </div>
                                <div className="p-3 bg-slate-50 rounded-xl border border-slate-100">
                                    <span className="text-slate-400 font-medium block">Standard Rate</span>
                                    <span className="font-bold text-slate-800 mt-0.5 block">TZS {Number((roomType.base_price_minor || 0) / 100).toLocaleString()} / night</span>
                                </div>
                                <div className="p-3 bg-slate-50 rounded-xl border border-slate-100">
                                    <span className="text-slate-400 font-medium block">Room Category Code</span>
                                    <span className="font-bold text-slate-800 mt-0.5 block font-mono">{roomType.code}</span>
                                </div>
                            </div>
                        </div>

                        {/* Availability Calendar Matrix */}
                        <div className="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                            <div className="flex items-center justify-between mb-4">
                                <div>
                                    <h3 className="font-bold text-base text-slate-900">Live Month Availability Calendar</h3>
                                    <p className="text-xs text-slate-500">Real-time room inventory calculated per day</p>
                                </div>
                            </div>

                            <div className="grid grid-cols-7 gap-2 text-center text-xs">
                                {['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map((d) => (
                                    <div key={d} className="font-bold text-slate-400 uppercase py-1 text-[11px]">{d}</div>
                                ))}

                                {calendar.map((c) => (
                                    <div 
                                        key={c.date} 
                                        className={`p-2.5 rounded-xl border flex flex-col justify-between aspect-square ${
                                            c.is_sold_out 
                                                ? 'bg-rose-50/60 border-rose-200 text-rose-800' 
                                                : 'bg-emerald-50/40 border-emerald-200 text-emerald-900'
                                        }`}
                                    >
                                        <span className="font-bold text-xs">{c.day_number}</span>
                                        <div>
                                            {c.is_sold_out ? (
                                                <span className="text-[9px] font-black uppercase text-rose-600 block">FULL</span>
                                            ) : (
                                                <span className="text-[10px] font-bold text-emerald-700 block">{c.available} left</span>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>

                    {/* Right 1 Col: Quick Reserve Box */}
                    <div className="space-y-6">
                        <div className="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                            <h3 className="font-bold text-slate-900 text-base">Reserve this Room</h3>
                            <div className="text-2xl font-black text-indigo-600">
                                TZS {Number((roomType.base_price_minor || 0) / 100).toLocaleString()}
                                <span className="text-xs font-normal text-slate-500"> / night</span>
                            </div>

                            <Link 
                                href={safeRoute('marketplace.checkout', undefined, `/marketplace/checkout?listing_id=${hotel.id}&room_type_id=${roomType.id}`)}
                                className="w-full py-3 text-center block bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs shadow-md shadow-indigo-100 transition"
                            >
                                Book Now
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </MarketplaceLayout>
    );
}
