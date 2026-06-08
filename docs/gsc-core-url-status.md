# Search Console Core URL Status

Last updated: 2026-06-09 05:23 KST

Purpose: track evidence for the core nalkkul.com URLs without treating Search Console indexing requests as the main lever.

Official references:

- URL Inspection API: `https://developers.google.com/webmaster-tools/v1/urlInspection.index/inspect`
- Search Analytics API: `https://developers.google.com/webmaster-tools/v1/searchanalytics/query`
- Crawling and indexing links: `https://developers.google.com/search/docs/crawling-indexing/links-crawlable`

## Summary

- GSC OAuth MCP access works through `npx -y gsc-mcp-server`.
- Property checked: `https://nalkkul.com/`; domain property `sc-domain:nalkkul.com` was also checked for performance data.
- 2026-05-12 to 2026-06-08 Search Analytics returned only the homepage:
  - `https://nalkkul.com/`: 7 clicks, 7 impressions, average position 1.
- No query/page rows appeared for the core tool URLs in that date range.
- The six checked core URLs are technically crawlable and indexable on live checks: HTTP 200, `index, follow`, self canonical, and included in `page-sitemap.xml`.
- GSC URL Inspection shows all six as `Crawled - currently not indexed`, with successful fetch, robots allowed, indexing allowed, and mobile crawl.
- 2026-06-08 19:31 KST: refreshed the real-estate support guide into a stronger comparison flow around apartment sale price, jeonse/monthly rent, and jeonse ratio. No new indexing request was made.
- 2026-06-09 05:23 KST GSC recheck: Google still has not crawled the 2026-06-08 19:31 KST real-estate cluster versions. No indexing request was made.

## Core URL Table

| URL | GSC coverage | Last GSC crawl (KST) | Latest WP modified (KST) | GSC has latest? | Performance rows | Current action |
|---|---|---:|---:|---|---:|---|
| `/air-quality/` | Crawled - currently not indexed | 2026-06-08 14:03 | 2026-06-08 14:14 | No | 0 | Wait for recrawl of latest version; avoid another indexing-request loop. |
| `/rent-price/` | Crawled - currently not indexed | 2026-06-08 14:03 | 2026-06-08 19:31 | No | 0 | Tool-first layout retained; links now point to the expanded sale-price/rent comparison guide. Wait for recrawl. |
| `/pharmacy/` | Crawled - currently not indexed | 2026-06-08 14:15 | 2026-06-08 14:46 | No | 0 | Wait for recrawl of strengthened version; next improvement should be evidence-led. |
| `/hospital/` | Crawled - currently not indexed | 2026-05-26 19:29 | 2026-06-08 14:46 | No | 0 | Google has not seen the latest version; strengthen discovery/internal links only if crawl remains stale. |
| `/real-estate/` | Crawled - currently not indexed | 2026-05-26 18:53 | 2026-06-08 19:31 | No | 0 | Tool-first layout retained; links now point to the expanded sale-price/rent comparison guide. Wait for recrawl. |
| `/sitemap-page/` | Crawled - currently not indexed | 2026-06-08 16:47 | 2026-06-08 19:31 | No | 0 | Hub links now use the expanded comparison-guide title and the visible `n<ul>` typo was fixed. Wait for recrawl. |
| `/jeonse-monthly-rent-real-price-guide/` | URL is unknown to Google | Unknown | 2026-06-08 19:31 | No | 0 | Present in post sitemap and linked from homepage/tool pages; wait for discovery before making another change. |

## Sitemap Notes

- `https://nalkkul.com/page-sitemap.xml` includes all six URLs.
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
