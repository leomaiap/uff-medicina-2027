/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './index.html',
    './js/faq-grid.js',
    './js/hero-parallax.js',
    './js/kinetic-typography.js',
    './js/scrolly-jaleco.js',
    './js/share-edital.js',
    './js/smooth-scroll.js',
    './js/specialties-carousel.js',
    './js/specialties-data.js',
    './js/ui-interactions.js',
    './js/waitlist.js'
  ],
  theme: {
    extend: {
      colors: {
        brand: {
          base: '#08382b',
          surface: '#0d4838',
          surfaceLight: '#125845',
          primary: '#006843',
          emerald: '#009E5E',
          accent: '#10B981',
          glow: '#34D399',
          gold: '#FACC15',
          cream: '#F4EFEA',
        }
      },
      fontFamily: {
        sans: ['"Plus Jakarta Sans"', '"Plus Jakarta Sans Fallback"', 'system-ui', 'sans-serif'],
        serif: ['"Playfair Display"', 'Georgia', 'serif'],
        mono: ['"Space Grotesk"', '"Space Grotesk Fallback"', 'monospace'],
      },
      boxShadow: {
        'glow-emerald': '0 0 45px -5px rgba(16, 185, 129, 0.4)',
        'glow-gold': '0 0 35px -5px rgba(250, 204, 21, 0.35)',
        'glow-card': '0 20px 50px -10px rgba(0, 0, 0, 0.7)',
        'avenora-card': '0 30px 60px -12px rgba(0, 0, 0, 0.55)',
      }
    },
  },
  plugins: [],
};
