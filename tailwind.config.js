/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    theme: {
        extend: {
            colors: {
                // Sunset palette. `brand` is the coral-orange primary so every
                // existing `brand-*` utility re-themes instantly.
                brand: {
                    50: '#fff1ed',
                    100: '#ffe0d7',
                    200: '#ffc1af',
                    300: '#ff9c80',
                    400: '#ff7551',
                    500: '#ff5a3c',
                    600: '#ed4322',
                    700: '#c4341a',
                    800: '#9b2b18',
                    900: '#7d2717',
                },
                // Warm orange accent.
                flame: {
                    50: '#fff8ed',
                    100: '#ffefd4',
                    200: '#ffdca8',
                    300: '#ffc371',
                    400: '#ffab3f',
                    500: '#ff9f45',
                    600: '#f97316',
                    700: '#c2560f',
                },
                // Violet accent.
                grape: {
                    50: '#faf4ff',
                    100: '#f2e2ff',
                    200: '#e7c7ff',
                    300: '#d7a0ff',
                    400: '#c878ff',
                    500: '#c44cff',
                    600: '#a821ef',
                    700: '#8a16c4',
                },
                cream: '#fff7ed',
            },
        },
    },
    plugins: [],
};
