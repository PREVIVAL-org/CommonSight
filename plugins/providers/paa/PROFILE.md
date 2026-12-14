# Profile: paa

| Section | Content |
|---|---|
| Provider | Państwowa Agencja Atomistyki (PAA) |
| Endpoint | WFS `https://monitoring.paa.gov.pl/geoserver/ows`, layer `paa:kcad_siec_pms_moc_dawki_eksport`, filtered to the hourly means that ended in the last 24 hours (`cql_filter`) |
| Format | GeoJSON, one row per station and hour; times in UTC; no station id, the station name identifies it |
| Authentication | none |
| License | CC BY 3.0 PL |
| Attribution | "Radiation: Państwowa Agencja Atomistyki (CC BY 3.0 PL)" |
| Terms of use | to be checked (provider contacted, approval assumed) |
| Update rate | hourly |
| Volume | about 60 stations reporting within a day, about 1,300 rows (400 KB); the newest row per station counts |
| Classification | by the radiation layer (B-13, `DoseRateAssessmentApplier`) |
| Code | `PaaRequest`, `PaaParser`, mapped by `DoseRateReadingMapper` of the SDK |
| History | moved into a plugin on 2026-10-03 (concept: sources as plugins, P5). 2026-12-12: from the map layer `paa:kcad_siec_pms_moc_dawki_mapa` to the export layer: the server needs 40 to 70 s for the map layer, more than the time limit of a request, so the source had never succeeded in production |
