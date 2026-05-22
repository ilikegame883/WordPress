#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CONTEXT_FILE="$ROOT_DIR/docs/ai-context.md"
TIMESTAMP="$(date '+%Y-%m-%d %H:%M:%S %Z')"

mkdir -p "$(dirname "$CONTEXT_FILE")"

if [[ ! -f "$CONTEXT_FILE" ]]; then
  cat > "$CONTEXT_FILE" <<'EOF'
# AI Context

Last updated: not yet recorded

## Session Notes
EOF
fi

if [[ "$#" -gt 0 ]]; then
  NOTE="$*"
else
  if [[ -t 0 ]]; then
    echo "Usage: $0 \"session summary\""
    echo "   or: command | $0"
    exit 1
  fi
  NOTE="$(cat)"
fi

TMP_FILE="$(mktemp)"
awk -v stamp="$TIMESTAMP" '
  BEGIN { updated = 0 }
  /^Last updated:/ {
    print "Last updated: " stamp
    updated = 1
    next
  }
  { print }
  END {
    if (!updated) {
      print ""
      print "Last updated: " stamp
    }
  }
' "$CONTEXT_FILE" > "$TMP_FILE"
mv "$TMP_FILE" "$CONTEXT_FILE"

mapfile -t GIT_STATUS_LINES < <(git -C "$ROOT_DIR" status --short 2>/dev/null || true)
STATUS_LIMIT=40

{
  echo ""
  echo "### $TIMESTAMP"
  echo ""
  echo "$NOTE"
  echo ""
  echo "Git status snapshot:"
  echo ""
  echo '```text'
  if [[ "${#GIT_STATUS_LINES[@]}" -gt 0 ]]; then
    printf '%s\n' "${GIT_STATUS_LINES[@]:0:$STATUS_LIMIT}"
    if [[ "${#GIT_STATUS_LINES[@]}" -gt "$STATUS_LIMIT" ]]; then
      echo "... truncated; ${#GIT_STATUS_LINES[@]} total status lines"
    fi
  else
    echo "clean"
  fi
  echo '```'
} >> "$CONTEXT_FILE"

echo "Updated $CONTEXT_FILE"
