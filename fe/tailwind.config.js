/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./src/**/*.{vue,js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        primary: '#3D7A5A',
        'primary-dark': '#2D5E44',
        'primary-light': '#4E9B72',
        secondary: '#6B8F71',
        background: '#F7F5F2',
        surface: '#FFFFFF',
        'text-primary': '#2C2C2C',
        'text-secondary': '#666666',
        border: '#E0DBD4',
        success: '#3D7A5A',
        warning: '#C87941',
        danger: '#B53A2F',
      },
      fontFamily: {
        sans: ['"Noto Sans JP"', '"Hiragino Kaku Gothic ProN"', 'sans-serif'],
      },
      borderRadius: {
        card: '12px',
        btn: '8px',
        badge: '6px',
      },
      boxShadow: {
        card: '0 2px 8px rgba(0,0,0,0.07)',
        'card-hover': '0 4px 16px rgba(0,0,0,0.12)',
      },
      fontSize: {
        'base': ['16px', '1.6'],
        'sm': ['14px', '1.5'],
        'lg': ['18px', '1.5'],
        'xl': ['20px', '1.4'],
        '2xl': ['24px', '1.3'],
      },
    },
  },
  plugins: [],
}