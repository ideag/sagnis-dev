# Sagnis core patches

Direct modifications to any existing upstream WordPress file (templates and static
files under `src/` or root `wp-config-sample.php`) are kept minimal and **always**
tracked here as numbered patches — never committed directly to an upstream file
without a matching patch in `patches/core/`. Sagnis-owned files and directories
(`src/wp-includes/sagnis/`, `src/wp-admin/sagnis/`, `branding/`, `tools/`, `tests/sagnis/`)
are tracked normally in git. The bulk of Sagnis runtime branding lives in
`src/wp-includes/sagnis/` and `src/wp-admin/sagnis/` and is attached through
WordPress hooks and filters.

## Patches

| Patch | Files touched | Why a direct edit is needed |
| --- | --- | --- |
| `0001-load-sagnis-bootstrap.patch` | `src/wp-settings.php` | WordPress has no upstream hook that runs early enough to load distribution hooks before login/installer headers and core update actions without loading a plugin or mu-plugin drop-in. One require after `default-filters.php` loads Sagnis hooks everywhere, including uninstalled sites and login. |
| `0002-brand-about-page-hook.patch` | `src/wp-admin/about.php` | `about.php` has no action/filter inside its page body; it hard-codes WordPress release copy and external `s.w.org` images. The patch wraps the existing body in an `sagnis.replace_about_body` filter and fires `sagnis.render_about_body` when replaced, keeping `admin-header.php` and `admin-footer.php` intact. Sagnis renders its content in `src/wp-admin/sagnis/about.php`. |
| `0003-sample-comment-email-hook.patch` | `src/wp-admin/includes/upgrade.php` | `wp_install_defaults()` inserts `$wpdb->insert()` directly with hard-coded non-translated email `'wapuu@wordpress.example'`, bypassing `wp_insert_comment()` and its pre-insert filters. One filter (`sagnis.sample_comment_email`) lets Sagnis replace it cleanly without SQL rewriting. |
| `0004-info-page-hooks.patch` | `src/wp-admin/privacy.php`, `src/wp-admin/contribute.php` | Like `about.php`, the About-nav Privacy and Get Involved pages have no hooks inside their page body and hard-code WordPress.org privacy claims and community content. Wraps each existing body in `sagnis.replace_about_privacy_body` / `sagnis.replace_about_contribute_body` filters firing `sagnis.render_about_privacy_body` / `sagnis.render_about_contribute_body` actions, rendered in `src/wp-admin/sagnis/info-pages.php`. |
| `0005-brand-install-docs.patch` | `src/readme.html`, `wp-config-sample.php` | `readme.html` is static HTML with no PHP hooks and `wp-config-sample.php` is the upstream sample config. Keeps their Sagnis content and comment branding tracked as a patch (note: `wp-config-sample.php` uses CRLF line endings, preserved in the patch). |

Installer, configuration setup, and database upgrade templates are **not**
patched. Their `_e()` strings go through the `gettext` filter, and
`wp_admin_css( 'install', true )` prints the registered `install` handle through
`WP_Styles`, where `style_loader_tag` lets Sagnis append its stylesheet after
`install.css`. See `src/wp-includes/sagnis/installer.php`.

## Commands

Check that all patches are applied and reproduce `src/` from the unpatched baseline:

```bash
npm run patches:verify
```

Apply patches to a clean `src/` tree (idempotent — already-applied patches are skipped):

```bash
npm run patches:apply
```

When updating a direct edit:

1. Edit the target file under `src/` as usual.
2. Regenerate the corresponding patch with `git diff -- <files> > patches/core/NNNN-name.patch`.
3. Run `npm run patches:verify` and `php -l` on the touched files.
4. Any custom `apply_filters()` or `do_action()` tag introduced via a core patch must use the **`sagnis.`** prefix (e.g. `sagnis.replace_about_body`, not `sagnis_replace_about_body`); the same `sagnis.` prefix applies to any Sagnis-defined JavaScript hooks introduced later via `@wordpress/hooks` (`applyFilters` / `doAction`). PHP callback function names keep the `sagnis_` prefix. Update `src/`, patch `+` lines, and the table above together, then verify with `patches:verify`.
