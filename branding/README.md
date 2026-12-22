# Sagnis reference trace

These assets are direct vector traces of `source/reference.png`. The original
black linework is preserved: tree, leaves, roots, ground line, spacing, and
handwritten `Sàgnis` wordmark.

No colors, substitute fonts, redesigned geometry, or background artwork have
been introduced. SVG backgrounds are transparent.

The branding palette is defined separately in `palette.json`. It uses earthy
forest green, moss green, bark brown, deep earth brown, and warm cream. The
palette is intended for product UI, surfaces, controls, and future color
applications; it does not alter the faithful black or white reference traces.

## Files

- `svg/sagnis-logo.svg` — complete black trace
- `svg/sagnis-logo-white.svg` — the identical trace in white
- `svg/sagnis-icon.svg` — square tree, roots, ground line, and grass trace; no wordmark
- `svg/sagnis-icon-white.svg` — identical square tree trace in white
- `svg/sagnis-wordmark.svg` — original wordmark trace
- `svg/sagnis-wordmark-white.svg` — identical wordmark trace in white
- `svg/favicon.svg` — tree trace for favicon use
- `manifest.json` — generated inventory and source metadata
- `palette.json` — Sagnis earthy green/brown color system

The white variants are intended for dark backgrounds. They are generated from
the same path data as the black variants; only the fill color changes.
The square assets contain the complete tree and grass artwork inside their
square viewBox, with balanced graceful ground-line ends on both sides, and
contain no wordmark geometry.

## Earthy color system

| Token | Hex | Role |
| --- | --- | --- |
| `forest` | `#2F5D3A` | Primary green and dark UI surfaces |
| `moss` | `#6F8F57` | Secondary green and accents |
| `bark` | `#5A3E2B` | Brown secondary color and illustration accents |
| `earth` | `#3D2D22` | Dark text and deep brown |
| `cream` | `#F5F1E8` | Warm light surface |
| `white` | `#FFFFFF` | Reversed text and marks |

Use `earth` or `forest` for primary text on `cream`. Use `white` on `forest`
or `bark` surfaces. The black and white logo files remain the canonical
reference-trace assets.

## Regeneration and verification

The committed `source/reference-trace.svg` is the Potrace output from the
provided `source/reference.png`. It is kept as source data so regeneration
does not depend on a font, external asset repository, or network download.

```bash
npm run brand:generate
npm run brand:verify
```

`brand:verify` checks transparent SVG structure, the absence of font-dependent
text, and that the black and white complete logos contain identical paths.
