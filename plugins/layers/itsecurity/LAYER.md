# Layer: itsecurity

| Section | Content |
|---|---|
| Purpose | IT security advisories of the national authorities, of the last 30 days, newest first, for private persons: only advisories whose title names something they use, each with that category (Q-IT-12, Q-IT-13). The category comes from the keyword list in `CategoryKeywords`, which is the list of Q-IT-12; the level of the issuer is delivered where it gives one and shown as a second badge, in the wording of the warning severities. |
| Scopes | DE, AT, CH; every source delivers to all three, so the three lists are the same (Q-IT-18) |
| Registry | color `#5b6b8c`, icon `shield-alert`, on the map: no, region filter: no, list view: `itsecurity` (a view of its own, "IT-Security", U-37), active by default: no |
| Sources | by country of the issuer: DE `bsi-warnings` (BSI Cyber-Sicherheitswarnungen, with their level), `bsi-buergercert` (BSI Bürger-CERT) and `cert-bund` (critical CERT-Bund advisories, of the last 7 days only), AT `cert-at` (CERT.at Warnungen), CH `bacs` (BACS "Aktuelle Vorfälle") |
| Not shown | not in the layer list, no tile, no map notice, no short notice about new entries, no effect on the situation level (Q-IT-01) |
| Settings | none |
| Display name and link | per scope in `data/names.json` (curated) |
| Notes | `messages/de.json` (`layer.itsecurity.note`) |
| Code | `ItsecurityLayerFactory` (description), `ItsecurityLayer` (steps and note per scope; no regions), `CountryRelated` (an advisory on payment or accounts names the country of its issuer as `affectedCountry`, Q-IT-19), `OverviewStatsBuilder` (key figures over the advisories of the own authorities) |
| History | added on 2026-12-20 (REQUIREMENTS 3.11); level and `cert-bund` the same day (change 1); categories for private persons by keywords (change 3), beside the level badge (change 4); key figures `stats.overview` for the block `itsecurity` of `api/situation.php` (change 5); the advisories of all authorities in every country on 2026-12-22 (change 9); general and country related advisories the same day (change 10) |
