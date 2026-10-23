# AdSense Readiness Checklist

This checklist tracks AdSense preparation separately from `docs/ai-context.md` so the AI handoff file stays short.

## 2026-10-21 Current Decision Rules

The current rules below and `AGENTS.md` supersede historical indexing prerequisites and expired July/August waiting dates later in this file. Historical checked boxes describe past work, not proof of present readiness. See [the dated diagnosis](adsense-strategy-2026-10-21.md) for observed defects and completion criteria.

- [x] Owner reports the current rejection is `가치가 별로 없는 콘텐츠` on 2026-10-21. This is owner-reported evidence, not an authenticated account read.
- [ ] Obtain the review date and account/site restrictions; local Site Kit status may be stale.
- [x] Recheck basic search signals: all 21 current sitemap URLs return 200, index/follow, and self canonical; robots.txt, ads.txt, and ownership meta are present.
- [x] Read the supplied GSC screenshots: All known pages, report updated 2026-10-12, 46 crawled-not-indexed + 3 redirects + 3 not found + 2 noindex = 54 excluded, 1 indexed. Validation passed is not index inclusion.
- [x] Read the supplied `/air-quality/` URL Inspection: last crawl 2026-06-08 14:03:17, smartphone, fetch successful, crawl/index allowed, self canonical selected by Google. It predates July changes and is not a live-test result. Live page sitemap contains the URL despite inspection's missing sitemap association; `/blog/` is only a referring page.
- [x] Owner relayed browser Codex live inspection on 2026-10-21 around 18:12-18:13 KST: HTTP 200, crawl/index allowed, resources loaded, actual tool data rendered. This confirms that manual inspection's current access/rendering, not index inclusion or a normal indexing recrawl; do not ask for the same live test again.
- [ ] Track normal indexing-crawler/Crawl Stats evidence and the indexed URL. The configured MCP connection closed during initialization and local access logs were unreadable; do not confuse the completed manual live test with indexing progress.
- [x] Correct the flagship freshness/cache-warning mismatch (2026-10-21 implementation): ordinary/query-bypass/AJAX now consistently label saved 10:00 data as stale; KST timestamps, measurement-age checks, scoped no-store HTML, five-minute failure backoff, and failed-switch result preservation verified. Isolated PHP regression suite: 42 assertions; mobile/desktop browser flows passed.
- [x] Verify actual collection recovery on 2026-10-22, not just a mock: the existing production function (eight-second timeout/500-row request) collected Seoul 40/40 rows with 10:00 measurements at 11:03:12 KST, advancing the stored 06:00 snapshot; Incheon 43 rows followed at 11:03:56. Ordinary Seoul HTML/AJAX and mobile rendering show the current data without API-failure warnings. No code/key/configuration changes were needed. One earlier identical-condition native request still timed out; intermittent failure cause is not established.
- [x] Owner relayed browser Codex portal evidence on 2026-10-22: development account approved, valid 2026-03-26 through 2028-03-26, 500 requests per detailed function per day, no expired/stopped application; one Seoul preview succeeded with HTTP 200/API 00 and reported 10:00 data. Account screens were not independently accessed here; today's cumulative use, preview execution location, and direct key comparison remain unknown. Do not repeat the same portal check or rotate keys without new evidence.
- [ ] Verify a later natural cache-expiry refresh continues to advance measurement times; one successful observation is not proof that the intermittent failure is permanently resolved. Incheon's fresh response includes one unknown station time and retains a distinct freshness warning, not a connection-failure warning.
- [x] Narrow the API failure after commit `8724ffc609`: on October 21 native cURL reached TLS in ~0.021s but received no first byte in 25s; the same key's pharmacy service returned 200/code 00 in ~0.35s; AirKorea forecast also timed out. See [the diagnostic and October 22 recovery evidence](air-quality-api-diagnosis-2026-10-21.md). Historical account uncertainty is updated by the owner report above; do not rotate keys or change infrastructure speculatively.
- [x] Inventory and first-pass classification of all 112 published posts/pages, including 91 explicitly noindexed objects (2026-10-22). Live ordinary URLs: 111 HTTP 200 and one expected profile-to-login 302; all 21 indexable entries agree with live canonical/sitemap. See [the full inventory](public-content-inventory-2026-10-22.md). This does not certify all tools or factual claims.
- [ ] Complete functional/factual review and individual disposition of remaining public content. Noindex is not unpublishing or a guarantee of AdSense-review exclusion; do not treat the inventory as site-wide approval readiness.
- [x] Apply individual dispositions to eight confirmed broken tools on 2026-10-22: restore existing 669/673 implementations with accurate scope/source copy and noindex retained; preserve 564/565/566/679/681/687 as drafts for specific missing-implementation/source/result-integrity defects. Article 1092's one retired-tool link now points to the official provider; no experience-story rewrite. See [the recovery record](eight-tool-recovery-2026-10-22.md). Current DB: 106 public objects/85 noindex, zero unregistered project shortcodes in published bodies; sitemap remains 21 URLs.
- [x] Verify ordinary URLs after eight-tool recovery (2026-10-22 follow-up): restored 669/673 return 200 with working UI and no leaked shortcode; six drafts return 404. Explicitly pruned encoded-case/decoded WP Super Cache variants for the three Korean paths; draft hooks/rebuild helpers alone were insufficient. No Nginx configuration/global-cache change.
- [x] Correct page 783's unverified regional statistics by removing fixed region values/rankings/household multipliers entirely and retaining a manual A/B budget comparison, with missing/invalid/decimal/zero/edit/reset/privacy-safe form behavior. Title/body/SEO match the new scope; existing URL and noindex preserved. See [budget/trends correction](budget-trends-correction-2026-10-22.md).
- [x] Correct page 652 and widget's single-source/ranking/time claims: Google Korean RSS snapshot, actual KST collection time separate from item time, v2 cache/backups, legacy unknown times, failure warnings/backoff, scoped no-store and safe article links. Actual 10-item collection observed at 14:03:49 KST. New PHP checks 70 + existing 209 = 279 passed; extra parser/browser cases recorded separately.
- [x] Confirm page 783's final JS-disabled form guards/no-store on its ordinary WordPress permalink: no named amount fields and initial disabled submit verified, as on bypass. A Unicode/uppercase-encoded variant still had the older FastCGI response at the time checked; no forced Nginx purge was performed. This limited variant lag is not a reason to restart tool/GSC checks.
- [x] Correct/publish post 739 against deployed code and actual settings (2026-10-22): whitespace parser, local result counts/name grouping, one-hour live caches versus fallback default, sessionStorage history, optional fields/nonce/rate limits, source timing and unverified experience claims. Original title/slug/indexing preserved. Actual two-name company queries and one public corporate-number status query recorded; no personal-name/date authenticity query. See [correction and known remaining backend limits](post-739-correction-2026-10-22.md). New 42 article + 16 isolated contract checks passed; total PHP assertions now 337.
- [x] Fix diagnosed company/business backend weaknesses (2026-10-22): provider success/schema/identifier/count validation, errors not cached, neutral distinct 02/unknown authenticity states, real calendar/type/whole-input checks, safe upstream errors, supported required fields only, receipt/count labels and recent-history clearing. Align 665/667/739 and privacy 297; preserve title/URL/indexing and protected 693. See [implementation/evidence/limits](company-business-hardening-2026-10-22.md). Contract 164 + deployed content 30; all PHP regressions 515, browser checks 36 passed. Authenticity used isolated fixtures only, never guessed personal inputs upstream.
- [x] Recheck article739's ordinary URL (2026-10-22 next session): HTTP200/new provider-check explanation/old eight-digit-only statement absent. Natural FastCGI expiry reflected the deployed content; no global/server change or Google test needed.
- [x] Correct salary calculator413 (2026-10-22): replaced obsolete pseudo-table/rates with local official NTS rows, period-specific child/pension rules, supported monthly tax/high-wage formulas, projection/manual insurance, small-tax treatment, strict input/result lifecycle and privacy-safe JS-disabled guards. Updated only page413 body/description, kept publish/title/URL/noindex; other legacy calculators/protected693 untouched. See [sources, model assumptions and test record](salary-correction-2026-10-22.md). JS84 + PHP33 new checks, all PHP548, final browser47 passed; source-wide table/boundary comparisons separately recorded.
- [ ] Publisher/independent payroll review of salary413's text, insurance-base assumptions and projection rounding. Automated official-example comparison is not a human tax/payroll certification. Salary work committed as `4dd0eef045`.
- [x] Correct loan414 repayment/zero-rate/input/rounding paths (2026-10-22): strict whole input/unit checks, exact-rational annuity rounding, integer monthly rows/summary consistency, three-method comparison and final bullet principal, truthful model/source/limitations copy instead of unsupported DSR/fee assertions. Title/URL/publish/noindex retained, protected693 unchanged. See [scope/evidence/model](loan-correction-2026-10-22.md). LoanJS205/content33/browser54 passed; all PHP581 and calculator JS289. Ordinary/bypass current200/no-store, sitemap14+7 unchanged.
- [ ] Publisher review of loan414's model/rounding/limits; actual contract-level lender verification and real-user tasks remain separate.
- [x] Correct retirement415 (2026-10-22): actual calendar period/service days instead of90-day assumption, actual wage totals/apportioned additions, ordinary-wage comparison/unknown warning, scope/input gates, exact-rational rounding and safe result lifecycle. Preserve title/URL/publish/noindex/protected693; backup before guarded page/SEO/cache update. See [sources and supported limits](retirement-correction-2026-10-22.md). New164 calculation/content35/browser51 checks passed; total PHP616/calculator JS453. Ordinary/bypass current200/no-store; sitemap14+7 unchanged. Month-end correspondence/excluded-period cases intentionally require official/manual review rather than invented precision.
- [ ] Publisher/independent labor-payroll review of retirement415 wage categories, date/scope boundaries and legal wording; automated/source comparison is not legal certification. Retirement work committed as `e6ef456100` after staged whitespace/secret checks.
- [x] Correct annual-leave539 (2026-10-22): deleted first-year deduction wording removed; as-of/current grant/earning periods, confirmed monthly count or80% annual branch, employer/hours/method gates, decimal use/overuse checks, dependent evidence reset and safe unsupported-scope handling. Private backup/guarded body+SEO/cache update; title/URL/publish/noindex/protected693 retained. See [sources, evidence and supported limits](annual-leave-correction-2026-10-22.md). Annual189/content37/browser61 passed; regressions PHP653/calculator JS642; ordinary/bypass current200/no-store and sitemap14+7 unchanged. Follow-up deployed but not yet committed.
- [ ] Publisher/independent labor-payroll review of annual539 conditions, deemed-attendance input guidance and current-grant versus actual available/compensable leave. No automated legal certification. Annual work committed as `86c4fe3912` after staged whitespace/secret checks.
- [x] Correct diagnosed medicine683 claims and error integrity (2026-10-22): official e약은요 subset rather than OTC/ETC classification, HTTPS, validated provider envelope/rows/counts/IDs, source dates/receipt timestamps, v2 success cache, accessible warning/disclosure/pagination and cancellation, safe AJAX/asset failure flow. Private backup/guarded683+one297 disclosure/SEO/cache; title/URL/indexing/protected693 unchanged. See [implementation, earlier failure and subsequent recovery](medicine-correction-2026-10-22.md). Contract122/content35; PHP810/calculator JS642. Original browser49 used success/empty/pagination mocks with live lookups unavailable. Committed as `12163ad0a6` after staged whitespace/secret checks; later recovery recorded below.
- [x] Verify medicine's point-in-time live recovery (2026-10-22 23:23–23:25KST): unchanged fetch returned7/7 products; second name returned first/second pages each8/49rows with disjoint IDs, and true nonexistent query returned0/0. Full browser51 now passes with actual/cache product results on390/1440; extra real mobile flow10 verifies actual pagination/IDs/dates/cache/empty status with no mocks. No key/timeout/TLS/config change; natural recovery is not evidence of a root-cause fix.
- [ ] Sustained medicine availability and medical publisher review/real-user task completion remain pending. Earlier12/15s cURL28 cause unknown; check a later natural cache refresh when needed, not repeated forced queries. No claim of full medical review or AdSense readiness. Recovery observation notes committed as `97b881d000` after staged whitespace/secret checks; no repeated Google tests.
- [x] Correct nutrition658 source/units/failure paths (2026-10-22): old endpoint service error and unsourced builtin/missing=>0 fallback removed; current official HTTPS03, validated success/cache/provenance/pagination, explicit raw basis/missing values and same-unit exact intake conversion, unknown-propagating totals, no personal daily recommendations. Private backup/guarded658+one297 disclosure/SEO/cache; title/URL/publish/noindex/protected693 preserved. See [sources, actual queries and test boundaries](nutrition-correction-2026-10-22.md). Contract78/content37/math159 (120 independent cases), browser82 plus actual-only mobile8 pass; all PHP925/calculator-math801. Sitemap14+7 unchanged. Deployed follow-up uncommitted.
- [ ] Publisher nutrition review of source/basis/missing-data wording and selected-list limits; actual real-user task and sustained API availability remain unverified. Automated/source comparisons do not certify medical usefulness or AdSense readiness. Nutrition correction committed as `0ccbfdc857` after staged whitespace/secrets and78/159/37 checks; supersedes preceding uncommitted note. No indexing request.
- [x] Diagnose year-end-tax777 (2026-10-22): actual inline-script VM reproduces11 defects (not11 correctness passes), real public mobile visible-step flow independently confirms explicit0 withholding/premiums overwritten. Official NTS comparisons include child/transit amounts, earned-credit limits and pension national/local separation. See [diagnosis, source limits and implementation choices](year-end-tax-audit-2026-10-22.md). No production/DB/visibility change;777/693 unchanged. Back-to-edit is not falsely classified as a clear/reset tax defect.
- [x] Owner chose2025 salary/spending simulator restoration on2026-10-23; did not authorize statement-subtraction replacement. Implemented supported general-income model, actual withholding/0, caps/2025 rates, account/person separation, proper medical threshold and full standard/itemized election comparison. [Correction, official guide/errata and scope limits](year-end-tax-correction-2026-10-23.md). Calculation164/content57/browser54 and existing regressions pass; title/URL/publish/noindex/protected693 preserved, no Google requests. Source/tests/scripts404/SQL403; sitemap14+7. Deployed but uncommitted.
- [x] Final actual ordinary GET verification for777:200/EXPIRED/new body+asset/no-store/oneH1/old estimation promise absent after natural FastCGI expiry. EarlierHEAD MISS was not counted as GET proof. No global/server configuration change. Owner subsequently requested commit after validation.
- [ ] Publisher/independent tax review of777 eligibility/elections/rounding and explicit omitted regimes, plus actual user task. Supported model is not complete2025-law certification or a guaranteed refund; noindex is not AdSense-review exclusion. Do not resubmit AdSense or request indexing for777 on these tests.
- [x] Commit777 restoration as `1b11fd213b` after ordinary GET cache expiry confirmed and staged whitespace/secrets checks (2026-10-23). No push. Supersedes earlier deployed/uncommitted note.
- [x] Next scoped778 diagnosis: parser silently changes negative/decimal/exponent amounts, unsafe integers, contradictory holding/residence yields full exemption, month/fraction ranges unchecked, edited result stays visible; dates/household/annual share deduction evidence absent. See [dated audit, reproduction and primary-source boundaries](capital-gains-audit-2026-10-23.md). Diagnostic test is not correctness acceptance;778 production content/code/indexing unchanged, protected693 intact.
- [x] Commit778 diagnosis as `283ed72880`, then correct verified input/result lifecycle defects and publish a dated conditional model (not legal eligibility automation). Registered housing2023–2026-10-23, externally verified regimes/calendar coherence/high-price/competing rates, annual ordinary foreign-share KRW netting and single shared cap, unsupported scope blocked. Private backups and guarded778 body/description/cache update; title/URL/publish/noindex/777/protected693 retained. [Sources, limits, tests and publication evidence](capital-gains-correction-2026-10-23.md). Calculation279/content47/browser60 passed; regression PHP/content1029 and calculator math1244 including new tests. Ordinary/bypass200/current/no-store/oneH1, source/tests/scripts404/SQL403, sitemap14+7 unchanged. Correction deployed but uncommitted; no Google/AdSense requests.
- [ ] Publisher/independent tax review of778 support/eligibility assumptions, period/rate/deduction/rounding limitations and examples; actual user task still pending. Conditional0 is not legal exemption or no-filing guidance; tests do not establish full current-law accuracy or AdSense readiness.
- [x] Commit778 correction as `fe330c2907` after279 calculation/47 content/syntax/staged whitespace/secrets checks; auth/discovery edits excluded, no push (2026-10-23). Supersedes preceding deployed/uncommitted note.
- [x] Diagnose779 gift/inheritance (2026-10-23): historical actual-handler15 and public mobile/desktop16 diagnostic observations reproduce invalid amount rewriting, cumulative gifts omitted, minor gross/net surcharge threshold, sole-spouse block/spouse cap, undifferentiated funeral/cohab maximum and stale results. [Evidence, explicitly qualified comparisons and official-source limits](gift-inheritance-audit-2026-10-23.md). Not correctness passes;779 code/DB/indexing/visibility unchanged, protected693 intact. Read-only audit source404; no Google/AdSense request.
- [x] Commit779 diagnosis as `8a22283ca0`, then restore both supported gift/inheritance tasks (2026-10-23): dated2026 ordinary scope, cumulative/prior tax cap and age/history gates, gross minor skip threshold, family/spouse/funeral/financial/net-home corrections, exact won/BigInt and safe edit/reset/JS-off. Private backups/original+intermediate guarded779 body/description/cache alignment; identity/publish/noindex/693/777/778 retained. [Evidence, sources, limits and publication](gift-inheritance-correction-2026-10-23.md). Calculation277/content59/browser66 passed, aggregate PHP/content1088/calculator-math1521. Ordinary/bypass200/current/no-store/oneH1, CLI source404/SQL403, sitemap14+7 unchanged. Deployed but uncommitted, no Google/AdSense request.
- [ ] Publisher/independent tax review of779 age/group history/cumulative prior-tax and inheritance family/asset/minimum/cap/deadline assumptions, omitted regimes and rounding; actual user task still pending. Checkboxes do not establish legal facts,0 is not no-filing guidance, and technical tests do not certify all current law or AdSense eligibility.
- [x] Commit779 correction as `614d6631ae` after fresh277 math/59 content/PHP+JS syntax/staged whitespace/secrets checks; auth/discovery edits excluded, no push (2026-10-23). Supersedes preceding uncommitted note.
- [x] Diagnose and correct784 in one pass (2026-10-23): old unsupported HUG/safe/recovery claims, negative/blank priority and stale results reproduced (historical9 +before-change browser8 diagnostic observations, not acceptance). Replaced with explicit collateral/date/source scope, literal registered maximum, user-defined two disposal prices/shared cost, exact BigInt neutral comparison, invalidation/reset/JS-off. Truthful title changed to전세 보증금·선순위 비교; existing URL/publish/noindex/693/779 unchanged. [Evidence, scope, source limits and publication](jeonse-correction-2026-10-23.md). Math996/content57/browser60, regression PHP/content1145 and calculator2517 passed; ordinary/bypass200/current/no-store/oneH1, source404/SQL403, sitemap14+7 unchanged. Backup/guarded title/body/metadata/targeted cache; deployed uncommitted, no Google/AdSense request.
- [ ] Publisher/independent housing/legal review of784 scope, registered-max versus actual claims and neutral scenario wording, plus actual user task. No safety score, actual auction recovery, guarantee issuance, landlord/arrears lookup or current product-rule certification is offered. HUG direct source fetch timed out despite official indexed texts; do not call all outward provider access verified. Technical acceptance is not AdSense readiness.
- [x] Commit784 correction as `57bb7b7132` after fresh996 math/57 content, PHP/JS syntax, staged whitespace/secrets checks; auth/discovery edits excluded, no push (2026-10-23). Supersedes preceding uncommitted note.
- [x] Diagnose compound-investment781 (2026-10-23): pinned actual-JS13 diagnostic observations plus three reference controls; actual390/1440/JS-off19 observations reproduce omitted cash dividends, within-allowance tax, zero-comparison defaults, unchecked/blank values, stale zeroed output and keyboard/fallback defects. [Evidence, source boundaries and repair criteria](compound-invest-audit-2026-10-23.md). Not correctness acceptance;781 production code/body/metadata/visibility/indexing and protected693 unchanged. Ordinary/bypass200/noindex-follow/oneH1, CLI test404, sitemap14+7 unchanged; no Google/AdSense requests. Follow-up diagnosis/docs uncommitted.
- [x] Restore781's technical cash-flow model retaining reinvested/paid dividends, accumulation/yearly/three-scenario features; explicit timing/ranges/zero/reset, cash ledger and separate user tax assumptions instead of unlimited ISA/pension exemption or a blanket final-gain tax. Private backup/guarded publication, independent schedules and current UI acceptance completed below. Publisher/financial review remains separately pending; no automatic higher-rate investment recommendation.
- [x] Commit781 diagnosis as `99812587ce`, then correct the disclosed cash-flow simulator (2026-10-23): paid/reinvested net distributions, cost-basis/terminal allowance distinction, whole-won BigInt and signed loss, literal0 A/B/C, strict values/lifecycle/reset/keyboard/JS guards. Retained accumulation/distributions/yearly/charts/three comparisons; replaced unsupported product-tax eligibility with separately confirmed **user deduction assumptions**, not a legal tax engine. Private backups and guarded781 body/description/targeted cache alignment; title/URL/publish/noindex/693/prior corrections unchanged. [Evidence, explicit assumptions and source limits](compound-invest-correction-2026-10-23.md). Math9808/content72/browser108; selected regression PHP/content1217 and calculator12325 pass. Ordinary/bypass200/current/no-store/oneH1, CLI sources404/SQL403, sitemap14+7 unchanged. Follow-up deployed but uncommitted; no Google/AdSense request. Supersedes preceding implementation-pending item only for technical restoration, not publisher review.
- [ ] Publisher/independent financial-tax review of781 model assumptions, nominal/timing/rounded cash flow, tax-scope exclusions and examples, plus actual user completion. Fixed assumption comparisons are not current-law certification, product advice or approval readiness. Next technical inventory candidate782 requires its own evidence before correction.
- [x] Commit781 correction as `a204e5de0e` after fresh9808 math/72 deployed-content, syntax, staged whitespace/secrets checks; auth/discovery edits excluded, no push (2026-10-23). Supersedes preceding uncommitted note.
- [x] Diagnose car-cost782 (2026-10-23): pinned actual-JS18 observations/three arithmetic controls and real390/1440/JS-off27 observations (not acceptance) reproduce zero-km substitution, invalid/blank free or negative costs, overgrant clamp, stale results, all-type age reduction, hardcoded assumptions and missing promised controls. [Evidence, source boundaries and repair criteria](car-cost-audit-2026-10-23.md). Production code/body/metadata/indexing/visibility and693/781 unchanged; ordinary/bypass200/noindex-follow/twoH1, CLI source404, sitemap14+7 unchanged. Follow-up diagnosis/docs uncommitted; no Google/AdSense requests.
- [ ] Correct782 preserving three-vehicle ownership/fuel/annual-series/crossover tasks, with strict values/lifecycle, explicit upfront/annual/resale assumptions and verified tax/category/date scope or separately confirmed quoted tax inputs. Fix public capability/policy/market claims and distinguish cash outflow/net resale cost and temporary crossovers. Backup before guarded DB publication; independent schedules/current UI acceptance plus separate publisher review required.
- [ ] Publisher review of company/business tool results, article 739 and updated privacy/storage disclosures. Automated/source checks are not human review or legal certification.
- [ ] Publisher final review of corrected post 739. Technical/source checks and limited queries are not evidence of human editorial approval or creditworthiness verification.
- [ ] Publisher review of corrected budget/trends wording and results; automated tests are not evidence of operator editorial review or real-user task completion.
- [x] Correct post 738 against deployed pharmacy/hospital code (2026-10-22): region codes, HTTPS paths, name/type filters, nonce limits, query encoding, pagination and hours/coverage limitations. Replaced unverified personal anecdotes with dated server-query evidence; preserved URL/title/publish/indexing status. Versioned CLI-only source and 41 published-content assertions added. See [the correction log](post-738-correction-2026-10-22.md).
- [ ] Publisher's final review of corrected post 738 and the dated query examples. Automated technical checks are not evidence that the operator personally reviewed the article or confirmed old experience stories.
- [x] Correct rent page 774 and `rent-price.php` on 2026-10-22: removed unrelated unsupported tax/legal/guarantee claims from both body and shortcode, disclosed first-100-row/average/cache limits, pinned result conditions, added explicitly labeled KST response-check time, and validated real calendar months. Existing URL/title/indexing status retained. Isolated suite 39, real two-district queries and mobile/desktop failure/empty/filter checks passed. See [the scoped correction log](rent-price-correction-2026-10-22.md).
- [ ] Publisher's final review of rent-page wording, the distinction between response time and source update time, and sample-limited summaries. This correction does not validate all other housing/finance/medical pages.
- [ ] Verify unsupported open-now/coverage claims and the source/year of tax, legal, and medical statements; keep only task-relevant accurate advice.
- [x] Record first-pass retain/improve/consolidate/private-review candidates for every published post/page; distinguish legitimate account/list pages from broken tools and preserve owner-experience content pending verification. No deletion or visibility change performed.
- [ ] Continue individually justified dispositions for the remaining inventory; first eight have scoped backups, two recoveries/six drafts and completed ordinary-URL checks. `/test.php` remains an empty 200 removal candidate, not a diagnosed backdoor. Next technical review: remaining finance/health calculation formulas, primary sources and failure paths.
- [ ] Verify a complete flagship user task with real users and record actual defects and corrections without fabricated experience or traffic.
- [ ] Consider one review request after documented material fixes and applicable account restrictions are satisfied. Search indexing is supporting acquisition evidence, not a universal AdSense eligibility prerequisite.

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
- [ ] Collect current URL Inspection evidence for the flagship tool and its homepage/hub discovery path; do not turn this into a routine indexing-request queue.
- [ ] Consider at most one indexing request only when substantial corrections and changed diagnostics justify it; omit draft/noindex tools.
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
- [ ] Track main-page search discovery/indexing as an acquisition goal separately from AdSense eligibility.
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
- Historical rule superseded on 2026-10-21: multiple indexed pages are not a universal AdSense eligibility gate. Use the current readiness rules at the top of this file.

## 2026-07-16 Decision Checkpoints

- [x] Use the strongest tool cluster for the next material improvement: the 2026-07-17 pass selected air quality and added original station-range, completeness, CSV, and reproducible-case value.
- Expired historical checkpoint: the planned 2026-07-31 GSC read is not evidence that a read occurred. Obtain a current authenticated report.
- Superseded historical checkpoint: do not use the 2026-08-14 calendar deadline alone to pause the business; assess present crawl, rejection, functionality, and user evidence.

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
