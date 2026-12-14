# Profile: imgw

| Section | Content |
|---|---|
| Provider | Instytut Meteorologii i Gospodarki Wodnej – Państwowy Instytut Badawczy (IMGW-PIB) |
| Endpoint | `GET https://danepubliczne.imgw.pl/api/data/hydro/` |
| Format | JSON, numbers as text; measuring times in UTC without zone suffix (checked 2026-10-02 and 2026-10-03: at 20:28 UTC the newest of 913 stations read 20:00) |
| Authentication | none |
| License | no Creative Commons licence: the terms of the portal (https://danepubliczne.imgw.pl/regulations) are an offer under the Polish law on the reuse of public sector information; free use for private purposes, for high-value data for any purpose; whether these data count as high-value is not stated (checked 2026-12-14) |
| Attribution | "Water levels: Źródłem pochodzenia danych jest Instytut Meteorologii i Gospodarki Wodnej – Państwowy Instytut Badawczy. Dane Instytutu Meteorologii i Gospodarki Wodnej – Państwowego Instytutu Badawczego zostały przetworzone." (both sentences verbatim as § 5 (3) and (4) of the terms require; checked 2026-12-14) |
| Terms of use | to be checked (provider contacted, approval assumed) |
| Update rate | every 10 minutes |
| Volume | about 900 stations in one response |
| Classification | by the warning and alarm levels of IMGW-PIB (`ImgwStageAssessor`, an SDK `FloodStageAssessor`) |
| Code | `ImgwRequest`, `ImgwParser`, mapped by `WaterReadingMapper` of the SDK |
| History | moved into a plugin on 2026-10-03 (concept: sources as plugins, P5) |
