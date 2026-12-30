// Build from the repository root with Tailwind CSS 3.4.17.
// Separate themes keep the back office independent of the public CSS variables.
const admin = process.env.BISPED_CSS === 'admin';
const colors = admin ? {
    bg: '#0b0b12', bg2: '#121226', card: 'rgba(255,255,255,0.04)',
    border: 'rgba(255,255,255,0.08)', txt: '#f5f7ff', muted: '#a8acc6',
    pri: '#f03a3a', acc: '#ffffff', cy: '#35e0ff'
} : {
    bg: 'var(--c-bg)', bg2: 'var(--c-bg2)', surface: 'var(--c-surface)',
    txt: 'var(--c-txt)', muted: 'var(--c-muted)', acc: 'var(--c-acc)',
    pri: 'var(--bisped-red)', border: 'var(--c-border)'
};

module.exports = {
    content: ['./app/Views/**/*.php', './app/Support/**/*.php', './public/assets/**/*.js', '!./public/assets/vendor/price-lists/**'],
    safelist: ['hidden', 'pointer-events-none', 'max-h-full', 'max-w-full', 'object-contain',
        'text-muted', 'hover:underline', 'sm:grid-cols-3', 'lg:grid-cols-4', 'xl:grid-cols-5',
        ...(admin ? ['text-cy'] : ['text-pri', 'hover:text-pri'])],
    theme: {extend: {
        colors,
        fontFamily: admin ? {sans: ['Inter', 'sans-serif']} : {
            sans: ['Barlow', 'sans-serif'], display: ['Montserrat', 'Barlow', 'sans-serif']
        }
    }}
};
