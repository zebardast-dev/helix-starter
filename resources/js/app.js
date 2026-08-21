// Single JS entry for both `npm run dev` and `npm run build`.
// Styles are compiled separately from resources/scss/app.scss.

import.meta.glob('./global/**/*.js', { eager: true })
import.meta.glob('../views/components/**/*.js', { eager: true })
import.meta.glob('../views/partials/**/*.js', { eager: true })
