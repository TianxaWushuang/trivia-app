/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./src/**/*.{js,jsx}",
  ],
  theme: {
    extend: {
      colors: {
        neon: {
          purple: '#B026FF',
          pink: '#FF006E',
          cyan: '#00D9FF',
          lime: '#76FF00',
          orange: '#FF6B00',
        },
      },
      animation: {
        pulse: 'pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite',
        bounce: 'bounce 1s infinite',
        glow: 'glow 2s ease-in-out infinite',
      },
      keyframes: {
        glow: {
          '0%, 100%': { textShadow: '0 0 20px rgba(176, 38, 255, 0.5)' },
          '50%': { textShadow: '0 0 40px rgba(176, 38, 255, 1)' },
        },
      },
    },
  },
  darkMode: 'class',
  plugins: [],
}
