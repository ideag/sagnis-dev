# Sagnis branding themes

Directories under `wp-content/sagnis/branding/` are branding themes selected by the `SAGNIS_BRANDING_MODE` constant in `wp-config.php` (or the `sagnis.branding_mode` filter):

- `sagnis/` — built-in default Sagnis branding (also contains the canonical Sagnis logo/mark/favicon assets used by this theme).
- `stock/` — built-in stock WordPress visual mode (uses core-bundled local assets; stock theme needs no custom logo files, but any custom overrides for stock belong here).

End users can add their own branding theme by creating a new directory here named with a **lowercase alphanumeric + hyphen slug** (e.g. `acme-corp`, matching `/^[a-z0-9][a-z0-9-]{0,62}$/`) containing:

1. **`theme.json`** (required — declarative JSON, never PHP) with optional fields:
   - `brand_name` (string; default: site `blogname`)
   - `logo` (relative filename inside this folder such as `"logo.svg"`, or full `https://` URL) and/or `logo_attachment_id` (WordPress Media Library attachment ID — takes precedence over `logo`)
   - `logo_width`, `logo_height` (integers 16–512; defaults 180×64)
   - `favicon` (optional relative filename inside this folder or `https://` URL; omitted fallback favicon if absent — an uploaded site icon always takes precedence)
   - `link_url` (optional `http(s)://` URL for login logo link; default `home_url('/')`)
   - `tagline` (optional short line shown under brand heading)
   - `footer_text` (optional admin footer line; default `brand_name`)
   - `accent_color` (optional 6-digit hex color like `"#2F5D3A"` used as a small brand accent)
   - `stylesheet` (optional local `.css` filename inside this folder — enqueued on admin and login screens after core/theme base styles)
2. **Assets** (`logo.svg`, `logo.png`, `favicon.svg`, `theme.css`, …) placed **inside this same folder** and referenced by relative filename in `theme.json`. Relative paths must stay inside the folder (`realpath` containment is enforced).

Set `define( 'SAGNIS_BRANDING_MODE', 'acme-corp' );` in `wp-config.php` to activate. Invalid slugs, missing folders, or malformed `theme.json` fall back safely to `'sagnis'`. Because custom themes live in `wp-content/`, they survive manual Sagnis core ZIP updates that preserve `wp-content/` (use your own slug folder rather than editing `sagnis/` or `stock/`). Core-update protections, call-home blocks, PHP version constants/functions, and GPL credits remain intact in all themes.
