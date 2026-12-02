import type { SVGAttributes } from 'react';

/**
 * TicketFox-beeldmerk: schuine TF (T-balk in de lichte tint, stam met F-arm in de hoofdkleur).
 * Kleurt mee met de huisstijlkleur van de omgeving (--primary / --brand-light);
 * buiten een omgeving is dat TicketFox-oranje.
 */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg viewBox="8 6 56 52" xmlns="http://www.w3.org/2000/svg" {...props}>
            <g transform="translate(7 0) skewX(-12)">
                <rect
                    x="6"
                    y="6"
                    width="52"
                    height="16"
                    rx="5"
                    style={{ fill: 'var(--brand-light, #F87B1E)' }}
                />
                <path
                    d="M24 22 H40 V31 H51 Q56 31 56 36 V41 Q56 46 51 46 H40 V53 Q40 58 35 58 H29 Q24 58 24 53 Z"
                    style={{ fill: 'var(--primary, #F26514)' }}
                />
            </g>
        </svg>
    );
}
