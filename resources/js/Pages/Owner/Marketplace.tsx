import React, { useState } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { safeRoute } from '@/Utils/safeRoute';
import { 
    Building2, 
    Globe, 
    DollarSign, 
    Calendar, 
    Users, 
    CheckCircle2, 
    AlertCircle, 
    Clock, 
    ArrowUpRight, 
    Settings, 
    TrendingUp, 
    ShieldCheck, 
    CreditCard, 
    Wallet,
    Layers,
    Share2,
    Eye,
    Plus,
    X,
    Filter
} from 'lucide-react';
import GoogleMapsLocationPicker from '@/Components/GoogleMapsLocationPicker';

interface Props extends PageProps {
    listing: any;
    property: any;
    kpis: {
        total_marketplace_bookings: number;
        confirmed_bookings: number;
        cancelled_bookings: number;
        gross_revenue_minor: number;
        commission_deducted_minor: number;
        net_settlement_minor: number;
        current_payable_minor: number;
        pending_payouts_minor: number;
        commission_rate: number;
    };
    todayArrivals: any[];
    upcomingArrivals: any[];
    todayDepartures: any[];
    channelStats: any[];
    roomCategories: any[];
    recentCommissions: any[];
    payouts: any[];
}

export default function TenantMarketplaceDashboard({
    auth,
    listing,
    property,
    kpis,
    todayArrivals,
    upcomingArrivals,
    todayDepartures,
    channelStats,
    roomCategories,
    recentCommissions,
    payouts,
}: Props) {
    const [activeTab, setActiveTab] = useState<'overview' | 'publishing' | 'financials' | 'inventory'>('overview');
    const [payoutModalOpen, setPayoutModalOpen] = useState(false);

    // Publishing Form
    const { data: listingData, setData: setListingData, post: postListing, processing: savingListing } = useForm({
        title: listing.title || property.name,
        headline: listing.headline || '',
        description: listing.description || '',
        destination: listing.destination || property.city || 'Zanzibar',
        address: listing.address || property.address || '',
        city: listing.city || property.city || '',
        region: listing.region || property.region || '',
        street_neighbourhood: listing.street_neighbourhood || property.street_neighbourhood || '',
        country: listing.country || property.country || 'Tanzania',
        latitude: listing.latitude ?? property.latitude ?? null,
        longitude: listing.longitude ?? property.longitude ?? null,
        place_id: listing.place_id || property.place_id || '',
        property_category: listing.property_category || 'hotel',
        cancellation_policy: listing.cancellation_policy || 'flexible',
        checkin_policy: listing.checkin_policy || 'Check-in from 14:00.',
        checkout_policy: listing.checkout_policy || 'Check-out until 10:00.',
        instant_booking: Boolean(listing.instant_booking),
        online_booking_enabled: Boolean(listing.online_booking_enabled),
        breakfast_included: Boolean(listing.breakfast_included),
        is_published: Boolean(listing.is_published),
    });

    const submitListing = (e: React.FormEvent) => {
        e.preventDefault();
        postListing(safeRoute('owner.marketplace.listing.update', undefined, '/owner/marketplace/listing'));
    };

    // Payout Request Form
    const { data: payoutData, setData: setPayoutData, post: postPayout, processing: requestingPayout, reset: resetPayout } = useForm({
        amount: '',
        payout_method: 'bank_transfer',
        account_name: '',
        account_number: '',
        bank_or_network: 'CRDB Bank',
    });

    const submitPayout = (e: React.FormEvent) => {
        e.preventDefault();
        postPayout(safeRoute('owner.marketplace.payouts.store', undefined, '/owner/marketplace/payouts'), {
            onSuccess: () => {
                setPayoutModalOpen(false);
                resetPayout();
            },
        });
    };

    return (
        <AuthenticatedLayout>
            <Head title="Hotel Owner Marketplace Hub | THE INNS" />

            <div className="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">
                {/* Header Banner */}
                <div className="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white rounded-3xl p-6 sm:p-8 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-6 border border-slate-800">
                    <div>
                        <div className="flex items-center gap-2 mb-2">
                            <span className="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                Global Marketplace Hub
                            </span>
                            <span className={`px-2.5 py-0.5 rounded-full text-xs font-bold uppercase ${
                                listing.is_published && listing.approval_status === 'approved'
                                    ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30'
                                    : 'bg-amber-500/20 text-amber-400 border border-amber-500/30'
                            }`}>
                                Status: {listing.approval_status === 'approved' ? (listing.is_published ? 'Published & Active' : 'Unpublished') : 'Pending Approval'}
                            </span>
                        </div>
                        <h1 className="text-2xl sm:text-3xl font-black tracking-tight">{listing.title || property.name}</h1>
                        <p className="text-xs sm:text-sm text-slate-400 mt-1">
                            Haula Commission Ecosystem: Active Platform Rate <strong>{kpis.commission_rate}%</strong>
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-3">
                        {listing.is_published && listing.approval_status === 'approved' && (
                            <a 
                                href={safeRoute('marketplace.hotel', { slug: listing.slug }, `/marketplace/hotels/${listing.slug}`)} 
                                target="_blank" 
                                rel="noreferrer"
                                className="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white font-bold rounded-xl text-xs backdrop-blur-md transition flex items-center gap-1.5 border border-white/20"
                            >
                                <Eye className="w-3.5 h-3.5" />
                                <span>Preview Live on Marketplace</span>
                            </a>
                        )}
                        <button 
                            onClick={() => setPayoutModalOpen(true)}
                            className="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-md shadow-emerald-900/40 transition flex items-center gap-1.5"
                        >
                            <Wallet className="w-3.5 h-3.5" />
                            <span>Request Payout</span>
                        </button>
                    </div>
                </div>

                {/* KPI Metrics Grid */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span className="text-[11px] font-bold uppercase text-slate-400 block tracking-wider">Gross Marketplace Bookings</span>
                        <div className="text-2xl font-black text-slate-900 mt-1">
                            {kpis.total_marketplace_bookings}
                        </div>
                        <div className="flex items-center gap-2 mt-2 text-xs text-slate-500">
                            <span className="text-emerald-600 font-bold">{kpis.confirmed_bookings} Confirmed</span>
                            <span>•</span>
                            <span className="text-rose-600 font-bold">{kpis.cancelled_bookings} Cancelled</span>
                        </div>
                    </div>

                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span className="text-[11px] font-bold uppercase text-slate-400 block tracking-wider">Gross Booking Value</span>
                        <div className="text-2xl font-black text-slate-900 mt-1">
                            TZS {Number(kpis.gross_revenue_minor / 100).toLocaleString()}
                        </div>
                        <span className="text-xs text-slate-500 block mt-2">Before platform commission</span>
                    </div>

                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span className="text-[11px] font-bold uppercase text-slate-400 block tracking-wider">Haula Commission Deducted</span>
                        <div className="text-2xl font-black text-amber-600 mt-1">
                            TZS {Number(kpis.commission_deducted_minor / 100).toLocaleString()}
                        </div>
                        <span className="text-xs text-slate-500 block mt-2">Effective rate: {kpis.commission_rate}%</span>
                    </div>

                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span className="text-[11px] font-bold uppercase text-slate-400 block tracking-wider">Available Settlement Balance</span>
                        <div className="text-2xl font-black text-emerald-600 mt-1">
                            TZS {Number(kpis.current_payable_minor / 100).toLocaleString()}
                        </div>
                        <span className="text-xs text-slate-500 block mt-2">Ready for withdrawal</span>
                    </div>
                </div>

                {/* Tabs Navigation */}
                <div className="flex items-center gap-2 border-b border-slate-200 pb-2">
                    {[
                        { id: 'overview', title: 'Arrivals & Channels' },
                        { id: 'publishing', title: 'Property Marketplace Settings' },
                        { id: 'inventory', title: 'Centralized Room Inventory' },
                        { id: 'financials', title: 'Commission & Payout History' },
                    ].map((t) => (
                        <button
                            key={t.id}
                            onClick={() => setActiveTab(t.id as any)}
                            className={`px-4 py-2 text-xs font-bold rounded-xl transition ${
                                activeTab === t.id
                                    ? 'bg-slate-900 text-white shadow-sm'
                                    : 'text-slate-600 hover:bg-slate-100'
                            }`}
                        >
                            {t.title}
                        </button>
                    ))}
                </div>

                {/* TAB 1: OVERVIEW & ARRIVALS */}
                {activeTab === 'overview' && (
                    <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        {/* Today's Arrivals */}
                        <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                            <h3 className="font-bold text-sm text-slate-900 uppercase tracking-wider flex items-center justify-between">
                                <span>Today's Marketplace Arrivals</span>
                                <span className="bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded text-xs">{todayArrivals.length}</span>
                            </h3>

                            {todayArrivals.length === 0 ? (
                                <p className="text-xs text-slate-400 py-4 italic">No marketplace arrivals scheduled for today.</p>
                            ) : (
                                <div className="space-y-2">
                                    {todayArrivals.map((a) => (
                                        <div key={a.id} className="p-3 bg-slate-50 rounded-xl border border-slate-100 text-xs">
                                            <div className="flex justify-between font-bold text-slate-800">
                                                <span>{a.guest?.first_name} {a.guest?.last_name}</span>
                                                <span className="font-mono text-indigo-600">{a.ref_no}</span>
                                            </div>
                                            <span className="text-slate-500 block mt-1">Adults: {a.adults} • Nights: {a.check_in} to {a.check_out}</span>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>

                        {/* Today's Departures */}
                        <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                            <h3 className="font-bold text-sm text-slate-900 uppercase tracking-wider flex items-center justify-between">
                                <span>Today's Departures</span>
                                <span className="bg-amber-50 text-amber-700 px-2 py-0.5 rounded text-xs">{todayDepartures.length}</span>
                            </h3>

                            {todayDepartures.length === 0 ? (
                                <p className="text-xs text-slate-400 py-4 italic">No departures scheduled for today.</p>
                            ) : (
                                <div className="space-y-2">
                                    {todayDepartures.map((d) => (
                                        <div key={d.id} className="p-3 bg-slate-50 rounded-xl border border-slate-100 text-xs">
                                            <div className="flex justify-between font-bold text-slate-800">
                                                <span>{d.guest?.first_name} {d.guest?.last_name}</span>
                                                <span className="font-mono text-slate-600">{d.ref_no}</span>
                                            </div>
                                            <span className="text-slate-500 block mt-1">Check-out time: 10:00 AM</span>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>

                        {/* Channel Distribution */}
                        <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                            <h3 className="font-bold text-sm text-slate-900 uppercase tracking-wider">
                                Booking Channel Comparison
                            </h3>
                            <div className="space-y-3">
                                {channelStats.map((ch) => (
                                    <div key={ch.source} className="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-xs">
                                        <div>
                                            <span className="font-bold text-slate-800 uppercase block">{ch.source.replace('_', ' ')}</span>
                                            <span className="text-slate-400">{ch.count} reservations</span>
                                        </div>
                                        <span className="font-black text-slate-900">
                                            TZS {Number(ch.total_minor / 100).toLocaleString()}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                )}

                {/* TAB 2: PUBLISHING SETTINGS */}
                {activeTab === 'publishing' && (
                    <div className="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-sm max-w-4xl">
                        <div className="mb-6 pb-4 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <h3 className="font-black text-lg text-slate-900">Marketplace Publishing Configuration</h3>
                                <p className="text-xs text-slate-500">Configure how your hotel appears to public customers on THE INNS global marketplace.</p>
                            </div>
                            <span className="text-xs px-3 py-1 rounded-full font-bold bg-slate-100 text-slate-700">
                                Approval: {listing.approval_status.toUpperCase()}
                            </span>
                        </div>

                        <form onSubmit={submitListing} className="space-y-6 text-xs">
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Public Hotel Title *</label>
                                    <input 
                                        type="text" 
                                        value={listingData.title}
                                        onChange={(e) => setListingData('title', e.target.value)}
                                        className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3"
                                    />
                                </div>
                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Destination Hub *</label>
                                    <input 
                                        type="text" 
                                        value={listingData.destination}
                                        onChange={(e) => setListingData('destination', e.target.value)}
                                        className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3"
                                        placeholder="e.g. Zanzibar, Serengeti, Arusha"
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="block font-bold uppercase text-slate-600 mb-1">Headline Catchphrase</label>
                                <input 
                                    type="text" 
                                    value={listingData.headline}
                                    onChange={(e) => setListingData('headline', e.target.value)}
                                    className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3"
                                    placeholder="e.g. Authentic Luxury Safari Lodge overlooking Mara River"
                                />
                            </div>

                            <div>
                                <label className="block font-bold uppercase text-slate-600 mb-1">Marketing Description</label>
                                <textarea 
                                    rows={4}
                                    value={listingData.description}
                                    onChange={(e) => setListingData('description', e.target.value)}
                                    className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3"
                                />
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Accommodation Category</label>
                                    <select 
                                        value={listingData.property_category}
                                        onChange={(e) => setListingData('property_category', e.target.value)}
                                        className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3"
                                    >
                                        <option value="hotel">Hotel</option>
                                        <option value="resort">Resort</option>
                                        <option value="lodge">Safari Lodge</option>
                                        <option value="camp">Tented Camp</option>
                                        <option value="guest_house">Guest House</option>
                                        <option value="villa">Luxury Villa</option>
                                    </select>
                                </div>

                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Cancellation Policy</label>
                                    <select 
                                        value={listingData.cancellation_policy}
                                        onChange={(e) => setListingData('cancellation_policy', e.target.value)}
                                        className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3"
                                    >
                                        <option value="flexible">Flexible (48hr Full Refund)</option>
                                        <option value="moderate">Moderate (5 Days)</option>
                                        <option value="strict">Strict (14 Days)</option>
                                        <option value="non_refundable">Non-Refundable</option>
                                    </select>
                                </div>

                                <div className="flex flex-col justify-end">
                                    <label className="flex items-center gap-2 font-bold text-slate-800 cursor-pointer p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
                                        <input 
                                            type="checkbox"
                                            checked={listingData.is_published}
                                            onChange={(e) => setListingData('is_published', e.target.checked)}
                                            className="rounded text-indigo-600 focus:ring-indigo-500"
                                        />
                                        <span>Publish on Marketplace</span>
                                    </label>
                                </div>
                            </div>

                            {/* Google Maps Location Picker */}
                            <div className="pt-2">
                                <GoogleMapsLocationPicker
                                    latitude={listingData.latitude}
                                    longitude={listingData.longitude}
                                    address={listingData.address}
                                    city={listingData.city}
                                    region={listingData.region}
                                    street_neighbourhood={listingData.street_neighbourhood}
                                    country={listingData.country}
                                    placeId={listingData.place_id}
                                    searchUrl={listing.google_maps_search_url}
                                    directionsUrl={listing.google_maps_directions_url}
                                    onChange={(location) => {
                                        setListingData((prev: any) => ({
                                            ...prev,
                                            latitude: location.latitude,
                                            longitude: location.longitude,
                                            address: location.address || prev.address,
                                            city: location.city || prev.city,
                                            region: location.region || prev.region,
                                            street_neighbourhood: location.street_neighbourhood || prev.street_neighbourhood,
                                            country: location.country || prev.country,
                                            place_id: location.placeId || prev.place_id,
                                        }));
                                    }}
                                />
                            </div>

                            <button 
                                type="submit" 
                                disabled={savingListing}
                                className="px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs shadow-md transition"
                            >
                                {savingListing ? 'Saving Changes...' : 'Save Publishing Settings'}
                            </button>
                        </form>
                    </div>
                )}

                {/* TAB 3: CENTRALIZED INVENTORY */}
                {activeTab === 'inventory' && (
                    <div className="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                        <div>
                            <h3 className="font-bold text-base text-slate-900">Synchronized Room Inventory by Category</h3>
                            <p className="text-xs text-slate-500">Live operational counts shared across Front Desk, Walk-ins, and Online Marketplace</p>
                        </div>

                        <div className="border border-slate-200 rounded-2xl overflow-hidden">
                            <table className="w-full text-left text-xs">
                                <thead className="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="p-3">Room Type</th>
                                        <th className="p-3">Physical Rooms</th>
                                        <th className="p-3">Maintenance</th>
                                        <th className="p-3">Reserved</th>
                                        <th className="p-3">Occupied</th>
                                        <th className="p-3">Available Now</th>
                                        <th className="p-3">Marketplace Rate</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {roomCategories.map((rc) => (
                                        <tr key={rc.room_type_id}>
                                            <td className="p-3 font-bold text-slate-900">{rc.name} ({rc.code})</td>
                                            <td className="p-3 text-slate-700">{rc.total_physical_count}</td>
                                            <td className="p-3 text-amber-700">{rc.maintenance_count + rc.out_of_service_count}</td>
                                            <td className="p-3 text-slate-700">{rc.reserved_inventory}</td>
                                            <td className="p-3 text-slate-700">{rc.occupied_inventory}</td>
                                            <td className="p-3">
                                                {rc.available_inventory <= 0 ? (
                                                    <span className="text-rose-600 font-black">0 (SOLD OUT)</span>
                                                ) : (
                                                    <span className="text-emerald-600 font-black">{rc.available_inventory} Available</span>
                                                )}
                                            </td>
                                            <td className="p-3 font-mono font-bold text-slate-900">
                                                TZS {Number(rc.base_price_minor / 100).toLocaleString()}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {/* TAB 4: FINANCIALS & PAYOUTS */}
                {activeTab === 'financials' && (
                    <div className="space-y-6">
                        <div className="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
                            <h3 className="font-bold text-base text-slate-900 mb-4">Marketplace Commission Ledger</h3>
                            <div className="border border-slate-200 rounded-2xl overflow-hidden">
                                <table className="w-full text-left text-xs">
                                    <thead className="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                                        <tr>
                                            <th className="p-3">Booking Ref</th>
                                            <th className="p-3">Gross Value</th>
                                            <th className="p-3">Commission Rate</th>
                                            <th className="p-3">Commission Deducted</th>
                                            <th className="p-3">Net Settlement</th>
                                            <th className="p-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {recentCommissions.map((c) => (
                                            <tr key={c.id}>
                                                <td className="p-3 font-mono font-bold text-indigo-600">{c.booking_ref}</td>
                                                <td className="p-3">TZS {Number(c.gross_booking_value_minor / 100).toLocaleString()}</td>
                                                <td className="p-3">{c.commission_rate}%</td>
                                                <td className="p-3 text-amber-600 font-bold">TZS {Number(c.commission_amount_minor / 100).toLocaleString()}</td>
                                                <td className="p-3 font-bold text-emerald-600">TZS {Number(c.net_tenant_payable_minor / 100).toLocaleString()}</td>
                                                <td className="p-3 uppercase font-bold text-[10px]">{c.status}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                )}

                {/* Payout Request Modal */}
                {payoutModalOpen && (
                    <div className="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                        <div className="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-slate-200">
                            <div className="flex justify-between items-center mb-4">
                                <h3 className="font-bold text-lg text-slate-900">Request Settlement Payout</h3>
                                <button onClick={() => setPayoutModalOpen(false)} className="text-slate-400 hover:text-slate-600">
                                    <X className="w-5 h-5" />
                                </button>
                            </div>

                            <div className="p-3 rounded-xl bg-emerald-50 text-emerald-800 text-xs mb-4">
                                Available Balance: <strong>TZS {Number(kpis.current_payable_minor / 100).toLocaleString()}</strong>
                            </div>

                            <form onSubmit={submitPayout} className="space-y-4 text-xs">
                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Withdrawal Amount (TZS) *</label>
                                    <input 
                                        type="number" 
                                        required
                                        min={1000}
                                        max={kpis.current_payable_minor / 100}
                                        value={payoutData.amount}
                                        onChange={(e) => setPayoutData('amount', e.target.value)}
                                        className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3"
                                        placeholder="e.g. 500000"
                                    />
                                </div>

                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Disbursement Channel *</label>
                                    <select 
                                        value={payoutData.payout_method}
                                        onChange={(e) => setPayoutData('payout_method', e.target.value)}
                                        className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3"
                                    >
                                        <option value="bank_transfer">Direct Bank Transfer (CRDB, NMB, Standard Chartered)</option>
                                        <option value="mpesa">Vodacom M-Pesa Corporate</option>
                                        <option value="tigopesa">Tigo Pesa Business</option>
                                        <option value="airtelmoney">Airtel Money Enterprise</option>
                                    </select>
                                </div>

                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Account Holder Name *</label>
                                    <input 
                                        type="text" 
                                        required
                                        value={payoutData.account_name}
                                        onChange={(e) => setPayoutData('account_name', e.target.value)}
                                        className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3"
                                        placeholder="e.g. Serengeti Safari Collection Ltd"
                                    />
                                </div>

                                <div>
                                    <label className="block font-bold uppercase text-slate-600 mb-1">Account / Mobile Number *</label>
                                    <input 
                                        type="text" 
                                        required
                                        value={payoutData.account_number}
                                        onChange={(e) => setPayoutData('account_number', e.target.value)}
                                        className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3"
                                        placeholder="e.g. 0150123456789"
                                    />
                                </div>

                                <button 
                                    type="submit" 
                                    disabled={requestingPayout}
                                    className="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-sm shadow-md transition"
                                >
                                    {requestingPayout ? 'Submitting Request...' : 'Submit Payout Request'}
                                </button>
                            </form>
                        </div>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
