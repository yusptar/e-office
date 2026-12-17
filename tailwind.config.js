const defaultTheme = require('tailwindcss/defaultTheme');

const netral = {
    50: '#F4F7F8', 100: '#EAEFF2', 200: '#DBE3E7', 300: '#C1CDD3', 400: '#8FA0A9',
    500: '#5F737D', 600: '#4A5D67', 700: '#364750', 800: '#22323B', 900: '#14232B',
};
const petrol = {
    50: '#EDF5F8', 100: '#D6E8EF', 200: '#ABCFDD', 300: '#74AFC5', 400: '#3B88A5',
    500: '#176A8A', 600: '#0E5674', 700: '#0B465F', 800: '#0A384C', 900: '#082C3C',
};
const daun = {
    50: '#F0F7EA', 100: '#DFF0D3', 200: '#BDDFA6', 300: '#95CA73', 400: '#6EB246',
    500: '#4F962C', 600: '#3C7820', 700: '#305F1B', 800: '#264A17', 900: '#1C3712',
};
const emas = {
    50: '#FDF8E8', 100: '#FAEDC4', 200: '#F3D983', 300: '#E9C046', 400: '#D9A71F',
    500: '#BF8C0E', 600: '#966C09', 700: '#745307', 800: '#573E06', 900: '#3C2B04',
};
const merah = {
    50: '#FDF2F1', 100: '#FAE0DD', 200: '#F3BDB8', 300: '#E88F88', 400: '#D95F56',
    500: '#C4423A', 600: '#A9312A', 700: '#882521', 800: '#671C19', 900: '#471311',
};

module.exports = {
    mode: 'jit',
    purge: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        minHeight: {
            ...defaultTheme.minHeight,
            'screen-95': '95vh'
        },
        extend: {
            fontFamily: {
                sans: ['Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                ...defaultTheme.colors,
                // Palet diambil dari logo RST dr. Soepraoen.
                gray: netral,
                blue: petrol,
                indigo: petrol,
                green: daun,
                yellow: emas,
                red: merah,
                'dark-blue': '#0A384C',
                dark: {
                    1: "#12516B",
                    2: "#0A384C",
                    3: "#0C4159",
                    4: "#082C3C",
                    5: "#2A667F",
                    6: "#0C4159",
                    7: "#14232B",
                },
            },
            spacing: {
                ...defaultTheme.spacing,
                '230px': '230px'
            },
        },
        borderRadius: {
            ...defaultTheme.borderRadius,
            '30px': '30px',
        },
    },

    variants: {
        extend: {
            backgroundColor: ['checked', 'disabled'],
            cursor: ['disabled'],
            borderColor: ['checked', 'disabled'],
        },
    },

    plugins: [require('@tailwindcss/forms'), require('@tailwindcss/typography')],
};
