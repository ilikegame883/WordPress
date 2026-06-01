# AI Context

Last updated: 2026-06-02 04:05:28 KST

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
- Business goal: generate sustainable revenue, first through Google AdSense approval and later through other trust-preserving monetization methods if they fit the utility-site identity.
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

- Do not immediately request AdSense review again. Wait until the public FastCGI cache expires and Search Console live tests show the narrowed review surface.
- The origin server is now correct: key pages have improved titles/descriptions, the origin page sitemap has 16 URLs, and noindexed supporting/thin pages are excluded from the origin sitemap.
- Public Cloudflare/Nginx responses may show stale FastCGI-cached HTML for up to about 30 minutes after the review-mode changes. The shell user cannot purge `/var/cache/nginx` without sudo.
- After 30-60 minutes, retest public `https://nalkkul.com/page-sitemap.xml`, `/salary-calculator/`, `/loan-calculator/`, and the car total cost calculator. They should match the origin noindex/sitemap state.
- Then submit `https://nalkkul.com/sitemap_index.xml` in Search Console, run live inspection for the homepage, tool hub, trust pages, and core public-data tools, and request indexing once for each clean priority URL.
- Continue strengthening `/company-info/`, `/safety/`, and `/real-estate-dashboard/` while waiting for recrawl.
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

### 2026-05-26 - Search Console air-quality indexing note

- User shared Search Console details for a page with status `Crawled - currently not indexed`, last crawled on 2026-05-20 16:49:26, Googlebot smartphone.
- Interpreted the likely inspected URL as `https://nalkkul.com/air-quality/`; Search Console showed user-declared canonical `https://nalkkul.com/air-quality/` and Google-selected canonical as the inspected URL.
- Live checks showed `/air-quality/` returns HTTP 200, allows indexing, has a self canonical, and appears in Yoast `page-sitemap.xml`; `site:nalkkul.com/air-quality/` did not show the exact page yet.
- Live `/blog/` is currently `noindex, follow`; it likely appeared in Search Console as the referring page, not necessarily the URL that needs indexing.

Next recommended step: submit or re-submit the Yoast sitemap in Search Console, run live URL inspection for `/air-quality/`, request indexing, and monitor whether the page moves out of `Crawled - currently not indexed`.

### 2026-05-26 - Sitemap fetch clarification

- User said Search Console could not fetch `https://nalkkul.com/sitemap.xml`.
- Live checks showed `/sitemap.xml` 301 redirects to `/sitemap_index.xml`; the direct `/sitemap_index.xml`, `/page-sitemap.xml`, and `/post-sitemap.xml` endpoints all return HTTP 200 with `text/xml`.
- `robots.txt` already advertises `Sitemap: https://nalkkul.com/sitemap_index.xml`.
- PHP XML parsing check passed for `sitemap_index.xml`, `page-sitemap.xml`, and `post-sitemap.xml`; `xmllint` was unavailable locally.

Next recommended step: in Search Console Sitemaps, submit `sitemap_index.xml` directly instead of `sitemap.xml`, then inspect `/air-quality/` again after Search Console processes it.

### 2026-05-26 - Search Console biz-check indexing note

- User shared Search Console details for `https://nalkkul.com/biz-check/`: status `Crawled - currently not indexed`, sitemap shown as `https://nalkkul.com/sitemap.xml`, referring page `/blog/`, last crawled 2026-05-20 16:35:23 KST, Googlebot smartphone.
- Live checks showed `/biz-check/` returns HTTP 200, allows indexing, has a self canonical, and appears in Yoast `page-sitemap.xml`.
- The current page metadata shows `article:modified_time` 2026-05-20T07:55:41+00:00, which is 2026-05-20 16:55:41 KST. That is after the Search Console crawl time, so Google likely has not yet evaluated the improved/current page version.
- `site:nalkkul.com/biz-check/` did not show the exact page yet; a related public-data API article appears instead.

Next recommended step: after submitting `sitemap_index.xml`, run live URL inspection for `/biz-check/`, request indexing, and monitor whether Google recrawls the post-16:55 KST version.

### 2026-05-26 - Search Console URL submission priority

- User asked which URLs should be submitted in Google Search Console.
- Added a `Search Console Submission Priority` section to `docs/adsense-checklist.md`.
- Priority is: submit `sitemap_index.xml`; then request indexing for core trust/navigation pages; then core public-data tools; then selected supporting utilities.
- Decision: do not manually request indexing for `/blog/`, login/register/profile/search pages, travel/review/entertainment posts, or thin experimental tools before AdSense review.

Next recommended step: work through the Search Console submission priority list from top to bottom and record any pages that remain `Crawled - currently not indexed`.

### 2026-05-26 - Search Console sitemap-page indexing note

- User shared Search Console details for `https://nalkkul.com/sitemap-page/`: status `Crawled - currently not indexed`, sitemap shown as `https://nalkkul.com/sitemap.xml`, referring page `/travel-safety/`, last crawled 2026-05-20 15:57:06 KST, Googlebot smartphone.
- Live checks showed `/sitemap-page/` returns HTTP 200, allows indexing, has a self canonical, and appears in Yoast `page-sitemap.xml`.
- `/travel-safety/` is currently `noindex, follow`; it likely appeared only as a referring page and is not the target URL.
- Current `/sitemap-page/` content is a concise tool hub with core categories and disclaimers. If it remains unindexed after direct sitemap submission and URL inspection, consider expanding it into a stronger public-data tool hub page with richer category summaries and a clear meta description.

Next recommended step: URL-inspect `/sitemap-page/`, run live test, request indexing, then consider content expansion only if it stays stuck after recrawl.

### 2026-05-26 - Search Console indexing failure diagnosis

- User said the 2026-05-20 indexing method still failed.
- Current diagnosis: the failures are likely not technical blocking, because checked core URLs return 200, allow indexing, have self canonicals, and appear in Yoast sitemaps.
- Most likely causes are: Search Console was given redirected `/sitemap.xml` instead of direct `/sitemap_index.xml`; Google last crawled some URLs before/around the improved content versions; and site-wide quality/discovery signals are still weak because cleanup/noindex work is ongoing.
- `/blog/` and `/travel-safety/` appearing as referring pages should not be treated as direct causes; both are currently noindex/reference pages.
- If pages remain stuck after direct sitemap submission and live URL indexing requests, the next practical fix is to strengthen the homepage/tool hub/internal links and expand core tool pages rather than repeatedly resubmitting the same URLs.

Next recommended step: treat Search Console as a recrawl queue, not an approval button; submit `sitemap_index.xml`, request indexing for the priority URLs once, then improve core hub/content/internal-link quality while waiting.

### 2026-05-26 - Search Console mistake-prevention guardrails

- User asked how to prevent future AI mistakes around the four main indexing-failure causes.
- Added `Search Console Guardrails` to `AGENTS.md` so future AI sessions must use direct `sitemap_index.xml`, separate inspected URL/canonical/referring page, verify live technical signals, compare crawl time with `post_modified`, and avoid repeated unchanged indexing requests.
- Expanded `docs/adsense-checklist.md` with concrete pre-indexing checks and submission rules.
- Decision: future Search Console work should classify issues as technical block vs. stale crawl vs. quality/priority before recommending fixes.

Next recommended step: follow the new guardrails before any Search Console recommendation, then strengthen core hub/content/internal links if clean URLs remain unindexed.

### 2026-05-26 - Revenue goal clarified

- User asked to explicitly record that the site's goal is to earn revenue by getting Google AdSense approved or through other monetization methods.
- Updated `AGENTS.md` Mission and added a `Business Goal` section.
- Updated `docs/adsense-checklist.md` Site Positioning with the revenue goal.
- Updated this context's persistent direction with the same business goal.

Next recommended step: keep AdSense as the first monetization target, but evaluate future revenue ideas only if they preserve the site's public-data utility identity and user trust.

### 2026-06-01 - AdSense rejection triage

- User shared an AdSense notice asking to verify site ownership and flagging `가치가 별로 없는 콘텐츠`.
- Live checks found the homepage returns HTTP 200, allows indexing, includes the Site Kit AdSense script in the head, and `https://nalkkul.com/ads.txt` matches the local root `ads.txt`.
- Site Kit AdSense settings show AdSense identifiers are present, `useSnippet` is true, account status is `client-getting-ready`, and site status is `needs-attention`.
- Added `wp-content/mu-plugins/adsense-verification-meta.php` to output the AdSense account verification meta tag from the existing Site Kit AdSense client ID.
- Current diagnosis: ownership implementation looks present on the live site; the practical blocker is likely AdSense's content/user-experience review surface, especially remaining indexable pages that are short, utility-only, or not yet deep enough.
- No WordPress content, menu, or database changes were made in this triage.

Next recommended step: before pressing the AdSense confirmation/review button again, either improve or noindex weak indexable pages and keep the review set focused on the homepage, tool hub, trust pages, and strongest public-data tools.

### 2026-06-01 - Critical AdSense readiness audit

- User asked for a critical reassessment after more than two months of AdSense rejections.
- Live technical checks: homepage, `robots.txt`, Yoast sitemaps, and `ads.txt` return HTTP 200; direct sitemap index contains 19 page URLs and 19 post URLs; Search Console property is configured as `https://nalkkul.com/`.
- Ownership checks: cache-busted homepage includes `google-adsense-account` meta and Site Kit AdSense script; WordPress cache was flushed once so the meta appears on normal homepage HTML too.
- Major criticism: the site is technically reachable, but the review surface still looks mixed and thin. Homepage visible text is about 1.2k chars, tool hub about 1.4k, `/pharmacy/` and `/rent-price/` about 1.3k each, and many key pages have generic titles/no custom Yoast meta descriptions.
- Major criticism: Site Kit AdSense script appears on noindex pages such as `/blog/`, `/travel-safety/`, `/register/`, and `/login/`, which may conflict with the inventory-value policy direction around login/no-content screens.
- Major criticism: entertainment/viral/fortune plugins remain active and related draft content still exists, even though public entertainment URLs tested as 404; this keeps the project direction messy and should be cleaned up before review.
- Major criticism: post sitemap includes several automated/recent stock-screening posts and a monetization strategy post; Google search still appears to surface an older public-data monetization post more readily than core tool pages.
- Strategic judgment: do not abandon the site, but pause immediate AdSense resubmission. Treat one more deliberately narrowed review attempt as the last near-term AdSense attempt; if rejected again, pause AdSense for 2-3 months and focus on traffic/indexing/utility depth.

Next recommended step: create a "review mode" pass that reduces indexable pages to the strongest core set, suppresses ad code on non-content pages, deactivates unrelated entertainment plugins, improves homepage/hub/trust metadata, and noindexes automated daily stock posts before requesting AdSense review again.

### 2026-06-01 - AdSense review mode applied

- Created database backup before broad changes: `wp-content/ai-backups/nalkkul-before-adsense-review-mode-20260601-185737.sql`.
- Updated `wp-content/mu-plugins/adsense-verification-meta.php` into an AdSense review-mode MU plugin: always outputs the AdSense ownership meta tag when configured, but only outputs the AdSense script on indexable singular content and the front page.
- Disabled Site Kit's global AdSense snippet by setting `googlesitekit_adsense_settings.useSnippet` to false.
- Deactivated unrelated entertainment/fortune/viral plugins: `thisgun-fun`, `thisgun-games`, `thisgun-gunghap`, `thisgun-quiz`, `thisgun-saju`, `thisgun-tarot`, `thisgun-viral`.
- Temporarily noindexed weak/supporting review-surface items: pages `413`, `414`, `782`; posts `740`, `1171`, `1172`, `1173`, `1174`, `1175`, `1176`.
- Expanded WordPress pages `506` (home), `559` (tool hub), `660` (pharmacy), and `774` (rent price) with stronger purpose, usage guidance, examples, data-source notes, limitations, related links, and FAQ-style sections.
- Reviewed `667` (company info), `685` (safety), and `841` (real-estate dashboard); they already contained substantial guidance, examples, source/limit notes, and FAQ-style sections, so only SEO metadata was changed for them in this pass.
- Added custom Yoast SEO titles and meta descriptions to 16 key pages, including trust pages and core tools. The protected stock dashboard page `693` received metadata only; its content/layout was not structurally changed.
- Ran `wp yoast index --reindex --skip-confirmation`, flushed WordPress/WP Super Cache, and verified `wp-content/mu-plugins/adsense-verification-meta.php` with `php -l`.
- Origin-server checks show the page sitemap has 16 URLs and excludes noindexed supporting pages; post sitemap excludes the noindexed monetization/daily stock-screening posts.
- Caveat: public `nalkkul.com` still showed stale Nginx FastCGI cache for some URLs immediately after the change. A temporary local purge script was created, called, and removed, but could not delete `/var/cache/nginx` files because the PHP/shell user lacked permission. Wait for cache expiry, then retest public URLs before Search Console and AdSense actions.

Next recommended step: retest the public URLs after cache expiry, submit `sitemap_index.xml`, request indexing for the narrowed priority set, and only then request AdSense review.
- 2026-06-02 03:18 KST 추가: homepage-sections/sitemap-page/sidebar/chatbot 노출 링크를 공공데이터 중심으로 재정리하고, `adsense-review-link-sanitizer.php` MU 플러그인으로 심사 중 숨김 처리 대상(`/salary-calculator/`, `/loan-calculator/`, `/exchange-calculator/`, `/qr-generator/`, `/password-generator/`) 링크가 공개 HTML에 남지 않도록 보강했다. 단, Nginx FastCGI gzip 변형 캐시(`fastcgi_cache_valid 200 30m`)에 이전 HTML이 남아 있을 수 있어 일반 Cloudflare 경로는 최대 30분 후 자연 갱신 확인 필요.

### 2026-06-02 - Playwright browser binary check

- User asked to fix the local Playwright browser-binary issue.
- Confirmed this WordPress root has no local `package.json`; Playwright is only referenced through `.mcp.json` as `npx @playwright/mcp@latest --headless`.
- Ran `npx --yes playwright install chromium`; Chromium cache exists under `~/.cache/ms-playwright/chromium-1223` and `chromium_headless_shell-1223`.
- Verified browser launch via `npx --yes playwright screenshot --browser=chromium 'data:text/html,<title>ok</title><h1>Playwright OK</h1>' /tmp/playwright-ok.png`.
- Python Playwright is not installed, and there is no global `playwright` binary; use `npx --yes playwright ...` or the configured MCP server path.

Next recommended step: for future browser checks, use Chromium through `npx --yes playwright` unless a real project-level Node test setup is added.

### 2026-06-02 - AdSense repeated rejection next-step audit

- User asked what to do after repeated AdSense rejections.
- Rechecked current review surface: live `sitemap_index.xml` returns 2 child sitemaps; `page-sitemap.xml` has 16 URLs and `post-sitemap.xml` has 12 URLs.
- `robots.txt`, `ads.txt`, and `sitemap_index.xml` return clean public responses; `ads.txt` contains the expected Google publisher line.
- WP meta audit shows many thin/account/utility pages are noindexed; indexable pages are now mostly trust pages, core public-data tools, the tool hub, and selected deeper posts.
- Tightened `wp-content/mu-plugins/adsense-verification-meta.php` so the AdSense ownership meta remains sitewide, but AdSense JS is limited to the front page, selected core content/tool pages, and indexable posts. Trust pages such as About, Contact, Privacy, and Terms no longer receive the JS on cache-busted checks.
- Ran `php -l wp-content/mu-plugins/adsense-verification-meta.php`, `wp cache flush`, and WP Super Cache clear. Cache-busted public checks confirm the new JS scope. Normal public `/about/` and `/contact/` may temporarily show old cached HTML until Nginx FastCGI cache expires.
- Strategic recommendation: do not resubmit immediately. Wait for public cache to settle, verify Search Console live tests for the narrowed sitemap/core URLs, then request indexing once for clean priority URLs before a final near-term AdSense review attempt.

Next recommended step: expand the weakest remaining indexable pages by usefulness and trust, especially `/contact/`, `/about/`, `/sitemap-page/`, `/pharmacy/`, `/rent-price/`, and `/stock-analysis/` supporting/context text without structurally redesigning protected page `693`.
