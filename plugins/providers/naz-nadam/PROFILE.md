# Profile: naz-nadam

| Section | Content |
|---|---|
| Provider | Nationale Alarmzentrale (NAZ), measuring network NADAM (probes at stations of MeteoSwiss) |
| Endpoint | `GET https://www.naz.ch/shared/HOUR/<station>_de.html`, one request per probe: the fragment the page "Zeitverläufe" loads |
| Format | HTML fragment, ISO-8859-1: a table with one row per hour of the last two to three days (start of the hour in UTC, dose rate in nSv/h, precipitation, remarks); converted to µSv/h, time = end of the hour |
| Authentication | none |
| License | to be checked |
| Attribution | "Radiation: National Emergency Operations Centre NEOC (NADAM)" |
| Terms of use | to be checked (no statement found on the site, 2026-12-12; ask the NAZ) |
| Update rate | hourly means, but the files are not rewritten every hour: on 2026-12-12 (a Saturday) the files written at 08:00 UTC were still unchanged at 11:26 UTC. Fetched hourly; the rhythm of the NAZ is not known |
| Volume | 75 probes, one file of about 6 KB each |
| Classification | by the radiation layer (B-13, `DoseRateAssessmentApplier`) |
| Quirks | no data interface but page fragments: a redesign of the site breaks the source. No positions: `data/stations.json` joins the station codes of the NAZ (`scripts/zeitverlaeufe.js`) with the open-data station lists of MeteoSwiss (`tools/stations/build.mjs naz-nadam`, ADR 0038). Only the NADAM probes; the probes around the nuclear power plants (MADUK of the ENSI), which EURDEP carried too, are not included |
| Code | `NazNadamRequest`, `NazNadamParser`, mapped by `DoseRateReadingMapper` of the SDK |
| History | added on 2026-12-12 in place of `eurdep`: the BfS removed the EURDEP feed (`opendata:eurdep_latestValue`) on 2026-11-18 |
