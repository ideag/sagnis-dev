#!/usr/bin/env bash

set -euo pipefail

REPO="${SAGNIS_REPO:-sagnis/sagnis-dev}"
PORT="9400"
SITE_TITLE="Sagnis Test Site"
INSTALLER_MODE=0
WAIT_FOR_CI=0
PR_NUMBER=""

usage() {
	cat >&2 <<EOF
Usage: bash tools/sagnis/playground-pr.sh <pr-number> [--port PORT] [--site-title TITLE] [--installer] [--wait]

Downloads the latest successful CI package artifact for a pull request and serves
it with WordPress Playground CLI. Requires gh (authenticated), unzip, and npx.

Options:
  --port PORT          Port for Playground (default: 9400)
  --site-title TITLE   Site title (blogname) for auto-installed test runs (default: "Sagnis Test Site")
  --installer          Skip automatic installation so wp-admin/install.php can be tested
                       (you enter the site title yourself on the installer form)
  --wait               Wait for CI to finish if a successful run for the head commit is not ready
EOF
}

while [[ $# -gt 0 ]]; do
	case "$1" in
		--port)
			[[ $# -ge 2 ]] || { usage; exit 1; }
			PORT="$2"
			shift 2
			;;
		--site-title)
			[[ $# -ge 2 ]] || { usage; exit 1; }
			SITE_TITLE="$2"
			shift 2
			;;
		--installer)
			INSTALLER_MODE=1
			shift
			;;
		--wait)
			WAIT_FOR_CI=1
			shift
			;;
		-h|--help)
			usage
			exit 0
			;;
		-*)
			echo "Unknown option: $1" >&2
			usage
			exit 1
			;;
		*)
			if [[ -n "${PR_NUMBER}" ]]; then
				echo "Only one PR number may be specified." >&2
				exit 1
			fi
			PR_NUMBER="$1"
			shift
			;;
	esac
done

if [[ ! "${PR_NUMBER}" =~ ^[0-9]+$ ]]; then
	echo "A numeric pull request number is required." >&2
	usage
	exit 1
fi

for command in gh unzip npx node; do
	if ! command -v "${command}" >/dev/null 2>&1; then
		echo "Required command not found on PATH: ${command}" >&2
		exit 1
	fi
done

HEAD_JSON="$(gh pr view "${PR_NUMBER}" --repo "${REPO}" --json headRefName,headRefOid)"
HEAD_BRANCH="$(node -e 'const d=JSON.parse(process.argv[1]); process.stdout.write(d.headRefName);' "${HEAD_JSON}")"
HEAD_SHA="$(node -e 'const d=JSON.parse(process.argv[1]); process.stdout.write(d.headRefOid);' "${HEAD_JSON}")"

echo "Looking for a successful CI build for PR #${PR_NUMBER} (${HEAD_BRANCH} @ ${HEAD_SHA:0:7})..."

RUN_ID="$(
	gh run list --repo "${REPO}" --branch "${HEAD_BRANCH}" --commit "${HEAD_SHA}" \
		--workflow package.yml --status success --limit 1 --json databaseId \
		--jq '.[0].databaseId // empty'
)"

if [[ -z "${RUN_ID}" && "${WAIT_FOR_CI}" -eq 1 ]]; then
	PENDING_RUN_ID=""
	for _ in {1..12}; do
		PENDING_RUN_ID="$(
			gh run list --repo "${REPO}" --branch "${HEAD_BRANCH}" --commit "${HEAD_SHA}" \
				--workflow package.yml --limit 1 --json databaseId \
				--jq '.[0].databaseId // empty'
		)"
		[[ -n "${PENDING_RUN_ID}" ]] && break
		echo "Waiting for CI run to be created for ${HEAD_SHA:0:7}..."
		sleep 5
	done

	if [[ -n "${PENDING_RUN_ID}" ]]; then
		echo "Watching CI run ${PENDING_RUN_ID} until it completes..."
		if gh run watch "${PENDING_RUN_ID}" --repo "${REPO}" --exit-status --interval 15; then
			RUN_ID="$(
				gh run list --repo "${REPO}" --branch "${HEAD_BRANCH}" --commit "${HEAD_SHA}" \
					--workflow package.yml --status success --limit 1 --json databaseId \
					--jq '.[0].databaseId // empty'
			)"
		else
			echo "CI run ${PENDING_RUN_ID} did not succeed; no package artifact will be used." >&2
			exit 1
		fi
	fi
fi

if [[ -z "${RUN_ID}" ]]; then
	echo "No successful package.yml run found for the current PR head commit yet. Wait for CI or pass --wait." >&2
	exit 1
fi

ARTIFACT_NAME="$(
	gh api "repos/${REPO}/actions/runs/${RUN_ID}/artifacts" \
		--jq '.artifacts[] | select(.name | startswith("sagnis-test-")) | .name' | head -n 1
)"

if [[ -z "${ARTIFACT_NAME}" ]]; then
	echo "Run ${RUN_ID} has no sagnis-test-* artifact available (artifacts expire after 7 days)." >&2
	exit 1
fi

WORK_DIR="$(mktemp -d "${TMPDIR:-/tmp}/sagnis-playground-pr${PR_NUMBER}.XXXXXX")"
trap 'rm -rf "${WORK_DIR}"' EXIT

echo "Downloading ${ARTIFACT_NAME} from run ${RUN_ID}..."
gh run download "${RUN_ID}" --repo "${REPO}" --name "${ARTIFACT_NAME}" --dir "${WORK_DIR}/artifact"

INNER_ZIP="$(find "${WORK_DIR}/artifact" -maxdepth 2 -name 'sagnis-*.zip' -print -quit)"
if [[ -z "${INNER_ZIP}" ]]; then
	echo "Downloaded artifact did not contain a sagnis-*.zip package." >&2
	exit 1
fi

unzip -q "${INNER_ZIP}" -d "${WORK_DIR}/site"

PLAYGROUND_ARGS=(
	"--auto-mount=${WORK_DIR}/site/wordpress"
	"--port=${PORT}"
	"--login"
)

if [[ "${INSTALLER_MODE}" -eq 1 ]]; then
	PLAYGROUND_ARGS+=("--wordpress-install-mode=do-not-attempt-installing")
	echo "Starting Playground in installer test mode at http://127.0.0.1:${PORT}/wp-admin/install.php"
else
	# Use Playground's default install flow with an explicit site title so fresh
	# test sites show a Sagnis title instead of Playground's "My WordPress Website".
	BLUEPRINT_FILE="${WORK_DIR}/blueprint.json"
	node -e '
		const fs = require("fs");
		const [file, title] = process.argv.slice(1);
		const blueprint = { steps: [ { step: "setSiteOptions", options: { blogname: title } } ] };
		fs.writeFileSync(file, JSON.stringify(blueprint, null, 2) + "\n");
	' "${BLUEPRINT_FILE}" "${SITE_TITLE}"

	PLAYGROUND_ARGS+=("--blueprint=${BLUEPRINT_FILE}")
	echo "Starting Playground for PR #${PR_NUMBER} (site title: ${SITE_TITLE}) at http://127.0.0.1:${PORT}/wp-admin"
fi

# Run npx outside the repository so upstream package.json devEngines constraints do not apply to Playground CLI.
cd "${WORK_DIR}"
npx --yes @wp-playground/cli server "${PLAYGROUND_ARGS[@]}"
