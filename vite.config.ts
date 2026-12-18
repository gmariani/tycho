import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// index.php is the HTML page; Vite only bundles the script it loads.
// Development: `npm run serve` (PHP on :8002) + `npm run dev` (Vite on :5175),
// with APP_ENV=development and VITE_DEV_SERVER=http://localhost:5175 in .env.
export default defineConfig({
    plugins: [react()],
    // Relative asset URLs so the site works from a sub-directory (e.g. /tycho/).
    base: './',
    build: {
        outDir: 'build',
        emptyOutDir: true,
        manifest: true,
        rolldownOptions: {
            input: 'frontend/src/main.tsx',
        },
    },
    server: {
        port: 5175,
        strictPort: true,
        origin: 'http://localhost:5175',
        cors: { origin: 'http://localhost:8002' },
    },
});
