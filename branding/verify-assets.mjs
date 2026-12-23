#!/usr/bin/env node

import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import zlib from 'node:zlib';
import { renderLayersToRgba } from './rasterize.mjs';

const root = path.dirname(fileURLToPath(import.meta.url));
const repoRoot = path.join(root, '..');
const manifest = JSON.parse(
	fs.readFileSync(path.join(root, 'manifest.json'), 'utf8')
);
const palette = JSON.parse(
	fs.readFileSync(path.join(root, 'palette.json'), 'utf8')
);

function relativeLuminance(hex) {
	const rgb = hex
		.replace('#', '')
		.match(/.{2}/g)
		.map((part) => parseInt(part, 16) / 255)
		.map((c) => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
	return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
}

function contrastRatio(hexA, hexB) {
	const a = relativeLuminance(hexA);
	const b = relativeLuminance(hexB);
	return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
}

assert.equal(manifest.background, 'transparent');
assert.equal(manifest.colors.original, '#000000');
assert.equal(manifest.colors.inverse, '#FFFFFF');
assert.equal(palette.colors.forest, '#2F5D3A');
assert.equal(palette.colors.bark, '#5A3E2B');
assert.equal(palette.colors.cream, '#F5F1E8');
assert.equal(palette.colors.earth, '#3D2D22');
assert.equal(palette.colors.white, '#FFFFFF');

// ---------------------------------------------------------------------------
// 1. Canonical full-detail reference trace SVGs (strict trace guarantees).
// ---------------------------------------------------------------------------
const canonicalFiles = manifest.canonicalFiles;
assert.ok(
	Array.isArray(canonicalFiles) && canonicalFiles.length === 6,
	'Expected six canonical trace SVGs in manifest.canonicalFiles'
);
for (const relative of canonicalFiles) {
	assert.ok(manifest.files.includes(relative), `${relative} missing from manifest.files`);
	const file = path.join(repoRoot, relative);
	const svg = fs.readFileSync(file, 'utf8');
	assert.ok(svg.includes('viewBox='), `${relative} lacks viewBox`);
	assert.ok(
		svg.includes('xmlns="http://www.w3.org/2000/svg"'),
		`${relative} lacks SVG namespace`
	);
	assert.ok(!/<text\b/.test(svg), `${relative} contains text`);
	assert.ok(!/<rect\b/.test(svg), `${relative} contains a background rect`);
	assert.ok(svg.includes('<path'), `${relative} contains no trace path`);
	const fills = [...svg.matchAll(/fill="([^"]+)"/g)].map((m) => m[1]);
	for (const fill of fills) {
		assert.ok(
			['#000000', '#FFFFFF'].includes(fill),
			`${relative} has unexpected non-trace fill ${fill}`
		);
	}
}

const normalize = (svg) =>
	svg
		.replace(/<title[^>]*>.*?<\/title>/s, '')
		.replace(/<desc[^>]*>.*?<\/desc>/s, '')
		.replace(/fill="#000000"/g, 'fill="#COLOR"')
		.replace(/fill="#FFFFFF"/g, 'fill="#COLOR"');

for (const stem of ['sagnis-logo', 'sagnis-icon', 'sagnis-wordmark']) {
	const black = fs.readFileSync(path.join(root, 'svg', `${stem}.svg`), 'utf8');
	const white = fs.readFileSync(
		path.join(root, 'svg', `${stem}-white.svg`),
		'utf8'
	);
	assert.equal(normalize(black), normalize(white), `${stem} inverse changed the trace`);
}

// Canonical trace path data must remain byte-identical to the committed traces.
const refSource = fs.readFileSync(
	path.join(root, 'source', 'reference-trace.svg'),
	'utf8'
);
const refTreeSource = fs.readFileSync(
	path.join(root, 'source', 'reference-tree-square-trace.svg'),
	'utf8'
);
const slicePaths = (svg) =>
	svg.slice(svg.indexOf('<path'), svg.lastIndexOf('</svg>')).trim();
assert.ok(
	fs.readFileSync(path.join(root, 'svg', 'sagnis-logo.svg'), 'utf8').includes(slicePaths(refSource)),
	'sagnis-logo.svg no longer matches canonical reference-trace.svg paths'
);
assert.ok(
	fs.readFileSync(path.join(root, 'svg', 'sagnis-icon.svg'), 'utf8').includes(slicePaths(refTreeSource)),
	'sagnis-icon.svg no longer matches canonical reference-tree-square-trace.svg paths'
);

// Runtime copies of canonical traces stay byte-identical to branding sources.
const runtimeDir = path.join(repoRoot, 'src', 'wp-includes', 'sagnis', 'assets');
for (const name of [
	'sagnis-logo.svg',
	'sagnis-logo-white.svg',
	'sagnis-icon.svg',
	'sagnis-icon-white.svg',
]) {
	assert.equal(
		fs.readFileSync(path.join(runtimeDir, name), 'utf8'),
		fs.readFileSync(path.join(root, 'svg', name), 'utf8'),
		`Runtime ${name} differs from branding/svg/${name}`
	);
}

// ---------------------------------------------------------------------------
// 2. Micro-mark SVGs (simplified geometry, backing tile allowed, palette colors).
// ---------------------------------------------------------------------------
const mm = manifest.microMark;
assert.ok(mm && typeof mm === 'object', 'manifest.microMark is required');
assert.equal(mm.viewBox, '0 0 32 32');

for (const relative of [...mm.brandingSvgs, ...mm.runtimeSvgs]) {
	const svg = fs.readFileSync(path.join(repoRoot, relative), 'utf8');
	assert.ok(svg.includes('viewBox="0 0 32 32"'), `${relative} must use 0 0 32 32 viewBox`);
	assert.ok(svg.includes('xmlns="http://www.w3.org/2000/svg"'));
	assert.ok(!/<text\b/.test(svg), `${relative} contains text`);
	assert.ok(svg.includes('<path'), `${relative} lacks micro-mark path`);
	assert.ok(!/<(?:image|script)\b/.test(svg), `${relative} contains forbidden element`);

	const dValues = [...svg.matchAll(/\bd="([^"]+)"/g)].map((m) => m[1]);
	const totalPathChars = dValues.reduce((sum, d) => sum + d.length, 0);
	assert.ok(
		totalPathChars > 1000 && totalPathChars < 15000,
		`${relative} path geometry is not a simplified micro-mark (${totalPathChars} chars)`
	);

	if (relative.endsWith('sagnis-admin-mark.svg')) {
		assert.ok(!/<rect\b/.test(svg), `${relative} admin mark should be transparent`);
		assert.ok(svg.includes(`fill="${mm.colors.adminMark}"`), `${relative} lacks white mark color`);
	} else {
		assert.ok(svg.includes(`fill="${mm.colors.tile}"`), `${relative} lacks cream tile color`);
		assert.ok(svg.includes(`fill="${mm.colors.tree}"`), `${relative} lacks forest tree color`);
		assert.ok(/<rect\b[^>]*\brx="7"/.test(svg), `${relative} lacks rounded-square tile`);
	}
}

assert.equal(mm.colors.tile, palette.colors.cream);
assert.equal(mm.colors.tree, palette.colors.forest);
assert.equal(mm.colors.adminMark, palette.colors.white);
assert.equal(mm.colors.adminSurface, palette.colors.earth);

const tileContrast = contrastRatio(mm.colors.tree, mm.colors.tile);
const adminContrast = contrastRatio(mm.colors.adminMark, mm.colors.adminSurface);
const adminForestHoverContrast = contrastRatio(mm.colors.adminMark, palette.colors.forest);
assert.ok(tileContrast >= 4.5, `Favicon contrast too low: ${tileContrast.toFixed(2)}:1`);
assert.ok(adminContrast >= 4.5, `Admin bar mark contrast too low: ${adminContrast.toFixed(2)}:1`);
assert.ok(adminForestHoverContrast >= 4.5, 'Admin bar mark on forest hover lacks contrast');

// Runtime micro-mark SVGs are byte-identical to branding sources.
for (const name of ['sagnis-favicon.svg', 'sagnis-admin-mark.svg']) {
	assert.equal(
		fs.readFileSync(path.join(runtimeDir, name), 'utf8'),
		fs.readFileSync(path.join(root, 'svg', name), 'utf8'),
		`Runtime ${name} differs from branding/svg/${name}`
	);
}

// ---------------------------------------------------------------------------
// 3. Micro-mark raster PNGs: signature, IHDR dimensions, and reproducibility.
// ---------------------------------------------------------------------------
assert.deepEqual(mm.pngSizes, [16, 32, 48, 64]);
assert.equal(mm.pngFiles.length, mm.pngSizes.length);
const expectedTile = {
	type: 'rect',
	x: 0,
	y: 0,
	width: 32,
	height: 32,
	rx: mm.tileRadius,
	fill: mm.colors.tile,
};

mm.pngSizes.forEach((size, index) => {
	const relative = mm.pngFiles[index];
	const abs = path.join(repoRoot, relative);
	assert.ok(fs.existsSync(abs), `Missing micro-mark PNG ${relative}`);
	assert.ok(
		relative === `src/wp-includes/sagnis/assets/sagnis-icon-${size}.png`,
		`Unexpected PNG filename for size ${size}: ${relative}`
	);
	const buf = fs.readFileSync(abs);
	assert.ok(buf.length > 64, `${relative} is unexpectedly small`);
	assert.equal(
		buf.subarray(0, 8).toString('hex'),
		'89504e470d0a1a0a',
		`${relative} lacks PNG signature`
	);
	assert.equal(buf.subarray(12, 16).toString('ascii'), 'IHDR');
	assert.equal(buf.readUInt32BE(16), size, `${relative} IHDR width != ${size}`);
	assert.equal(buf.readUInt32BE(20), size, `${relative} IHDR height != ${size}`);
	assert.equal(buf[24], 8, `${relative} must be 8-bit PNG`);
	assert.equal(buf[25], 6, `${relative} must be RGBA PNG`);

	// Verify committed PNG pixels match deterministic rasterization of the
	// micro-mark. Compare decoded RGBA pixels rather than compressed IDAT bytes
	// so verification is independent of Node's bundled zlib version.
	const dAttr = fs
		.readFileSync(path.join(root, 'svg', 'sagnis-favicon.svg'), 'utf8')
		.match(/<path d="([^"]+)"/)[1];
	const expectedRgba = renderLayersToRgba(
		[expectedTile, { type: 'path', d: dAttr, fill: mm.colors.tree }],
		size,
		32
	);
	const idatParts = [];
	let pos = 8;
	while (pos + 8 <= buf.length) {
		const len = buf.readUInt32BE(pos);
		const type = buf.subarray(pos + 4, pos + 8).toString('ascii');
		if (type === 'IDAT') {
			idatParts.push(buf.subarray(pos + 8, pos + 8 + len));
		}
		pos += 12 + len;
	}
	const raw = zlib.inflateSync(Buffer.concat(idatParts));
	assert.equal(raw.length, size * (size * 4 + 1), `${relative} decompressed size mismatch`);
	const pixels = Buffer.alloc(size * size * 4);
	for (let y = 0; y < size; y++) {
		const rowStart = y * (size * 4 + 1);
		assert.equal(raw[rowStart], 0, `${relative} row ${y} must use filter None`);
		raw.copy(pixels, y * size * 4, rowStart + 1, rowStart + 1 + size * 4);
	}
	assert.ok(
		pixels.equals(expectedRgba),
		`${relative} pixels are stale; run node branding/generate-assets.mjs to regenerate`
	);
});

console.log(
	`Verified ${canonicalFiles.length} canonical trace SVGs, ${mm.brandingSvgs.length + mm.runtimeSvgs.length} micro-mark SVGs (tile contrast ${tileContrast.toFixed(2)}:1, admin bar contrast ${adminContrast.toFixed(2)}:1), and ${mm.pngSizes.length} deterministic micro-mark PNGs.`
);
