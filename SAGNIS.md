# Sagnis development and packaging

Sagnis is an enhancement layer on top of WordPress Core, packaged as a complete WordPress-compatible release. It improves WordPress in ways not reachable through hooks and filters alone — while maintaining compatibility with the broader WordPress ecosystem. This repository owns the source snapshot, dependency integration, build automation, and packaging logic used to produce its installable ZIP files.

**Current status:** source/bootstrap only. Test packages are not official Sagnis releases. Rebranding and the release-gate checks in [issue #2](https://github.com/sagnis/sagnis-dev/issues/2) must be completed before the first versioned release.

## Fixed baseline

| Component | Version or identity |
| --- | --- |
| WordPress source | `WordPress/wordpress-develop` tag `7.2.0` |
| WordPress source commit | `790d8bafc313b3d151e7bb8f0e87749a56c2038e` |
| Production WordPress compatibility version | `7.2` |
| Gutenberg source commit | `616b106293ce00eda335743991c001e58e8f3db3` |
| Gutenberg artifact SHA-256 | `sha256:2e154b7bbd746924678ca38aba4428b1caab61c9d6df7a444d4cc71abb73887c` |
| Node | Version in `.nvmrc` |
| npm | `>=11.16.0` |

There is no automatic upstream synchronization. Future WordPress or Gutenberg updates must be reviewed, tested, and committed deliberately.

## Build-time dependency boundary

All Sagnis integration and packaging code is stored here. A clean build requires network access only for declared build-time inputs:

- npm packages locked by `package-lock.json`.
- The core-specific Gutenberg build artifact configured in `package.json`.
- GitHub-hosted Actions when the optional CI workflow is used.

The Gutenberg downloader resolves the configured OCI manifest and rejects it unless its blob digest exactly matches `gutenberg.digest`. The downloaded bytes are hashed again before extraction. The extracted source commit and artifact digest are recorded in the ignored `gutenberg/` directory and checked on later builds.

Gutenberg is integrated into the WordPress build. It is not a separate plugin requirement, and an installed Sagnis site does not need GitHub, GHCR, npm, or another source repository.

## Local build

Prerequisites:

- The Node version from `.nvmrc` and npm `>=11.16.0`.
- `tar`, `zip`, and `unzip` on `PATH`.

From the repository root:

```bash
npm ci
npm run build
```

The first build downloads and verifies the pinned Gutenberg artifact. Later builds reuse `gutenberg/` when both its source commit and digest match the lock. Delete that directory to force a fresh download.

The production WordPress installation is written to `build/`.

## Package a test ZIP

After building:

```bash
npm run package:test
```

This creates:

```text
dist/sagnis-test.zip
dist/sagnis-test.zip.sha256
```

To use a different non-release label:

```bash
npm run package:zip -- test-001
```

The packaging script verifies required WordPress files, rejects development `-src` versions, tests the ZIP, and verifies its checksum. Every archive entry is contained under a top-level `wordpress/` directory. `build/`, `dist/`, `gutenberg/`, and `node_modules/` are not committed.

To install a test package, extract the ZIP and serve the resulting `wordpress/` directory as a WordPress installation, then open it in a browser to run the installer. These packages are for validation until the rebrand gate is complete.

### Test a pull request ZIP in WordPress Playground

With `gh` (authenticated), `unzip`, and `npx` installed:

```bash
bash tools/sagnis/playground-pr.sh 10
```

This finds the latest successful CI package artifact for the PR's current commit, downloads it into a temporary directory, auto-installs it with the site title `Sagnis Test Site` (instead of Playground's `My WordPress Website` default), and serves it with `@wp-playground/cli` at `http://127.0.0.1:9400/wp-admin` (auto-logged in). Add `--port 9410` to change the port, `--site-title "My Demo Site"` to customize the test site title in auto-installed mode, `--installer` to skip installation and test the Sagnis installer at `/wp-admin/install.php` (where you enter your own site title), or `--wait` to wait for CI if the current head commit has not finished building yet. Temporary files are removed when the server exits.

## CI

`.github/workflows/package.yml` runs on pull requests to `main`, pushes to `main`, and manual dispatch. It:

1. Uses the repository's Node/npm versions.
2. Caches Gutenberg by its locked digest.
3. Installs locked npm dependencies and builds WordPress.
4. Creates and validates a test ZIP and SHA-256 checksum.
5. Uploads them as a seven-day GitHub Actions artifact.

The workflow has read-only repository permissions and never creates a GitHub Release. Inherited WordPress workflows that call upstream reusable workflows are not part of the Sagnis automation.

## Runtime branding and core patches

Sagnis runtime identity is separated from WordPress API compatibility so upstream patches remain reviewable:

- `src/wp-includes/sagnis/` — Sagnis version (`1.0.0-alpha.1`), product and support URLs, logo/icon assets, login, installer (`gettext` + `style_loader_tag`), and metadata hooks, and the manual-only core update policy.
- `src/wp-admin/sagnis/` — admin-only hooks for the Sagnis welcome panel, admin styles, and Sagnis palette CSS variables.
- `patches/core/` — numbered `.patch` files for unavoidable direct edits to upstream core files. See [`patches/README.md`](patches/README.md) for the current patch inventory and rationale. Early Bootstrap v1 load-order and load-time rules are documented in [`docs/bootstrap.md`](docs/bootstrap.md).

Version mapping: **Sagnis `1.0.0-alpha.1`** is the distribution release version (`sagnis_version()`), separate from the **WordPress `7.2`** compatibility version (`$wp_version` / `wp_get_wp_version()`, never modified; source baseline `7.2.0` for early alpha). Prerelease iterations follow the series `1.0.0-alpha.1`, `1.0.0-alpha.2`, … (`alpha.x` builds may repeat) before `1.0.0-beta.1` and the stable `1.0.0` release. Early alpha builds are **English-only (`en_US`)** and **single-site by default** for MVP: the installer skips the language-pack step and localized Sagnis support is not claimed. Restoring stock WordPress UI language packs (#7) is targeted for `beta.1` as restoration of a core capability, not a new Sagnis feature. Roadmap direction on the way to `1.0` (not shipped in alpha.1) includes **multisite under the hood for every site** (#48), **native multilingual content publishing** on that foundation (#49), and **following the latest stable WordPress core promptly** (#28 — core updates stay manual verified ZIPs in alpha/beta).

The pre-release core-update policy disables WordPress.org core version-check requests, upstream core offers, automatic core updates, and upstream core ZIP downloads. Plugin and theme update checks and manual updates remain enabled, while plugin and theme automatic updates are disabled by default on new installs. Plugin and theme updates are left untouched.

The remaining outbound WordPress.org connections, the data they send, and the eliminated calls-home endpoints are documented in [`docs/calls-home.md`](docs/calls-home.md).

GitHub Releases version checks (#22, `src/wp-includes/sagnis/release-check.php`) query `api.github.com` (`/releases?per_page=10`, cached 12 hours on success and 20 minutes on errors/no release) for Sagnis versions compared only against `sagnis_version()`. They never populate WordPress.org `update_core` offers and display a manual download card (ZIP, release notes, SHA-256 checksum, manual steps) with a graceful fallback to the installed Sagnis version when GitHub is unreachable, rate-limited, private, or has no matching ZIP asset. Set the `sagnis.disable_release_check` filter to `true` to disable outbound GitHub release checks.

## White-label mode (`SAGNIS_HIDE_BRANDING`)

Site owners can hide visible Sagnis branding (white-label the admin and login experience) without patching core files by defining a constant in `wp-config.php` before `wp-settings.php` loads (for example next to the other custom constants):

```php
define( 'SAGNIS_HIDE_BRANDING', true );
```

A commented example block is also included in the root `wp-config-sample.php` template. Branding is shown normally when the constant is undefined or falsy (`false`).

**Decision helper and filter:** All white-label surfaces check `sagnis_branding_hidden()` in `src/wp-includes/sagnis/brand.php` at render/hook time. It computes `$hidden = (bool) ( defined( 'SAGNIS_HIDE_BRANDING' ) && SAGNIS_HIDE_BRANDING )` and returns `(bool) apply_filters( 'sagnis.branding_hidden', $hidden )`. Use the `sagnis.branding_hidden` filter (per the `sagnis.` hook naming convention) only to override per context if needed; it defaults to the constant value.

### What changes when hidden

- **Login:** logo link points to `home_url( '/' )`, link text is the site name (`blogname`), `<title>` drops the `&#8212; WordPress` / Sagnis suffix, `body.login` gets `login-white-label` so `login.css` renders plain site-name text with `background-image: none` (no broken/empty logo slot), and no Sagnis fallback favicon is emitted. A custom administrator-uploaded site icon is preserved; when no custom icon exists, core fallback favicon links are omitted (`get_site_icon_url` returns `''` for core fallback URLs and the Sagnis SVG favicon hook bails early) so neither a Sagnis nor a stock WordPress logo is forced into the browser tab.
- **Admin bar:** the `wp-logo` node becomes a plain text `Dashboard` link to `admin_url()` (no `<img>` logo) and Sagnis-branded `about`/`contribute`/`documentation`/`learn`/`support-forums`/`feedback` child nodes are removed (with a neutral fallback when `remove_node` is unavailable).
- **Titles and footers:** `admin_title` drops the trailing Sagnis/WordPress suffix; `admin_footer_text` is just the site name; `update_footer` is empty; At-a-Glance `update_right_now_text` is `Version %1$s running %2$s theme.`
- **Generator and mail:** `the_generator` output is `''` for HTML/RSS/Atom/RDF/comment types (never falling back to WordPress's generator tag); WXR `export` output is left untouched for importer compatibility. `sagnis.the_generator` still fires from `sagnis_emit_generator_filter()` with `''` markup so a developer can explicitly supply custom markup if desired (on feed hooks with raw `$type = ''`, `$resolved_type` is `''` because Sagnis markup was already omitted). Outgoing `wp_mail_from_name` uses `blogname` (fallback `Site`).
- **About page:** `sagnis.replace_about_body` still returns `true`, so stock upstream WordPress About HTML (and its external `s.w.org` images/promo links) never renders. Instead a self-contained neutral summary renders with `.wrap.about__container.sagnis-about`, local About/Credits/Freedoms tabs, release version and WordPress compatibility version facts, manual-update policy note, and GPL/license/attribution links (`license.txt`, `credits.php`, `freedoms.php`, and upstream `wordpress.org` attribution). Credits/Freedoms nav tab label becomes `About` rather than `About Sagnis`. GPL copyright and upstream contributor attribution on `credits.php`/`freedoms.php` and `license.txt` are never stripped. (About subpages `privacy.php` and `contribute.php` and the installer/settings/profile promotional strings are outside the white-label surface scope; the neutral About nav omits links to them.)
- **Dashboard:** welcome panel renders a neutral site-name welcome with local admin links (keeping `#welcome-panel` and core's dismiss button outside the callback intact); dashboard contextual help and help sidebar use local links (`about.php`, `update-core.php`, `credits.php`) with no Sagnis links.
- **Updates screen:** release status card renders as **Manual Core Updates** with installed release version and WordPress compatibility version, neutral manual steps, and no `sagnis.org` links or logos. When a newer/known release record is available, only direct functional download asset links (`Download release ZIP` and `SHA-256 checksum file` pointing to `.../releases/download/...` URLs) remain — labeled neutrally, because GitHub Releases is the actual download source for manual core updates. Generic GitHub Releases/repository links are omitted in fallback, disabled, and up-to-date states. Other Updates screen labels avoid Sagnis names and keep upstream documentation links.

### What stays unchanged when hidden

- **Core update and privacy protections stay active:** `sagnis_pre_site_transient_update_core` still returns empty `updates` and `sagnis_manual_only = true`; `sagnis_block_core_version_http_requests()` and `sagnis_block_upstream_core_packages()` still block WordPress.org core version checks and upstream core ZIPs; `auto_update_core` and dev/minor/major auto-update filters stay `false`; outbound call-home minimization in `calls-home.php` is untouched.
- **Version and compatibility contracts stay unchanged:** `SAGNIS_VERSION`, `sagnis_version()`, `$wp_version` (`7.2`), and `wp_get_wp_version()` keep their real values for internal logic.
- **Diagnostics and licensing:** Site Health `debug_information` still includes the factual `sagnis_version` field (for support/debugging), and GPL/copyright/upstream contributor attribution on Credits, Freedoms, and `license.txt` is preserved.

### Display-level limitations

`SAGNIS_HIDE_BRANDING` is **display-level white-labeling only**. It does **not** rename `wp-admin` or `wp-login.php` paths, `wp-content`/`wp-includes` directory names, REST API namespaces (`wp/v2`, etc.), file names, database table prefix/options, or PHP classes/functions. Unmodified bundled themes and any plugins or themes installed from WordPress.org (or elsewhere) keep their own names, logos, and branding.

### Bundled plugins

The Sagnis package does not bundle Hello Dolly: `src/wp-content/plugins/hello.php` is removed and excluded from `Gruntfile.js` build lists, with build/ZIP checks rejecting any `hello.php` plugin file. Akismet is not tracked in `src/wp-content/plugins/` and is not produced by the standard build, so `build/wp-content/plugins/` contains only `index.php`. Bundled themes remain unmodified for the MVP. Core's internal special-case handling for `hello.php` (text domain and `hello-dolly` slug lookup) is retained only for compatibility if an administrator installs Hello Dolly manually.

### Hooks-first rules

1. Implement new behavior with WordPress hooks and filters wherever practical.
2. Keep PHP and shared assets under `src/wp-includes/sagnis/` and admin-only code under `src/wp-admin/sagnis/`. The standard Grunt build copies both directories into `build/` and the installable ZIP.
3. Only edit an upstream file directly when no hook can provide the behavior. Regenerate or add a patch in `patches/core/` with `git diff -- <files> > patches/core/NNNN-description.patch` and document it in `patches/README.md`.

### Patch and brand tests

`npm run test:sagnis` runs brand asset verification, core patch verification (proves patches reverse cleanly to baseline and apply forward to reproduce `src/`), and `tests/sagnis/brand-tests.php`. PHP CLI is required. `npm run patches:apply` applies all core patches idempotently to an unpatched source tree.

## Governance direction

Once Sagnis has gained traction and a contributor community, we plan to move toward **contribution-rooted governance**: making or influencing project decisions will require a **track record of being net-positive to the project**. That means constructive work that leaves the project better off — code, review, testing, triage, security work, documentation, and community care — rather than status, volume of noise, or purchased influence. This is a future intent, not active voting rules in current alpha builds: no voting council, rigid scoring formula, or governance seats exist today.

## Custom hook naming convention

All **Sagnis-defined hooks** (both filters and actions, including custom hooks emitted from core patches in `patches/core/`) use the **`sagnis.`** prefix (e.g. `sagnis.version`, `sagnis.replace_about_body`). **This convention also applies to JavaScript hooks** if/when Sagnis introduces custom hooks via `@wordpress/hooks` (`applyFilters` / `doAction` — e.g. `applyFilters( 'sagnis.exampleFilter', ... )`, never custom `sagnis_` tags). PHP function names keep the `sagnis_` underscore prefix and are unchanged. Native WordPress hooks (PHP or JS) subscribed to by Sagnis always keep their upstream names.

## Developer generator hook: `sagnis.the_generator`

Core's `the_generator` filter passes `$type = ''` when invoked through feed hooks (tracked upstream in #23). Sagnis leaves core's hook untouched for compatibility and exposes a consistent developer-facing filter at the end of core's generator pipeline (`the_generator` priority `9999`):

```php
add_filter( 'sagnis.the_generator', function ( $generator, $type, $core_type ) {
    // $type is always resolved: 'html', 'xhtml', 'rss2', 'atom', 'rdf', or 'comment' (never '' on feeds).
    // $core_type is core's raw argument ('' on feed hooks) for reference.
    return $generator;
}, 10, 3 );
```

It receives the generator markup (after Sagnis default branding), returns the string to print, and works for both HTML meta and feed generator elements with no core patches. When white-label mode is active (`SAGNIS_HIDE_BRANDING` or the `sagnis.branding_hidden` filter), Sagnis generator markup is omitted and the hook still fires with `''` as the first argument so developers can explicitly inject their own tag if desired.

## Reporting issues to WordPress upstream

Issues found during Sagnis development that belong to upstream WordPress (not caused by Sagnis changes and best fixed in WordPress itself) are collected under the **`upstream`** label:

https://github.com/sagnis/sagnis-dev/issues?q=is%3Aissue+label%3Aupstream

Use the **Upstream WordPress issue candidate** issue template (`title` prefix `[Upstream]`). Each entry should include a minimal reproduction independent of Sagnis code, evidence checked on WordPress Trac, a small back-compat-aware upstream patch suggestion, and how Sagnis currently works around it locally. Once a maintainer with a WordPress.org account files it on Trac, add the Trac link to the issue and check off **Filed on WordPress Trac**. Do not submit to Trac automatically or on a user’s behalf without explicit approval.

## Admin color scheme: Sagnis (default for new users)

The admin theme work (#9) is implemented as a **new WordPress admin color scheme** registered with `wp_admin_css_color( 'sagnis', 'Sagnis', ... )` on `admin_init` priority `2` (after core's schemes register at priority `1`). It does **not** replace or modify Modern/Default or any other core scheme.

- **Palette and tokens:** Forest `#2F5D3A` (primary buttons, active menu items, links, focus rings), Earth `#3D2D22` (sidebar and admin bar background), Bark `#5A3E2B` (secondary accents/notification bubbles), Moss `#6F8F57` and Cream `#F5F1E8` accents. Contrast for text/menu/button pairs is checked against WCAG AA (4.5:1) in `tests/sagnis/admin-color-tests.php`.
- **Default rule:** new users created via `wp_insert_user()` (`user_register` hook, including fresh installer admins) get `admin_color = sagnis` when the creation payload didn't specify a scheme. Users with no stored value fall back to `sagnis` via `get_user_option_admin_color`. Explicit choices are never overwritten — a user selecting `Default` (Modern) or any other scheme in **Profile → Administration Color Scheme** keeps that choice.
- **Opt out of default:** site owners can `add_filter( 'sagnis.default_admin_color_scheme', fn() => 'modern' );` to default new users to Modern instead.
- **Files:**
  - Registration/default hooks: `src/wp-includes/sagnis/color-scheme.php` (in `wp-includes` so it runs during web, CLI, and Playground installation user creation too).
  - Sass source: `tools/sagnis/color-scheme/colors.scss` (compiles core's `_admin.scss` variables plus `body.admin-color-sagnis` `--wp-admin-theme-color*` custom properties).
  - Compiled CSS (committed and copied into `build/` and ZIP): `src/wp-admin/sagnis/assets/color-scheme/colors.css`, `colors.min.css`, `colors-rtl.css`, `colors-rtl.min.css`.
- **Regenerating CSS:** after changing `tools/sagnis/color-scheme/colors.scss`, run `npm run color-scheme:build` (uses existing devDependencies `sass` and `rtlcss`; deterministic LTR/RTL output). Runtime and CI builds never need Sass to use the scheme.

## Updating Gutenberg

The `gutenberg.sha`, `gutenberg.digest`, and `gutenberg.ghcrRepo` values in `package.json` form the dependency lock. For Sagnis packages, `sha` must be a full immutable commit, not `trunk` or another moving ref.

Update the source commit and expected blob digest together only after reviewing compatibility with the WordPress baseline. The build fails closed if the registry manifest or downloaded bytes do not match the lock. Do not bypass this check to make a build succeed.

## Release gate

Do not tag or publish an official Sagnis version yet. Complete the rebranding, core-update policy, compatibility checks, and installation tests tracked in [issue #2](https://github.com/sagnis/sagnis-dev/issues/2). The broader bootstrap and release plan is tracked in [issue #1](https://github.com/sagnis/sagnis-dev/issues/1).
