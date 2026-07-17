# AdSense Readiness Checklist

This checklist tracks AdSense preparation separately from `docs/ai-context.md` so the AI handoff file stays short.

## Site Positioning

- [x] Keep the business goal clear: sustainable revenue first through AdSense approval, later through other trust-preserving monetization if it fits the utility-site identity.
- [x] Use the identity `날꿀닷컴: 공공데이터 기반 무료 생활 도구` consistently on homepage, navigation, footer, metadata, and policy pages.
- [x] Make the homepage explain the site as a practical public-data utility site, not a personal blog.
- [x] Keep navigation focused on core utility categories.
- [x] Keep the About page and footer focused on the public-data utility identity, without broad legacy blog/tool promises.

## Index Hygiene

- [x] Keep only strong, useful pages indexable.
- [x] Noindex or remove login, registration, profile, search, account, test, empty, duplicate, and thin shortcode-only pages.
- [x] Review remaining travel, review, entertainment, quiz, and broad unrelated posts before AdSense review.
- [x] Confirm `robots.txt`, sitemap, and Search Console crawlability after cleanup. 2026-06-09 checks show direct sitemap submission is valid and core inspected URLs are fetchable/indexing-allowed.
- [ ] Verify that GSC recrawls the current versions of `/air-quality/`, `/biz-check/`, and the other core tool pages after the review-surface cleanup.

## Search Console Submission Priority

- [x] Submit `https://nalkkul.com/sitemap_index.xml` in the Sitemaps report. GSC shows it was submitted/downloaded on 2026-06-04 with `0` warnings and `0` errors.
- [ ] Remove or ignore failed `https://nalkkul.com/sitemap.xml` submissions; use the direct Yoast sitemap index going forward.
- [x] Before requesting indexing for a URL, confirm live HTTP 200, `index, follow`, self canonical, and sitemap membership.
- [x] Compare Search Console's last crawl time with WordPress `post_modified`; if Google crawled before the latest page improvements, treat the report as stale until live inspection/recrawl.
- [x] Treat `/blog/`, `/travel-safety/`, or other noindexed referring pages as discovery references unless there is separate evidence they are causing a canonical/indexing problem.
- [ ] Request indexing for core trust/navigation pages: `/`, `/sitemap-page/`, `/about/`, `/contact/`, `/개인정보처리방침/`, `/이용약관/`.
- [ ] Request indexing for core public-data tools: `/stock-analysis/`, `/real-estate/`, `/air-quality/`, `/hospital/`, `/pharmacy/`, `/biz-check/`, `/company-info/`, `/safety/`.
- [ ] Request indexing for supporting utilities only after the core set is stable: `/salary-calculator/`, `/loan-calculator/`, `/rent-price/`, `/real-estate-dashboard/`.
- [x] Do not manually request indexing for `/blog/`, login/register/profile pages, search pages, travel/review/entertainment posts, or thin experimental tools before AdSense review.
- [x] Do not repeatedly request indexing for unchanged URLs; after one clean live request, improve content depth/internal links and wait for recrawl.

## Core Pages

- [x] Homepage has clear purpose, internal links to core tools, and trust signals.
- [x] Tool hub groups public-data tools by user intent.
- [x] About page explains who runs the site and why the tools exist.
- [x] Contact page gives a real contact path.
- [x] Privacy policy is published and linked.
- [x] Terms or disclaimer page is published and linked.

## Tool Page Quality

- [ ] Each indexable tool page has a clear title and purpose.
- [ ] Each indexable tool page includes the working tool or calculator.
- [ ] Each indexable tool page has step-by-step usage guidance.
- [ ] Each indexable tool page includes a real example or scenario.
- [ ] Each indexable tool page explains data source and update cycle.
- [ ] Each indexable tool page includes known limitations or disclaimers.
- [ ] Each indexable tool page links to related tools or supporting pages.
- [ ] Each indexable tool page includes useful FAQ content.

## Content Strategy

- [x] Prioritize deep guides around a small number of strong tools.
- [x] Use actual data from site tools when writing analysis or guide content.
- [x] Avoid generic articles that do not connect to the site's tools or operating experience.
- [x] Avoid publishing volume for its own sake.

## Pre-Review Checks

- [x] Current AdSense notice from 2026-06-01: site ownership verification + `가치가 별로 없는 콘텐츠`; review-mode cleanup is complete, but wait for public post-sitemap cache expiry before the next request.
- [x] Homepage has the AdSense account verification meta tag in the `<head>`.
- [x] Site Kit global AdSense snippet is disabled; AdSense ownership meta remains sitewide, and AdSense JS is currently suppressed while Kakao AdFit monetization is active.
- [x] Root `ads.txt` is publicly reachable and matches the local file.
- [ ] AdSense site status changes from `needs-attention` after the next review.
- [x] Suppress AdSense/Site Kit ad code on noindex, login/register/profile, search, and 404/non-content pages where possible. Origin checks pass; public FastCGI cache may lag briefly.
- [x] Scope Kakao AdFit and Coupang placements to selected indexable content/tool pages; cache-busted checks show no ad widget output on login, register, trust, or noindex calculator pages.
- [x] Keep visible Coupang disclosure on Coupang widgets and limit affiliate-disclosure CSS to pages that actually have affiliate content or a Coupang widget.
- [x] Keep noindex posts out of related-post cards and adjacent previous/next navigation on indexable posts.
- [x] Keep related-post cards and adjacent previous/next navigation inside curated post-topic clusters for the current indexable post set.
- [x] Keep noindexed posts out of public blog, archive, category, author, date, and search-result listings.
- [x] Hide broad author/category/tag/comment links from public post/archive metadata during AdSense review.
- [x] Close public comments/pings and remove comment-form schema during AdSense review without changing stored post comment settings.
- [x] Normalize Yoast Article schema `keywords` and `articleSection` for indexable posts toward public-data/tool topics instead of broad legacy blog categories.
- [x] Hide public links to noindexed supporting tools such as land price, gas price, EV charger, parking, highway, stock price, and travel safety during AdSense review.
- [x] Hide public links to the noindexed public-data monetization article during AdSense review.
- [x] Deactivate or remove unrelated entertainment/fortune/viral plugins before the next AdSense review.
- [x] Add custom SEO titles and meta descriptions for homepage, tool hub, about, contact, and every indexable tool page.
- [x] Noindex or consolidate automated daily stock-screening posts until the core tool pages have stronger indexing and trust.
- [x] Search Console shows main pages are crawlable: inspected core/trust/tool URLs report successful fetch, robots allowed, indexing allowed, and self canonicals.
- [ ] Main pages are indexed or in a healthy discovery state.
- [ ] `https://nalkkul.com/air-quality/` is indexed or no longer stuck in `Crawled - currently not indexed`.
- [ ] `https://nalkkul.com/biz-check/` is indexed or no longer stuck in `Crawled - currently not indexed`.
- [x] Mobile UX is readable and navigation is simple.
- [x] No obvious broken links on homepage, tool hub, policy pages, and top tools.
- [x] 2026-06-09 final live smoke audit: core/trust pages return 200 with index/follow + self canonical; noindex/account/search surfaces stay noindex and ad-free; sitemaps, robots.txt, and ads.txt return 200.
- [x] Ads.txt is correct before final review.
- [ ] Re-submit to AdSense only after the main public pages are stable.

## Weak-Page Pass Before Next AdSense Review

- [x] Expand homepage from a short intro into a stronger public-data utility landing page with examples, data-source map, operating principles, and top tool paths.
- [x] Expand `/sitemap-page/` from a link list into a stronger tool hub with use cases and comparison guidance.
- [x] Expand or temporarily noindex `/pharmacy/`.
- [x] Expand or temporarily noindex `/rent-price/`.
- [x] Review `/company-info/` for original guidance, examples, data-source notes, limitations, related links, and FAQ.
- [x] Review `/safety/` for original guidance, examples, data-source notes, limitations, related links, and FAQ.
- [x] Review `/real-estate-dashboard/` for original guidance, examples, data-source notes, limitations, related links, and FAQ.
- [x] Review `/salary-calculator/` and `/loan-calculator/` as supporting utilities; keep indexed only if they clearly fit the public-data/finance utility identity.
- [x] Review the car total cost calculator as a supporting utility; keep indexed only if it has enough original guidance and is linked from an appropriate hub.
- 2026-06-02 03:18 KST 추가: homepage-sections/sitemap-page/sidebar/chatbot 노출 링크를 공공데이터 중심으로 재정리하고, `adsense-review-link-sanitizer.php` MU 플러그인으로 심사 중 숨김 처리 대상(`/salary-calculator/`, `/loan-calculator/`, `/exchange-calculator/`, `/qr-generator/`, `/password-generator/`) 링크가 공개 HTML에 남지 않도록 보강했다. 단, Nginx FastCGI gzip 변형 캐시(`fastcgi_cache_valid 200 30m`)에 이전 HTML이 남아 있을 수 있어 일반 Cloudflare 경로는 최대 30분 후 자연 갱신 확인 필요.

## 2026-07-10 Focused Remediation

- [x] Create a pre-change database export under `wp-content/ai-backups/`.
- [x] Disable automatic public stock-screening posts and move the 34 actual auto-generated screening posts to draft.
- [x] Exclude Yoast-noindexed posts from public RSS/REST lists and add `X-Robots-Tag: noindex, follow` to RSS.
- [x] Move broken/unsupported `/safety/` and `/real-estate-dashboard/` pages to draft and remove their public links.
- [x] Remove fabricated rent transactions and return explicit public-data API errors or genuine empty results.
- [x] Correct hospital and pharmacy HIRA region codes, HTTPS endpoints, server-side response validation, and multi-ward city handling.
- [x] Correct company, real-estate, rent, pharmacy, hospital, and protected stock-page source/scope wording without restructuring the protected dashboard.
- [x] Remove the fabricated air-quality time-of-day prediction, add freshness/source status, and compress the 40-station mobile view into an accessible table.
- [x] Rewrite About, Contact, Privacy, and Terms around the actual utility service, inquiry/chat data, retention, conditional ads, and editorial/data-correction responsibility.
- [x] Pause Kakao AdFit and Coupang placements while the cleaned index surface settles.
- [x] Remove public AdSense-review language, noindex/draft links, redirecting tutorial links, duplicate content H1s, and missing meta descriptions from the current index surface.
- [x] Validate the current 27 sitemap URLs: 14 pages + 13 posts, all HTTP 200, `index, follow`, self canonical, one rendered H1, and a meta description.
- [x] Re-submit only the direct Yoast sitemap index once. Search Console accepted it at 2026-07-10 13:43:51 KST with `isPending=true`, 0 warnings, and 0 errors.
- [x] Confirm Search Console downloaded the new sitemap on 2026-07-10 13:43:53 KST; `pending=false`, warnings 0, errors 0.
- [ ] Wait for fresh crawl timestamps on non-home core pages. The 2026-07-16 read still shows pre-remediation crawl dates from 2026-05-26 through 2026-06-08; do not resubmit the unchanged sitemap or repeat URL-level indexing requests.
- [ ] Re-apply to AdSense only after multiple core/trust/tool pages—not only the homepage—are indexed and the cleaned surface has remained stable.

## 2026-07-16 Decision Checkpoints

- [x] Use the strongest tool cluster for the next material improvement: the 2026-07-17 pass selected air quality and added original station-range, completeness, CSV, and reproducible-case value.
- [ ] Around 2026-07-31, recheck the 21 live sitemap URLs once for fresh non-home crawl dates, new indexing, and Search Analytics rows.
- [ ] If the homepage is still the only indexed URL around 2026-08-14 despite fresh crawling of the improved air-quality cluster, pause AdSense-first investment and move the site into a limited maintenance/pivot period.

## 2026-07-17 Product-Focus Pass

- [x] Create the pre-change DB export `wp-content/ai-backups/nalkkul-before-product-focus-20260717-082120.sql`.
- [x] Make `/air-quality/` the flagship tool: fetch the full returned station set, reject invalid numeric values, and display average, range, lowest/highest station, valid counts, and bad-station count.
- [x] Add station search, PM2.5/name sorting, CSV export, and shareable `?sido=` region URLs; mobile interaction tests passed for 126 Gyeonggi rows and AJAX region switching.
- [x] Remove average-based personal activity recommendations and use neutral interpretation plus official AirKorea behavior sources.
- [x] Rewrite homepage, tool hub, About, air-quality page, 2026-07-17 data case, official behavior guide, and the actual implementation record around verifiable product value.
- [x] Reduce the primary menu from nine to five items and point post breadcrumbs to the indexable tool hub instead of the noindexed empty blog page.
- [x] Noindex six stock-support posts while leaving protected stock dashboard page 693 structurally unchanged; the public sitemap is now 14 pages + 7 posts = 21 URLs.
- [x] Validate all 21 URLs after core/plugin upgrades: HTTP 200, index/follow, self canonical, one rendered H1, valid JSON-LD, unique titles/descriptions, and no broken/noindexed internal targets.
- [x] Move WordPress from 7.0-beta5 to official 7.0.1, update five active plugins, archive/remove 1,156 beta-only files, and pass official core checksums plus DB checks.
- [x] Final mobile Lighthouse: homepage 89/100 performance and air-quality 94/100; both scored 100 for accessibility, best practices, and SEO with CLS 0.
- [ ] Keep this materially changed surface stable and collect fresh GSC crawl/index evidence before another AdSense submission.
