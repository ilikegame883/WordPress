# AI Context

Last updated: 2026-05-22 18:48:24 KST

This file is the short handoff memory for AI assistants working on nalkkul.com. It exists because chat history may disappear, compact, or fail to carry across tools.

## How To Use

- Read `AGENTS.md`, `CLAUDE.md`, and then this file before starting meaningful work.
- Keep this file short and useful. Prefer current state, risks, decisions, and next steps over full transcripts.
- Update it before the final response after substantive changes or strategic decisions.
- Never write secrets, credentials, cookies, private keys, or full `wp-config.php` contents here.
- For quick notes, run `scripts/ai-context-note.sh "short summary of the session"`.
- Move AdSense-specific task tracking to `docs/adsense-checklist.md`.

## Persistent Site Direction

- Site identity: `날꿀닷컴: 공공데이터 기반 무료 생활 도구`
- Main priority: prepare nalkkul.com for Google AdSense review.
- Treat the site as a public-data-based utility site, not a general personal blog.
- Prefer cleanup, consolidation, noindex decisions, navigation quality, policy/trust signals, and strong tool pages over publishing many thin posts.

## Protected Area

Do not rewrite, redesign, or structurally modify the stock analysis dashboard without explicit user approval:

- URL: `https://nalkkul.com/stock-analysis/`
- WordPress title: `주식 분석 대시보드`
- Current page ID: `693`

It is okay to link to this page from menus, hub pages, and related content.

## Current Working Notes

- The worktree already contains many modified, deleted, and untracked files. Treat unrelated changes as user-owned and do not revert them.
- WordPress core files should stay untouched. Use child themes, custom plugins, MU plugins, WordPress settings, or WP-CLI.
- Before broad database changes, create a database export under `wp-content/ai-backups/`.
- AdSense task tracking belongs in `docs/adsense-checklist.md`; keep this file focused on cross-session memory.

## Next Recommended Steps

- Review the remaining dirty worktree by category before committing any MU plugin, verification-file, language-file, PWA, or root asset changes.
- Use the local pre-commit hook backed by `scripts/pre-commit-secrets-check.sh` to prevent accidental staged secrets.
- Keep future session notes brief; archive details into topic-specific docs when they grow beyond a few bullets.

## Session Notes

### 2026-05-22 - AI context persistence setup

- User asked how to prevent previous AI conversation context from disappearing.
- Decision: persist important working memory inside the repo instead of relying only on chat history.
- Added this `docs/ai-context.md` handoff file.
- Added `scripts/ai-context-note.sh` so short session notes can be appended with a git status snapshot.
- Added rules to `AGENTS.md` and `CLAUDE.md` telling future AI assistants to read and update this file.
- Verified `scripts/ai-context-note.sh` with `bash -n` and made it executable.

Next recommended step: after every meaningful work session, update this file with the actual outcome and the next concrete task.

### 2026-05-22 - Git hygiene and context commit

- User asked Codex to decide which files should be committed and to adjust `.gitignore`.
- Decision: commit only the AI context handoff workflow and `.gitignore` hygiene, because the worktree contains many unrelated existing changes.
- `.gitignore` now ignores local secrets, automation state, temporary conversation logs, AI backups/DB dumps, and root-level review screenshots.
- `CLAUDE.md` remains ignored intentionally as a local assistant instruction file; `AGENTS.md`, `docs/ai-context.md`, and `scripts/ai-context-note.sh` are the portable project-level handoff files.

Next recommended step: review the remaining dirty worktree separately before committing any MU plugin, verification-file, language-file, PWA, or root asset changes.

### 2026-05-22 - Context quality and secret guard

- User asked to implement the context-quality and automatic mistake-prevention improvements.
- Added `docs/adsense-checklist.md` so AdSense task tracking stays separate from this handoff file.
- Updated `docs/ai-context.md` structure with a short next-step section and a rule to keep detailed topic tracking out of this file.
- Added `scripts/pre-commit-secrets-check.sh` and installed `.git/hooks/pre-commit` as a local symlink to it.
- Updated `scripts/ai-context-note.sh` to truncate long git status snapshots.
- Updated `AGENTS.md` to mention the AdSense checklist and pre-commit secret guard.

Next recommended step: use `docs/adsense-checklist.md` as the working board for AdSense cleanup, and keep this file to short handoff notes only.
