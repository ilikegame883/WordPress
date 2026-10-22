# Year-end tax777 diagnosis — 2026-10-22

Subsequent2026-10-23 owner decision: restore the2025 simulator. The supported model has now been replaced and verified as recorded in [the correction log](year-end-tax-correction-2026-10-23.md). Below describes the prior legacy state, not current failures. The reproducer now loads that historical Git snapshot explicitly. Publisher/tax review and omitted regimes remain separate.

## Status and authority

Nutrition658 was committed as `0ccbfdc857` (`Correct nutrition source units and missing-data handling`) after78 contract/159 math/37 deployed-content checks, JS syntax, staged whitespace and secret checks. Existing auth/discovery user changes were excluded. No push.

Next, inspected page777 and `year-end-tax.php`1.0.0. This pass is diagnosis and a reproducible defect record, **not a tax-engine correction**. No production PHP, page body, metadata, index permission, configuration or database content changed. No Google/AdSense requests or agents. No database export was needed for these read-only checks.

The current tool promises an annual-salary/spending-based refund simulation for2025, not2026. An alternative verified-tax-statement reconciliation would eliminate much eligibility inference but would also remove the existing spending/relief simulation task. Do not silently replace one with the other. Asked the owner to choose restoration of the2025 simulator or a narrower statement-comparison tool; implementation awaits that choice. A disclaimer or noindex does not cure incorrect public tax calculations.

## Reproduced issues

`php tests/year-end-tax-audit.php` extracts and runs the actual legacy inline JavaScript in an isolated Node VM. Its output reproduces11 known defects; it is **not11 passing correctness tests**. Expected statutory references below are limited checks, not complete2025-law certification.

| Condition (hypothetical) | Actual legacy behavior | Needed correction |
| --- | --- | --- |
| Salary50,000,000; prepaid explicitly0 | Replaces prepaid with2,846,625 | Preserve explicit0; require actual withholding or clearly separate an unknown scenario |
| Same salary; all three social-premium entries explicitly0 | Replaces them with4,472,500 | Distinguish blank from0; no invented actual payments |
| Salary1,000,000,000 | Earned-income deduction32,750,000, despite text promising a20,000,000 cap | Enforce verified cap |
| Salary200,000,000; sufficient calculated tax | Earned-income credit500,000 | Applicable limit reference200,000 |
| Salary34,000,000; sufficient calculated tax | Earned-income credit660,000 | Transition reference732,000, not an immediate jump to the minimum |
| Salary40,000,000; ordinary credit-card10,000,000; transit1,000,000 | Transit deduction800,000 | For the stated2025 ordinary transit case,400,000; rebuild consolidated caps too |
| One qualifying child, otherwise sufficient income/tax | Child credit150,000 |2025 reference250,000; age/eligibility validation also needed |
| Salary50,000,000; eligible IRP9,000,000 scenario | Subtracts1,485,000 from national income tax | National reference1,350,000; local tax must not be mixed into this credit |
| Dependents1.5 | Grants2,250,000 personal deduction | Reject fractional people |
| Credit-card spending−1,000 | Produces a result without input rejection | Reject negative or otherwise malformed amounts |
| Basic dependents1 including self; child count1 | Grants child credit without cross-check | Validate eligible count and supported scope, not independent inconsistent counts |

Additional code findings, not an exhaustive legal audit:

- `estimatePrepaidTax()` is an annual tax approximation with a fixed insurance ratio, **not** an actual monthly withholding-table lookup despite the page's claim. Zero actual withholding and missing information are indistinguishable. First-step salary hint includes non-taxable pay, while later guidance excludes it.
- Pension savings and IRP are combined into one9000000 field; account-specific limits are not checked. Housing loan principal/interest and mortgage interest share one40%/4000000 formula. Child education uses a single9000000 cap despite school-level/per-person text. Donation types are grouped under one formula despite distinct regimes. Medical and rent eligibility, standard-credit election and omitted deduction categories need explicit scope/verification rather than broad promises.
- Result shows income tax calculation, not a complete national/local/rural-special-tax payroll reconciliation. Unqualified future tax-saving tips are generated from these incomplete inputs. No return-year selector or reliable supported-scope gates.
- The “다시 계산하기” control returns to editing and retains input. This is **not** a clear button and is not counted as a tax defect. Result markup remains in the source flow, but the real browser hides it after returning to step1.

## Primary sources checked2026-10-22

- [NTS earned-income amount/deduction](https://www.nts.go.kr/nts/cm/cntnts/cntntsView.do?cntntsId=7871&mi=6435): non-taxable exclusion, income bands and20million deduction ceiling. Only the cited model boundaries were compared, not every exceptional status.
- [NTS earned-income, child and pension tax credits](https://www.nts.go.kr/nts/cm/cntnts/cntntsView.do?cntntsId=7875&mi=6439): income-sensitive earned-credit limits;25/55/95만원 child amounts and eligibility; pension national credit15%/12% with separate savings/combined limits. These do not support the site's15/35/65만원 child schedule or16.5%/13.2% subtraction from national tax alone.
- [NTS2025 child-credit amendment](https://taxlaw.nts.go.kr/st/USESTA004P.do?ntstBrkdId=100000000000280411&ntstBscId=100000000000001565&ntstSysClCd=01&ntstTextUqno=0059025): amendment applies to income arising from2025-01-01. Search-rendered official extract was available; direct-open extraction returned no lines. Do not describe the latter as a fully downloaded statute snapshot.
- [NTS consumer/card deductions](https://www.nts.go.kr/nts/cm/cntnts/cntntsView.do?cntntsId=7794&mi=2466): threshold,40% transit/market, basic and combined additional caps, culture/sports2025 timing. The entire calculation must respect category overlap and caps; replacing80 with40 alone is insufficient.
- [NTS special tax credits](https://www.nts.go.kr/nts/cm/cntnts/cntntsView.do?cntntsId=7874&mi=6438): education level/per-person distinctions, medical exclusions and differentiated donation rules. This confirms that independent raw-spending boxes are not enough to infer every eligible benefit.
- [NTS tax base and calculated tax](https://www.nts.go.kr/nts/cm/cntnts/cntntsView.do?cntntsId=7873&mi=6595): progressive tax and total-deduction cap context. A plausible progressive-rate subtotal alone does not validate a final refund.

## Live evidence and limits

- Real public mobile390px browser flow: HTTP200/noindex-follow/oneH1. Filled salary50million and explicit zeros, used the visible next-step buttons, filled three premium zeros, then clicked calculate. Displayed premium deduction−4,472,500 and prepaid2,846,625, independently matching the VM. Fictitious values only; ads/analytics/RUM blocked, no form submission or ad interaction. Initial test attempted to fill hidden step2 inputs and timed out; corrected test followed the visible steps. This was a harness issue, not a site loading failure.
- No user financial records or personal identifiers processed. No API request needed for arithmetic. JS browser-only evaluation does not write WP content. PHPUnit/VM conclusions are not professional tax review or proof of real-user task completion.
- Page777 remains publish/noindex and unchanged body SHA256 `6657794742f3bd77ff2072ba4af20ef9045ca4163cf996e880bf503d1eacb51a`. Protected693 remains `946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5`.

## Completion criteria after owner choice

1. Simulator restoration: retain2025 scope explicitly; remove fictional actual-withholding/premium values; rebuild supported rules, elections, account/type limits and national/local distinction against dated primary sources. Reject unsupported cases before a refund claim. Add independent reference/boundary, invalid/zero, lifecycle, mobile/desktop, JS-off and no-input-transmission tests. Human publisher/tax review remains separate.
2. Statement comparison: owner must approve the reduced task; then verify the current official statement fields, explain what is and is not inferred, preserve explicit zeros and tax-type separation, and remove the unsupported spending-based promises consistently from body/widget/metadata. Do not assume the alternative is already authorized or built.

Readiness remains **changes required**. Do not submit AdSense or request indexing for this noindexed tool to compensate for known calculation faults. Record the choice before publishing a materially different tool.
