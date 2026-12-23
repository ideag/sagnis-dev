#!/usr/bin/env node

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { rasterizeSvgToPng } from './rasterize.mjs';

const root = path.dirname(fileURLToPath(import.meta.url));
const repoRoot = path.dirname(root);
const runtimeAssetsDir = path.join(repoRoot, 'src', 'wp-includes', 'sagnis', 'assets');
const svgOnly = process.argv.includes('--svg-only');
const source = fs.readFileSync(
	path.join(root, 'source', 'reference-trace.svg'),
	'utf8'
);
const treeSource = fs.readFileSync(
	path.join(root, 'source', 'reference-tree-square-trace.svg'),
	'utf8'
);
const palette = JSON.parse(
	fs.readFileSync(path.join(root, 'palette.json'), 'utf8')
).colors;
const start = source.indexOf('<path');
const end = source.lastIndexOf('</svg>');
const treeStart = treeSource.indexOf('<path');
const treeEnd = treeSource.lastIndexOf('</svg>');

if (start < 0 || end < 0 || treeStart < 0 || treeEnd < 0) {
	throw new Error('The reference trace does not contain a path.');
}

const pathMarkup = source.slice(start, end).trim();
const treePathMarkup = treeSource.slice(treeStart, treeEnd).trim();
const svgRoot = path.join(root, 'svg');
fs.mkdirSync(svgRoot, { recursive: true });
fs.mkdirSync(runtimeAssetsDir, { recursive: true });

function documentSvg(title, description, viewBox, body, color = '#000000') {
	return `<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="${viewBox}" role="img" aria-labelledby="title description">
	<title id="title">${title}</title>
	<desc id="description">${description}</desc>
	${body.replace(/fill="#[0-9A-Fa-f]{6}"/g, `fill="${color}"`)}
</svg>
`;
}

const wordmark = `<g transform="translate(-680 -390)">${pathMarkup}</g>`;

const assets = [
	[
		'sagnis-logo.svg',
		documentSvg(
			'Sàgnis logo',
			'The original traced Sàgnis tree, roots, ground line, and handwritten wordmark.',
			'0 0 1536 1024',
			pathMarkup
		),
	],
	[
		'sagnis-logo-white.svg',
		documentSvg(
			'Sàgnis white logo',
			'The exact original Sàgnis trace in white for dark backgrounds.',
			'0 0 1536 1024',
			pathMarkup,
			'#FFFFFF'
		),
	],
	[
		'sagnis-icon.svg',
		documentSvg(
			'Sàgnis tree icon',
			'The tree, roots, and ground line traced from the original Sàgnis reference.',
			'0 0 700 700',
			treePathMarkup
		),
	],
	[
		'sagnis-icon-white.svg',
		documentSvg(
			'Sàgnis white tree icon',
			'The exact original tree trace in white for dark backgrounds.',
			'0 0 700 700',
			treePathMarkup,
			'#FFFFFF'
		),
	],
	[
		'sagnis-wordmark.svg',
		documentSvg(
			'Sàgnis wordmark',
			'The original handwritten Sàgnis wordmark traced from the reference.',
			'680 390 800 360',
			wordmark
		),
	],
	[
		'sagnis-wordmark-white.svg',
		documentSvg(
			'Sàgnis white wordmark',
			'The exact original handwritten wordmark in white for dark backgrounds.',
			'680 390 800 360',
			wordmark,
			'#FFFFFF'
		),
	],
];

for (const [file, contents] of assets) {
	fs.writeFileSync(path.join(svgRoot, file), contents);
}

// ---------------------------------------------------------------------------
// Purpose-designed micro-mark (issue #45) for 16–64px surfaces.
// Kept intentionally separate from the canonical full-detail reference trace.
// Wide 3-bough crown (left bough, central leader, right bough) with open
// under-canopy negative space and a sturdy flared trunk on a 32x32 grid.
// Trunk waist x=14..18 and foot x=11..21 align to integer pixels at 16 and 32px.
// ---------------------------------------------------------------------------
const microMarkViewBox = '0 0 32 32';
const microMarkSize = 32;
// Purpose-designed simplified micro-mark derived from the Sagnis logo tree's
// signature structure (chosen via visual review): open twin-bough limbs with
// negative-space windows, almond leaves at branch tips, a wide ground line, and
// four primary roots that fork into secondary rootlets below ground. Strokes and
// leaf transforms are pre-baked into simple nonzero-wound fill subpaths so both
// browser SVG rendering and the zero-dependency PNG rasterizer render identical
// pixels without needing <path> stroke or transform support.
const microMarkTreePath =
		'M14.5 22L14.5 18.5L14.3 16.1L14 15.2L13.7 13.6L12.8 13.4L10.5 13.3L5 13.2L16.1 21.2L16.5 21.7L16.5 22.3L16.1 22.8L4.4 13.1L4 12.6L4 11.9L4.4 11.4L5 11.2L10.5 11.2L13.2 11.1L15.3 12.4L16 14.8L16.2 15.9L16.5 18.5L16.5 22Z' +
		'M15.5 22L15.5 18.5L15.8 15.9L16 14.7L16.8 12.7L18.9 12.1L21.3 12.3L25.3 11.3L16.1 22.9L15.7 22.5L15.5 21.9L15.7 21.4L25.9 11.3L26.3 11.7L26.5 12.3L26.3 12.9L25.7 13.2L21.7 14.2L19.1 14.4L18.2 14.3L18 15.3L17.7 16.1L17.5 18.5L17.5 22Z' +
		'M15.2 14.6L14.6 13.7L14 12.9L13.4 12.1L12.8 11.4L12.2 10.7L11.6 10L11 9.3L10.4 8.6L9.8 7.9L9.2 7.1L17 13.9L16.8 14.5L16.4 14.9L15.7 15L9 6.6L9.2 6L9.6 5.6L10.3 5.5L10.8 5.9L11.4 6.6L12 7.3L12.6 8L13.2 8.7L13.8 9.4L14.4 10.2L15 10.9L15.6 11.7L16.2 12.5L16.8 13.4Z' +
		'M15 14.1L14.9 12.9L14.9 11.8L14.8 10.8L14.7 9.8L14.7 8.9L14.6 8L14.6 7.3L14.5 6.6L14.5 6L14.5 5.5L16.8 14.6L16.3 14.9L15.7 15L15.2 14.6L14.7 4.9L15.2 4.6L15.8 4.5L16.3 4.9L16.5 5.5L16.5 6L16.5 6.5L16.6 7.2L16.6 7.9L16.7 8.7L16.7 9.6L16.8 10.6L16.8 11.7L16.9 12.8L17 13.9Z' +
		'M15.2 13.4L15.9 12.6L16.6 11.9L17.3 11.2L18 10.7L18.7 10.1L19.5 9.6L20.3 9.2L21.1 8.8L21.8 8.4L22.6 8.1L15.8 15L15.2 14.7L15 14.1L15.1 13.5L23.2 8L23.8 8.3L24 8.9L23.9 9.5L23.4 9.9L22.7 10.2L21.9 10.6L21.2 10.9L20.6 11.3L19.9 11.8L19.2 12.2L18.6 12.8L18 13.3L17.4 14L16.8 14.6Z' +
		'M14.8 7.2L14.6 6.8L14.5 6.4L14.4 6.1L14.2 5.8L14.1 5.5L13.9 5.2L13.8 5L13.7 4.8L13.6 4.6L13.4 4.5L16.2 6.9L16.2 7.4L15.8 7.7L15.3 7.7L13.3 4.1L13.3 3.6L13.7 3.3L14.2 3.3L14.6 3.5L14.7 3.7L14.9 3.9L15.1 4.2L15.3 4.5L15.4 4.8L15.6 5.1L15.7 5.5L15.9 5.9L16.1 6.3L16.2 6.8Z' +
		'M14.8 5.2L15 4.9L15.2 4.6L15.3 4.3L15.5 4.1L15.7 3.8L15.8 3.6L16 3.5L16.2 3.3L16.3 3.1L16.5 3L15.6 6.2L15.2 6.2L14.8 5.8L14.8 5.4L16.9 2.8L17.3 2.8L17.7 3.2L17.7 3.6L17.5 4L17.4 4.2L17.2 4.3L17.1 4.5L17 4.6L16.8 4.8L16.7 5L16.6 5.1L16.4 5.3L16.3 5.6L16.2 5.8Z' +
		'M18 10.8L18.2 10.2L18.3 9.7L18.5 9.1L18.6 8.6L18.8 8.1L18.9 7.6L19.1 7.2L19.2 6.8L19.4 6.4L19.6 6L19.2 11.6L18.7 11.7L18.3 11.6L18 11.2L19.8 5.6L20.3 5.5L20.7 5.7L21 6.1L20.9 6.5L20.8 6.9L20.7 7.3L20.5 7.7L20.4 8.1L20.2 8.6L20.1 9L19.9 9.5L19.8 10.1L19.6 10.6L19.5 11.2Z' +
		'M9 12.8L8.7 13L8.5 13.2L8.4 13.4L8.3 13.6L8.1 13.8L8 14.1L7.9 14.3L7.9 14.5L7.8 14.8L7.7 15L8.1 11.6L8.5 11.5L8.9 11.6L9.2 12L7.4 15.4L7 15.5L6.6 15.4L6.3 15L6.3 14.5L6.4 14.3L6.4 14L6.5 13.8L6.7 13.5L6.8 13.2L7 12.9L7.2 12.5L7.4 12.2L7.7 11.9L8 11.7Z' +
		'M20.6 12.8L20.8 13L20.9 13.2L21.1 13.4L21.2 13.6L21.4 13.8L21.5 14.1L21.7 14.3L21.8 14.6L22 14.9L22.2 15.2L19.3 13.1L19.5 12.7L19.9 12.5L20.3 12.6L22.2 15.6L22 16L21.6 16.2L21.2 16.2L20.8 15.8L20.7 15.6L20.6 15.3L20.4 15.1L20.3 14.9L20.1 14.7L20 14.5L19.8 14.3L19.7 14.1L19.5 13.9L19.4 13.7Z' +
		'M15.4 23.2L14.5 23.5L13.4 23.7L12.4 24L11.3 24.3L10.3 24.7L9.2 25.2L8.1 25.7L7.1 26.3L6 26.9L5 27.7L15.2 21.6L15.7 21.7L16.1 22.1L16.1 22.7L4.5 27.8L4 27.7L3.7 27.3L3.7 26.7L4 26.3L5.1 25.5L6.2 24.8L7.4 24.2L8.5 23.6L9.7 23.1L10.8 22.7L11.9 22.4L13 22.1L14.1 21.8L15.1 21.6Z' +
		'M10.6 24.6L10.1 25.1L9.6 25.6L9.2 26.1L8.8 26.6L8.4 27.1L8 27.6L7.6 28.2L7.2 28.8L6.9 29.4L6.5 30.1L9.6 23.2L10.1 23.2L10.6 23.4L10.8 23.9L6.1 30.5L5.6 30.6L5.1 30.3L4.9 29.9L5 29.4L5.4 28.6L5.8 27.9L6.2 27.3L6.6 26.7L7 26.1L7.4 25.5L7.9 25L8.4 24.5L8.9 23.9L9.4 23.4Z' +
		'M7.6 25.8L7.1 25.9L6.7 25.9L6.4 26L6 26.1L5.6 26.1L5.3 26.2L4.9 26.3L4.6 26.5L4.2 26.6L3.9 26.8L7.7 24.2L8.1 24.4L8.3 24.9L8.2 25.4L3.3 26.8L2.9 26.6L2.7 26.1L2.8 25.6L3.1 25.2L3.5 25L3.9 24.9L4.4 24.7L4.8 24.6L5.2 24.5L5.6 24.4L6.1 24.3L6.5 24.2L7 24.2L7.4 24.2Z' +
		'M16.4 22.9L16 23.7L15.6 24.5L15.2 25.3L14.8 26.1L14.4 26.9L14 27.6L13.6 28.4L13.2 29.2L12.9 30.1L12.6 31L15.1 21.9L15.6 21.8L16.1 21.9L16.4 22.3L12.2 31.4L11.7 31.6L11.2 31.4L10.9 31L10.9 30.5L11.3 29.5L11.6 28.6L12 27.7L12.5 26.9L12.9 26L13.3 25.3L13.7 24.5L14.1 23.8L14.5 23L14.8 22.3Z' +
		'M14.6 26.9L14.2 27.2L13.8 27.6L13.3 27.9L12.9 28.2L12.4 28.5L11.9 28.8L11.4 29L11 29.2L10.5 29.4L10 29.6L14.2 25.4L14.7 25.7L14.8 26.2L14.7 26.7L9.5 29.6L9.1 29.3L8.9 28.8L9.1 28.3L9.5 27.9L9.9 27.8L10.3 27.6L10.7 27.5L11.1 27.3L11.5 27L11.9 26.8L12.3 26.6L12.7 26.3L13.1 26L13.4 25.6Z' +
		'M17.2 22.3L17.5 23L17.9 23.8L18.3 24.5L18.7 25.3L19.1 26L19.5 26.9L20 27.7L20.4 28.6L20.7 29.5L21.1 30.5L15.6 22.3L15.9 21.9L16.4 21.8L16.9 21.9L21.1 31L20.8 31.4L20.3 31.6L19.8 31.4L19.4 31L19.1 30.1L18.8 29.2L18.4 28.4L18 27.6L17.6 26.9L17.2 26.1L16.8 25.3L16.4 24.5L16 23.7L15.6 22.9Z' +
		'M18.6 25.6L18.9 26L19.3 26.3L19.7 26.6L20.1 26.8L20.5 27L20.9 27.3L21.3 27.5L21.7 27.6L22.1 27.8L22.5 27.9L17.3 26.7L17.2 26.2L17.3 25.7L17.8 25.4L22.9 28.3L23.1 28.8L22.9 29.3L22.5 29.6L22 29.6L21.5 29.4L21 29.2L20.6 29L20.1 28.8L19.6 28.5L19.1 28.2L18.7 27.9L18.2 27.6L17.8 27.2L17.4 26.9Z' +
		'M16.9 21.6L17.9 21.8L19 22.1L20.1 22.4L21.2 22.7L22.3 23.1L23.5 23.6L24.6 24.2L25.8 24.8L26.9 25.5L28 26.3L15.9 22.7L15.9 22.1L16.3 21.7L16.8 21.6L28.3 26.7L28.3 27.3L28 27.7L27.5 27.8L27 27.7L26 26.9L24.9 26.3L23.9 25.7L22.8 25.2L21.7 24.7L20.7 24.3L19.6 24L18.6 23.7L17.5 23.5L16.6 23.2Z' +
		'M22.6 23.4L23.1 23.9L23.6 24.5L24.1 25L24.6 25.5L25 26.1L25.4 26.7L25.8 27.3L26.2 27.9L26.6 28.6L27 29.4L21.2 23.9L21.4 23.4L21.9 23.2L22.4 23.2L27.1 29.9L26.9 30.3L26.4 30.6L25.9 30.5L25.5 30.1L25.1 29.4L24.8 28.8L24.4 28.2L24 27.6L23.6 27.1L23.2 26.6L22.8 26.1L22.4 25.6L21.9 25.1L21.4 24.6Z' +
		'M24.6 24.2L25 24.2L25.5 24.2L25.9 24.3L26.4 24.4L26.8 24.5L27.2 24.6L27.6 24.7L28.1 24.9L28.5 25L28.9 25.2L23.8 25.4L23.7 24.9L23.9 24.4L24.3 24.2L29.2 25.6L29.3 26.1L29.1 26.6L28.7 26.8L28.1 26.8L27.8 26.6L27.4 26.5L27.1 26.3L26.7 26.2L26.4 26.1L26 26.1L25.6 26L25.3 25.9L24.9 25.9L24.4 25.8Z' +
		'M2 21.6L30 21.6L1.6 22.8L1.3 22.5L1.3 22L1.6 21.7L30.4 21.7L30.7 22L30.7 22.5L30.4 22.8L30 22.9L2 22.9Z' +
		'M7.6 4.2L8.4 4.3L9 4.7L9.5 5.2L9.8 5.9L10 6.6L9.9 7.3L9.1 7.2L8.5 6.8L8 6.3L7.7 5.6L7.5 4.9L7.6 4.2Z' +
		'M2.9 11.3L3.6 10.9L4.3 10.8L5 10.8L5.7 11.1L6.2 11.6L6.6 12.2L5.9 12.6L5.2 12.7L4.5 12.7L3.8 12.4L3.3 11.9L2.9 11.3Z' +
		'M6 16.4L5.9 15.7L5.9 14.9L6.2 14.3L6.6 13.7L7.2 13.3L8 13.1L8.1 13.8L8.1 14.6L7.8 15.2L7.4 15.8L6.8 16.2L6 16.4Z' +
		'M12.5 2.5L13.3 2.5L14 2.6L14.6 3L15.1 3.6L15.4 4.2L15.5 5L14.7 5L14 4.9L13.4 4.5L12.9 3.9L12.6 3.3L12.5 2.5Z' +
		'M18.1 1.7L18.2 2.4L18.1 3.1L17.8 3.8L17.3 4.3L16.6 4.7L15.9 4.8L15.8 4.1L15.9 3.4L16.2 2.7L16.7 2.2L17.4 1.8L18.1 1.7Z' +
		'M20.9 3.9L21.2 4.6L21.3 5.4L21.1 6.1L20.8 6.7L20.3 7.2L19.6 7.6L19.3 6.9L19.2 6.1L19.4 5.4L19.7 4.8L20.2 4.3L20.9 3.9Z' +
		'M24.7 7.5L24.6 8.3L24.3 8.9L23.9 9.5L23.2 9.9L22.5 10L21.8 10L21.9 9.2L22.2 8.6L22.6 8L23.3 7.6L24 7.5L24.7 7.5Z' +
		'M27.4 11.9L26.9 12.5L26.3 13L25.7 13.2L24.9 13.2L24.2 13L23.6 12.6L24.1 12L24.7 11.5L25.3 11.3L26.1 11.3L26.8 11.5L27.4 11.9Z' +
		'M22.5 17.2L21.7 16.9L21.1 16.5L20.7 16L20.4 15.3L20.4 14.6L20.5 13.8L21.3 14.1L21.9 14.5L22.3 15L22.6 15.7L22.6 16.4L22.5 17.2Z';
const microMarkTile = {
	type: 'rect',
	x: 0,
	y: 0,
	width: microMarkSize,
	height: microMarkSize,
	rx: 7,
	fill: palette.cream,
};
const microMarkTreeLayer = {
	type: 'path',
	d: microMarkTreePath,
	fill: palette.forest,
};
const microMarkAdminLayer = {
	type: 'path',
	d: microMarkTreePath,
	fill: palette.white,
};

function layerMarkup(layer) {
	if (layer.type === 'rect') {
		return `<rect x="${layer.x}" y="${layer.y}" width="${layer.width}" height="${layer.height}" rx="${layer.rx}" fill="${layer.fill}"/>`;
	}
	return `<path d="${layer.d}" fill="${layer.fill}"/>`;
}

function microMarkSvg(title, description, layers) {
	return `<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="${microMarkViewBox}" role="img" aria-labelledby="title description">
	<title id="title">${title}</title>
	<desc id="description">${description}</desc>
	${layers.map(layerMarkup).join('\n\t')}
</svg>
`;
}

const faviconSvg = microMarkSvg(
	'Sàgnis micro-mark favicon',
	'Simplified Sàgnis branching tree with ground line and root fan in forest green on a warm cream rounded-square tile for small browser icons.',
	[microMarkTile, microMarkTreeLayer]
);
const adminMarkSvg = microMarkSvg(
	'Sàgnis admin bar micro-mark',
	'Simplified Sàgnis branching tree with ground line and root fan in white on a transparent background for the dark admin bar.',
	[microMarkAdminLayer]
);

// Keep legacy favicon.svg pointed at the real simplified micro-mark favicon.
fs.writeFileSync(path.join(svgRoot, 'sagnis-favicon.svg'), faviconSvg);
fs.writeFileSync(path.join(svgRoot, 'favicon.svg'), faviconSvg);
fs.writeFileSync(path.join(svgRoot, 'sagnis-admin-mark.svg'), adminMarkSvg);

// Runtime copies served via sagnis_asset_url() from wp-includes/sagnis/assets/.
fs.writeFileSync(path.join(runtimeAssetsDir, 'sagnis-favicon.svg'), faviconSvg);
fs.writeFileSync(path.join(runtimeAssetsDir, 'sagnis-admin-mark.svg'), adminMarkSvg);
for (const name of [
	'sagnis-logo.svg',
	'sagnis-logo-white.svg',
	'sagnis-icon.svg',
	'sagnis-icon-white.svg',
]) {
	fs.copyFileSync(
		path.join(svgRoot, name),
		path.join(runtimeAssetsDir, name)
	);
}

const microMarkPngSizes = [16, 32, 48, 64];
const microMarkPngFiles = [];
if (!svgOnly) {
	for (const size of microMarkPngSizes) {
		const png = rasterizeSvgToPng(
			[microMarkTile, microMarkTreeLayer],
			size,
			microMarkSize
		);
		const filename = `sagnis-icon-${size}.png`;
		fs.writeFileSync(path.join(runtimeAssetsDir, filename), png);
		microMarkPngFiles.push(
			`src/wp-includes/sagnis/assets/${filename}`
		);
	}
} else {
	// Preserve inventory in manifest even during an --svg-only run.
	for (const size of microMarkPngSizes) {
		microMarkPngFiles.push(
			`src/wp-includes/sagnis/assets/sagnis-icon-${size}.png`
		);
	}
}

// Mirror Sagnis micro-mark/logo brand assets into the built-in 'sagnis' branding theme folder
// under wp-content/sagnis/branding/sagnis/ so the built-in theme directory holds its own assets.
const builtinThemeDir = path.join(repoRoot, 'src', 'wp-content', 'sagnis', 'branding', 'sagnis');
if (fs.existsSync(builtinThemeDir)) {
	for (const [srcRel, destName] of [
		['src/wp-includes/sagnis/assets/sagnis-logo.svg', 'logo.svg'],
		['src/wp-includes/sagnis/assets/sagnis-logo-white.svg', 'logo-white.svg'],
		['src/wp-includes/sagnis/assets/sagnis-admin-mark.svg', 'admin-mark.svg'],
		['src/wp-includes/sagnis/assets/sagnis-favicon.svg', 'favicon.svg'],
	]) {
		const from = path.join(repoRoot, srcRel);
		if (fs.existsSync(from)) fs.copyFileSync(from, path.join(builtinThemeDir, destName));
	}
}

const canonicalFiles = assets.map(([file]) => `branding/svg/${file}`);
const microMarkBrandingSvgs = [
	'branding/svg/sagnis-favicon.svg',
	'branding/svg/favicon.svg',
	'branding/svg/sagnis-admin-mark.svg',
];
const microMarkRuntimeSvgs = [
	'src/wp-includes/sagnis/assets/sagnis-favicon.svg',
	'src/wp-includes/sagnis/assets/sagnis-admin-mark.svg',
];

fs.writeFileSync(
	path.join(root, 'manifest.json'),
	`${JSON.stringify(
		{
			source: 'branding/source/reference.png',
			trace: 'branding/source/reference-trace.svg',
			palette: 'branding/palette.json',
			background: 'transparent',
			colors: {
				original: '#000000',
				inverse: '#FFFFFF',
			},
			files: [...canonicalFiles, ...microMarkBrandingSvgs],
			canonicalFiles,
			microMark: {
				viewBox: microMarkViewBox,
				description:
					'Simplified 3-bough tree silhouette (bold solid crown, open under-canopy negative space, sturdy flared trunk) separate from the canonical full-detail trace.',
				colors: {
					tile: palette.cream,
					tree: palette.forest,
					adminMark: palette.white,
					adminSurface: palette.earth,
				},
				tileRadius: microMarkTile.rx,
				brandingSvgs: microMarkBrandingSvgs,
				runtimeSvgs: microMarkRuntimeSvgs,
				pngSizes: microMarkPngSizes,
				pngFiles: microMarkPngFiles,
			},
		},
		null,
		2
	)}\n`
);

console.log(
	`Generated ${assets.length} canonical trace SVGs and micro-mark SVGs${svgOnly ? ' (--svg-only)' : ` and ${microMarkPngSizes.length} raster PNGs`}.`
);
