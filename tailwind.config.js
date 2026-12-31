import defaultTheme from 'tailwindcss/defaultTheme.js';

/*
 * Paleta de Cotizá: es el ÚNICO lugar del proyecto con valores de color.
 * Reemplaza por completo la de Tailwind (theme.colors, sin extend).
 *
 * Contraste, combinaciones de referencia (AAA, 7:1, donde se pudo):
 *  - texto-500 a texto-900 sobre fondo-50 y superficie-50
 *  - blanco sobre primario-700 o acento-600 o más oscuro
 *  - blanco sobre primario-600 (AA); acento-500 NO llega para texto
 */
const colores = {
    transparent: 'transparent',
    current: 'currentColor',
    white: '#FFFFFF',
    black: '#000000',

    // Azul petróleo profundo
    primario: {
        50: '#EFF8FA',
        100: '#D8EDF2',
        200: '#B4DBE5',
        300: '#83C0D1',
        400: '#4C9DB5',
        500: '#2A7F97',
        600: '#1C6274',
        700: '#185262',
        800: '#12404D',
        900: '#0E323D',
        950: '#082129',
    },
    // Naranja terracota: botones principales y totales
    acento: {
        50: '#FDF5F1',
        100: '#FAE8DF',
        200: '#F4CDBB',
        300: '#ECAB8F',
        400: '#E08664',
        500: '#D0673F',
        600: '#8F3D28',
        700: '#7A3524',
        800: '#682E20',
        900: '#622F23',
        950: '#35160F',
    },
    // Crema
    fondo: {
        50: '#FAF6EE',
        100: '#F5EEE0',
        200: '#ECE1CB',
        300: '#E0CFAE',
        400: '#CFB688',
        500: '#BD9C66',
        600: '#A48251',
        700: '#856844',
        800: '#6D553A',
        900: '#5A4732',
        950: '#302519',
    },
    // Blancos y grises cálidos: tarjetas, bordes y separadores
    superficie: {
        50: '#FFFDFA',
        100: '#F8F5F0',
        200: '#EFEAE2',
        300: '#E2DBD0',
        400: '#C9C0B2',
        500: '#A89E8F',
        600: '#877D70',
        700: '#6C6459',
        800: '#514B43',
        900: '#38342F',
        950: '#221F1C',
    },
    // Texto principal y secundario
    texto: {
        50: '#F5F6F5',
        100: '#E8EAE9',
        200: '#D0D4D3',
        300: '#ABB2B2',
        400: '#7F898A',
        500: '#485356',
        600: '#3F494C',
        700: '#354043',
        800: '#2D383C',
        900: '#1E2A2E',
        950: '#11191C',
    },
    exito: {
        50: '#F1F7EE',
        100: '#DFEDD9',
        200: '#C0DBB5',
        300: '#98C289',
        400: '#6FA55F',
        500: '#508843',
        600: '#3D6C33',
        700: '#32572B',
        800: '#2A4625',
        900: '#233A20',
        950: '#101F0F',
    },
    alerta: {
        50: '#FDF8E9',
        100: '#FAEDC4',
        200: '#F5DB8C',
        300: '#EDC24C',
        400: '#E2A924',
        500: '#C78F17',
        600: '#A56F11',
        700: '#825312',
        800: '#6B4316',
        900: '#5A3817',
        950: '#331D09',
    },
    peligro: {
        50: '#FCF2F2',
        100: '#F9E2E2',
        200: '#F3C9CA',
        300: '#E9A2A5',
        400: '#DB6F75',
        500: '#C8474F',
        600: '#9C2A35',
        700: '#902531',
        800: '#78222D',
        900: '#66212B',
        950: '#380D12',
    },
};

/*
 * Letra: base de 18 px y nada por debajo de 16 px (ver "Accesibilidad" en
 * contexto-proyecto.md). En rem, para que "Letra más grande" escale todo.
 */
const letra = {
    xs: ['1rem', { lineHeight: '1.5rem' }],
    sm: ['1.0625rem', { lineHeight: '1.625rem' }],
    base: ['1.125rem', { lineHeight: '1.75rem' }],
    lg: ['1.25rem', { lineHeight: '1.875rem' }],
    xl: ['1.375rem', { lineHeight: '2rem' }],
    '2xl': ['1.625rem', { lineHeight: '2.125rem' }],
    '3xl': ['2rem', { lineHeight: '2.5rem' }],
    '4xl': ['2.375rem', { lineHeight: '2.875rem' }],
    '5xl': ['3rem', { lineHeight: '1.15' }],
    '6xl': ['3.75rem', { lineHeight: '1.1' }],
};

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{js,jsx}',
    ],

    theme: {
        colors: colores,
        fontSize: letra,
        fontFamily: {
            sans: ['Manrope', ...defaultTheme.fontFamily.sans],
            titulo: ['"Bricolage Grotesque"', ...defaultTheme.fontFamily.sans],
        },
        extend: {
            // Sin esto, Tailwind cae en sus grises y azules por defecto.
            borderColor: { DEFAULT: colores.superficie[300] },
            ringColor: { DEFAULT: colores.acento[500] },
            ringOffsetColor: { DEFAULT: colores.white },
        },
    },

    plugins: [],
};
