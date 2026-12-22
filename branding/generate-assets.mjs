#!/usr/bin/env node

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(fileURLToPath(import.meta.url));
const source = fs.readFileSync(
	path.join(root, 'source', 'reference-trace.svg'),
	'utf8'
);
const treeSource = fs.readFileSync(
	path.join(root, 'source', 'reference-tree-square-trace.svg'),
	'utf8'
);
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
	[
		'favicon.svg',
		documentSvg(
			'Sàgnis tree icon',
			'The original traced tree mark.',
			'0 0 700 700',
			treePathMarkup
		),
	],
];

for (const [file, contents] of assets) {
	fs.writeFileSync(path.join(svgRoot, file), contents);
}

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
			files: assets.map(([file]) => `branding/svg/${file}`),
		},
		null,
		2
	)}\n`
);

console.log(`Generated ${assets.length} exact-trace SVG assets.`);
