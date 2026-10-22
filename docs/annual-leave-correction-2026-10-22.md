# Annual-leave calculator539 correction — 2026-10-22

User requested commit then next work. Previous retirement correction committed as `e6ef456100` (`Correct retirement wage reference and supported scope`) after164 calculator/35 deployed-content checks, staged whitespace and secret scan. Existing auth/discovery user edits excluded. This following annual-leave work is deployed but not committed; no push or Google submission.

## Actual defects

- Public page539 repeated the deleted rule that first-year used days reduce the new15-day grant; omitted employer/hours/attendance conditions; treated a date-only calculation as actual available leave and gave overbroad use-promotion/payroll advice. It used a duplicateH1 and had no Yoast description.
- Ignored legacy `annual-leave-calc.js` assumed every elapsed monthly interval was fully attended, accepted negative usage, truncated fractional usage with parseInt, clamped overuse silently to0, gave no explicit reference date or current-grant usage scope, and retained old results after edits/errors. Its independent annual formula itself did not subtract first-year usage; the page's deduction claim contradicted both current rules and what that code actually did.
- Isolated VM at2026-06-01/admission2026-01-01: used`-2` produced5 granted/7 remaining; used`2.9` produced3 remaining rather than2.1, assuming all5 monthly periods were actually fully attended. No fixture data entered WordPress or real user records.

## Scoped correction

- Tracked MU `annual-leave-calculator.php`2.0.0 and `assets/annual-leave-calculator.js` override only `nalkkul_annual_leave` at plugins_loaded/30. Ignored legacy plugin/core and protected dashboard693 remain untouched; salary/loan/retirement overrides remain intact. Page539-only no-store.
- Explicit as-of date (default actual KST server date), UTC calendar anniversaries rather than365-day approximations, current grant period and prior earning year. First year uses a **user-confirmed** whole count of fully attended completed monthly periods, max11; annual branch requires prior-year80% confirmation and computes min(15+floor((completedYears−1)/2),25). It is not a lifetime cumulative-grant or HR ledger.
- Scope confirmations: employer5+; ordinary full-time40h/week8h/day; hire-date method, continuous service and employment on as-of date. Part-time/variable hours, fiscal-year allocation, termination settlement and disputed continuity require separate treatment. Less-than80% is not falsely returned as0; monthly-entitlement calculation for that branch remains unsupported.
- First-year29–31 admission-day boundaries and Feb29 admission are intentionally refused rather than guessed. Reference dates2022–2100 are tool limits, not statutory limits. Annual-only periods for non-Feb month-end admissions are supported. Future-date scenarios cannot guarantee future law, employment or grant.
- Usage applies only to the displayed current grant, not all past usage or first-year days again. Hundredth-day integer arithmetic, strict whole inputs (including explicit0), negatives/overuse/errors rejected. It does not calculate actual available carryover/expiry exceptions/additional days/advance leave/promotion validity/compensation. Statutory25-day formula cap is not asserted as a prohibition on more favorable contractual leave.
- Editing either date clears dependent attendance/count/usage evidence, not only the old result. All edits/errors/reset invalidate old output; conditional controls synchronized. Accessible feedback, mobile controls, initial-disabled nameless form, noscript/missing-asset guidance, no calculator input network/storage. No public reviewer-only content or indexing changes.
- Versioned body `content/pages/539-annual-leave-calculator.php` explains actual controls and three hypothetical examples, removes blanket tax209h/wage-category/compensation claims, and distinguishes use rights from settlement. No invented operator employment experience or human editorial approval.

## Primary evidence and limits

- [Current Article60](https://law.go.kr/lsLinkCommonInfo.do?chrClsCd=010202&lsJoLnkSeq=1025589733), rendered version effective2026-10-08: monthly/annual conditions, deleted paragraph3, long-service formula, deemed attendance and use period. First-year use-period rule is not generalized into a finding that all unpaid compensation rights expired.
- [MOLEG2018 reform explanation](https://www.moleg.go.kr/board.es?act=view&bid=0048&list_no=84997&mid=a10501000000): deletion of the first-year use deduction. Historical reform explanation, not a substitute for current statute.
- [MOEL2021-12-16 changed interpretation](https://www.moel.go.kr/news/enews/report/enewsView.do?bbs_id=12&news_seq=13052&pageIndex=1&searchField=3&searchText=): employment must persist on the day following completed earning service. Search also surfaced official2019/early2021 material predating this change; not used as current termination guidance.
- [MOEL1350 conditions](https://1350.moel.go.kr/rtmview.do?id=1000012468) and [monthly following-day examples](https://1350.moel.go.kr/rtmview.do?id=1000320464): employer/hours, occurrence timing and conditional attendance. These are advisory responses to particular facts, not binding judgments for our users.

The tool does not infer legal attendance from medical/parental leave or reduced hours; verified attendance inputs must account for Article60(6). No assertion that all2026 labor law, employers' policies or individual entitlements have been audited. Publisher/independent labor-payroll review is pending.

## Deployment and checks

- Private full SQL +539WXR before writes under ignored `wp-content/ai-backups/`,600. Guarded CLI deploy checks original hash/publish/noindex, stores exact reviewed body, updates description and targeted Yoast indexable/cache only. Title/URL/publish/noindex retained. Public SQL403; source/deploy/three test endpoints404.
- Pure calculator189 assertions, including132 independent Python calendar/grant comparisons around anniversaries and annual step/cap boundaries; monthly next-day/exact-one-year/leap/strict-input cases separately. Same suite passed in New York and Seoul timezones.
- Deployed content37 checks: exact body, metadata, shortcode/asset isolation, KST default, safe form, relevant disclaimers, existing internal targets and protected693 hash.
- Browser61 checks at390/1440: confirmed monthly versus elapsed count,2.5/3.71/12.5 references,16/25-day grants, gates, dependent evidence reset, invalid/overuse/month-end paths, mobile overflow, JS exceptions, disabled-JS/missing asset and no calculator inputPOST. Ads/analytics/RUM blocked. Hypothetical values only; no advertising or payroll action.
- All previous PHP/content suites plus annual37 passed:653 assertions; salary/loan/retirement/annual pure calculation suites642 separately. PHP lint, JS syntax and scoped whitespace checks passed.
- Ordinary/bypass HTTP200/new widget/noindex-follow/no-store; old widget/deleted-rule copy absent. Sitemap unchanged14pages+7posts;539 excluded. Dashboard693 body hash unchanged.

Next: publisher review and real-user tasks remain separate; next technical candidate is medicine tool683's actual source/response/health-claim scope. Current AdSense review date/restrictions and normal indexing-crawler evidence remain unverified here. Readiness **changes required**, no new GSC live/indexing request, sitemap or AdSense submission.
