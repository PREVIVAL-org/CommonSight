# Profile: cert-at

| Section | Content |
|---|---|
| Provider | CERT.at (the Austrian national CERT) |
| Endpoint | `GET https://www.cert.at/cert-at.de.warnings.rss_2.0.xml`, one request per run |
| Format | RSS 2.0, German; per entry `title`, `link`, `guid`, `pubDate` (GMT) and the whole text of the warning as HTML in `description` |
| Authentication | none |
| License | none published; rights with CERT.at |
| Attribution | "IT security: CERT.at"; licence "no terms for reuse published (all rights reserved)" |
| Terms of use | **unclear**: imprint and disclaimer of cert.at say nothing about reuse (checked 2026-12-20). Only headline, link and time are shown, never the text (Q-IT-05). An operator asks CERT.at for consent before going live, or switches the source off (`sources.cert-at.enabled` in `config.php`). Fetched every 30 minutes |
| Update rate | 1 to 2 warnings a month |
| Volume | the feed holds the last 50 entries; the layer keeps those of the last 30 days, often none |
| Quirks | the feed "Aktuelles" (`cert-at.de.current.rss_2.0.xml`) and the daily reports are not used; the description is read by the feed reader but dropped by the mapper |
| Code | only `CertAtFactory`; feed reader (`CommonSight\Sdk\News\NewsFeedParser`) and mapper (`CommonSight\Sdk\Advisory`) are parts of the SDK |
| History | added on 2026-12-20 (REQUIREMENTS 3.11); the recording is shortened by hand: the texts of the warnings (`description`) are emptied, headlines, links and dates kept, because the repository is public and the terms cover no more; delivers to DE, AT and CH since 2026-12-22 (change 9, Q-IT-18) |
