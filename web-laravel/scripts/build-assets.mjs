import crypto from 'node:crypto';
import fs from 'node:fs/promises';
import path from 'node:path';
import autoprefixer from 'autoprefixer';
import postcss from 'postcss';
import tailwindcss from 'tailwindcss';

const rootDir = process.cwd();
const buildDir = path.join(rootDir, 'public', 'build');
const assetsDir = path.join(buildDir, 'assets');

await fs.rm(buildDir, { recursive: true, force: true });
await fs.mkdir(assetsDir, { recursive: true });

const cssInputPath = path.join(rootDir, 'resources', 'css', 'app.css');
const cssInput = await fs.readFile(cssInputPath, 'utf8');

const processedCss = await postcss([
    tailwindcss(path.join(rootDir, 'tailwind.config.js')),
    autoprefixer(),
]).process(cssInput, { from: cssInputPath });

const cssHash = crypto.createHash('sha256').update(processedCss.css).digest('hex').slice(0, 8);
const cssFilename = `app-${cssHash}.css`;
await fs.writeFile(path.join(assetsDir, cssFilename), processedCss.css, 'utf8');

const jsInputPath = path.join(rootDir, 'resources', 'js', 'app.js');
const jsInput = await fs.readFile(jsInputPath, 'utf8');
const jsHash = crypto.createHash('sha256').update(jsInput).digest('hex').slice(0, 8);
const jsFilename = `app-${jsHash}.js`;
await fs.writeFile(path.join(assetsDir, jsFilename), jsInput, 'utf8');

const manifest = {
    'resources/css/app.css': {
        file: `assets/${cssFilename}`,
        src: 'resources/css/app.css',
        isEntry: true,
    },
    'resources/js/app.js': {
        file: `assets/${jsFilename}`,
        src: 'resources/js/app.js',
        isEntry: true,
    },
};

await fs.writeFile(
    path.join(buildDir, 'manifest.json'),
    JSON.stringify(manifest, null, 2),
    'utf8'
);

console.log(`Built assets successfully: assets/${cssFilename}, assets/${jsFilename}`);
