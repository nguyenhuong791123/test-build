/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{vue,js,ts,jsx,tsx}'],
  theme: {
    extend: {
      colors: {
        primary: '#3D7A5A',
        'primary-dark': '#2D5E44',
        'primary-light': '#EAF4EE',
        secondary: '#6B8F71',
        background: '#F7F5F2',
        surface: '#FFFFFF',
        'text-primary': '#2C2C2C',
        'text-secondary': '#666666',
        border: '#E0DBD4',
        success: '#3D7A5A',
        warning: '#C87941',
        danger: '#B53A2F',
        'warning-light': '#FDF3EB',
        'danger-light': '#FCECEA',
        'success-light': '#EAF4EE',
      },
      fontFamily: {
        sans: ['Noto Sans JP', 'Hiragino Kaku Gothic ProN', 'sans-serif'],
      },
      borderRadius: {
        card: '12px',
        btn: '8px',
        badge: '6px',
      },
      boxShadow: {
        subtle: '0 2px 8px rgba(0,0,0,0.07)',
        'subtle-md': '0 4px 16px rgba(0,0,0,0.10)',
      },
    },
  },
  plugins: [],
}