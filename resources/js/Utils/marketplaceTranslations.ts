export interface TranslationDict {
    // Nav
    stays: string;
    experiences: string;
    destinations: string;
    aboutUs: string;
    listYourProperty: string;
    signIn: string;
    getStarted: string;
    myBookings: string;
    signOut: string;
    ownerPortal: string;
    adminControl: string;

    // Hero
    heroTitle: string;
    heroSubtitle: string;
    destinationLabel: string;
    destinationPlaceholder: string;
    checkIn: string;
    checkOut: string;
    guestsAndRooms: string;
    adults: string;
    children: string;
    rooms: string;
    searchStays: string;

    // Explore Tanzania
    exploreTanzaniaTitle: string;
    exploreTanzaniaSubtitle: string;
    viewAllDestinations: string;
    propertiesAvailable: string;
    propertiesCount: string;

    // Featured / Stays worth discovering
    staysWorthDiscovering: string;
    showingHotelsIn: string;
    mapView: string;
    sortBy: string;
    bestMatch: string;
    priceLowToHigh: string;
    priceHighToLow: string;
    highestRated: string;
    availableBadge: string;
    limitedAvailabilityBadge: string;
    fullyBookedBadge: string;
    perNight: string;
    viewDetails: string;
    unavailable: string;
    verifiedReviews: string;
    freeWifi: string;
    pool: string;
    breakfast: string;
    restaurant: string;

    // Categories
    topCategoriesTitle: string;
    topCategoriesSubtitle: string;
    beachEscapes: string;
    safariLodges: string;
    cityStays: string;
    mountainRetreats: string;
    luxuryResorts: string;
    boutiqueHotels: string;
    budgetStays: string;
    familyAccommodation: string;

    // Filters
    filters: string;
    pricePerNight: string;
    propertyType: string;
    guestRating: string;
    amenities: string;
    clearFilters: string;
    applyFilters: string;

    // Promo banner
    promoBannerTitle: string;
    promoBannerSubtitle: string;
    exploreMore: string;
}

export const translations: Record<'en' | 'sw', TranslationDict> = {
    en: {
        stays: 'Stays',
        experiences: 'Experiences',
        destinations: 'Destinations',
        aboutUs: 'About Us',
        listYourProperty: 'List your property',
        signIn: 'Sign in',
        getStarted: 'Get started',
        myBookings: 'My Bookings',
        signOut: 'Sign out',
        ownerPortal: 'Hotelier Portal',
        adminControl: 'Super Admin',

        heroTitle: 'Find your place in Tanzania',
        heroSubtitle: 'Thoughtful stays. Local experiences. Easy booking.',
        destinationLabel: 'Destination',
        destinationPlaceholder: 'e.g. Zanzibar, Dar es Salaam, Arusha...',
        checkIn: 'Check-in',
        checkOut: 'Check-out',
        guestsAndRooms: 'Guests & rooms',
        adults: 'Adults',
        children: 'Children',
        rooms: 'Rooms',
        searchStays: 'Search stays',

        exploreTanzaniaTitle: 'Explore Tanzania',
        exploreTanzaniaSubtitle: 'Discover amazing destinations across our beautiful country',
        viewAllDestinations: 'View all destinations',
        propertiesAvailable: 'properties available',
        propertiesCount: 'properties',

        staysWorthDiscovering: 'Stays worth discovering',
        showingHotelsIn: 'Showing {count} hotels in {destination}',
        mapView: 'Map view',
        sortBy: 'Sort by',
        bestMatch: 'Best match',
        priceLowToHigh: 'Price: Low to High',
        priceHighToLow: 'Price: High to Low',
        highestRated: 'Guest Rating',
        availableBadge: 'Available',
        limitedAvailabilityBadge: 'Limited Availability',
        fullyBookedBadge: 'Fully booked',
        perNight: 'per night',
        viewDetails: 'View details',
        unavailable: 'Unavailable',
        verifiedReviews: 'reviews',
        freeWifi: 'Free WiFi',
        pool: 'Pool',
        breakfast: 'Breakfast',
        restaurant: 'Restaurant',

        topCategoriesTitle: 'Our Top Categories',
        topCategoriesSubtitle: 'Find the perfect stay for your journey',
        beachEscapes: 'Beach Escapes',
        safariLodges: 'Safari Lodges',
        cityStays: 'City Stays',
        mountainRetreats: 'Mountain Retreats',
        luxuryResorts: 'Luxury Resorts',
        boutiqueHotels: 'Boutique Hotels',
        budgetStays: 'Budget Stays',
        familyAccommodation: 'Family Accommodation',

        filters: 'Filters',
        pricePerNight: 'Price per night',
        propertyType: 'Property type',
        guestRating: 'Guest rating',
        amenities: 'Amenities',
        clearFilters: 'Clear filters',
        applyFilters: 'Apply filters',

        promoBannerTitle: 'Experience the best of Tanzania',
        promoBannerSubtitle: 'Unmatched safari lodges, spice island beaches, and breathtaking crater views.',
        exploreMore: 'Explore more',
    },
    sw: {
        stays: 'Malazi',
        experiences: 'Matukio',
        destinations: 'Miji na Maeneo',
        aboutUs: 'Kuhusu Sisi',
        listYourProperty: 'Sajili Hoteli Yako',
        signIn: 'Ingia',
        getStarted: 'Anza Sasa',
        myBookings: 'Hifadhi Zangu',
        signOut: 'Ondoka',
        ownerPortal: 'Mlango wa Mwenye Hoteli',
        adminControl: 'Msimamizi Mkuu',

        heroTitle: 'Pata Makazi Yako Bora Tanzania',
        heroSubtitle: 'Malazi yenye heshima. Uzoefu halisi wa ndani. Uhifadhi rahisi.',
        destinationLabel: 'Mahali Unapoelekea',
        destinationPlaceholder: 'mf. Zanzibar, Dar es Salaam, Arusha...',
        checkIn: 'Tarehe ya Kuingia',
        checkOut: 'Tarehe ya Kutoka',
        guestsAndRooms: 'Wageni na Vyumba',
        adults: 'Watu Wazima',
        children: 'Watoto',
        rooms: 'Vyumba',
        searchStays: 'Tafuta Malazi',

        exploreTanzaniaTitle: 'Gundua Tanzania',
        exploreTanzaniaSubtitle: 'Tazama miji na maeneo ya kipekee kote nchini',
        viewAllDestinations: 'Ona miji yote',
        propertiesAvailable: 'hoteli zinapatikana',
        propertiesCount: 'hoteli',

        staysWorthDiscovering: 'Hoteli Zinazostahili Kutembelewa',
        showingHotelsIn: 'Inaonyesha hoteli {count} ndani ya {destination}',
        mapView: 'Ramani',
        sortBy: 'Panga kwa',
        bestMatch: 'Inayofaa Zaidi',
        priceLowToHigh: 'Bei: Chini kwenda Juu',
        priceHighToLow: 'Bei: Juu kwenda Chini',
        highestRated: 'Ukadiriaji Bora wa Wageni',
        availableBadge: 'Inapatikana',
        limitedAvailabilityBadge: 'Nafasi Chache Zimebaki',
        fullyBookedBadge: 'Imeshajaa Yote',
        perNight: 'kwa usiku',
        viewDetails: 'Angalia Hoteli',
        unavailable: 'Haitapatikana',
        verifiedReviews: 'maoni yaliyothibitishwa',
        freeWifi: 'WiFi ya Bure',
        pool: 'Bwawa la Kuogelea',
        breakfast: 'Kifungua Kinywa',
        restaurant: 'Mgahawa',

        topCategoriesTitle: 'Aina Maarufu za Malazi',
        topCategoriesSubtitle: 'Chagua mtindo unaofaa zaidi kwa safari yako',
        beachEscapes: 'Pwani na Visiwa',
        safariLodges: 'Hoteli za Mbugani',
        cityStays: 'Hoteli za Mijini',
        mountainRetreats: 'Malazi ya Milimani',
        luxuryResorts: 'Hoteli za Kifahari',
        boutiqueHotels: 'Hoteli za Kipekee',
        budgetStays: 'Malazi Nafuu',
        familyAccommodation: 'Malazi ya Kifamilia',

        filters: 'Vichujio',
        pricePerNight: 'Bei kwa usiku',
        propertyType: 'Aina ya Hoteli',
        guestRating: 'Kiwango cha Wageni',
        amenities: 'Huduma Muhimu',
        clearFilters: 'Futa Vichujio',
        applyFilters: 'Tumia Vichujio',

        promoBannerTitle: 'Jionee Mazuri Zaidi ya Tanzania',
        promoBannerSubtitle: 'Hoteli za kifahari za mbugani, fukwe za visiwa vya karafuu, na mandhari tulivu.',
        exploreMore: 'Gundua zaidi',
    },
};
