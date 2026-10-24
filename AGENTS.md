# AGENTS.md

## Mission

This WordPress site exists to earn sustainable revenue. Google AdSense approval is the immediate priority, but the broader goal is to build a useful public-data utility site that can generate revenue through AdSense or other sustainable monetization methods.

The site should be treated as a public-data-based utility site, not a general personal blog. Public APIs and custom tools are assets, but neither API access nor custom code automatically establishes original publisher value or AdSense eligibility. The site must help a defined audience complete a useful task better than the unprocessed source data.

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
- Scoped exception, owner decision 2026-10-24: after being explicitly asked about withdrawing693 and the same stock-data public paths, the owner delegated the decision for AdSense preparation. Keep693 and669, plus menus807/806, as drafts with originals retained; stock AJAX, collection and automatic publishing stay closed. This authorizes withdrawal, not redesign, deletion, automatic restoration or removal of unrelated financial tools. Historical development articles may remain with a clear retirement notice and without retired service links. A restoration requires a new owner request and verified applicable source-use scope.
- The separate unofficial stock/index/exchange-rate sidebar widget was individually examined in the same delegated cleanup: preserve its code/settings/backups but keep its rendering/fetch disabled as well. This is not a legal determination about Yahoo or a withdrawal of the separate exchange-rate calculator.

## Primary Goal

Prepare nalkkul.com for AdSense review by improving:

1. Clear site purpose
2. Original publisher content
3. Navigation quality
4. Index hygiene
5. Trust signals
6. Policy pages
7. User experience

## Withdrawn Service — Owner Decision 2026-10-24

- The owner chose to withdraw the gas-price service instead of waiting for provider email/account clarification. Keep page764 (`/gas-price/`) and menu821 as drafts, preserve their originals/backups, and keep the old gas AJAX actions closed without returning prices or calling providers.
- Do not automatically restore this service or resume the provider-inquiry workflow. A later restoration requires a new owner request and verified data integrity/applicable source-use conditions. This operational choice is not a finding that commercial use is legally prohibited or that Google rejected this specific page.
- Do not stall unrelated site improvements on this withdrawn service. Evaluate any other service individually; this decision does not authorize bulk removal of other tools.

## Operating Rules

- Prefer correcting real defects, consolidation, and task-specific improvements over publishing more posts. Use noindex for search hygiene, not as a substitute for fixing the public site.
- Do not add broad, unrelated topics just to increase content volume.
- Do not index login, registration, profile, thin utility, test, duplicate, or empty pages.
- Do not hand-edit WordPress core. Official version upgrades through WordPress or WP-CLI are maintenance operations, separate from content/SEO changes.
- Use child themes, custom plugins, WordPress settings, or WP-CLI for changes.
- Before broad database changes, create a database export under `wp-content/ai-backups/`.
- Do not expose secrets from `wp-config.php`.
- After changes to public pages, menus, widgets or tool runtime, verify ordinary cached responses as well as the current source. A cache-busting response is diagnostic evidence, not a substitute for ordinary-user verification. Keep WordPress and web-server cache observations separate; invalidate only scoped authorized artifacts, and do not call a zero-file purge or an expected TTL a confirmed successful deployment.
- A request for diagnosis and an AGENTS.md update authorizes investigation and documentation; it does not itself authorize publishing new content, changing page visibility, or submitting an AdSense review.

## Evidence Before Conclusions

- Record the observation date and distinguish current live checks, historical reports, owner reports, and hypotheses. Do not call a July Search Console result the current result in October.
- Read the latest exact AdSense rejection reason, date, account/site status, and review restrictions when available. A local Site Kit option can be stale; it is not a fresh account-level diagnosis.
- Keep three questions separate: can a visitor use the page, can Google Search index it, and does AdSense accept the site? Passing one does not establish the others.
- Report `Crawled - currently not indexed` as an indexing status, not a manual penalty or proof of a specific content defect. Do not label an unverified cause as Google's reason for rejecting the site.
- HTTP 200, correct metadata, a submitted sitemap, and Lighthouse scores establish limited technical facts. They do not prove originality, useful results, indexing, or AdSense approval.
- Before proposing another rewrite, check the previous intervention, whether it was deployed, and whether fresh evidence exists. Do not restart the same rewrite/noindex/wait cycle or silently extend an expired waiting period.
- When authenticated Search Console or AdSense access fails, state which current facts could not be checked and continue the live-site audit. Do not replace missing evidence with `site:` result counts or old reports.

## Google Policy Baseline

- AI assistance is not automatically disqualifying. AI output must be fact-checked, selected, and reviewed by the responsible publisher before publication. Search's AI guidance and AdSense's publisher policies are separate sources with separate scopes.
- Do not invent approval thresholds such as a required number of articles, words, indexed pages, visitors, backlinks, domain age, or a guaranteed waiting period. Distinguish an internal experiment from an official requirement.
- Google Search indexing is useful acquisition evidence, but is not a published universal AdSense eligibility prerequisite. Search and AdSense use different crawlers. Do not require every main page to index before considering an otherwise ready site for review.
- Personal experience is one way to add value; it is not required for every utility page. Verified calculations, useful comparisons, careful curation, transparent methodology, and a working original interaction can also add value.
- Never guarantee approval or claim that AI use, public data, a particular CMS/theme, or a broad topic mix alone explains a rejection.

## Content Scope

Allowed focus areas:

- Public-data tools
- Finance and real estate utilities
- Hospital, pharmacy, medicine, air-quality, transport, and local life data tools
- Practical calculators that support the utility-site identity
- Development notes that explain how nalkkul.com tools were actually built

Audit these categories for public usefulness and relevance before AdSense review; choose retain, improve, merge, draft/private, or remove with a reason:

- Travel or airline diary posts
- Product or medicine personal reviews unrelated to the core tool strategy
- Fortune, tarot, entertainment, viral, quiz, or game-style pages
- Generic WordPress articles that do not connect to this site's tools or operating experience
- Empty archive, account, search, and profile pages

Legitimate account/search pages may remain publicly accessible when needed, but should stay out of search indexes and must not carry ads on empty or non-content states. Do not remove useful original content solely to reach a smaller URL count.

## Audit the Entire Public Site

- Build two inventories: search-indexable URLs and all publicly accessible URLs. Include noindexed posts/pages, archives, direct legacy links, feeds, REST/search listings, parameter URLs, and stray public test files.
- `noindex` excludes a page from Google Search; it does not unpublish the page or guarantee exclusion from AdSense review. Removing a menu link or sitemap entry also does not make a URL private.
- For each weak public page, document the actual defect and selected disposition. Draft/private genuinely unfinished experiments; merge duplicates into a useful destination; remove obsolete pages with an appropriate 404/410 or a relevant redirect when justified. Do not redirect unrelated removed content to the homepage.
- Ensure ordinary visitors and crawlers see the same editorial content. Do not hide low-quality content only from Google or make temporary reviewer-only pages.
- Verify Googlebot, Mediapartners-Google, and Google-Display-Ads-Bot access separately when access is suspected. Inspect robots, redirects, authentication, cache, and WAF behavior. A successful request with a spoofed User-Agent is not proof that verified Google crawler IPs can access the site.

## Page Quality Standard

An indexable tool page should have:

- A clear title and purpose
- The actual working tool or calculator
- Concise usage guidance that matches the current controls and supported conditions
- A reproducible measured example where useful, or an explicitly labeled hypothetical scenario
- Data source and update-cycle notes
- Known limitations or disclaimers
- Related internal links that help the next task
- FAQ only where it answers distinct user questions

Do not pad every page with the same introductions, generic definitions, disclaimers, or FAQ template. Shortcode/JavaScript implementation alone does not make a tool low value; an empty, broken, or unsupported result flow does.

## Originality, Experience, and Data Integrity

- Explain the intended user, the task, what the tool adds beyond the source, and what successful completion looks like. Prefer one coherent cluster with a usable flagship tool over unrelated feature volume.
- Do not present public API data as the operator's own measurements or research. Attribute the original provider and check redistribution/licensing conditions; describe the site's own processing separately.
- Do not fabricate first-person development stories, visits, professional qualifications, user testimonials, statistics, or manual-review claims. Verify owner experience with the owner or documented records.
- If owner experience is missing, record `운영자 직접 작성/확인 필요` in the private draft or task tracker. Do not publish this placeholder or invent a story to fill it.
- Label examples with query conditions, collection time/timezone, source, calculation method, sample coverage, missing values, and limitations. Distinguish observed output from hypothetical numbers and snapshots from current results.
- A code/API check by an AI assistant is not proof that a human publisher reviewed the content. Track technical verification and publisher review separately.
- Development articles must match the deployed implementation: endpoints, region codes, fields, pagination, caching, error handling, and screenshots. When old instructions differ, correct or clearly version them; do not call them current implementation records.
- Health, finance, tax, and legal statements need current primary sources, applicable date/jurisdiction, and careful scope. A disclaimer does not repair an incorrect statement. Remove unnecessary high-stakes advice that is unrelated to completing the tool's task.

## Functional Verification and Real Users

- Exercise a normal successful query, a second supported condition, no results, invalid input, and API failure/stale fallback where relevant. Record observed behavior rather than marking a form as working because its page returns 200.
- Compare displayed totals with API totals and support pagination where the task requires completeness. Clearly label partial coverage; do not imply an exhaustive list when showing the first 20/100 rows.
- Check that promises such as open-now pharmacies, nearest results, nationwide coverage, or current prices are actually supported. Basic addresses are not verified opening hours; stale fallback is not live data.
- For time-sensitive tools, compare the displayed measurement time with the actual observation time and identify timestamp timezones. Check the ordinary cached page and an uncached/AJAX response: a working last-success fallback must not be presented as fresh data because an older HTML cache suppresses its warning. Record upstream availability, age, warning behavior, and cache layer separately before assigning a cause.
- Test the core task on mobile and desktop, including loading/error states, keyboard controls, links, and actual download/share behavior. Keep the tool easy to reach; generic prose must not bury the result.
- Invite relevant real users to try a specific task and record completion, confusion, feedback, and repeat use. Ask for feedback, not ad clicks. Small user studies are internal product evidence, not Google approval thresholds.
- Do not buy or fabricate traffic, arrange clicks, auto-refresh ads, or automate ad impressions. Diagnostic checks must not interact with ads.
- Do not claim that dwell time, traffic volume, a backlink, or a Lighthouse score automatically causes ranking or approval.

## AdSense Review Priorities

1. Resolve any current account/ownership/crawler-access blocker shown by AdSense; verify the chosen meta/ads.txt/code method instead of assuming an absent ad script means verification is broken.
2. Correct broken tools, false functionality claims, unsupported first-person stories, inaccurate high-stakes advice, and unfinished public pages across the entire public site.
3. Make the flagship task and navigation clear. Keep About, Contact, Privacy, and Terms accurate to actual operation; their presence alone does not establish valuable content.
4. Demonstrate distinct publisher value through the working tool, verified examples, and relevant user feedback. Review the final text and results before publishing.
5. Consider one AdSense resubmission after material documented corrections, a clean functional/access/policy check, and any account-specified waiting restriction. Search indexing is supporting evidence, not a hard gate. Preserve a before/after review log and do not submit repeatedly without changes.

Report readiness as `blocked`, `changes required`, or `ready to request review`; never report `approval guaranteed`. The actual decision belongs to Google. Use a dated observation window to compare crawl/query/use evidence after a change, but do not prescribe an unsupported universal 14/28-day cure or treat a calendar deadline alone as grounds to abandon the site.

## Search Console Guardrails

- Submit the direct Yoast sitemap index `https://nalkkul.com/sitemap_index.xml`, not the redirected `https://nalkkul.com/sitemap.xml`.
- When reviewing a Search Console URL inspection result, distinguish:
  - inspected URL / user-declared canonical
  - Google-selected canonical
  - sitemap shown by Search Console
  - referring page
  Do not treat a noindexed referring page such as `/blog/` or `/travel-safety/` as the target URL or as the direct cause without evidence.
- `No referring sitemap` means the inspection report did not identify a sitemap association. Verify the actual live sitemap and its GSC processing status before calling the sitemap missing or resubmitting it. A referring `/blog/` is a discovery reference, not a canonical choice or a noindex directive inherited by the inspected tool.
- For screenshots, record the report's displayed last-update date and filter separately from the date the screenshot was received. A green `Validation passed` status applies to a validation process; it is not evidence that the listed URLs are indexed. Compare the indexed count, affected count, validation history, and individual URL Inspection results before interpreting it.
- After a successful current Google live inspection with rendered tool data, treat that test's access/rendering checks as completed and move to unresolved usefulness, data freshness, discovery, or indexing evidence. The manual InspectionTool fetch does not establish a normal indexing-crawler recrawl, AdSense crawler access, or index inclusion. Do not repeatedly ask the owner to run the same live test.
- Reconcile old `Crawled - currently not indexed` example lists against the current sitemap and live responses. A deleted 404 URL, a now-noindexed archive, and a current indexable tool need different actions even when the historical list groups them together.
- If core tools still show crawl dates months before deployed improvements, do not assume Google rejected the improved versions or prescribe another blind waiting period. Check fresh per-URL inspection and site Crawl Stats/host availability; when access is suspect, inspect actual crawler logs and CDN/WAF evidence. Explain access limits and distinguish verified crawlers from spoofed User-Agents.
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
- When a one-time indexing request is justified by changed diagnostics and substantial corrections, prioritize the flagship page and its discovery path. Do not request trust-page indexing as an AdSense eligibility ritual.

## Sources and Reporting

Use the supplied video as a secondary explanation and verify policy claims against current official documentation. Reference set checked on 2026-10-21:

- AdSense eligibility: https://support.google.com/adsense/answer/9724
- Page originality and navigation: https://support.google.com/adsense/answer/7299563
- Low-value/unfinished screens and reviewed automation: https://support.google.com/publisherpolicies/answer/11112688
- Replicated content and added value: https://support.google.com/publisherpolicies/answer/11190248
- Site ownership verification and review: https://support.google.com/adsense/answer/12169212
- Separate AdSense/Search crawlers: https://support.google.com/adsense/answer/99376
- Search guidance on AI: https://developers.google.com/search/blog/2023/02/google-search-and-ai-content
- Search helpful-content guidance: https://developers.google.com/search/docs/fundamentals/creating-helpful-content

After substantive diagnosis, provide a short evidence-backed list of defects, the corrective action, and the check that would establish completion. Separate official requirements from the site's editorial choices. Historical task notes and checked boxes are not evidence that a current live page is correct.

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
