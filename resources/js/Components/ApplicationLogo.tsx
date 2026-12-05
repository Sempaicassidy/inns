import React from 'react';
import { TheInnsEmblem } from './TheInnsLogo';

interface ApplicationLogoProps extends React.ImgHTMLAttributes<HTMLImageElement> {
    size?: number | string;
    useEmblem?: boolean;
}

export default function ApplicationLogo({
    className = 'w-10 h-10',
    alt = 'THE INNS',
    useEmblem = true,
    ...props
}: ApplicationLogoProps) {
    if (useEmblem) {
        return <TheInnsEmblem className={className} />;
    }

    return (
        <img
            src="/logo.svg"
            alt={alt}
            className={`object-contain select-none ${className}`}
            onError={(e) => {
                const target = e.currentTarget;
                if (!target.src.endsWith('/logo.png')) {
                    target.src = '/logo.png';
                }
            }}
            {...props}
        />
    );
}
