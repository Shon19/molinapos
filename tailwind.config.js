// Configuración para generar public/assets/css/tailwind.css (solo hace falta
// si agregas clases nuevas de Tailwind). Ver "Estilos" en AGENTS.md.
module.exports = {
  content: ['./public/**/*.php', './includes/**/*.php', './public/assets/js/**/*.js', '!./public/assets/js/vendor/**'],
  theme: { extend: {} },
  plugins: [],
};
