# Profile: cert-bund

| Section | Content |
|---|---|
| Provider | CERT-Bund in the Warn- und Informationsdienst (WID) of the Bundesamt für Sicherheit in der Informationstechnik (BSI) |
| Endpoint | `GET https://wid.cert-bund.de/content/public/securityAdvisory?size=1000&sort=published%2Cdesc&page=<n>`, pages newest first from `page=0`, until a page reaches back beyond 7 days; at most 3 per run. For the short text of each delivered advisory its CSAF document, `GET https://wid.cert-bund.de/.well-known/csaf/white/<year>/wid-sec-w-<year>-<number>.json` (a documented standard interface, TLP:WHITE), at most 10 per run, kept for three days and read again when the advisory is updated (Q-IT-16) |
| Format | JSON: `{"content": [{name, title, classification, published, status, basescore, cves, productNames, …}], "page": {size, number, totalElements, totalPages}}`; `published` in UTC with milliseconds; `classification` is niedrig, mittel, hoch or kritisch |
| Authentication | none |
| License | rights with the BSI; use under its terms of use |
| Attribution | "IT security: CERT-Bund (BSI Warn- und Informationsdienst)"; licence "BSI terms of use: non-commercial use serving IT security, source named" |
| Terms of use | as for `bsi-warnings` (bsi.bund.de "Nutzungsbedingungen", checked 2026-12-20); the terms page of wid.cert-bund.de itself could not be read. Fetched every 30 minutes, usually one page of about 0.9 MB |
| Update rate | over 100 advisories a working day, most of them updates of older ones; about 25 critical ones a week (2026-12-11 to 2026-12-18: 6 new, 19 updated) |
| Volume | 1000 advisories per page were one to two weeks on 2026-12-20; shown are the critical ones of the last 7 days |
| Quirks | **The interface is the back end of the portal, undocumented, and may change without notice**; the documented RSS feed (`…/securityAdvisory/rss`) reaches back only about one working day. The list has no filter for the level (parameters are ignored), so whole pages are read and filtered here. An advisory is listed once, with the time of its last update (`status` NEU or UPDATE is not read); seen on two pages, because the list moved between the requests, it keeps its later time. Only `kritisch` is shown, with the level "kritisch" (rank 4). A critical entry without number, title or time is rejected. A page that fails or cannot be read fails the run. The recording is shortened by hand to the first 60 entries of the page and its last one, so that it still reaches back beyond the 7 days |
| Code | `CertBundFactory`, `CertBundPlugin` (a plugin class of its own: whether a further page is needed is only known after the one before), `CertBundParser`, `CertBundSummary` (the short text from the CSAF document: the note of the category `summary`, "Angriff"), records `Advisory`, `AdvisoryPage`. The recording holds the list only; without the documents the replayed advisories have no short text |
| History | added on 2026-12-20 (REQUIREMENTS 3.11, change 1); short text from the CSAF documents the same day (change 7); delivers to DE, AT and CH since 2026-12-22 (change 9, Q-IT-18) |
