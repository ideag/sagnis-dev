#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
PATCH_DIR="${ROOT_DIR}/patches/core"
MODE="${1:-verify}"

patches=()
while IFS= read -r -d '' patch_file; do
	patches+=("${patch_file}")
done < <(find "${PATCH_DIR}" -maxdepth 1 -type f -name '*.patch' -print0 | sort -z)

if [[ ${#patches[@]} -eq 0 ]]; then
	echo "No core patches found in ${PATCH_DIR}." >&2
	exit 1
fi

cd "${ROOT_DIR}"

case "${MODE}" in
apply)
	for patch_file in "${patches[@]}"; do
		if git apply --reverse --check "${patch_file}" >/dev/null 2>&1; then
			echo "Already applied: $(basename "${patch_file}")"
			continue
		fi
		git apply --check "${patch_file}"
		git apply "${patch_file}"
		echo "Applied: $(basename "${patch_file}")"
	done
	;;
verify)
	for patch_file in "${patches[@]}"; do
		if ! git apply --reverse --check "${patch_file}"; then
			echo "Core patch is not cleanly applied to src/: $(basename "${patch_file}")" >&2
			exit 1
		fi
	done

	STAGING_DIR="$(mktemp -d "${TMPDIR:-/tmp}/sagnis-patches.XXXXXX")"
	trap 'rm -rf "${STAGING_DIR}"' EXIT

	while IFS= read -r -d '' tracked_file; do
		if git ls-files --error-unmatch "${tracked_file}" >/dev/null 2>&1 || [[ -f "${tracked_file}" ]]; then
			mkdir -p "${STAGING_DIR}/$(dirname "${tracked_file}")"
			cp "${tracked_file}" "${STAGING_DIR}/${tracked_file}"
		fi
	done < <(
		for patch_file in "${patches[@]}"; do
			git apply --numstat "${patch_file}" | cut -f3
		done | sort -u | while IFS= read -r file; do printf '%s\0' "${file}"; done
	)

	(
		cd "${STAGING_DIR}"
		for (( i=${#patches[@]}-1 ; i>=0 ; i-- )); do
			git apply -R "${patches[i]}"
		done
		for patch_file in "${patches[@]}"; do
			git apply --check "${patch_file}"
			git apply "${patch_file}"
		done
		for (( i=0 ; i<${#patches[@]} ; i++ )); do
			while IFS= read -r target; do
				cmp "${ROOT_DIR}/${target}" "${STAGING_DIR}/${target}" >/dev/null || {
					echo "Patched output differs for ${target}" >&2
					exit 1
				}
			done < <(git apply --numstat "${patches[i]}" | cut -f3)
		done
	)

		PATCHED_FILES="$(
		for patch_file in "${patches[@]}"; do
			git apply --numstat "${patch_file}" | cut -f3
		done
	)"
	for required_patched_file in src/readme.html wp-config-sample.php; do
		if ! grep -Fxq "${required_patched_file}" <<<"${PATCHED_FILES}"; then
			echo "Upstream file ${required_patched_file} must be modified only via a patch in ${PATCH_DIR}." >&2
			exit 1
		fi
	done

	echo "Verified ${#patches[@]} core patches apply cleanly to the baseline and reproduce the current tree."
	;;
*)
	echo "Usage: $0 {apply|verify}" >&2
	exit 1
	;;
esac
