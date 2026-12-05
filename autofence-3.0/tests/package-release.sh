#!/usr/bin/env bash
# Package the tracked application tree and its delta against Build 1006.
set -euo pipefail

output=${1:?Provide an output directory}
ref=${2:-HEAD}
base=${3:-build-1006}
root=$(git -C "$(dirname "$0")" rev-parse --show-toplevel)
mkdir -p "$output"
output=$(cd "$output" && pwd)
git -C "$root" rev-parse --verify "$ref^{commit}" >/dev/null
git -C "$root" rev-parse --verify "$base^{commit}" >/dev/null

git -C "$root" archive --format=zip -o "$output/AutoFence-Build-1007-instalacja.zip" "$ref:autofence-3.0"
mapfile -d '' files < <(git -C "$root" diff --name-only -z --diff-filter=ACMRT "$base" "$ref" -- autofence-3.0/)
for index in "${!files[@]}"; do
    files[$index]=${files[$index]#autofence-3.0/}
done
if (("${#files[@]}"==0)); then
    printf '%s\n' 'No update files found.' >&2
    exit 1
fi
git -C "$root" archive --format=zip -o "$output/AutoFence-Build-1007-aktualizacja.zip" "$ref:autofence-3.0" -- "${files[@]}"
unzip -tq "$output/AutoFence-Build-1007-instalacja.zip"
unzip -tq "$output/AutoFence-Build-1007-aktualizacja.zip"
