import fs from 'node:fs';
import path from 'node:path';
import zlib from 'node:zlib';

const MAX_INITIAL_JS_KB = 150;
const MAX_MAIN_CSS_KB = 30;

const buildDir = path.resolve(process.cwd(), 'public/build');
const manifestPath = path.join(buildDir, 'manifest.json');

if (!fs.existsSync(manifestPath)) {
    console.error(
        'Manifest not found at public/build/manifest.json. Run npm run build first.',
    );
    process.exit(1);
}

const manifest = JSON.parse(fs.readFileSync(manifestPath, 'utf8'));

function gzipSizeKb(relativeFile) {
    const filePath = path.join(buildDir, relativeFile);
    const bytes = fs.readFileSync(filePath);
    return zlib.gzipSync(bytes).length / 1024;
}

const entry = manifest['resources/js/app.ts'];
if (!entry) {
    console.error('Entry resources/js/app.ts missing from manifest.');
    process.exit(1);
}

const visited = new Set();
function collectStaticImports(key) {
    if (visited.has(key) || !manifest[key]) {
        return;
    }
    visited.add(key);
    for (const imp of manifest[key].imports ?? []) {
        collectStaticImports(imp);
    }
}
collectStaticImports('resources/js/app.ts');

let totalJsKb = 0;
for (const key of visited) {
    totalJsKb += gzipSizeKb(manifest[key].file);
}

const cssEntry = manifest['resources/css/app.css'];
const cssFiles = new Set([
    ...(entry.css ?? []),
    ...(cssEntry ? [cssEntry.file] : []),
]);
let totalCssKb = 0;
for (const cssFile of cssFiles) {
    totalCssKb += gzipSizeKb(cssFile);
}

console.log(
    `Bundle budget: initial JS = ${totalJsKb.toFixed(2)} KB gz (limit ${MAX_INITIAL_JS_KB} KB), main CSS = ${totalCssKb.toFixed(2)} KB gz (limit ${MAX_MAIN_CSS_KB} KB)`,
);

if (totalJsKb > MAX_INITIAL_JS_KB) {
    console.error(
        `Initial JS ${totalJsKb.toFixed(2)} KB gz exceeds ${MAX_INITIAL_JS_KB} KB.`,
    );
    process.exit(1);
}

if (totalCssKb > MAX_MAIN_CSS_KB) {
    console.error(
        `Main CSS ${totalCssKb.toFixed(2)} KB gz exceeds ${MAX_MAIN_CSS_KB} KB.`,
    );
    process.exit(1);
}
