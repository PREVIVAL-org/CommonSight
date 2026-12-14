# Profile: bbk-mowas

| Section | Content |
|---|---|
| Provider | Bundesamt für Bevölkerungsschutz und Katastrophenhilfe (BBK), the warnings of the NINA app: the modular warning system MoWaS, KATWARN, BIWAPP, police messages and the flood messages of the states (Länderübergreifendes Hochwasserportal). The weather warnings of the DWD, also in NINA, come from the source `dwd-warnings`. |
| Endpoint | `GET https://warnung.bund.de/api31/<feed>/mapData.json` for the feeds `mowas`, `katwarn`, `biwapp`, `police`, `lhp` (five requests per run, the same format); per message the area `GET https://warnung.bund.de/api31/warnings/<id>.geojson` and the area names and texts `GET https://warnung.bund.de/api31/warnings/<id>.json` |
| Format | JSON list of current messages; areas as GeoJSON; area names and texts as CAP in JSON, one `info` block per language (the German one is `de` or `de-DE`; `de-LS`, plain language, is not taken) |
| Authentication | none |
| License | to be checked (BBK terms of use) |
| Attribution | "Warnungen: BBK/NINA (MoWaS, KATWARN, BIWAPP, Polizei, Hochwasserportale)" |
| Terms of use | to be checked (provider contacted, approval assumed) |
| Update rate | every minute |
| Volume | some dozen messages, most of them MoWaS (the other feeds were empty when they were added on 2026-10-04); two detail requests per new message |
| Quirks | item ids carry the feed as prefix (`mowas:`, `katwarn:`, `biwapp:`, `police:`, `lhp:`); police messages and flood messages get categories of their own (`police`, `flood`, catalog.json), the rest is civil protection. A feed that fails makes the layer partial, the others still count. Area and area names/texts are two details: at most 30 requests each per run, kept in the store of the plugin until the message expires; messages without area are reported (`WarningsWithoutGeometry`). The titles of the flood portals do not name the district ("Warnung vor Hochwasser"), so the area names come from the text detail; Saxony and Saxony-Anhalt name river basins there, not districts (seen 2026-12-14). A source has one detail of its own, so the text detail runs as the step over all records (`MowasTextStep`) |
| Code | `NinaFeed`, `MowasRequest`, `MowasParser` (`Record\MowasWarning`), `MowasMapper`, `MowasGeometryDetail`, `MowasTextDetail`, `MowasTextStep` |
| History | moved into a plugin on 2026-10-03 (concept: sources as plugins, P5); KATWARN, BIWAPP, police and flood portals added on 2026-10-04 (their recordings are empty lists, the cases are in `tests/cases/`); area names and texts from the detail of each message added on 2026-12-14 (flood messages did not name their district) |
