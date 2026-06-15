# Search Engine Discovery Status

Last updated: 2026-06-15 15:41 KST

Purpose: track non-Google discovery paths for nalkkul.com, especially Naver, Bing, and IndexNow.

Official references:

- IndexNow FAQ: `https://www.indexnow.org/faq`
- Bing URL Submission help: `https://www.bing.com/webmasters/help/URL-Submission-62f2860b`
- Naver robots.txt guide: `https://searchadvisor.naver.com/guide/seo-basic-robots`

## Current Status

- `robots.txt` is live at `https://nalkkul.com/robots.txt`, returns HTTP 200, allows crawling, and declares `Sitemap: https://nalkkul.com/sitemap_index.xml`.
- `sitemap_index.xml` is live, returns HTTP 200, and lists:
  - `https://nalkkul.com/post-sitemap.xml`
  - `https://nalkkul.com/page-sitemap.xml`
- Bing verification file is live at `https://nalkkul.com/BingSiteAuth.xml` and returns HTTP 200.
- Naver Search Advisor verification file is live at `https://nalkkul.com/naver43bbdca105510965cc50dd789087d45f.html` and returns HTTP 200.
- User confirmed that Naver Search Advisor already shows `sitemap_index.xml` submitted successfully.
- User confirmed that Bing Webmaster Tools already shows `sitemap_index.xml` submitted successfully.
- IndexNow key file is live at the root public key URL and matches the local `.indexnow-key` value. Do not write the key value in docs.
- IndexNow global endpoint accepted a one-time submission of 18 recently cleaned core/trust/tool URLs with HTTP 200 on 2026-06-09.
- IndexNow global endpoint accepted a focused submission of 3 changed URLs with HTTP 200 on 2026-06-15: `/air-quality/`, `/hospital/`, and `/pharmacy/`.

## Changes Made

- Updated `wp-content/mu-plugins/indexnow-trigger.php`:
  - Reads the IndexNow key from `.indexnow-key` instead of hardcoding it.
  - Validates submitted URLs belong to `nalkkul.com`.
  - Skips Yoast-noindexed posts/pages on publish/update submissions.
  - Adds a short transient guard to reduce duplicate submissions.
  - Uses the lowercase official global endpoint path `https://api.indexnow.org/indexnow`.
- Added `scripts/submit-indexnow-urls.sh` for reviewed manual submission of changed URLs without printing the key.

## Submitted URLs

Submitted once through IndexNow on 2026-06-09:

- `https://nalkkul.com/`
- `https://nalkkul.com/sitemap-page/`
- `https://nalkkul.com/about/`
- `https://nalkkul.com/contact/`
- `https://nalkkul.com/stock-analysis/`
- `https://nalkkul.com/real-estate/`
- `https://nalkkul.com/rent-price/`
- `https://nalkkul.com/real-estate-dashboard/`
- `https://nalkkul.com/air-quality/`
- `https://nalkkul.com/pharmacy/`
- `https://nalkkul.com/hospital/`
- `https://nalkkul.com/biz-check/`
- `https://nalkkul.com/company-info/`
- `https://nalkkul.com/safety/`
- `https://nalkkul.com/jeonse-monthly-rent-real-price-guide/`
- `https://nalkkul.com/mise-dust-check-before-going-out/`
- `https://nalkkul.com/airkorea-api-air-quality-guide/`
- `https://nalkkul.com/weekend-holiday-hospital-pharmacy-guide/`

Submitted once after focused page changes on 2026-06-15:

- `https://nalkkul.com/air-quality/`
- `https://nalkkul.com/hospital/`
- `https://nalkkul.com/pharmacy/`

## Next Recommended Step

- In Bing Webmaster Tools, check the IndexNow report after several hours to confirm the submitted URLs are recorded.
- Do not repeatedly submit unchanged URLs. Use IndexNow only after meaningful content, status, or URL changes.
