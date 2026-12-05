import React from 'react';

interface TheInnsLogoProps {
    variant?: 'light' | 'dark' | 'emblem-only';
    size?: 'sm' | 'md' | 'lg' | 'xl';
    className?: string;
    showTagline?: boolean;
}

export function TheInnsEmblem({ className = 'w-9 h-8' }: { className?: string }) {
    return (
        <svg
            viewBox="0 0 48 40"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            className={`${className} shrink-0 select-none`}
            aria-hidden="true"
        >
            {/* Roof Peak & Thatched Pavilion Roof */}
            <path d="M24 4L4 18H44L24 4Z" fill="#D4AF37" />
            {/* Overhang Eave Line */}
            <rect x="2" y="18" width="44" height="3" rx="1.5" fill="#B8960C" />
            {/* Upper Beam */}
            <rect x="7" y="23" width="34" height="2.5" rx="1" fill="#D4AF37" />
            {/* 3 Veranda Pillars / Columns */}
            <rect x="9" y="25.5" width="3" height="8" rx="0.5" fill="#D4AF37" />
            <rect x="22.5" y="25.5" width="3" height="8" rx="0.5" fill="#D4AF37" />
            <rect x="36" y="25.5" width="3" height="8" rx="0.5" fill="#D4AF37" />
            {/* Deck / Foundation Baseline */}
            <rect x="4" y="33.5" width="40" height="3.5" rx="1" fill="#B8960C" />
        </svg>
    );
}

export default function TheInnsLogo({
    variant = 'dark',
    size = 'md',
    className = '',
    showTagline = true,
}: TheInnsLogoProps) {
    const isDarkBg = variant === 'dark'; // on dark royal navy navbar (#1E3A5F)
    const isEmblemOnly = variant === 'emblem-only';

    const emblemSizes = {
        sm: 'w-7 h-6',
        md: 'w-9 h-8',
        lg: 'w-12 h-10',
        xl: 'w-16 h-14',
    };

    const textSizes = {
        sm: 'text-lg',
        md: 'text-xl sm:text-2xl',
        lg: 'text-2xl sm:text-3xl',
        xl: 'text-4xl',
    };

    const taglineSizes = {
        sm: 'text-[8px] tracking-[0.18em]',
        md: 'text-[9px] sm:text-[10px] tracking-[0.2em]',
        lg: 'text-[11px] tracking-[0.22em]',
        xl: 'text-[13px] tracking-[0.25em]',
    };

    if (isEmblemOnly) {
        return (
            <div className={`flex items-center justify-center ${className}`}>
                <TheInnsEmblem className={emblemSizes[size]} />
            </div>
        );
    }

    return (
        <div className={`flex items-center gap-3 select-none ${className}`}>
            <TheInnsEmblem className={emblemSizes[size]} />
            <div className="flex flex-col justify-center leading-none">
                <span
                    className={`font-serif font-black ${textSizes[size]} tracking-wider uppercase leading-tight ${
                        isDarkBg ? 'text-white' : 'text-[#1E3A5F]'
                    }`}
                >
                    THE INNS
                </span>
                {showTagline && (
                    <span
                        className={`font-semibold uppercase text-[#D4AF37] ${taglineSizes[size]} mt-0.5`}
                    >
                        Stay · Explore · Experience
                    </span>
                )}
            </div>
        </div>
    );
}
