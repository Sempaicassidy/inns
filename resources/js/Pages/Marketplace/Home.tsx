import React, { useState, useEffect, useRef } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import MarketplaceLayout from '@/Layouts/MarketplaceLayout';
import {
    Search as SearchIcon,
    Calendar,
    User,
    MapPin,
    Star,
    Heart,
    Wifi,
    Utensils,
    Waves,
    Coffee,
    ChevronRight,
    ChevronLeft,
    ArrowRight,
    Sparkles,
    X,
    Plus,
    Minus,
    Filter,
    Map as MapIcon,
    ChevronDown,
    Play,
    ShieldCheck,
    Headphones,
    CreditCard,
    CheckCircle2,
    Building2,
    Send,
    RotateCcw
} from 'lucide-react';
import { translations } from '@/Utils/marketplaceTranslations';
import DestinationPropertiesMap from '@/Components/DestinationPropertiesMap';

interface DestinationItem {
    id?: number;
    name: string;
    slug: string;
    tagline?: string;
    description?: string;
    category?: string;
    image: string;
    gallery?: string[];
    count?: number;
    is_featured?: boolean;
}

interface Props {
    featuredListings: any[];
    destinations: DestinationItem[];
    categories: any[];
    autocomplete: string[];
    recentReviews: any[];
    locale?: string;
    currency?: string;
    stats: {
        total_hotels: number;
        active_rooms: number;
        destinations_count: number;
    };
    customer?: any;
    heroVideoUrl?: string | null;
}

const MIN_PRICE_RANGE = 50000;
const MAX_PRICE_RANGE = 5000000;
const DEFAULT_PRICE_RANGE = MAX_PRICE_RANGE;

export default function Home({
    featuredListings = [],
    destinations = [],
    categories = [],
    autocomplete = [],
    recentReviews = [],
    locale = 'en',
    currency = 'TZS',
    stats,
    customer,
    heroVideoUrl = null,
}: Props) {
    const t = translations[locale === 'sw' ? 'sw' : 'en'] || translations.en;
    const isSwahili = locale === 'sw';

    // Safe route helper
    const safeRoute = (name: string, params?: any, fallback?: string): string => {
        try {
            if (typeof window !== 'undefined' && typeof (window as any).route === 'function') {
                return (window as any).route(name, params);
            }
        } catch {
            // fallback
        }
        return fallback || '/';
    };

    // Hero Cinematic Slideshow Data (6 High-Resolution Slides)
    const heroSlides = [
        {
            id: 1,
            scriptAccent: 'Discover',
            title: 'Tanzania',
            titleSuffix: 'with THE INNS',
            subtitle: 'Find your perfect stay, explore breathtaking destinations and book with confidence.',
            image: 'https://images.unsplash.com/photo-1516426122078-c23e76319801?w=1920&auto=format&fit=crop&q=90',
            locationTag: 'Mount Kilimanjaro & Serengeti Plains',
        },
        {
            id: 2,
            scriptAccent: 'Unwind in',
            title: 'Zanzibar',
            titleSuffix: 'with THE INNS',
            subtitle: 'Pristine turquoise waters, spice island history and oceanfront luxury villas.',
            image: 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=1920&auto=format&fit=crop&q=90',
            locationTag: 'Kendwa & Nungwi Coral Beaches',
        },
        {
            id: 3,
            scriptAccent: 'Explore',
            title: 'Serengeti',
            titleSuffix: 'with THE INNS',
            subtitle: 'Witness the untamed Great Migration from world-class tented safari lodges.',
            image: 'https://images.unsplash.com/photo-1534567153574-2b12153a87f0?w=1920&auto=format&fit=crop&q=90',
            locationTag: 'Serengeti National Park Savanna',
        },
        {
            id: 4,
            scriptAccent: 'Experience',
            title: 'Ngorongoro',
            titleSuffix: 'with THE INNS',
            subtitle: 'Spectacular volcanic caldera vistas and highland sanctuary hospitality.',
            image: 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1920&auto=format&fit=crop&q=90',
            locationTag: 'Ngorongoro Conservation Highland',
        },
        {
            id: 5,
            scriptAccent: 'Discover',
            title: 'Dar es Salaam',
            titleSuffix: 'with THE INNS',
            subtitle: 'Dynamic metropolitan pulse, harbor sunsets and premier beachfront resorts.',
            image: 'https://images.unsplash.com/photo-1577717903315-1691ae25ab3f?w=1920&auto=format&fit=crop&q=90',
            locationTag: 'Masaki & Oysterbay Coastline',
        },
        {
            id: 6,
            scriptAccent: 'Journey to',
            title: 'Moshi & Kilimanjaro',
            titleSuffix: 'with THE INNS',
            subtitle: 'Expedition basecamps, coffee plantation estates and alpine tranquility.',
            image: 'https://images.unsplash.com/photo-1609198092458-38a293c7ac4b?w=1920&auto=format&fit=crop&q=90',
            locationTag: 'Kilimanjaro Foothills & Waterfalls',
        },
    ];

    // Slideshow state
    const [currentSlide, setCurrentSlide] = useState(0);
    const [isPaused, setIsPaused] = useState(false);
    const touchStartX = useRef<number | null>(null);

    // Video modal state
    const [showVideoModal, setShowVideoModal] = useState(false);
    const [isHeroVideoPaused, setIsHeroVideoPaused] = useState(false);
    const heroVideoRef = useRef<HTMLVideoElement>(null);
    const [prefersReducedMotion, setPrefersReducedMotion] = useState(false);

    useEffect(() => {
        if (typeof window !== 'undefined' && window.matchMedia) {
            setPrefersReducedMotion(window.matchMedia('(prefers-reduced-motion: reduce)').matches);
        }
    }, []);

    // Handle hash anchors on page load or navigation (e.g. #stays, #destinations, #experiences)
    useEffect(() => {
        if (typeof window !== 'undefined' && window.location.hash) {
            const hash = window.location.hash.replace('#', '');
            if (hash) {
                const timer = setTimeout(() => {
                    const el = document.getElementById(hash);
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }, 250);
                return () => clearTimeout(timer);
            }
        }
    }, []);

    // Scroll-reveal: observe all .reveal elements once mounted
    useEffect(() => {
        const elements = Array.from(document.querySelectorAll<HTMLElement>('.reveal'));
        if (elements.length === 0) return;

        if (typeof IntersectionObserver === 'undefined' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            elements.forEach((el) => el.classList.add('reveal-visible'));
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('reveal-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
        );

        elements.forEach((el) => observer.observe(el));
        return () => observer.disconnect();
    }, []);

    // Auto-advance slideshow (6.5s interval, pause on hover & tab switch)
    useEffect(() => {
        if (isPaused) return;

        const interval = setInterval(() => {
            setCurrentSlide((prev) => (prev + 1) % heroSlides.length);
        }, 6500);

        const handleVisibilityChange = () => {
            setIsPaused(document.visibilityState === 'hidden');
        };

        document.addEventListener('visibilitychange', handleVisibilityChange);

        return () => {
            clearInterval(interval);
            document.removeEventListener('visibilitychange', handleVisibilityChange);
        };
    }, [isPaused, heroSlides.length]);

    const prevSlide = () => {
        setCurrentSlide((prev) => (prev - 1 + heroSlides.length) % heroSlides.length);
    };

    const nextSlide = () => {
        setCurrentSlide((prev) => (prev + 1) % heroSlides.length);
    };

    const handleTouchStart = (e: React.TouchEvent) => {
        touchStartX.current = e.touches[0].clientX;
    };

    const handleTouchEnd = (e: React.TouchEvent) => {
        if (touchStartX.current === null) return;
        const touchEndX = e.changedTouches[0].clientX;
        const diff = touchStartX.current - touchEndX;

        if (diff > 50) {
            nextSlide(); // swipe left
        } else if (diff < -50) {
            prevSlide(); // swipe right
        }
        touchStartX.current = null;
    };

    // Search state
    const [destination, setDestination] = useState('');
    const [showAutocomplete, setShowAutocomplete] = useState(false);
    const [checkIn, setCheckIn] = useState(new Date(Date.now() + 86400000).toISOString().split('T')[0]);
    const [checkOut, setCheckOut] = useState(new Date(Date.now() + 86400000 * 3).toISOString().split('T')[0]);

    // Guests popover state
    const [showGuestsPopover, setShowGuestsPopover] = useState(false);
    const [adults, setAdults] = useState(2);
    const [children, setChildren] = useState(0);
    const [rooms, setRooms] = useState(1);

    // Filter & Sort state for Stays section
    const [selectedDestinationFilter, setSelectedDestinationFilter] = useState<string | null>(null);
    const [priceRange, setPriceRange] = useState<number>(DEFAULT_PRICE_RANGE);
    const [selectedTypes, setSelectedTypes] = useState<string[]>([]);
    const [sortBy, setSortBy] = useState<string>('best_match');
    const [hasUserFiltered, setHasUserFiltered] = useState<boolean>(false);
    const [showMapModal, setShowMapModal] = useState(false);

    // Master hotel inventory across Tanzania
    const backendHotels = featuredListings && featuredListings.length > 0 ? featuredListings.map((l: any) => ({
        id: String(l.id),
        slug: l.slug,
        title: l.title,
        destination: l.destination || l.city || 'Tanzania',
        location: `${l.city || l.destination || 'Tanzania'}`,
        city: l.city || l.destination || 'Tanzania',
        category: l.property_category || 'hotel',
        star_rating: l.star_rating || 5,
        review_count: l.review_count || 350,
        rating: 4.8,
        price_tzs: l.min_price_minor ? l.min_price_minor / 100 : 180000,
        price_usd: l.min_price_minor ? Math.round(l.min_price_minor / 100 / 2600) : 69,
        image: (l.photos && l.photos[0]) || 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80',
        status_badge: l.status_badge || (l.is_available ? 'Available' : 'Fully booked'),
        is_available: l.is_available !== false,
        amenities: (l.amenities && l.amenities.length > 0) ? l.amenities : ['Free WiFi', 'Pool', 'Breakfast'],
        latitude: l.latitude ?? null,
        longitude: l.longitude ?? null,
        place_id: l.place_id ?? null,
        street_neighbourhood: l.street_neighbourhood ?? null,
        google_maps_search_url: l.google_maps_search_url,
        google_maps_directions_url: l.google_maps_directions_url,
    })) : [];

    // Pure Database-Driven Hotel Inventory from MySQL
    const allHotels = backendHotels;

    // Real dynamic property counts for filters
    const propertyTypeCounts = {
        hotel: allHotels.filter(h => h.category === 'hotel').length,
        resort: allHotels.filter(h => h.category === 'resort').length,
        lodge: allHotels.filter(h => h.category === 'lodge').length,
        boutique: allHotels.filter(h => h.category === 'boutique').length,
    };

    // Dynamic filtering and sorting
    const filteredHotels = allHotels.filter((hotel) => {
        if (selectedDestinationFilter) {
            const destLower = selectedDestinationFilter.toLowerCase();
            const matchesDest = hotel.destination.toLowerCase().includes(destLower) ||
                hotel.city.toLowerCase().includes(destLower) ||
                hotel.location.toLowerCase().includes(destLower);
            if (!matchesDest) return false;
        }

        if (hotel.price_tzs > priceRange) {
            return false;
        }

        if (selectedTypes.length > 0) {
            if (!selectedTypes.includes(hotel.category)) {
                return false;
            }
        }

        return true;
    }).sort((a, b) => {
        if (sortBy === 'price_asc') return a.price_tzs - b.price_tzs;
        if (sortBy === 'price_desc') return b.price_tzs - a.price_tzs;
        if (sortBy === 'rating') return b.rating - a.rating;
        return 0;
    });

    const displayedHotels = filteredHotels;

    // Wishlist simulation state
    const [wishlist, setWishlist] = useState<Record<string, boolean>>({});

    const toggleWishlist = (id: string, e: React.MouseEvent) => {
        e.preventDefault();
        e.stopPropagation();
        setWishlist((prev) => ({ ...prev, [id]: !prev[id] }));
    };

    // Newsletter subscription state
    const [newsletterEmail, setNewsletterEmail] = useState('');
    const [subscribedSuccess, setSubscribedSuccess] = useState(false);

    const handleNewsletterSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (newsletterEmail) {
            setSubscribedSuccess(true);
            setTimeout(() => setSubscribedSuccess(false), 5000);
            setNewsletterEmail('');
        }
    };

    // Filtered autocomplete items
    const filteredSuggestions = autocomplete.filter((item) =>
        item.toLowerCase().includes(destination.toLowerCase())
    ).slice(0, 6);

    const handleSearchSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        const searchPath = safeRoute('marketplace.search', undefined, '/marketplace/search');
        router.get(searchPath, {
            destination: destination || undefined,
            check_in: checkIn,
            check_out: checkOut,
            adults,
            children,
            rooms,
        });
    };

    // 5 Primary Tanzanian Destinations matching Mockup
    const topFiveDestinations = destinations.slice(0, 5);

    return (
        <MarketplaceLayout customer={customer} locale={locale} currency={currency}>
            <Head>
                <title>{isSwahili ? 'THE INNS — Soko la Hoteli na Malazi Tanzania' : 'THE INNS — Discover Tanzania with THE INNS | Premium African Hospitality'}</title>
                <meta name="description" content="Find your perfect stay, explore breathtaking destinations across Tanzania and book with confidence on THE INNS global hospitality marketplace." />
            </Head>

            {/* 1. CINEMATIC HERO SLIDESHOW SECTION */}
            <div
                className="relative isolate overflow-hidden min-h-[580px] sm:min-h-[640px] lg:min-h-[700px] flex items-center justify-center select-none"
                onMouseEnter={() => setIsPaused(true)}
                onMouseLeave={() => setIsPaused(false)}
                onTouchStart={handleTouchStart}
                onTouchEnd={handleTouchEnd}
            >
                {/* Background: admin-configured video on desktop, image slideshow fallback */}
                {heroVideoUrl ? (
                    <>
                        {/* Mobile image fallback */}
                        <img
                            src={heroSlides[0].image}
                            alt={heroSlides[0].title}
                            className="absolute inset-0 h-full w-full object-cover object-center sm:hidden"
                        />
                        <video
                            ref={heroVideoRef}
                            className="absolute inset-0 hidden sm:block h-full w-full object-cover"
                            src={heroVideoUrl}
                            poster={heroSlides[0].image}
                            autoPlay={!prefersReducedMotion}
                            muted
                            loop
                            playsInline
                            preload="metadata"
                        />
                    </>
                ) : (
                    heroSlides.map((slide, index) => (
                        <div
                            key={slide.id}
                            className={`absolute inset-0 transition-opacity duration-1000 ease-in-out ${index === currentSlide ? 'opacity-100 z-0' : 'opacity-0 -z-10 pointer-events-none'
                                }`}
                        >
                            <img
                                src={slide.image}
                                alt={slide.title}
                                className="h-full w-full object-cover object-center transform scale-100 transition-transform duration-[8000ms] ease-out"
                            />
                            {/* Film Readability Gradient */}
                            <div className="absolute inset-0 bg-gradient-to-r from-black/75 via-black/45 to-black/30" />
                            <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-black/30" />
                        </div>
                    ))
                )}
                {/* Readability overlays (shared by video & slideshow) */}
                <div className="absolute inset-0 bg-gradient-to-r from-black/75 via-black/45 to-black/30 pointer-events-none" />
                <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-black/30 pointer-events-none" />

                {/* Hero video play/pause control */}
                {heroVideoUrl && (
                    <button
                        type="button"
                        onClick={() => {
                            const video = heroVideoRef.current;
                            if (!video) return;
                            if (video.paused) {
                                video.play().catch(() => { });
                                setIsHeroVideoPaused(false);
                            } else {
                                video.pause();
                                setIsHeroVideoPaused(true);
                            }
                        }}
                        className="absolute bottom-16 sm:bottom-20 right-6 sm:right-12 z-30 w-11 h-11 rounded-full bg-black/35 hover:bg-black/65 backdrop-blur-md border border-white/25 flex items-center justify-center text-white transition cursor-pointer shadow-lg"
                        aria-label={isHeroVideoPaused ? 'Play background video' : 'Pause background video'}
                    >
                        {isHeroVideoPaused ? <Play className="w-5 h-5 fill-white" /> : <span className="flex gap-1"><span className="w-1 h-4 bg-white rounded-sm" /><span className="w-1 h-4 bg-white rounded-sm" /></span>}
                    </button>
                )}

                {/* Tropical Leaf Accent Framing on Top Corners */}
                <div className="absolute top-0 left-0 w-48 h-48 opacity-25 pointer-events-none bg-contain bg-no-repeat z-10 hidden sm:block"
                    style={{
                        backgroundImage: `url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100' fill='%23123D32'%3E%3Cpath d='M0 0 C30 20 50 60 40 100 C60 50 80 30 100 0 Z'/%3E%3C/svg%3E")`
                    }}
                />
                <div className="absolute top-0 right-0 w-48 h-48 opacity-25 pointer-events-none bg-contain bg-no-repeat z-10 hidden sm:block transform scale-x-[-1]"
                    style={{
                        backgroundImage: `url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100' fill='%23123D32'%3E%3Cpath d='M0 0 C30 20 50 60 40 100 C60 50 80 30 100 0 Z'/%3E%3C/svg%3E")`
                    }}
                />

                {/* SLIDESHOW PREV & NEXT ARROWS (slideshow mode only) */}
                {!heroVideoUrl && (
                    <>
                        <button
                            type="button"
                            onClick={prevSlide}
                            className="absolute left-4 sm:left-8 top-1/2 -translate-y-1/2 z-30 w-11 h-11 rounded-full bg-black/35 hover:bg-black/65 backdrop-blur-md border border-white/25 flex items-center justify-center text-white transition transform hover:scale-110 cursor-pointer shadow-lg"
                            aria-label="Previous Slide"
                        >
                            <ChevronLeft className="w-6 h-6" />
                        </button>
                        <button
                            type="button"
                            onClick={nextSlide}
                            className="absolute right-4 sm:right-8 top-1/2 -translate-y-1/2 z-30 w-11 h-11 rounded-full bg-black/35 hover:bg-black/65 backdrop-blur-md border border-white/25 flex items-center justify-center text-white transition transform hover:scale-110 cursor-pointer shadow-lg"
                            aria-label="Next Slide"
                        >
                            <ChevronRight className="w-6 h-6" />
                        </button>
                    </>
                )}

                {/* SLIDE INDICATORS (BOTTOM LEFT, slideshow mode only) */}
                {!heroVideoUrl && (
                    <div className="absolute bottom-16 sm:bottom-20 left-6 sm:left-12 z-30 flex items-center gap-2">
                        {heroSlides.map((_, idx) => (
                            <button
                                key={idx}
                                type="button"
                                onClick={() => setCurrentSlide(idx)}
                                className={`transition-all duration-300 rounded-full h-1.5 cursor-pointer ${idx === currentSlide
                                    ? 'w-8 bg-[#D4AF37]'
                                    : 'w-2 bg-white/50 hover:bg-white'
                                    }`}
                                aria-label={`Go to slide ${idx + 1}`}
                            />
                        ))}
                    </div>
                )}

                {/* HERO CONTENT CONTAINER */}
                <div className="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 w-full py-16 sm:py-24 z-20">
                    <div className="max-w-3xl mb-8 sm:mb-10 animate-in fade-in duration-700">
                        {/* Script Accent: "Discover" */}
                        <span className="font-script text-3xl sm:text-4xl lg:text-5xl text-[#D4AF37] block mb-1 drop-shadow-md">
                            {heroSlides[currentSlide].scriptAccent}
                        </span>

                        {/* Master Serif Headline */}
                        <h1 className="font-serif font-black text-4xl sm:text-6xl lg:text-7xl text-white tracking-tight leading-[1.08] drop-shadow-lg">
                            {heroSlides[currentSlide].title} <span className="text-[#D4AF37] font-black">{heroSlides[currentSlide].titleSuffix}</span>
                        </h1>

                        <p className="mt-4 text-base sm:text-lg lg:text-xl text-white/95 font-medium drop-shadow-md max-w-2xl leading-relaxed">
                            {heroSlides[currentSlide].subtitle}
                        </p>

                        {/* Watch Our Story Button (shown when an admin story video is configured) */}
                        {heroVideoUrl && (
                            <div className="mt-5">
                                <button
                                    type="button"
                                    onClick={() => setShowVideoModal(true)}
                                    className="inline-flex items-center gap-2.5 px-4 py-2 rounded-full bg-black/40 hover:bg-black/60 backdrop-blur-md border border-white/30 text-white text-xs sm:text-sm font-semibold transition transform hover:scale-105 cursor-pointer shadow-md"
                                >
                                    <span className="w-6 h-6 rounded-full bg-[#D4AF37] text-slate-950 flex items-center justify-center">
                                        <Play className="w-3 h-3 fill-slate-950 translate-x-0.5" />
                                    </span>
                                    <span>{isSwahili ? 'Tazama hadithi yetu' : 'Watch our story'}</span>
                                </button>
                            </div>
                        )}
                    </div>

                    {/* 2. FLOATING SEARCH BAR — EXACT GLOWING CAPSULE FROM MOCKUP */}
                    <div className="relative z-30 max-w-5xl">
                        <form
                            onSubmit={handleSearchSubmit}
                            className="bg-white/95 backdrop-blur-md rounded-2xl lg:rounded-full p-2.5 sm:p-3 shadow-[0_12px_45px_rgba(229,169,60,0.28)] border border-white/80 flex flex-col lg:flex-row items-stretch lg:items-center gap-2"
                        >
                            {/* Destination Field with Autocomplete */}
                            <div className="relative flex-1 px-4 py-1.5 border-b lg:border-b-0 lg:border-r border-slate-200">
                                <label className="block text-[11px] font-bold text-slate-800 leading-tight">
                                    Destination
                                </label>
                                <div className="flex items-center gap-2 mt-0.5">
                                    <MapPin className="w-4 h-4 text-slate-400 shrink-0" />
                                    <input
                                        type="text"
                                        value={destination}
                                        onChange={(e) => {
                                            setDestination(e.target.value);
                                            setShowAutocomplete(true);
                                        }}
                                        onFocus={() => setShowAutocomplete(true)}
                                        placeholder="e.g. Zanzibar, Dar es Salaam..."
                                        className="w-full text-xs sm:text-sm font-medium text-slate-900 border-none p-0 focus:ring-0 placeholder:text-slate-400 bg-transparent"
                                    />
                                    {destination && (
                                        <button
                                            type="button"
                                            onClick={() => setDestination('')}
                                            className="text-slate-400 hover:text-slate-600"
                                        >
                                            <X className="w-3.5 h-3.5" />
                                        </button>
                                    )}
                                </div>

                                {/* Autocomplete Dropdown */}
                                {showAutocomplete && filteredSuggestions.length > 0 && (
                                    <div className="absolute left-0 right-0 top-full mt-2 bg-white rounded-2xl shadow-xl border border-slate-200 p-2 z-50">
                                        <div className="text-[10px] uppercase font-bold text-slate-400 px-3 py-1">
                                            Popular Suggestions
                                        </div>
                                        {filteredSuggestions.map((item, idx) => (
                                            <button
                                                key={idx}
                                                type="button"
                                                onClick={() => {
                                                    setDestination(item);
                                                    setShowAutocomplete(false);
                                                }}
                                                className="w-full text-left px-3 py-2 rounded-xl text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-100 flex items-center gap-2"
                                            >
                                                <MapPin className="w-3.5 h-3.5 text-[#D4AF37]" />
                                                <span>{item}</span>
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>

                            {/* Check-in Date */}
                            <div className="flex-1 px-4 py-1.5 border-b lg:border-b-0 lg:border-r border-slate-200">
                                <label className="block text-[11px] font-bold text-slate-800 leading-tight">
                                    Check-in
                                </label>
                                <div className="flex items-center gap-2 mt-0.5">
                                    <Calendar className="w-4 h-4 text-slate-400 shrink-0" />
                                    <input
                                        type="date"
                                        value={checkIn}
                                        min={new Date().toISOString().split('T')[0]}
                                        onChange={(e) => setCheckIn(e.target.value)}
                                        className="w-full text-xs sm:text-sm font-medium text-slate-900 border-none p-0 focus:ring-0 bg-transparent cursor-pointer"
                                    />
                                </div>
                            </div>

                            {/* Check-out Date */}
                            <div className="flex-1 px-4 py-1.5 border-b lg:border-b-0 lg:border-r border-slate-200">
                                <label className="block text-[11px] font-bold text-slate-800 leading-tight">
                                    Check-out
                                </label>
                                <div className="flex items-center gap-2 mt-0.5">
                                    <Calendar className="w-4 h-4 text-slate-400 shrink-0" />
                                    <input
                                        type="date"
                                        value={checkOut}
                                        min={checkIn || new Date().toISOString().split('T')[0]}
                                        onChange={(e) => setCheckOut(e.target.value)}
                                        className="w-full text-xs sm:text-sm font-medium text-slate-900 border-none p-0 focus:ring-0 bg-transparent cursor-pointer"
                                    />
                                </div>
                            </div>

                            {/* Guests & Rooms Popover */}
                            <div className="relative flex-1 px-4 py-1.5">
                                <label className="block text-[11px] font-bold text-slate-800 leading-tight">
                                    Guests & rooms
                                </label>
                                <button
                                    type="button"
                                    onClick={() => setShowGuestsPopover(!showGuestsPopover)}
                                    className="w-full flex items-center justify-between text-left text-xs sm:text-sm font-medium text-slate-900 cursor-pointer mt-0.5"
                                >
                                    <span className="flex items-center gap-2 truncate">
                                        <User className="w-4 h-4 text-slate-400 shrink-0" />
                                        <span>
                                            {adults + children} guests, {rooms} {rooms === 1 ? 'room' : 'rooms'}
                                        </span>
                                    </span>
                                    <ChevronDown className="w-3.5 h-3.5 text-slate-400 ml-1" />
                                </button>

                                {/* Stepper popover */}
                                {showGuestsPopover && (
                                    <div className="absolute right-0 left-0 lg:left-auto lg:w-72 top-full mt-2 bg-white rounded-2xl shadow-xl border border-slate-200 p-4 z-50 space-y-4">
                                        <div className="flex items-center justify-between">
                                            <div>
                                                <span className="text-xs font-bold text-slate-900 block">{t.adults}</span>
                                                <span className="text-[10px] text-slate-400">Ages 18 or above</span>
                                            </div>
                                            <div className="flex items-center gap-2.5">
                                                <button
                                                    type="button"
                                                    disabled={adults <= 1}
                                                    onClick={() => setAdults(Math.max(1, adults - 1))}
                                                    className="w-7 h-7 rounded-lg border border-slate-300 flex items-center justify-center text-slate-600 disabled:opacity-30"
                                                >
                                                    <Minus className="w-3 h-3" />
                                                </button>
                                                <span className="text-xs font-bold w-4 text-center">{adults}</span>
                                                <button
                                                    type="button"
                                                    onClick={() => setAdults(adults + 1)}
                                                    className="w-7 h-7 rounded-lg border border-slate-300 flex items-center justify-center text-slate-600"
                                                >
                                                    <Plus className="w-3 h-3" />
                                                </button>
                                            </div>
                                        </div>

                                        <div className="flex items-center justify-between">
                                            <div>
                                                <span className="text-xs font-bold text-slate-900 block">{t.children}</span>
                                                <span className="text-[10px] text-slate-400">Ages 0–17</span>
                                            </div>
                                            <div className="flex items-center gap-2.5">
                                                <button
                                                    type="button"
                                                    disabled={children <= 0}
                                                    onClick={() => setChildren(Math.max(0, children - 1))}
                                                    className="w-7 h-7 rounded-lg border border-slate-300 flex items-center justify-center text-slate-600 disabled:opacity-30"
                                                >
                                                    <Minus className="w-3 h-3" />
                                                </button>
                                                <span className="text-xs font-bold w-4 text-center">{children}</span>
                                                <button
                                                    type="button"
                                                    onClick={() => setChildren(children + 1)}
                                                    className="w-7 h-7 rounded-lg border border-slate-300 flex items-center justify-center text-slate-600"
                                                >
                                                    <Plus className="w-3 h-3" />
                                                </button>
                                            </div>
                                        </div>

                                        <div className="flex items-center justify-between">
                                            <div>
                                                <span className="text-xs font-bold text-slate-900 block">{t.rooms}</span>
                                                <span className="text-[10px] text-slate-400">Total rooms</span>
                                            </div>
                                            <div className="flex items-center gap-2.5">
                                                <button
                                                    type="button"
                                                    disabled={rooms <= 1}
                                                    onClick={() => setRooms(Math.max(1, rooms - 1))}
                                                    className="w-7 h-7 rounded-lg border border-slate-300 flex items-center justify-center text-slate-600 disabled:opacity-30"
                                                >
                                                    <Minus className="w-3 h-3" />
                                                </button>
                                                <span className="text-xs font-bold w-4 text-center">{rooms}</span>
                                                <button
                                                    type="button"
                                                    onClick={() => setRooms(rooms + 1)}
                                                    className="w-7 h-7 rounded-lg border border-slate-300 flex items-center justify-center text-slate-600"
                                                >
                                                    <Plus className="w-3 h-3" />
                                                </button>
                                            </div>
                                        </div>

                                        <button
                                            type="button"
                                            onClick={() => setShowGuestsPopover(false)}
                                            className="w-full py-2 bg-[#1E3A5F] text-white rounded-xl text-xs font-bold"
                                        >
                                            Done
                                        </button>
                                    </div>
                                )}
                            </div>

                            {/* SEARCH STAYS BUTTON — GOLDEN AMBER (#D4AF37 / #D4AF37) */}
                            <button
                                type="submit"
                                className="px-8 py-3.5 bg-[#D4AF37] hover:bg-[#D4AF37] text-slate-950 rounded-xl lg:rounded-full font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition shadow-md shrink-0 cursor-pointer"
                            >
                                <SearchIcon className="w-4 h-4 text-slate-950" />
                                <span>Search stays</span>
                            </button>
                        </form>
                    </div>
                </div>

                {/* BOTTOM CURVED DIVIDER TO WARM IVORY BODY */}
                <div className="absolute bottom-0 left-0 right-0 h-10 sm:h-14 overflow-hidden pointer-events-none z-10">
                    <svg viewBox="0 0 1200 120" preserveAspectRatio="none" className="w-full h-full text-[#F8FAFC] fill-current">
                        <path d="M0,0 C300,90 900,90 1200,0 L1200,120 L0,120 Z"></path>
                    </svg>
                </div>
            </div>

            {/* 2. POPULAR DESTINATIONS SECTION (EXACT MOCKUP MATCH: 5 CARDS) */}
            <section id="destinations" className="reveal max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 pt-8 pb-12 sm:pb-16">
                <div className="flex items-end justify-between mb-6 sm:mb-8">
                    <div>
                        <span className="text-[11px] font-bold uppercase tracking-[0.22em] text-[#D4AF37] block mb-1.5">
                            — EXPLORE TANZANIA —
                        </span>
                        <h2 className="font-serif font-black text-2xl sm:text-3xl lg:text-4xl text-[#1E3A5F] tracking-tight">
                            Popular Destinations
                        </h2>
                    </div>

                    <Link
                        href={safeRoute('marketplace.search', undefined, '/marketplace/search')}
                        className="text-xs sm:text-sm font-bold text-[#1E3A5F] hover:text-[#D4AF37] flex items-center gap-1 transition"
                    >
                        <span>View all destinations</span>
                        <ArrowRight className="w-4 h-4" />
                    </Link>
                </div>

                {/* 5 Destination Cards (Matching Mockup: Zanzibar, Dar es Salaam, Arusha, Moshi, Dodoma) */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4 sm:gap-5">
                    {topFiveDestinations.map((dest, idx) => (
                        <Link
                            key={dest.id || idx}
                            href={safeRoute('marketplace.search', { destination: dest.name }, `/marketplace/search?destination=${encodeURIComponent(dest.name)}`)}
                            className="reveal group relative rounded-2xl overflow-hidden shadow-xs hover:shadow-xl transition-all duration-300 aspect-[16/10] sm:aspect-[4/3] flex flex-col justify-end p-4 border border-slate-200/80"
                            style={{ '--reveal-delay': `${idx * 80}ms` } as React.CSSProperties}
                        >
                            {/* Destination Photo */}
                            <img
                                src={dest.image}
                                alt={dest.name}
                                className="absolute inset-0 h-full w-full object-cover group-hover:scale-105 transition-transform duration-500"
                            />
                            {/* Rich dark gradient for readability */}
                            <div className="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent" />

                            <div className="relative z-10 flex items-end justify-between w-full text-white">
                                <div>
                                    <div className="flex items-center gap-1.5 font-bold text-sm sm:text-base">
                                        <MapPin className="w-3.5 h-3.5 text-[#D4AF37] shrink-0" />
                                        <span>{dest.name}</span>
                                    </div>
                                    <span className="text-[11px] text-white/80 font-medium block mt-0.5">
                                        {dest.count ? `${dest.count}+ hotels` : (idx === 0 ? '80+ hotels' : idx === 1 ? '120+ hotels' : idx === 2 ? '90+ hotels' : idx === 3 ? '70+ hotels' : '40+ hotels')}
                                    </span>
                                </div>

                                <div className="w-7 h-7 rounded-full bg-white text-slate-900 flex items-center justify-center shrink-0 group-hover:translate-x-1 group-hover:bg-[#D4AF37] transition-all shadow-md">
                                    <ArrowRight className="w-3.5 h-3.5" />
                                </div>
                            </div>
                        </Link>
                    ))}
                </div>
            </section>

            {/* 3. VALUE PROPOSITION STRIP ("WHY BOOK WITH THE INNS") */}
            <section className="reveal max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 pb-12 sm:pb-16">
                <div className="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div className="flex items-center gap-3.5">
                        <div className="w-12 h-12 rounded-xl bg-[#1E3A5F]/10 text-[#1E3A5F] flex items-center justify-center shrink-0">
                            <ShieldCheck className="w-6 h-6 text-[#1E3A5F]" />
                        </div>
                        <div>
                            <span className="font-bold text-sm text-slate-900 block">Secure Booking</span>
                            <span className="text-xs text-slate-500">Your safety first</span>
                        </div>
                    </div>

                    <div className="flex items-center gap-3.5">
                        <div className="w-12 h-12 rounded-xl bg-[#1E3A5F]/10 text-[#1E3A5F] flex items-center justify-center shrink-0">
                            <Headphones className="w-6 h-6 text-[#1E3A5F]" />
                        </div>
                        <div>
                            <span className="font-bold text-sm text-slate-900 block">24/7 Support</span>
                            <span className="text-xs text-slate-500">Always here to help</span>
                        </div>
                    </div>

                    <div className="flex items-center gap-3.5">
                        <div className="w-12 h-12 rounded-xl bg-[#1E3A5F]/10 text-[#1E3A5F] flex items-center justify-center shrink-0">
                            <Star className="w-6 h-6 text-[#D4AF37] fill-[#D4AF37]" />
                        </div>
                        <div>
                            <span className="font-bold text-sm text-slate-900 block">Verified Properties</span>
                            <span className="text-xs text-slate-500">Only trusted hotels</span>
                        </div>
                    </div>

                    <div className="flex items-center gap-3.5">
                        <div className="w-12 h-12 rounded-xl bg-[#1E3A5F]/10 text-[#1E3A5F] flex items-center justify-center shrink-0">
                            <CreditCard className="w-6 h-6 text-[#1E3A5F]" />
                        </div>
                        <div>
                            <span className="font-bold text-sm text-slate-900 block">Flexible Payments</span>
                            <span className="text-xs text-slate-500">Pay your way</span>
                        </div>
                    </div>
                </div>
            </section>

            {/* 4. STAYS WORTH DISCOVERING / FEATURED HOTELS SECTION */}
            <section id="stays" className="reveal max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 pb-14 sm:pb-20">
                <div className="flex flex-col lg:flex-row items-start gap-6 lg:gap-8">
                    {/* LEFT SIDEBAR: FILTERS */}
                    <div className="w-full lg:w-64 xl:w-72 shrink-0 space-y-5">
                        <div className="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
                            <div className="flex items-center justify-between pb-3.5 border-b border-slate-100 font-bold text-slate-800 text-sm">
                                <div className="flex items-center gap-2">
                                    <Filter className="w-4 h-4 text-[#D4AF37]" />
                                    <span>Filters</span>
                                </div>
                                {(hasUserFiltered || selectedDestinationFilter !== null || priceRange < DEFAULT_PRICE_RANGE || selectedTypes.length > 0) && (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setSelectedDestinationFilter(null);
                                            setPriceRange(DEFAULT_PRICE_RANGE);
                                            setSelectedTypes([]);
                                            setSortBy('best_match');
                                            setHasUserFiltered(false);
                                        }}
                                        className="text-xs font-semibold text-[#D4AF37] hover:text-[#1E3A5F] transition flex items-center gap-1 cursor-pointer"
                                        title="Reset filters to default"
                                    >
                                        <RotateCcw className="w-3 h-3" />
                                        <span>Reset</span>
                                    </button>
                                )}
                            </div>

                            {/* Destination Filter Tag & Dropdown Selector */}
                            <div className="py-4 border-b border-slate-100">
                                <label className="block text-xs font-bold text-slate-700 mb-2">
                                    Destination
                                </label>
                                {selectedDestinationFilter ? (
                                    <div className="inline-flex items-center justify-between w-full px-3 py-2 rounded-xl bg-[#1E3A5F]/5 border border-[#1E3A5F]/15 text-xs font-bold text-[#1E3A5F] mb-2">
                                        <div className="flex items-center gap-1.5">
                                            <MapPin className="w-3.5 h-3.5 text-[#D4AF37]" />
                                            <span>{selectedDestinationFilter}</span>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setSelectedDestinationFilter(null);
                                                setHasUserFiltered(true);
                                            }}
                                            className="text-slate-400 hover:text-rose-600 transition p-0.5 rounded-full hover:bg-white cursor-pointer"
                                            title="Clear destination filter (Show all Tanzania)"
                                        >
                                            <X className="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                ) : (
                                    <div className="inline-flex items-center justify-between w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-600 mb-2">
                                        <div className="flex items-center gap-1.5">
                                            <MapPin className="w-3.5 h-3.5 text-slate-400" />
                                            <span>All Tanzania Destinations</span>
                                        </div>
                                    </div>
                                )}

                                {/* Destination Dropdown Picker */}
                                <div className="relative">
                                    <select
                                        value={selectedDestinationFilter || 'all'}
                                        onChange={(e) => {
                                            const val = e.target.value === 'all' ? null : e.target.value;
                                            setSelectedDestinationFilter(val);
                                            setHasUserFiltered(true);
                                        }}
                                        className="w-full appearance-none pl-3 pr-8 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 shadow-2xs focus:ring-[#1E3A5F] focus:border-[#1E3A5F] cursor-pointer"
                                    >
                                        <option value="all">🌍 All Destinations (Tanzania)</option>
                                        {destinations.map((d: any) => (
                                            <option key={d.name} value={d.name}>
                                                📍 {d.name}
                                            </option>
                                        ))}
                                    </select>
                                    <ChevronDown className="w-3.5 h-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                </div>
                            </div>

                            {/* Price per night with Live Formatted Value */}
                            <div className="py-4 border-b border-slate-100">
                                <div className="flex items-center justify-between text-xs font-bold text-slate-800 mb-2">
                                    <span>Price per night</span>
                                    <span className="text-[#1E3A5F] font-black text-xs bg-[#1E3A5F]/5 px-2.5 py-0.5 rounded-full border border-[#1E3A5F]/10">
                                        {currency === 'USD'
                                            ? `Up to $${Math.round(priceRange / 2600)}`
                                            : `Up to TZS ${priceRange.toLocaleString()}`}
                                    </span>
                                </div>
                                <div className="flex items-center justify-between text-[11px] text-slate-500 mb-2 font-medium">
                                    <span>{currency === 'USD' ? '$20' : 'TZS 50,000'}</span>
                                    <span>{currency === 'USD' ? '$1,900+' : 'TZS 5,000,000+'}</span>
                                </div>
                                <input
                                    type="range"
                                    min={MIN_PRICE_RANGE}
                                    max={MAX_PRICE_RANGE}
                                    step="25000"
                                    value={priceRange}
                                    onChange={(e) => {
                                        setPriceRange(Number(e.target.value));
                                        setHasUserFiltered(true);
                                    }}
                                    className="w-full accent-[#1E3A5F] h-2 bg-slate-200 rounded-lg cursor-pointer"
                                    aria-label="Filter by maximum nightly price"
                                />
                            </div>

                            {/* Property Type Checkboxes with Dynamic Counts */}
                            <div className="pt-4">
                                <label className="block text-xs font-bold text-slate-700 mb-3">
                                    Property type
                                </label>
                                <div className="space-y-2 text-xs text-slate-600">
                                    {[
                                        { label: 'Hotel', count: propertyTypeCounts.hotel, id: 'hotel' },
                                        { label: 'Resort', count: propertyTypeCounts.resort, id: 'resort' },
                                        { label: 'Lodge', count: propertyTypeCounts.lodge, id: 'lodge' },
                                        { label: 'Boutique Hotel', count: propertyTypeCounts.boutique, id: 'boutique' },
                                    ].map((type) => (
                                        <label key={type.id} className="flex items-center justify-between cursor-pointer group py-1">
                                            <span className="flex items-center gap-2.5">
                                                <input
                                                    type="checkbox"
                                                    checked={selectedTypes.includes(type.id)}
                                                    onChange={(e) => {
                                                        setHasUserFiltered(true);
                                                        if (e.target.checked) {
                                                            setSelectedTypes([...selectedTypes, type.id]);
                                                        } else {
                                                            setSelectedTypes(selectedTypes.filter((t) => t !== type.id));
                                                        }
                                                    }}
                                                    className="w-4 h-4 rounded text-[#1E3A5F] focus:ring-[#1E3A5F] border-slate-300 cursor-pointer"
                                                />
                                                <span className={`group-hover:text-slate-900 text-xs ${selectedTypes.includes(type.id) ? 'font-bold text-[#1E3A5F]' : 'font-medium text-slate-700'}`}>
                                                    {type.label}
                                                </span>
                                            </span>
                                            <span className="text-slate-400 text-[11px] font-semibold">({type.count})</span>
                                        </label>
                                    ))}
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* RIGHT MAIN SECTION: STAYS WORTH DISCOVERING */}
                    <div className="flex-1 min-w-0 space-y-6">
                        {/* Title Bar & Actions */}
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h2 className="font-serif font-black text-2xl sm:text-3xl text-[#1E3A5F]">
                                    Stays worth discovering
                                </h2>
                                <p className="text-xs text-slate-500 mt-0.5">
                                    {hasUserFiltered
                                        ? `Showing ${displayedHotels.length} filtered hotel${displayedHotels.length === 1 ? '' : 's'} in ${selectedDestinationFilter || 'Tanzania'}`
                                        : `Showing verified hotel inventory in ${selectedDestinationFilter || 'Tanzania'}`}
                                </p>
                            </div>

                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => setShowMapModal(true)}
                                    className="flex items-center gap-1.5 px-4 py-2 rounded-full border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-xs cursor-pointer whitespace-nowrap"
                                >
                                    <MapIcon className="w-3.5 h-3.5 text-slate-500" />
                                    <span>Map view</span>
                                </button>
                                <div className="relative">
                                    <select
                                        className="appearance-none pl-4 pr-8 py-2 rounded-full border border-slate-300 bg-white text-xs font-semibold text-slate-700 shadow-xs focus:ring-[#1E3A5F] focus:border-[#1E3A5F] cursor-pointer"
                                        value={sortBy}
                                        onChange={(e) => {
                                            setSortBy(e.target.value);
                                            setHasUserFiltered(true);
                                        }}
                                    >
                                        <option value="best_match">Sort by: Best match</option>
                                        <option value="price_asc">Price: Low to High</option>
                                        <option value="price_desc">Price: High to Low</option>
                                        <option value="rating">Top Guest Rating</option>
                                    </select>
                                    <ChevronDown className="w-3.5 h-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                </div>
                            </div>
                        </div>

                        {/* 2-COLUMN HOTEL CARDS GRID */}
                        {displayedHotels.length === 0 ? (
                            <div className="bg-white rounded-2xl border border-slate-200/80 p-12 text-center shadow-xs">
                                <div className="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center mx-auto mb-3 text-slate-400">
                                    <Filter className="w-5 h-5" />
                                </div>
                                <h3 className="font-serif font-bold text-lg text-slate-800">
                                    No hotels match your filters
                                </h3>
                                <p className="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                                    Try expanding your price range or clearing property type filters to see available stays in {selectedDestinationFilter || 'Tanzania'}.
                                </p>
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSelectedDestinationFilter(null);
                                        setPriceRange(DEFAULT_PRICE_RANGE);
                                        setSelectedTypes([]);
                                        setSortBy('best_match');
                                        setHasUserFiltered(false);
                                    }}
                                    className="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#1E3A5F] text-white text-xs font-bold hover:bg-black transition shadow-xs cursor-pointer"
                                >
                                    <RotateCcw className="w-3.5 h-3.5 text-[#D4AF37]" />
                                    <span>Reset to Default Filters</span>
                                </button>
                            </div>
                        ) : (
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-5 lg:gap-6">
                                {displayedHotels.map((hotel) => (
                                    <div
                                        key={hotel.id}
                                        className="bg-white rounded-2xl overflow-hidden border border-slate-200/80 shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col group"
                                    >
                                        {/* Card Image */}
                                        <div className="relative aspect-[16/10] overflow-hidden">
                                            <img
                                                src={hotel.image}
                                                alt={hotel.title}
                                                className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                            />
                                            {/* Status Badge */}
                                            <div className="absolute top-3 left-3 z-10">
                                                <span
                                                    className={`px-3 py-1 rounded-full text-white text-[11px] font-bold shadow-xs ${hotel.is_available ? 'bg-[#16A34A]' : 'bg-[#DC2626]'
                                                        }`}
                                                >
                                                    {hotel.status_badge}
                                                </span>
                                            </div>
                                            {/* Wishlist Heart */}
                                            <button
                                                type="button"
                                                onClick={(e) => toggleWishlist(hotel.id, e)}
                                                className="absolute top-3 right-3 z-10 w-8 h-8 rounded-full bg-black/30 backdrop-blur-md flex items-center justify-center text-white hover:text-rose-500 transition"
                                                aria-label="Save to Wishlist"
                                            >
                                                <Heart
                                                    className={`w-4 h-4 ${wishlist[hotel.id] ? 'fill-rose-500 text-rose-500' : ''
                                                        }`}
                                                />
                                            </button>
                                        </div>

                                        {/* Card Body */}
                                        <div className="p-5 flex-1 flex flex-col justify-between">
                                            <div>
                                                <div className="flex items-center justify-between gap-2 mb-1.5">
                                                    <h3 className="font-bold text-slate-900 text-base leading-snug line-clamp-1 group-hover:text-[#1E3A5F] transition-colors" title={hotel.title}>
                                                        {hotel.title}
                                                    </h3>
                                                    <span className="text-[#D4AF37] text-sm shrink-0 tracking-tighter select-none">
                                                        {'★'.repeat(hotel.star_rating)}{'☆'.repeat(Math.max(0, 5 - hotel.star_rating))}
                                                    </span>
                                                </div>

                                                <div className="flex items-center gap-1.5 text-slate-500 text-xs mb-2.5">
                                                    <MapPin className="w-3.5 h-3.5 text-[#D4AF37]" />
                                                    <span className="truncate">{hotel.location}</span>
                                                </div>

                                                <div className="flex items-center gap-2 mb-3">
                                                    <span className="px-2 py-0.5 rounded bg-[#16A34A] text-white text-xs font-bold shrink-0">
                                                        {hotel.rating.toFixed(1)}
                                                    </span>
                                                    <span className="text-xs text-slate-500 truncate">
                                                        ({hotel.review_count.toLocaleString()} reviews)
                                                    </span>
                                                </div>

                                                <div className="flex items-center flex-wrap gap-x-4 gap-y-1.5 text-xs text-slate-500 mb-4 pb-3.5 border-b border-slate-100">
                                                    {hotel.amenities.map((amenity: string, aIdx: number) => (
                                                        <span key={aIdx} className="inline-flex items-center gap-1.5 shrink-0">
                                                            {amenity.toLowerCase().includes('wifi') ? (
                                                                <Wifi className="w-3.5 h-3.5 text-slate-400" />
                                                            ) : amenity.toLowerCase().includes('pool') || amenity.toLowerCase().includes('beach') ? (
                                                                <Waves className="w-3.5 h-3.5 text-slate-400" />
                                                            ) : amenity.toLowerCase().includes('restaurant') || amenity.toLowerCase().includes('food') || amenity.toLowerCase().includes('dining') ? (
                                                                <Utensils className="w-3.5 h-3.5 text-slate-400" />
                                                            ) : amenity.toLowerCase().includes('breakfast') || amenity.toLowerCase().includes('bar') ? (
                                                                <Coffee className="w-3.5 h-3.5 text-slate-400" />
                                                            ) : (
                                                                <Sparkles className="w-3.5 h-3.5 text-slate-400" />
                                                            )}
                                                            <span>{amenity}</span>
                                                        </span>
                                                    ))}
                                                </div>
                                            </div>

                                            <div className="flex items-center justify-between gap-3 pt-1 mt-auto">
                                                <div className="shrink-0 leading-tight">
                                                    <span className="block text-sm sm:text-base font-black text-slate-900 whitespace-nowrap">
                                                        {currency === 'USD' ? `$${hotel.price_usd}` : `TZS ${hotel.price_tzs.toLocaleString()}`}
                                                    </span>
                                                    <span className="text-[11px] text-slate-400 block mt-0.5">per night</span>
                                                </div>

                                                {hotel.is_available ? (
                                                    <Link
                                                        href={safeRoute('marketplace.hotel', { slug: hotel.slug }, `/marketplace/hotels/${hotel.slug}`)}
                                                        className="px-5 py-2.5 rounded-full bg-[#1E3A5F] hover:bg-black text-white text-xs font-bold whitespace-nowrap shrink-0 transition flex items-center gap-1.5 shadow-sm cursor-pointer"
                                                    >
                                                        <span>View details</span>
                                                        <ArrowRight className="w-3.5 h-3.5 text-[#D4AF37]" />
                                                    </Link>
                                                ) : (
                                                    <button
                                                        disabled
                                                        className="px-5 py-2.5 rounded-full bg-slate-100 text-slate-400 text-xs font-semibold whitespace-nowrap shrink-0 cursor-not-allowed"
                                                    >
                                                        Unavailable
                                                    </button>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}

                        {/* BOTTOM ACTIONS / EXPLORATION STRIP */}
                        <div className="mt-8 pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4 bg-slate-50/80 p-5 sm:p-6 rounded-2xl border border-slate-200/80">
                            <div>
                                <h4 className="font-serif font-bold text-base text-[#1E3A5F]">
                                    {hasUserFiltered
                                        ? `Showing ${displayedHotels.length} matching stays in ${selectedDestinationFilter || 'Tanzania'}`
                                        : `Explore all stays in ${selectedDestinationFilter || 'Tanzania'}`}
                                </h4>
                                <p className="text-xs text-slate-500 mt-0.5">
                                    {hasUserFiltered
                                        ? 'Refine filters on the left or search with custom travel dates.'
                                        : 'Discover verified luxury hotels, safari lodges and beachfront villas.'}
                                </p>
                            </div>

                            <div className="flex items-center gap-3 shrink-0">
                                {hasUserFiltered && (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setSelectedDestinationFilter(null);
                                            setPriceRange(DEFAULT_PRICE_RANGE);
                                            setSelectedTypes([]);
                                            setSortBy('best_match');
                                            setHasUserFiltered(false);
                                        }}
                                        className="px-4 py-2.5 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer"
                                    >
                                        Reset to All Stays
                                    </button>
                                )}
                                <Link
                                    href={safeRoute('marketplace.search', {
                                        destination: selectedDestinationFilter || undefined,
                                        category: selectedTypes.length === 1 ? selectedTypes[0] : undefined,
                                    }, `/marketplace/search?destination=${selectedDestinationFilter || ''}`)}
                                    className="px-6 py-2.5 rounded-full bg-[#1E3A5F] hover:bg-black text-white text-xs font-bold transition shadow-sm whitespace-nowrap flex items-center gap-2"
                                >
                                    <span>Explore All Stays</span>
                                    <ArrowRight className="w-3.5 h-3.5 text-[#D4AF37]" />
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* 5. EXPLORE BY EXPERIENCE SECTION */}
            <section id="experiences" className="reveal max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 pb-16">
                <div className="mb-6">
                    <span className="text-[11px] font-bold uppercase tracking-[0.22em] text-[#D4AF37] block mb-1.5">
                        — CURATED THEMES —
                    </span>
                    <h3 className="font-serif font-black text-2xl sm:text-3xl text-[#1E3A5F]">
                        Explore by Experience
                    </h3>
                    <p className="text-xs text-slate-500 mt-0.5">
                        Find the ideal African hospitality style tailored for your adventure
                    </p>
                </div>

                <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                    {[
                        { title: 'Beach Escapes', category: 'resort', count: '45+ Stays', image: 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&auto=format&fit=crop&q=80' },
                        { title: 'Safari Lodges', category: 'camp', count: '38+ Lodges', image: 'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=800&auto=format&fit=crop&q=80' },
                        { title: 'Luxury Resorts', category: 'resort', count: '24+ Suites', image: 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=800&auto=format&fit=crop&q=80' },
                        { title: 'City Stays', category: 'hotel', count: '60+ Hotels', image: 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=800&auto=format&fit=crop&q=80' },
                        { title: 'Mountain Retreats', category: 'lodge', count: '18+ Retreats', image: 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=800&auto=format&fit=crop&q=80' },
                        { title: 'Boutique Hotels', category: 'hotel', count: '29+ Inns', image: 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80' },
                    ].map((exp, idx) => (
                        <Link
                            key={idx}
                            href={safeRoute('marketplace.search', { category: exp.category }, `/marketplace/search?category=${exp.category}`)}
                            className="reveal group relative rounded-2xl overflow-hidden shadow-xs hover:shadow-lg transition-all duration-300 aspect-[3/4] flex flex-col justify-end p-3.5 border border-slate-200/60"
                            style={{ '--reveal-delay': `${idx * 70}ms` } as React.CSSProperties}
                        >
                            <img
                                src={exp.image}
                                alt={exp.title}
                                className="absolute inset-0 h-full w-full object-cover group-hover:scale-105 transition-transform duration-500"
                            />
                            <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent" />

                            <div className="relative z-10 text-white">
                                <span className="font-bold text-xs sm:text-sm block leading-tight">{exp.title}</span>
                                <span className="text-[10px] text-white/75 mt-0.5 block">{exp.count}</span>
                            </div>
                        </Link>
                    ))}
                </div>
            </section>

            {/* 6. BECOME A PARTNER SECTION */}
            <section className="reveal max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 pb-16">
                <div className="relative rounded-3xl overflow-hidden bg-[#1E3A5F] text-white p-8 sm:p-12 lg:p-16 border border-[#D4AF37]/30 shadow-xl">
                    <img
                        src="https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=1600&auto=format&fit=crop&q=80"
                        alt="African Resort Hospitality"
                        className="absolute inset-0 h-full w-full object-cover opacity-15 mix-blend-overlay"
                    />
                    <div className="relative z-10 max-w-2xl space-y-4">
                        <span className="text-[11px] font-bold uppercase tracking-[0.22em] text-[#D4AF37] block">
                            FOR HOTEL & PROPERTY OWNERS
                        </span>
                        <h3 className="font-serif font-black text-2xl sm:text-4xl leading-tight">
                            List Your Property on THE INNS Marketplace
                        </h3>
                        <p className="text-sm sm:text-base text-white/80 leading-relaxed">
                            Reach travelers seeking verified Tanzanian stays. Publish rooms, manage real-time inventory, accept payments and automate guest operations through the Haula Enterprises ecosystem.
                        </p>
                        <div className="pt-2 flex flex-wrap items-center gap-4">
                            <Link
                                href={safeRoute('owner.index', undefined, '/owner')}
                                className="px-7 py-3 rounded-full bg-[#D4AF37] hover:bg-[#D4AF37] text-slate-950 font-bold text-xs sm:text-sm transition shadow-md"
                            >
                                Register Your Hotel →
                            </Link>
                            <Link
                                href={safeRoute('marketplace.support', undefined, '/marketplace/support')}
                                className="px-6 py-3 rounded-full bg-white/10 hover:bg-white/20 text-white font-semibold text-xs sm:text-sm transition border border-white/20"
                            >
                                Learn About Commissions
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            {/* 7. NEWSLETTER & INSPIRATION */}
            <section className="reveal max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 pb-16">
                <div className="bg-white rounded-3xl p-8 sm:p-10 border border-slate-200/90 shadow-xs flex flex-col md:flex-row items-center justify-between gap-6">
                    <div className="max-w-md">
                        <span className="text-[10px] font-bold uppercase tracking-[0.2em] text-[#D4AF37] block mb-1">
                            STAY INSPIRED
                        </span>
                        <h4 className="font-serif font-bold text-xl sm:text-2xl text-[#1E3A5F]">
                            Get Secret Deals & Safari Stories
                        </h4>
                        <p className="text-xs text-slate-500 mt-1">
                            Curated travel guides, exclusive Zanzibar resort offers, and seasonal Great Migration packages directly in your inbox.
                        </p>
                    </div>

                    <form onSubmit={handleNewsletterSubmit} className="w-full md:w-auto flex flex-col sm:flex-row items-center gap-2.5">
                        <input
                            type="email"
                            required
                            value={newsletterEmail}
                            onChange={(e) => setNewsletterEmail(e.target.value)}
                            placeholder="Enter your email address..."
                            className="w-full sm:w-80 px-4 py-3 rounded-full border border-slate-300 text-xs text-slate-900 focus:ring-[#1E3A5F] focus:border-[#1E3A5F]"
                        />
                        <button
                            type="submit"
                            className="w-full sm:w-auto px-6 py-3 rounded-full bg-[#1E3A5F] hover:bg-black text-white font-bold text-xs flex items-center justify-center gap-2 transition shrink-0 cursor-pointer shadow-xs"
                        >
                            <span>Subscribe</span>
                            <Send className="w-3.5 h-3.5" />
                        </button>
                    </form>
                </div>
                {subscribedSuccess && (
                    <div className="mt-3 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-xl flex items-center gap-2 animate-in fade-in">
                        <CheckCircle2 className="w-4 h-4 text-emerald-600" />
                        <span>Asante! You are now subscribed to THE INNS travel inspiration digest.</span>
                    </div>
                )}
            </section>

            {/* 8. VIDEO STORY MODAL */}
            {showVideoModal && (
                <div className="fixed inset-0 z-50 bg-black/85 backdrop-blur-md flex items-center justify-center p-4 sm:p-8 animate-in fade-in">
                    <div className="bg-slate-900 rounded-3xl max-w-4xl w-full overflow-hidden shadow-2xl relative border border-white/20">
                        <button
                            type="button"
                            onClick={() => setShowVideoModal(false)}
                            className="absolute top-4 right-4 z-20 w-9 h-9 rounded-full bg-black/60 text-white flex items-center justify-center hover:bg-black transition cursor-pointer"
                            aria-label="Close video"
                        >
                            <X className="w-5 h-5" />
                        </button>

                        <div className="relative aspect-video w-full bg-black">
                            <video
                                className="w-full h-full object-cover"
                                src={heroVideoUrl || undefined}
                                poster={heroSlides[0].image}
                                controls
                                autoPlay
                                playsInline
                                preload="metadata"
                            />
                        </div>

                        <div className="p-4 sm:p-6 bg-[#1E3A5F] text-white flex items-center justify-between">
                            <div>
                                <h3 className="font-serif font-bold text-lg text-white">THE INNS — The Essence of Tanzanian Hospitality</h3>
                                <p className="text-xs text-white/70 mt-0.5">Safari lodges, Zanzibar coastlines & authentic local stays.</p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setShowVideoModal(false)}
                                className="px-5 py-2 rounded-full bg-[#D4AF37] text-slate-950 font-bold text-xs"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* 9. MAP VIEW MODAL */}
            {showMapModal && (
                <div className="fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-3 sm:p-6 animate-in fade-in duration-200">
                    <DestinationPropertiesMap
                        properties={allHotels.map((h: any) => ({
                            id: h.id,
                            slug: h.slug,
                            title: h.title,
                            city: h.city,
                            destination: h.destination,
                            address: h.location,
                            street_neighbourhood: h.street_neighbourhood,
                            latitude: h.latitude,
                            longitude: h.longitude,
                            star_rating: h.star_rating,
                            price_tzs: h.price_tzs,
                            image: h.image,
                            is_available: h.is_available,
                            google_maps_search_url: h.google_maps_search_url,
                            google_maps_directions_url: h.google_maps_directions_url,
                        }))}
                        destinationName={selectedDestinationFilter || 'Tanzania'}
                        onClose={() => setShowMapModal(false)}
                    />
                </div>
            )}
        </MarketplaceLayout>
    );
}
