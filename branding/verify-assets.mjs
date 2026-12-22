#!/usr/bin/env node

import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(fileURLToPath(import.meta.url));
const manifest = JSON.parse(
	fs.readFileSync(path.join(root, 'manifest.json'), 'utf8')
);
const palette = JSON.parse(
	fs.readFileSync(path.join(root, 'palette.json'), 'utf8')
);

assert.equal(manifest.background, 'transparent');
assert.equal(manifest.colors.original, '#000000');
assert.equal(manifest.colors.inverse, '#FFFFFF');
assert.equal(palette.colors.forest, '#2F5D3A');
assert.equal(palette.colors.bark, '#5A3E2B');
assert.equal(palette.colors.cream, '#F5F1E8');

for (const relative of manifest.files) {
	const file = path.join(root, '..', relative);
	const svg = fs.readFileSync(file, 'utf8');
	assert.ok(svg.includes('viewBox='), `${relative} lacks viewBox`);
	assert.ok(svg.includes('xmlns="http://www.w3.org/2000/svg"'));
	assert.ok(!/<text\b/.test(svg), `${relative} contains text`);
	assert.ok(!/<rect\b/.test(svg), `${relative} contains a background`);
	assert.ok(svg.includes('<path'), `${relative} contains no trace path`);
}

const black = fs.readFileSync(
	path.join(root, 'svg', 'sagnis-logo.svg'),
	'utf8'
);
const white = fs.readFileSync(
	path.join(root, 'svg', 'sagnis-logo-white.svg'),
	'utf8'
);
const normalize = (svg) =>
	svg
		.replace(/<title[^>]*>.*?<\/title>/s, '')
		.replace(/<desc[^>]*>.*?<\/desc>/s, '')
		.replace(/fill="#000000"/g, 'fill="#COLOR"')
		.replace(/fill="#FFFFFF"/g, 'fill="#COLOR"');
assert.equal(normalize(black), normalize(white), 'inverse changed the trace');

console.log(`Verified ${manifest.files.length} exact-trace SVG assets.`);
