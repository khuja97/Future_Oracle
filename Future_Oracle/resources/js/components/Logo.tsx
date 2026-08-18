import React from 'react';

interface LogoProps {
    size?: number;
    className?: string;
}

export default function Logo({ size = 32, className = '' }: LogoProps) {
    return (
        <svg
            width={size}
            height={size}
            viewBox="0 0 166 166"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            className={className}
        >
            <defs>
                <radialGradient id="bgGrad" cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stopColor="#1a1145" />
                    <stop offset="100%" stopColor="#0d0a1a" />
                </radialGradient>
                <radialGradient id="glowGrad" cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stopColor="#00e5ff" stopOpacity="0.3" />
                    <stop offset="100%" stopColor="#00e5ff" stopOpacity="0" />
                </radialGradient>
                <linearGradient id="eyeGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stopColor="#00e5ff" />
                    <stop offset="100%" stopColor="#7c4dff" />
                </linearGradient>
                <linearGradient id="chartGrad" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stopColor="#00e5ff" />
                    <stop offset="100%" stopColor="#00bcd4" />
                </linearGradient>
                <filter id="glow">
                    <feGaussianBlur stdDeviation="3" result="blur" />
                    <feMerge>
                        <feMergeNode in="blur" />
                        <feMergeNode in="SourceGraphic" />
                    </feMerge>
                </filter>
            </defs>

            {/* Background */}
            <rect width="166" height="166" rx="24" fill="url(#bgGrad)" />

            {/* Outer glow */}
            <circle cx="83" cy="83" r="55" fill="url(#glowGrad)" />

            {/* Eye shape - outer */}
            <path
                d="M23 83 C23 83 53 43 83 43 C113 43 143 83 143 83 C143 83 113 123 83 123 C53 123 23 83 23 83 Z"
                fill="none"
                stroke="url(#eyeGrad)"
                strokeWidth="3.5"
                filter="url(#glow)"
            />

            {/* Eye shape - inner circle (iris) */}
            <circle
                cx="83"
                cy="83"
                r="25"
                fill="none"
                stroke="url(#eyeGrad)"
                strokeWidth="3"
                filter="url(#glow)"
            />

            {/* Bar chart inside eye */}
            <g filter="url(#glow)" fill="url(#chartGrad)">
                <rect x="68" y="88" width="6" height="10" rx="1" />
                <rect x="77" y="82" width="6" height="16" rx="1" />
                <rect x="86" y="76" width="6" height="22" rx="1" />
                <rect x="95" y="72" width="6" height="26" rx="1" />
            </g>

            {/* Trend line */}
            <polyline
                points="71,86 80,80 89,74 98,70"
                fill="none"
                stroke="#ffd740"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
                filter="url(#glow)"
            />

            {/* Trend arrow */}
            <polygon points="98,70 94,73 96,67" fill="#ffd740" filter="url(#glow)" />

            {/* Decorative dots */}
            <circle cx="38" cy="70" r="2.5" fill="#00e5ff" opacity="0.6" />
            <circle cx="128" cy="70" r="2.5" fill="#00e5ff" opacity="0.6" />
            <circle cx="38" cy="96" r="2.5" fill="#7c4dff" opacity="0.6" />
            <circle cx="128" cy="96" r="2.5" fill="#7c4dff" opacity="0.6" />

            {/* Subtle ring */}
            <circle cx="83" cy="83" r="58" fill="none" stroke="#7c4dff" strokeWidth="0.8" opacity="0.3" />
        </svg>
    );
}
