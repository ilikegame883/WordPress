# Home-buying780 diagnosis — 2026-10-23 KST

## Scope and disposition

Subsequent status: diagnosis committed4a69cedf10, then780 corrected; [correction scope, acceptance and remaining URI-cache issue](home-buying-correction-2026-10-23.md). The evidence below is **historical before-change**, not current defects. Old live probes are archived in4a69cedf10, retired from acceptance; tests/home-buying-browser.php checks the corrected public permalink.

Owner requested commit then next. Committed the completed car782 correction as **6018b8d8c0** (`Correct car ownership cost inputs and annual comparisons`), with only12 scoped files, after fresh4726 math/79 deployed-content checks,18 historical diagnostic observations/three controls, seven PHP lints, JS syntax, staged whitespace and secrets checks. Existing auth/discovery edits excluded; no push.

Next bounded work was a **read-only diagnosis** of780, not another blind rewrite, index request or tax certification. Added `tests/home-buying-audit.php` and this evidence/repair plan; production simulator, database, visibility, metadata and other pages remain unchanged. New audit/docs are **uncommitted**. Readiness remains **changes required**. These defects are demonstrated product problems, not proof of Google's exact rejection/index-exclusion reason.

- WordPress780: `내집마련 종합 시뮬레이터`, published, noindex1, modified GMT2026-04-14 02:08:58. Body SHA256 `14e15738e445f105b895fd09a299976bf5e23b3f16fc798bcae2133a179fbcf6`.
- Source `wp-content/mu-plugins/home-buying-sim.php`1.0.0; SHA256 `7eb289538df10137e7e8844d5a0d3d83b0a4295ddb87cf7ccd8139310522dc47`, same as pinned6018b8d8c0. Only780 currently embeds `[nalkkul_home_buying]` among posts/pages. Prior inventory confirmed registration only, not correctness. No previous functional correction found; source last changed in a266a97ef0.
- Noindex does not make this public calculator private or exclude it from AdSense review. Keep its existing search disposition during repair; do not enable indexing as a substitute for accuracy. Shared780 schema entry is behind the existing noindex guard, not emitted; recheck if disposition changes.

## Reproduced defects and completion criteria

### 1. Incorrect tax branching and ignored property type

The actual current script reproduces:

- Nonregulated ordinary two-home purchase at6.6억: main tax1320만원 from a flat2%; the ordinary graduated curve gives1.4%/924만원 under the stated no-exception condition. The one-home branch already has the curve, so this is an inconsistent branch, not a reason to replace every rate.
- Ordinary one-home10억/100㎡: rural tax600만원 from20% of acquisition tax. The ordinary table's0.2%-of-price reference is200만원; the bases differ.
- Regulated two-home5억/100㎡ under its8% main-tax branch: education400/rural800만원. The corresponding conditional table references are200/300만원 (0.4%/0.6% of price), not10%/20% of main tax.
- Nonregulated `3주택 이상` has only8%, cannot distinguish the fourth-home12% case. Whether the count includes the purchase is not clearly explained.
- `hbs-type` appears only in markup. Selecting an officetel changes no tax or brokerage result. At5억 it still shows apartment main tax500만원 and housing maximum brokerage200만원. Seoul's distinct qualifying-officetel brokerage ceiling is0.5%, not the ordinary dwelling0.4%; actual negotiated charges are separate. Do not pretend all officetels qualify from area alone.

**Completion:** explicitly define supported transaction/date/jurisdiction/property/house-count/exemption conditions; verify the correct tax bases, rounding, bracket boundaries and exclusions against current primary law before automatic assessment. Resolve special/non-supported conditions explicitly or accept clearly labeled confirmed tax amounts, not a guessed residential rate. Distinguish brokerage legal maximum from negotiated fee, applicable VAT and excluded costs; do not silently remove existing tasks in a replacement. Back up before any guarded780 body/metadata update. ETAX comparisons here are not a complete current-law or taxpayer-eligibility audit.

### 2. Wrong and incomplete subscription scores

All three maximum selectors produce **81/84**: homelessness30 (should32 for the conditional15+ band), savings16 (should17), dependents35. One-year homelessness/savings give2/2 rather than4/3. Under6months/6–12months savings give0/1 rather than1/2. Only savings15 selected with two unknown categories produces16 as though it were a complete total. The spouse-savings addition/combined17-point cap is neither supported nor scoped out. No age/ownership/family eligibility determination is implemented; arbitrary `높음`/`매우 높음` thresholds and60/70-point competitive claims are not verified predictions.

**Completion:** reproduce every ordinary score band and maximum, distinguish unknown from0 and non-eligibility, support the current spouse provision or state a verified narrower scope, explain that self-entered periods/dependents do not establish legal eligibility. Remove unsupported competition grades/probability suggestions. Verify ordinary and exception conditions against the actual applicable announcement/rules, separately from arithmetic acceptance.

### 3. Missing funding ledger, permissive inputs and misleading units

- Negative cash−100만원 is accepted: a5억 purchase becomes50100만원 loan. Blank cash silently becomes0; cash above price is clamped with no remaining-cash ledger. Zero/blank area silently becomes84; negative area yields `비과세`.
- Five억 price andfive억 cash give zero loan and `대출 없음`, but750만원 incidental expenses are not reconciled to available cash. `totalUpfront` is calculated but never used. Loan is only price−cash, not an approved LTV/DTI/DSR limit or sufficient financing for all costs.
- A30-year3.5%100만원 loan's roughly4490-won payment displays **0만원**. Each principal/interest/payment field is independently rounded to만원: the ordinary3억 loan's second row shows135 payment but47 principal+87 interest=134. A100만원 housing-transaction brokerage maximum6000원 becomes10000원, exceeding its own0.6% calculation. Fictitious small examples demonstrate precision, not market pricing.
- The headline `총 필요자금 (매매가 + 부대비용)` actually includes the full future interest; immediate acquisition funding and lifetime cost are not separated. The code has all three repayment modes and a full monthly schedule; these are real features to preserve, not mark nonexistent.

**Completion:** strict whole amounts/real bounds/units, explicit unknown vs0, no negative inputs or silent substitutes, clear financing assumptions and funding shortfall/surplus. Separate upfront resources/expenses from future interest/repayments; count principal once. Preserve three repayment methods, final bullet principal, full schedule, zero-rate/no-loan paths and defensible rounding/conservation. Use independent schedule/ledger references; reject unsupported conditions rather than present approval or affordability advice.

### 4. Stale results, keyboard barriers and unimplemented promises

Editing price/cash updates the loan field but retains the prior visible totals. Clearing price then calculating alerts while the preceding results remain. House-count/repayment radios and regulated checkbox use `display:none`, removing native keyboard focus. Ordinary inputs/selects have no associated labels; the collapse lacks expanded state. Without JavaScript the button remains enabled with no explicit calculator fallback message. No horizontal page overflow or page JavaScript errors was observed at390/1440 in the tested flows; do not invent such defects.

The WordPress body promises monthly savings, time to target, jeonse-based planning and LTV/DTI-based eligible loan amounts. These controls/engines do not exist in this implementation. Generic FAQ regulation/relief/competition statements lack an applicable-date/source/scope review. Do not expand into a speculative credit-underwriting engine simply to match the old copy.

**Completion:** clear results on every relevant edit/invalid action, accessible native labels/controls/errors/disclosures, reset and JS-failure behavior. Align public body, description and examples with the supported calculator; remove false capabilities or deliberately build separately verified functionality. Public examples must be reproducible and labeled hypothetical; publisher/independent financial review and real-user completion remain separate open tasks.

## Primary references and limits

Read2026-10-23; paraphrased narrow comparisons, no personal transaction/quotation/advice. No taxpayer records, dates, identity or approval was submitted to these services.

- [Seoul ETAX acquisition-tax table](https://etax.seoul.go.kr/taxpay/AcqutaxCalcAction.view?gl_gubun=g&gnb_id=0610&lnb_id=0610), especially ordinary curve, rural/education bases and3-vs4-home distinctions. This official calculator itself warns special conditions affect assessed liability. Direct Law11/13-2/151 wrapper fetches did not expose the substantive articles; full law/decree/exemption/effective-date validation is still required for the repair, not falsely recorded as completed.
- [Seoul real-estate brokerage table](https://land.seoul.go.kr/land/broker/brokerageCommission.do): separate dwelling/officetel categories and negotiated maximums. This is a jurisdiction-specific reference, not nationwide ordinance certification or a complete VAT/rounding opinion.
- [Current Housing Supply Rules](https://law.go.kr/LSW/lsInfoP.do?ancYnChk=0&lsId=008243), effective2026-06-15, and its [official Appendix1 PDF](https://www.law.go.kr/LSW/flDownload.do?flSeq=164922725), revised2024-12-18: band tables and spouse addition/cap. The linked wrapper initially exposed no body; resolved its current286965/18191615 viewer to the actual three-page PDF rather than using an old search-result appendix as current. Not a full eligibility/procedure review of the rules. PDF screenshot fetches were attempted, with one timeout; extracted tables and current document identity were readable.

## Checks and preserved state

- `php tests/home-buying-audit.php`: **26 pinned diagnostic observations +6 narrow arithmetic controls**; not26 correctness passes. No rewritten production formula/mocked public result used. It extracts and runs the actual inline script from6018b8d8c0 in a small local DOM harness.
- Optional available-Playwright invocation: **46 current public browser observations**, real390/1440/JS-off, ordinary GET at390 and query GET at1440. Includes three repayment methods, actual360 rows/final bullet principal, wrong tax/score, invalid/blank/stale conditions and keyboard/no-JS evidence. Counts include positive controls and repeated viewport checks, not46 distinct bugs or real users. Hypothetical inputs only; no API fixtures, input POST/API transmission or ad interaction observed; ads/analytics/RUM blocked. Initial hidden-radio `.check()` probe could not interact with the display-none element; changed the harness to click its actual visible label, not production DOM/CSS or a forced result. Final run completed successfully.
- Ordinary and query encoded page GET200, noindex-follow, no canonical, oneH1/current widget; lower/uppercase encoded variants checked. Not an indexable-self-canonical claim or Google crawl. Page sitemap14/post sitemap7,780 absent/693 present. CLI-test URL404; direct plugin URL200/empty (ABSPATH guard exits), not404 or evidence of source disclosure. No sitemap, indexing, live Google inspection or AdSense request.
- PHP lint of source/test passed. Protected693 and corrected777/778/779/781/782/784 body hashes remain unchanged;780 body/hash/modified/noindex unchanged. Auth/discovery remain30/0 and5/1 diff lines, respectively. No database/visibility/cache/server/config/key/auth edit, backup needed for this read-only diagnosis, push or agents.
- Five scoped follow-up audit/doc files passed staged whitespace and secrets checks, then were unstaged without a second commit; unrelated files never staged. Final read-only WP check verified all eight recorded bodies plus780 publish/modified/noindex; ordinary/query direct plugin bodies were both0 bytes.

## Next bounded task

Repair780 against the above contract, preserving useful purchase-cost/financing/monthly-schedule and conditional score tasks. First settle explicit automatic-tax/exception boundaries with current primary law; do not silently reduce it to a price-minus-cash form, infer current legal eligibility from a selector, or re-enable indexing. Add independent reference schedules plus current UI/content checks, back up before guarded publication, and retire these before-change browser expectations when the correction is deployed. The pinned historical diagnosis can remain as historical evidence only.
