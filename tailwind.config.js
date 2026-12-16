/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                'mc-bg': '#EFF0FE',
                'mc-white': '#FFFFFF',
                'mc-surface-indigo': '#E2E4FD',
                'mc-surface-lavender': '#CBCDFA',
                'mc-surface-pink': '#E4C9D6',
                'mc-primary': '#9089F0',
                'mc-ink': '#1A1A1A',
                'mc-link': '#0000EE',
                'mc-light': '#EDF0F3',
            },
            fontFamily: {
                display: ['Fraunces', '"Times New Roman"', 'serif'],
                sans: ['Switzer', 'Manrope', 'Inter', 'sans-serif'],
            },
            fontSize: {
                xs: ['12px', { lineHeight: '16.8px' }],
                sm: ['14px', { lineHeight: '19.2px' }],
                base: ['16px', { lineHeight: '22.4px' }],
                lg: ['20px', { lineHeight: '24px' }],
                'section-heading': ['36px', { lineHeight: '42px' }],
            },
            fontWeight: {
                normal: '400',
                medium: '500',
                semibold: '600',
            },
            spacing: {
                'space-1': '2px',
                'space-2': '4px',
                'space-3': '5px',
                'space-4': '6px',
                'space-5': '8px',
                'space-6': '10px',
                'space-7': '12px',
                'space-8': '16px',
                'space-9': '18px',
                'space-10': '20px',
                'space-11': '24px',
                'space-12': '40px',
                'space-13': '48px',
                'space-14': '60px',
                'space-15': '80px',
                'space-16': '94px',
            },
            borderRadius: {
                sm: '4px',
                md: '8px',
                lg: '10px',
                xl: '11px',
                full: '16px',
                '6': '18px',
                '7': '20px',
            },
            boxShadow: {
                sm: '2px 2px 0px 0px rgb(26, 26, 26)',
                md: '0px 0px 0px 1px inset rgb(0, 0, 0)',
                lg: '0px 0.602187px 1.56569px -1.5px rgba(0, 0, 0, 0.17), 0px 2.28853px 5.95019px -3px rgba(0, 0, 0, 0.14), 0px 10px 26px -4.5px rgba(0, 0, 0, 0.02)',
            },
            transitionDuration: {
                fast: '150ms',
                base: '300ms',
                slow: '500ms',
            },
            transitionTimingFunction: {
                standard: 'cubic-bezier(0.25, 0.1, 0.25, 1)',
            },
            keyframes: {
                'fade-in': {
                    '0%': { opacity: '0' },
                    '100%': { opacity: '1' },
                },
                'slide-up': {
                    '0%': { opacity: '0', transform: 'translateY(16px)' },
                    '100%': { opacity: '1', transform: 'none' },
                },
                'scale-in': {
                    '0%': { opacity: '0', transform: 'scale(0.96)' },
                    '100%': { opacity: '1', transform: 'none' },
                },
                pop: {
                    '0%': { transform: 'scale(0.9)' },
                    '60%': { transform: 'scale(1.03)' },
                    '100%': { transform: 'scale(1)' },
                },
            },
            animation: {
                'fade-in': 'fade-in 300ms cubic-bezier(0.25, 0.1, 0.25, 1) both',
                'slide-up': 'slide-up 300ms cubic-bezier(0.25, 0.1, 0.25, 1) both',
                'scale-in': 'scale-in 300ms cubic-bezier(0.25, 0.1, 0.25, 1) both',
                pop: 'pop 300ms cubic-bezier(0.25, 0.1, 0.25, 1) both',
            },
        },
    },
    plugins: [],
};
