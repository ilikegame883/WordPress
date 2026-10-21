# Search Console Core URL Status

Last updated: 2026-10-21 KST

Purpose: track evidence for the core nalkkul.com URLs without treating Search Console indexing requests as the main lever.

Official references:

- URL Inspection API: `https://developers.google.com/webmaster-tools/v1/urlInspection.index/inspect`
- Search Analytics API: `https://developers.google.com/webmaster-tools/v1/searchanalytics/query`
- Crawling and indexing links: `https://developers.google.com/search/docs/crawling-indexing/links-crawlable`

## Summary

- 2026-10-21 implementation follow-up: fixed the separate air-quality cache/freshness defect in `air-quality.php`. After WP Super Cache invalidation, ordinary HTML, query-bypass HTML, and AJAX all returned 200 with the same stale warning, KST measurement/collection timestamps, and 40 Seoul rows. The page now sends no-store and disables page caching while retaining the bounded data cache. Index/follow, self canonical, and live sitemap membership remain intact. Real upstream calls still time out; fresh collection is not restored. This implementation supplies no new GSC indexing or AdSense decision evidence, and no submission/request was made.
- 2026-10-21 owner relayed the browser Codex live-test report: completion label 18:12 KST, detailed fetch time 18:13:10; HTTP 200, crawl/index allowed, matching user canonical, all resources loaded, no console errors, and rendered station data/controls. The tool said eligible for Google, not indexed. Google-selected canonical was not determined by the live test. The report was supplied as text; the referenced Windows screenshot files are not accessible in this workspace. Current manual inspection access/rendering is established by this owner-provided report; ordinary indexing recrawl and actual index inclusion remain unconfirmed. Do not request another identical live test.
- The live-test report showed 10:00 measurement data at an evening test. Server-side diagnostic follow-up around 18:23 KST reproduced ordinary `/air-quality/` serving 10:00 data without the stale warning, while a query-cache-bypass request and AJAX returned the same measurements with `최신 데이터 아님` and an API connection-failure/last-success fallback warning. This is a separate freshness/cache-warning defect, not proof of Google's indexing cause.
- 2026-10-21 supplied `/air-quality/` URL Inspection screenshot: `Crawled - currently not indexed`; last crawl displayed **2026-06-08 14:03:17**, Googlebot smartphone; crawl allowed **Yes**, fetch **Successful**, indexing allowed **Yes**. User canonical is `/air-quality/` and Google-selected canonical is **Inspected URL**. This is the inspection's last-crawled snapshot, not a current live-test result.
- That inspection reports **No referring sitemap** and referring page `/blog/`. A fresh live `page-sitemap.xml` request returned 200 and contains `/air-quality/` with `lastmod=2026-07-16T23:33:53+00:00`. Do not infer sitemap absence, wrong canonical, or a noindex inheritance from the referring blog. Current GSC sitemap processing and current Google crawler access remain separate diagnostics.
- 2026-10-21 owner report and screenshots: AdSense still reports `가치가 별로 없는 콘텐츠`. GSC **All known pages**, last updated **2026-10-12**, shows **54 not indexed / 1 indexed**: 46 crawled-not-indexed, 3 redirects, 3 not found, 2 noindex, 0 other 4xx. The indexed URL remains unknown; do not assume it is the homepage.
- The screenshot lists June 8 crawls for `/air-quality/`, `/sitemap-page/`, `/pharmacy/`, `/rent-price/` and mostly May 26 crawls for other core/trust pages. These predate July deployment changes. The same historical 46-URL list includes now-404 `/safety/` and `/real-estate-dashboard/` and now-noindexed `/blog/`; it is not a current inventory of 46 indexable tools.
- Validation is displayed as passed on 2026-09-15, started 2026-06-18, while 46 affected URLs remain. Do not equate validation passed with index inclusion. Check the validation history and current per-URL inspection before explaining the apparent inconsistency.
- Repeat live checks confirmed 200/index-follow/self canonicals on the four June-8 tool/hub URLs; their WP modified dates are July 10/16 UTC. Nginx access logs were not readable by the execution account, so recent verified Googlebot traffic could not be independently established. Next: current URL Inspection and Crawl Stats/host availability, then crawler/CDN evidence if needed; no automatic indexing-request loop.
- Current GSC MCP initialization closed, so no fresh authenticated URL Inspection or Search Analytics data was obtained. The URL tables and API observations below are historical July/June evidence, not current October findings. Live checks on 2026-10-21 found 21 sitemap URLs with HTTP 200, index/follow, and self canonicals; that checks basic eligibility, not actual index inclusion.
- 2026-07-17 live-site change note (not new GSC evidence): the sitemap surface was narrowed from 27 to 21 URLs, and the homepage/tool hub/About/air-quality cluster was materially updated. All 21 live URLs pass 200, index/follow, self-canonical, rendered-H1, metadata, and JSON-LD checks. The GSC counts below remain the 2026-07-16 pre-change snapshot; wait for a fresh crawl rather than resubmitting the already-accepted sitemap.
- GSC OAuth MCP access works through `npx -y gsc-mcp-server`.
- Property checked: `https://nalkkul.com/`; domain property `sc-domain:nalkkul.com` was also checked for performance data.
- 2026-07-16 current-sitemap inspection: 27 URLs total, with 1 `Submitted and indexed`, 15 `Crawled - currently not indexed`, and 11 `URL is unknown to Google`.
- The homepage was recrawled on 2026-07-14 and remains indexed. Every checked non-home core page still has a pre-remediation crawl date from 2026-05-26 through 2026-06-08.
- The 2026-07-10 sitemap submission was downloaded successfully at 13:43:53 KST and now reports `isPending=false`, 0 warnings, and 0 errors.
- 2026-05-13 to 2026-06-09 Search Analytics returned only the homepage:
  - `https://nalkkul.com/`: 7 clicks, 7 impressions, average position 1.
- No query/page rows appeared for the core tool URLs in that date range.
- Search Console Sitemaps shows `https://nalkkul.com/sitemap_index.xml` was submitted on 2026-06-04 23:12 KST, downloaded at 23:12 KST, and has `0` warnings / `0` errors.
- The six checked core URLs are technically crawlable and indexable on live checks: HTTP 200, `index, follow`, self canonical, and included in `page-sitemap.xml`.
- GSC URL Inspection shows all six as `Crawled - currently not indexed`, with successful fetch, robots allowed, indexing allowed, and mobile crawl.
- 2026-06-08 19:31 KST: refreshed the real-estate support guide into a stronger comparison flow around apartment sale price, jeonse/monthly rent, and jeonse ratio. No new indexing request was made.
- 2026-06-09 05:23 KST GSC recheck: Google still has not crawled the 2026-06-08 19:31 KST real-estate cluster versions. No indexing request was made.
- 2026-06-09 16:35 KST GSC recheck: homepage is indexed; `/about/`, `/contact/`, `/biz-check/`, `/company-info/`, and `/safety/` are crawlable but still not indexed. No indexing request was made.
- 2026-06-15 15:31 KST GSC recheck: homepage was recrawled on 2026-06-12 and remains indexed. The inspected core/trust/tool URLs did not show a new crawl after 2026-06-09 and remain `Crawled - currently not indexed`; the checked support guides remain `URL is unknown to Google`.
- 2026-06-10 to 2026-06-15 Search Analytics returned `0` rows for both the URL-prefix and domain properties. Treat this as no fresh query/page evidence yet, with normal Search Console data lag still possible.
- 2026-06-15 15:41 KST: updated the air-quality cluster after the waiting window produced only a homepage recrawl. `/air-quality/` now has a regional lookup section for 서울·인천·경기·부산·대구·광주·제주, and `/hospital/` plus `/pharmacy/` now link back to the air-quality flow in a respiratory-symptom context. Submitted only these three changed URLs to IndexNow; no Google indexing request was made.
- 2026-06-18 11:41 KST GSC recheck: `/air-quality/`, `/hospital/`, and `/pharmacy/` still have no fresh Google crawl after the 2026-06-15 15:39 KST changes. Live checks still pass: HTTP 200, `index, follow`, self canonical, and 2026-06-15 `page-sitemap.xml` lastmod values.
- 2026-06-10 to 2026-06-18 Search Analytics returned only the homepage with 2 impressions and 0 clicks. The 2026-06-15 to 2026-06-18 range returned 0 rows.
- User checked Search Console UI on 2026-06-18 and reported both `Manual actions` and `Security issues` show no detected issues. This supports the current interpretation that the problem is crawl/index priority, not a sitewide manual penalty or security block.
- 2026-06-24 18:36 KST GSC recheck: Google recrawled the homepage on 2026-06-24 01:19 KST and it remains `Submitted and indexed`, but `/air-quality/`, `/hospital/`, `/pharmacy/`, `/rent-price/`, `/real-estate/`, and `/sitemap-page/` still show old crawl dates and remain `Crawled - currently not indexed`.
- 2026-06-15 to 2026-06-24 Search Analytics returned only the homepage with 1 impression and 0 clicks. Query+page rows for the changed core pages returned 0 rows.
- 2026-06-24 live checks still pass for `/air-quality/`, `/hospital/`, and `/pharmacy/`: HTTP 200, `index, follow`, self canonical, and current `page-sitemap.xml` lastmod values from 2026-06-15. This is not behaving like a technical block; it is a crawl/index priority and discovery issue.

## Core URL Table

| URL | GSC coverage | Last GSC crawl (KST) | Latest WP modified (KST) | GSC has latest? | Performance rows | Current action |
|---|---|---:|---:|---|---:|---|
| `/air-quality/` | Crawled - currently not indexed | 2026-06-08 14:03 | 2026-06-15 15:39 | No | 0 | Regional examples and support links strengthened; wait for a fresh crawl, not another request loop. |
| `/rent-price/` | Crawled - currently not indexed | 2026-06-08 14:03 | 2026-06-08 19:31 | No | 0 | Tool-first layout retained; links now point to the expanded sale-price/rent comparison guide. Wait for recrawl. |
| `/pharmacy/` | Crawled - currently not indexed | 2026-06-08 14:15 | 2026-06-15 15:39 | No | 0 | Added contextual air-quality link for 미세먼지 나쁨 날 약국 확인 flow. |
| `/hospital/` | Crawled - currently not indexed | 2026-05-26 19:29 | 2026-06-15 15:39 | No | 0 | Added contextual air-quality link for 미세먼지 나쁨 날 병원 확인 flow. |
| `/real-estate/` | Crawled - currently not indexed | 2026-05-26 18:53 | 2026-06-08 19:31 | No | 0 | Tool-first layout retained; links now point to the expanded sale-price/rent comparison guide. Wait for recrawl. |
| `/sitemap-page/` | Crawled - currently not indexed | 2026-06-08 16:47 | 2026-06-08 19:31 | No | 0 | Hub links now use the expanded comparison-guide title and the visible `n<ul>` typo was fixed. Wait for recrawl. |
| `/jeonse-monthly-rent-real-price-guide/` | URL is unknown to Google | Unknown | 2026-06-08 19:31 | No | 0 | Present in post sitemap and linked from homepage/tool pages; wait for discovery before making another change. |

## Additional GSC Checks

| URL | GSC coverage | Last GSC crawl (KST) | Notes |
|---|---|---:|---|
| `/` | Submitted and indexed | 2026-06-24 01:19 | Homepage is still indexed and was recrawled again on 2026-06-24, confirming Google can still access the site. |
| `/about/` | Crawled - currently not indexed | 2026-05-26 15:48 | Live page was rewritten on 2026-06-09 to match the public-data utility identity, so GSC has not seen the current version yet. |
| `/contact/` | Crawled - currently not indexed | 2026-05-26 16:47 | Crawlable; no fetch, robots, or canonical block reported. |
| `/biz-check/` | Crawled - currently not indexed | 2026-05-26 20:58 | Crawlable; no fetch, robots, or canonical block reported. |
| `/company-info/` | Crawled - currently not indexed | 2026-05-26 21:00 | Crawlable; referring URL includes old off-strategy entry points, but canonical/indexing checks are clean. |
| `/safety/` | Crawled - currently not indexed | 2026-05-27 10:47 | Crawlable; no fetch, robots, or canonical block reported. |

## Sitemap Notes

- `https://nalkkul.com/page-sitemap.xml` includes all six URLs.
- Search Console Sitemaps has the direct Yoast sitemap index `https://nalkkul.com/sitemap_index.xml` submitted with no warnings or errors.
- URL Inspection did not list sitemap membership for inspected URLs, but the live Yoast sitemaps contain the checked pages/posts; treat this as GSC reporting lag/association ambiguity unless a separate sitemap error appears.
- For `/rent-price/`, the no-cache sitemap URL showed the fresh lastmod `2026-06-08T08:27:09+00:00`.
- The normal sitemap URL still showed the older lastmod `2026-06-08T04:39:47+00:00` with `x-fastcgi-cache: HIT`.
- Interpretation: Yoast indexable data is current, but the public sitemap URL can temporarily serve stale Nginx FastCGI cache.

## Action Taken

- Updated WordPress page ID `774` (`/rent-price/`) so the actual `[nalkkul_rentprice]` tool appears immediately after the intro, before the long explanatory guidance.
- Updated WordPress page ID `659` (`/real-estate/`) so the actual `[nalkkul_realestate]` tool appears immediately after the intro, before the long explanatory guidance.
- Updated internal link anchor text across page IDs `506`, `559`, `659`, `774`, and `841` so core cluster links consistently use:
  - `아파트 실거래가 조회`
  - `전월세 실거래가 조회`
- Refreshed WordPress post ID `1199` (`/jeonse-monthly-rent-real-price-guide/`) from a narrower rent-price checklist into `아파트 매매가와 전월세 실거래가 같이 보는 방법 — 전세가율 체크리스트`.
- Updated page IDs `506`, `559`, `659`, `774`, and `841` so their support-guide links use the new comparison-guide title and clearer description.
- Fixed a visible `n<ul>`/`n</ul>` typo in page ID `559` (`/sitemap-page/`) around the `도구 제작 기록` section.
- Updated `wp-content/mu-plugins/sitemap-page.php` fallback text to match the new comparison-guide title.
- Live cache-busted HTML confirms:
  - HTTP 200
  - `robots=index, follow`
  - self canonicals for `/jeonse-monthly-rent-real-price-guide/`, `/rent-price/`, and `/real-estate/`
  - `전월세 실거래가 조회 도구` appears before `이런 상황에 활용하세요`
  - `아파트 실거래가 조회 도구` appears before `전세·월세 계약을 함께 검토한다면`
  - the rendered search UI appears near the top with region/month selects and a `조회` button.
  - `post-sitemap.xml` contains `/jeonse-monthly-rent-real-price-guide/` with lastmod `2026-06-08T10:31:22+00:00`.

## Next Read

The key question is no longer "did we request indexing?" It is:

- Did Google crawl the materially changed version?
- Did the URL gain impressions after that crawl?
- If it still has zero impressions after recrawl, what search intent or internal-link signal is missing?

Next recommended work: after the next GSC crawl data changes, compare `/rent-price/`, `/real-estate/`, `/sitemap-page/`, and `/jeonse-monthly-rent-real-price-guide/` together. If they still have zero impressions after Google crawls the 2026-06-08 19:31 KST versions, do not request indexing again by default; inspect discovered queries and consider adding a concrete local example section to the existing tools rather than publishing another broad guide.

Near-term hold: do not make another broad review-surface change or repeat indexing requests. The next useful trigger is a fresh GSC crawl timestamp, new Search Analytics rows beyond the homepage, or a new AdSense/Search Console diagnostic.

2026-06-15 read: the waiting window produced only a homepage recrawl, not a core-tool recrawl. The next practical move is no longer passive waiting; pick one core cluster and improve its off-page/discovery support or add concrete local examples to an existing tool page, without changing the whole site surface again.

2026-06-15 action: `/air-quality/`, `/hospital/`, and `/pharmacy/` were updated as the first focused cluster after the waiting window. Next GSC read should check whether these three pages receive a fresh crawl after 2026-06-15 15:39 KST.

2026-06-18 read: first check after the air-quality cluster update showed no fresh Google crawl for `/air-quality/`, `/hospital/`, or `/pharmacy/`. Do not edit these pages again before the 2026-06-22 check unless a new technical error appears.

2026-06-24 read: homepage was freshly crawled and remains indexed, but the core pages still did not receive a fresh crawl after the 2026-06-15 changes. Stop waiting on Google alone and stop repeating unchanged indexing requests. The next practical work should be external discovery and non-Google channels: Naver/Bing evidence, reputable external links, and user-facing distribution for one core tool at a time.

## 2026-07-10 remediation baseline

- Before remediation, the logical/canonical form of the 31 sitemap URLs showed 1 indexed, 17 `Crawled - currently not indexed`, and 13 unknown URLs in the URL Inspection API. The lowercase percent-encoded sitemap strings produce a 1/15/15 split because the API treats the two Korean policy URLs differently; this is an API encoding quirk, not a canonical problem.
- The live index surface is now 27 URLs: 14 pages and 13 posts. Every current sitemap URL passed HTTP 200, `index, follow`, self canonical, one rendered H1, and meta-description checks. The live audit also found no raw tool shortcode, public link to the intentionally excluded surfaces, or active Kakao/Coupang/AdSense ad script.
- `/safety/` and `/real-estate-dashboard/` were moved to draft because their public shortcodes/data claims were broken or unsupported. They now return 404 to logged-out visitors and are absent from the sitemap.
- Generic post ID 60 and unsourced air-quality post ID 1069 remain accessible with `noindex, follow` and are absent from the post sitemap.
- The direct Yoast sitemap index `https://nalkkul.com/sitemap_index.xml` was submitted once through the Search Console API at `2026-07-10 13:43:51 KST`. The API immediately reported `isPending=true`, `0` warnings, and `0` errors. Its last download was still the previous 2026-06-04 value at the time of submission.
- No URL-level indexing request was made. The submission is now processed; do not resubmit the unchanged sitemap or repeat manual indexing requests. The next useful evidence is fresh crawl timestamps for the current hub, trust pages, and core tools.

## 2026-07-16 six-day checkpoint

- Parsed the live sitemap and inspected all 27 canonical URLs through the URL Inspection API.
- Coverage split:
  - 1 indexed: homepage.
  - 15 `Crawled - currently not indexed`: all 13 non-home pages plus two air-quality posts.
  - 11 `URL is unknown to Google`: the remaining indexable posts.
- Core live URLs continue to report successful fetch, robots allowed, indexing allowed, self canonical, and mobile crawl. An independent live audit also passed HTTP 200, `index, follow`, meta descriptions, one rendered H1, and sitemap membership for all 27 URLs.
- Last Google crawl times remain old for the non-home core set: `/air-quality/`, `/rent-price/`, `/pharmacy/`, and `/sitemap-page/` were last crawled on 2026-06-08; `/hospital/`, `/real-estate/`, `/stock-analysis/`, `/about/`, `/contact/`, `/biz-check/`, and `/company-info/` were last crawled on 2026-05-26.
- Final Search Analytics data available through 2026-07-14 shows 0 clicks, 0 impressions, and 0 page rows for 2026-07-10 through 2026-07-14 on both properties.
- The sitemap API aggregate `submitted=353/indexed=0` conflicts with the live 27-URL sitemap and URL Inspection's indexed homepage. Treat it as a stale/cumulative aggregate, not the current index count.
- Interpretation: Google downloaded the cleaned sitemap and keeps crawling the homepage, but has not yet crawled the 2026-07-10 versions of the non-home core pages. The remediation is only six days old, so its indexing outcome is not yet observable; the older crawl neglect remains a serious crawl-priority/discovery signal.

Next read: around 2026-07-24, compare the same 27 URLs once. If non-home pages receive fresh crawls but remain unindexed, shift the diagnosis from recrawl delay toward page value/search-intent differentiation. If non-home pages still receive no crawl, focus on legitimate external discovery for one core tool rather than more sitemap or URL-submission attempts. Use 2026-08-07 as the bounded AdSense-first continue/pivot checkpoint.
