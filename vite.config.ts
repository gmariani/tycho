import { defineConfig, type Plugin } from 'vite';
import react from '@vitejs/plugin-react';

/** When the site was built, as the footer shows it: 2-November-2026 (as on .chimera and .janus). */
const built = new Date();
const BUILD_DATE = `${built.getDate()}-${built.toLocaleString('en-US', { month: 'long' })}-${built.getFullYear()}`;

/** Writes build/built.txt, which index.php reads for the footer's "Last built on". */
const buildDate = (): Plugin => ({
    name: 'tycho-build-date',
    apply: 'build',
    generateBundle() {
        this.emitFile({ type: 'asset', fileName: 'built.txt', source: BUILD_DATE });
    },
});

// index.php is the HTML page; Vite only bundles the script it loads.
// Development: `npm run serve` (PHP on :8002) + `npm run dev` (Vite on :5175),
// with APP_ENV=development and VITE_DEV_SERVER=http://localhost:5175 in .env.
export default defineConfig({
    plugins: [react(), buildDate()],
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
