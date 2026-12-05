import React, { useState } from 'react';
import { MapPin, Navigation, ExternalLink, Star, ChevronRight, X, Building, Check } from 'lucide-react';
import { Link, usePage } from '@inertiajs/react';
import { safeRoute } from '@/Utils/safeRoute';

export interface MapPropertyItem {
    id: string;
    slug: string;
    title: string;
    city?: string;
    destination?: string;
    address?: string;
    street_neighbourhood?: string;
    latitude?: number | null;
    longitude?: number | null;
    star_rating?: number;
    price_tzs?: number;
    image?: string;
    is_available?: boolean;
    google_maps_search_url?: string;
    google_maps_directions_url?: string;
}

interface DestinationPropertiesMapProps {
    properties: MapPropertyItem[];
    destinationName?: string;
    onClose?: () => void;
    isSwahili?: boolean;
}

export default function DestinationPropertiesMap({
    properties,
    destinationName = 'Tanzania',
    onClose,
    isSwahili = false,
}: DestinationPropertiesMapProps) {
    const { googleMaps } = usePage().props as any;

    // Pick first property with valid coordinates, or default to center of Tanzania (-6.3690, 34.8888)
    const validCoordsProperties = properties.filter(
        (p) => typeof p.latitude === 'number' && typeof p.longitude === 'number' && !isNaN(p.latitude) && !isNaN(p.longitude)
    );

    const [selectedProperty, setSelectedProperty] = useState<MapPropertyItem | null>(
        validCoordsProperties.length > 0 ? validCoordsProperties[0] : (properties.length > 0 ? properties[0] : null)
    );

    // Dynamic embed center
    const activeCenter = selectedProperty && typeof selectedProperty.latitude === 'number' && typeof selectedProperty.longitude === 'number'
        ? `${selectedProperty.latitude},${selectedProperty.longitude}`
        : encodeURIComponent(destinationName || 'Tanzania');

    const embedUrl = googleMaps?.apiKey
        ? `https://www.google.com/maps/embed/v1/place?key=${googleMaps.apiKey}&q=${activeCenter}&zoom=14`
        : `https://maps.google.com/maps?q=${activeCenter}&t=&z=13&ie=UTF8&iwloc=&output=embed`;

    return (
        <div className="bg-white rounded-3xl overflow-hidden shadow-2xl flex flex-col h-[85vh] max-h-[780px] w-full max-w-5xl border border-slate-200">
            {/* Header */}
            <div className="bg-[#1E3A5F] text-white px-5 py-4 flex items-center justify-between shrink-0">
                <div className="flex items-center gap-2.5">
                    <div className="w-8 h-8 rounded-lg bg-[#D4AF37]/20 flex items-center justify-center text-[#D4AF37]">
                        <MapPin className="w-4 h-4 text-[#D4AF37]" />
                    </div>
                    <div>
                        <h3 className="font-serif font-black text-base text-white">
                            {isSwahili ? `Ramani ya Hoteli — ${destinationName}` : `Interactive Map — ${destinationName}`}
                        </h3>
                        <p className="text-[11px] text-white/70">
                            {properties.length} {properties.length === 1 ? 'property' : 'properties'} mapped with verified GPS coordinates & directions
                        </p>
                    </div>
                </div>

                {onClose && (
                    <button
                        type="button"
                        onClick={onClose}
                        className="p-1.5 rounded-full text-white/80 hover:text-white hover:bg-white/10 transition cursor-pointer"
                        aria-label="Close Map"
                    >
                        <X className="w-5 h-5" />
                    </button>
                )}
            </div>

            {/* Split Body: Map Canvas & Property List */}
            <div className="flex-1 min-h-0 flex flex-col md:flex-row overflow-hidden">
                {/* Left/Main: Interactive Google Maps Embed */}
                <div className="flex-1 relative bg-slate-100 min-h-[280px]">
                    <iframe
                        title="Destination Hotels Map"
                        width="100%"
                        height="100%"
                        loading="lazy"
                        allowFullScreen
                        referrerPolicy="no-referrer-when-downgrade"
                        src={embedUrl}
                        className="w-full h-full border-0"
                    />

                    {/* Active Selected Property Floating Banner (Mobile / Overlay) */}
                    {selectedProperty && (
                        <div className="absolute bottom-4 left-4 right-4 md:right-auto md:max-w-md bg-white/95 backdrop-blur-md p-3.5 rounded-2xl shadow-xl border border-slate-200/90 text-xs flex items-center justify-between gap-3">
                            <div className="flex items-center gap-2.5 min-w-0">
                                {selectedProperty.image && (
                                    <img
                                        src={selectedProperty.image}
                                        alt={selectedProperty.title}
                                        className="w-12 h-12 rounded-xl object-cover shrink-0"
                                    />
                                )}
                                <div className="min-w-0">
                                    <h4 className="font-bold text-slate-900 truncate text-xs">{selectedProperty.title}</h4>
                                    <p className="text-[11px] text-slate-500 truncate">{selectedProperty.city || selectedProperty.destination}</p>
                                    {selectedProperty.price_tzs && (
                                        <p className="text-[11px] font-bold text-[#1E3A5F]">
                                            TZS {Number(selectedProperty.price_tzs).toLocaleString()} / night
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="flex items-center gap-1.5 shrink-0">
                                {selectedProperty.google_maps_directions_url && (
                                    <a
                                        href={selectedProperty.google_maps_directions_url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                        title="Get Directions"
                                    >
                                        <Navigation className="w-3.5 h-3.5 text-[#1E3A5F]" />
                                    </a>
                                )}
                                <Link
                                    href={safeRoute('marketplace.hotel', { slug: selectedProperty.slug }, `/marketplace/hotels/${selectedProperty.slug}`)}
                                    className="px-3 py-1.5 rounded-xl bg-[#1E3A5F] hover:bg-black text-white text-[11px] font-bold transition flex items-center gap-1 shadow-xs"
                                >
                                    <span>View</span>
                                    <ChevronRight className="w-3 h-3 text-[#D4AF37]" />
                                </Link>
                            </div>
                        </div>
                    )}
                </div>

                {/* Right: Property Markers List */}
                <div className="w-full md:w-80 lg:w-96 border-t md:border-t-0 md:border-l border-slate-200 bg-slate-50 overflow-y-auto p-3.5 space-y-2.5">
                    <div className="px-1 py-0.5 flex items-center justify-between text-xs text-slate-500 font-semibold">
                        <span>Select a property to view on map:</span>
                        <span className="text-[11px] bg-slate-200 px-2 py-0.5 rounded-full">{properties.length} stays</span>
                    </div>

                    {properties.map((property) => {
                        const isSelected = selectedProperty?.id === property.id;
                        const hasCoords = typeof property.latitude === 'number' && typeof property.longitude === 'number';

                        return (
                            <div
                                key={property.id}
                                onClick={() => setSelectedProperty(property)}
                                className={`p-3 rounded-2xl border transition cursor-pointer text-xs ${
                                    isSelected
                                        ? 'bg-white border-[#1E3A5F] shadow-md ring-2 ring-[#1E3A5F]/10'
                                        : 'bg-white hover:bg-slate-100/80 border-slate-200'
                                }`}
                            >
                                <div className="flex items-start gap-3">
                                    <div className="w-16 h-16 rounded-xl overflow-hidden shrink-0 bg-slate-100 relative">
                                        {property.image ? (
                                            <img
                                                src={property.image}
                                                alt={property.title}
                                                className="w-full h-full object-cover"
                                            />
                                        ) : (
                                            <Building className="w-6 h-6 text-slate-300 m-auto mt-5" />
                                        )}
                                        {property.star_rating && (
                                            <div className="absolute top-1 left-1 bg-black/70 text-[#D4AF37] text-[9px] font-black px-1 rounded flex items-center gap-0.5">
                                                <Star className="w-2.5 h-2.5 fill-[#D4AF37]" />
                                                <span>{property.star_rating}</span>
                                            </div>
                                        )}
                                    </div>

                                    <div className="flex-1 min-w-0">
                                        <h4 className="font-bold text-slate-900 truncate text-xs">{property.title}</h4>
                                        <p className="text-[11px] text-slate-500 flex items-center gap-1 mt-0.5 truncate">
                                            <MapPin className="w-3 h-3 text-slate-400 shrink-0" />
                                            <span>{property.street_neighbourhood || property.city || property.destination}</span>
                                        </p>

                                        {property.price_tzs && (
                                            <div className="mt-1 font-extrabold text-[#1E3A5F] text-xs">
                                                TZS {Number(property.price_tzs).toLocaleString()}
                                                <span className="text-[10px] text-slate-400 font-normal"> / night</span>
                                            </div>
                                        )}

                                        <div className="mt-2 flex items-center gap-2 pt-1 border-t border-slate-100">
                                            {property.google_maps_search_url && (
                                                <a
                                                    href={property.google_maps_search_url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    onClick={(e) => e.stopPropagation()}
                                                    className="inline-flex items-center gap-1 text-[10px] text-slate-600 hover:text-slate-900 font-semibold"
                                                >
                                                    <ExternalLink className="w-3 h-3 text-slate-400" />
                                                    <span>Maps</span>
                                                </a>
                                            )}
                                            {property.google_maps_directions_url && (
                                                <a
                                                    href={property.google_maps_directions_url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    onClick={(e) => e.stopPropagation()}
                                                    className="inline-flex items-center gap-1 text-[10px] text-[#1E3A5F] hover:underline font-semibold"
                                                >
                                                    <Navigation className="w-3 h-3 text-[#D4AF37]" />
                                                    <span>Directions</span>
                                                </a>
                                            )}
                                            <Link
                                                href={safeRoute('marketplace.hotel', { slug: property.slug }, `/marketplace/hotels/${property.slug}`)}
                                                onClick={(e) => e.stopPropagation()}
                                                className="ml-auto text-[10px] font-bold text-[#1E3A5F] hover:underline"
                                            >
                                                Book &rarr;
                                            </Link>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}
