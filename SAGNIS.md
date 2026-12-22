# Sagnis development and packaging

Sagnis is a downstream WordPress distribution. This repository owns the source snapshot, dependency integration, build automation, and packaging logic used to produce its installable ZIP files.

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

## CI

`.github/workflows/package.yml` runs on pull requests to `main`, pushes to `main`, and manual dispatch. It:

1. Uses the repository's Node/npm versions.
2. Caches Gutenberg by its locked digest.
3. Installs locked npm dependencies and builds WordPress.
4. Creates and validates a test ZIP and SHA-256 checksum.
5. Uploads them as a seven-day GitHub Actions artifact.

The workflow has read-only repository permissions and never creates a GitHub Release. Inherited WordPress workflows that call upstream reusable workflows are not part of the Sagnis automation.

## Updating Gutenberg

The `gutenberg.sha`, `gutenberg.digest`, and `gutenberg.ghcrRepo` values in `package.json` form the dependency lock. For Sagnis packages, `sha` must be a full immutable commit, not `trunk` or another moving ref.

Update the source commit and expected blob digest together only after reviewing compatibility with the WordPress baseline. The build fails closed if the registry manifest or downloaded bytes do not match the lock. Do not bypass this check to make a build succeed.

## Release gate

Do not tag or publish an official Sagnis version yet. Complete the rebranding, core-update policy, compatibility checks, and installation tests tracked in [issue #2](https://github.com/sagnis/sagnis-dev/issues/2). The broader bootstrap and release plan is tracked in [issue #1](https://github.com/sagnis/sagnis-dev/issues/1).
