# Sagnis brand assets: canonical traces and micro-mark

## Canonical reference traces

The six canonical SVG assets are direct vector traces of `source/reference.png`
(via `source/reference-trace.svg` and `source/reference-tree-square-trace.svg`).
The original black linework is preserved: tree, leaves, roots, ground line,
spacing, and handwritten `Sàgnis` wordmark. These are the canonical marks for
large surfaces (logo lockups, About page, 128/192/512px icons).

No colors, substitute fonts, redesigned geometry, or background artwork have
been introduced into the canonical traces. Canonical SVG backgrounds are
transparent, contain no `<rect>` or `<text>` elements, and black/white variants
share identical path data.

### Canonical trace files

- `svg/sagnis-logo.svg` — complete black trace
- `svg/sagnis-logo-white.svg` — the identical trace in white
- `svg/sagnis-icon.svg` — square tree, roots, ground line, and grass trace; no wordmark
- `svg/sagnis-icon-white.svg` — identical square tree trace in white
- `svg/sagnis-wordmark.svg` — original wordmark trace
- `svg/sagnis-wordmark-white.svg` — identical wordmark trace in white

The square assets contain the complete tree and grass artwork inside their
square viewBox, with balanced graceful ground-line ends on both sides, and
contain no wordmark geometry. Runtime copies of `sagnis-logo*.svg` and
`sagnis-icon*.svg` in `src/wp-includes/sagnis/assets/` are byte-identical copies
of these files.

## Micro-mark (small-size favicon and admin bar mark, #45)

Downscaling the 43 KB reference trace to 16–32 px produces faint gray hairlines
that vanish on dark browser chrome. `branding/svg/sagnis-*.svg` micro-marks are a
**separate, purpose-designed simplified branching tree mark** for small sizes (16, 20,
24, 32, and 48 CSS px):

- **Geometry:** a simplified interpretation of the reference tree's signature
  structure — open twin-bough limbs rising from the ground with negative-space
  windows beneath outward branches, nine simplified almond leaves at branch
  tips, a wide horizontal ground line, and four primary roots that fork outward
  into secondary rootlets below ground (not a solid round lollipop canopy and
  not hairline root spokes). Strokes and leaf transforms are pre-baked into
  filled outline subpaths (`fill-rule="nonzero"`, consistent winding) on a
  `0 0 32 32` viewBox so SVG and the pure-Node PNG rasterizer match exactly.
- **Favicon tile:** a solid warm cream `#F5F1E8` rounded-square tile
  (`rx=7` on the 32-unit grid, i.e. 3.5 px at 16 px) with a forest green
  `#2F5D3A` tree. The tile gives strong edge contrast on **both** light and dark
  browser tab bars and bookmarks bars; internal tree-to-tile contrast is
  **6.78:1** (≥ 4.5:1 WCAG AA).
- **Admin bar mark:** the same simplified branching tree in white `#FFFFFF` on
  a transparent background for the dark `#3D2D22` (`earth`) admin bar, where
  contrast is **13.15:1** (and 7.64:1 on `#2F5D3A` forest hover surfaces). It is
  displayed at 24×24 CSS px in `#wp-admin-bar-wp-logo` and reads distinctly next
  to the #41 site-name home icon (house Dashicon/SVG), which is not replaced.
- **Admin menu (`#adminmenu`):** audited in #45 — Sagnis does not place a tree
  icon inside `#adminmenu .wp-menu-image`. Menu items use Dashicons colored
  `#F5F1E8` on `#3D2D22` (11.2:1 contrast), which are crisp at 20×20 px, so those
  remain unmodified.

### Micro-mark files

| File | Purpose |
| --- | --- |
| `svg/sagnis-favicon.svg` | Primary micro-mark SVG favicon (cream tile + forest tree) |
| `svg/favicon.svg` | Backwards-compatible branding alias of `sagnis-favicon.svg` (no longer the 43 KB trace) |
| `svg/sagnis-admin-mark.svg` | White simplified tree micro-mark on transparent background for the dark admin bar |
| `src/wp-includes/sagnis/assets/sagnis-favicon.svg` | Runtime copy served by `sagnis_asset_url()` via `sagnis_add_vector_favicon()` |
| `src/wp-includes/sagnis/assets/sagnis-admin-mark.svg` | Runtime copy used by the 24px admin bar logo in `identity.php` |
| `src/wp-includes/sagnis/assets/sagnis-icon-16.png` | Micro-mark 16px raster PNG |
| `src/wp-includes/sagnis/assets/sagnis-icon-32.png` | Micro-mark 32px raster PNG (replaces illegible trace downscale) |
| `src/wp-includes/sagnis/assets/sagnis-icon-48.png` | Micro-mark 48px raster PNG |
| `src/wp-includes/sagnis/assets/sagnis-icon-64.png` | Micro-mark 64px raster PNG |

Large fallback site icon sizes (`128`, `192`, `512`) continue to use the
existing canonical trace PNGs (`sagnis-icon-128.png`, `sagnis-icon-192.png`,
`sagnis-icon-512.png`). `site-icon.php` maps requested `get_site_icon_url()`
sizes `<=16`, `<=32`, `<=48`, and `<=64` to the micro-mark PNGs and larger
sizes to the canonical PNGs, never overriding an administrator-uploaded icon.
`#adminmenu` Dashicons and #41's `wp_admin_bar_show_site_icons` behavior are
preserved.

## Earthy color system

The branding palette is defined in `palette.json` and is used for product UI,
surfaces, controls, and the micro-mark (not the canonical black/white traces):

| Token | Hex | Role |
| --- | --- | --- |
| `forest` | `#2F5D3A` | Primary green and micro-mark tree on cream |
| `moss` | `#6F8F57` | Secondary green and accents |
| `bark` | `#5A3E2B` | Brown secondary color and illustration accents |
| `earth` | `#3D2D22` | Dark text, deep brown, and admin bar surface |
| `cream` | `#F5F1E8` | Warm light surface and micro-mark favicon tile |
| `white` | `#FFFFFF` | Reversed text, marks, and admin bar micro-mark |

Use `earth` or `forest` for primary text on `cream`. Use `white` on `forest`,
`earth`, or `bark` surfaces. The black and white logo files remain the canonical
reference-trace assets.

## Regeneration and verification

The committed `source/reference-trace.svg` is the Potrace output from the
provided `source/reference.png`. It is kept as source data so regeneration
does not depend on a font, external asset repository, or network download.

```bash
npm run brand:generate       # regenerates canonical + micro-mark SVGs, PNGs, and manifest.json
npm run brand:generate:svg   # regenerates SVGs and manifest.json only (--svg-only)
npm run brand:verify         # verifies canonical traces, micro-marks, contrast, and PNGs
```

Both scripts can also be run directly with Node (`node branding/generate-assets.mjs`
and `node branding/verify-assets.mjs`) without installing `node_modules`:

- `generate-assets.mjs` renders the micro-mark SVG layers to 16/32/48/64 px PNGs
  using `branding/rasterize.mjs` — a deterministic, zero-dependency rasterizer
  (16 sub-scanlines per pixel row with exact horizontal span integration for
  256 coverage levels) and a built-in `node:zlib` PNG encoder. It uses only
  declared Node built-ins, needs no headless browser or native image packages,
  and produces byte-identical PNGs on repeated runs.
- It writes micro-mark SVGs to `branding/svg/` and copies runtime SVG/PNG assets
  into `src/wp-includes/sagnis/assets/` (which Grunt `build` then copies into
  `build/` and `tools/sagnis/package.sh` requires in the release ZIP). Re-running
  it with the same Node runtime produces byte-identical files; PNG RGBA pixels
  are also bit-for-bit identical across Node/zlib versions.
- `verify-assets.mjs` enforces transparent backgrounds, absence of `<rect>` and
  `<text>`, identical black/white path data, and exact reference trace paths on
  the **canonical trace assets** only. For **micro-mark assets** it checks
  `viewBox`, absence of `<text>`, expected palette colors, simplified path
  complexity, WCAG contrast ratios, runtime copy parity, PNG IHDR dimensions
  matching filenames, and pixel-exact equality with a fresh deterministic raster
  render (decoded RGBA pixels compared, so verification works across Node/zlib versions).
