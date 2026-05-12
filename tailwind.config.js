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
                brand: {
                    50: '#f0fdf4',
                    500: '#16a34a',
                    600: '#15803d',
                    700: '#166534',
                },
            },
        },
    },
    plugins: [],
};
