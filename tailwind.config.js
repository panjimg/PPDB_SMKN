import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                paper: '#FBF9F5',
                ink: '#16181D',
                school: {
                    red: '#D5161D',
                    blue: '#1E2A9A',
                    orange: '#E8935A',
                    error: '#9B1C1C',
                    line: '#D8D5CE',
                    muted: '#666A73',
                },
                major: {
                    tkj: '#4C94C7',
                    akl: '#285B42',
                    grafik: '#A92C72',
                    dgm: '#697783',
                    animasi: '#9A7410',
                    lps: '#66712E',
                },
            },
            fontFamily: {
                display: ['Fraunces', 'Georgia', 'serif'],
                sans: ['Public Sans', 'system-ui', 'sans-serif'],
            },
            fontSize: {
                body: ['1rem', { lineHeight: '1.6' }],
            },
            borderRadius: {
                DEFAULT: '2px',
                md: '3px',
                lg: '4px',
            },
            spacing: {
                18: '4.5rem',
                22: '5.5rem',
                26: '6.5rem',
            },
        },
    },

    plugins: [forms],
};
