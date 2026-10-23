# Capital-gains778 functional/source diagnosis — 2026-10-23 KST

Update: this historical diagnosis was committed as `283ed72880`, then superseded by the [deployed conditional-model correction and verification](capital-gains-correction-2026-10-23.md). Statements below that production was unchanged describe the audit checkpoint, not the later implementation. Run `php tests/capital-gains-audit.php --historical-only` for6 parser observations; the original legacy-browser probe is archived in283ed72880, not run against the new UI. Current acceptance uses the separate capital-gains math/content/browser tests.

## Completed commit and next scope

Committed the supported2025 year-end-tax777 restoration as `1b11fd213b` (`Restore supported 2025 year-end income tax scenarios`) after164 calculation/57 content/54 browser checks, regression PHP982/calculator-math965, PHP lint/JS syntax, staged whitespace and secrets checks. Actual ordinary777 GET now200/EXPIRED/new body+asset/no-store/oneH1; cache-bypass success was not misreported as ordinary success. Auth/discovery user edits excluded. No push or Google/AdSense requests.

Next work audited `capital-gains-tax.php`1.0.0 and page778. **No production778 code/content/indexing/visibility/database change in this follow-up.** It is a reproducible diagnosis, not a repaired tax calculator. No agents or database export required for these read-only checks. The2025 scope chosen for777 is not automatically a scope choice for778 or779.

## Confirmed implementation defects

| Observation | Consequence | Completion check for the fix |
| --- | --- | --- |
| Money parser strips all nondigits: `-1000`→1000, `1.5`→15, `1e6`→16, `1,23`→123, `abc`→0 | Invalid/unknown values silently become different amounts; UI also rewrites a negative500M sale price as positive500M | Strict full-input validation, no silent cleaning; explicit blank/0 distinction and invalid-state output clearing |
| Parser accepts9007199254740993 as9007199254740992 | No safe-integer/input boundary; large money can lose precision | Enforced model limits, integer-safe arithmetic and boundary tests |
| Holding2years/residence10years accepted; result says all exemption conditions satisfied | Contradictory inputs yield an authoritative zero-tax classification | Validate coherent calendar periods and supported eligible conditions before a scenario result |
| Holding month24 accepted despite HTML max11; fractional2.9years becomes2 in calculated details | Native field attributes do not validate the standalone click handler | Reject out-of-range/fractional durations; no parseInt truncation |
| Changing sale500M to600M leaves previous visible output unchanged | The result appears to belong to edited inputs | Immediate invalidation on any dependent input/row/tab condition change |
| No acquisition/disposal/contract dates, household-status/equity/rights/exception validation | A current-region select plus numeric house count cannot establish all exemption/surcharge/transitional conditions | Dated supported scenarios with explicit eligibility/scope evidence; unknown or unimplemented conditions must not get an unconditional tax exemption claim |

Additional source issues requiring the same scoped rebuild, not a handful of replacement rates:

- Page body promises both housing and land; actual asset UI uses only house-count/region fields and housing short-holding rates. No land/building classification. Do not call this a validated land-tax tool.
- The1-house exemption branch requires2years residence regardless of acquisition-region/date; an FAQ acknowledges this simplification, yet results assert that **all** conditions are satisfied. It neither implements every exemption nor merely reports an explicit user-confirmed scenario. Household rights, acquisitions and exceptions are not checked.
- Regulated multi-house cases always exclude long-holding deduction and add20/30percentage points after the short-holding branches, with no sale-date or transition information. Correct handling cannot be deduced from the few existing fields. A fixed-rate text patch would not solve this.
- Automatically deducts2.5M for each run; no same-year previous transactions/remaining shared deduction state. Overseas-stock tab combines only entered rows, without confirming annual total, relevant domestic share gains/losses, residence/taxpayer scope, same-year settlement or KRW conversion method. It calls a loss/zero taxable base “tax-exempt”, conflating a zero arithmetic subtotal with a legal exemption.
- Unsupported generic advice includes changing joint ownership or transaction timing to reduce tax. No personal transaction recommendation is justified by these inputs. Remove such recommendations, not just add another disclaimer.

## Primary sources and time boundaries

- [NTS capital-gains overview](https://www.nts.go.kr/nts/cm/cntnts/cntntsView.do?cntntsId=7707&mi=2227), live-read2026-10-23: household/one-home/holding conditions, high-price scope and acquisition-time regulated-area residency condition. It also describes exemptions/transitions which a simple price/count/formula does not establish. This is not an owner's tax ruling or a complete review of all special cases.
- [NTS March1,2026 release on surcharge suspension](https://s.nts.go.kr/nts/na/ntt/selectNttInfo.do?bbsId=1028&mi=2201&nttSn=1349339): describes May9 ending and contract-dependent4–6month transition conditions. This is dated primary evidence of why dates matter, **not proof every October case follows one rule**, nor verification of all later amendments. The overview also records the earlier suspension period; don't apply historical suspension forever or surcharge every transaction regardless of date.
- [NTS share-tax calculation scope](https://webtv.nts.go.kr/nts/cm/cntnts/cntntsView.do?cntntsId=8800&mi=12274): taxpayer/residence scope, annual gains/losses and shared domestic/foreign share deduction context. A20%/2% arithmetic subtotal does not independently validate that scope.

## Reproduction and safety

- `php tests/capital-gains-audit.php /home/wpadmin/.npm/_npx/9833c18b2d85bc59/node_modules/playwright`: isolates the historical parser from Git1b11fd213b, then drives public mobile390px inputs/buttons. It records observed defects, **not acceptance/correctness passes**. No production mocks, personal records, API submissions or ad interaction; ads/analytics/RUM blocked.
- Initial harness tried to find a calculated duration using visible innerText while the detail was collapsed; corrected to inspect the calculated detail DOM. Another networkidle wait timed out; the required inline calculator is verified after DOMContentLoaded instead of requiring unrelated background traffic to stop. Do not describe these harness issues as diagnosed site loading failures.
- Public page is200/noindex-follow and still accessible; noindex does not remove it from AdSense review. Test source returns404. Page778 body unchanged SHA256 `38d8d34bbce0e2c1430d43193ed16e3fc7d535f15e60c1813cf9137771a72f08`; protected693 remains `946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5`. No broad DB/cache/server changes.

## Next implementation boundary

Correct the above validation/result-lifecycle failures and replace unconditional legal exemption/surcharge assertions with a dated, verified supported scenario. Establish asset type, transaction/holding dates, residency/household and same-year deduction scope before rebuilding the financial model. Route unverified exceptional cases to official calculation; do not fabricate automatic legal eligibility or silently adopt777's historical tax year. Back up before content/DB alignment, preserve777's completed work/protected693, then compare official examples/independent boundaries and actual mobile/desktop flows. Publisher/tax review remains separate.

Follow-up audit/test/docs uncommitted. Overall readiness remains **changes required**; do not submit AdSense or request indexing to compensate for these public result-integrity defects. This is an observed site-quality problem, not proven Google rejection causation.
