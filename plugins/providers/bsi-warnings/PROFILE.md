# Profile: bsi-warnings

| Section | Content |
|---|---|
| Provider | Bundesamt für Sicherheit in der Informationstechnik (BSI), Cyber-Sicherheitswarnungen |
| Endpoint | `GET https://www.bsi.bund.de/SiteGlobals/Functions/RSSFeed/RSSNewsfeed/RSSNewsfeed_CSW.xml`, one request per run; for its level one more per warning of the last 30 days, the page the entry links (`…/SharedDocs/Cybersicherheitswarnungen/…_bits.html`), kept for three days |
| Format | RSS 2.0, German; per entry only `guid`, `title`, `link` and `pubDate` (with offset, e.g. `+0100`); no description. The page of a warning (HTML) names its level as `<div class="riskLevel"><p>Kritikalität N</p></div>` |
| Authentication | none |
| License | rights with the BSI; use under its terms of use |
| Attribution | "IT security: Bundesamt für Sicherheit in der Informationstechnik (BSI)"; licence "BSI terms of use: non-commercial use serving IT security, source named" |
| Terms of use | bsi.bund.de "Nutzungsbedingungen" (checked 2026-12-20): non-commercial use that serves IT security is allowed with the source named; no mirroring, no framing, no logo, no impression of a cooperation. A commercial installation needs an agreement with the BSI. Fetched every 30 minutes (48 requests a day) |
| Update rate | about 3 warnings a month |
| Volume | the feed holds the last 50 entries; the layer keeps those of the last 30 days |
| Quirks | the title carries the version of the warning ("Version 1.0: …") and is shown as delivered; `guid` equals `link` and is the id (Q-IT-03); an entry without title or http(s) link is left out. The level is the number N of "Kritikalität N", from 1 to 4 (the PDF of a warning lists 1 / Grau, 2 / Gelb, 3 / Orange; 4 assumed as the highest), delivered with the label "Kritikalität N"; the view words it like the severity of a warning (U-38); a page that cannot be fetched or names no number from 1 to 4 leaves the warning without a level (Q-IT-10); a page that was read is kept for three days either way, one that could not be fetched is asked again in the next run. Only pages on `www.bsi.bund.de` are fetched. The recorded pages are shortened by hand to their title and the block with the level |
| Code | `BsiWarningsFactory`, `BsiWarningLevel` (the level from the page); feed reader (`CommonSight\Sdk\News\NewsFeedParser`) and mapper (`CommonSight\Sdk\Advisory`) are parts of the SDK |
| History | added on 2026-12-20 (REQUIREMENTS 3.11); level from the pages the same day (change 1); delivers to DE, AT and CH since 2026-12-22 (change 9, Q-IT-18) |
