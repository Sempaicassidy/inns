import React, { useState, useEffect } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import MarketplaceLayout from '@/Layouts/MarketplaceLayout';
import { 
    Search as SearchIcon, 
    Filter, 
    MapPin, 
    Star, 
    Heart, 
    Wifi, 
    Utensils, 
    Waves, 
    Coffee, 
    SlidersHorizontal, 
    Building2, 
    Calendar, 
    Users, 
    LayoutGrid, 
    List, 
    Map as MapIcon, 
    X, 
    ArrowRight
} from 'lucide-react';
import { translations } from '@/Utils/marketplaceTranslations';
import DestinationPropertiesMap from '@/Components/DestinationPropertiesMap';
import { safeRoute } from '@/Utils/safeRoute';

interface Props {
    results: any[];
    filters: {
        destination?: string;
        check_in?: string;
        check_out?: string;
        adults?: number;
        children?: number;
        rooms?: number;
        min_price?: number;
        max_price?: number;
        category?: string;
        amenities?: string[];
        min_rating?: number;
        breakfast?: boolean;
        instant?: boolean;
        sort_by?: string;
    };
    locale?: string;
    currency?: string;
    totalResults: number;
    customer?: any;
}

export default function Search({
    results = [],
    filters = {},
    locale = 'en',
    currency = 'TZS',
    totalResults = 0,
    customer,
}: Props) {
    const t = translations[locale === 'sw' ? 'sw' : 'en'] || translations.en;
    const isSwahili = locale === 'sw';

    // Search filter parameters
    const [destination, setDestination] = useState(filters.destination || '');
    const [checkIn, setCheckIn] = useState(filters.check_in || new Date(Date.now() + 86400000).toISOString().split('T')[0]);
    const [checkOut, setCheckOut] = useState(filters.check_out || new Date(Date.now() + 86400000 * 3).toISOString().split('T')[0]);
    const [adults, setAdults] = useState(filters.adults || 2);
    const [rooms, setRooms] = useState(filters.rooms || 1);
    const [category, setCategory] = useState(filters.category || '');
    const [minPrice, setMinPrice] = useState(filters.min_price || '');
    const [maxPrice, setMaxPrice] = useState(filters.max_price || '');
    const [breakfast, setBreakfast] = useState(Boolean(filters.breakfast));
    const [instant, setInstant] = useState(Boolean(filters.instant));
    const [minRating, setMinRating] = useState(filters.min_rating || 0);
    const [sortBy, setSortBy] = useState(filters.sort_by || 'best_match');

    // Dual view mode: Grid vs List (persisted in localStorage)
    const [viewMode, setViewMode] = useState<'grid' | 'list'>('grid');
    const [showMapModal, setShowMapModal] = useState(false);
    const [wishlist, setWishlist] = useState<Record<string, boolean>>({});

    useEffect(() => {
        const savedView = localStorage.getItem('inns_mkt_view_mode') as 'grid' | 'list';
        if (savedView === 'grid' || savedView === 'list') {
            setViewMode(savedView);
        }
    }, []);

    const toggleViewMode = (mode: 'grid' | 'list') => {
        setViewMode(mode);
        localStorage.setItem('inns_mkt_view_mode', mode);
    };

    const toggleWishlist = (id: string, e: React.MouseEvent) => {
        e.preventDefault();
        e.stopPropagation();
        setWishlist((prev) => ({ ...prev, [id]: !prev[id] }));
    };

    const applyFilters = (e?: React.FormEvent) => {
        if (e) e.preventDefault();
        const searchPath = safeRoute('marketplace.search', undefined, '/marketplace/search');
        router.get(searchPath, {
            destination: destination || undefined,
            check_in: checkIn,
            check_out: checkOut,
            adults,
            rooms,
            category: category || undefined,
            min_price: minPrice || undefined,
            max_price: maxPrice || undefined,
            breakfast: breakfast ? 1 : undefined,
            instant: instant ? 1 : undefined,
            min_rating: minRating || undefined,
            sort_by: sortBy,
        }, { preserveState: true });
    };

    const clearAllFilters = () => {
        const searchPath = safeRoute('marketplace.search', undefined, '/marketplace/search');
        router.get(searchPath, {
            destination: destination || undefined,
            check_in: checkIn,
            check_out: checkOut,
        });
    };

    const formatPrice = (minorAmount: number, propCurrency: string = 'TZS') => {
        const major = minorAmount / 100;
        if (currency === 'USD') {
            const usdAmount = propCurrency === 'TZS' ? Math.round(major / 2600) : major;
            return `$${new Intl.NumberFormat('en-US').format(usdAmount)}`;
        }
        const tzsAmount = propCurrency === 'USD' ? Math.round(major * 2600) : major;
        return `TZS ${new Intl.NumberFormat('en-TZ').format(tzsAmount)}`;
    };

    return (
        <MarketplaceLayout customer={customer} locale={locale} currency={currency}>
            <Head>
                <title>{isSwahili ? 'Matokeo ya Utafutaji wa Hoteli | THE INNS' : 'Stays Worth Discovering | THE INNS'}</title>
            </Head>

            {/* TOP SEARCH ENGINE STRIP — THE INNS Deep Navy Blue (#1E3A5F) */}
            <div className="bg-[#1E3A5F] text-white py-4 border-b border-[#D4AF37]/30 shadow-md">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <form onSubmit={applyFilters} className="bg-white rounded-2xl p-2 sm:p-2.5 shadow-md flex flex-wrap lg:flex-nowrap items-center gap-2 text-slate-900 border border-slate-200">
                        {/* Destination */}
                        <div className="flex-1 min-w-[200px] px-3 py-1.5 border-b sm:border-b-0 sm:border-r border-slate-200">
                            <label className="block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                {t.destinationLabel}
                            </label>
                            <div className="flex items-center gap-2">
                                <MapPin className="w-4 h-4 text-[#D4AF37] shrink-0" />
                                <input
                                    type="text"
                                    value={destination}
                                    onChange={(e) => setDestination(e.target.value)}
                                    placeholder={t.destinationPlaceholder}
                                    className="w-full text-xs sm:text-sm font-semibold border-none p-0 focus:ring-0 placeholder:text-slate-400"
                                />
                            </div>
                        </div>

                        {/* Dates */}
                        <div className="w-36 px-3 py-1.5 border-r border-slate-200 hidden sm:block">
                            <label className="block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                {t.checkIn}
                            </label>
                            <input
                                type="date"
                                value={checkIn}
                                min={new Date().toISOString().split('T')[0]}
                                onChange={(e) => setCheckIn(e.target.value)}
                                className="w-full text-xs font-semibold border-none p-0 focus:ring-0 bg-transparent"
                            />
                        </div>

                        <div className="w-36 px-3 py-1.5 border-r border-slate-200 hidden sm:block">
                            <label className="block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                {t.checkOut}
                            </label>
                            <input
                                type="date"
                                value={checkOut}
                                min={checkIn || new Date().toISOString().split('T')[0]}
                                onChange={(e) => setCheckOut(e.target.value)}
                                className="w-full text-xs font-semibold border-none p-0 focus:ring-0 bg-transparent"
                            />
                        </div>

                        {/* Search Button */}
                        <button
                            type="submit"
                            className="w-full sm:w-auto px-6 py-3 bg-[#1E3A5F] hover:bg-[#152a45] text-white font-bold rounded-xl text-xs sm:text-sm flex items-center justify-center gap-2 transition shrink-0 cursor-pointer"
                        >
                            <SearchIcon className="w-4 h-4 text-[#D4AF37]" />
                            <span>{t.searchStays}</span>
                        </button>
                    </form>
                </div>
            </div>

            {/* MAIN CONTENT & SIDEBAR FILTERS */}
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <div className="grid grid-cols-1 lg:grid-cols-4 gap-8">
                    {/* LEFT SIDEBAR FILTERS */}
                    <div className="space-y-6">
                        <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-6">
                            {/* Filter Header */}
                            <div className="flex items-center justify-between pb-3 border-b border-slate-100">
                                <h3 className="font-serif font-black text-base text-[#1E3A5F] flex items-center gap-2">
                                    <SlidersHorizontal className="w-4 h-4 text-[#D4AF37]" />
                                    <span>{t.filters}</span>
                                </h3>
                                <button
                                    type="button"
                                    onClick={clearAllFilters}
                                    className="text-xs font-bold text-[#D4AF37] hover:underline cursor-pointer"
                                >
                                    {t.clearFilters}
                                </button>
                            </div>

                            {/* Active Destination Pill */}
                            {destination && (
                                <div>
                                    <span className="text-[10px] font-bold uppercase text-slate-400 block mb-1.5">
                                        Active Destination
                                    </span>
                                    <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#1E3A5F] text-white text-xs font-bold shadow-xs">
                                        <MapPin className="w-3 h-3 text-[#D4AF37]" />
                                        <span>{destination}</span>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setDestination('');
                                                const searchPath = safeRoute('marketplace.search', undefined, '/marketplace/search');
                                                router.get(searchPath, {
                                                    check_in: checkIn,
                                                    check_out: checkOut,
                                                });
                                            }}
                                            className="hover:text-red-300"
                                        >
                                            <X className="w-3 h-3" />
                                        </button>
                                    </span>
                                </div>
                            )}

                            {/* Price per night inputs */}
                            <div>
                                <label className="block text-xs font-bold uppercase text-slate-700 mb-2">
                                    {t.pricePerNight} ({currency})
                                </label>
                                <div className="grid grid-cols-2 gap-2 text-xs">
                                    <div>
                                        <span className="text-[10px] text-slate-400 block mb-0.5">Min</span>
                                        <input
                                            type="number"
                                            placeholder="50,000"
                                            value={minPrice}
                                            onChange={(e) => setMinPrice(e.target.value)}
                                            className="w-full rounded-xl border-slate-200 px-2.5 py-1.5 text-xs font-semibold"
                                        />
                                    </div>
                                    <div>
                                        <span className="text-[10px] text-slate-400 block mb-0.5">Max</span>
                                        <input
                                            type="number"
                                            placeholder="500,000"
                                            value={maxPrice}
                                            onChange={(e) => setMaxPrice(e.target.value)}
                                            className="w-full rounded-xl border-slate-200 px-2.5 py-1.5 text-xs font-semibold"
                                        />
                                    </div>
                                </div>
                            </div>

                            {/* Property Type Radio */}
                            <div className="pt-3 border-t border-slate-100">
                                <label className="block text-xs font-bold uppercase text-slate-700 mb-2.5">
                                    {t.propertyType}
                                </label>
                                <div className="space-y-2 text-xs">
                                    {[
                                        { label: 'Hotel', val: 'hotel' },
                                        { label: 'Resort', val: 'resort' },
                                        { label: 'Safari Lodge', val: 'lodge' },
                                        { label: 'Tented Camp', val: 'camp' },
                                    ].map((cat) => (
                                        <label key={cat.val} className="flex items-center justify-between text-slate-700 cursor-pointer">
                                            <span className="flex items-center gap-2">
                                                <input
                                                    type="radio"
                                                    name="category_filter"
                                                    checked={category === cat.val}
                                                    onChange={() => setCategory(category === cat.val ? '' : cat.val)}
                                                    className="text-[#1E3A5F] focus:ring-[#1E3A5F]"
                                                />
                                                <span>{cat.label}</span>
                                            </span>
                                        </label>
                                    ))}
                                </div>
                            </div>

                            {/* Verified Rating Filter */}
                            <div className="pt-3 border-t border-slate-100">
                                <label className="block text-xs font-bold uppercase text-slate-700 mb-2">
                                    {t.guestRating}
                                </label>
                                <div className="space-y-1.5 text-xs">
                                    {[4.8, 4.5, 4.0].map((r) => (
                                        <label key={r} className="flex items-center gap-2 cursor-pointer">
                                            <input
                                                type="radio"
                                                name="rating_filter"
                                                checked={minRating === r}
                                                onChange={() => setMinRating(minRating === r ? 0 : r)}
                                                className="text-[#1E3A5F] focus:ring-[#1E3A5F]"
                                            />
                                            <span className="font-semibold text-slate-700">{r}+ Excellent</span>
                                        </label>
                                    ))}
                                </div>
                            </div>

                            {/* Amenities & Booking Options */}
                            <div className="pt-3 border-t border-slate-100 space-y-2">
                                <label className="block text-xs font-bold uppercase text-slate-700 mb-1">
                                    {t.amenities}
                                </label>
                                <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        checked={breakfast}
                                        onChange={(e) => setBreakfast(e.target.checked)}
                                        className="rounded border-slate-300 text-[#1E3A5F] focus:ring-[#1E3A5F]"
                                    />
                                    <span>{t.breakfast} Included</span>
                                </label>
                                <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        checked={instant}
                                        onChange={(e) => setInstant(e.target.checked)}
                                        className="rounded border-slate-300 text-[#1E3A5F] focus:ring-[#1E3A5F]"
                                    />
                                    <span>Instant Confirmation</span>
                                </label>
                            </div>

                            {/* Apply Button */}
                            <button
                                type="button"
                                onClick={() => applyFilters()}
                                className="w-full py-2.5 bg-[#1E3A5F] hover:bg-[#152a45] text-white rounded-xl text-xs font-bold transition shadow-xs cursor-pointer"
                            >
                                {t.applyFilters}
                            </button>
                        </div>
                    </div>

                    {/* RIGHT MAIN RESULTS AREA */}
                    <div className="lg:col-span-3 space-y-6">
                        {/* Top Bar with Title, Counts, Map View & Sort Controls */}
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
                            <div>
                                <h1 className="font-serif font-black text-2xl sm:text-3xl text-[#1E3A5F]">
                                    {t.staysWorthDiscovering}
                                </h1>
                                <p className="text-xs sm:text-sm text-slate-500 mt-0.5">
                                    {t.showingHotelsIn
                                        .replace('{count}', String(totalResults))
                                        .replace('{destination}', destination || (isSwahili ? 'Tanzania nzima' : 'all of Tanzania'))}
                                </p>
                            </div>

                            <div className="flex items-center gap-3">
                                {/* Map View Button */}
                                <button
                                    type="button"
                                    onClick={() => setShowMapModal(true)}
                                    className="px-3.5 py-2 rounded-xl bg-white border border-slate-200 shadow-xs text-xs font-bold text-slate-700 hover:bg-slate-50 flex items-center gap-1.5 transition cursor-pointer"
                                >
                                    <MapIcon className="w-3.5 h-3.5 text-[#D4AF37]" />
                                    <span>{t.mapView}</span>
                                </button>

                                {/* Sort Dropdown */}
                                <div className="relative">
                                    <select
                                        value={sortBy}
                                        onChange={(e) => {
                                            setSortBy(e.target.value);
                                            const searchPath = safeRoute('marketplace.search', undefined, '/marketplace/search');
                                            router.get(searchPath, {
                                                destination: destination || undefined,
                                                check_in: checkIn,
                                                check_out: checkOut,
                                                sort_by: e.target.value,
                                                category: category || undefined,
                                                min_price: minPrice || undefined,
                                                max_price: maxPrice || undefined,
                                            }, { preserveState: true });
                                        }}
                                        className="rounded-xl border-slate-200 bg-white text-xs font-semibold py-2 pl-3 pr-8 shadow-xs focus:ring-[#1E3A5F]"
                                    >
                                        <option value="best_match">{t.bestMatch}</option>
                                        <option value="price_low">{t.priceLowToHigh}</option>
                                        <option value="price_high">{t.priceHighToLow}</option>
                                        <option value="rating">{t.highestRated}</option>
                                    </select>
                                </div>

                                {/* Grid vs List Toggle Buttons */}
                                <div className="hidden sm:flex items-center bg-white border border-slate-200 rounded-xl p-1 shadow-xs">
                                    <button
                                        type="button"
                                        onClick={() => toggleViewMode('grid')}
                                        className={`p-1.5 rounded-lg transition cursor-pointer ${
                                            viewMode === 'grid' ? 'bg-[#1E3A5F] text-white' : 'text-slate-500 hover:text-slate-900'
                                        }`}
                                        aria-label="Grid view"
                                    >
                                        <LayoutGrid className="w-4 h-4" />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => toggleViewMode('list')}
                                        className={`p-1.5 rounded-lg transition cursor-pointer ${
                                            viewMode === 'list' ? 'bg-[#1E3A5F] text-white' : 'text-slate-500 hover:text-slate-900'
                                        }`}
                                        aria-label="List view"
                                    >
                                        <List className="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        {/* RESULTS LIST / GRID */}
                        {results.length === 0 ? (
                            <div className="bg-white rounded-2xl p-12 text-center border border-slate-200 shadow-sm space-y-4">
                                <Building2 className="w-12 h-12 text-slate-300 mx-auto" />
                                <h3 className="font-serif font-bold text-lg text-slate-900">
                                    {isSwahili ? 'Hakuna hoteli zilizopatikana kwa vigezo hivi' : 'No properties matched your criteria'}
                                </h3>
                                <p className="text-xs text-slate-500 max-w-md mx-auto">
                                    {isSwahili 
                                        ? 'Jaribu kurekebisha tarehe zako au kuondoa baadhi ya vichujio ili kupata vyumba vilivyopo.'
                                        : 'Try adjusting your dates or relaxing your budget and category filters to discover available stays.'}
                                </p>
                                <button
                                    type="button"
                                    onClick={clearAllFilters}
                                    className="px-5 py-2.5 bg-[#1E3A5F] text-white rounded-xl text-xs font-bold cursor-pointer"
                                >
                                    {t.clearFilters}
                                </button>
                            </div>
                        ) : viewMode === 'grid' ? (
                            /* GRID VIEW */
                            <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                                {results.map((hotel) => {
                                    const isSoldOut = hotel.status_badge === 'Fully booked' || !hotel.is_available;
                                    const isLimited = hotel.status_badge === 'Limited Availability';

                                    return (
                                        <div
                                            key={hotel.id}
                                            className="bg-white rounded-2xl overflow-hidden border border-slate-200 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col group"
                                        >
                                            {/* Photo & Badges */}
                                            <div className="relative aspect-[16/10] overflow-hidden">
                                                <img
                                                    src={hotel.photos?.[0] || 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80'}
                                                    alt={hotel.title}
                                                    className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                                />

                                                {/* Availability Badge */}
                                                <div className="absolute top-3 left-3">
                                                    {isSoldOut ? (
                                                        <span className="px-2.5 py-1 rounded-md text-[11px] font-bold bg-[#DC2626] text-white shadow-xs">
                                                            {t.fullyBookedBadge}
                                                        </span>
                                                    ) : isLimited ? (
                                                        <span className="px-2.5 py-1 rounded-md text-[11px] font-bold bg-[#D4AF37] text-[#1E3A5F] shadow-xs">
                                                            {t.limitedAvailabilityBadge}
                                                        </span>
                                                    ) : (
                                                        <span className="px-2.5 py-1 rounded-md text-[11px] font-bold bg-[#16A34A] text-white shadow-xs">
                                                            {t.availableBadge}
                                                        </span>
                                                    )}
                                                </div>

                                                {/* Wishlist Button */}
                                                <button
                                                    type="button"
                                                    onClick={(e) => toggleWishlist(hotel.id, e)}
                                                    className="absolute top-3 right-3 w-8 h-8 rounded-full bg-white/85 hover:bg-white backdrop-blur-md flex items-center justify-center text-slate-700 transition shadow-xs cursor-pointer"
                                                >
                                                    <Heart
                                                        className={`w-4 h-4 ${
                                                            wishlist[hotel.id] ? 'fill-rose-500 text-rose-500' : 'text-slate-600'
                                                        }`}
                                                    />
                                                </button>
                                            </div>

                                            {/* Body */}
                                            <div className="p-4 flex-1 flex flex-col justify-between space-y-3">
                                                <div>
                                                    <div className="flex items-start justify-between gap-2">
                                                        <h3 className="font-serif font-bold text-base text-[#1E3A5F] leading-snug line-clamp-1">
                                                            {hotel.title}
                                                        </h3>
                                                        <div className="flex text-[#D4AF37] text-xs shrink-0">
                                                            {Array.from({ length: 5 }).map((_, i) => (
                                                                <span key={i}>
                                                                    {i < Math.floor(hotel.star_rating) ? '★' : '☆'}
                                                                </span>
                                                            ))}
                                                        </div>
                                                    </div>

                                                    <p className="text-xs text-slate-500 flex items-center gap-1 mt-1">
                                                        <MapPin className="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                                        <span className="truncate">{hotel.city}, {hotel.destination}</span>
                                                    </p>

                                                    <div className="flex items-center gap-1.5 mt-2">
                                                        <span className="px-1.5 py-0.5 rounded bg-[#16A34A] text-white text-[10px] font-bold">
                                                            {hotel.star_rating}
                                                        </span>
                                                        <span className="text-[11px] text-slate-500 font-medium">
                                                            ({hotel.review_count} {t.verifiedReviews})
                                                        </span>
                                                    </div>

                                                    <div className="flex flex-wrap gap-2 text-[11px] text-slate-600 mt-3 pt-2 border-t border-slate-100">
                                                        <span className="flex items-center gap-1">
                                                            <Wifi className="w-3 h-3 text-slate-400" />
                                                            Free WiFi
                                                        </span>
                                                        <span className="flex items-center gap-1">
                                                            <Coffee className="w-3 h-3 text-slate-400" />
                                                            Breakfast
                                                        </span>
                                                        <span className="flex items-center gap-1">
                                                            <Waves className="w-3 h-3 text-slate-400" />
                                                            Pool
                                                        </span>
                                                    </div>
                                                </div>

                                                <div className="pt-3 border-t border-slate-100 flex items-center justify-between">
                                                    <div>
                                                        <span className="text-sm sm:text-base font-extrabold text-[#1E3A5F]">
                                                            {formatPrice(hotel.min_price_minor, hotel.currency)}
                                                        </span>
                                                        <span className="text-[10px] text-slate-400 ml-1">/{t.perNight}</span>
                                                    </div>

                                                    {isSoldOut ? (
                                                        <span className="px-3.5 py-2 rounded-xl bg-slate-200 text-slate-400 font-bold text-xs cursor-not-allowed">
                                                            {t.unavailable}
                                                        </span>
                                                    ) : (
                                                        <Link
                                                            href={safeRoute('marketplace.hotel', { slug: hotel.slug }, `/marketplace/hotels/${hotel.slug}?check_in=${checkIn}&check_out=${checkOut}`)}
                                                            className="px-3.5 py-2 rounded-xl bg-[#1E3A5F] hover:bg-[#152a45] text-white font-bold text-xs flex items-center gap-1 transition shadow-xs"
                                                        >
                                                            <span>{t.viewDetails}</span>
                                                            <ArrowRight className="w-3.5 h-3.5 text-[#D4AF37]" />
                                                        </Link>
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        ) : (
                            /* LIST VIEW */
                            <div className="space-y-4">
                                {results.map((hotel) => {
                                    const isSoldOut = hotel.status_badge === 'Fully booked' || !hotel.is_available;
                                    const isLimited = hotel.status_badge === 'Limited Availability';

                                    return (
                                        <div
                                            key={hotel.id}
                                            className="bg-white rounded-2xl overflow-hidden border border-slate-200 shadow-sm hover:shadow-md transition flex flex-col sm:flex-row group"
                                        >
                                            <div className="sm:w-72 relative overflow-hidden aspect-[16/10] sm:aspect-auto">
                                                <img
                                                    src={hotel.photos?.[0] || 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80'}
                                                    alt={hotel.title}
                                                    className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                                />
                                                <div className="absolute top-3 left-3">
                                                    {isSoldOut ? (
                                                        <span className="px-2.5 py-1 rounded-md text-[11px] font-bold bg-[#DC2626] text-white">
                                                            {t.fullyBookedBadge}
                                                        </span>
                                                    ) : isLimited ? (
                                                        <span className="px-2.5 py-1 rounded-md text-[11px] font-bold bg-[#D4AF37] text-[#1E3A5F]">
                                                            {t.limitedAvailabilityBadge}
                                                        </span>
                                                    ) : (
                                                        <span className="px-2.5 py-1 rounded-md text-[11px] font-bold bg-[#16A34A] text-white">
                                                            {t.availableBadge}
                                                        </span>
                                                    )}
                                                </div>
                                            </div>

                                            <div className="p-5 flex-1 flex flex-col justify-between space-y-3">
                                                <div>
                                                    <div className="flex items-start justify-between gap-3">
                                                        <div>
                                                            <h3 className="font-serif font-black text-lg text-[#1E3A5F]">
                                                                {hotel.title}
                                                            </h3>
                                                            <p className="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                                                                <MapPin className="w-3.5 h-3.5 text-slate-400" />
                                                                <span>{hotel.city}, {hotel.destination}</span>
                                                            </p>
                                                        </div>
                                                        <div className="flex items-center gap-1.5">
                                                            <span className="px-2 py-0.5 rounded bg-[#16A34A] text-white text-xs font-bold">
                                                                {hotel.star_rating}
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <p className="text-xs text-slate-600 mt-2 line-clamp-2">
                                                        {hotel.headline || hotel.description}
                                                    </p>

                                                    <div className="flex flex-wrap gap-3 text-xs text-slate-600 mt-3">
                                                        <span className="flex items-center gap-1"><Wifi className="w-3 h-3 text-slate-400" /> Free WiFi</span>
                                                        <span className="flex items-center gap-1"><Coffee className="w-3 h-3 text-slate-400" /> Breakfast Included</span>
                                                        <span className="flex items-center gap-1"><Waves className="w-3 h-3 text-slate-400" /> Swimming Pool</span>
                                                    </div>
                                                </div>

                                                <div className="pt-3 border-t border-slate-100 flex items-center justify-between">
                                                    <div>
                                                        <span className="text-[10px] text-slate-400 uppercase font-medium block">Starting from</span>
                                                        <span className="text-lg font-black text-[#1E3A5F]">
                                                            {formatPrice(hotel.min_price_minor, hotel.currency)}
                                                        </span>
                                                        <span className="text-xs text-slate-400 ml-1">/{t.perNight}</span>
                                                    </div>

                                                    {isSoldOut ? (
                                                        <span className="px-5 py-2.5 rounded-xl bg-slate-200 text-slate-400 font-bold text-xs cursor-not-allowed">
                                                            {t.unavailable}
                                                        </span>
                                                    ) : (
                                                        <Link
                                                            href={safeRoute('marketplace.hotel', { slug: hotel.slug }, `/marketplace/hotels/${hotel.slug}?check_in=${checkIn}&check_out=${checkOut}`)}
                                                            className="px-5 py-2.5 rounded-xl bg-[#1E3A5F] hover:bg-[#152a45] text-white font-bold text-xs flex items-center gap-1.5 transition shadow-xs"
                                                        >
                                                            <span>{t.viewDetails}</span>
                                                            <ArrowRight className="w-3.5 h-3.5 text-[#D4AF37]" />
                                                        </Link>
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </div>
                </div>
            </div>

            {/* MAP VIEW MODAL */}
            {showMapModal && (
                <div className="fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-3 sm:p-6 animate-in fade-in duration-200">
                    <DestinationPropertiesMap
                        properties={results.map((h: any) => ({
                            id: String(h.id),
                            slug: h.slug,
                            title: h.title,
                            city: h.city,
                            destination: h.destination,
                            address: h.address,
                            street_neighbourhood: h.street_neighbourhood,
                            latitude: h.latitude,
                            longitude: h.longitude,
                            star_rating: h.star_rating,
                            price_tzs: h.min_price_minor ? h.min_price_minor / 100 : 150000,
                            image: h.photos?.[0],
                            is_available: h.is_available,
                            google_maps_search_url: h.google_maps_search_url,
                            google_maps_directions_url: h.google_maps_directions_url,
                        }))}
                        destinationName={destination || 'Tanzania'}
                        onClose={() => setShowMapModal(false)}
                        isSwahili={isSwahili}
                    />
                </div>
            )}
        </MarketplaceLayout>
    );
}
