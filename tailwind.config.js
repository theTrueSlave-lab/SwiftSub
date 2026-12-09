/** SwiftSub — local Tailwind build (replaces the runtime CDN script). */
module.exports = {
  darkMode: 'class',
  content: [
    './resources/views/**/*.blade.php',
    './public/js/app.js',
  ],
  theme: {
    extend: {
      colors: {
        brand: {
          50: '#f0f3ff', 100: '#dfe6ff', 200: '#c3d0ff', 300: '#9db1f5',
          400: '#6d84d8', 500: '#4359b8', 600: '#2c3f96', 700: '#1e2f7c',
          800: '#142464', 900: '#0e1a4e', 950: '#090f33',
        },
        accent: {
          50: '#e9faf0', 100: '#cbf3dd', 400: '#34c373',
          500: '#1fa55a', 600: '#178a4b', 700: '#126e3c',
        },
      },
      boxShadow: {
        card:  '0 1px 2px rgb(16 24 40 / .05), 0 8px 24px -8px rgb(16 24 40 / .12)',
        float: '0 12px 32px -8px rgb(9 15 51 / .35)',
      },
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'sans-serif'],
      },
    },
  },
  corePlugins: { preflight: true },
};
