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
const microMarkTreePath =
	'M 11 28 C 12.8 26 14 24 14 21.4 ' +
	'C 11.4 20.6 9 20.4 6.8 19.2 C 4.2 17.8 3.4 14.6 5.2 12 ' +
	'C 4.8 9.2 7.4 7 10.4 7.8 C 11.4 5 13.8 3.8 16 3.6 ' +
	'C 18.2 3.8 20.6 5 21.6 7.8 C 24.6 7 27.2 9.2 26.8 12 ' +
	'C 28.6 14.6 27.8 17.8 25.2 19.2 C 23 20.4 20.6 20.6 18 21.4 ' +
	'C 18 24 19.2 26 21 28 Z';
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
	'Simplified Sàgnis tree silhouette in forest green on a warm cream rounded-square tile for small browser icons.',
	[microMarkTile, microMarkTreeLayer]
);
const adminMarkSvg = microMarkSvg(
	'Sàgnis admin bar micro-mark',
	'Simplified Sàgnis tree silhouette in white on a transparent background for the dark admin bar.',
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
