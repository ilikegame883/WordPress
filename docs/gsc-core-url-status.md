# Search Console Core URL Status

Last updated: 2026-06-15 15:41 KST

Purpose: track evidence for the core nalkkul.com URLs without treating Search Console indexing requests as the main lever.

Official references:

- URL Inspection API: `https://developers.google.com/webmaster-tools/v1/urlInspection.index/inspect`
- Search Analytics API: `https://developers.google.com/webmaster-tools/v1/searchanalytics/query`
- Crawling and indexing links: `https://developers.google.com/search/docs/crawling-indexing/links-crawlable`

## Summary

- GSC OAuth MCP access works through `npx -y gsc-mcp-server`.
- Property checked: `https://nalkkul.com/`; domain property `sc-domain:nalkkul.com` was also checked for performance data.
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
| `/` | Submitted and indexed | 2026-06-12 19:53 | Homepage is still indexed and was the only inspected URL with a fresh crawl after 2026-06-09. |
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
