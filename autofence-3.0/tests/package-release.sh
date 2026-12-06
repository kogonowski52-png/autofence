#!/usr/bin/env bash
# Package the tracked application tree and its delta against a prior release.
set -euo pipefail

output=${1:?Provide an output directory}
ref=${2:-HEAD}
base=${3:-build-1007}
build=${4:-1008}
[[ "$build" =~ ^[0-9]+$ ]] || { printf '%s\n' 'Invalid build number.' >&2; exit 1; }
root=$(git -C "$(dirname "$0")" rev-parse --show-toplevel)
mkdir -p "$output"
output=$(cd "$output" && pwd)
git -C "$root" rev-parse --verify "$ref^{commit}" >/dev/null
git -C "$root" rev-parse --verify "$base^{commit}" >/dev/null

# Fail closed if settings or runtime data ever enter the tracked tree.
while IFS= read -r -d '' file; do
    case "$file" in
        storage/.htaccess) ;;
        storage/*|config/local.php|config/smtp.local.php|config/setup-key.php|config/.install.lock|config/af-install-*|config/af-smtp-*)
            printf 'Unexpected private file in release: %s\n' "$file" >&2
            exit 1
            ;;
    esac
done < <(git -C "$root" ls-tree -r --name-only -z "$ref:autofence-3.0")

git -C "$root" archive --format=zip -o "$output/AutoFence-Build-$build-instalacja.zip" "$ref:autofence-3.0"
mapfile -d '' files < <(git -C "$root" diff --name-only -z --diff-filter=ACMRT "$base" "$ref" -- autofence-3.0/)
for index in "${!files[@]}"; do
    files[$index]=${files[$index]#autofence-3.0/}
done
if (("${#files[@]}"==0)); then
    printf '%s\n' 'No update files found.' >&2
    exit 1
fi
git -C "$root" archive --format=zip -o "$output/AutoFence-Build-$build-aktualizacja.zip" "$ref:autofence-3.0" -- "${files[@]}"
unzip -tq "$output/AutoFence-Build-$build-instalacja.zip"
unzip -tq "$output/AutoFence-Build-$build-aktualizacja.zip"
