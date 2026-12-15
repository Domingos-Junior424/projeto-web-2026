// Gerar o CSS: npx tailwindcss@3.4.17 -i css/input.css -o css/output.css --minify

/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./*.php', './inc/*.php'],
  theme: {
    extend: {
      fontFamily: {
        titulo: 'var(--fonte-titulo)',
        texto:  'var(--fonte-texto)',
        mono:   'var(--fonte-mono)',
      },
      colors: {
        'marca':         'var(--cor-marca)',
        'marca-escura':  'var(--cor-marca-escura)',
        'foco':          'var(--cor-foco)',
        'escuro':        'var(--cor-escuro)',
        'escuro-realce': 'var(--cor-escuro-realce)',
        'fundo':         'var(--cor-fundo)',
        'texto':         'var(--cor-texto)',
      },
    },
  },
  plugins: [],
};
