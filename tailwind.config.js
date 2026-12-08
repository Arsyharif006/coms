import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./app/Livewire/**/*.php",
        "./node_modules/flowbite/**/*.js"
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'Manrope', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                base: '#0B0B0D',
                secondary: '#111114',
                sidebar: '#101013',
                card: '#17171B',
                elevated: '#1D1D22',
                gold: {
                    DEFAULT: '#D4AF65',
                    dark: '#B8944F',
                    light: '#E8CC8A',
                },
                primarytext: '#F5F3EF',
                secondarytext: '#A5A3A0',
                muted: '#77767B',
                borderdark: '#2B2927',
                successx: '#3FAF83',
                warningx: '#D9A441',
                dangerx: '#D65B5B',
                infox: '#6597D5',
            }
        },
    },
    plugins: [require('flowbite/plugin')],
}