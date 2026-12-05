import React, { useState, useEffect } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import MarketplaceLayout from '@/Layouts/MarketplaceLayout';
import { safeRoute } from '@/Utils/safeRoute';
import { 
    MapPin, 
    Star, 
    ShieldCheck, 
    Check, 
    Coffee, 
    Users, 
    Calendar, 
    Clock, 
    AlertCircle, 
    Info, 
    ChevronRight,
    Building2,
    BedDouble,
    Share2,
    Heart
} from 'lucide-react';
import PropertyLocationMap from '@/Components/PropertyLocationMap';

interface Props {
    hotel: {
        id: string;
        property_id: string;
        slug: string;
        title: string;
        headline: string;
        description: string;
        destination: string;
        address: string;
        city: string;
        region?: string;
        street_neighbourhood?: string;
        country: string;
        latitude?: number | null;
        longitude?: number | null;
        place_id?: string | null;
        google_maps_search_url?: string;
        google_maps_directions_url?: string;
        star_rating: number;
        review_count: number;
        photos: string[];
        amenities: string[];
        checkin_policy: string;
        checkout_policy: string;
        cancellation_policy: string;
        instant_booking: boolean;
        currency: string;
        reviews: any[];
    };
    roomCategories: any[];
    stayParams: {
        check_in: string;
        check_out: string;
        adults: number;
        rooms: number;
        nights: number;
    };
    locale?: string;
    customer?: any;
}

export default function HotelDetails({ hotel, roomCategories, stayParams, locale = 'en', customer }: Props) {
    const isSwahili = locale === 'sw';
    const [selectedPhoto, setSelectedPhoto] = useState(0);

    const [checkIn, setCheckIn] = useState(stayParams.check_in);
    const [checkOut, setCheckOut] = useState(stayParams.check_out);
    const [roomsCount, setRoomsCount] = useState(stayParams.rooms);

    useEffect(() => {
        if (typeof window !== 'undefined' && window.location.hash === '#room-selection') {
            const el = document.getElementById('room-selection');
            if (el) {
                setTimeout(() => {
                    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 150);
            }
        }
    }, []);

    const scrollToRoomSelection = (e: React.MouseEvent) => {
        e.preventDefault();
        const el = document.getElementById('room-selection');
        if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            if (window.history.pushState) {
                window.history.pushState(null, '', '#room-selection');
            }
        }
    };

    const updateStay = () => {
        router.get(safeRoute('marketplace.hotel', { slug: hotel.slug }, `/marketplace/hotels/${hotel.slug}`), {
            check_in: checkIn,
            check_out: checkOut,
            rooms: roomsCount,
        }, { preserveState: true });
    };

    return (
        <MarketplaceLayout customer={customer} locale={locale}>
            <Head title={`${hotel.title} - ${hotel.destination} | THE INNS`} />

            {/* Breadcrumb Header */}
            <div className="bg-white border-b border-slate-200 py-3">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between text-xs text-slate-500">
                    <div className="flex items-center gap-1.5">
                        <Link href={safeRoute('marketplace.index', undefined, '/marketplace')} className="hover:text-indigo-600 transition">Marketplace</Link>
                        <ChevronRight className="w-3.5 h-3.5" />
                        <Link href={safeRoute('marketplace.search', { destination: hotel.destination }, `/marketplace/search?destination=${encodeURIComponent(hotel.destination)}`)} className="hover:text-indigo-600 transition">
                            {hotel.destination}
                        </Link>
                        <ChevronRight className="w-3.5 h-3.5" />
                        <span className="font-semibold text-slate-900 truncate max-w-xs">{hotel.title}</span>
                    </div>

                    <div className="flex items-center gap-3">
                        <button className="flex items-center gap-1 text-slate-600 hover:text-slate-900 font-medium">
                            <Share2 className="w-3.5 h-3.5" />
                            <span>Share</span>
                        </button>
                    </div>
                </div>
            </div>

            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                {/* Title & Ratings Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                    <div>
                        <div className="flex items-center gap-2 mb-1">
                            <span className="bg-indigo-50 text-indigo-700 px-2.5 py-0.5 rounded text-[11px] font-bold uppercase tracking-wider">
                                Verified Property
                            </span>
                            <div className="flex items-center gap-1 text-amber-500 font-bold text-xs bg-amber-50 px-2 py-0.5 rounded">
                                <Star className="w-3.5 h-3.5 fill-amber-400" />
                                <span>{hotel.star_rating.toFixed(1)}</span>
                                <span className="text-slate-400 font-normal">({hotel.review_count} reviews)</span>
                            </div>
                        </div>
                        <h1 className="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">{hotel.title}</h1>
                        <p className="text-xs sm:text-sm text-slate-500 flex items-center gap-1 mt-1">
                            <MapPin className="w-4 h-4 text-slate-400 shrink-0" />
                            <span>{hotel.address || hotel.destination}, {hotel.city || hotel.destination}, {hotel.country}</span>
                        </p>
                    </div>

                    <div className="flex items-center gap-3">
                        <a 
                            href="#room-selection" 
                            onClick={scrollToRoomSelection}
                            className="px-6 py-3 bg-[#1E3A5F] hover:bg-[#152a45] text-white font-bold rounded-xl text-sm shadow-md transition flex items-center gap-1.5 cursor-pointer"
                        >
                            <span>{isSwahili ? 'Chagua Chumba Chako' : 'Reserve Room'}</span>
                            <ChevronRight className="w-4 h-4 text-[#D4AF37]" />
                        </a>
                    </div>
                </div>

                {/* Photo Gallery Grid */}
                <div className="grid grid-cols-1 md:grid-cols-4 gap-3 mb-10 rounded-2xl overflow-hidden aspect-[21/9] bg-slate-100">
                    <div className="md:col-span-2 md:row-span-2 relative h-full">
                        <img 
                            src={hotel.photos[selectedPhoto] || hotel.photos[0]} 
                            alt={hotel.title} 
                            className="w-full h-full object-cover"
                        />
                    </div>
                    {hotel.photos.slice(1, 5).map((p, idx) => (
                        <div 
                            key={idx} 
                            onClick={() => setSelectedPhoto(idx + 1)}
                            className="cursor-pointer overflow-hidden relative group"
                        >
                            <img 
                                src={p} 
                                alt={`${hotel.title} photo`} 
                                className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" 
                            />
                        </div>
                    ))}
                </div>

                {/* Main Content Split: Overview & Policies */}
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-10">
                    {/* Left 2 Cols: Description, Amenities & Available Rooms */}
                    <div className="lg:col-span-2 space-y-10">
                        {/* Description */}
                        <div>
                            <h2 className="text-xl font-bold text-slate-900 mb-3">{isSwahili ? 'Kuhusu Hoteli Hii' : 'About this property'}</h2>
                            <p className="text-sm text-slate-600 leading-relaxed whitespace-pre-line">
                                {hotel.description}
                            </p>
                        </div>

                        {/* Amenities */}
                        <div>
                            <h2 className="text-xl font-bold text-slate-900 mb-4">{isSwahili ? 'Vifaa na Huduma za Hoteli' : 'Property Amenities'}</h2>
                            <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                {hotel.amenities.map((item) => (
                                    <div key={item} className="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700">
                                        <Check className="w-4 h-4 text-emerald-600 shrink-0" />
                                        <span>{item}</span>
                                    </div>
                                ))}
                            </div>
                        </div>

                        {/* ROOM CATEGORIES & AVAILABILITY ENGINE */}
                        <div id="room-selection" className="pt-6 border-t border-slate-200">
                            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
                                <div>
                                    <h2 className="text-xl font-black text-slate-900 tracking-tight">
                                        {isSwahili ? 'Vyumba Vilivyopo' : 'Available Room Categories'}
                                    </h2>
                                    <p className="text-xs text-slate-500">
                                        {isSwahili ? `Kuanzia ${stayParams.check_in} hadi ${stayParams.check_out} (${stayParams.nights} usiku)` : `Stay: ${stayParams.check_in} to ${stayParams.check_out} (${stayParams.nights} night(s))`}
                                    </p>
                                </div>
                            </div>

                            {/* Room list */}
                            <div className="space-y-5">
                                {roomCategories.map((room) => (
                                    <div key={room.id} className="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition">
                                        <div className="flex flex-col md:flex-row justify-between gap-5">
                                            <div className="flex-1">
                                                <div className="flex items-center gap-2">
                                                    <h3 className="font-bold text-lg text-slate-900">{room.name}</h3>
                                                    <span className="text-xs text-slate-400 font-mono">({room.code})</span>
                                                </div>
                                                <p className="text-xs text-slate-500 mt-1">{room.description || 'Spacious accommodation equipped with luxury bedding, en-suite bathroom, and scenic views.'}</p>

                                                <div className="flex flex-wrap items-center gap-4 text-xs text-slate-600 mt-3 font-medium">
                                                    <span className="flex items-center gap-1"><Users className="w-3.5 h-3.5 text-slate-400" /> Max: {room.max_adults} Adults, {room.max_children} Children</span>
                                                    <span className="flex items-center gap-1"><BedDouble className="w-3.5 h-3.5 text-slate-400" /> Bed & Breakfast Included</span>
                                                </div>

                                                <div className="flex flex-wrap gap-1.5 mt-3">
                                                    {room.amenities.slice(0, 4).map((a: string) => (
                                                        <span key={a} className="text-[10px] bg-slate-100 text-slate-600 px-2 py-0.5 rounded font-medium">
                                                            {a}
                                                        </span>
                                                    ))}
                                                </div>

                                                {/* Live Inventory Status Pill */}
                                                <div className="mt-4">
                                                    {room.is_available ? (
                                                        <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                            <Check className="w-3.5 h-3.5" />
                                                            <span>{room.available_count} {room.available_count === 1 ? 'room remaining' : 'rooms available'}</span>
                                                        </span>
                                                    ) : (
                                                        <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                            <AlertCircle className="w-3.5 h-3.5" />
                                                            <span>FULLY BOOKED / SOLD OUT</span>
                                                        </span>
                                                    )}
                                                </div>
                                            </div>

                                            {/* Price & Checkout action */}
                                            <div className="md:w-56 flex flex-col justify-between items-end border-t md:border-t-0 md:border-l border-slate-100 pt-4 md:pt-0 md:pl-5">
                                                <div className="text-right">
                                                    <span className="text-[11px] text-slate-400 uppercase font-semibold">Total for {stayParams.nights} night(s)</span>
                                                    <div className="text-xl font-black text-[#1E3A5F]">
                                                        TZS {Number(room.stay_total_minor / 100).toLocaleString()}
                                                    </div>
                                                    <span className="text-xs text-slate-500">
                                                        (TZS {Number(room.price_minor / 100).toLocaleString()} / night)
                                                    </span>
                                                </div>

                                                {room.is_available ? (
                                                    <Link 
                                                        href={safeRoute('marketplace.checkout', {
                                                            listing_id: hotel.id,
                                                            room_type_id: room.id,
                                                            check_in: stayParams.check_in,
                                                            check_out: stayParams.check_out,
                                                            rooms: stayParams.rooms,
                                                            adults: stayParams.adults,
                                                        }, `/marketplace/checkout?listing_id=${hotel.id}&room_type_id=${room.id}&check_in=${stayParams.check_in}&check_out=${stayParams.check_out}&rooms=${stayParams.rooms}&adults=${stayParams.adults}`)}
                                                        className="mt-4 w-full py-2.5 text-center bg-[#1E3A5F] hover:bg-[#152a45] text-white rounded-xl text-xs font-bold shadow-md transition flex items-center justify-center gap-1.5"
                                                    >
                                                        <span>{isSwahili ? 'Hifadhi Chumba Hiki' : 'Reserve Room'}</span>
                                                        <ChevronRight className="w-4 h-4 text-[#D4AF37]" />
                                                    </Link>
                                                ) : (
                                                    <button 
                                                        disabled
                                                        className="mt-4 w-full py-2.5 text-center bg-slate-200 text-slate-400 rounded-xl text-xs font-bold cursor-not-allowed"
                                                    >
                                                        Sold Out
                                                    </button>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>

                        {/* Interactive Google Maps Property Location */}
                        <PropertyLocationMap
                            title={hotel.title}
                            address={hotel.address}
                            city={hotel.city}
                            region={hotel.region}
                            street_neighbourhood={hotel.street_neighbourhood}
                            country={hotel.country}
                            latitude={hotel.latitude}
                            longitude={hotel.longitude}
                            place_id={hotel.place_id}
                            searchUrl={hotel.google_maps_search_url}
                            directionsUrl={hotel.google_maps_directions_url}
                            isSwahili={isSwahili}
                        />
                    </div>

                    {/* Right 1 Col: Policies & Reservation Dates Summary */}
                    <div className="space-y-6">
                        {/* Stay Dates Box */}
                        <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                            <h3 className="font-bold text-slate-900 text-base">{isSwahili ? 'Tarehe za Kukaa' : 'Your Stay Dates'}</h3>
                            <div className="space-y-2">
                                <div>
                                    <label className="text-[11px] font-bold uppercase text-slate-500">Check-in</label>
                                    <input 
                                        type="date"
                                        value={checkIn}
                                        onChange={(e) => setCheckIn(e.target.value)}
                                        className="w-full text-xs border-slate-200 rounded-xl py-2 px-3"
                                    />
                                </div>
                                <div>
                                    <label className="text-[11px] font-bold uppercase text-slate-500">Check-out</label>
                                    <input 
                                        type="date"
                                        value={checkOut}
                                        min={checkIn}
                                        onChange={(e) => setCheckOut(e.target.value)}
                                        className="w-full text-xs border-slate-200 rounded-xl py-2 px-3"
                                    />
                                </div>
                            </div>
                            <button 
                                type="button" 
                                onClick={updateStay}
                                className="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition"
                            >
                                {isSwahili ? 'Sasisha Upatikanaji' : 'Update Availability'}
                            </button>
                        </div>

                        {/* Policies Card */}
                        <div className="bg-slate-50 p-5 rounded-2xl border border-slate-200 space-y-4">
                            <h3 className="font-bold text-slate-900 text-sm flex items-center gap-2">
                                <Info className="w-4 h-4 text-indigo-600" />
                                <span>{isSwahili ? 'Sera za Hoteli' : 'Hotel Policies'}</span>
                            </h3>

                            <div className="space-y-3 text-xs text-slate-600">
                                <div>
                                    <span className="font-bold text-slate-800 block">Check-in / Check-out</span>
                                    <p>{hotel.checkin_policy}</p>
                                    <p className="mt-0.5">{hotel.checkout_policy}</p>
                                </div>

                                <div>
                                    <span className="font-bold text-slate-800 block">Cancellation Policy</span>
                                    <span className="inline-block mt-1 px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold uppercase text-[10px]">
                                        {hotel.cancellation_policy}
                                    </span>
                                    <p className="mt-1">
                                        Free cancellation up to 48 hours before check-in date. Full refund supported.
                                    </p>
                                </div>

                                <div className="pt-2 border-t border-slate-200 flex items-center gap-1.5 text-emerald-600 font-medium">
                                    <ShieldCheck className="w-4 h-4 shrink-0" />
                                    <span>Verified Haula Commission & Payment Guarantee</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </MarketplaceLayout>
    );
}
