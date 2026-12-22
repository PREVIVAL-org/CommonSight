# Profile: bsi-buergercert

| Section | Content |
|---|---|
| Provider | Bundesamt für Sicherheit in der Informationstechnik (BSI), Bürger-CERT in the Warn- und Informationsdienst (WID) |
| Endpoint | `GET https://wid.cert-bund.de/content/public/buergercert/rss`, one request per run |
| Format | RSS 2.0, German; per entry `title`, `link`, `id` (the number, e.g. `WID-TW-2026-0413`), `description` (one or two sentences) and `pubDate` (GMT); no `guid` |
| Authentication | none |
| License | rights with the BSI; use under its terms of use |
| Attribution | "IT security: BSI Bürger-CERT (Warn- und Informationsdienst)"; licence "BSI terms of use: non-commercial use serving IT security, source named" |
| Terms of use | as for `bsi-warnings` (bsi.bund.de "Nutzungsbedingungen", checked 2026-12-20); the terms page of wid.cert-bund.de itself could not be read (an application without static text). The short text is quoted with the source named. Fetched every 30 minutes |
| Update rate | about 10 warnings a week |
| Volume | the feed holds the last 100 entries; the layer keeps those of the last 30 days (about 40) |
| Quirks | the number in `id` is the id and the `reference` of the advisory, the description its `summary` as plain text (Q-IT-04). The feed of the CERT-Bund advisories for administrators (over 100 entries a day) is a different one and not used |
| Code | only `BsiBuergercertFactory`; feed reader (`CommonSight\Sdk\News\NewsFeedParser`) and mapper (`CommonSight\Sdk\Advisory`) are parts of the SDK |
| History | added on 2026-12-20 (REQUIREMENTS 3.11); delivers to DE, AT and CH since 2026-12-22 (change 9, Q-IT-18) |
