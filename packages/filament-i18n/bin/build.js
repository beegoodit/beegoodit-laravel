// Builds the Alpine components in resources/js into dist/ (committed). Run `npm install` once and
// `npm run build` after changing resources/js, then `php artisan filament:assets` in the app.
import * as esbuild from 'esbuild'

await esbuild.build({
    entryPoints: ['resources/js/components/timezone-picker.js'],
    outdir: 'dist/components',
    bundle: true,
    format: 'esm',
    platform: 'browser',
    target: ['es2022'],
    minify: true,
    sourcemap: false,
    legalComments: 'eof',
    loader: { '.png': 'dataurl', '.svg': 'dataurl' },
    logLevel: 'info',
})
