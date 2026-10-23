# Public-surface follow-up — 2026-10-23 KST

Owner asked to continue while780 correction was being handed off. No additional commit or push:780 correction and this follow-up remain **uncommitted**; last commit is diagnosis4a69cedf10. This is a bounded public-surface reconciliation, one stray-file retirement and one specifically justified article correction, not full106-page factual/functional certification or AdSense readiness.

## Current inventory and checks

- WordPress still has **106 published objects:55pages+51posts;85 explicitly noindexed**. Page sitemap14/post7 unchanged. No visibility/menu/noindex changes or automatic indexing request.
- Six previously retired tools564/565/566/679/681/687 remain drafts.669/673 remain published. No unregistered project shortcode in published bodies.
- Before740 correction,232 same-host/relative body anchors were examined specifically for the six retired paths, with0 references. After correction,238 anchors/0 references. Parsed links exclude pre/code examples. This does **not** certify all238 destination statuses, navigation/generated widgets, archives or every query combination.
- No original-owner posts1075/1079/1092 were rewritten/deleted for being unrelated; no broad consolidation or blanket deletion. Protected693 and corrected777/778/779/780/781/782/784 bodies remain unchanged.

## Retired `/test.php`

- Confirmed ordinary/query GET200/empty before retirement. Root file was22bytes:PHP opening, immediate `exit;`, then unreachable `phpinfo();`. It was ignored/untracked, not WordPress core, not a diagnosed backdoor or exposed phpinfo page. No project-code references found in the scoped mu-plugin/script search; documentation already tracked it as a removal candidate.
- Used apply_patch Move into ignored ai-backups, then a nonexecuting `.txt` archive with permissions600. Final archive `wp-content/ai-backups/root-test-retired-20261023.txt`:23bytes/SHA256`c9c0c7d34fbe994ba206a351663a53155ebf856631d628a55698c1c752e78f32`. Move normalized the final newline; original22byte hash was`a52e0a29ca76865488e4bc5d3a2831583a0fecce3787b518d2d9ef87356ea2bd`, so do not call it byte-identical.
- Initial `.php` archive returned200/empty through PHP routing despite600; it did not emit phpinfo/code. Removed that executable extension, verified its old path404 and final text archive ordinary/query403. Do not assume directory name/permissions alone make every PHP backup unexecutable/private.
- Final `/test.php` ordinary and query both **404**, not an unrelated homepage redirect. No server/config/auth change. Because the root file was ignored/untracked, this is a runtime-file retirement, not a versioned Git deletion. Regression test detects reappearance; the archive remains ignored, not committed.

## Corrected public article740

Actual old published/noindexed article contained a demonstrably incorrect JavaScript-crawler statement and unverified1–2/3–5minute dwell,70%mobile, relative revenue/ranking, quota/operating-experience claims. It also said business queries are not stored despite real server response caches/tab histories, generalized a single quota across APIs, and presented all11 listed services as currently operating (including retired public tools). Unverified statistics/experience are **not proven fabricated**; no authenticated analytics/revenue evidence was accessed or invented.

- Replaced with dated, implementation-based operating notes: query/result scope, measurement vs receipt vs page-open time, missing/failure/last-success distinctions, API vs HTML cache, the actually observed780 URI-cache incident, service-specific quotas, business/company server cache and tab history, and separate technical/user/publisher/Google decisions.
- No revenue/ranking/dwell guarantees or article-length approval prescription. No invented first-person lesson/development duration, competitors' capability comparison, universal no-storage claim or unsupported “all services have fallback”. Hypothetical timestamps clearly labeled; not current measurements or provider update cadence.
- Title changed from `워드프레스에서 공공데이터 API 활용하기 (4) — 수익화 전략과 운영 노하우` to **`워드프레스에서 공공데이터 API 활용하기 (4) — 도구 운영 점검과 데이터 신뢰성`**. Old URL preserved; publish/noindex1 unchanged, Yoast description aligned and existing empty custom SEO-title field uses the actual new title. Related737/738/739 and current tool/trust links checked.
- Original body SHA`fd2da660e8b78a2235170f6f92ea7f154373debdad1fee74d4b45fb9e579a02c`, new source content/posts/740-tool-operations.php /deployed SHA **63c6d0cd0d1199f098a0bb0ea6060d50c6236de827a5821a891f86f6a8cad7e6**, modified GMT2026-10-23 08:27:35.
- Before DB update: ignored full SQL nalkkul-before-post-740-20261023.sql (37,822,779bytes) +740 WXR post-740-before-20261023.xml,600/public403. Guarded scripts/deploy-post-740-20261023.php checked original/title/noindex/private backup/protected693 before targeted title/body/description/Yoast/WP cache alignment. No global cache/server changes.

## Evidence and primary references

Read current air-quality.php freshness/fallback/backoff paths, company-info.php validated/capped result paths and recent-history disclosure, biz-check.php response caching/sessionStorage/disclosure. Read only named nonsensitive numeric cache constants through WordPress; no full wp-config/secrets printed. Effective air/pharmacy/company/business constants1800/3600/3600/3600 were observed, but no new universal constant table was published. Existing car-recall constant does not establish a working public tool.

Checked2026-10-23: [Google Search JavaScript processing](https://developers.google.com/search/docs/crawling-indexing/javascript/javascript-seo-basics) confirms rendering support, not automatic index inclusion. [AdSense page preparation](https://support.google.com/adsense/answer/7299563) and [eligibility](https://support.google.com/adsense/answer/9724) support useful original content/navigation, not numeric approval thresholds or this site's actual approval. [People-first content](https://developers.google.com/search/docs/fundamentals/creating-helpful-content?hl=ko) supports usefulness/clear purpose/evidence-based review; not proof a particular dwell metric causes ranking. Initial Korean AdSense fetch timed out; official English pages were read. No account submission or repeated Google live inspection.

## Verification and handoff

- **67 checks** via `wp eval-file tests/public-surface-cleanup.php`: root absence/text archive/hash/mode/no executable archive,740 source=DB/title/URL/publish/noindex/metadata/supported and retired claims/links,106/85 inventory/six drafts/no leaked shortcode/no retired target links, protected/prior bodies, actual root404/archive403 ordinary/query responses. No intentional database/API writes; normal WP boot/GET may trigger existing cache/cron behavior.
- Ordinary lower/uppercase encoded740 URLs and query response200 show new title/body, no old crawler claim, noindex-follow/no canonical/oneH1. Ordinary lower+upper MISS and query BYPASS. This is not Google index inclusion. No browser ads/analytics or provider search was invoked by raw HTML checks.
- Three new PHP files lint; scoped whitespace checks pass.780 deployed-content77, company/business deployed-content30 and contract164 regressions pass. Technical/source checks are not human publisher review or a legal/privacy certification.
- Existing auth/discovery changes remain30/0 and5/1 diff lines and are outside our commits. No new commit/push/agent/Google/AdSense request. Readiness remains **changes required**.
- Final18 scoped combined780+740/surface files passed staged whitespace/secrets checks and were unstaged without committing. Fresh67 checks and three new PHP lints pass; private archives/SQL/WXR remain ignored, not staged. Last commit remains4a69cedf10.

Next review remaining public utility flows against their current implementations and prior interventions (e.g.764gas/766charging/772parking), rather than silently certify the rest from registration or rewrite unrelated original-owner posts.740's publisher review and real-user task evidence remain open, alongside earlier financial/medical reviews. Static operational-doc access is still a separate server/access-scope item; this cleanup did not claim to resolve it.
