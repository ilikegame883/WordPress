# AGENTS.md

## Mission

This WordPress site exists to earn sustainable revenue. Google AdSense approval is the immediate priority, but the broader goal is to build a useful public-data utility site that can generate revenue through AdSense or other sustainable monetization methods.

The site should be treated as a public-data-based utility site, not a general personal blog. The strongest asset is the collection of original tools built around public APIs and practical calculators.

## Business Goal

- The site's purpose is to generate sustainable revenue by serving genuinely useful public-data tools and practical calculators.
- Google AdSense approval is the first monetization target.
- Other revenue methods may be considered later only if they fit the site's utility-first identity, preserve user trust, and do not push the site toward thin, unrelated, or low-quality content.
- Monetization decisions should support long-term site quality, search visibility, and repeat usefulness rather than short-term traffic volume.

## Protected Area

- Do not rewrite, redesign, or structurally modify the stock analysis dashboard page without explicit user approval:
  - `https://nalkkul.com/stock-analysis/`
  - WordPress page title: `주식 분석 대시보드`
  - Current page ID: `693`
- It is fine to link to this page from menus, hub pages, or related content.

## Primary Goal

Prepare nalkkul.com for AdSense review by improving:

1. Clear site purpose
2. Original publisher content
3. Navigation quality
4. Index hygiene
5. Trust signals
6. Policy pages
7. User experience

## Operating Rules

- Prefer cleanup, consolidation, noindex, and page-quality improvements over publishing more posts.
- Do not add broad, unrelated topics just to increase content volume.
- Do not index login, registration, profile, thin utility, test, duplicate, or empty pages.
- Keep core WordPress files untouched.
- Use child themes, custom plugins, WordPress settings, or WP-CLI for changes.
- Before broad database changes, create a database export under `wp-content/ai-backups/`.
- Do not expose secrets from `wp-config.php`.

## Content Scope

Allowed focus areas:

- Public-data tools
- Finance and real estate utilities
- Hospital, pharmacy, medicine, air-quality, transport, and local life data tools
- Practical calculators that support the utility-site identity
- Development notes that explain how nalkkul.com tools were actually built

Avoid or noindex before AdSense approval:

- Travel or airline diary posts
- Product or medicine personal reviews unrelated to the core tool strategy
- Fortune, tarot, entertainment, viral, quiz, or game-style pages
- Generic WordPress articles that do not connect to this site's tools or operating experience
- Empty archive, account, search, and profile pages

## Page Quality Standard

An indexable tool page should have:

- A clear title and purpose
- The actual working tool or calculator
- Step-by-step usage guidance
- A real example or scenario
- Data source and update-cycle notes
- Known limitations or disclaimers
- Related internal links
- Useful FAQ

Thin shortcode-only pages should be noindexed until expanded.

## AdSense Review Priorities

1. Keep only strong, useful pages indexable.
2. Make navigation smaller and easier to understand.
3. Strengthen the homepage, tool hub, about, contact, privacy policy, and terms pages.
4. Build depth around a small number of core tools instead of exposing every experimental page.
5. Re-submit to AdSense only after Search Console shows the main pages are crawlable and indexed.

## Search Console Guardrails

- Submit the direct Yoast sitemap index `https://nalkkul.com/sitemap_index.xml`, not the redirected `https://nalkkul.com/sitemap.xml`.
- When reviewing a Search Console URL inspection result, distinguish:
  - inspected URL / user-declared canonical
  - Google-selected canonical
  - sitemap shown by Search Console
  - referring page
  Do not treat a noindexed referring page such as `/blog/` or `/travel-safety/` as the target URL or as the direct cause without evidence.
- Before recommending fixes for `Crawled - currently not indexed`, verify the live URL with:
  - HTTP status
  - `meta robots`
  - canonical
  - sitemap membership
  - WordPress modified time compared with the Search Console last crawl time
- If the live URL returns 200, allows indexing, has a self canonical, and is in the sitemap, treat the issue as indexing priority/quality/recrawl timing first, not as a technical block.
- Do not present Search Console live inspection or "Request indexing" as the automatic next step after every site edit. It is only a recrawl hint, not a strategy or guarantee.
- Do not repeatedly request indexing for the same unchanged URL. Request indexing at most once after a materially changed URL passes a clean live test, then shift effort to homepage/tool-hub/internal links, page depth, and query intent instead of pressing the button again.
- If a URL has already been requested many times over weeks or months and remains unindexed, stop recommending another request unless a specific Search Console diagnostic changed. Use Search Console to collect evidence, not as the main lever.
- For AdSense readiness, prioritize indexing requests for the homepage, tool hub, trust pages, and core public-data tools before optional calculators or posts.

## Current Strategic Direction

The site should present itself as:

> 날꿀닷컴: 공공데이터 기반 무료 생활 도구

Use this identity consistently across menus, metadata, footer copy, policy pages, and supporting content.

## AI Context Continuity

- At the start of each AI-assisted session, read `docs/ai-context.md` after this file if it exists.
- Before the final response for any substantive site, content, code, SEO, database, or strategy work, update `docs/ai-context.md` with:
  - What changed
  - Key decisions or assumptions
  - Files or WordPress objects touched
  - Tests, checks, or commands run
  - Next recommended step
- Do not store secrets, passwords, API keys, cookies, or full `wp-config.php` contents in the context file.
- Keep `docs/ai-context.md` concise; move AdSense task tracking to `docs/adsense-checklist.md`.
- Use `scripts/pre-commit-secrets-check.sh` or the installed local pre-commit hook before commits that may include config, environment, backup, or authentication files.
- If no project state changed, it is enough to say in the final response that no context update was needed.
