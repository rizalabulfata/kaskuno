import { execSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import zlib from 'node:zlib';

const args = process.argv.slice(2);
const jsonFlag = args.includes('--json');
const skipBuild = args.includes('--skip-build');
const saveArg = args.find((a) => a.startsWith('--save='));
const compareArg = args.find((a) => a.startsWith('--compare='));

const rootDir = process.cwd();
const buildDir = path.join(rootDir, 'public/build');
const manifestPath = path.join(buildDir, 'manifest.json');

let buildDurationMs = null;
if (!skipBuild) {
    const start = performance.now();
    execSync('npm run build', {
        cwd: rootDir,
        stdio: jsonFlag ? 'pipe' : 'inherit',
    });
    buildDurationMs = Number((performance.now() - start).toFixed(1));
}

if (!fs.existsSync(manifestPath)) {
    console.error(
        'Manifest not found at public/build/manifest.json. Run without --skip-build or build first.',
    );
    process.exit(1);
}

const manifest = JSON.parse(fs.readFileSync(manifestPath, 'utf8'));

function fileMetrics(relativeFile) {
    const filePath = path.join(buildDir, relativeFile);
    const bytes = fs.readFileSync(filePath);
    return {
        rawKb: Number((bytes.length / 1024).toFixed(2)),
        gzKb: Number((zlib.gzipSync(bytes).length / 1024).toFixed(2)),
    };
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

const entry = manifest['resources/js/app.ts'];
if (!entry) {
    console.error('Entry resources/js/app.ts missing from manifest.');
    process.exit(1);
}

collectStaticImports('resources/js/app.ts');

const initialJsChunks = [];
let initialJsRawKb = 0;
let initialJsGzKb = 0;
for (const key of visited) {
    const file = manifest[key].file;
    const m = fileMetrics(file);
    initialJsRawKb += m.rawKb;
    initialJsGzKb += m.gzKb;
    initialJsChunks.push({ key, file, ...m });
}

const cssEntry = manifest['resources/css/app.css'];
const cssFiles = new Set([
    ...(entry.css ?? []),
    ...(cssEntry ? [cssEntry.file] : []),
]);

let mainCssRawKb = 0;
let mainCssGzKb = 0;
const mainCssChunks = [];
for (const file of cssFiles) {
    const m = fileMetrics(file);
    mainCssRawKb += m.rawKb;
    mainCssGzKb += m.gzKb;
    mainCssChunks.push({ file, ...m });
}

const allBuildAssets = [];
const seenFiles = new Set();
for (const [key, item] of Object.entries(manifest)) {
    if (!item?.file || seenFiles.has(item.file)) {
        continue;
    }
    seenFiles.add(item.file);
    const m = fileMetrics(item.file);
    allBuildAssets.push({ key, file: item.file, ...m });
}

const totalDistRawKb = allBuildAssets.reduce((acc, x) => acc + x.rawKb, 0);
const totalDistGzKb = allBuildAssets.reduce((acc, x) => acc + x.gzKb, 0);

const pageChunks = allBuildAssets
    .filter((x) => x.key.startsWith('resources/js/pages/'))
    .sort((a, b) => b.gzKb - a.gzKb);

const themesDir = path.join(rootDir, 'resources/css/themes');
let themesRawKb = 0;
let themeCount = 0;
if (fs.existsSync(themesDir)) {
    for (const file of fs.readdirSync(themesDir)) {
        if (file.endsWith('.css')) {
            themeCount += 1;
            themesRawKb += fs.statSync(path.join(themesDir, file)).size / 1024;
        }
    }
}

const fontsDir = path.join(rootDir, 'public/fonts');
let fontsRawKb = 0;
let fontCount = 0;
if (fs.existsSync(fontsDir)) {
    for (const file of fs.readdirSync(fontsDir)) {
        if (file.endsWith('.woff2') || file.endsWith('.woff')) {
            fontCount += 1;
            fontsRawKb += fs.statSync(path.join(fontsDir, file)).size / 1024;
        }
    }
}

const result = {
    timestamp: new Date().toISOString(),
    buildDurationMs,
    budgets: {
        initialJsLimitGzKb: 150,
        mainCssLimitGzKb: 30,
    },
    initialJs: {
        chunkCount: initialJsChunks.length,
        rawKb: Number(initialJsRawKb.toFixed(2)),
        gzKb: Number(initialJsGzKb.toFixed(2)),
        chunks: initialJsChunks.sort((a, b) => b.gzKb - a.gzKb),
    },
    mainCss: {
        chunkCount: mainCssChunks.length,
        rawKb: Number(mainCssRawKb.toFixed(2)),
        gzKb: Number(mainCssGzKb.toFixed(2)),
        chunks: mainCssChunks,
    },
    themesCss: {
        count: themeCount,
        rawKb: Number(themesRawKb.toFixed(2)),
    },
    fonts: {
        count: fontCount,
        rawKb: Number(fontsRawKb.toFixed(2)),
    },
    totalManifestAssets: {
        count: allBuildAssets.length,
        rawKb: Number(totalDistRawKb.toFixed(2)),
        gzKb: Number(totalDistGzKb.toFixed(2)),
    },
    largestPages: pageChunks.slice(0, 10),
};

if (saveArg) {
    const targetPath = path.resolve(rootDir, saveArg.slice('--save='.length));
    fs.mkdirSync(path.dirname(targetPath), { recursive: true });
    fs.writeFileSync(targetPath, JSON.stringify(result, null, 2) + '\n');
}

let comparison = null;
if (compareArg) {
    const basePath = path.resolve(
        rootDir,
        compareArg.slice('--compare='.length),
    );
    if (fs.existsSync(basePath)) {
        const base = JSON.parse(fs.readFileSync(basePath, 'utf8'));
        comparison = {
            initialJsGzDeltaKb: Number(
                (result.initialJs.gzKb - (base.initialJs?.gzKb ?? 0)).toFixed(
                    2,
                ),
            ),
            mainCssGzDeltaKb: Number(
                (result.mainCss.gzKb - (base.mainCss?.gzKb ?? 0)).toFixed(2),
            ),
            totalDistGzDeltaKb: Number(
                (
                    result.totalManifestAssets.gzKb -
                    (base.totalManifestAssets?.gzKb ?? 0)
                ).toFixed(2),
            ),
            buildDurationDeltaMs:
                result.buildDurationMs !== null && base.buildDurationMs !== null
                    ? Number(
                          (
                              result.buildDurationMs - base.buildDurationMs
                          ).toFixed(1),
                      )
                    : null,
        };
    }
}

if (jsonFlag) {
    console.log(JSON.stringify({ ...result, comparison }, null, 2));
} else {
    console.log('\n=== KasKuno Frontend Benchmark ===');
    if (result.buildDurationMs !== null) {
        console.log(`Cold Vite build     : ${result.buildDurationMs} ms`);
    }
    console.log(
        `Initial JS          : ${result.initialJs.rawKb} KB raw / ${result.initialJs.gzKb} KB gz (${result.initialJs.chunkCount} chunks, limit ${result.budgets.initialJsLimitGzKb} KB gz)`,
    );
    console.log(
        `Main CSS            : ${result.mainCss.rawKb} KB raw / ${result.mainCss.gzKb} KB gz (${result.themesCss.count} themes = ${result.themesCss.rawKb} KB source)`,
    );
    console.log(
        `Fonts (woff2)       : ${result.fonts.count} files, ${result.fonts.rawKb} KB total`,
    );
    console.log(
        `Total Manifest Dist : ${result.totalManifestAssets.count} assets, ${result.totalManifestAssets.rawKb} KB raw / ${result.totalManifestAssets.gzKb} KB gz`,
    );
    console.log('\nInitial JS Chunks:');
    for (const c of result.initialJs.chunks) {
        console.log(
            `  - ${c.key.padEnd(36)} ${String(c.rawKb).padStart(7)} KB raw | ${String(c.gzKb).padStart(6)} KB gz`,
        );
    }
    console.log('\nTop 10 Largest Pages:');
    for (const p of result.largestPages) {
        console.log(
            `  - ${p.key.padEnd(46)} ${String(p.rawKb).padStart(7)} KB raw | ${String(p.gzKb).padStart(6)} KB gz`,
        );
    }
    if (comparison) {
        const fmt = (v, unit) => `${v > 0 ? '+' : ''}${v} ${unit}`;
        console.log('\nDiff vs Baseline:');
        console.log(
            `  - Initial JS gz     : ${fmt(comparison.initialJsGzDeltaKb, 'KB')}`,
        );
        console.log(
            `  - Main CSS gz       : ${fmt(comparison.mainCssGzDeltaKb, 'KB')}`,
        );
        console.log(
            `  - Total Dist gz     : ${fmt(comparison.totalDistGzDeltaKb, 'KB')}`,
        );
        if (comparison.buildDurationDeltaMs !== null) {
            console.log(
                `  - Build duration    : ${fmt(comparison.buildDurationDeltaMs, 'ms')}`,
            );
        }
    }
}
