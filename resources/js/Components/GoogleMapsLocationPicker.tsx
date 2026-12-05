import React, { useState, useEffect } from 'react';
import { MapPin, Search, Navigation, ExternalLink, Compass, CheckCircle2, AlertCircle } from 'lucide-react';

interface Props {
    address: string;
    streetNeighbourhood?: string;
    street_neighbourhood?: string;
    city: string;
    region?: string;
    country: string;
    latitude?: number | null;
    longitude?: number | null;
    placeId?: string;
    place_id?: string;
    apiKey?: string;
    searchUrl?: string;
    directionsUrl?: string;
    onChange: (coords: {
        latitude: number | null;
        longitude: number | null;
        address?: string;
        streetNeighbourhood?: string;
        street_neighbourhood?: string;
        city?: string;
        region?: string;
        country?: string;
        placeId?: string;
        place_id?: string;
    }) => void;
}

// Tanzanian major city coordinates for quick reference / centering
const TANZANIA_CENTERS: Record<string, { lat: number; lng: number }> = {
    'zanzibar': { lat: -6.1659, lng: 39.2026 },
    'dar es salaam': { lat: -6.7924, lng: 39.2083 },
    'arusha': { lat: -3.3869, lng: 36.6830 },
    'moshi': { lat: -3.3396, lng: 37.3405 },
    'dodoma': { lat: -6.1630, lng: 35.7516 },
    'serengeti': { lat: -2.3333, lng: 34.8333 },
    'mwanza': { lat: -2.5164, lng: 32.9034 },
    'morogoro': { lat: -6.8278, lng: 37.6591 },
    'pemba': { lat: -5.0441, lng: 39.7745 },
};

export default function GoogleMapsLocationPicker({
    address,
    streetNeighbourhood,
    street_neighbourhood,
    city,
    region = '',
    country = 'Tanzania',
    latitude,
    longitude,
    placeId,
    place_id,
    apiKey,
    searchUrl,
    directionsUrl,
    onChange,
}: Props) {
    const activeStreet = streetNeighbourhood || street_neighbourhood || '';
    const activePlaceId = placeId || place_id || '';
    const [searchQuery, setSearchQuery] = useState('');
    const [isSearching, setIsSearching] = useState(false);
    const [searchError, setSearchError] = useState<string | null>(null);

    // Initial coordinates or center on city
    const resolvedCity = (city || '').toLowerCase();
    const defaultCenter = TANZANIA_CENTERS[resolvedCity] || { lat: -6.1659, lng: 39.2026 }; // default Zanzibar

    const currentLat = latitude !== undefined && latitude !== null ? Number(latitude) : defaultCenter.lat;
    const currentLng = longitude !== undefined && longitude !== null ? Number(longitude) : defaultCenter.lng;
    const hasCoordinates = latitude !== null && latitude !== undefined && !isNaN(Number(latitude));

    // Dynamic Google Maps Search & Directions links conforming to Master Directive
    const googleMapsSearchUrl = hasCoordinates
        ? `https://www.google.com/maps/search/?api=1&query=${currentLat},${currentLng}`
        : `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent([address, city, region, country].filter(Boolean).join(', '))}`;

    const googleMapsDirectionsUrl = hasCoordinates
        ? `https://www.google.com/maps/dir/?api=1&destination=${currentLat},${currentLng}`
        : `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent([address, city, region, country].filter(Boolean).join(', '))}`;

    // Geocoding simulation / API lookup
    const handleLocationSearch = async (e?: React.FormEvent) => {
        if (e) e.preventDefault();
        const query = searchQuery.trim() || [address, activeStreet, city, region, country].filter(Boolean).join(', ');
        if (!query) return;

        setIsSearching(true);
        setSearchError(null);

        try {
            // If Google Maps API key is configured and loaded, use Google Geocoding
            if (apiKey && typeof window !== 'undefined' && (window as any).google?.maps?.Geocoder) {
                const geocoder = new (window as any).google.maps.Geocoder();
                geocoder.geocode({ address: query }, (results: any, status: any) => {
                    setIsSearching(false);
                    if (status === 'OK' && results[0]) {
                        const loc = results[0].geometry.location;
                        const lat = loc.lat();
                        const lng = loc.lng();
                        const pid = results[0].place_id;
                        onChange({
                            latitude: lat,
                            longitude: lng,
                            placeId: pid,
                        });
                    } else {
                        setSearchError('Location not found via Google Geocoding. You can manually enter or adjust coordinates below.');
                    }
                });
                return;
            }

            // High-reliability Nominatim / OpenStreetMap geocoding fallback for accurate Tanzanian coordinates
            const response = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query + ', Tanzania')}&limit=1`);
            const data = await response.json();
            setIsSearching(false);

            if (data && data.length > 0) {
                const lat = parseFloat(data[0].lat);
                const lng = parseFloat(data[0].lon);
                onChange({
                    latitude: lat,
                    longitude: lng,
                    placeId: data[0].place_id ? String(data[0].place_id) : undefined,
                });
            } else {
                // Approximate from known city center
                const cityMatch = Object.keys(TANZANIA_CENTERS).find(c => query.toLowerCase().includes(c));
                if (cityMatch) {
                    const fallback = TANZANIA_CENTERS[cityMatch];
                    onChange({
                        latitude: fallback.lat,
                        longitude: fallback.lng,
                    });
                } else {
                    setSearchError('Could not auto-locate exact coordinates. Please enter latitude and longitude directly below.');
                }
            }
        } catch (err) {
            setIsSearching(false);
            setSearchError('Geocoding request failed. Please specify latitude and longitude manually.');
        }
    };

    // Google Maps Embed URL
    const embedMapUrl = apiKey
        ? `https://www.google.com/maps/embed/v1/place?key=${apiKey}&q=${currentLat},${currentLng}&zoom=15`
        : `https://maps.google.com/maps?q=${currentLat},${currentLng}&z=15&output=embed`;

    return (
        <div className="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 space-y-5 shadow-xs">
            {/* Header */}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div>
                    <h3 className="font-bold text-slate-900 text-sm sm:text-base flex items-center gap-2">
                        <MapPin className="w-4 h-4 text-[#D4AF37]" />
                        <span>Google Maps Property Location</span>
                    </h3>
                    <p className="text-xs text-slate-500 mt-0.5">
                        Define verified geographic coordinates and address for live maps, directions, and customer navigation.
                    </p>
                </div>

                <div className="flex items-center gap-2">
                    <a
                        href={googleMapsSearchUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        <span>Open in Maps</span>
                        <ExternalLink className="w-3.5 h-3.5 text-slate-400" />
                    </a>
                    <a
                        href={googleMapsDirectionsUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#1E3A5F] text-[#D4AF37] text-xs font-bold hover:bg-black transition shadow-xs"
                    >
                        <Navigation className="w-3.5 h-3.5" />
                        <span>Directions</span>
                    </a>
                </div>
            </div>

            {/* Location Search Bar */}
            <form onSubmit={handleLocationSearch} className="flex gap-2">
                <div className="relative flex-1">
                    <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        type="text"
                        value={searchQuery}
                        onChange={(e) => setSearchQuery(e.target.value)}
                        placeholder="Search landmark, street, or hotel name in Tanzania..."
                        className="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#D4AF37]/40 focus:bg-white transition"
                    />
                </div>
                <button
                    type="submit"
                    disabled={isSearching}
                    className="px-4 py-2.5 rounded-xl bg-[#D4AF37] hover:bg-[#B8960C] text-slate-950 text-xs font-bold transition flex items-center gap-1.5 shrink-0 cursor-pointer disabled:opacity-50"
                >
                    <Compass className="w-3.5 h-3.5" />
                    <span>{isSearching ? 'Locating...' : 'Locate on Map'}</span>
                </button>
            </form>

            {searchError && (
                <div className="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800 flex items-center gap-2">
                    <AlertCircle className="w-4 h-4 text-amber-600 shrink-0" />
                    <span>{searchError}</span>
                </div>
            )}

            {/* Interactive Map Embed */}
            <div className="relative rounded-2xl overflow-hidden border border-slate-200 bg-slate-100 aspect-[16/9] sm:aspect-[21/9] min-h-[260px] shadow-inner">
                <iframe
                    title="Property Google Map Location"
                    src={embedMapUrl}
                    className="w-full h-full border-0"
                    loading="lazy"
                    allowFullScreen
                />

                {/* Pin Overlay Badge */}
                <div className="absolute bottom-3 left-3 bg-white/95 backdrop-blur-md px-3 py-1.5 rounded-xl shadow-md border border-slate-200 flex items-center gap-2 text-xs">
                    <span className="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse" />
                    <span className="font-bold text-slate-800 font-mono text-[11px]">
                        {currentLat.toFixed(5)}, {currentLng.toFixed(5)}
                    </span>
                    <span className="text-[10px] text-slate-400 uppercase font-semibold">GPS Locked</span>
                </div>
            </div>

            {/* Precise Coordinate Inputs */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div>
                    <label className="block font-bold text-slate-700 mb-1">
                        Latitude
                    </label>
                    <input
                        type="number"
                        step="any"
                        value={latitude ?? ''}
                        onChange={(e) => onChange({
                            latitude: e.target.value === '' ? null : parseFloat(e.target.value),
                            longitude: longitude ?? null,
                        })}
                        placeholder="-6.1659"
                        className="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono text-xs text-slate-800 focus:ring-2 focus:ring-[#1E3A5F]"
                    />
                </div>

                <div>
                    <label className="block font-bold text-slate-700 mb-1">
                        Longitude
                    </label>
                    <input
                        type="number"
                        step="any"
                        value={longitude ?? ''}
                        onChange={(e) => onChange({
                            latitude: latitude ?? null,
                            longitude: e.target.value === '' ? null : parseFloat(e.target.value),
                        })}
                        placeholder="39.2026"
                        className="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono text-xs text-slate-800 focus:ring-2 focus:ring-[#1E3A5F]"
                    />
                </div>

                <div>
                    <label className="block font-bold text-slate-700 mb-1">
                        Street / Neighbourhood
                    </label>
                    <input
                        type="text"
                        value={activeStreet}
                        onChange={(e) => onChange({
                            latitude: latitude ?? null,
                            longitude: longitude ?? null,
                            streetNeighbourhood: e.target.value,
                            street_neighbourhood: e.target.value,
                        })}
                        placeholder="e.g. Nungwi Beach Road"
                        className="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#1E3A5F]"
                    />
                </div>

                <div>
                    <label className="block font-bold text-slate-700 mb-1">
                        Region / State
                    </label>
                    <input
                        type="text"
                        value={region}
                        onChange={(e) => onChange({
                            latitude: latitude ?? null,
                            longitude: longitude ?? null,
                            region: e.target.value,
                        })}
                        placeholder="e.g. Zanzibar North / Dar es Salaam"
                        className="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#1E3A5F]"
                    />
                </div>
            </div>

            {/* Verified Location Summary */}
            <div className="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 text-xs text-slate-500">
                <div className="flex items-center gap-1.5">
                    <CheckCircle2 className="w-4 h-4 text-emerald-600" />
                    <span>
                        Resolved Address: <strong className="text-slate-800">{[address, activeStreet, city, region, country].filter(Boolean).join(', ')}</strong>
                    </span>
                </div>
                {activePlaceId && (
                    <span className="text-[11px] font-mono text-slate-400">
                        Place ID: {activePlaceId}
                    </span>
                )}
            </div>
        </div>
    );
}
