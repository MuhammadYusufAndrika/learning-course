import type { SVGAttributes } from 'react';

/** Tiga segitiga dari logo BPI, untuk tempat yang terlalu sempit bagi logo lengkap. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            aria-hidden
            viewBox="51 1 70 68"
            strokeWidth="3"
            strokeLinejoin="round"
            xmlns="http://www.w3.org/2000/svg"
            {...props}
        >
            <path
                fill="#f2c13f"
                stroke="#f2c13f"
                d="M72.8 23.5L55.3 42.0L80.3 48.6Z"
            />
            <path
                fill="currentColor"
                stroke="currentColor"
                d="M86.3 6.5L86.3 33L108.6 19.4Z"
            />
            <path
                fill="#e53021"
                stroke="#e53021"
                d="M97.5 36.2L90.6 62.9L116.0 54.9Z"
            />
        </svg>
    );
}
