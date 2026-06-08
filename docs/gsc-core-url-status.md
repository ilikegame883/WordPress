# Search Console Core URL Status

Last updated: 2026-06-08 19:19 KST

Purpose: track evidence for the core nalkkul.com URLs without treating Search Console indexing requests as the main lever.

Official references:

- URL Inspection API: `https://developers.google.com/webmaster-tools/v1/urlInspection.index/inspect`
- Search Analytics API: `https://developers.google.com/webmaster-tools/v1/searchanalytics/query`
- Crawling and indexing links: `https://developers.google.com/search/docs/crawling-indexing/links-crawlable`

## Summary

- GSC OAuth MCP access works through `npx -y gsc-mcp-server`.
- Property checked: `https://nalkkul.com/`; domain property `sc-domain:nalkkul.com` was also checked for performance data.
- 2026-05-11 to 2026-06-07 Search Analytics returned only the homepage:
  - `https://nalkkul.com/`: 8 clicks, 8 impressions, average position 1.
- No query/page rows appeared for the core tool URLs in that date range.
- The six checked core URLs are technically crawlable and indexable on live checks: HTTP 200, `index, follow`, self canonical, and included in `page-sitemap.xml`.
- GSC URL Inspection shows all six as `Crawled - currently not indexed`, with successful fetch, robots allowed, indexing allowed, and mobile crawl.

## Core URL Table

| URL | GSC coverage | Last GSC crawl (KST) | Latest WP modified (KST) | GSC has latest? | Performance rows | Current action |
|---|---|---:|---:|---|---:|---|
| `/air-quality/` | Crawled - currently not indexed | 2026-06-08 14:03 | 2026-06-08 14:14 | No | 0 | Wait for recrawl of latest version; avoid another indexing-request loop. |
| `/rent-price/` | Crawled - currently not indexed | 2026-06-08 14:03 | 2026-06-08 19:18 | No, after this session | 0 | Tool-first layout retained; internal anchors now consistently use `전월세 실거래가 조회`. Monitor next crawl. |
| `/pharmacy/` | Crawled - currently not indexed | 2026-06-08 14:15 | 2026-06-08 14:46 | No | 0 | Wait for recrawl of strengthened version; next improvement should be evidence-led. |
| `/hospital/` | Crawled - currently not indexed | 2026-05-26 19:29 | 2026-06-08 14:46 | No | 0 | Google has not seen the latest version; strengthen discovery/internal links only if crawl remains stale. |
| `/real-estate/` | Crawled - currently not indexed | 2026-05-26 18:53 | 2026-06-08 19:18 | No | 0 | Tool was moved above guidance; internal anchors now consistently use `아파트 실거래가 조회`. Monitor next crawl. |
| `/sitemap-page/` | Crawled - currently not indexed | 2026-06-08 16:47 | 2026-06-08 19:18 | No, after this session | 0 | Hub links now use clearer real-estate/rent-price anchors. Treat as hub-quality/discovery issue, not technical block. |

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
- Live cache-busted HTML confirms:
  - HTTP 200
  - `robots=index, follow`
  - self canonicals for `/rent-price/` and `/real-estate/`
  - `전월세 실거래가 조회 도구` appears before `이런 상황에 활용하세요`
  - `아파트 실거래가 조회 도구` appears before `전세·월세 계약을 함께 검토한다면`
  - the rendered search UI appears near the top with region/month selects and a `조회` button.

## Next Read

The key question is no longer "did we request indexing?" It is:

- Did Google crawl the materially changed version?
- Did the URL gain impressions after that crawl?
- If it still has zero impressions after recrawl, what search intent or internal-link signal is missing?

Next recommended work: after the next GSC crawl data changes, compare `/rent-price/`, `/real-estate/`, and `/sitemap-page/` together. If they still have zero impressions after Google crawls the 2026-06-08 19:18 KST versions, the next lever is not another indexing request; it is a stronger dedicated guide or comparison flow around apartment sale price vs. jeonse/monthly-rent decision-making.
