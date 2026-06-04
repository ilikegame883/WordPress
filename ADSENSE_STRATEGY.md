# ADSENSE_STRATEGY.md

## Goal

Get nalkkul.com ready for Google AdSense approval by making the site look focused, useful, trustworthy, and easy to review.

This strategy prioritizes approval readiness over content volume.

## Diagnosis

The site already has valuable assets:

- Original public-data tools
- Practical calculators
- Development experience behind the tools
- Privacy policy, terms, contact, and about pages
- Valid `ads.txt`
- Crawlable HTTPS site

The main approval risks are:

- Too many thin tool pages indexed
- Login/register/profile pages exposed to search
- Overloaded navigation
- Mixed topic identity
- Some non-core posts that weaken topical focus
- Site metadata using inconsistent brand signals

## Approval Strategy

### Phase 1: Reduce Risk

Set noindex for:

- Login, registration, password reset, and profile pages
- Empty or thin hub/archive pages
- Non-core personal review/travel/entertainment posts
- Experimental or shortcode-only utility pages
- Search and low-value dynamic surfaces

Do not delete these pages unless the user explicitly asks. Hide them from AdSense review first.

### Phase 2: Focus Navigation

Replace the large menu with a small review-friendly menu:

- 홈
- 도구 모음
- 주식 분석
- 부동산
- 생활 데이터
- 개발 노트
- 소개
- 문의

The goal is not to expose every page. The goal is to make the site understandable within seconds.

### Phase 3: Strengthen Core Pages

Prioritize these pages for indexing and internal links:

- Home
- Tool hub / sitemap page
- Stock analysis dashboard
- Real estate dashboard
- Apartment transaction lookup
- Rent transaction lookup
- Air quality
- Pharmacy
- Hospital
- Business registration lookup
- Salary calculator
- Loan calculator
- Public-data API development articles
- About
- Contact
- Privacy policy
- Terms

### Phase 4: Improve Thin Tool Pages

Only keep a tool page indexable when it includes:

- What the tool does
- Who should use it
- How to use it
- Data source
- Example result
- Limitations
- FAQ

Until then, noindex is safer than publishing thin pages.

### Phase 5: Re-Submit

Before AdSense resubmission:

1. Confirm homepage returns `200`.
2. Confirm `/robots.txt` allows the main pages.
3. Confirm `ads.txt` contains the correct publisher ID.
4. Confirm noindex pages are removed from Yoast sitemap.
5. Confirm primary pages show `index, follow`.
6. Submit sitemap in Google Search Console.
7. Use URL Inspection for the homepage, tool hub, and top 5 tool pages.
8. Request AdSense review only after the cleaned sitemap is live.

## Content Rules Until Approval

Do:

- Improve existing tool pages.
- Publish narrow, data-backed case studies.
- Link every analysis post to a relevant tool.
- Use actual tool outputs and public-data examples.

Do not:

- Publish generic AI-written articles.
- Add unrelated reviews or travel posts.
- Add more categories.
- Add more menu items.
- Add ad-heavy layouts before approval.

## Success Criteria

The site is ready for another AdSense review when:

- The indexed sitemap contains mostly useful tool/content pages.
- Menus are simple and coherent.
- No account pages are indexable.
- The site identity is consistent as "날꿀닷컴".
- Core pages have enough explanatory publisher content.
- The stock analysis dashboard remains intact.

