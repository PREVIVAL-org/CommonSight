# Profile: bacs

| Section | Content |
|---|---|
| Provider | Bundesamt für Cybersicherheit BACS (Switzerland) |
| Endpoint | `GET https://www.bacs.admin.ch/de/aktuelle-vorfaelle`, one request per run: the web page "Aktuelle Vorfälle". The BACS offers no feed |
| Format | HTML (rendered on the server, UTF-8): one card per entry (`identifier="teaser-item"`) with the date in German ("18. November 2026"), the headline (`h3`), a short text and the link "Mehr über …" as a path. The date counts as 00:00 Europe/Zurich (D-18) |
| Authentication | none |
| License | none; legal notice of the federal authorities |
| Attribution | "IT security: Bundesamt für Cybersicherheit BACS"; licence "Legal notice of the federal authorities: reproduction only with prior written consent" |
| Terms of use | **only with written consent**: admin.ch "Rechtliches" requires prior written consent for reproduction (checked 2026-12-20). Only headline, link and date are shown, never the short text (Q-IT-06). An operator asks the BACS for consent before going live, or switches the source off (`sources.bacs.enabled` in `config.php`). Fetched every 30 minutes |
| Update rate | 1 to 2 entries a month |
| Volume | the page shows the last 12 entries; the layer keeps those of the last 30 days, often none |
| Quirks | no data interface: a redesign of the site breaks the source. A card without date, headline or link is rejected; a page without a single readable entry is a failed fetch, so the last good state stays (Q-IT-08). The address of an entry is its id |
| Code | `BacsFactory`, `BacsParser`; mapper of the SDK (`CommonSight\Sdk\Advisory\AdvisoryMapper`) |
| History | added on 2026-12-20 (REQUIREMENTS 3.11); the recording is shortened by hand to the cards with date, headline and link; short texts, pictures and the rest of the page are removed, because the repository is public and the terms cover no more; delivers to DE, AT and CH since 2026-12-22 (change 9, Q-IT-18) |
