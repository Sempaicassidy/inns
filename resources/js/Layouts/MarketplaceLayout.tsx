import React, { useState, useEffect, useRef } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import TheInnsLogo from '@/Components/TheInnsLogo';
import { 
    Calendar, 
    User, 
    Menu, 
    X, 
    Building2, 
    ChevronDown, 
    ShieldCheck, 
    Check,
    Compass,
    MapPin,
    Phone,
    Mail,
    Heart,
    Headphones,
    CreditCard,
    Lock
} from 'lucide-react';
import { translations } from '@/Utils/marketplaceTranslations';
import { safeRoute } from '@/Utils/safeRoute';

interface Props {
    children: React.ReactNode;
    customer?: any;
    locale?: string;
    currency?: string;
}

export default function MarketplaceLayout({ children, customer, locale = 'en', currency = 'TZS' }: Props) {
    const page = usePage<any>();
    const currentCustomer = customer || page.props?.customer;
    const authUser = page.props?.auth?.user;
    const [currentLocale, setCurrentLocale] = useState<'en' | 'sw'>(locale === 'sw' ? 'sw' : 'en');
    const [currentCurrency, setCurrentCurrency] = useState<'TZS' | 'USD'>(currency === 'USD' ? 'USD' : 'TZS');
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [langDropdownOpen, setLangDropdownOpen] = useState(false);
    const [currencyDropdownOpen, setCurrencyDropdownOpen] = useState(false);
    const langDropdownRef = useRef<HTMLDivElement>(null);

    // Auto-close language dropdown when clicking outside
    useEffect(() => {
        function handleClickOutside(event: MouseEvent) {
            if (langDropdownRef.current && !langDropdownRef.current.contains(event.target as Node)) {
                setLangDropdownOpen(false);
            }
        }
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    const isCurrentPageHome = () => {
        if (typeof window === 'undefined') return true;
        const p = window.location.pathname.replace(/\/+$/, '');
        return p === '' || p === '/inns' || p === '/inns/marketplace' || p === '/marketplace' || p === '/';
    };

    const handleNavClick = (sectionId: 'stays' | 'experiences' | 'destinations', e?: React.MouseEvent) => {
        if (e) e.preventDefault();
        setMobileMenuOpen(false);

        const el = document.getElementById(sectionId);
        if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            window.history.pushState(null, '', `#${sectionId}`);
            return;
        }

        // Cross-page navigation to marketplace home + target section anchor
        const targetUrl = safeRoute('marketplace.index', undefined, '/marketplace') + `#${sectionId}`;
        window.location.href = targetUrl;
    };

    const isSupportPage = page.url?.includes('/marketplace/support');
    const isOwnerPage = page.url?.includes('/owner');

    const isSuperAdmin = Boolean(
        authUser?.is_super_admin || 
        authUser?.role === 'super_admin' || 
        (Array.isArray(authUser?.roles) && authUser.roles.includes('super_admin'))
    );
    const dashboardHref = isSuperAdmin
        ? safeRoute('saas-admin.index', undefined, '/saas-admin')
        : safeRoute(authUser?.role === 'owner' ? 'owner.index' : 'dashboard', undefined, authUser?.role === 'owner' ? '/owner' : '/dashboard');
    const dashboardLabel = isSuperAdmin ? 'Super Admin' : (authUser?.role === 'owner' ? 'Owner Portal' : 'Hotel Dashboard');

    useEffect(() => {
        if (locale && (locale === 'en' || locale === 'sw')) {
            setCurrentLocale(locale);
        }
        if (currency && (currency === 'TZS' || currency === 'USD')) {
            setCurrentCurrency(currency);
        }
    }, [locale, currency]);

    const t = translations[currentLocale] || translations.en;

    const changeLanguage = (newLang: 'en' | 'sw') => {
        setCurrentLocale(newLang);
        setLangDropdownOpen(false);
        const url = new URL(window.location.href);
        url.searchParams.set('lang', newLang);
        router.visit(url.toString(), { preserveState: true, preserveScroll: true });
    };

    // const changeCurrency = (newCurr: 'TZS' | 'USD') => {
    //     setCurrentCurrency(newCurr);
    //     setCurrencyDropdownOpen(false);
    //     const url = new URL(window.location.href);
    //     url.searchParams.set('currency', newCurr);
    //     router.visit(url.toString(), { preserveState: true, preserveScroll: true });
    // };

    return (
        <div className="min-h-screen bg-[#F8FAFC] flex flex-col font-sans text-slate-800 selection:bg-[#D4AF37] selection:text-[#1E3A5F]">
            {/* TOP HEADER BAR — THE INNS Deep Royal Navy (#1E3A5F) & Gold (#D4AF37) */}
            <header className="bg-[#1E3A5F] text-white sticky top-0 z-50 shadow-md border-b border-[#D4AF37]/30">
                <div className="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10">
                    <div className="flex items-center justify-between h-20">
                        {/* LEFT: THE INNS Official Logo & Typography */}
                        <div className="flex items-center gap-7 lg:gap-10 shrink-0">
                            <Link 
                                href={safeRoute('marketplace.index', undefined, '/marketplace')} 
                                className="flex items-center group transition-opacity hover:opacity-95"
                            >
                                <TheInnsLogo variant="dark" size="md" />
                            </Link>

                            {/* DESKTOP NAVIGATION — Perfectly Proportioned */}
                            <nav className="hidden lg:flex items-center gap-6 text-[14px] font-medium text-white/90">
                                <a 
                                    href="#stays" 
                                    onClick={(e) => handleNavClick('stays', e)}
                                    className={`transition pb-0.5 whitespace-nowrap cursor-pointer ${
                                        !isSupportPage && !isOwnerPage ? 'text-white border-b-2 border-[#D4AF37] font-bold' : 'text-white/85 hover:text-white'
                                    }`}
                                >
                                    {t.stays}
                                </a>
                                <a 
                                    href="#experiences" 
                                    onClick={(e) => handleNavClick('experiences', e)}
                                    className="hover:text-white transition text-white/85 whitespace-nowrap cursor-pointer"
                                >
                                    {t.experiences}
                                </a>
                                <a 
                                    href="#destinations" 
                                    onClick={(e) => handleNavClick('destinations', e)}
                                    className="hover:text-white transition text-white/85 whitespace-nowrap cursor-pointer"
                                >
                                    {t.destinations}
                                </a>
                                <Link 
                                    href={safeRoute('marketplace.support', undefined, '/marketplace/support')} 
                                    className={`transition pb-0.5 whitespace-nowrap cursor-pointer ${
                                        isSupportPage ? 'text-white border-b-2 border-[#D4AF37] font-bold' : 'text-white/85 hover:text-white'
                                    }`}
                                >
                                    {t.aboutUs}
                                </Link>
                                <Link 
                                    href={safeRoute('owner.index', undefined, '/owner')} 
                                    className={`transition whitespace-nowrap cursor-pointer font-semibold ${
                                        isOwnerPage ? 'text-[#D4AF37] underline' : 'text-[#D4AF37] hover:text-[#B8960C]'
                                    }`}
                                >
                                    {t.listYourProperty}
                                </Link>
                            </nav>
                        </div>

                        {/* RIGHT TOOLS & AUTH */}
                        <div className="hidden md:flex items-center gap-3.5 text-sm font-medium shrink-0">
                            {/* LANGUAGE SWITCHER WITH TANZANIA FLAG */}
                            <div className="relative" ref={langDropdownRef}>
                                <button
                                    type="button"
                                    onClick={() => { setLangDropdownOpen(!langDropdownOpen); setCurrencyDropdownOpen(false); }}
                                    className="flex items-center gap-1.5 px-2.5 py-1.5 rounded-full hover:bg-white/10 text-white transition cursor-pointer border border-white/20"
                                    aria-label="Switch Language"
                                >
                                    {/* Tanzania Flag SVG */}
                                    <span className="w-5 h-3.5 rounded-xs overflow-hidden inline-flex border border-white/20 shadow-xs shrink-0">
                                        <svg viewBox="0 0 300 200" className="w-full h-full">
                                            <polygon points="0,0 300,0 0,200" fill="#1eb53a" />
                                            <polygon points="0,200 300,0 300,200" fill="#00a3dd" />
                                            <polygon points="0,200 300,0 300,40 40,200" fill="#fcd116" />
                                            <polygon points="0,200 300,0 300,25 25,200" fill="#000000" />
                                        </svg>
                                    </span>
                                    <span className="text-xs font-semibold uppercase">{currentLocale}</span>
                                    <ChevronDown className="w-3.5 h-3.5 text-white/70" />
                                </button>

                                {langDropdownOpen && (
                                    <div className="absolute right-0 mt-2 w-36 bg-white text-slate-800 rounded-xl shadow-xl border border-slate-200 py-1.5 z-50 text-xs animate-in fade-in">
                                        <button
                                            type="button"
                                            onClick={() => changeLanguage('en')}
                                            className={`w-full px-3 py-2 text-left flex items-center justify-between hover:bg-slate-100 ${currentLocale === 'en' ? 'font-bold text-[#1E3A5F]' : ''}`}
                                        >
                                            <span>English (EN)</span>
                                            {currentLocale === 'en' && <Check className="w-3.5 h-3.5 text-[#1E3A5F]" />}
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => changeLanguage('sw')}
                                            className={`w-full px-3 py-2 text-left flex items-center justify-between hover:bg-slate-100 ${currentLocale === 'sw' ? 'font-bold text-[#1E3A5F]' : ''}`}
                                        >
                                            <span>Kiswahili (SW)</span>
                                            {currentLocale === 'sw' && <Check className="w-3.5 h-3.5 text-[#1E3A5F]" />}
                                        </button>
                                    </div>
                                )}
                            </div>

                            <span className="text-white/20">|</span>

                            {/* AUTHENTICATION: STAFF/SUPERADMIN OR CUSTOMER OR GUEST */}
                            {authUser ? (
                                <div className="flex items-center gap-2.5">
                                    <Link
                                        href={dashboardHref}
                                        className="flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-[#D4AF37] hover:bg-[#B8960C] text-[#1E3A5F] text-xs font-bold transition shadow-xs"
                                    >
                                        <Building2 className="w-3.5 h-3.5 text-[#1E3A5F]" />
                                        <span>{dashboardLabel}</span>
                                    </Link>
                                    <Link
                                        href={safeRoute('logout', undefined, '/logout')}
                                        method="post"
                                        as="button"
                                        className="text-xs text-white/70 hover:text-white transition px-2 py-1"
                                    >
                                        {t.signOut}
                                    </Link>
                                </div>
                            ) : currentCustomer ? (
                                <div className="flex items-center gap-3">
                                    <Link
                                        href={safeRoute('marketplace.customer.bookings', undefined, '/marketplace/customer/bookings')}
                                        className="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition"
                                    >
                                        <Calendar className="w-3.5 h-3.5 text-[#D4AF37]" />
                                        <span>{t.myBookings}</span>
                                    </Link>
                                    <Link
                                        href={safeRoute('marketplace.customer.logout', undefined, '/marketplace/customer/logout')}
                                        method="post"
                                        as="button"
                                        className="text-xs text-white/70 hover:text-white transition"
                                    >
                                        {t.signOut}
                                    </Link>
                                </div>
                            ) : (
                                <Link
                                    href={safeRoute('login', undefined, '/login')}
                                    className="flex items-center gap-1.5 text-xs font-semibold text-white hover:text-[#D4AF37] transition py-1.5 px-3 rounded-full hover:bg-white/10"
                                >
                                    <User className="w-4 h-4 text-white/90" />
                                    <span>{t.signIn}</span>
                                </Link>
                            )}

                            {/* GET STARTED BUTTON — ROYAL GOLD (#D4AF37) */}
                            <Link
                                href={safeRoute('marketplace.customer.register', undefined, '/marketplace/customer/register')}
                                className="px-5 py-2.5 rounded-full bg-[#D4AF37] hover:bg-[#B8960C] text-[#1E3A5F] font-bold text-xs shadow-sm transition transform hover:-translate-y-0.5 whitespace-nowrap cursor-pointer"
                            >
                                {t.getStarted}
                            </Link>
                        </div>

                        {/* MOBILE HAMBURGER BUTTON */}
                        <div className="flex items-center gap-2 md:hidden">
                            <button
                                type="button"
                                onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
                                className="p-2 rounded-xl text-white hover:bg-white/10 transition"
                                aria-label="Toggle navigation menu"
                            >
                                {mobileMenuOpen ? <X className="w-6 h-6" /> : <Menu className="w-6 h-6" />}
                            </button>
                        </div>
                    </div>
                </div>

                {/* MOBILE EXPANDED MENU DRAWER */}
                {mobileMenuOpen && (
                    <div className="md:hidden bg-[#1E3A5F] border-t border-white/10 px-4 pt-3 pb-6 space-y-4 animate-in fade-in duration-150">
                        <nav className="flex flex-col space-y-2 text-sm text-white">
                            <a 
                                href="#stays" 
                                onClick={(e) => handleNavClick('stays', e)}
                                className="font-bold text-[#D4AF37] py-2 border-b border-white/10 cursor-pointer"
                            >
                                {t.stays}
                            </a>
                            <a 
                                href="#experiences" 
                                onClick={(e) => handleNavClick('experiences', e)}
                                className="py-2 border-b border-white/10 hover:text-[#D4AF37] cursor-pointer"
                            >
                                {t.experiences}
                            </a>
                            <a 
                                href="#destinations" 
                                onClick={(e) => handleNavClick('destinations', e)}
                                className="py-2 border-b border-white/10 hover:text-[#D4AF37] cursor-pointer"
                            >
                                {t.destinations}
                            </a>
                            <Link 
                                href={safeRoute('marketplace.support', undefined, '/marketplace/support')} 
                                onClick={() => setMobileMenuOpen(false)}
                                className="py-2 border-b border-white/10 hover:text-[#D4AF37] cursor-pointer"
                            >
                                {t.aboutUs}
                            </Link>
                            <Link 
                                href={safeRoute('owner.index', undefined, '/owner')} 
                                onClick={() => setMobileMenuOpen(false)}
                                className="py-2 flex items-center gap-2 text-[#D4AF37] font-semibold cursor-pointer"
                            >
                                <Building2 className="w-4 h-4 text-[#D4AF37]" />
                                <span>{t.listYourProperty}</span>
                            </Link>
                        </nav>

                        {/* Mobile Switchers & Auth */}
                        <div className="pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => changeLanguage(currentLocale === 'en' ? 'sw' : 'en')}
                                    className="px-3 py-1.5 rounded-full bg-white/10 text-white font-semibold"
                                >
                                    {currentLocale === 'en' ? 'Kiswahili (SW)' : 'English (EN)'}
                                </button>
                            </div>

                            {authUser ? (
                                <div className="flex items-center gap-2">
                                    <Link
                                        href={dashboardHref}
                                        onClick={() => setMobileMenuOpen(false)}
                                        className="px-4 py-2 rounded-full bg-[#D4AF37] text-[#1E3A5F] font-bold text-xs"
                                    >
                                        {dashboardLabel}
                                    </Link>
                                    <Link
                                        href={safeRoute('logout', undefined, '/logout')}
                                        method="post"
                                        as="button"
                                        className="px-3 py-2 text-white/80 font-medium hover:text-white text-xs"
                                    >
                                        {t.signOut}
                                    </Link>
                                </div>
                            ) : currentCustomer ? (
                                <div className="flex items-center gap-2">
                                    <Link
                                        href={safeRoute('marketplace.customer.bookings', undefined, '/marketplace/customer/bookings')}
                                        onClick={() => setMobileMenuOpen(false)}
                                        className="px-4 py-2 rounded-full bg-[#D4AF37] text-[#1E3A5F] font-bold text-xs"
                                    >
                                        {t.myBookings}
                                    </Link>
                                    <Link
                                        href={safeRoute('marketplace.customer.logout', undefined, '/marketplace/customer/logout')}
                                        method="post"
                                        as="button"
                                        className="px-3 py-2 text-white/80 font-medium hover:text-white text-xs"
                                    >
                                        {t.signOut}
                                    </Link>
                                </div>
                            ) : (
                                <div className="flex items-center gap-2">
                                    <Link
                                        href={safeRoute('login', undefined, '/login')}
                                        onClick={() => setMobileMenuOpen(false)}
                                        className="px-4 py-2 rounded-full bg-white/10 text-white font-semibold text-xs hover:bg-white/20 transition"
                                    >
                                        {t.signIn}
                                    </Link>
                                    <Link
                                        href={safeRoute('marketplace.customer.register', undefined, '/marketplace/customer/register')}
                                        onClick={() => setMobileMenuOpen(false)}
                                        className="px-4 py-2 rounded-full bg-[#D4AF37] text-[#1E3A5F] font-bold text-xs"
                                    >
                                        {t.getStarted}
                                    </Link>
                                </div>
                            )}
                        </div>
                    </div>
                )}
            </header>

            {/* MAIN CONTENT BODY */}
            <main className="flex-1 relative">
                {children}
            </main>

            {/* FOOTER — THE INNS Royal Navy (#1E3A5F) & Gold (#D4AF37) Accents */}
            <footer className="bg-[#1E3A5F] text-white pt-16 pb-12 border-t-2 border-[#D4AF37]/40">
                <div className="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10">
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 pb-12 border-b border-white/10 text-sm">
                        {/* Column 1: Brand & Logo */}
                        <div className="lg:col-span-2 space-y-4">
                            <Link href={safeRoute('marketplace.index', undefined, '/marketplace')} className="inline-block">
                                <TheInnsLogo variant="dark" size="lg" />
                            </Link>
                            <p className="text-xs text-white/80 max-w-sm leading-relaxed">
                                Tanzania's premier hospitality marketplace and multi-tenant hotel operating ecosystem. Connecting discerning travelers with authentic safari lodges, tranquil beach resorts, and urban retreats with real-time guaranteed room inventory.
                            </p>
                            <div className="pt-2 flex items-center gap-2 text-xs text-[#D4AF37] font-semibold">
                                <ShieldCheck className="w-4 h-4 text-[#D4AF37]" />
                                <span>Powered by Haula Enterprises</span>
                            </div>
                        </div>

                        {/* Column 2: Popular Destinations */}
                        <div>
                            <h4 className="font-serif font-bold text-base text-[#D4AF37] mb-4">
                                {t.destinations}
                            </h4>
                            <ul className="space-y-2.5 text-xs text-white/80">
                                <li>
                                    <Link href={safeRoute('marketplace.search', { destination: 'Zanzibar' }, '/marketplace/search?destination=Zanzibar')} className="hover:text-[#D4AF37] transition">
                                        Zanzibar Stays
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('marketplace.search', { destination: 'Serengeti' }, '/marketplace/search?destination=Serengeti')} className="hover:text-[#D4AF37] transition">
                                        Serengeti Safari Lodges
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('marketplace.search', { destination: 'Arusha' }, '/marketplace/search?destination=Arusha')} className="hover:text-[#D4AF37] transition">
                                        Arusha Mountain Retreats
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('marketplace.search', { destination: 'Dar es Salaam' }, '/marketplace/search?destination=Dar+es+Salaam')} className="hover:text-[#D4AF37] transition">
                                        Dar es Salaam Beach Hotels
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('marketplace.search', { destination: 'Moshi' }, '/marketplace/search?destination=Moshi')} className="hover:text-[#D4AF37] transition">
                                        Moshi & Kilimanjaro
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('marketplace.search', { destination: 'Dodoma' }, '/marketplace/search?destination=Dodoma')} className="hover:text-[#D4AF37] transition">
                                        Dodoma Capital Suites
                                    </Link>
                                </li>
                            </ul>
                        </div>

                        {/* Column 3: Experiences */}
                        <div>
                            <h4 className="font-serif font-bold text-base text-[#D4AF37] mb-4">
                                {t.experiences}
                            </h4>
                            <ul className="space-y-2.5 text-xs text-white/80">
                                <li>
                                    <Link href={safeRoute('marketplace.search', { category: 'resort' }, '/marketplace/search?category=resort')} className="hover:text-[#D4AF37] transition">
                                        {t.beachEscapes}
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('marketplace.search', { category: 'camp' }, '/marketplace/search?category=camp')} className="hover:text-[#D4AF37] transition">
                                        {t.safariLodges}
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('marketplace.search', { category: 'hotel' }, '/marketplace/search?category=hotel')} className="hover:text-[#D4AF37] transition">
                                        {t.cityStays}
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('marketplace.search', { category: 'lodge' }, '/marketplace/search?category=lodge')} className="hover:text-[#D4AF37] transition">
                                        {t.mountainRetreats}
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('marketplace.search', { category: 'resort' }, '/marketplace/search?category=resort')} className="hover:text-[#D4AF37] transition">
                                        {t.luxuryResorts}
                                    </Link>
                                </li>
                            </ul>
                        </div>

                        {/* Column 4: Hoteliers & Platform */}
                        <div>
                            <h4 className="font-serif font-bold text-base text-[#D4AF37] mb-4">
                                Hoteliers
                            </h4>
                            <ul className="space-y-2.5 text-xs text-white/80">
                                <li>
                                    <Link href={safeRoute('owner.index', undefined, '/owner')} className="hover:text-[#D4AF37] transition">
                                        Property Owner Portal
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('login', undefined, '/login')} className="hover:text-[#D4AF37] transition">
                                        Staff Management Login
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('owner.marketplace.index', undefined, '/owner/marketplace')} className="hover:text-[#D4AF37] transition">
                                        Marketplace Publishing
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('saas-admin.marketplace.index', undefined, '/saas-admin/marketplace')} className="hover:text-[#D4AF37] transition">
                                        Super Admin Control Center
                                    </Link>
                                </li>
                                <li>
                                    <Link href={safeRoute('marketplace.support', undefined, '/marketplace/support')} className="hover:text-[#D4AF37] transition">
                                        Guest Support & Help
                                    </Link>
                                </li>
                            </ul>
                        </div>
                    </div>

                    {/* Bottom Strip */}
                    <div className="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/60">
                        <div className="flex items-center gap-2">
                            <span>&copy; {new Date().getFullYear()} THE INNS — Haula Enterprises. All rights reserved.</span>
                        </div>
                        <div className="flex items-center gap-6">
                            <Link href={safeRoute('marketplace.support', undefined, '/marketplace/support')} className="hover:text-white transition">Privacy Policy</Link>
                            <Link href={safeRoute('marketplace.support', undefined, '/marketplace/support')} className="hover:text-white transition">Terms of Service</Link>
                            <Link href={safeRoute('marketplace.support', undefined, '/marketplace/support')} className="hover:text-white transition">Security & Trust</Link>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    );
}
