#!/usr/bin/env bash
set -euo pipefail

if [[ "${SKIP_SECRET_CHECK:-}" == "1" ]]; then
  echo "Skipping secret check because SKIP_SECRET_CHECK=1"
  exit 0
fi

ROOT_DIR="$(git rev-parse --show-toplevel)"
cd "$ROOT_DIR"

mapfile -t STAGED_FILES < <(git diff --cached --name-only --diff-filter=ACMR)

if [[ "${#STAGED_FILES[@]}" -eq 0 ]]; then
  exit 0
fi

BLOCKED=0

is_blocked_path() {
  local path="$1"

  if [[ "$path" == ".env.example" ]]; then
    return 1
  fi

  case "$path" in
    wp-config.php|\
    .env|\
    .env.*|\
    .indexnow-key|\
    *.pem|\
    *.key|\
    *.p12|\
    *.pfx|\
    *.sql|\
    *.sql.gz|\
    *.dump|\
    *cookie*|\
    *cookies*)
      return 0
      ;;
  esac

  return 1
}

for path in "${STAGED_FILES[@]}"; do
  if is_blocked_path "$path"; then
    echo "Blocked staged sensitive file: $path" >&2
    BLOCKED=1
  fi
done

CONTENT_PATTERN='(DB_PASSWORD|AUTH_KEY|SECURE_AUTH_KEY|LOGGED_IN_KEY|NONCE_KEY|AUTH_SALT|SECURE_AUTH_SALT|LOGGED_IN_SALT|NONCE_SALT|OPENAI_API_KEY|GROQ_API_KEY|GEMINI_API_KEY|GOOGLE_API_KEY|AWS_SECRET_ACCESS_KEY|NAVER_CLIENT_SECRET|KAKAO_REST_API_KEY|-----BEGIN (RSA |DSA |EC |OPENSSH |PGP )?PRIVATE KEY-----)'

for path in "${STAGED_FILES[@]}"; do
  case "$path" in
    scripts/pre-commit-secrets-check.sh)
      continue
      ;;
  esac

  if git diff --cached --no-ext-diff --unified=0 -- "$path" \
    | grep -E '^\+' \
    | grep -Ev '^\+\+\+' \
    | grep -Eiq "$CONTENT_PATTERN"; then
    echo "Possible secret-like content staged in: $path" >&2
    BLOCKED=1
  fi
done

if [[ "$BLOCKED" -ne 0 ]]; then
  cat >&2 <<'EOF'

Commit blocked by scripts/pre-commit-secrets-check.sh.
Review the staged files, unstage sensitive content, then commit again.
Use SKIP_SECRET_CHECK=1 only for an intentional, reviewed exception.
EOF
  exit 1
fi
