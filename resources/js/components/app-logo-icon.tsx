import { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            {/* Shield-shaped dental mark */}
            <path
                d="M32 7C22.2 7 14.5 12.1 10.7 20.2c-3.8 8.2-2.5 18.3 3.2 25.4 3.6 4.5 8.2 7.6 13.7 9.4-3.1-5.2-4.7-11.1-4.3-17.1.3-4.9 2.7-9 6.7-9 4.1 0 6.6 4.1 6.9 9.2.3 5.8-1.2 11.5-4.2 16.9 5.5-1.8 10.1-4.9 13.7-9.4 5.7-7.1 7-17.2 3.2-25.4C45.8 12.1 38.1 7 32 7Z"
                fill="none"
                stroke="currentColor"
                strokeWidth="3.2"
                strokeLinecap="round"
                strokeLinejoin="round"
            />

            {/* Crown/clinic cross */}
            <path
                d="M32 19.1l3.1 1.7v4.1h4.1v3.1h-4.1v4.1H32V28h-4.1v-3.1H32v-5.8Z"
                fill="currentColor"
            />

            {/* Healthcare swoosh */}
            <path
                d="M16.3 29.3c-2.1 8.9 1.8 14.5 8.3 16.8-3.4-6.2-3.7-12.8-.9-18.5 3.1-6.4 9.1-8.7 15.1-6.1 4.4 1.9 6.9 5.7 10.1 8.2-2-7.6-7.9-13.7-15.8-14.8-7.5-1.1-14.5 4.1-16.8 14.4Z"
                fill="currentColor"
                opacity="0.95"
            />

            {/* Small sparkle */}
            <path
                d="M55.5 7.5c.8 4.1 2.2 5.5 6.3 6.3-4.1.8-5.5 2.2-6.3 6.3-.8-4.1-2.2-5.5-6.3-6.3 4.1-.8 5.5-2.2 6.3-6.3Z"
                fill="currentColor"
                opacity="0.75"
            />
        </svg>
    );
}
