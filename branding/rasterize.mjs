#!/usr/bin/env node
/**
 * Deterministic, zero-dependency rasterizer for simple geometric SVG artwork
 * and a minimal PNG (RGBA, 8-bit) writer built on node:zlib.
 *
 * Used by generate-assets.mjs to render pixel-aligned small-size PNG icons from
 * the exact SVG path/rect geometry without a headless browser or native modules.
 * Supports <path> elements with absolute M/L/H/V/C/Q/Z commands, fill-rule
 * ("nonzero" or "evenodd"), and rounded <rect> backgrounds.
 */

import zlib from 'node:zlib';

const CRC_TABLE = new Uint32Array(256).map((_, n) => {
	let c = n;
	for (let k = 0; k < 8; k++) {
		c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
	}
	return c >>> 0;
});

function crc32(buf) {
	let crc = 0xffffffff;
	for (let i = 0; i < buf.length; i++) {
		crc = CRC_TABLE[(crc ^ buf[i]) & 0xff] ^ (crc >>> 8);
	}
	return (crc ^ 0xffffffff) >>> 0;
}

function pngChunk(type, data) {
	const length = Buffer.alloc(4);
	length.writeUInt32BE(data.length, 0);
	const typeAndData = Buffer.concat([Buffer.from(type, 'ascii'), data]);
	const crc = Buffer.alloc(4);
	crc.writeUInt32BE(crc32(typeAndData), 0);
	return Buffer.concat([length, typeAndData, crc]);
}

export function encodePng(width, height, rgba) {
	const stride = width * 4;
	const raw = Buffer.alloc((stride + 1) * height);
	for (let y = 0; y < height; y++) {
		const rowStart = y * (stride + 1);
		raw[rowStart] = 0; // Filter type 0 (None): deterministic and compact at icon sizes.
		rgba.copy(raw, rowStart + 1, y * stride, (y + 1) * stride);
	}
	const ihdr = Buffer.alloc(13);
	ihdr.writeUInt32BE(width, 0);
	ihdr.writeUInt32BE(height, 4);
	ihdr[8] = 8; // bit depth
	ihdr[9] = 6; // RGBA truecolor with alpha
	return Buffer.concat([
		Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]),
		pngChunk('IHDR', ihdr),
		pngChunk('IDAT', zlib.deflateSync(raw, { level: 9 })),
		pngChunk('IEND', Buffer.alloc(0)),
	]);
}

export function parseHexColor(hex) {
	const clean = hex.replace('#', '');
	if (!/^[0-9a-fA-F]{6}$/.test(clean)) {
		throw new Error(`Unsupported color: ${hex}`);
	}
	return [
		parseInt(clean.slice(0, 2), 16),
		parseInt(clean.slice(2, 4), 16),
		parseInt(clean.slice(4, 6), 16),
	];
}

/**
 * Parses an SVG path string (M, L, H, V, C, Q, S, T, Z absolute/relative) into
 * closed polygonal subpaths in SVG user units.
 */
export function parsePathToPolygons(d, curveSteps = 24) {
	const tokens = d.match(/[a-zA-Z]|-?(?:\d+\.?\d*|\.\d+)(?:e[-+]?\d+)?/g) || [];
	const polygons = [];
	let poly = [];
	let cx = 0;
	let cy = 0;
	let startX = 0;
	let startY = 0;
	let prevCtrl = null;
	let prevCmd = '';
	let i = 0;

	const close = () => {
		if (poly.length >= 3) {
			polygons.push(poly);
		}
		poly = [];
	};

	while (i < tokens.length) {
		let cmd = tokens[i++];
		if (/^[a-zA-Z]$/.test(cmd)) {
			// explicit command
		} else {
			cmd = prevCmd;
			i--;
			if (!cmd) throw new Error('Path number before command');
		}
		const rel = cmd === cmd.toLowerCase();
		const C = cmd.toUpperCase();
		const num = () => Number(tokens[i++]);

		if (C === 'M') {
			const x = num();
			const y = num();
			close();
			cx = rel ? cx + x : x;
			cy = rel ? cy + y : y;
			startX = cx;
			startY = cy;
			poly.push([cx, cy]);
			prevCmd = rel ? 'l' : 'L';
			prevCtrl = null;
			continue;
		}
		if (C === 'Z') {
			poly.push([startX, startY]);
			close();
			cx = startX;
			cy = startY;
			prevCtrl = null;
			prevCmd = '';
			continue;
		}
		if (C === 'L') {
			const x = num();
			const y = num();
			cx = rel ? cx + x : x;
			cy = rel ? cy + y : y;
			poly.push([cx, cy]);
		} else if (C === 'H') {
			const x = num();
			cx = rel ? cx + x : x;
			poly.push([cx, cy]);
		} else if (C === 'V') {
			const y = num();
			cy = rel ? cy + y : y;
			poly.push([cx, cy]);
		} else if (C === 'C') {
			let x1 = num();
			let y1 = num();
			let x2 = num();
			let y2 = num();
			let x = num();
			let y = num();
			if (rel) {
				x1 += cx; y1 += cy; x2 += cx; y2 += cy; x += cx; y += cy;
			}
			const ox = cx;
			const oy = cy;
			for (let s = 1; s <= curveSteps; s++) {
				const t = s / curveSteps;
				const mt = 1 - t;
				poly.push([
					mt * mt * mt * ox + 3 * mt * mt * t * x1 + 3 * mt * t * t * x2 + t * t * t * x,
					mt * mt * mt * oy + 3 * mt * mt * t * y1 + 3 * mt * t * t * y2 + t * t * t * y,
				]);
			}
			cx = x; cy = y;
			prevCtrl = [x2, y2];
		} else if (C === 'Q') {
			let x1 = num();
			let y1 = num();
			let x = num();
			let y = num();
			if (rel) {
				x1 += cx; y1 += cy; x += cx; y += cy;
			}
			const ox = cx;
			const oy = cy;
			for (let s = 1; s <= curveSteps; s++) {
				const t = s / curveSteps;
				const mt = 1 - t;
				poly.push([
					mt * mt * ox + 2 * mt * t * x1 + t * t * x,
					mt * mt * oy + 2 * mt * t * y1 + t * t * y,
				]);
			}
			cx = x; cy = y;
			prevCtrl = [x1, y1];
		} else {
			throw new Error(`Unsupported path command: ${cmd}`);
		}
		prevCmd = rel ? C.toLowerCase() : C;
		if (C !== 'C' && C !== 'Q') prevCtrl = null;
	}
	close();
	return polygons;
}

function roundRectToPath(x, y, width, height, rx, ry) {
	const r = Math.min(rx, width / 2);
	const s = Math.min(ry, height / 2);
	return [
		`M ${x + r} ${y}`,
		`L ${x + width - r} ${y}`,
		`C ${x + width - r + 0.5522847498 * r} ${y} ${x + width} ${y + s - 0.5522847498 * s} ${x + width} ${y + s}`,
		`L ${x + width} ${y + height - s}`,
		`C ${x + width} ${y + height - s + 0.5522847498 * s} ${x + width - r + 0.5522847498 * r} ${y + height} ${x + width - r} ${y + height}`,
		`L ${x + r} ${y + height}`,
		`C ${x + r - 0.5522847498 * r} ${y + height} ${x} ${y + height - s + 0.5522847498 * s} ${x} ${y + height - s}`,
		`L ${x} ${y + s}`,
		`C ${x} ${y + s - 0.5522847498 * s} ${x + r - 0.5522847498 * r} ${y} ${x + r} ${y}`,
		'Z',
	].join(' ');
}

/**
 * Renders layers (in back-to-front order) onto an RGBA canvas of `size` x `size`
 * mapping a `viewSize` x `viewSize` SVG viewBox onto it. Each layer is:
 *   { type: 'rect'|'path', ..., fill: '#RRGGBB', fillRule: 'evenodd'|'nonzero' }
 * Coverage uses 16 sub-scanlines per pixel row and exact horizontal span
 * integration (256 coverage levels) for smooth, deterministic anti-aliasing.
 */
export function renderLayersToRgba(layers, size, viewSize = 32) {
	const rgba = Buffer.alloc(size * size * 4, 0);
	const scale = size / viewSize;
	const subRows = 16;

	for (const layer of layers) {
		const [r, g, b] = parseHexColor(layer.fill);
		const d = layer.type === 'rect'
			? roundRectToPath(layer.x, layer.y, layer.width, layer.height, layer.rx || 0, layer.ry ?? layer.rx ?? 0)
			: layer.d;
		const rawPolys = parsePathToPolygons(d);
		const polys = rawPolys.map((pts) => pts.map(([px, py]) => [px * scale, py * scale]));
		const edges = [];
		let minY = Infinity;
		let maxY = -Infinity;
		for (const pts of polys) {
			for (let i = 0; i < pts.length; i++) {
				const [x1, y1] = pts[i];
				const [x2, y2] = pts[(i + 1) % pts.length];
				if (y1 === y2) continue;
				edges.push([x1, y1, x2, y2]);
				minY = Math.min(minY, y1, y2);
				maxY = Math.max(maxY, y1, y2);
			}
		}
		if (!edges.length) continue;

		const yStart = Math.max(0, Math.floor(minY));
		const yEnd = Math.min(size - 1, Math.ceil(maxY));
		const coverage = new Float64Array(size);

		for (let py = yStart; py <= yEnd; py++) {
			coverage.fill(0);
			for (let sub = 0; sub < subRows; sub++) {
				const sy = py + (sub + 0.5) / subRows;
				const hits = [];
				for (const [x1, y1, x2, y2] of edges) {
					if ((y1 <= sy && y2 > sy) || (y2 <= sy && y1 > sy)) {
						const x = x1 + ((sy - y1) * (x2 - x1)) / (y2 - y1);
						const dir = y2 > y1 ? 1 : -1;
						hits.push({ x, dir });
					}
				}
				if (!hits.length) continue;
				hits.sort((a, b) => a.x - b.x);
				let winding = 0;
				let spanStart = 0;
				for (const { x, dir } of hits) {
					const insideBefore = layer.fillRule === 'evenodd' ? winding % 2 !== 0 : winding !== 0;
					winding += dir;
					const insideAfter = layer.fillRule === 'evenodd' ? winding % 2 !== 0 : winding !== 0;
					if (!insideBefore && insideAfter) {
						spanStart = x;
					} else if (insideBefore && !insideAfter) {
						// Exact horizontal overlap of [spanStart, x] with each pixel column.
						const left = Math.max(0, Math.floor(spanStart));
						const right = Math.min(size - 1, Math.ceil(x) - 1);
						for (let px = left; px <= right; px++) {
							const ov = Math.min(x, px + 1) - Math.max(spanStart, px);
							if (ov > 0) coverage[px] += (ov * 1) / subRows;
						}
					}
				}
			}
			for (let px = 0; px < size; px++) {
				const cov = Math.min(1, Math.max(0, coverage[px]));
				if (cov <= 0) continue;
				const idx = (py * size + px) * 4;
				const sa = cov * 255;
				const da = rgba[idx + 3];
				const outA = sa + da * (1 - cov);
				if (outA > 0) {
					rgba[idx] = Math.round((r * sa + rgba[idx] * da * (1 - cov)) / outA);
					rgba[idx + 1] = Math.round((g * sa + rgba[idx + 1] * da * (1 - cov)) / outA);
					rgba[idx + 2] = Math.round((b * sa + rgba[idx + 2] * da * (1 - cov)) / outA);
					rgba[idx + 3] = Math.round(outA);
				}
			}
		}
	}
	return rgba;
}

export function rasterizeSvgToPng(layers, size, viewSize = 32) {
	return encodePng(size, size, renderLayersToRgba(layers, size, viewSize));
}
