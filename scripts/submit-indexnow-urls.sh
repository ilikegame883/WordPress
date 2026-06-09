#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
KEY_FILE="$ROOT_DIR/.indexnow-key"
HOST="nalkkul.com"
ENDPOINT="${INDEXNOW_ENDPOINT:-https://api.indexnow.org/indexnow}"

usage() {
  cat <<'EOF'
Usage:
  scripts/submit-indexnow-urls.sh URL [URL ...]

Submits changed nalkkul.com URLs to IndexNow.
The key is read from .indexnow-key and is not printed.
EOF
}

if [[ "${1:-}" == "-h" || "${1:-}" == "--help" || "$#" -eq 0 ]]; then
  usage
  exit 0
fi

if [[ ! -r "$KEY_FILE" ]]; then
  echo "IndexNow key file is missing or unreadable: $KEY_FILE" >&2
  exit 1
fi

KEY="$(tr -d '\r\n' < "$KEY_FILE")"
if [[ ! "$KEY" =~ ^[A-Za-z0-9-]{8,128}$ ]]; then
  echo "IndexNow key format is invalid." >&2
  exit 1
fi

KEY_PUBLIC_FILE="$ROOT_DIR/${KEY}.txt"
if [[ ! -r "$KEY_PUBLIC_FILE" ]]; then
  echo "Public IndexNow key file is missing: ${KEY}.txt" >&2
  exit 1
fi

URLS=()
for url in "$@"; do
  case "$url" in
    https://nalkkul.com/*|https://www.nalkkul.com/*)
      URLS+=("$url")
      ;;
    *)
      echo "Skipping non-nalkkul URL: $url" >&2
      ;;
  esac
done

if [[ "${#URLS[@]}" -eq 0 ]]; then
  echo "No valid nalkkul.com URLs to submit." >&2
  exit 1
fi

BODY="$(php -r '
$host = $argv[1];
$key = $argv[2];
$urls = array_values(array_unique(array_slice($argv, 3)));
echo json_encode([
    "host" => $host,
    "key" => $key,
    "keyLocation" => "https://" . $host . "/" . $key . ".txt",
    "urlList" => $urls,
], JSON_UNESCAPED_SLASHES);
' "$HOST" "$KEY" "${URLS[@]}")"

TMP_BODY="$(mktemp)"
TMP_HEADERS="$(mktemp)"
trap 'rm -f "$TMP_BODY" "$TMP_HEADERS"' EXIT

STATUS="$(curl -sS -X POST "$ENDPOINT" \
  -H 'Content-Type: application/json; charset=utf-8' \
  --data "$BODY" \
  -D "$TMP_HEADERS" \
  -o "$TMP_BODY" \
  -w '%{http_code}')"

printf 'IndexNow endpoint: %s\n' "$ENDPOINT"
printf 'Submitted URLs: %s\n' "${#URLS[@]}"
printf 'HTTP status: %s\n' "$STATUS"

if [[ "$STATUS" != "200" && "$STATUS" != "202" ]]; then
  echo "IndexNow submission did not return 200/202." >&2
  sed -n '1,20p' "$TMP_BODY" >&2
  exit 1
fi
