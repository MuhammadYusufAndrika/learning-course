import type { SVGAttributes } from 'react';

/** Balon percakapan dengan titik umlaut. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M10 4h20a8 8 0 0 1 8 8v12a8 8 0 0 1-8 8H18l-8.4 5.6A1 1 0 0 1 8 36.8V31.7A8 8 0 0 1 2 24V12a8 8 0 0 1 8-8Zm4 8.5a3 3 0 1 0 0 6 3 3 0 0 0 0-6Zm12 0a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z"
            />
        </svg>
    );
}
