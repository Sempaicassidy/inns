import React from 'react';
import { MapPin, Navigation, ExternalLink, Compass } from 'lucide-react';
import { usePage } from '@inertiajs/react';

interface PropertyLocationMapProps {
    title: string;
    address: string;
    city: string;
    region?: string;
    street_neighbourhood?: string;
    country: string;
    latitude?: number | null;
    longitude?: number | null;
    place_id?: string | null;
    searchUrl?: string;
    directionsUrl?: string;
    isSwahili?: boolean;
}

export default function PropertyLocationMap({
    title,
    address,
    city,
    region,
    street_neighbourhood,
    country,
    latitude,
    longitude,
    place_id,
    searchUrl,
    directionsUrl,
    isSwahili = false,
}: PropertyLocationMapProps) {
    const { googleMaps } = usePage().props as any;

    const hasCoordinates = typeof latitude === 'number' && typeof longitude === 'number' && !isNaN(latitude) && !isNaN(longitude);

    // Compute compliant dynamic URLs conforming to Section 5
    const computedSearchUrl = searchUrl || (hasCoordinates
        ? `https://www.google.com/maps/search/?api=1&query=${latitude},${longitude}`
        : `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent([title, street_neighbourhood || address, city, country].filter(Boolean).join(', '))}`);

    const computedDirectionsUrl = directionsUrl || (hasCoordinates
        ? `https://www.google.com/maps/dir/?api=1&destination=${latitude},${longitude}`
        : `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent([title, street_neighbourhood || address, city, country].filter(Boolean).join(', '))}`);

    // Embed URL
    const embedQuery = hasCoordinates 
        ? `${latitude},${longitude}` 
        : encodeURIComponent(`${title}, ${street_neighbourhood || address}, ${city}, ${country}`);

    const embedUrl = googleMaps?.apiKey
        ? `https://www.google.com/maps/embed/v1/place?key=${googleMaps.apiKey}&q=${embedQuery}&zoom=15`
        : `https://maps.google.com/maps?q=${embedQuery}&t=&z=15&ie=UTF8&iwloc=&output=embed`;

    const fullAddressText = [street_neighbourhood || address, city, region, country].filter(Boolean).join(', ');

    return (
        <div className="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm p-5 space-y-4">
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div className="flex items-center gap-2.5">
                    <div className="w-9 h-9 rounded-xl bg-[#1E3A5F]/10 text-[#1E3A5F] flex items-center justify-center font-bold">
                        <MapPin className="w-5 h-5 text-[#1E3A5F]" />
                    </div>
                    <div>
                        <h3 className="font-bold text-slate-900 text-base">
                            {isSwahili ? 'Mahali na Ramani ya Hoteli' : 'Location & Google Map'}
                        </h3>
                        <p className="text-xs text-slate-500">
                            {fullAddressText}
                        </p>
                    </div>
                </div>

                <div className="flex items-center gap-2 shrink-0">
                    <a
                        href={computedSearchUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 transition shadow-xs"
                    >
                        <ExternalLink className="w-3.5 h-3.5 text-slate-500" />
                        <span>{isSwahili ? 'Fungua Google Maps' : 'Open in Google Maps'}</span>
                    </a>
                    <a
                        href={computedDirectionsUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#1E3A5F] text-white text-xs font-bold hover:bg-[#152a45] transition shadow-xs"
                    >
                        <Navigation className="w-3.5 h-3.5 text-[#D4AF37]" />
                        <span>{isSwahili ? 'Pata Maelekezo' : 'Get Directions'}</span>
                    </a>
                </div>
            </div>

            {/* Interactive Map Frame */}
            <div className="relative w-full h-72 sm:h-80 rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                <iframe
                    title={`Google Map - ${title}`}
                    width="100%"
                    height="100%"
                    loading="lazy"
                    allowFullScreen
                    referrerPolicy="no-referrer-when-downgrade"
                    src={embedUrl}
                    className="w-full h-full border-0"
                />

                {/* Coordinate Pill Overlay */}
                <div className="absolute top-3 left-3 bg-white/95 backdrop-blur-md px-3 py-1.5 rounded-lg shadow border border-slate-200/80 text-[11px] font-medium text-slate-700 flex items-center gap-1.5">
                    <Compass className="w-3.5 h-3.5 text-[#1E3A5F]" />
                    {hasCoordinates ? (
                        <span>GPS: {latitude?.toFixed(4)}, {longitude?.toFixed(4)}</span>
                    ) : (
                        <span>Verified Property Address</span>
                    )}
                </div>
            </div>

            {/* Address Details Grid */}
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-1 text-xs">
                <div className="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                    <span className="text-[10px] uppercase font-bold text-slate-400 block">{isSwahili ? 'Mtaa / Kanda' : 'Street / Area'}</span>
                    <span className="font-semibold text-slate-800 line-clamp-1">{street_neighbourhood || address || 'Central'}</span>
                </div>
                <div className="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                    <span className="text-[10px] uppercase font-bold text-slate-400 block">{isSwahili ? 'Mji' : 'City'}</span>
                    <span className="font-semibold text-slate-800 line-clamp-1">{city}</span>
                </div>
                <div className="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                    <span className="text-[10px] uppercase font-bold text-slate-400 block">{isSwahili ? 'Mkoa' : 'Region'}</span>
                    <span className="font-semibold text-slate-800 line-clamp-1">{region || city}</span>
                </div>
                <div className="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                    <span className="text-[10px] uppercase font-bold text-slate-400 block">{isSwahili ? 'Nchi' : 'Country'}</span>
                    <span className="font-semibold text-slate-800 line-clamp-1">{country}</span>
                </div>
            </div>
        </div>
    );
}
