# Requirements: CommonSight

As of: 2026-12-22 (forum threads, change 4 to 13, the level inside the tag of a warning thread, X-WT-05; forum threads, change 3 to 13, tag in the title and one thread per IT security entry, X-WT-05, X-WT-11, X-WT-16; IT security, change 10, general and country related advisories, Q-IT-19; selector of the level in "Warnungen" and "IT-Security", U-39, extension of U-62; IT security, change 9: the advisories of all authorities in every country, Q-IT-18, changes to Q-IT-08, Q-IT-09, Q-IT-14); before: 2026-12-20 (IT security: layer `itsecurity`, view "IT-Security", Q-IT-01 to Q-IT-09, U-37, U-38, R-07, changes to U-02, U-20, U-62, U-80; and its changes 1 to 5 of the same day: level, CERT-Bund, categories for private persons, block `itsecurity` of the situation answer, Q-IT-10 to Q-IT-15; the views renamed on the product owner's instruction, so that the tabs do not wrap on a phone: "Warnungen & Ereignisse" is now "Warnungen", "IT-Sicherheit" is now "IT-Security", the same word in German and English); before: 2026-12-16 (integrations, forum thread for a warning: X-01 to X-08, X-WT-01 to X-WT-08; wind direction and gusts of the weather places: Q-WE-06; wind line in the tooltip: Q-WE-07, changes to D-16, K-07); before: 2026-12-13 (language model for the topics of the news: F-21 to F-23, Q-NE-08 to Q-NE-11, changes to Q-NE-04, Q-NE-07)
This document describes the **functional scope** of CommonSight.

---

## 0. Reading notes

### 0.1 Scope

- This document describes **what** CommonSight must do functionally. The **how** (fetchers, snapshots, MapLibre/PMTiles, custom element, React as UI layer) is described in `ARCHITECTURE.md` and is only picked up here where it changes requirements.
- The domain logic that had to be checked explicitly (marked [approved]) was approved on 2026-09-28; Q-NE-05 (changed), Q-NE-07 and U-85 on 2026-12-13; F-21 to F-23, Q-NE-08 to Q-NE-11 and the changes to Q-NE-04 and Q-NE-07 (language model) also on 2026-12-13, as was Q-NE-10.AC07 (failing plugin store); Q-WE-06 (wind direction and gusts), Q-WE-07 and the changes to D-16 and K-07 (wind line in the tooltip) on 2026-12-16, as were X-01 to X-08 and X-WT-01 to X-WT-08 (integrations) and their change (the plugin tells only the label; result of an action: X-01, X-03, X-04, X-WT-01); Q-IT-01 to Q-IT-09, U-37, U-38, R-07 and the changes to U-02, U-20, U-62 and U-80 (IT security) on 2026-12-20.
- General requirements on the architecture are in section 12.

### 0.2 Markings

| Marking | Meaning |
|---|---|
| **MUST** | Part of the functional scope; without it CommonSight cannot be accepted |
| **SHOULD** | clearly sensible functionally; deviation only with justification |
| **MAY** | optional; currently no requirement has this priority |
| **[approved]** | Domain logic that had to be checked functionally in particular; approved functionally on the date named in 0.1 and to be implemented as described here |
| **[draft]** | New or changed requirement, not yet approved; acceptance criteria (`<ID>.AC<nn>`) are listed below its table. No test cases or implementation are derived before it is approved |

Requirement IDs: `D-` data model, `Q-` sources/layers, `B-` assessment, `F-` fetcher, `A-` delivery, `U-` user interface, `K-` map, `T-` theming, `I-` i18n, `E-` embedding/host page, `R-` legal/attribution, `N-` non-functional, `X-` integrations (actions in other systems).

### 0.3 Terms

| Term | Meaning |
|---|---|
| **Country** | DE, AT or CH. Liechtenstein is only included in the map extent, not as a separate country with data. |
| **Region** | State (DE, AT) or canton (CH); DE 16, AT 9, CH 26 |
| **Layer** | a functional data layer, each a plugin package (F-01): `warnings`, `weather`, `air`, `pollen`, `water`, `radiation`, `space`, `nature`, `traffic`, plus `news` (10 so far) |
| **Snapshot** | JSON file of a layer written by the fetcher (for one country, the border zone or country-independent) |
| **Item** | an element of a snapshot (warning, station, place, notice, index) |
| **Assessment** | classification of a measured value (`normal`, `elevated`, `high`, `unknown`) |
| **Language model** | an external AI model reached through its API (F-21), e.g. Claude Haiku via the Anthropic API; used to assign news to topics (Q-NE-08) |
| **Integration** | a plugin that connects CommonSight to another system and offers **actions** there for single items, e.g. a forum thread for a warning (X-01) |
| **Action** | something an integration does in the other system for one item on behalf of the visitor, started with a button in the detail sheet (X-02) |

---

## 1. Functional overview

CommonSight is a **personal, supplementary situation picture** for Germany, Austria and Switzerland. It bundles official warnings, measured and model values, events and news from public sources, shows them on a map, in lists and in key figures, and makes **data status, source and gaps** visible at all times.

Guiding principles (**MUST**):

1. **Data gaps are no all-clear.** Missing, stale or unclassifiable data are marked as such, never as "everything is fine".
2. **Official sources take precedence.** Every item links to its original source; own colors and thresholds are marked as presentation, not as an official level.
3. **Transparency about the data status.** Fetch time and source date are visible per layer and per item.

### 1.1 Matrix layer × country

| Layer | Display name | DE | AT | CH |
|---|---|---|---|---|
| `warnings` | "Amtliche Warnungen" (official warnings) | DWD (WFS) + BBK/NINA (MoWaS, KATWARN, BIWAPP, police, flood portals) | GeoSphere Austria + AT-Alert | MeteoAlarm (MeteoSchweiz) + Alertswiss (BABS) |
| `weather` | "Wetter" (weather) | Open-Meteo | Open-Meteo | Open-Meteo |
| `air` | "Luftqualität" (air quality) | Open-Meteo/CAMS | Open-Meteo/CAMS | Open-Meteo/CAMS |
| `pollen` | "Pollenflug" (pollen) | Open-Meteo/CAMS | Open-Meteo/CAMS | Open-Meteo/CAMS |
| `water` | "Wasserpegel" (water gauges) | PEGELONLINE (WSV) | eHYD | BAFU via LINDAS (SPARQL) |
| `radiation` | "Strahlung" (radiation) | BfS ODL (IMIS) | Strahlenfrühwarnsystem (BMLUK/Umweltbundesamt, since 2026-10-02) | NADAM of the NAZ (since 2026-12-12; before: EURDEP via BfS/IMIS) |
| `space` | "Weltraumwetter" (space weather) | NOAA SWPC (country-independent) | <- | <- |
| `nature` | "Naturgefahren (Erdbeben)" (natural hazards (earthquakes)) | USGS | USGS | USGS |
| `traffic` | "Verkehr" (traffic) | Autobahn GmbH | ÖAMTC (GeoRSS) | **no data**, status "Zugang benötigt" (access required) |
| `news` | "Nachrichten" (news) | tagesschau, ORF, SRF (country-independent, order per country) | <- | <- |
| `itsecurity` | "IT-Security" (IT security; 2026-12-20, not on the map, Q-IT-01) | BSI (Cyber-Sicherheitswarnungen, Bürger-CERT, CERT-Bund) | CERT.at | BACS |

Of `itsecurity` every country also shows what the authorities of the other two publish (change 9 to 3.11, Q-IT-18, 2026-12-22).

---

## 2. Data model (contract fetcher <-> frontend)

The contract is defined **as JSON Schema**. The TypeScript types of the frontend are generated from it, and the tests of the PHP fetcher check every generated snapshot against the schema.

### 2.1 Snapshot of a layer

| ID | Requirement | Prio |
|---|---|---|
| D-01 | Every snapshot contains: `schema` (version), `layer`, `scope` (country, `border` or `global` for country-independent layers), `status`, `source` (display name), `sourceUrl`, `generatedAt` (time of the assembly), `updatedAt` (most recent source date or `null`), `note` (notice on the layer), `coverage` (what the sources cover), `issues`, `items`, `stats` (layer-specific) | MUST |
| D-02 | `status` is one of: `ok`, `partial` (partial outage, available data are shown), `error` (no usable data), `setup` (data access not set up) | MUST |
| D-03 | With `partial` the snapshot names the cause(s) as **codes with parameters** (e.g. "3 notices without detail text"), not as finished text | MUST |
| D-04 | `note` and all fixed notice texts are delivered as **keys** and translated in the client. They appear **once per layer**, never repeated in every item | MUST |
| D-05 | In addition to the last successful state, the snapshot records when an update was last attempted and whether it failed, so that the frontend can show "last good state from ..., update failed" | SHOULD |
| D-06 | The data model is versioned (field or file name), so that frontend and snapshots do not drift apart unnoticed after an update | SHOULD |

### 2.2 Item

| ID | Requirement | Prio |
|---|---|---|
| D-10 | Common fields of every item: `kind` (kind, D-11), `id` (stable, unique per layer), `title`, `url` (original source, only `http`/`https`), `source` (short name, if different from the layer default), `time` (measurement or report time), location (`lat`/`lon` and/or `geometry` as GeoJSON), `regionIds` | MUST |
| D-11 | Every item has exactly one **kind** (`kind`) with its own defined fields. Mandatory fields of a kind are really mandatory; fields of other kinds do not occur. Kinds and fields see table below | MUST |
| D-16 | **Additional values** (e.g. wind, humidity, PM2.5, discharge, water temperature, depth) are delivered structured as a list `facts`: label (key), value, unit. They do not appear as a finished sentence in a description. *(Added and approved 2026-12-16: a fact may be marked `tooltip: true`; marked facts also appear in the map tooltip, K-07)* | MUST |
| D-17 | Peculiarities of individual sources (e.g. eHYD code, BAFU level, PEGELONLINE status) are expressed through the fields of the kind (`sourceValue` of the assessment, `facts`), not through source-specific fields | MUST |

**Kinds of items**

| Kind (`kind`) | Own fields | Layers |
|---|---|---|
| `warning` | warning type, level/`severity`, area (`area`), `onset`, `expires`, text in sections (description, weather situation, impacts, recommendations, update; where available), category | warnings |
| `measurement` | `value`, `unit`, reference of the value (e.g. local gauge zero, height above sea level, averaging period), measured quantity (e.g. water level, discharge, ODL), `assessment`, `facts` | water, radiation |
| `modelValue` | `value`, `unit`, short text (e.g. weather text, AQI level), `facts` | weather, air |
| `earthquake` | magnitude, depth, location description | nature |
| `trafficNotice` | route/road, type of notice, start, description | traffic |
| `index` | `value`, scale (minimum, maximum, label, e.g. Kp 0-9, G 0-5), history (optional) | space |
| `news` | topic (`category`), feed name, keyword matches (`matches`, Q-NE-07) | news |
| `advisory` | short text (`summary`, optional), number of the issuer (`reference`, optional); no location (Q-IT-02, 2026-12-20) | itsecurity |
| D-12 | All timestamps are **absolute points in time in UTC**, stored and transmitted as ISO 8601 with `Z` and seconds (e.g. `2026-09-28T10:15:00Z`). No local time, no value with offset (`12:15:00+02:00`), no point in time without zone reference. Storage is thus independent of server, source and user time zone | MUST |
| D-18 | Time values of the sources are converted to UTC using their **actual time zone**, including summer and winter time. If a source delivers local time without a zone (e.g. eHYD: Europe/Vienna), the source's zone is applied via the time zone database, not a fixed offset. In the hour that occurs twice when switching to winter time, the earlier option applies; the zone of each source is stated in its source profile (F-19) | MUST |
| D-13 | Coordinates in WGS84, order as in GeoJSON (lon, lat) in `geometry`; `lat`/`lon` as separate numbers | MUST |
| D-14 | Texts from the sources (warning texts, headlines) remain in the original language and are delivered as plain text: HTML removed, entities resolved, whitespace normalized | MUST |
| D-15 | The item marks the language of its source texts if it is known | SHOULD |

### 2.3 Assessment (`assessment`)

| ID | Requirement | Prio |
|---|---|---|
| D-20 | Fields: `level` (`normal`, `elevated`, `high`, `unknown`), `labelKey` + parameters, `basisKey` + parameters, `origin` (`source` = classification by the source, `display` = own display threshold), `validUntil` (UTC) | MUST |
| D-21 | The original level of the source is preserved (e.g. BAFU level 3, eHYD code 410), even if it is merged for the color | MUST |

---

## 3. Sources and layers

For all layers:

| ID | Requirement | Prio |
|---|---|---|
| Q-00 | Expired notices (`expires` ≤ now) and all-clears/cancellations (`Cancel`) are **not** shown | MUST |
| Q-01 | If one of several sub-sources of a layer fails, the layer is delivered with `partial` and the available data; only if all fail is the layer considered failed | MUST |
| Q-02 | If a source delivers no usable items although some are expected (measurement and model layers), the fetch is considered failed; the last good state remains (F-05) | MUST |
| Q-03 | Duplicate items (same `id`) are merged | MUST |

### 3.1 `warnings` - official warnings

**Germany**

| ID | Requirement | Prio |
|---|---|---|
| Q-W-DE-01 | **DWD weather warnings** via the WFS `dwd:Warnungen_Landkreise` (GeoJSON). Fetch **all** warnings completely (paging), otherwise `partial` | MUST |
| Q-W-DE-02 | Mapping DWD to a warning (kind `warning`): `title` = `HEADLINE`, area (`area`) = `AREADESC`, sections description = `DESCRIPTION` and recommendations = `INSTRUCTION`, `url` = `WEB` (fallback `https://www.dwd.de/warnungen`), `time` = `SENT`, `onset` = `ONSET`, `expires` = `EXPIRES`, `severity` = `SEVERITY`, `geometry`, category "Unwetter" (severe weather) | MUST |
| Q-W-DE-03 | **BBK/NINA** via `https://warnung.bund.de/api31/<feed>/mapData.json` for the feeds `mowas`, `katwarn`, `biwapp`, `police` and `lhp` (flood portals; the `dwd` feed of NINA is not read, Q-W-DE-01 covers it); police and flood notices get the categories "Polizei" and "Hochwasser"; warning area per notice via `.../api31/warnings/{id}.geojson` | MUST |
| Q-W-DE-04 | Mapping BBK: `title` = `i18nTitle.de` (fallback "Warnmeldung"), `url` = `https://warnung.bund.de/meldungen/{id}`, `time` = `startDate`, `expires` = `expiresDate`, `severity`, category "Bevölkerungsschutz" (civil protection), source "BBK / NINA · MoWaS" | MUST |
| Q-W-DE-05 | Warning areas for all active MoWaS notices, reloading **only changed** notices (cache per notice ID) | SHOULD |
| Q-W-DE-06 | Notice: DWD and NINA notices are shown together; expired notices and all-clears are hidden | MUST |

**Austria** (GeoSphere Austria, AT-Alert)

| ID | Requirement | Prio |
|---|---|---|
| Q-W-AT-01 | Warning status via `https://warnungen.zamg.at/wsapp/api/getWarnstatus` (FeatureCollection) | MUST |
| Q-W-AT-02 | Skipped: expired warnings (`end` ≤ now) and warning level 0. **Counted as invalid** and skipped: records without valid `start`/`end`, with `end` ≤ `start`, unknown `wtype` (1 to 7) or `wlevel` (1 to 3) or empty `warnid`. Only invalid and no valid records -> fetch failed | MUST |
| Q-W-AT-03 | Warning types: 1 "Wind", 2 "Regen" (rain), 3 "Schnee" (snow), 4 "Glatteis" (black ice), 5 "Gewitter" (thunderstorm), 6 "Hitze" (heat), 7 "Kälte" (cold). Levels: 1 "Gelb" (yellow, `Moderate`), 2 "Orange" (`Severe`), 3 "Rot" (red, `Extreme`). Title: "{Typ}warnung · {Stufe}" | MUST |
| Q-W-AT-04 | Warning areas are in **MGI / Austria Lambert (EPSG:31287)** and are converted to WGS84, including a 7-parameter Helmert datum transformation (parameters matched to the GeoSphere map). Coordinates outside 9-18° E / 46-50° N are considered errors. Open or degenerate rings are discarded. **The conversion gets tests with reference points** | MUST [approved] |
| Q-W-AT-05 | If there is no usable area, the warning remains in the list without an area; the layer becomes `partial` with a count | MUST |
| Q-W-AT-06 | Region assignment via the municipality codes (`gemeinden`, five digits): first digit = state -> `regionIds` `AT-1` ... `AT-9`; area (`area`) = names of the affected states | MUST |
| Q-W-AT-07 | **German detail text** per warning via `getWarningsForCoords?lon=...&lat=...&lang=de` at a point **inside** the warning area (scanline method, holes taken into account, widest inner interval). Only the detail notice that matches **exactly** is taken over: same type, same level, same start and same end, and for `warnid` in the format `w{warnid}c{chgid}v{verlaufid}` also these three parts. This way no foreign warning of a neighboring municipality can slip in | MUST [approved] |
| Q-W-AT-08 | Detail text as **sections** of the warning (D-11): description = `text`, weather situation = `meteotext`, impacts = `auswirkungen`, recommendations = `empfehlungen`, update = `updategrund`, each only if present; `time` = `create` | MUST |
| Q-W-AT-09 | If the detail text is missing, the warning remains visible with type, level and area, with the notice to open the complete notice at GeoSphere; the layer becomes `partial` with a count | MUST |
| Q-W-AT-10 | The detail query needs one HTTP request **per warning**: cache detail texts per warning ID and only query for new or changed warnings; upper limit per run, the rest in the next run | MUST |
| Q-W-AT-11 | Sorting: highest level first, then earliest start | MUST |
| Q-W-AT-12 | Notice contains: official warnings from GeoSphere, German original texts, current and upcoming warnings, **valid for the permanent settlement area, not for high alpine locations**, the warnings of AT-Alert with test alarms marked as such, license CC BY 4.0, area basis Statistik Austria | MUST |
| Q-W-AT-14 | **AT-Alert** via the data call of warnungen.at-alert.at (`POST /api/rpc/alert/list`, no official interface), every minute, levels `AlertLevel1` to `AlertLevel4` and `Amber` (not the test levels `Test`, `Exercise`, `MonthlyTest`). Severity: levels 1 and 2 extreme, 3 severe, 4 and Amber moderate; hazard = name of the level; category civil protection; area = states and districts the warning was sent to, the area as given; the English version the warning centres add to the text is left out | MUST |
| Q-W-AT-15 | A test of the warning system sent at a real level (Zivilschutz-Probealarm) is recognised by its title or text and shown as "Probealarm" with minor severity | MUST |
| Q-W-AT-13 | `id` = `geosphere:{warnid}:{start}:{end}`; `onset` = start; `expires` = end | MUST |

**Switzerland** (MeteoAlarm, Alertswiss)

| ID | Requirement | Prio |
|---|---|---|
| Q-W-CH-01 | Atom feed `https://feeds.meteoalarm.org/feeds/meteoalarm-legacy-atom-switzerland` (CAP fields). Source "MeteoSchweiz · MeteoAlarm" | MUST |
| Q-W-CH-02 | Mapping: `id` = `id` (fallback hash), `title` = `headline`/`title`, section description = `description`/`summary`; the German block (`language` de…) of the full CAP message behind the `id` replaces headline, event, description and adds the instruction (the feed names them in English or in the language of the region), fetched once per warning and version; `url` = link `rel="alternate"` (fallback `https://www.naturgefahren.ch/`), `time` = `updated`/`published`/`sent`, `expires`, `severity`, area (`area`) = `areaDesc`, category "Unwetter" (severe weather); `updatedAt` = `updated` of the feed | MUST |
| Q-W-CH-03 | `polygon` contains "lat,lon" pairs, which are swapped into GeoJSON (lon, lat) and completed to a closed ring; fewer than 3 points -> no area, layer `partial` | MUST |
| Q-W-CH-04 | Notice: official weather warnings via MeteoAlarm and the civil protection notices of Alertswiss are shown together; test notices are hidden | MUST |
| Q-W-CH-05 | **Alertswiss (BABS)** via the JSON the website loads (`https://www.alert.swiss/content/alertswiss-internet/de/home/_jcr_content/polyalert.alertswiss_alerts.actual.json`, no official interface), every 2 minutes. Test alerts (`testAlert`, `technicalTestAlert`) and all-clears are skipped; a notice is valid as long as the feed lists it | MUST |
| Q-W-CH-06 | Mapping Alertswiss: `title` = title (fallback event), hazard = event, source "Alertswiss · <canton>", `time` = time of the CAP `reference`, sections description and instructions (`❘` as line break), `url` = first link (fallback `https://www.alert.swiss/`), category civil protection; areas from polygons ("lat","lon") and circles (radius in km, as a 24-corner polygon) | MUST |

**All countries**

| ID | Requirement | Prio |
|---|---|---|
| Q-W-01 | Sorting by severity: `Extreme`, `Severe`, `Moderate`, `Minor`, `Unknown` (AT additionally according to Q-W-AT-11) | MUST |

### 3.2 `weather` - weather (model values)

| ID | Requirement | Prio |
|---|---|---|
| Q-WE-01 | Open-Meteo Forecast, current values `temperature_2m`, `relative_humidity_2m`, `weather_code`, `wind_speed_10m`, `precipitation`, for a **fixed list of places**, at least one per state or canton (Appendix A); one combined request per country | MUST |
| Q-WE-02 | Item per place: `title` = place name, `lat`, `lon`, `value` = temperature (°C), short text = weather text from `weather_code`, `regionIds` = region of the place, `time`, additional values (`facts`, D-16) wind (km/h), humidity (%), precipitation (mm); kind `modelValue`, whose box carries the notice "Modellwert, keine Messung" (model value, not a measurement) | MUST |
| Q-WE-03 | Weather text from WMO code: 0 "Klar" (clear), 1-3 "Bewölkt" (cloudy), up to 48 "Nebel" (fog), up to 67 "Regen" (rain), up to 77 "Schneefall" (snowfall), up to 82 "Regenschauer" (rain showers), up to 86 "Schneeschauer" (snow showers), above that "Gewitter" (thunderstorm); missing "Wetterdaten" (weather data) | MUST |
| Q-WE-04 | Value missing for individual places -> `partial` | MUST |
| Q-WE-05 | Notice: model values for N selected places, at least one model point per state/canton, point values, no regional averages or station measurements; CC BY 4.0; free interface for non-commercial use | MUST |
| Q-WE-06 | **Wind direction and gusts:** the request of Q-WE-01 additionally asks for the current values `wind_direction_10m` (degrees, direction the wind comes from) and `wind_gusts_10m` (km/h). Each place carries two more additional values (D-16) directly after wind: "Richtung" (direction) as one of the 8 German compass points `N`, `NO`, `O`, `SO`, `S`, `SW`, `W`, `NW` without unit, and "Böen" (gusts) in km/h. A compass point covers 45° centred on its direction; a value exactly on a boundary belongs to the next point clockwise. The direction is shown at any wind speed, also at 0 km/h. A missing direction or gust value, or a direction outside 0-360°, leaves only that additional value out; it does not make the layer `partial` (Q-WE-04 concerns the temperature only) | MUST [approved] |

**Acceptance criteria Q-WE-06**

- **Q-WE-06.AC01** Given any scope, when the request of the weather source is built, then its parameter `current` contains `wind_direction_10m` and `wind_gusts_10m` in addition to the values of Q-WE-01.
- **Q-WE-06.AC02** Given a place with `wind_speed_10m` 14.8, `wind_direction_10m` 225, `wind_gusts_10m` 31.3, `relative_humidity_2m` 37 and `precipitation` 0.0, when it is mapped, then its facts are, in this order: "Wind" 14.8 km/h, "Richtung" `SW` (no unit), "Böen" 31.3 km/h, "Luftfeuchte" 37 %, "Niederschlag" 0.0 mm.
- **Q-WE-06.AC03** Given the directions 0, 22, 22.5, 45, 67.4, 90, 135, 180, 202.4, 202.5, 270, 315, 337.4, 337.5 and 360°, when they are mapped, then the compass points are `N`, `N`, `NO`, `NO`, `NO`, `O`, `SO`, `S`, `S`, `SW`, `W`, `NW`, `NW`, `N` and `N`.
- **Q-WE-06.AC04** Given a place with `wind_speed_10m` 0.0 and `wind_direction_10m` 0, when it is mapped, then it carries "Richtung" `N`.
- **Q-WE-06.AC05** Given a place whose response has no `wind_direction_10m`, when it is mapped, then it has no fact "Richtung", keeps "Wind" and "Böen", and the place counts as valid (no rejection, layer not `partial` because of it).
- **Q-WE-06.AC06** Given a place whose response has no `wind_gusts_10m`, when it is mapped, then it has no fact "Böen", keeps "Wind" and "Richtung", and the place counts as valid.
- **Q-WE-06.AC07** Given a place with `wind_direction_10m` -5 or 400, when it is mapped, then it has no fact "Richtung" and keeps its other facts.

*Approved 2026-12-16. Decided with the product owner: compass text instead of an arrow, gusts as their own fact, direction also at calm, missing values only leave the fact out. Assumed without asking (AC07): a direction outside 0-360° is treated as missing rather than normalised.*

| ID | Requirement | Prio |
|---|---|---|
| Q-WE-07 | **Wind in the tooltip:** of the additional values of a place, "Wind", "Richtung" and "Böen" are marked for the tooltip (D-16, K-07); "Luftfeuchte" and "Niederschlag" are not. No other layer marks additional values so far | MUST [approved] |

**Acceptance criteria Q-WE-07 and the changes to D-16, K-07**

- **Q-WE-07.AC01** Given a place with the values of Q-WE-06.AC02, when it is mapped, then the facts "Wind", "Richtung" and "Böen" carry `tooltip: true`, and "Luftfeuchte" and "Niederschlag" carry no `tooltip`.
- **Q-WE-07.AC02** Given this place in the snapshot, when the pointer rests on it on the map, then the tooltip shows the lines "Wien", "23,6 °C · Klar", "Wind 14,8 km/h · Richtung SW · Böen 31,3 km/h", "Modellwert, keine Messung" and the source line, in this order.
- **Q-WE-07.AC03** Given a place without "Richtung" (Q-WE-06.AC05), when its tooltip is shown, then the wind line is "Wind 14,8 km/h · Böen 31,3 km/h".
- **Q-WE-07.AC04** Given an item without any fact marked for the tooltip (e.g. a weather snapshot written before this change, or an air quality place), when its tooltip is shown, then it has no additional line and is otherwise unchanged.
- **Q-WE-07.AC05** Given a marked fact whose text value is `<b>SW</b>`, when its tooltip is shown, then the text appears escaped, not as markup.

*Approved 2026-12-16, asked for by the product owner: only the wind line for weather in the tooltip. The line uses the labels of the box ("Richtung SW") instead of a sentence ("aus SW"), so that tooltip and box keep the same wording (U-83). Label of the direction shortened from "Windrichtung" to "Richtung" on the same day (wording only, same criteria).*

### 3.3 `air` - air quality (model values)

| ID | Requirement | Prio |
|---|---|---|
| Q-AI-01 | Open-Meteo Air Quality API, current values `european_aqi`, `pm2_5`, `pm10`, for the same places as `weather` | MUST |
| Q-AI-02 | Kind `modelValue`: `value` = EU AQI, unit "EU-AQI", short text = classification (Q-AI-03); additional values PM2.5 and PM10 (µg/m³); source "CAMS · Open-Meteo" | MUST |
| Q-AI-03 | Classification: ≤ 20 "Gut" (good), ≤ 40 "Ausreichend" (fair), ≤ 60 "Mäßig" (moderate), ≤ 80 "Schlecht" (poor), ≤ 100 "Sehr schlecht" (very poor), above that "Extrem schlecht" (extremely poor) | MUST [approved] |
| Q-AI-04 | Notice and `partial` rule as for `weather` | MUST |

### 3.4 `water` - water gauges

**Germany** (WSV · PEGELONLINE)

| ID | Requirement | Prio |
|---|---|---|
| Q-WA-DE-01 | `stations.json?includeTimeseries=true&includeCurrentMeasurement=true`; per station the time series `W` (water level) with current measured value and coordinates | MUST |
| Q-WA-DE-02 | The response (measured at around 0.75 MB) contains all time series of all stations: **only the time series `W` and the required fields** are taken over | MUST |
| Q-WA-DE-03 | Item: `title` = station name · water body, `value` + `unit` (cm), `time`, `url` = `https://www.pegelonline.wsv.de/gast/stammdaten?pegelnr={Nummer}`, kind `measurement`, measured quantity water level, reference "über lokalem Pegelnullpunkt" (above local gauge zero), assessment according to B-10 | MUST |
| Q-WA-DE-04 | Notice per layer: water level above local gauge zero, unchecked raw data, no height value comparable across countries | MUST |

**Austria** (Hydrographie Österreich · eHYD)

| ID | Requirement | Prio |
|---|---|---|
| Q-WA-AT-01 | `https://ehyd.gv.at/services/PegelAktuell` (FeatureCollection) | MUST |
| Q-WA-AT-02 | Item: `id` = `hzbnr`, `title` = measuring point · water body, `value` from `wert` (decimal comma), `unit` = `einheit`, `time` = `zp` in **Europe/Vienna** converted to UTC, `url` = `internet` (fallback eHYD), kind `measurement`, measured quantity discharge for parameter `Q`, otherwise water level (reference "über lokalem Pegelnullpunkt"); assessment according to B-11 from `gesamtcode` | MUST |
| Q-WA-AT-03 | Notice: current, unchecked data; water level and discharge are different measured quantities; field `hd` (hydrographic service) per station | MUST |

**Switzerland** (BAFU · LINDAS)

| ID | Requirement | Prio |
|---|---|---|
| Q-WA-CH-01 | SPARQL query to `https://lindas.admin.ch/query`, graph `https://lindas.admin.ch/foen/hydro`: station (ID, name, water body, WKT point), measurement time, water level, discharge, water temperature, danger level. Complete, only the **most recent** observation per station | MUST |
| Q-WA-CH-02 | `value` = water level (m a.s.l.) or, if not present, discharge (m³/s); without either, no item. Kind `measurement`, measured quantity water level (reference "Meter über Meer", meters above sea level) or discharge. Additional values (`facts`): discharge, water temperature, where available; the BAFU danger level is the original level in the assessment | MUST |
| Q-WA-CH-03 | Notice: water level in meters above sea level, **do not compare with gauges above local zero**; unchecked BAFU measured values via LINDAS; `url` = `https://www.hydrodaten.admin.ch/de/aktuelle-lage` | MUST |
| Q-WA-CH-04 | Assessment according to B-12 from the danger level | MUST |

**All countries**

| ID | Requirement | Prio |
|---|---|---|
| Q-WA-01 | Notice: orange/red follow station-specific WSV/eHYD/BAFU classifications; gray = assessment missing or measured value older than 6 hours; the colors do not replace an official flood warning | MUST |

### 3.5 `radiation` - radiation (gamma ambient dose rate)

| ID | Requirement | Prio |
|---|---|---|
| Q-RA-01 | BfS/IMIS WFS `https://www.imis.bfs.de/ogc/opendata/ows`: DE `opendata:odlinfo_odl_1h_latest`; AT from the Strahlenfrühwarnsystem (BMLUK/Umweltbundesamt, since 2026-10-02, see 1.1); CH from the NADAM probes of the Nationale Alarmzentrale: the hourly means of each probe, `https://www.naz.ch/shared/HOUR/<station>_de.html`, the newest hour with a value (`time` = end of that hour), nSv/h converted to µSv/h, positions from the station lists of MeteoSwiss *(changed 2026-12-12: the BfS removed `opendata:eurdep_latestValue`, the EURDEP feed used before, on 2026-11-18; the probes around the nuclear power plants, MADUK, are no longer included)* | MUST |
| Q-RA-02 | Only stations with `site_status = 1`, a valid, non-negative value and coordinates | MUST |
| Q-RA-03 | Item: `id`, `title` = station name, `value` + `unit`, `time` = `end_measure`, kind `measurement`, measured quantity ODL, reference = averaging period (`duration`), `url` = country-specific info page (Appendix A), assessment according to B-13 | MUST |
| Q-RA-04 | Notice (once per layer): gamma ambient dose rate; natural radiation depends on location and weather; colors are **display thresholds, not official alarm levels**; rain and local peculiarities can cause elevated values; gray = no current assessment | MUST |
| Q-RA-05 | `stats` contains the color scale: threshold "elevated", threshold "high", unit µSv/h, maximum age 12 h, origin `display` | MUST |
| Q-RA-06 | Source: DE "BfS · ODL", AT "Umweltbundesamt · Strahlenfrühwarnsystem", CH "NAZ · NADAM" | MUST |

### 3.6 `space` - space weather

| ID | Requirement | Prio |
|---|---|---|
| Q-SP-01 | NOAA SWPC: planetary Kp index (`noaa-planetary-k-index.json`) and NOAA scales (`noaa-scales.json`) | MUST |
| Q-SP-02 | **Country-independent**: one snapshot for all countries | MUST |
| Q-SP-03 | Items of kind `index`: last Kp value (scale 0-9, time, history, description "estimated planetary geomagnetic activity index 0-9, 3-hour intervals, no local measurement") and per scale G (geomagnetic storm), R (shortwave radio blackouts), S (solar radiation storm) with level 0-5; for S the notice that particles in space are meant, not the gamma measuring stations on the ground | MUST |
| Q-SP-04 | `stats`: current Kp, **history of the last 16 Kp values**, G, R, S | MUST |
| Q-SP-05 | One of the two sub-sources or a scale missing -> `partial` | MUST |
| Q-SP-06 | Notice: global geomagnetic activity, possible shortwave impairments, **no guarantee** for local radio, mobile network or GNSS availability | MUST |

### 3.7 `nature` - natural hazards (earthquakes)

| ID | Requirement | Prio |
|---|---|---|
| Q-NA-01 | USGS FDSN Event API (GeoJSON), earthquakes of the **last 7 days** in the bounding rectangle of the country borders plus a 0.5° margin, newest first, at most 150 | MUST |
| Q-NA-02 | Item: `title` "Erdbeben · <place>", kind `earthquake`: magnitude, depth (km), location description (USGS `place` in German: directions, "of" and the countries around DACH translated, e.g. "0 km NNW von Baumkirchen, Österreich"), `lat`, `lon`, `time`, `url`; `updatedAt` = `metadata.generated` | MUST |
| Q-NA-03 | Notice: country surroundings including border areas, no complete coverage of small local quakes; for further natural hazards refer to weather warnings, gauges and the linked avalanche and hazard portals | MUST |
| Q-NA-04 | An empty result is **valid** (no quakes), not an error | MUST |

### 3.8 `traffic` - traffic

| ID | Requirement | Prio |
|---|---|---|
| Q-TR-DE-01 | Autobahn API `https://verkehr.autobahn.de/o/autobahn/{Autobahn}/services/warning` for the motorways A1-A10, A81, A93 | MUST [approved; selection] |
| Q-TR-DE-02 | Item: `id` = `identifier`, kind `trafficNotice`: `title` = title, route = subtitle, description from the description lines, start = `startTimestamp`, `lat`/`lon` from `point` ("lat,lon"), category "Verkehr" (traffic), source "Autobahn GmbH" | MUST |
| Q-TR-DE-03 | Individual motorways not reachable -> `partial`; all not reachable -> failure. Notice: only selected motorways, no complete traffic or infrastructure situation | MUST |
| Q-TR-AT-01 | ÖAMTC GeoRSS, German feed `https://www.oeamtc.at/verkehrsservice/output/rss/oeamtc_verkehrsservice_oesterreich.xml` | MUST |
| Q-TR-AT-02 | Item: `id` = `guid` (fallback hash), kind `trafficNotice`: `title` (fallback "Verkehrsmeldung · ÖAMTC"), description = `description`, `url` = `link`, `time` = `pubDate`/`date`, position from `georss:point` or `georss:line` (pairs "lat lon"); with more than one point, line as GeoJSON `LineString`; `updatedAt` = `lastBuildDate`/`pubDate` of the channel | MUST |
| Q-TR-AT-03 | Notice: current and planned notices (German feed of the ÖAMTC); only notices with coordinates appear on the map; no statement about power or mobile networks | MUST |
| Q-TR-CH-01 | Until a plugin with its access data exists (ASTRA · opentransportdata.swiss, API key and TMC location table), no data; snapshot with status `setup` and a notice that a data access must be set up for Swiss real-time traffic data; reference to TCS traffic info | MUST |

### 3.9 `news` - news

| ID | Requirement | Prio |
|---|---|---|
| Q-NE-01 | RSS/Atom: ORF.at (`https://rss.orf.at/news.xml`), tagesschau.de (`.../alle-meldungen-100~rss2.xml`), SRF News (`https://www.srf.ch/news/bnf/rss/1646`) | MUST |
| Q-NE-02 | **Fetch country-independently** (one fetch per feed). The order/weighting per country (AT: ORF first, CH: SRF, DE: tagesschau) is produced in the client or as a view per country | MUST |
| Q-NE-03 | Only notices of the **last 72 hours**, with a valid URL and one of the categories from Q-NE-04; at most 45 notices, newest first; duplicate = same URL | MUST |
| Q-NE-04 | *(Changed and approved 2026-12-13: applies to a notice the language model gave no answer for, Q-NE-08)* Topic assignment by keyword in title and description (case-insensitive, order of checking = precedence): **"Infrastruktur"** (infrastructure: Sabotage, Cyberangriff, Hackerangriff, Stromausfall, Blackout, Netzausfall, Versorgungsausfall, Explosion), **"Unwetter"** (severe weather: Unwetter, Starkregen, Hochwasser, Überschwemm..., Überflut..., Sturm, Hurrikan, Orkan, Taifun, Tornado, Lawine, Erdbeben, Waldbrand, Dürre, Trockenperiode, Hitze), **"Konflikte"** (conflicts: Krieg, Ukrain..., Russland, russisch, Rakete, Drohnen, Angriff, Israel, Iran, Gaza, NATO, Terror, Konflikt, Waffen). Notices without a category are dropped | MUST [approved] |
| Q-NE-05 | Item: `id` (`guid`/`id`, fallback URL), `title`, `url`, `source` (feed name), `time`, `category`, `matches` (Q-NE-07) | MUST [approved] |
| Q-NE-06 | Notice: headlines automatically filtered by topic; international notices remain visible in every country view; **no guarantee of completeness or independent confirmation of breaking news**; if individual feeds fail, `partial` | MUST |
| Q-NE-07 | **Matches of the topic assignment:** every news item carries the words that led to its category, so that the assignment can be traced (U-85). `matches` is a non-empty list of `{ word, in }`: `word` is the whole word of the text in which a keyword of the **assigned** category (Q-NE-04) was found, as written in the text; `in` is `title` or `description`. Keywords of categories that lost by precedence are not listed. At most 5 entries, without duplicates. The assignment itself (Q-NE-04) does not change. *(Added and approved 2026-12-13: when the language model assigned the topic, `matches` holds the words it named as decisive, AC09 and AC10)* | MUST [approved] |
| Q-NE-08 | **Topic assignment by language model** (2026-12-13): when a language model is available (F-21), it assigns each notice to exactly one of the three topics of Q-NE-04 or to none, by the definitions of Q-NE-09; a notice without topic is dropped (Q-NE-03). For a notice the model gives no answer for, whatever the reason, the keywords of Q-NE-04 apply in this run; a failing model never keeps the feeds from being delivered. Whether the model or the keywords assigned a notice is not shown and not part of the contract | SHOULD [approved] |
| Q-NE-09 | **Definitions of the topics** for the language model (the instruction contains them as written here): **Infrastruktur**: outages of supply (power, gas, water, heating), transport and communication; attacks on infrastructure (sabotage, drones over facilities); cyberattacks, also without outage; industrial accidents (explosion, fire, release of substances). Not: ordinary traffic disruptions (congestion, construction, single delays). **Unwetter**: severe weather and natural hazards in DE, AT or CH (storm, heavy rain, flood, low water with consequences, snow, black ice including accidents caused by it, heat, drought, forest fire, avalanche, earthquake, landslide). **Konflikte**: wars and armed conflicts everywhere, including attacks on civilian targets and infrastructure in a war; major terror attacks; severe violent crimes in DE, AT or CH (shootings, stabbings, rampages), not trials or verdicts; politics about a war only when it changes the situation (ceasefire, negotiations, military aid), not sanctions, sport bans or statements. Events outside DE, AT and CH other than wars count only with consequences for DE, AT or CH. Everything else: no topic | SHOULD [approved] |
| Q-NE-10 | **Each notice once:** the answer of the model for a notice (also "no topic") is kept for 7 days, keyed by `id`, title and description; within that time the notice is not sent again. A notice whose answer was missing or invalid is sent again in the next run, at most 3 times; a request that failed as a whole does not count | SHOULD [approved] |
| Q-NE-11 | **What is sent:** at most 25 notices per request, newest first; the rest waits for the next run and gets the keywords until then. Which notices are sent is configurable (`layers.news.settings.modelScope`): `all` (default) sends every notice of the last 72 hours; `keywordMatches` sends only notices that the keywords of Q-NE-04 put into a topic | SHOULD [approved] |

**Acceptance criteria Q-NE-07** (a *word* is the longest run of letters, digits and hyphens around the keyword, without leading or trailing hyphens)

- **Q-NE-07.AC01** Given title "SpaceX fängt Riesen-Rakete Starship erstmals wieder auf" and an empty description, when the notice is mapped, then its category is `conflict` and `matches` is `[{ word: "Riesen-Rakete", in: "title" }]`.
- **Q-NE-07.AC02** Given title "Bahn zieht positive Bilanz zu Alkoholverbot an Bahnhöfen" and description "Weniger Angriffe auf Personal", when the notice is mapped, then `matches` is `[{ word: "Angriffe", in: "description" }]`.
- **Q-NE-07.AC03** Given a keyword occurs inside a compound, e.g. title "Drohnenangriff auf Kiew", then the whole compound is the word: `[{ word: "Drohnenangriff", in: "title" }]` (one entry, although two keywords match in it).
- **Q-NE-07.AC04** Given title "Hochwasser im Süden, Angriff abgewehrt" (category `weather` by precedence), then `matches` lists only "Hochwasser", not "Angriff".
- **Q-NE-07.AC05** Given the same word occurs several times, in any letter case, in title and description, then it is listed once, with the spelling and `in` of its first occurrence; the title is read before the description.
- **Q-NE-07.AC06** Given more than 5 different matching words, then `matches` holds the first 5 in reading order (title, then description).
- **Q-NE-07.AC07** Given words that are excluded by Q-NE-04 (e.g. "Tarifkonflikt", "Kostenexplosion", "Sturm Graz"), then they never appear in `matches`.
- **Q-NE-07.AC08** Given a news item without `matches` or with an empty `matches`, then the snapshot does not satisfy the contract.
- **Q-NE-07.AC09** Given the model assigned "Schüsse in Berlin-Neukölln" (title) and description "Zwei Menschen verletzt" to `conflict` and named "Schüsse" and "verletzt" as decisive, then `matches` is `[{ word: "Schüsse", in: "title" }, { word: "verletzt", in: "description" }]`; the rules for words of AC05 and AC06 apply.
- **Q-NE-07.AC10** Given the model named only words that do not occur as words in title or description (e.g. "Schießerei"), then its answer for this notice counts as invalid (Q-NE-08.AC05).

**Acceptance criteria Q-NE-08**

- **Q-NE-08.AC01** Given an available model that assigns "Schüsse in Berlin-Neukölln" to `conflict`, when the notice is mapped, then its category is `conflict`, although no keyword of Q-NE-04 occurs.
- **Q-NE-08.AC02** Given an available model that assigns "SpaceX fängt Riesen-Rakete Starship erstmals wieder auf" to no topic, then the notice is dropped, although the keyword "Rakete" occurs.
- **Q-NE-08.AC03** Given no model is configured, then every notice is assigned by Q-NE-04 as before.
- **Q-NE-08.AC04** Given the request fails as a whole (F-21.AC04, F-22), then every notice of the request is assigned by Q-NE-04, and the layer is not `partial` because of it.
- **Q-NE-08.AC05** Given the answer lacks a notice, names a topic other than the three, or is invalid for a notice (Q-NE-07.AC10), then that notice is assigned by Q-NE-04 and the others keep the answer of the model.

**Acceptance criteria Q-NE-09**

- **Q-NE-09.AC01** Given a request for the topic assignment, then its instruction contains the definitions of Q-NE-09 word for word and names the answers `infrastructure`, `weather`, `conflict` and `none`.

**Acceptance criteria Q-NE-10**

- **Q-NE-10.AC01** Given the model answered for a notice in an earlier run less than 7 days ago, and `id`, title and description are unchanged, when the feed is fetched again, then the notice is not sent and gets the kept answer.
- **Q-NE-10.AC02** Given the kept answer is "no topic", then the notice stays dropped without a request.
- **Q-NE-10.AC03** Given title or description of the notice changed, then it is sent again.
- **Q-NE-10.AC04** Given the answer was kept 7 days ago or longer, then the notice is sent again.
- **Q-NE-10.AC05** Given a notice got the keywords because the whole request failed, then it is sent in the next run, however often that happened.
- **Q-NE-10.AC06** Given the answer was missing or invalid for a notice in 3 runs, then it is not sent again and keeps the keywords.
- **Q-NE-10.AC07** Given the kept answers cannot be read or written (e.g. no write permission in the plugin store), when the feed is fetched, then its notices are still delivered with the topics of this run (model answers, else keywords), and the log names the cause (`news.topicMemoryFailed`).

**Acceptance criteria Q-NE-11**

- **Q-NE-11.AC01** Given 30 notices of a feed need an answer, then one request carries the 25 newest; the other 5 get the keywords in this run and are sent in the next.
- **Q-NE-11.AC02** Given no notice needs an answer, then no request is sent.
- **Q-NE-11.AC03** Given `modelScope` `keywordMatches`, then only notices that Q-NE-04 puts into a topic are sent; the others are dropped without a request.
- **Q-NE-11.AC04** Given `modelScope` is not configured, then `all` applies; another value than `all` or `keywordMatches` is refused by `fetcher.php check`.

---

### 3.10 `pollen` - pollen (model values)

| ID | Requirement | Prio |
|---|---|---|
| Q-PO-01 | Open-Meteo Air Quality API, current values `alder_pollen`, `birch_pollen`, `grass_pollen`, `mugwort_pollen`, `olive_pollen`, `ragweed_pollen` (CAMS, grains/m³), for the same places as `weather`, in the countries and the border zone | MUST |
| Q-PO-02 | Kind `modelValue`: `value` = concentration of the strongest type, unit "Pollen/m³", short text = the strongest type ("vor allem Beifuß"), or "keine Pollen im Modell" when all are 0; every type as an additional value; source "CAMS · Open-Meteo" | MUST |
| Q-PO-03 | No health classification: the model values are shown as they are; the notice says so and that they are point values of a model, not measurements | MUST |
| Q-PO-04 | `partial` rule as for `weather`; inactive by default, list view measurements | MUST |

### 3.11 `itsecurity` - IT security (advisories of the national authorities)

> **Status: Approved by the product owner on 2026-12-20**, as were the criteria added while deriving the test cases (Q-IT-02.AC01, Q-IT-07.AC03, Q-IT-08.AC04, Q-IT-09.AC01).

A layer like the others, with one difference: nothing of it is on the map. It is shown only in a view of its own, "IT-Security" (U-37).

| ID | Requirement | Prio |
|---|---|---|
| Q-IT-01 | **Layer** `itsecurity`, display name "IT-Security", scopes DE, AT, CH. Not on the map, no region filter, no tile in "Messwerte im Überblick", no map notice, no short notice about new entries, no effect on the situation level (`api/situation.php`). It is not in the layer list (U-20) and not among the saved active layers (U-60) | MUST |
| Q-IT-02 | **Kind `advisory`** (D-11): besides the common fields (D-10: `id`, `title`, `url`, `source`, `time`) the optional fields `summary` (short text of the source, plain text, D-14) and `reference` (the number the issuer gives the advisory, e.g. `WID-TW-2026-0413`). No location, `regionIds` empty | MUST |
| Q-IT-03 | **DE, BSI Cyber-Sicherheitswarnungen** (RSS `https://www.bsi.bund.de/SiteGlobals/Functions/RSSFeed/RSSNewsfeed/RSSNewsfeed_CSW.xml`): `id` = `guid`, `title` as delivered, `url` = `link`, `time` = `pubDate`, source "BSI"; no `summary` (the feed has none) | MUST |
| Q-IT-04 | **DE, BSI Bürger-CERT** (RSS `https://wid.cert-bund.de/content/public/buergercert/rss`): `id` and `reference` = `id` of the entry, `title`, `summary` = `description`, `url` = `link`, `time` = `pubDate`, source "BSI Bürger-CERT" | MUST |
| Q-IT-05 | **AT, CERT.at Warnungen** (RSS `https://www.cert.at/cert-at.de.warnings.rss_2.0.xml`): `id` = `guid`, `title`, `url` = `link`, `time` = `pubDate`, source "CERT.at". No `summary`: CERT.at publishes no terms for reuse, so only headline, link and time are shown (as for the news, 3.9) | MUST |
| Q-IT-06 | **CH, BACS "Aktuelle Vorfälle"** (web page `https://www.bacs.admin.ch/de/aktuelle-vorfaelle`; the BACS offers no feed): per entry `title`, `url` = the address of the entry, `id` = that address, `time` = the date of the entry at 00:00 Europe/Zurich (D-18), source "BACS". No `summary`: the federal legal notice requires prior written consent for reproduction | MUST |
| Q-IT-07 | Only advisories of the **last 30 days** (`time`), newest first; duplicate = same `id` (Q-03). An advisory has no end: Q-00 does not apply | MUST |
| Q-IT-08 | **Failures:** DE has two sources: if one fails, DE is `partial` with the other (Q-01). A feed that cannot be read, or the BACS page without a single readable entry (its structure has changed), is a failed fetch; the last good state remains (F-05). A readable source without an advisory of the last 30 days is not a failure: the list is empty | MUST |
| Q-IT-09 | **Intervals:** every source is fetched every 30 minutes, one request per run | SHOULD |
| U-37 | **View "IT-Security":** a fourth tab after "Warnungen" (U-02), in the address `view=itsecurity` (U-62). It works like "Warnungen" (U-30 to U-36): text filter, status line, boxes, incremental loading, empty states, layer notice below the list; without the selection of a layer, as the view has one. The country selection applies, the region selection has no effect here | MUST |
| U-38 | **Box of the kind `advisory`** (U-80 to U-84): header "IT-Security" and time, title, `summary` where the item has one, `reference` where it has one, source with the link to the original. No "Auf Karte anzeigen". Compact and detailed (detail sheet) show the same content | MUST |
| R-07 | **Terms in the README:** the section "Terms of use of the data sources" lists the four sources with their plugin id, data, licence and terms and "Use allowed?": BSI (both feeds) "yes, under the terms" (non-commercial use serving IT security, source named; a commercial installation needs an agreement with the BSI), CERT.at "unclear" (no terms published), BACS "only with written consent" (federal legal notice). For CERT.at and BACS it tells the operator to ask the provider for consent before going live, or to switch the source off in `config.php` | MUST |

**Changes to existing requirements (approved with this section, applied 2026-12-20)**

- **1.1** matrix: row `itsecurity`, "IT-Security": DE BSI (Cyber-Sicherheitswarnungen, Bürger-CERT), AT CERT.at, CH BACS.
- **D-11** table of kinds: row `advisory` (Q-IT-02), layer `itsecurity`.
- **U-02**: fourth view "IT-Security" (layer `itsecurity`).
- **U-20**: the layer list is without `news` and `itsecurity`; the counter "aktiv / gesamt" counts only the layers of the list.
- **U-62**: `view` also takes `itsecurity`.
- **U-80**: content of the box of the kind `advisory` (U-38).

**Acceptance criteria Q-IT-01 to Q-IT-09, U-37, U-38, R-07**

- **Q-IT-01.AC01** Given the layer `itsecurity` with advisories for DE, when a visitor opens "Lagekarte", then the layer list has no entry "IT-Security", the map shows nothing of the layer and "Messwerte im Überblick" has no tile for it.
- **Q-IT-01.AC02** Given a new BSI advisory, when `api/situation.php` is asked for DE, then the situation level is the same as without it.
- **Q-IT-03.AC01** Given the feed entry with `guid` and `link` `https://www.bsi.bund.de/SharedDocs/Cybersicherheitswarnungen/DE/2026/2026-315732-1032_bits.html`, title "Version 1.0: Microsoft Internet Information Services (IIS) - Neue Schwachstelle wird aktiv ausgenutzt" and `pubDate` `Fri, 11 Dec 2026 12:25:00 +0100`, then DE has an item of kind `advisory` with that id, title and url, `time` `2026-12-11T11:25:00Z`, source "BSI" and no `summary`.
- **Q-IT-04.AC01** Given the feed entry with `id` `WID-TW-2026-0413`, title "DrayTek Vigor: Mehrere Schwachstellen", a description and `pubDate` `Fri, 18 Dec 2026 12:40:46 GMT`, then DE has an item with id and `reference` `WID-TW-2026-0413`, that title, the description as `summary`, `time` `2026-12-18T12:40:46Z` and source "BSI Bürger-CERT".
- **Q-IT-05.AC01** Given a CERT.at entry with title, link, `pubDate` `Thu, 10 Dec 2026 22:01:17 GMT` and a description of several paragraphs, then AT has an item with that title and link, `time` `2026-12-10T22:01:17Z`, source "CERT.at" and no `summary`.
- **Q-IT-06.AC01** Given the BACS page with the entry "18. November 2026", title "Java4Shell: Kritische Schwachstelle in Java - Sicherheits-Updates sofort einspielen" and a summary, then CH has an item with that title, the address of the entry as url and id, `time` `2026-11-17T23:00:00Z`, source "BACS" and no `summary`.
- **Q-IT-07.AC01** Given now is `2026-12-20T10:00:00Z` and advisories of `2026-11-20T10:00:01Z` and `2026-11-20T09:59:59Z`, then the first is delivered and the second is not.
- **Q-IT-07.AC02** Given three advisories of 18, 11 and 14 December, then they are delivered in the order 18, 14, 11.
- **Q-IT-08.AC01** Given the Bürger-CERT feed answers with an error and the Cyber-Sicherheitswarnungen feed is read, then DE has the status `partial` and the items of the second.
- **Q-IT-08.AC02** Given the BACS page is delivered but no entry can be read from it, then the fetch of CH is failed and the items of the last good state remain.
- **Q-IT-08.AC03** Given the CERT.at feed is read and its newest entry is 45 days old, then AT has the status `ok` and no items.
- **Q-IT-02.AC01** (added and approved 2026-12-20 while deriving the test cases) Given a Bürger-CERT description `Mehrere &lt;b&gt;Schwachstellen&lt;/b&gt; in  Chrome &amp; Edge`, then the `summary` is "Mehrere Schwachstellen in Chrome & Edge".
- **Q-IT-07.AC03** (added and approved 2026-12-20) Given now is `2026-12-20T10:00:00Z` and an advisory of exactly `2026-11-20T10:00:00Z`, then it is delivered.
- **Q-IT-08.AC04** (added and approved 2026-12-20) Given a feed with three entries of which one has no title and one has the link `javascript:alert(1)`, then only the third is delivered and the fetch is not failed.
- **Q-IT-09.AC01** (added and approved 2026-12-20) Given a source was fetched 29 minutes ago, when the fetcher runs, then it sends no request to it; given 30 minutes ago, then it sends exactly one.
- **U-37.AC01** Given the layer `itsecurity`, then the page head shows the tabs "Lagekarte", "Messwerte", "Warnungen", "IT-Security" in this order.
- **U-37.AC02** Given the address `?country=AT&view=itsecurity`, when the page opens, then the view "IT-Security" shows the advisories of AT, and no selection of a layer.
- **U-37.AC03** Given country DE with region `DE-BY` selected, when the visitor opens "IT-Security", then the list shows all advisories of DE.
- **U-37.AC04** Given advisories "DrayTek Vigor: Mehrere Schwachstellen" and "Google Chrome: Mehrere Schwachstellen", when the visitor types "chrome" into the text filter, then only the second is shown.
- **U-37.AC05** Given AT without an advisory of the last 30 days, then the view shows the empty state "Keine Einträge im abgefragten Umfang" and the layer notice.
- **U-38.AC01** Given the item of Q-IT-04.AC01, then its box shows "IT-Security", the time, the title, the summary, "WID-TW-2026-0413", "BSI Bürger-CERT" and the link to the original, and no "Auf Karte anzeigen".
- **U-38.AC02** Given the item of Q-IT-05.AC01, then its box shows no summary and no reference.
- **R-07.AC01** Given the README, then its terms section has one row each for the plugins of Q-IT-03 to Q-IT-06, and the rows of CERT.at and BACS say that the operator has to ask for consent or switch the source off.

*Approved 2026-12-20. Decided with the product owner: a data source like the others without map integration; an own view "IT-Security" that follows "Warnungen"; no entry in the layer list; sources BSI, CERT.at and BACS, BACS although it needs consent, with a notice to operators in the README. Assumed without asking: the layer id `itsecurity` and the kind `advisory`; the two BSI feeds without the CERT-Bund advisories for administrators (over 100 entries a day); 30 days (at 14 days AT and CH would mostly be empty); the short text only for the Bürger-CERT (BSI terms allow quoting with the source; CERT.at and BACS: headline, link and time); the title of the BSI warnings with its "Version 1.0: " as delivered; the BACS date as 00:00 Europe/Zurich; an interval of 30 minutes; no language model. Terms checked 2026-12-20: bsi.bund.de "Nutzungsbedingungen"; cert.at imprint and disclaimer (no statement on reuse); admin.ch "Rechtliches" (prior written consent); the terms page of wid.cert-bund.de could not be read.*

#### Change 1 to 3.11: warning level

> **Status: Approved by the product owner on 2026-12-20.** The criteria Q-IT-11.AC08, Q-IT-11.AC09 and U-38.AC06, added while deriving the test cases, were approved the same day.

The advisories get the level their issuer gives them. Two sources deliver one: the pages of the BSI Cyber-Sicherheitswarnungen, and the CERT-Bund advisories, which become a third source of DE.

| ID | Requirement | Prio |
|---|---|---|
| Q-IT-02 | *(changed)* The kind `advisory` gets a third optional field, `level`: the level the issuer gives the advisory, as its `rank` on the issuer's own scale (1 to 4, 4 the highest) and its `label`, the wording shown. The scales of different issuers are not converted into each other | MUST |
| Q-IT-10 | **Level of the BSI Cyber-Sicherheitswarnungen:** for each warning of the last 30 days its page (`link`) is fetched and "Kritikalität N" read from it. `rank` = N, `label` = "Kritikalität N / Farbe" with 1 Grau, 2 Gelb, 3 Orange, 4 Rot. A page that cannot be fetched or read, or a number outside 1 to 4, leaves the warning without a level; it is not a failed fetch and does not make DE `partial` | MUST |
| Q-IT-11 | **DE, CERT-Bund advisories** (JSON `https://wid.cert-bund.de/content/public/securityAdvisory?size=1000&sort=published,desc`, further pages with `page`): only advisories with `classification` `kritisch`, and only of the **last 7 days** (instead of the 30 days of Q-IT-07). `id` and `reference` = `name`, `title`, `url` = `https://wid.cert-bund.de/portal/wid/securityadvisory?name=<name>`, `time` = `published`, source "CERT-Bund", `level` with `rank` 4 and `label` "kritisch"; no `summary` (the interface has none). An advisory appears once, with its latest `published`, whether new or updated. Pages are fetched until one ends with an entry older than 7 days, at most 3 per run | MUST |
| Q-IT-08 | *(extended)* DE has three sources: if the CERT-Bund interface fails or its answer cannot be read, DE is `partial` with the items of the others | MUST |
| Q-IT-09 | *(changed)* Every source is fetched every 30 minutes. One request per run, except: the BSI Cyber-Sicherheitswarnungen one more per warning of the last 30 days (Q-IT-10), CERT-Bund up to 3 (Q-IT-11) | SHOULD |
| U-37 | *(extended)* The text filter also matches the `label` of the level | MUST |
| U-38 | *(extended)* The box shows the `label` of the level as a badge next to the title area, coloured by `rank` (1 grey, 2 yellow, 3 orange, 4 red); an advisory without a level has no badge. The order of the list stays newest first, whatever the level | MUST |
| R-07 | *(extended)* A fifth row for the plugin of the CERT-Bund advisories: BSI terms, "yes, under the terms" | MUST |

**Acceptance criteria of change 1** (now is `2026-12-20T10:00:00Z` unless stated)

- **Q-IT-10.AC01** *(retired by change 2)* Given the warning of Q-IT-03.AC01 and its page with `<div class="riskLevel"><p>Kritikalität 2</p></div>`, then the item has `level` with `rank` 2 and `label` "Kritikalität 2 / Gelb".
- **Q-IT-10.AC02** *(retired by change 2)* Given pages with "Kritikalität 1", "Kritikalität 3" and "Kritikalität 4", then the labels are "Kritikalität 1 / Grau", "Kritikalität 3 / Orange" and "Kritikalität 4 / Rot".
- **Q-IT-10.AC03** Given the page of a warning answers with HTTP 500, then the warning is delivered without `level` and DE has the status `ok`.
- **Q-IT-10.AC04** Given the page of a warning has no "Kritikalität", or "Kritikalität 7", then the warning is delivered without `level` and DE has the status `ok`.
- **Q-IT-10.AC05** Given the feed with one warning of 11 December 2026 and one of 5 November 2026, when DE is fetched, then exactly one page is requested, that of the first.
- **Q-IT-11.AC01** Given the advisory `WID-SEC-2026-5413`, "ServiceNow AI Platform: Mehrere Schwachstellen", `classification` `kritisch`, `published` `2026-12-18T12:20:47.231Z`, then DE has an item of kind `advisory` with id and `reference` `WID-SEC-2026-5413`, that title, url `https://wid.cert-bund.de/portal/wid/securityadvisory?name=WID-SEC-2026-5413`, `time` `2026-12-18T12:20:47Z`, source "CERT-Bund", `level` `rank` 4 and `label` "kritisch", and no `summary`.
- **Q-IT-11.AC02** Given the advisory `WID-SEC-2026-5424` with `classification` `hoch` (and likewise `mittel`, `niedrig`), then DE has no item for it.
- **Q-IT-11.AC03** Given critical advisories published at `2026-12-13T10:00:00Z` and at `2026-12-13T09:59:59Z`, then the first is delivered and the second is not.
- **Q-IT-11.AC04** Given the first page ends with an entry of 15 December 2026, when DE is fetched, then the second page is requested; given the second page ends with an entry of 12 December 2026, then no third page is requested.
- **Q-IT-11.AC05** Given three pages that all end with entries of the last 7 days, when DE is fetched, then no fourth page is requested and the critical advisories of the three pages are delivered.
- **Q-IT-11.AC06** Given the CERT-Bund interface answers with HTTP 500, or with a body that is not its JSON, and the two feeds are read, then DE has the status `partial` and the items of the two feeds.
- **Q-IT-11.AC07** Given a Bürger-CERT warning of 25 November 2026 and a critical CERT-Bund advisory of 12 December 2026 08:00 UTC, then the Bürger-CERT warning is delivered (30 days) and the advisory is not (7 days).
- **U-37.AC06** *(retired by change 2)* Given a BSI warning with the level "Kritikalität 2 / Gelb" and a CERT-Bund advisory with the level "kritisch", when the visitor types "gelb" into the text filter, then only the BSI warning is shown.
- **U-38.AC03** *(retired by change 2)* Given the item of Q-IT-11.AC01, then its box shows the badge "kritisch", "WID-SEC-2026-5413", "CERT-Bund" and the link to the original; compact and detailed alike.
- **U-38.AC04** *(retired by change 2)* Given the item of Q-IT-10.AC01, then its box shows the badge "Kritikalität 2 / Gelb"; given the item of Q-IT-04.AC01 (Bürger-CERT), then its box has no badge.
- **U-38.AC05** Given a CERT-Bund advisory of 18 December with level "kritisch" and a Bürger-CERT warning of 19 December without a level, then the Bürger-CERT warning is listed first.
- **R-07.AC02** Given the README, then its section "IT security" has a row for the plugin of the CERT-Bund advisories with "yes, under the terms".
- **Q-IT-11.AC08** *(added and approved 2026-12-20 while deriving the test cases)* Given the advisory `WID-SEC-2026-5413` is on the first page with `published` `2026-12-18T12:20:47.231Z` and again on the second page with `2026-12-17T09:00:00.000Z` (the list moved between the two requests), then DE has one item for it, with `time` `2026-12-18T12:20:47Z`.
- **Q-IT-11.AC09** *(added and approved 2026-12-20)* Given a page with three critical advisories of which one has no `name` and one no `title`, then only the third is delivered and the fetch is not failed.
- **U-38.AC06** *(added and approved 2026-12-20; retired by change 2)* Given advisories with levels of rank 1, 2, 3 and 4, then their badges are grey, yellow, orange and red.

Unchanged and still valid: Q-IT-01, Q-IT-03 to Q-IT-07 with their criteria (for the three sources they name), Q-IT-08.AC01 to AC04, Q-IT-09.AC01.

*Decided with the product owner on 2026-12-20: level from the BSI warning pages plus CERT-Bund advisories, filtered; only `kritisch`; updates count, one entry per advisory; JSON interface and 7 days for CERT-Bund; the issuer's own wording as a badge, no common scale, order stays newest first; an unreadable BSI page leaves the warning without a level; a CERT-Bund entry shows title, number, level and link. Assumed without asking: the situation level stays unaffected (Q-IT-01); the text filter matches the level wording; CERT-Bund falls under the BSI terms; level 4 is "Rot" (the footnote of the BSI warnings read lists 1 to 3); `rank` 4 for `kritisch` (niedrig 1, mittel 2, hoch 3, not shown); the plugin id `cert-bund`; at most 3 pages per run (1000 entries were one week on 2026-12-18); the badge colours grey, yellow, orange, red. Known risk: the CERT-Bund JSON interface is the back end of the portal, undocumented, and may change without notice; the documented RSS feed reaches back only about one working day.*

#### Change 2 to 3.11: wording of the level as for warnings

> **Status: Approved by the product owner on 2026-12-20.** Written after the product owner's instruction ("The box is already yellow. Should follow the wording from warnings."; colour and wording as for warnings, for CERT-Bund too). Its badge criteria were replaced by changes 3 and 4.

The badge of an advisory no longer shows the issuer's own term. It shows the rank in the words and colours the warnings use for their severity (U-07, T-07), so the view has one scale.

| ID | Requirement | Prio |
|---|---|---|
| Q-IT-02 | *(changed)* `label` of `level` is the issuer's own term for the level ("Kritikalität 2", "kritisch"). It is delivered, not shown | MUST |
| Q-IT-10 | *(changed)* `label` = "Kritikalität N", without a colour word | MUST |
| U-37 | *(changed back)* The text filter does not match the level, as for warnings | MUST |
| U-38 | *(changed)* The badge shows the `rank` of the level in the wording and colour of the warning severities: 1 "Gering" (Minor), 2 "Mäßig" (Moderate), 3 "Schwer" (Severe), 4 "Extrem" (Extreme). An advisory without a level has no badge; the order stays newest first | MUST |

**Acceptance criteria of change 2**

- **Q-IT-10.AC06** *(replaces AC01)* Given the warning of Q-IT-03.AC01 and its page with `<div class="riskLevel"><p>Kritikalität 2</p></div>`, then the item has `level` with `rank` 2 and `label` "Kritikalität 2".
- **Q-IT-10.AC07** *(replaces AC02)* Given pages with "Kritikalität 1", "Kritikalität 3" and "Kritikalität 4", then the items have `rank` 1, 3 and 4 and the labels "Kritikalität 1", "Kritikalität 3" and "Kritikalität 4".
- **U-38.AC07** *(replaces AC03; retired by change 3)* Given the item of Q-IT-11.AC01, then its box shows the badge "Extrem", "WID-SEC-2026-5413", "CERT-Bund" and the link to the original, and not the word "kritisch"; compact and detailed alike.
- **U-38.AC08** *(replaces AC04; retired by change 3)* Given the item of Q-IT-10.AC06, then its box shows the badge "Mäßig" and not "Kritikalität"; given the item of Q-IT-04.AC01 (Bürger-CERT), then its box has no badge.
- **U-38.AC09** *(replaces AC06; retired by change 3)* Given advisories with levels of rank 1, 2, 3 and 4, then their badges read "Gering", "Mäßig", "Schwer" and "Extrem" and have the colours of the warning severities Minor, Moderate, Severe and Extreme.

Retired: Q-IT-10.AC01, Q-IT-10.AC02, U-37.AC06, U-38.AC03, U-38.AC04, U-38.AC06. Unchanged and still valid: everything else of 3.11 and change 1, among it Q-IT-11.AC01 (`label` "kritisch" as delivered) and U-38.AC05.

*Assumed without asking: the issuer's term stays in the data as `label` although it is no longer shown; the text filter no longer matches the level (it does not match the severity of a warning either; that it did was an assumption of change 1); rank 1 has the colour of "Gering" instead of grey.*

#### Change 3 to 3.11: what is affected, for private persons

> **Status: Approved by the product owner on 2026-12-20**, with the decision to assign the category by an algorithm (keywords) and not by a language model. The keyword list of Q-IT-12 was worked out afterwards against the advisories of that day and confirmed by the product owner the same day, with three additions: more Microsoft Office programs, more browsers, and Linux. Replaces the badge of change 2 (U-38.AC07 to AC09).

The view is for persons who are not IT experts. An advisory is shown when it concerns something a private person uses, and its badge names that thing. How the issuer rates the vulnerability is no longer shown.

| ID | Requirement | Prio |
|---|---|---|
| Q-IT-02 | *(changed)* The kind `advisory` gets the field `category`, which every delivered advisory has (the layer sets it; the contract leaves it optional, because a source alone gives none): `mobile`, `computer`, `browser`, `apps`, `network`, `smarthome`, `payment` or `accounts`. `level` stays optional and delivered, and is not shown | MUST |
| Q-IT-12 | **Category by keywords:** every advisory of every source and country gets its category from the first keyword found in its title. A keyword matches as a whole word or phrase, case-insensitive (so "Office" does not match "LibreOffice", "Apple iOS" does not match "Cisco IOS"). The categories are checked in this order, and the first with a match wins: **mobile** (Android, Apple iOS, iPadOS, iPhone, iPad, watchOS, Smartphone, Tablet); **browser** (Chrome, Chromium, Firefox, Microsoft Edge, Safari, Opera, Brave, Vivaldi, Internet Explorer, Samsung Internet, DuckDuckGo, Browser); **computer** (Windows, macOS, Linux, Ubuntu, Debian, Fedora, openSUSE, ChromeOS, Microsoft Patchday, Computer, Notebook, BIOS, UEFI, Display Driver, Grafiktreiber); **network** (Router, FRITZ, DrayTek, TP-Link, Netgear, D-Link, WLAN, Repeater, NAS, Synology, QNAP, Drucker); **smarthome** (Smart Home, Smart-TV, Kamera, Alexa, Philips Hue, Homematic, Home Assistant, Shelly); **payment** (Banking, Bank, PayPal, Kreditkarte, Zahlung, Klarna, TWINT); **accounts** (Phishing, Passwort, Konto, Datenleck, Betrug, Fake); **apps** (Microsoft Office, Microsoft 365, Microsoft Word, Microsoft Outlook, Excel, PowerPoint, OneNote, LibreOffice, OpenOffice, Thunderbird, WhatsApp, Signal, Telegram, Skype, Zoom, Microsoft Teams, Adobe, Acrobat, Foxit, VLC, 7-Zip, WinRAR, GIMP, iTunes, Steam, KeePass, Zone Alarm, AutoUpdate) | MUST |
| Q-IT-13 | **Not for private persons:** an advisory whose title has no keyword of Q-IT-12 is not delivered. It is not an error and does not change the status of the country | MUST |
| U-38 | *(changed)* The badge shows the category in German in the colour of the layer, the same for every category: "Smartphone & Tablet" (`mobile`), "Computer & Betriebssystem" (`computer`), "Browser" (`browser`), "Apps & Programme" (`apps`), "Router & Heimnetz" (`network`), "Smart Home" (`smarthome`), "Online-Banking & Bezahlen" (`payment`), "Konten & Online-Dienste" (`accounts`). Every box has one. Level and its wording are not shown | MUST |

**Acceptance criteria of change 3**

- **Q-IT-12.AC01** Given the Bürger-CERT warnings "Google Chrome: Mehrere Schwachstellen", "Samsung Android: Mehrere Schwachstellen", "Microsoft Patchday Dezember 2026", "DrayTek Vigor: Mehrere Schwachstellen" and "LibreOffice: Mehrere Schwachstellen", then their items have the categories `browser`, `mobile`, `computer`, `network` and `apps`.
- **Q-IT-12.AC02** Given the BACS entries "Kryptowallet-Phishing: Briefe mit QR-Code im Umlauf" and a title with "E-Banking", then their categories are `accounts` and `payment`; given a title with "Smart-TV", then `smarthome`.
- **Q-IT-12.AC03** Given "Apple iOS, iPadOS, macOS und Safari: Mehrere Schwachstellen", then the category is `mobile`; given "Mozilla Firefox, Firefox ESR und Thunderbird: Mehrere Schwachstellen", then `browser` (order of the categories).
- **Q-IT-12.AC04** Given "GOOGLE CHROME: mehrere schwachstellen", then the category is `browser` (case).
- **Q-IT-12.AC05** Given "Cisco IOS XE: Mehrere Schwachstellen" and "Brandbank: Schwachstelle", then there is no item for either (a keyword is not found inside a word, and a phrase not by a part of it).
- **Q-IT-12.AC06** Given the critical CERT-Bund advisory "Apple iOS: Mehrere Schwachstellen", then its item has the category `mobile` and still its `level` with `rank` 4.
- **Q-IT-13.AC01** Given the CERT-Bund advisory "ServiceNow AI Platform: Mehrere Schwachstellen", the BSI warning "Version 1.0: F5 BIG-IP APM - Zero-Day Schwachstelle wird aktiv ausgenutzt" and the Bürger-CERT warning "Moodle: Mehrere Schwachstellen", then DE has no item for any of them and the status `ok`.
- **Q-IT-13.AC02** Given AT with only the CERT.at warning "Kritische Sicherheitslücke in F5 BIG-IP APM - aktiv ausgenutzt - Hotfixes verfügbar", then AT has no items and the status `ok`.
- **U-38.AC10** *(retired by change 4)* Given an item with `category` `browser` and a level of rank 4 with the label "kritisch", then its box shows the badge "Browser" and neither "Extrem" nor "kritisch"; compact and detailed alike.
- **U-38.AC11** Given items of the eight categories, then their badges read "Smartphone & Tablet", "Computer & Betriebssystem", "Browser", "Apps & Programme", "Router & Heimnetz", "Smart Home", "Online-Banking & Bezahlen" and "Konten & Online-Dienste", all in the same colour.

Retired by change 3: U-38.AC07, U-38.AC08, U-38.AC09 (badge of the level). Still valid: the sources, their windows and failure rules (Q-IT-03 to Q-IT-11), with "delivered" now meaning "delivered if it has a category"; in their criteria an advisory without a keyword (e.g. the BSI warning of Q-IT-03.AC01) stands for any advisory with one.

*Decided with the product owner on 2026-12-20: the audience are persons who are not IT experts; the category replaces the badge of the level; entries without category are not shown; the eight categories; by algorithm, no language model. Assumed without asking: only the title is searched; the level stays in the data and the BSI warning pages are still fetched for it, although nothing shows it; CERT-Bund stays limited to `kritisch` and 7 days; the text filter does not match the category. Known limits: a keyword list only finds what it names, so a product nobody listed is not shown until the list is extended; AT will often be empty, because CERT.at warns about products companies run; incidents at banks or energy suppliers appear only occasionally in these sources (BACS, sometimes the Bürger-CERT).*

#### Change 4 to 3.11: the level stays beside the category

> **Status: Approved by the product owner on 2026-12-20.** Written after the product owner's instruction ("Warning levels should stay"): that the category replaces the level was a misunderstanding.

| ID | Requirement | Prio |
|---|---|---|
| U-38 | *(changed)* The box shows two badges: first the level of the issuer, where it gives one, in the wording and colour of the warning severities (rank 1 "Gering", 2 "Mäßig", 3 "Schwer", 4 "Extrem", as in change 2), then the category in the colour of the layer (change 3). An advisory without a level shows only the category. The issuer's own term (`label`) is not shown | MUST |
| Q-IT-02 | *(changed)* `level` is shown again, by its `rank` | MUST |

**Acceptance criteria of change 4**

- **U-38.AC12** *(replaces AC10)* Given an item with `category` `browser` and a level of rank 4 with the label "kritisch", then its box shows the badges "Extrem" and "Browser", in this order, and not the word "kritisch"; compact and detailed alike.
- **U-38.AC13** Given an item with `category` `network` and no level, then its box shows exactly one badge, "Router & Heimnetz".
- **U-38.AC14** Given advisories with levels of rank 1, 2, 3 and 4, then their level badges read "Gering", "Mäßig", "Schwer" and "Extrem" and have the colours of the warning severities Minor, Moderate, Severe and Extreme.

Retired: U-38.AC10. Still valid: U-38.AC11 (names and colour of the category badges), U-38.AC05 (order newest first), and everything else of change 3.

*Assumed without asking: the wording and colours of change 2, which the product owner called better than the issuer's terms; the level badge comes first; the text filter matches neither badge.*

#### Change 5 to 3.11: IT security in the situation answer

> **Status: Approved by the product owner on 2026-12-20.** Written after the product owner's instructions ("situation API needs the situation for IT security as well"; "another data structure that is not related to a country").

`api/situation.php` (E-07) also tells the situation of IT security: one block for all countries, because a vulnerability is not regional. The situation level of the countries is not touched (Q-IT-01 stays as it is).

| ID | Requirement | Prio |
|---|---|---|
| Q-IT-14 | **Key figures of the layer:** every snapshot of `itsecurity` carries `stats.overview` over its delivered advisories: `count`, `recent` (those of the last 7 days), `highest` (the highest `rank` of a level, 1 to 4, or `null` without any), `categories` (the count per category, all eight named), `newest` (the latest `time`, or `null` without advisories) | MUST |
| Q-IT-15 | **Block `itsecurity` of the situation answer:** beside `countries`, with `count`, `recent`, `highest`, `categories` and `newest` over the layers of DE, AT and CH together (sums; the highest `highest`; the latest `newest`), and `incomplete`. A country counts when its layer has a snapshot, has not failed and is not outdated, by the rules of the situation level (E-07). `incomplete` is `true` when a country does not count, or when its layer is `partial` or stale. When no country counts, `count`, `recent`, `highest`, `categories` and `newest` are `null` and `incomplete` is `false`: unknown, not zero. `countries` is the same with and without the block | MUST |

**Acceptance criteria of change 5** (now is `2026-12-20T10:00:00Z`)

- **Q-IT-14.AC01** Given DE delivers three advisories: `browser` of 18 December without level, `mobile` of 15 December with rank 4, `browser` of 1 December with rank 2, then `stats.overview` is `count` 3, `recent` 2, `highest` 4, `categories` with `browser` 2, `mobile` 1 and the other six 0, `newest` the time of the first.
- **Q-IT-14.AC02** Given AT delivers no advisory, then `stats.overview` is `count` 0, `recent` 0, `highest` `null`, all categories 0, `newest` `null`.
- **Q-IT-14.AC03** Given advisories of `2026-12-13T10:00:00Z` and `2026-12-13T09:59:59Z`, then `recent` is 1.
- **Q-IT-15.AC01** Given DE as in Q-IT-14.AC01, AT with one `network` advisory of 19 December without level, and CH without advisories, all three current and `ok`, then the block is `count` 4, `recent` 3, `highest` 4, `categories` with `browser` 2, `mobile` 1, `network` 1, `newest` the time of the AT advisory, `incomplete` `false`.
- **Q-IT-15.AC02** Given the layer of CH has no snapshot yet, or has failed, or is outdated, and DE and AT as before, then the figures are those of DE and AT and `incomplete` is `true`.
- **Q-IT-15.AC03** Given the layer of DE is `partial`, then its advisories count and `incomplete` is `true`.
- **Q-IT-15.AC04** Given no country has a snapshot of the layer, then `count`, `recent`, `highest`, `categories` and `newest` are `null` and `incomplete` is `false`.
- **Q-IT-15.AC05** Given any state of the layer `itsecurity`, then `countries` of the answer is the same as without the layer.

*Assumed without asking: the block is named `itsecurity`; 7 days for `recent`; the forum box (`box/situation.js`) does not show the block yet; the answer keeps `schema` 1, because a block is added and nothing changes. To expect: `highest` is 4 most of the time, because only the critical CERT-Bund advisories carry a level.*

#### Change 6 to 3.11: keywords at the beginning of a word, variants

> **Status: Approved by the product owner on 2026-12-20.** Written after the product owner's instruction ("Match keywords at the beginning of a word, add variants"), following the review finding that plurals and compounds were not found; the keywords that stay whole words were proposed and approved with it.

| ID | Requirement | Prio |
|---|---|---|
| Q-IT-12 | *(changed)* A keyword is found at the **beginning of a word**: the word may go on after it ("Router" in "Routern", "Phishing" in "Phishingwelle", "Smartphone" in "Smartphones"), but it is never found inside a word ("Bank" not in "Datenbank"). These keywords must be the **whole word**, because they begin other words that mean something else: Tablet, Tablets, Opera, Brave, BIOS, NAS, Alexa, Excel, Signal, Zoom, Steam. **Added keywords:** mobile: Handy, Tablets; smarthome: Smart-Home, Smarthome, Smart TV, Überwachungskamera, Webcam; accounts: Passwörter, Kennwort, Kennwörter, Konten, Datenpanne, Datendiebstahl, Betrüger, Erpress. Everything else of Q-IT-12 stays: the title only, case-insensitive, the order of the categories | MUST |

**Acceptance criteria of change 6**

- **Q-IT-12.AC07** Given the titles "Sicherheitslücke in Smartphones mehrerer Hersteller", "Angriffe auf ungeschützte Routern nehmen zu" and "Neue Phishingwelle im Namen der Post", then their categories are `mobile`, `network` and `accounts`; given "Datenbankserver: Mehrere Schwachstellen", then there is no item.
- **Q-IT-12.AC08** Given the titles "Smart-Home-Zentrale: Schwachstelle ermöglicht Codeausführung", "Millionen Passwörter im Umlauf" and "FritzBox: Schwachstelle ermöglicht Umgehen von Sicherheitsvorkehrungen", then their categories are `smarthome`, `accounts` and `network`.
- **Q-IT-12.AC09** Given the titles "Operation Endgame: Infrastruktur beschlagnahmt" and "NASA cFS: Mehrere Schwachstellen", then there is no item for either; given "Opera: Mehrere Schwachstellen", then the category is `browser`.

Still valid: Q-IT-12.AC01 to AC06 (the wording of AC05 sharpened: not inside a word, a phrase not by a part of it).

*Assumed without asking: which keywords stay whole words; "Bank" may begin a word ("Banken", "Bankkunden"), although "Bankrott" then counts too. To expect: more entries than before, among them some that only sound private ("Windows Server", "Adobe Commerce"); the list stays a simple rule.*

#### Change 7 to 3.11: short text of the CERT-Bund advisories

> **Status: Approved by the product owner on 2026-12-20.** Written after the product owner's report ("Some messages only contain WID-SEC-2022-0339 but no text").

The list of CERT-Bund has no text, so its entries showed only headline, number and level. CERT-Bund publishes every advisory also as a CSAF document (a documented standard interface), which holds a short text.

| ID | Requirement | Prio |
|---|---|---|
| Q-IT-16 | **Short text of a CERT-Bund advisory:** for each advisory delivered by Q-IT-11 its CSAF document is fetched, `https://wid.cert-bund.de/.well-known/csaf/white/<year>/wid-sec-w-<year>-<number>.json` for the advisory `WID-SEC-<year>-<number>`, and the text of its note of the category `summary` (title "Angriff") becomes the `summary`, as plain text. A document that cannot be fetched or read, or has no such note, leaves the advisory without `summary`; it is not a failed fetch and does not make DE `partial`. A document that was read is kept and not fetched again while the advisory keeps its `published`. At most 10 documents per run; the others follow in the next runs | MUST |
| Q-IT-09 | *(extended)* CERT-Bund: in addition one request per new or updated critical advisory, at most 10 per run | SHOULD |

**Acceptance criteria of change 7**

- **Q-IT-16.AC01** Given the critical advisory `WID-SEC-2026-5413` and its CSAF document with the notes `legal_disclaimer`, `description` ("Produktbeschreibung") and `summary` ("Angriff": "Ein entfernter, anonymer Angreifer kann mehrere Schwachstellen in Apple iOS ausnutzen, um beliebigen Programmcode auszuführen."), then its item has that sentence as `summary`, and the document was asked at `https://wid.cert-bund.de/.well-known/csaf/white/2026/wid-sec-w-2026-5413.json`.
- **Q-IT-16.AC02** Given the document answers with HTTP 500, or is not JSON, or has no note of the category `summary`, then the advisory is delivered without `summary` and DE has the status `ok`.
- **Q-IT-16.AC03** Given advisories that are not delivered (not `kritisch`, or older than 7 days), then no document is asked for them.
- **Q-IT-16.AC04** Given the document of an advisory was read in a run, when DE is fetched again 30 minutes later with the advisory unchanged, then the document is not asked again and the item keeps its `summary`; given the advisory has a later `published`, then the document is asked again.
- **Q-IT-16.AC05** Given 12 critical advisories of the last 7 days, when DE is fetched, then 10 documents are asked, and the other 2 advisories are delivered without `summary`.

Changed by this: Q-IT-11 no longer says "no `summary`"; Q-IT-11.AC01 holds for an advisory whose document cannot be read.

*Assumed without asking: the note "Angriff" and not "Produktbeschreibung" (it says what can happen, like the short text of the Bürger-CERT); the text is shown under the BSI terms as the Bürger-CERT short text is (quoting with the source; the documents are marked TLP:WHITE); 10 documents per run.*

#### Change 8 to 3.11: PREVCON level of IT security in the situation answer

> **Status: Approved by the product owner on 2026-12-20.** Written after the product owner's instructions of 2026-12-20 ("Use Prevcon schema"; "Move the PREVCON rule for IT security into the situation API"; "Just stay with the prevcon schema. Maybe this should be added somewhere for the future").

The forum box shows IT security as a fourth tile beside the countries, with a PREVCON level like theirs. So far the box worked the level out itself from `highest`; from now on `api/situation.php` tells it, so that every reader of the answer gets the same level.

| ID | Requirement | Prio |
|---|---|---|
| Q-IT-17 | **Level of the block `itsecurity`:** the block of Q-IT-15 gets `level`, the PREVCON level of IT security as a whole number from 1 to 4, from the highest `rank` among all delivered advisories of the countries that count (`highest`): no rank or rank 1 ("Gering") is 1, rank 2 ("Mäßig") is 2, rank 3 ("Schwer") is 3, rank 4 ("Extrem") is 4. There is no 5: the extra step of the countries comes from the share of affected states or cantons (E-07), and a vulnerability is not regional. When no country counts, `level` is `null`: unknown, never 1. While only some countries count, or a layer is `partial` or stale, the level is given and `incomplete` is `true`, because it may be too low | MUST |
| E-08 | **One scheme for every situation level:** whatever `api/situation.php` tells as a situation level, for a country or for a topic beside the countries such as IT security, is a PREVCON level: a whole number on the scale 1 (NORMAL) to 5 (CRITICAL) of E-07, in a field named `level`, with `null` for unknown. A future topic gets its level by a rule of its own on this scale, not a scale of its own, and whoever shows the answer (the forum box) reads the level from it and does not work one out | MUST |

**Acceptance criteria of change 8** (countries and advisories as in change 5)

- **Q-IT-17.AC01** Given the block of Q-IT-15.AC01 (`highest` 4), then its `level` is 4.
- **Q-IT-17.AC02** Given all three countries current and `ok`, and the highest rank among their advisories is 3, or 2, or 1, then `level` is 3, or 2, or 1.
- **Q-IT-17.AC03** Given all three countries current and `ok` and no advisory carries a level, or no country delivers an advisory, then `highest` is `null` and `level` is 1.
- **Q-IT-17.AC04** Given the layer of CH has no snapshot yet, or has failed, or is outdated, and DE and AT as in Q-IT-15.AC01, then `level` is 4 and `incomplete` is `true`.
- **Q-IT-17.AC05** Given no country has a snapshot of the layer, then `level` is `null`, like the other figures of the block.
- **Q-IT-17.AC06** Given any state of the layer `itsecurity`, then `highest` and the other figures of the block are as without this change, and `countries` is the same as without the block.
- **E-08.AC01** Given the answer of `api/situation.php`, then every country and the block `itsecurity` carry `level`, each either `null` or a whole number from 1 to 5, and the published description of the answer (`contract/schema/situation.schema.json`) says so for both.

Changed by this: Q-IT-15 gets the field `level`; its other fields and criteria stay. The note of change 5 "the forum box does not show the block yet" no longer holds: the box of previval.org shows it since 2026-12-20.

*Assumed without asking: all delivered advisories decide the level, not only those of the last 7 days (as proposed in the review and confirmed); the answer keeps `schema` 1, because a field is added and nothing changes; `highest` stays; the forum box of previval.org is switched to `itsecurity.level` after the deploy and shows "Nicht verfügbar" for `null`; `box/situation.js` of the repository is not changed. To expect: the level is 4 most of the time, because only the critical CERT-Bund advisories carry a level (note of change 5).*

#### Change 9 to 3.11: the advisories of all authorities in every country

> **Status: Approved by the product owner on 2026-12-22.** Written the same day after the product owner's report ("selecting Austria or Switzerland for IT sec does not display data"), instruction ("A problem with an office suite belongs to all countries in the world") and decision of the same day ("On all countries: all informations"): every country shows all advisories of all five sources. A first draft that kept phishing, fraud and banking in the country of their issuer was withdrawn the same day.

So far a country showed only what its own authority published. CERT.at and the BACS publish one or two entries a month, mostly on software that companies run, so AT and CH were empty most of the time (on 2026-12-22: CERT.at three warnings in 30 days, all on Microsoft IIS and F5 BIG-IP; BACS nothing newer than 18 November), although the vulnerabilities the BSI reports on browsers, phones and office programs are the same there.

| ID | Requirement | Prio |
|---|---|---|
| Q-IT-18 | **Advisories of all authorities in every country:** each of the five sources (Q-IT-03 to Q-IT-06, Q-IT-11) is fetched for DE, AT and CH, and every country delivers the advisories of all of them, whatever their category: the three lists are the same. The item is the same in every country; `source` names the issuer. Window, order and duplicates (Q-IT-07, Q-IT-11), category and filter for private persons (Q-IT-12, Q-IT-13) hold for every source in every country | MUST |
| Q-IT-03 to Q-IT-06, Q-IT-11 | *(changed)* "DE", "AT" and "CH" in these requirements name the country of the issuer, no longer the only country that shows its advisories (Q-IT-18) | MUST |
| Q-IT-08 | *(changed)* Every country has five sources. If one fails or cannot be read (also the BACS page without a readable entry), the country is `partial` with the items of the others and the last good items of the failed one (F-05); the fetch of a country is failed only when all its sources fail | MUST |
| Q-IT-09 | *(changed)* Every source is fetched every 30 minutes for each of the three countries; the numbers of requests of Q-IT-09 hold per country. The pages of the BSI warnings (Q-IT-10) and the CSAF documents (Q-IT-16) that were read are kept for all countries and not requested again per country | SHOULD |
| Q-IT-14 | *(changed)* `stats.overview` of a country counts only the delivered advisories of its own authorities. So the sums of Q-IT-15 and the level of Q-IT-17 count every advisory once, in the country of its issuer, and stay what they were | MUST |
| U-37 | *(changed)* The status line of the view names the authorities of all three countries, the one of the selected country first: DE "BSI · CERT.at · BACS", AT "CERT.at · BSI · BACS", CH "BACS · BSI · CERT.at", linking to the one of the selected country | SHOULD |

**Acceptance criteria of change 9** (now is `2026-12-20T10:00:00Z`; every source not named delivers nothing that is shown)

- **Q-IT-18.AC01** Given the Bürger-CERT warning `WID-TW-2026-0412` "Google Chrome: Mehrere Schwachstellen" of 14 December, then DE, AT and CH each deliver it, with the same id, `reference`, title, link and `summary`, source "BSI Bürger-CERT" and category `browser`, and each has the status `ok`.
- **Q-IT-18.AC02** Given an advisory of another authority, then every country delivers it as its own country does: the CERT.at warning "Kritische Sicherheitslücke in Google Chrome - aktiv ausgenutzt - Updates verfügbar" in DE, AT and CH with source "CERT.at" and without `summary`; the critical CERT-Bund advisory `WID-SEC-2026-5413` "Apple iOS: Mehrere Schwachstellen" of 18 December in AT and CH with source "CERT-Bund", category `mobile`, `level` `rank` 4 and its short text.
- **Q-IT-18.AC03** Given an advisory with the category `accounts` or `payment`, then every country delivers it like any other: the BACS entries "Kryptowallet-Phishing: Briefe mit QR-Code im Umlauf" and "Betrugsversuche im E-Banking nehmen zu" of 18 December are delivered by CH, DE and AT with source "BACS"; the Bürger-CERT warning "Phishing-Welle im Namen der Sparkassen" by DE, AT and CH.
- **Q-IT-18.AC04** Given the Bürger-CERT warning `WID-TW-2026-0413` of 18 December, a BACS entry "Schwachstelle in QNAP-Geräten: Updates einspielen" of 15 December, the BSI warning of 11 December and the CERT.at warning of 10 December, then AT delivers them in this order.
- **Q-IT-08.AC02** *(retired by change 9, replaced by Q-IT-08.AC05)*
- **Q-IT-08.AC05** Given CH delivered a BACS entry and all sources answered, when the BACS page is then delivered without a single readable entry while the other sources answer, then CH has the status `partial` and still delivers that entry.
- **Q-IT-08.AC06** Given the CERT.at feed answers with an error and the Bürger-CERT feed delivers `WID-TW-2026-0412`, then AT has the status `partial` and delivers `WID-TW-2026-0412`.
- **Q-IT-09.AC01** *(retired by change 9, replaced by Q-IT-09.AC02)*
- **Q-IT-09.AC02** Given a source was fetched for the three countries 29 minutes ago, when the fetcher runs, then it sends no request to it; given 30 minutes ago, then it sends exactly one for each country, three in all.
- **Q-IT-14.AC04** Given the Bürger-CERT warning of Q-IT-18.AC01 and the CERT.at warning of Q-IT-18.AC02 (10 December), so that every country delivers both, then `stats.overview` of DE has `count` 1, `browser` 1 and `newest` the time of the Bürger-CERT warning, that of AT `count` 1, `browser` 1 and `newest` the time of the CERT.at warning, and that of CH `count` 0 and `newest` `null`.

Changed by this: Q-IT-08.AC01, AC03 and AC04, Q-IT-13.AC02 and Q-IT-14.AC02 hold with "the other sources deliver nothing that is shown"; the manual case Q-IT-15.AC01.TC02 (the `count` of the block equals the entries of the three views together) no longer holds and is replaced. The frontend is not changed: the view shows what the snapshot of the selected country delivers (U-37.AC02), and the empty state of U-37.AC05 stays for a country without any advisory.

*Decided with the product owner on 2026-12-22: all advisories in all countries. Assumed without asking: the country selection stays in the view although the three lists are the same (U-37); the same vulnerability reported by two authorities appears twice, as two advisories with their own links (no merging across issuers); the item does not say which country its issuer belongs to, `source` is enough; an operator who switches CERT.at or BACS off (R-07) removes it from all three countries, and the terms of R-07 are the same for every country, so the README table stays; the status line names all three authorities also when one is switched off; three times the requests to each source (6 instead of 2 an hour for the feeds), as `usgs` and the Open-Meteo sources already do; the layer notice ("der nationalen Stellen für IT-Sicherheit") stays. To expect: almost everything shown comes from the BSI.*

#### Change 10 to 3.11: general and country related advisories

> **Status: Approved by the product owner on 2026-12-22.** Written the same day after the product owner's instructions ("Classification: General information + country related information"; for the forum: "[IT-SECURITY] on global sec issues, [CH IT-SECURITY] on country related").

Every country shows all advisories (Q-IT-18). They are of two sorts: a vulnerability of a product is the same everywhere; phishing in the name of an authority or fraud around a bank concerns the country it happens in. The advisory says which it is, so that whoever shows it (today the forum thread, X-WT-11) can name the country.

| ID | Requirement | Prio |
|---|---|---|
| Q-IT-19 | **Country an advisory concerns:** the kind `advisory` gets the optional field `affectedCountry` (`DE`, `AT`, `CH`). The layer sets it to the country of the issuer for an advisory with the category `payment` or `accounts` (Q-IT-12): it is country related. An advisory of any other category (`mobile`, `browser`, `computer`, `network`, `smarthome`, `apps`) is general and has no `affectedCountry`. The field is the same in whichever country the advisory is delivered | MUST |

**Acceptance criteria of change 10** (now is `2026-12-20T10:00:00Z`)

- **Q-IT-19.AC01** Given the BACS entries "Kryptowallet-Phishing: Briefe mit QR-Code im Umlauf" (`accounts`) and "Betrugsversuche im E-Banking nehmen zu" (`payment`) of 18 December, then CH, DE and AT each deliver them with `affectedCountry` `CH`; given the Bürger-CERT warning "Phishing-Welle im Namen der Sparkassen" (`accounts`), then DE, AT and CH each deliver it with `affectedCountry` `DE`.
- **Q-IT-19.AC02** Given the Bürger-CERT warning "Google Chrome: Mehrere Schwachstellen" (`browser`), then DE, AT and CH each deliver it without `affectedCountry`.

*Assumed without asking: the category decides, no second keyword list: `payment` and `accounts` are country related, the six product categories general (a data leak of a world-wide service is then counted to the country of the authority that reports it); the country is that of the issuer, the title is not searched for a country; the name `affectedCountry`; the view "IT-Security" does not show the field yet.*

## 4. Assessment logic (classification of measured values)

Principle: these are **display categories, not an official cross-country warning scale**. The logic is a pure function without side effects and gets unit tests.

| ID | Requirement | Prio |
|---|---|---|
| B-01 | **Freshness:** If the measurement time is missing or lies more than 15 min in the future -> `unknown` ("data status missing or implausible"). `validUntil` = measurement time + maximum age. If that is exceeded -> `unknown` with "measured value older than N hours. Last assessment: ..." | MUST [approved] |
| B-02 | Maximum age: **gauges 6 h, radiation 12 h** | MUST [approved] |
| B-03 | The **frontend checks `validUntil` again** against the current time (snapshots can age). Expired -> gray with "Datenstand veraltet" (data status stale) and the last assessment. If there is no valid assessment -> "Keine aktuelle Einordnung" (no current assessment) | MUST |
| B-10 | **Gauges DE** (PEGELONLINE `stateMnwMhw`, `stateNswHsw`): status `commented` or `out-dated` in either -> `unknown` (disturbed/stale). HSW `high` -> `high` ("HSW reached/exceeded", navigation limit, not a general flooding limit). Otherwise MHW `high` -> `elevated` ("MHW reached/exceeded", not an official flood warning). MHW `normal`/`low` -> `normal` ("below MHW" or "low water range"). Only HSW `normal` -> `normal` ("below HSW · MHW unknown"). Otherwise `unknown`. HSW and MHW are evaluated **independently**, because HSW can be below MHW | MUST [approved] |
| B-11 | **Gauges AT** (eHYD `gesamtcode`, three digits): hundreds = class, tens = trend, units ≠ 0 = limited currency (> 24 h) -> `unknown`. Classes 1-2 only with trend 3, classes 3-6 only with trend 0-2, otherwise `unknown` (name the code). 1 low water, 2 mean water, 3 elevated flow below HQ1 -> `normal`; 4 flood level 1 (HQ1 to below HQ10) -> `elevated`; 5 level 2 (HQ10 to below HQ30) and 6 level 3 (from HQ30) -> `high` | MUST [approved] |
| B-12 | **Gauges CH** (BAFU danger level 1-5): 1 -> `normal`, 2-3 -> `elevated`, 4-5 -> `high`; label "BAFU-Stufe N · {Bedeutung}" ("keine oder geringe", "mässige", "erhebliche", "grosse", "sehr grosse Gefahr": no or low, moderate, considerable, high, very high danger); level missing -> `unknown` | MUST [approved] |
| B-13 | **Radiation:** normalize the unit (nSv/h, µSv/h/uSv/h/μSv/h, mSv/h, Sv/h) to µSv/h; unknown unit or invalid value -> `unknown`. From **0.3 µSv/h** `elevated`, from **1.0 µSv/h** `high`, below that `normal`; `origin` = `display`. The basis text names the thresholds and that it is **not an official alarm level or health assessment** | MUST [approved] |
| B-14 | The radiation thresholds are **configurable** (finite, positive, "high" > "elevated", otherwise configuration error). | SHOULD |

---

## 5. Fetcher (data acquisition)


| ID | Requirement | Prio |
|---|---|---|
| F-01 | One **plugin package per source** with a common interface; a source names its layer and scopes itself, and layers are composed of the sources that name them. A new source **touches only its package**. Likewise one **plugin package per layer** with its processing, settings, map display, legend and contributions to the overview (tiles, side panel, map notice); a new layer **touches only its package and those of its sources** | MUST |
| F-02 | Update intervals **per source**: the default comes from the plugin (the update rate of the source, at least the minimum of its terms of use), configurable per source but never below that; a layer is updated whenever one of its sources has new data | MUST |
| F-03 | Snapshots are written **atomically** (temporary file + rename), optionally also precompressed (`.br`/`.gz`) | MUST |
| F-04 | At most **one** run per source and scope, and at most **one** assembly per layer at a time, whether from cron or the fallback: a source that is already running is skipped (non-blocking lock); an assembly waits briefly (up to 5 s) for one in progress, so that it includes the newest outcomes | MUST |
| F-05 | On error, the **last good snapshot** remains; the failure is recorded (D-05). After a failure of a source a **lockout period** (backoff) applies to that source; a `Retry-After` of the provider is honoured | MUST |
| F-06 | First installation without a snapshot: the delivery reports "no data yet" (A-04) | MUST |
| F-07 | **HTTPS only**, also for redirects (at most 3); TLS verification always active; optionally a custom CA file | MUST |
| F-08 | **Size limit** per response and source (e.g. 5 MB default, 20 MB per page for DWD; abort when exceeded); time limits per connection (e.g. 10 s) and request (e.g. 18 s) as well as a total budget per run; all configurable | MUST |
| F-09 | Process XML without DTD/entities (XXE protection), no network access while parsing | MUST |
| F-10 | Own user agent with contact address, accept compressed transfer, suitable `Accept` header | MUST |
| F-11 | Several requests of a layer **in parallel** with limited parallelism | SHOULD |
| F-12 | Links from source data are checked (`http`/`https`, valid URL), otherwise fallback to the source page | MUST |
| F-13 | Every layer also runs in the fallback within the web limits (time, memory). The memory peak per layer is logged, so that tight cases (especially DWD during severe weather) stand out | MUST |
| F-14 | Errors are logged with layer, country and cause | MUST |
| F-15 | Every adapter has tests with recorded source responses, also for special cases (empty, expired, Cancel, invalid coordinates, partial outage) | MUST |
| F-16 | Master data (places, regions, country bounds, source URLs, Appendix A) are kept in **one** place and shared by fetcher and frontend | MUST |
| F-17 | Every **source can be switched off individually** via the configuration, without a deploy. A switched-off source, or one whose required access data (e.g. an API key) is not configured, appears in its layer as a cause (`issues`); the layer becomes `partial`, or `setup` if no other source is active | MUST |
| F-18 | **Detect format drift:** every parser reports per run the number of valid and discarded records. If the share of discarded records rises above a configurable threshold (default 10 %) or the number of valid ones falls below an empirical value, the layer reports this as a separate cause and logs it separately | SHOULD |
| F-19 | For every source there is a **source profile** (endpoint, format, license and attribution, terms of use, update rate of the source, known peculiarities). The profile lies in the package of the source. The fetch interval of a source is not shorter than its update rate or the minimum interval of its terms of use | MUST |
| F-20 | **Notification about failing sources** (2026-12-12): the operator gets a mail when a source has been without success for long (default: an hour with an error that does not pass by itself such as HTTP 404 or an unreadable answer, six hours with timeouts or server errors), a mail when it is resolved, and a reminder every day while it goes on; never a mail per failed call. Recipients, mail server and thresholds are configured (`notify`); without them nothing is sent | SHOULD |
| F-21 | **Access to a language model** (2026-12-13; *setting renamed from `languageModel.uri` to `languageModel.model` on 2026-12-13*): the core lets plugins ask one external language model. A plugin asks with an instruction, input texts and the form of the answer (JSON schema) and gets an answer of that form, or "not available" (no model configured, any failure, F-22 limit). The plugin does not know which API answers. Which API and model is one setting, `languageModel.model` = `<api>://<model>`, e.g. `claude://claude-haiku-5-5`; every API is a plugin package of its own (first: `claude`, the Anthropic Messages API), with its access data in `languageModel.settings`. Requests go through the HTTP client of the core (F-07, F-08); access data never appear in logs, outcomes or recordings | SHOULD [approved] |
| F-22 | **Limits of the language model:** a request is aborted after `languageModel.timeoutSec` (default 30 s); at most `languageModel.maxRequestsPerDay` requests per UTC day (default 1000), beyond that the model is "not available" until 00:00 UTC | SHOULD [approved] |
| F-23 | **Notification about the language model:** when a language model is configured but not available, the operator gets a mail as for a failing source (F-20, same recipients and mail server), a mail when it works again and the reminder while it goes on. The mails are sent by the existing notification of F-20, not by a second implementation | SHOULD [approved] |

**Acceptance criteria F-21**

- **F-21.AC01** Given `languageModel` is not configured, when a plugin asks, then it gets "not available" and no request is sent.
- **F-21.AC02** Given `languageModel.model` `claude://claude-haiku-5-5` and an API key in `languageModel.settings.apiKey`, when a plugin asks, then one request goes to `https://api.anthropic.com/v1/messages` with model `claude-haiku-5-5`, the instruction, the input texts and the answer schema, and the key only in the header `x-api-key`.
- **F-21.AC03** Given the API answers with text that matches the schema, then the plugin gets that answer as data.
- **F-21.AC04** Given the API answers with an error status, a refusal, a cut-off answer, an answer that does not match the schema, or does not answer at all, then the plugin gets "not available"; the log names the cause without access data and without the input texts.
- **F-21.AC05** Given `languageModel.model` without `://` (e.g. `claude-haiku-5-5`), with an API without a plugin package (e.g. `foo://bar`), or settings the API plugin refuses (e.g. no `apiKey`), then `fetcher.php check` refuses the configuration and names the key.
- **F-21.AC06** Given a valid configuration, then `fetcher.php check` shows API and model and whether the access data are set, never the access data themselves.

**Acceptance criteria F-22**

- **F-22.AC01** Given the API does not answer within `languageModel.timeoutSec`, then the request is aborted and the plugin gets "not available".
- **F-22.AC02** Given `languageModel.maxRequestsPerDay` requests were sent on this UTC day, when a plugin asks, then it gets "not available" and no request is sent; from 00:00 UTC requests are sent again.
- **F-22.AC03** Given no values in the configuration, then 30 s and 1000 requests apply.

**Acceptance criteria F-23**

- **F-23.AC01** Given a configured language model and `notify`, when two requests in a row fail (F-21.AC04, F-22.AC01), then the next `fetcher.php notify` sends one mail naming API, model, the last success and the last cause, without access data and input texts.
- **F-23.AC02** Given the limit of F-22 is reached, then that counts as not available and the mail names the limit as the cause.
- **F-23.AC03** Given a mail about the language model was sent, when a request succeeds again, then one mail says it works again.
- **F-23.AC04** Given the language model is still not available after `notify.reminderSec`, then the reminder lists it.
- **F-23.AC05** Given no language model is configured, then no mail is ever sent about it.

---

## 6. Delivery

| ID | Requirement | Prio |
|---|---|---|
| A-01 | Snapshots via a lean PHP script **without WoltLab**: age check, output of the file unchanged (`readfile()`), `ETag`/`Last-Modified`, `304` for an unchanged state, suitable `Cache-Control` | MUST |
| A-02 | If a layer is clearly older than expected (a source of it has not succeeded for e.g. 2 to 3 times its interval), the due sources of **exactly this layer** are updated in the background after the response has been sent; the user never waits | MUST |
| A-03 | Only allowed values for country and layer (allowlist); only `GET`/`HEAD` | MUST |
| A-04 | Without a snapshot: defined response "no data yet", which the frontend shows as "Daten werden abgerufen ..." (fetching data ...) | MUST |
| A-05 | PMTiles static with range requests, without compression | MUST |
| A-06 | No access check in the component | MUST |
| A-07 | Security headers: `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin` | SHOULD |
| A-08 | **Error reports of the browsers** (2026-10-11): when the map fails, the browser reports the error with what it allows the map (WebGL, graphics card, workers, readable canvas, browser and system) to the server, which keeps it for a configurable number of days. Only from visitors the start page admits; no IP address, no cookie; off by default (`clientReports`) | SHOULD |

---

## 7. User interface

### 7.1 Structure

| ID | Requirement | Prio |
|---|---|---|
| U-01 | **Header in the element** (ACCESS-AND-BRANDING B-D1): logo of the installation with link (attributes `logo`, `logo-dark`, `logo-link`, `logo-alt`; without them the CommonSight icon), the name of the installation (attribute `site-name`, from `custom/branding.json`; without it "CommonSight"; 2026-10-04), **clock with date** (seconds, from 860 px width), light/dark switch automatic/light/dark (only if the host page does not set the theme, T-05); off with `header="none"` for a host page with its own (T-10). Country selection and views are in the page head (U-03) | MUST |
| U-02 | **Views** as tabs: "Lagekarte" (map view: map, layers, news, key figures), "Messwerte" (measured values: layers `weather`, `air`, `pollen`, `water`, `radiation`, `space`), "Warnungen" (warnings & events: layers `warnings`, `nature`, `traffic`) *(added and approved 2026-12-20: a fourth view "IT-Security" (IT security: layer `itsecurity`), U-37)* | MUST |
| U-03 | **Page header:** one line with the country/region selection and next to it the views (U-02); no heading, no fetch time, no "Aktualisieren" (refresh) (the UI updates itself, U-50 to U-52); "Datenquellen" (data sources) sits below the source status (U-22) | MUST |
| U-04 | ~~Footer~~ dropped: the notice "Ergänzendes Lagebild. Datenlücken sind keine Entwarnung. Amtliche Anweisungen haben Vorrang." (supplementary situation picture; data gaps are no all-clear; official instructions take precedence), a link to the operator and the notice "Einstellungen bleiben in diesem Browser" (settings stay in this browser) are shown by the embedding host page. *Added (2026-10-01):* below the content only the version, right-aligned and small ("Version 0.1.0", from the file `VERSION`, maintained by hand) | MUST |
| U-05 | Short status messages (toasts) for events such as location, fullscreen, map errors | SHOULD |
| U-06 | Offline detection: banner "Keine Internetverbindung. Angezeigte Daten können veraltet sein." (no internet connection; displayed data may be stale) | MUST |
| U-07 | The layout works on mobile devices (map, lists, detail sheet) | MUST |

### 7.2 Country and region

| ID | Requirement | Prio |
|---|---|---|
| U-10 | Start country from the configuration of the host page, overridden by the saved selection (U-60), which is overridden by a country named in the address of the page (U-62) | MUST |
| U-11 | A country switch resets region, detail sheet and map focus and zooms the map to the country | MUST |
| U-12 | **Region selection** "Bundesland" or "Kanton" with "Ganz {Land}" (all of {country}) and alphabetically sorted regions; button "Ganzes Land" (whole country) when a region is selected. Implemented as a combined selection "Land / Region" with "Alle Länder" (all countries) as the first entry: DE, AT and CH together, without region, reference place of the key figures Germany | MUST |
| U-13 | The selection **zooms the map** to the region, **draws the region border** (dashed) and **filters** all layers except `news` and `space` (these remain supra-regional, with a notice) | MUST |
| U-14 | **Regional assignment** of an item, in this order: (1) geometry intersects the region area (point in polygon with holes, line intersection, area overlap); (2) `lat`/`lon` lies in the region area; (3) `regionIds` contains the region; (4) the area specification of a warning (`area`) matches a region name or alias (e.g. Genève, Ticino, Vaud); otherwise **"ohne sichere Ortszuordnung"** (without reliable location assignment) | MUST |
| U-15 | Items without reliable location assignment are **not** counted as matches, but are reachable via "Ohne Ortszuordnung (N)" (unassigned (N)), with the explanation that it cannot be determined whether they concern the region | MUST |
| U-16 | Display: "{Region} · N regional zugeordnete Einträge" (N regionally assigned items); the layer notice is extended by "Region X: N zugeordnete Einträge, M ohne sichere Regionalzuordnung" (N assigned items, M without reliable regional assignment) | MUST |
| U-17 | The region filter works immediately, because the fetcher assigns the items to the regions (Architecture V2). Only the **outline** of the selected region is loaded on demand (one file per region); on error the filter remains effective, and the map shows a message with "Erneut versuchen" (try again) instead of the outline | MUST |
| U-18 | ~~The regional assignment of large amounts of data runs in a web worker~~ *Dropped:* the assignment is done by the fetcher (Architecture V2); the browser only compares `regionIds`. A web worker is only added if measurements show jank | - |

### 7.3 View "Lagekarte"

| ID | Requirement | Prio |
|---|---|---|
| U-20 | **Layer list** with icon, name, color and toggle per layer (without `news`), counter "aktiv / gesamt" (active / total); active by default: `warnings`, `weather`, `water` *(changed and approved 2026-12-20: also without `itsecurity`, Q-IT-01; the counter counts only the layers of the list)* | MUST |
| U-21 | Switching on `space` (cannot be shown on the map) or a layer with status `setup` opens its detail sheet | SHOULD |
| U-22 | Below the layer list: notice "Orte und Messpunkte anklicken ..." (click places and measuring points ...), button "Warnmeldungen ansehen" (view warnings; the layer with the map notice names it), "Quellenstatus" (source status) with "N von M Quellen verbunden" (N of M sources connected; M = all layers) and, if applicable, "M derzeit nicht erreichbar" (M currently unreachable), below that the button "Datenquellen" (opens U-40) | MUST |
| U-23 | **Map notice** above the map: number of warnings (in the region or in the connected sources), "unvollständig" (incomplete) for `partial`, "Warnquelle derzeit nicht erreichbar" (warning source currently unreachable) on error, notice about items without location assignment; click opens the warnings; can be closed and shown again, the state is saved | MUST |
| U-24 | **Map legend** at the bottom: number of active layers and the update countdown; no permanent color keys, the layers are recognized by their color in the layer list | MUST |
| U-25 | **Legend of measuring point colors on demand:** link "Legende" below the map, only while a layer with a legend is active (today gauges and radiation): orange/red/gray with the explanation each layer gives (gauges per country, Appendix B; ODL thresholds from `stats`; the age after which its points turn gray, gauges > 6 h, ODL > 12 h), gray = assessment missing, disturbed or stale, **"Ein grauer Punkt ist keine Entwarnung"** (a gray dot is no all-clear), "Maßgeblich bleiben die amtlichen Warnungen" (the official warnings remain authoritative) | MUST |
| U-26 | **News** as a sidebar: topic filter "Alle"/"Unwetter"/"Konflikte"/"Infrastruktur" (all/severe weather/conflicts/infrastructure) as a select field in the sidebar header, notices as a compact news box (U-80); empty: "Keine passenden Meldungen ... der letzten 72 Stunden" (no matching notices ... of the last 72 hours); error: link to the news source of the country; loading state as a placeholder; footer with update rhythm and, if applicable, "einzelne Feeds fehlen" (individual feeds missing) | MUST |
| U-27 | **Key figures "Messwerte im Überblick"** (measured values at a glance), one tile per layer that contributes one, ordered by its rank; each tile clicks into the detail sheet. Today: **weather** (first place or first place of the region: °C, weather text, time); **air** (EU AQI with classification, highlighted from > 40); **space weather** (Kp, G/R/S, line of the last Kp values); **radiation** (station nearest to the region point or to the first place of the country, µSv/h, "älterer Wert" (older value) at > 6 h, click opens this station). The 6 h of the tile are a hint about the age; independently of that, the assessment only turns gray after 12 h (B-02) | MUST |

### 7.4 Map

Technology: MapLibre GL with PMTiles, map style from the theming variables.

| ID | Requirement | Prio |
|---|---|---|
| K-01 | Basemap DACH from the own PMTiles archive, mask outside DACH, `maxBounds`; start on the bounds of the country or region | MUST |
| K-02 | Controls: zoom, scale (metric), **reset view** (country or region), **my location** (geolocation only centers the map, zoom approx. 10; message on error or missing support), **fullscreen** (with fallback message) | MUST |
| K-03 | **Warning areas** as polygons in warning color by severity (fixed functionally, not changeable via theming, T-07): Extreme `#f66f6f`, Severe `#fa9966`, Moderate `#e7b567`, Minor `#e8c880`; for Unknown the Minor color | MUST [approved; color values] |
| K-04 | **Weather** as a label at the place: place name and rounded temperature | MUST |
| K-05 | **Measuring points** (gauges, radiation, earthquakes, traffic, air) as circles in layer color or assessment color: `elevated` `#f97316`, `high` `#ef4444`, `unknown` `#94a3b8`. `high` and `elevated` larger, with a light border and **always in the foreground**; `unknown` semi-transparent and dashed (MapLibre circles cannot be dashed: drawn hollow with a gray outline instead, ARCHITECTURE 9.4, to be confirmed in the acceptance of T-08) | MUST |
| K-06 | Lines and areas of other layers (e.g. ÖAMTC routes, MoWaS areas) are drawn | MUST |
| K-07 | **Tooltip** on hover: the core details of the item's box (U-83), i.e. title, value with unit, for warnings area and validity, source and data status, assessment with justification. All content from sources is escaped. *(Added and approved 2026-12-16: the additional values marked for the tooltip, D-16, follow the value as one line `Label Wert · Label Wert …`, in the order and wording of the box, U-83; without marked values there is no such line)* | MUST |
| K-08 | **Click** on an object opens the detail sheet of the item | MUST |
| K-09 | "Auf Karte anzeigen" (show on map) from lists and detail sheet: activates the layer, switches to the map view, zooms to the geometry (at most zoom 11) or flies to the point (at least zoom 9) | MUST |
| K-10 | The map is only drawn for active layers; not for `space` and layers with status `error` | MUST |
| K-11 | Large point sets (up to approx. 1,700 radiation stations, thousands of gauges) are drawn performantly as GeoJSON sources/WebGL layers, not as individual DOM markers | MUST |
| K-12 | Failure of the basemap leads to a message, lists remain usable ("Die Karte konnte nicht geladen werden. Die Datenlisten bleiben verfügbar." - the map could not be loaded; the data lists remain available) | MUST |
| K-13 | Map attribution behind the "i", closed at every start: only OpenStreetMap/Protomaps. The credits of the data sources (e.g. GeoSphere for AT warnings) and of the region borders (Appendix C) are in the data use of the side bar, not on the map | MUST |
| K-14 | Accessible labeling of the map (e.g. "Interaktive Karte für {Land/Region}", interactive map for ...) and of the tools | MUST |

### 7.5 Views "Messwerte" and "Warnungen"

| ID | Requirement | Prio |
|---|---|---|
| U-30 | Selection of the layer (data source) and **text filter** "Ort oder Stichwort ..." (place or keyword ...) over title and description | MUST |
| U-31 | Status line: status ("Quelle verbunden", "Teilweise verfügbar", "Zugang benötigt", "Nicht verfügbar", "Wird geladen": source connected, partially available, access required, not available, loading), source, number of items, source date, link "Abdeckung & Quelle" (coverage & source; detail sheet of the layer) | MUST |
| U-32 | Items are shown in lists as the **box of their kind** (U-80), in the compact variant | MUST |
| U-33 | In "Messwerte" additionally a switchable **table view**: place/station, value with unit and assessment, data status, source as link, "Auf Karte anzeigen" | SHOULD |
| U-34 | Incremental loading: first 60 items, "Weitere Einträge anzeigen (N)" (show more items (N)) | MUST |
| U-35 | Empty states with cause: "Datenzugang noch nicht eingerichtet", "Quelle derzeit nicht verfügbar", "Keine passenden Einträge", "Keine Einträge im abgefragten Umfang", "Daten werden abgerufen ..." (data access not set up yet, source currently not available, no matching items, no items in the queried scope, fetching data ...); below that the layer notice and "Originalquelle öffnen" (open original source) | MUST |
| U-36 | The layer notice is below the list | MUST |

#### Change 1 to 7.5: selector of the level ("Warnstufe")

> **Status: Approved by the product owner on 2026-12-22.** Written the same day after the product owner's request ("Criticality selector in warnings and IT sec overviews") and decisions of the same day: a lowest level is chosen, entries without a level are hidden while a level is chosen, the choice is part of the address.

| ID | Requirement | Prio |
|---|---|---|
| U-39 | **Selector "Warnstufe":** the list of a layer whose entries carry a level (today `warnings` in "Warnungen" and `itsecurity` in "IT-Security") has, after the text filter, a select field "Warnstufe" with "Alle" (default), "ab Mäßig", "ab Schwer" and "nur Extrem". A level chosen shows the entries of that level and higher on the scale Gering, Mäßig, Schwer, Extrem: for a warning its severity, for an advisory the rank of its level in the same wording (U-38). An entry without a level (a warning of unknown severity, an advisory whose issuer gives none) is shown only with "Alle". The selector and the text filter (U-30) both count, also in the section "Grenzgebiet"; a choice that leaves no entry of a layer that has some shows "Keine passenden Einträge" (U-35). The map, the map notice and the status line are not filtered | MUST |
| U-62 | *(extended)* **Level in the address:** the chosen level is part of the address as `level` with `moderate`, `severe` or `extreme` (`?country=DE&view=events&level=severe`), whatever the case; "Alle" has no `level`, and any other value counts as "Alle". A link with `level` opens the list with that level chosen; the address follows the selector. Another view or another layer of the list resets the level to "Alle"; another country or region keeps it. Where the list has no selector (the overview, "Messwerte", a layer without levels) `level` has no effect and is not kept | MUST |

**Acceptance criteria of U-39** (warnings W-Gering, W-Mäßig, W-Schwer, W-Extrem and W-Unbekannt, one per severity; advisories A1 to A4 with the ranks 1 to 4 and A0 without a level)

- **U-39.AC01** Given "Warnungen" with the layer `warnings`, or "IT-Security", then the controls show the select field "Warnstufe" with the choices "Alle", "ab Mäßig", "ab Schwer", "nur Extrem" in this order, and "Alle" is chosen.
- **U-39.AC02** Given "Messwerte", or "Warnungen" with the layer `nature` or `traffic`, then there is no field "Warnstufe".
- **U-39.AC03** Given the five warnings, then "Alle" shows all five, "ab Mäßig" shows W-Mäßig, W-Schwer and W-Extrem, "ab Schwer" shows W-Schwer and W-Extrem, and "nur Extrem" shows W-Extrem.
- **U-39.AC04** Given the five advisories, then "Alle" shows all five, "ab Mäßig" shows A2, A3 and A4, "ab Schwer" shows A3 and A4, and "nur Extrem" shows A4.
- **U-39.AC05** Given advisories on Google Chrome with rank 4 and with rank 1 and one on Mozilla Firefox with rank 3, when "ab Schwer" is chosen and "chrome" typed into the text filter, then only the one on Chrome with rank 4 is shown.
- **U-39.AC06** Given advisories A0 and A2 only, when "nur Extrem" is chosen, then the list shows "Keine passenden Einträge" and no entry.
- **U-39.AC07** Given entries beyond the border near the selection, when a level is chosen, then the section "Grenzgebiet" shows of them the same levels as the list above.
- **U-39.AC08** Given the address `?country=AT&view=events&level=severe`, then "Warnungen" opens with "ab Schwer" chosen and shows W-Schwer and W-Extrem; `level=moderate` and `level=EXTREME` choose "ab Mäßig" and "nur Extrem"; `level=minor`, `level=5` or no `level` choose "Alle". The same holds for "IT-Security".
- **U-39.AC09** Given "Warnungen" at `?country=AT&view=events`, when the visitor chooses "ab Schwer", then the address is `?country=AT&view=events&level=severe`; with the text filter "Wien" it is `?country=AT&view=events&q=Wien&level=severe`; when the visitor chooses "Alle" again, then it has no `level`.
- **U-39.AC10** Given "Warnungen" with "ab Schwer" chosen, when the visitor switches to "IT-Security" or to the layer `nature`, then "Alle" is chosen and the address has no `level`; when the visitor instead chooses another region or country, then "ab Schwer" stays chosen and in the address.
- **U-39.AC11** Given the address `?country=AT&level=severe` (overview) or `?country=AT&view=measurements&level=severe`, then the page starts without a level and the address loses `level`.

*Decided with the product owner on 2026-12-22: a lowest level instead of single levels; entries without a level hidden while a level is chosen; the choice in the address, not saved in the browser. Assumed without asking: the label "Warnstufe" and the wording of the choices; no choice "ab Gering" (it would only hide the entries without a level); the selector stands after the text filter; the level stays when country or region change and is reset with the view or the layer, like the text filter (U-62.AC03); choosing a level starts the incremental loading again (U-34); the map, the map notice and the counts of the status line stay unfiltered; which layers have the selector is said by the layer package (`levelFilter` of its user interface part). To expect: in "IT-Security" a chosen level leaves few entries, because only the BSI warnings and the critical CERT-Bund advisories carry a level (4 of 44 on 2026-12-22).*

### 7.6 Boxes per kind of item

| ID | Requirement | Prio |
|---|---|---|
| U-80 | **One box of its own per kind of item (D-11)**, not per source. Items of the same kind from different sources look the same. Content per kind: | MUST |
| | - **Warning:** level with fixed warning color (T-07) and as text, warning type, area, "Gültig ab ... bis ..." (valid from ... until ...), text in sections; compact only the first section, shortened | |
| | - **Measured value:** value with unit and reference, measured quantity, assessment with color and label (compact) or with justification (detailed), measurement time, original level of the source, additional values | |
| | - **Model value:** value with unit, short text, additional values, notice "Modellwert, keine Messung" | |
| | - **Earthquake:** magnitude, depth, place, time | |
| | - **Traffic notice:** route, type, start, description | |
| | - **Index:** value on its scale (e.g. Kp 5 of 9), history as a line | |
| | - **News:** topic, time, headline, feed name, button for the matches of the topic assignment (U-85) | |
| | - **Advisory** (2026-12-20): short text and number of the issuer where the item has them (U-38) | |
| U-81 | Every box has the common elements in the same place: header with category or layer and time, title, link to the original source, "Auf Karte anzeigen" (if a location exists) | MUST |
| U-82 | Every box exists in two variants: **compact** (lists, news) and **detailed** (detail sheet, U-42). It is the same box with less or more content, not a second design | MUST |
| U-83 | **Tooltip** on the map (K-07), box and detail sheet show the same details in the same wording for the same item | MUST |
| U-84 | If a new kind is added, it cannot be delivered without its own box (checked by the build) | MUST |
| U-85 | **Why this topic:** the news box (compact and detailed, U-82) has an info button (ℹ️) in the header next to the topic. It shows the matches (Q-NE-07) as "Als „{Thema}“ eingeordnet wegen: {Wörter}", words from title and description alike, without a note where they occur *(changed 2026-12-13, draft: no suffix " (Anrisstext)" any more, AC07)*. The text opens on hover, on keyboard focus and on tap, and is read by screen readers. | MUST [approved] |

**Acceptance criteria U-85**

- **U-85.AC01** *(retired 2026-12-13, replaced by AC07: words from the description no longer carry " (Anrisstext)")* Given a news item with category `conflict` and matches `Riesen-Rakete` (title) and `Angriffe` (description), when the user hovers over the info button, then the text "Als „Konflikte“ eingeordnet wegen: Riesen-Rakete, Angriffe (Anrisstext)" is shown.
- **U-85.AC02** Given the same item, when the info button gets keyboard focus, then the text of AC07 is shown; when the focus leaves, it is hidden.
- **U-85.AC03** Given a touch device, when the user taps the info button, then the text is shown; a second tap or a tap outside hides it. The tap does not open the item or the source.
- **U-85.AC04** Given the box in the compact and in the detailed variant, then both show the info button at the same place with the same text.
- **U-85.AC05** Given a screen reader, then the button has the accessible name "Warum dieses Thema?" and the text as its description.
- **U-85.AC06** Given a news item without `matches` (a snapshot written before Q-NE-07 is served until the next fetch of the feeds), then its box is shown as before, without the info button. *(added and approved 2026-12-13 after a blank page with old snapshots)*
- **U-85.AC07** [draft] Given a news item with category `conflict` and matches `Riesen-Rakete` (title) and `Angriffe` (description), when the user hovers over the info button, then the text "Als „Konflikte“ eingeordnet wegen: Riesen-Rakete, Angriffe" is shown; when the pointer leaves, it is hidden.

### 7.7 Detail sheet (side panel)

| ID | Requirement | Prio |
|---|---|---|
| U-40 | **Data sources & coverage:** explanation of the update rhythms; per layer incl. news: status, notice, source, count, fetch time, source date, link to the original source, "Daten ansehen" (view data); section **data usage** with license notices (Open-Meteo CC BY 4.0, warning sources, map basis, RSS) | MUST |
| U-41 | **Layer:** notice, status, fetch time, "Offizielle Quelle öffnen" (open official source); for `warnings`, `nature`, `water` additionally **"Weitere amtliche Informationen"** (further official information) with country-specific links (Appendix D); items as boxes of their kind in the detailed variant (U-82; at most 150, then a reference to the map); empty: "Keine Einträge im abgefragten Umfang ... Dies ist keine allgemeine Entwarnung" (no items in the queried scope ... this is no general all-clear) (for earthquakes with "letzte 7 Tage im Landesumfeld", last 7 days in the country surroundings) | MUST |
| U-42 | **Item:** the box of the item in the detailed variant (U-82); for warnings without text the notice "Die vollständige Warnmeldung mit Verhaltenshinweisen findest du in der offiziellen Quelle" (the complete warning with guidance is in the official source); "Vollständige Originalquelle öffnen" (open complete original source), layer notice and "Alle Einträge dieser Ebene" (all items of this layer) | MUST |
| U-43 | **Without location assignment:** explanation (U-15) and list of these items with layer, source, time, title, area, description, "Originalquelle prüfen" (check original source) | MUST |
| U-44 | Subtitle "{Land} · Quellenstatus und Aktualität" or "{Land} · Quelle, Datenstand und Einordnung" ({country} · source status and currency / source, data status and assessment) | SHOULD |

### 7.8 Updating in the client

| ID | Requirement | Prio |
|---|---|---|
| U-50 | **Only the layers currently needed** are loaded: active map layers, the layer selected in a list, `news` when the news panel is visible, the layers of the key figures, all of them for the source status | MUST |
| U-51 | Reloading at the interval of the layer (the shortest interval of its sources, reported by the status, F-02), **paused in background tabs** (`document.hidden`), immediate reload on return if the state is older than the interval | MUST |
| U-52 | Conditional requests (`ETag`/`If-None-Match`), so that unchanged states only cost a `304` | MUST |
| U-53 | Age of every data status visible; the relative time is re-evaluated regularly (at least every minute) (B-03) | MUST |
| U-54 | Error loading a layer -> layer with status "Nicht verfügbar" and notice "Die Quelle ist derzeit nicht erreichbar. Das ist keine Entwarnung." (the source is currently unreachable; this is no all-clear); last loaded data remain visible, if present | MUST |
| U-55 | On a country switch, running requests of the old country are aborted | MUST |

### 7.9 Settings in the browser

| ID | Requirement | Prio |
|---|---|---|
| U-60 | Saved (only locally, `localStorage`): country, active layers, region, map notice hidden, switch "Grenzgebiet", map section (centre and zoom, restored only for the same country and region); separately the selected light/dark. Invalid saved values are discarded. Missing or blocked storage must not impair anything | MUST |
| U-61 | The storage key can be set via the configuration of the host page (e.g. per user, so that users of one browser do not mix) | SHOULD |
| U-62 | **Linkable selection** (2026-12-12): on the start page country, region and view are part of the address (`?country=DE&region=DE-BY&view=events`). A link opens exactly that selection, whatever was saved; the address follows the selection, so it can be copied and survives a reload. Values that are not allowed are ignored. Embedded in a page of another site the address is only used when that page switches it on *(added and approved 2026-12-20: `view` also takes `itsecurity`, U-37)* | SHOULD |

---

## 8. Theming, presentation, accessibility

| ID | Requirement | Prio |
|---|---|---|
| T-01 | Custom element with Shadow DOM, no iframe | MUST |
| T-02 | Documented set of CSS variables (colors, font, shape, controls) with own default values; font `inherit` by default | MUST |
| T-03 | `::part()` for header, layer list, legend, detail sheet | SHOULD |
| T-04 | The map style is generated from the same variables and set anew on theme change | MUST |
| T-05 | Light/dark via attribute `theme="light|dark"`; without a preset `prefers-color-scheme`; an own toggle only without a preset from the host page | MUST |
| T-06 | **Layer colors** (initial values, each declared by its layer package and overridable as `--cs-layer-<id>`): warnings `#dc8c2b`, weather `#388bbb`, air `#348f7b`, pollen `#c2507e`, water `#398ed4`, nature `#9476ce`, space `#a37dc2`, radiation `#b0a235`, traffic `#768d9f`, news `#657488`; icons per layer | SHOULD |
| T-07 | **Warning level and assessment colors are fixed** and cannot be changed via theming; variants only for light/dark and accessibility | MUST |
| T-08 | Color is never the only carrier of information: assessments always have a label; `unknown` additionally dashed | MUST |
| T-09 | Keyboard operability, visible focus, ARIA labels, status messages as a live region; `prefers-reduced-motion` is respected | MUST |
| T-10 | Embedding mode: header can be hidden (`header="none"`), full width | SHOULD |
| T-11 | Colours of the header as variables (`--cs-header-bg`, `--cs-header-text`, `--cs-header-line`) like all others; the element marks the theme in effect as `data-theme` on itself, so a host page can give its variables a value per theme; the operator keeps colours and logo in `<WEBROOT>/custom/`, which updates never overwrite; logo and favicon in any format, a dark logo, link and alt text via `custom/branding.json` (B-D2, B-D3) | MUST |

---

## 9. Language, time, numbers

| ID | Requirement | Prio |
|---|---|---|
| I-01 | All UI texts via i18n, initially German only | MUST |
| I-02 | **Display in the language and time zone of the browser.** Date, time and number formats follow the language of the browser (`navigator.languages`), the time zone follows the browser setting. The conversion from UTC (D-12) to the time zone of the browser happens exclusively at display time | MUST |
| I-03 | Data status briefly with day, month, hour and minute in the format of the browser language (`Intl.DateTimeFormat`), e.g. "28.09., 12:15" for German; missing: "kein Datenstand" (no data status). No hard-wired format | MUST |
| I-04 | Measured values with up to 3 decimal places (radiation, gauges), temperature with 1, AQI with none | SHOULD |

---

## 10. Embedding and host page

| ID | Requirement | Prio |
|---|---|---|
| E-01 | Configuration via attributes of the element or a configuration object: base URL of the snapshots, URL of the tiles and glyphs, default country, language, theme, storage key, embedding mode | MUST |
| E-02 | **WoltLab host page:** own page with template (no iframe), login required, **group permission** instead of `allowed_group_ids`, banned users excluded, page not indexable and not on the start page, ACP options for default country and the like, mapping of the forum style variables to the theming variables | MUST |
| E-04 | For geolocation the page needs the permission in the context of the host page | MUST |
| E-05 | **Start page for members only** (ACCESS-AND-BRANDING A-D1 to A-D5): an auth provider (plugin in `plugins/auth/`, `auth` in `config.php`) decides per request whether the start page shows the map; a visitor who is not admitted sees the header and a members card with the name of the community and its login (back to CommonSight) and registration links. Only the start page is protected; data, tiles and status stay public. Closed on every failure, which is logged; nothing about visitors is kept or logged. Without a provider the page is open | MUST |
| E-06 | **WoltLab provider:** members are users of the forum with a session active within 60 days who are not banned (session cookie of WoltLab Suite 6, read from the forum database with own read-only access data or the forum's `config.inc.php`); logging out takes effect at once | MUST |
| E-07 | **Situation level for the forum** (SITUATION-LEVEL L-D1 to L-D5): per country a level from 1 (nothing) to 5 (massive situation) only from the official warnings, the sources made comparable on one colour scale (yellow, orange, red, violet); orange 2, red 3, violet 4, one more from a quarter of the states or cantons; served by `api/situation.php`, readable by the sites named in `situation.allowOrigins`; "unknown", never 1, for a failed or missing layer and for one of which no source is current any more; while only some of its sources are late or missing the level stays, marked incomplete ("unvollständig"), because it may be too low *(changed 2026-12-12: before, one late source made the whole country unknown)*; shown by `box/situation.js` in a WoltLab sidebar box | SHOULD |

---

## 11. Legal and attribution

| ID | Requirement | Prio |
|---|---|---|
| R-01 | The source of every layer and every item is visible and linked | MUST |
| R-02 | License notices: Open-Meteo/CAMS CC BY 4.0; GeoSphere Austria CC BY 4.0 with area basis Statistik Austria; OSM (ODbL) and Protomaps; region borders according to Appendix C | MUST |
| R-03 | The Austrian region borders (derived, CC BY-SA 2.0) are passed on under the same license; the application code is licensed under the AGPL-3.0 | MUST |
| R-04 | The license texts of the application and of all third-party parts (libraries, fonts, glyphs, map and region data) are shipped together in one place, with an overview of what is licensed how | MUST |
| R-05 | Privacy notice: thanks to the fetcher and own tiles, no third parties receive users' connection data | MUST |
| R-06 | Logo and favicon belong to the application, the font is delivered locally with its license; the map font needs its own glyphs with a suitable license | MUST |

---

## 12. General requirements on the architecture

Apply to backend and frontend. The concrete rules and how they are checked are in `ARCHITECTURE.md`, section 1.3.

| ID | Requirement | Prio |
|---|---|---|
| N-01 | **Strict separation of responsibilities.** Every class, every module and every function has exactly one responsibility and implements only that. | MUST |
| N-02 | **Separation of task types.** Domain logic, input/output (network, files, locks, clock, browser, map), flow control and presentation live in separate building blocks. Domain logic contains no input/output. | MUST |
| N-03 | **Directed dependencies.** Dependencies point in one direction only, without cycles. Every building block receives exactly the dependencies it needs, passed explicitly; no aggregate objects, no global state. | MUST |
| N-04 | **No catch-all classes.** No classes or modules that bundle several sources, layers or tasks. | MUST |
| N-05 | **Isolated testability.** Every building block of the domain logic can be tested without network, file system and clock, and is tested that way. | MUST |
| N-06 | **Checkable and checked.** Compliance with N-01 to N-05 is checked automatically in the build where possible and otherwise in code review; a violation prevents acceptance. | MUST |

---

## 13. Integrations

Concept: an integration plugin offers actions in another system for single items; the first one creates a thread for a warning in a WoltLab forum (previval.org). Decided with the product owner on 2026-12-16; approved on 2026-12-16.

### 13.1 Integration API (generic)

| ID | Requirement | Prio |
|---|---|---|
| X-01 | **Integration plugins:** a further kind of plugin in `plugins/integrations/<id>/` declares one or more actions, each with an id, the items it applies to (layer and kind of item), the label of its button and the label once done (German texts of the plugin). The operator activates an integration with its settings in `config.php` (`integrations`); without an active integration no button appears anywhere *(changed and approved 2026-12-16: an action declares only the label of its button and, optionally, the label of its confirm button; no label once done. Look and typography of button, link and dialog are CommonSight's, AC04)* | MUST [approved] |
| X-02 | **Button in the detail sheet:** for an item an active action applies to, the detail sheet shows a button with the label of the action, only for visitors the start page admits. Which button shows depends on the state of the action for this item and this visitor (X-03), asked when the detail sheet opens; until the answer there is no button | MUST [approved] |
| X-03 | **State of an action** for an item and a visitor: `available` (button with the label of the action, X-04), `done` with an address (button with the label once done, opens the address in a new tab), `unavailable` (no button, e.g. the visitor may not do it). If the state cannot be determined, there is no button *(changed and approved 2026-12-16: `done` carries the result of the action, X-04: confirmation message, result link and link text, each optional. The detail sheet shows a link only when the result has a result link: its link text, or without one the complete address, opened in a new tab; without a result link it shows neither button nor link. AC03 to AC05 replace AC01)* | MUST [approved] |
| X-04 | **Carrying out with preview:** the button opens a dialog with the content the action will create (preview from the plugin) and an optional comment of the visitor (plain text, at most 1,000 characters), and the buttons "Abbrechen" (cancel) and the confirm label of the action. Confirmed: on success the state becomes `done` with its address and the dialog shows "Erledigt" with the link; on failure the dialog stays open with the message of X-08 *(changed and approved 2026-12-16: the confirm button carries the confirm label of the plugin, "Absenden" (send) if it declares none. On success the plugin returns the result: `confirmationMessage`, `resultLink` (http or https), `linkText`, each optional, texts of the plugin. The dialog shows the confirmation message, "Die Aktion wurde durchgeführt." (the action was carried out) if there is none; below it the result link with its link text, or without one the complete address; without a result link no link. The state becomes `done` with this result (X-03). A refusal keeps its message of the plugin. AC05 to AC09 replace AC01 and AC02)* *(changed 2026-12-16 by decision of the product owner: no comment field, in no action; the dialog shows the preview and the two buttons only, the browser sends no comment; AC03 retired, AC10 replaces AC05)* *(added 2026-12-16 by decision of the product owner: the preview of the plugin can say that there is nothing to carry out; the dialog then shows the preview and "Schließen" (close) only, and the server refuses carrying it out without asking the plugin to, AC11)* | MUST [approved] |
| X-05 | **Endpoint** `api/action.php`: asking the state, the preview and carrying out. Protected like the error reports (A-08): only visitors the start page admits (`403`), not from a foreign site (`403`), carrying out only with `POST` (`405`), at most 16 KB (`413`). The browser sends only layer, scope, item id, action id and the comment; the server takes the item from its **current snapshot** (an item no longer there: `404`) *(changed 2026-12-16 by decision of the product owner: no comment field, in no action; the dialog shows the preview and the two buttons only, the browser sends no comment)* | MUST [approved] |
| X-06 | **Identity of the visitor:** the auth provider (section 8 of PLUGIN-DEVELOPMENT) names the visitor it admits (id and name in the community); an action acts in that identity. Without an identity (no auth provider, or it names none) every action is `unavailable` *(changed and approved 2026-12-16: **no identity in the core.** CommonSight manages no identity and no permissions of visitors; besides the start page gate (an auth provider plugin) it knows nothing about who a visitor is, and the integration interface has no visitor. The core hands the integration the cookies of the request and the address of the start page; whether an action needs to know the visitor, and how it learns it, is the plugin's business, e.g. `woltlab-thread` from the forum session, X-WT-01. A plugin that cannot learn what it needs answers `unavailable`. AC02, AC03 replace AC01)* | MUST [approved] |
| X-07 | (retired) **Limit:** a visitor carries out at most 10 actions per hour (`429` beyond, message "Zu viele Aktionen. Bitte später erneut versuchen." (too many actions, try again later)) *(retired 2026-12-16: a limit per visitor needs to tell visitors apart, which the core does not, X-06; a plugin that needs a limit keeps its own, e.g. X-WT-09)* | SHOULD [approved] |
| X-08 | **Failures:** the other system unreachable or refusing: "Aktion fehlgeschlagen. Bitte später erneut versuchen." (action failed, try again later); item no longer in the snapshot: "Diese Meldung ist nicht mehr aktuell." (this item is no longer current). The log gets action, layer, item id, outcome and cause, never the comment, name or id of the visitor *(changed 2026-12-16 by decision of the product owner: no comment field, in no action; the dialog shows the preview and the two buttons only, the browser sends no comment: the log gets nothing of the request)* | MUST [approved] |

**Acceptance criteria X-01 to X-08**

- **X-01.AC01** Given no integration in `config.php`, when a visitor opens the detail sheet of a warning, then it has no action button and the browser asks `api/action.php` nothing.
- **X-01.AC02** Given an active integration whose action applies to layer `warnings`, kind `warning`, when a visitor opens the detail sheet of a gauge (layer `water`), then it has no action button.
- **X-01.AC03** Given an integration with an invalid setting, when `fetcher.php check` runs, then it reports the setting as a configuration error.
- **X-01.AC04** Given the action `note` declared with label "Testaktion" and no confirm label, when the status lists the actions, then the action carries its label and no other text.
- **X-02.AC01** Given an active action for warnings and an admitted visitor for whom it is `available`, when the visitor opens the detail sheet of a warning, then it shows one button with the label of the action.
- **X-02.AC02** Given the same, while the state has not been answered yet, then the detail sheet shows no button.
- **X-03.AC01** (retired 2026-12-16: replaced by AC03 to AC05) Given the state `done` with address `https://forum.example/thread/1`, when the detail sheet opens, then the button carries the label once done and opens that address in a new tab.
- **X-03.AC02** Given the state `unavailable`, or `api/action.php` answers with an error or not within 10 s, when the detail sheet opens, then it has no action button.
- **X-03.AC03** Given the state `done` with result link `https://forum.example/thread/1` and link text "Zum Thema im Forum", when the detail sheet opens, then it shows the link "Zum Thema im Forum" to that address, opening in a new tab, and no action button.
- **X-03.AC04** Given the state `done` with result link `https://forum.example/thread/1` and no link text, when the detail sheet opens, then the link reads "https://forum.example/thread/1".
- **X-03.AC05** Given the state `done` without result link, when the detail sheet opens, then it shows neither an action button nor a link.
- **X-04.AC01** (retired 2026-12-16: replaced by AC05, AC06) Given an `available` action, when the visitor presses its button, then a dialog shows the title and text of the preview, an empty comment field, "Abbrechen" and the confirm label.
- **X-04.AC02** (retired 2026-12-16: replaced by AC07 to AC09) Given the dialog with the comment "Bei uns schon Hagel", when the visitor confirms and the action succeeds, then the dialog shows "Erledigt" with the link to the result, and the button in the detail sheet changes to the label once done.
- **X-04.AC03** (retired 2026-12-16: no comment field) Given a comment of 1,001 characters, then the confirm button is disabled and the field says "Höchstens 1.000 Zeichen" (at most 1,000 characters); the server refuses such a comment with `400`.
- **X-04.AC04** Given the dialog, when the visitor presses "Abbrechen", then nothing is sent and the state stays `available`.
- **X-04.AC05** (retired 2026-12-16: replaced by AC10, no comment field) Given an `available` action with confirm label "Ausführen", when the visitor presses its button, then a dialog shows the title and text of the preview, an empty comment field, "Abbrechen" and "Ausführen".
- **X-04.AC06** Given an action without confirm label, when the dialog opens, then its confirm button reads "Absenden".
- **X-04.AC07** Given the dialog, when the visitor confirms and the plugin returns confirmation message "Thema erstellt", result link `https://forum.example/thread/7` and link text "Öffnen", then the dialog shows "Thema erstellt" and the link "Öffnen" to that address, and the detail sheet shows the link "Öffnen" instead of the button.
- **X-04.AC08** Given the plugin returns a result without confirmation message and without result link, when the visitor confirms, then the dialog shows "Die Aktion wurde durchgeführt." and no link, and the detail sheet shows neither button nor link.
- **X-04.AC10** Given an `available` action with confirm label "Ausführen", when the visitor presses its button, then a dialog shows the title and text of the preview, "Abbrechen" and "Ausführen", and no comment field.
- **X-04.AC11** Given an action whose preview says that there is nothing to carry out, when the visitor presses its button, then the dialog shows the preview and "Schließen", no confirm button and no "Abbrechen"; a request to carry it out is answered `403` and the plugin does not carry out.
- **X-04.AC09** Given the plugin returns result link `https://forum.example/thread/7` without link text, when the visitor confirms, then the dialog shows the link "https://forum.example/thread/7".
- **X-05.AC01** Given a visitor the start page does not admit, when they post to `api/action.php`, then the answer is `403` and nothing is carried out.
- **X-05.AC02** Given a request with `Sec-Fetch-Site: cross-site`, then the answer is `403`.
- **X-05.AC03** Given carrying out with `GET`, then the answer is `405` with `Allow: POST`.
- **X-05.AC04** Given a body of more than 16 KB, then the answer is `413`.
- **X-05.AC05** Given a request for an item id that is not in the current snapshot of the layer and scope, then the answer is `404` and the dialog shows "Diese Meldung ist nicht mehr aktuell."
- **X-05.AC06** Given a request that also sends a title or text, then the server ignores them and uses only the item from its snapshot (also a field `comment`, 2026-12-16).
- **X-06.AC01** (retired 2026-12-16: replaced by AC02, AC03) Given an auth provider that admits but names no identity (or no auth provider at all), then every action is `unavailable`.
- **X-06.AC02** Given no auth provider and an action whose plugin needs to know nothing about the visitor, when a visitor opens the detail sheet of a warning, then the button shows and the action can be carried out.
- **X-06.AC03** Given a request with the cookie `forum_session=abc123`, when the state of an action is asked, its preview loaded or it is carried out, then the plugin receives that cookie with the call.
- **X-07.AC01** (retired 2026-12-16, with X-07) Given a visitor who carried out 10 actions within the last hour, when they confirm an eleventh, then the answer is `429` and the dialog shows "Zu viele Aktionen. Bitte später erneut versuchen."
- **X-08.AC01** Given the other system answers with an error, when the visitor confirms, then the dialog stays open with "Aktion fehlgeschlagen. Bitte später erneut versuchen.", and the log line holds action, layer, item id, outcome and cause, and nothing of the request (no cookie).

### 13.2 Integration `woltlab-thread`: forum thread for a warning (previval.org)

| ID | Requirement | Prio |
|---|---|---|
| X-WT-01 | **Scope:** the integration `woltlab-thread` offers for every warning (layer `warnings`, kind `warning`, DE, AT, CH) the action "Thema im Forum erstellen" (create a thread in the forum), once done "Zum Thema im Forum" (to the thread in the forum), confirm label "Im Forum posten" (post in the forum) *(changed and approved 2026-12-16: "Zum Thema im Forum" is the link text of its result, X-04, with the confirmation message "Das Thema wurde im Forum erstellt." (the thread was created in the forum) and the address of the thread as result link; the state `done` carries the same link text and link)*. Settings: address of the forum, id of the board (previval.org: 69, "Warnmeldungen DE/AT/CH"), shared secret. It needs the auth provider `woltlab` of the same forum (X-06) *(changed and approved 2026-12-16: it no longer depends on the auth provider. It learns the user itself: from the forum's session cookie (setting: name of the cookie), which it hands to the forum package; the package resolves the session to the user. Without a session of a user its action is `unavailable`. AC02 retired)* | MUST [approved] |
| X-WT-02 | **Forum package:** a WoltLab package (part of the integration, installed in the forum by its administrator) offers the forum side: it creates the thread with the means of the forum itself, so that counters, notifications and search index stay right, in the name of the given user in the configured board, and answers the state (X-03). CommonSight calls it server to server; every call is signed with the shared secret and a time stamp, the package refuses calls without a valid signature or older than 5 minutes | MUST [approved] |
| X-WT-03 | **Who may:** the action is `available` only for a user who exists in the forum, is not banned and may start threads in the board; otherwise `unavailable`. The package checks this again when carrying out | MUST [approved] |
| X-WT-04 | **One thread per warning:** the key of a warning is scope, layer and item id (stable per D-10, also across updates of the warning). If a thread for the key exists in the board, the state is `done` with its address for every user. If that thread was deleted, the key is free again. Two users at the same time get one thread: the second gets `done` with the thread of the first | MUST [approved] |
| X-WT-05 | **Title:** "<level> <hazard>: <area>" in the wording of the box (U-83), e.g. "Orange Gewitter: Wien, Niederösterreich", cut to 255 characters with "…" *(changed 2026-12-16 by decision of the product owner: the plugin keeps its own German texts for level, hazard and source, as the core resolves no texts on the server; a hazard it does not know is replaced by the title of the warning, a warning without colour level takes its severity, e.g. "Schwer")* | MUST [approved] |
| X-WT-06 | **First post:** the comment of the visitor (if any) as its own paragraph first, then: level and hazard, area, validity, the text of the warning (description and instructions as delivered), "Quelle: <source>" with the link of the warning (D-10 `url`), and "In CommonSight ansehen" with a link to the start page with country and region of the warning in the view "Warnungen" (U-62). The comment goes in as plain text: markup in it is shown, not interpreted *(changed 2026-12-16 by decision of the product owner: no comment; the first post starts with level and hazard. AC02 retired, AC01 without the comment)* | MUST [approved] |
| X-WT-07 | **Preview:** the dialog (X-04) shows exactly the title and first post that will be posted (without the comment, which follows from the field) *(changed 2026-12-16: there is no comment)* | MUST [approved] |
| X-WT-09 | **Limit** *(added and approved 2026-12-16, replaces X-07 for this integration)*: the forum package lets a user create at most 10 threads per hour through CommonSight; beyond it the action is refused with the message "Zu viele Aktionen. Bitte später erneut versuchen." | SHOULD [approved] |
| X-WT-08 | **Failures:** forum package not reachable, signature refused or other error: message of X-08; the user cannot start threads (any more): state `unavailable` and the message "Du darfst in diesem Forum keine Themen erstellen." (you may not create threads in this forum) | MUST [approved] |

**Acceptance criteria X-WT-01 to X-WT-08**

- **X-WT-01.AC01** Given the integration with forum `https://previval.org/forum/`, board 69, a secret and the name of the forum's session cookie, when a logged-in member who may post opens the detail sheet of an AT warning without a thread, then the button "Thema im Forum erstellen" shows. *(changed 2026-12-16 by decision of the product owner: without the auth provider, as X-WT-01 no longer depends on it; the criterion checks the same)*
- **X-WT-01.AC02** (retired 2026-12-16: no dependency on the auth provider) Given the integration but the auth provider of another forum or none, then `fetcher.php check` reports a configuration error.
- **X-WT-02.AC01** Given a call to the forum package with a wrong signature, or with a time stamp 6 minutes old, then the package refuses it and creates nothing.
- **X-WT-02.AC02** Given a valid call to create, then the forum has a new thread in board 69 whose author is the user, the board's thread and post counters rose by one, and the thread is found by the forum search.
- **X-WT-03.AC01** Given a banned user, or a user whose groups may not start threads in board 69, then the state is `unavailable` and there is no button.
- **X-WT-03.AC02** Given a user who loses the permission between opening the dialog and confirming, then nothing is created and the dialog shows "Du darfst in diesem Forum keine Themen erstellen."
- **X-WT-04.AC01** Given a thread created for warning `dwd:2.49.0.0.276.0.DWD.PVW.1734.1` (scope DE), when another user opens the detail sheet of that warning, then the button is "Zum Thema im Forum" and opens that thread.
- **X-WT-04.AC02** Given the warning was updated (same id, new end time), then the state is still `done` with the same thread.
- **X-WT-04.AC03** Given the thread was deleted in the forum, when the detail sheet opens, then the state is `available` again.
- **X-WT-04.AC04** Given two users who confirm for the same warning at the same time, then exactly one thread exists and both end with `done` and its address.
- **X-WT-05.AC01** Given the AT warning level orange, hazard "Gewitter", area "Wien, Niederösterreich", then the title is "Orange Gewitter: Wien, Niederösterreich".
- **X-WT-05.AC02** Given an area of 300 characters, then the title has 255 characters and ends with "…".
- **X-WT-06.AC01** Given this warning, then the first post starts with "Warnstufe Orange · Gewitter", followed by "Wien, Niederösterreich", "Gültig ab 28.09., 12:00 bis 29.09., 08:00", the warning text, "Quelle: GeoSphere Austria" with the link of the warning, and "In CommonSight ansehen" linking to `<start page>?country=AT&region=AT-9&view=events`.
- **X-WT-06.AC02** (retired 2026-12-16: no comment) Given the comment `<b>fett</b> [url=https://x.example]x[/url]`, then the post shows these characters literally, without bold text or link.
- **X-WT-06.AC03** (retired 2026-12-16: same as AC01 without comment) Given no comment, then the first post starts with "Warnstufe Orange · Gewitter".
- **X-WT-07.AC01** Given the dialog for this warning, then its preview shows the same title and lines as X-WT-05.AC01 and X-WT-06.AC01.
- **X-WT-09.AC01** Given a user who created 10 threads through CommonSight within the last hour, when they confirm an eleventh, then nothing is created and the dialog shows "Zu viele Aktionen. Bitte später erneut versuchen."
- **X-WT-08.AC01** Given the forum package does not answer within 10 s, when the user confirms, then the dialog shows "Aktion fehlgeschlagen. Bitte später erneut versuchen." and no thread exists.

*Change approved 2026-12-16, decided with the product owner: the plugin tells only the label (and optionally the confirm label, default "Absenden"); look and typography are CommonSight's; the result of an action is confirmation message (default "Die Aktion wurde durchgeführt."), result link and link text, each optional; a refusal keeps the message of the plugin. Assumed without asking: the texts of a result are German texts of the plugin (keys of its `messages/de.json`, with parameters, as all plugin texts, I-01); the detail sheet shows only the link of a done action, not its confirmation message.*

*Approved 2026-12-16. Decided with the product owner: a forum package with a server call (no direct database write, no pre-filled form), one thread per warning with a link to it, preview with an optional comment, the template of X-WT-05/06. Assumed without asking: the integration is a general WoltLab one with previval.org as its configuration; the limit of 10 actions per hour (X-07); a comment of at most 1,000 characters; the link goes to country and region of the warning, as a link to a single warning does not exist yet (U-62); the log keeps nothing about the visitor (as A-08); the labels "Thema im Forum erstellen", "Zum Thema im Forum", "Im Forum posten".*

### 13.3 Change 1 to 13: action button on the cards of the lists, and for IT security entries

Status: **Approved** by the product owner on 2026-12-20. Asked for by the product owner on 2026-12-20: the button of an action was only in the detail sheet (X-02), which a card of a list opens only through its title, and no action applied to IT security entries. *(Corrected 2026-12-20: the first wording said the cards do not open the detail sheet and IT security entries have none; both was wrong, the product owner was told and kept the change.)* Nothing of X-01 to X-08 and X-WT-01 to X-WT-09 is retired; X-WT-01 is widened by X-WT-10.

| ID | Requirement | Prio |
|---|---|---|
| X-09 | **Button on the cards of the lists:** a card in a list view ("Warnungen" with its section "Grenzgebiet", "IT-Security") shows, for an item an active action applies to, the same button or link as the detail sheet would (X-03, X-04), below the link to the source. Until the state of the item is known the card shows none. The dialog, its texts and the failures are those of X-04 and X-08; after carrying out, the card shows the link of the result. The detail sheet keeps its button (X-02); table rows and the map get none | MUST [approved] |
| X-10 | **States of several items in one request:** the browser asks the states of the cards a list shows in one request per action and scope: `POST api/action.php` with `{"op": "states", "action", "layer", "scope", "items": [<item id>, …]}`, at most 50 items (a longer list is asked in several requests), protected as in X-05. The answer is `{"states": {"<item id>": <state as in X-03>, …}}`; an item that is not in the current snapshot is left out. The integration is asked once for all items of the request, not once per item. Asked when a list view opens, for the cards "Mehr anzeigen" adds, and for items that arrive with new data; an item whose state is known from the detail sheet or the list is shown with that state meanwhile | MUST [approved] |
| X-WT-10 | **IT security entries:** with the setting `advisoryBoard` (id of a board) the integration offers a second action for every IT security entry (layer `itsecurity`, kind `advisory`) with the same labels as for warnings (X-WT-01), creating the thread in that board. Without the setting the action does not exist: the status does not name it and no IT security card has a button. X-WT-02 to X-WT-04, X-WT-08 and X-WT-09 hold for it as for warnings, with this board; the limit of X-WT-09 counts the threads of both actions together | MUST [approved] |
| X-WT-11 | **Title of an IT security thread:** the title of the entry as delivered, cut to 255 characters with "…" | MUST [approved] |
| X-WT-12 | **First post of an IT security thread:** the level in the wording of the card and the category ("Warnstufe Schwer · Browser"; an entry without level: only the category), "Veröffentlicht: <date and time>" in the format of X-WT-06, the short text if the entry has one, "Quelle: <source>" with the link of the entry, and "In CommonSight ansehen" with a link to the start page with the country of the entry in the view "IT-Security". The preview (X-WT-07) shows exactly this title and post | MUST [approved] |
| X-WT-13 | **Forum package, several states:** the package answers the states of several keys in one signed call (`{"op": "states", "board", "session", "keys": [...]}` → `{"states": {"<key>": {"state", "link"?, "reason"?}, …}}`), each as the single state of X-WT-03 and X-WT-04 would be; session and permission are checked once per call. Package version 1.0.3 | MUST [approved] |

**Acceptance criteria**

- **X-09.AC01** Given an active action for warnings and an admitted visitor for whom it is `available` for a warning, when the visitor opens the view "Warnungen", then the card of that warning shows one button with the label of the action, below the link to the source.
- **X-09.AC02** Given the same, while the states have not been answered yet, then no card shows a button.
- **X-09.AC03** Given the state `done` with result link `https://forum.example/thread/1` and link text "Zum Thema im Forum" for a warning, then its card shows the link "Zum Thema im Forum" to that address, opening in a new tab, and no button.
- **X-09.AC04** Given the state `unavailable` for a warning, or the request for the states fails or is not answered within 10 s, then its card shows neither button nor link.
- **X-09.AC05** Given a card with the button, when the visitor presses it, then the dialog of X-04 opens for that item; when the visitor confirms and the plugin returns result link `https://forum.example/thread/7` and link text "Öffnen", then the card shows the link "Öffnen" instead of the button.
- **X-09.AC06** Given an active action for warnings only, when the visitor opens the list of another layer of the view "Warnungen" (e.g. earthquakes) or the view "IT-Security", then no card has a button and the browser asks no states for them.
- **X-09.AC07** Given no integration in `config.php`, when a visitor opens the view "Warnungen", then no card has a button and the browser asks `api/action.php` nothing.
- **X-09.AC08** Given a warning in the section "Grenzgebiet" for which the action is `available`, then its card shows the button, and the request for its state names the scope of the snapshot the warning comes from.
- **X-09.AC09** Given the table instead of the cards, then the rows have no button.
- **X-10.AC01** Given a list of 3 warnings of scope DE, when the view opens, then the browser sends one `POST` with op `states`, the action, layer `warnings`, scope `DE` and the 3 item ids, and the integration is asked once.
- **X-10.AC02** Given a list of 60 warnings of one scope, then the browser sends two requests, with 50 and 10 items.
- **X-10.AC03** Given "Alle Länder" with warnings of DE and AT in the list, then the browser sends one request per scope, each with the items of that scope.
- **X-10.AC04** Given a request with the items `a` (in the current snapshot) and `b` (not in it), then the answer holds a state for `a` and nothing for `b`.
- **X-10.AC05** Given a request with 51 items, then the answer is `400`.
- **X-10.AC06** Given a visitor the start page does not admit, or `Sec-Fetch-Site: cross-site`, then the answer is `403`.
- **X-10.AC07** Given the integration fails for the request, then the answer names every item of the snapshot as `unavailable` and the log gets one line with action, layer, outcome and cause, and nothing of the request.
- **X-10.AC08** Given 60 cards shown and their states known, when the visitor presses "Mehr anzeigen" and 60 more appear, then the browser asks only the states of the new items.
- **X-WT-10.AC01** Given the integration with `advisoryBoard` 70, when the status lists the actions, then it names two: one for layer `warnings`, kind `warning`, and one for layer `itsecurity`, kind `advisory`, both with the label "Thema im Forum erstellen".
- **X-WT-10.AC02** Given the integration without `advisoryBoard`, then the status names only the action for warnings.
- **X-WT-10.AC03** Given `advisoryBoard` 70 and board 69, when a member confirms for an IT security entry, then the forum package is asked to create the thread in board 70; for a warning, in board 69.
- **X-WT-10.AC04** Given `advisoryBoard` with the value `0` or `"x"`, when `fetcher.php check` runs, then it reports the setting as a configuration error.
- **X-WT-10.AC05** Given a thread created for the DE entry `bsi-buergercert:2026-0815`, when another member opens the view "IT-Security", then the card of that entry shows the link "Zum Thema im Forum" to that thread.
- **X-WT-11.AC01** Given the entry "Google Chrome: Mehrere Schwachstellen", then the title of the thread is "Google Chrome: Mehrere Schwachstellen".
- **X-WT-11.AC02** Given an entry title of 300 characters, then the title of the thread has 255 characters and ends with "…".
- **X-WT-12.AC01** Given the DE entry "Google Chrome: Mehrere Schwachstellen" of the source "BSI / Bürger-CERT", level rank 3, category `browser`, published 2026-12-18 09:15 (Europe/Berlin), short text "Google hat mehrere Schwachstellen in Chrome behoben." and link `https://wid.cert-bund.de/portal/wid/kurzinformationen?id=1`, then the first post is, in this order: "Warnstufe Schwer · Browser", "Veröffentlicht: 18.12., 09:15", "Google hat mehrere Schwachstellen in Chrome behoben.", "Quelle: BSI / Bürger-CERT" with that link, and "In CommonSight ansehen" linking to `<start page>?country=DE&view=itsecurity`.
- **X-WT-12.AC02** Given the same entry without level, then the first post starts with "Browser".
- **X-WT-12.AC03** Given the same entry without short text, then the line "Veröffentlicht: 18.12., 09:15" is followed directly by "Quelle: BSI / Bürger-CERT".
- **X-WT-12.AC04** Given the dialog for this entry, then its preview shows the same title and lines as X-WT-11.AC01 and X-WT-12.AC01.
- **X-WT-13.AC01** Given a valid call with op `states` and the keys `k1` (a thread exists), `k2` (none) by a member who may start threads in the board, then the answer is `{"states": {"k1": {"state": "done", "link": "<address of the thread>"}, "k2": {"state": "available"}}}`.
- **X-WT-13.AC02** Given the same call without a session of a user, then `k1` is `done` with its link and `k2` is `unavailable` with reason `session`.
- **X-WT-13.AC03** Given the same call by a member who may not start threads in the board, then `k2` is `unavailable` with reason `permission`.
- **X-WT-13.AC04** Given a call with op `states` and a wrong signature, then the package refuses it with `401`.
- **X-WT-13.AC05** Given a call with 51 keys, then the package refuses it with `400`.

*Decided with the product owner on 2026-12-20: buttons on the cards of "Warnungen" (with "Grenzgebiet") and "IT-Security", not on table rows or the map; one request for the shown cards; a board of its own for IT security threads (`advisoryBoard`), without which the action is not offered; title = title of the entry; first post as X-WT-12. Assumed without objection: the same labels for both kinds; one thread per entry by the key of X-WT-04, an entry counting under the country whose list it comes from; one limit for both actions; no button before the state is known; BACS entries are included, the thread holds only what CommonSight shows of them (title, link, category), no text of BACS. Assumed without asking: at most 50 items per request (the ids of 50 warnings stay below the 16 KB of X-05); the second action has the id `advisory-thread`; the link of the post names the country only, as IT security has no region; a failed request for several states is logged once, not per item.*

---

### 13.4 Change 2 to 13: structure of the forum postings, and the filter in the address

Status: **Approved** by the product owner on 2026-12-20. Written after the feedback from the forum that the product owner passed on on 2026-12-20 (title with "Warnstufe", the post in labelled fields with the labels in bold, "Originalquelle", "Im Lagezentrum ansehen", links that lead to the warning and not to a list; for IT security the title "IT-SECURITY …") and the product owner's instruction for the direct link ("have the filter expression in the query"). Review answered "as proposed".

| ID | Requirement | Prio |
|---|---|---|
| U-62 | *(extended)* **Filter in the address:** in the views with a text filter ("Messwerte", "Warnungen", "IT-Security", U-30) the text of the filter is part of the address as `q` (`?country=CH&view=events&q=Bregaglia`). A link with `q` opens the view with that filter set; the address follows the filter field and has no `q` while the filter is empty. `q` counts up to 200 characters, the rest is ignored; in the view "Übersicht" it has no effect | SHOULD |
| X-WT-05 | *(changed)* **Title:** "Warnstufe <level> <hazard>: <area>", e.g. "Warnstufe Gelb Schneefall: Bregaglia"; level, hazard, the replacement of an unknown hazard and the cut to 255 characters as before | MUST |
| X-WT-06 | *(changed)* **First post of a warning,** as labelled fields, each a paragraph of its own, in this order, a field without content left out: "Warnstufe: <level>", "Warnung vor: <hazard>", "Warnregion: <area>", "Gültig ab: <date and time>", "Gültig bis: <date and time>", "Warninhalt:" with the texts of the warning that are not advice (description, situation, impact, update, in the order delivered) below it, "Maßnahmenempfehlung:" with its advice texts below it, "Originalquelle: <source>" with the link of the warning as its source delivers it (D-10 `url`), and the link "Im Lagezentrum ansehen" (X-WT-14). Date and time as before ("19.12., 18:00", time zone of the country) | MUST |
| X-WT-11 | *(changed)* **Title of an IT security thread:** "IT-SECURITY " and the title of the entry as delivered, cut to 255 characters with "…" | MUST |
| X-WT-12 | *(changed)* **First post of an IT security thread,** in the same form: "Warnstufe: <level>" in the wording of the card (left out for an entry without level), "Betrifft: <category>", "Veröffentlicht: <date and time>", "Beschreibung:" with the short text below it (left out without one), "Originalquelle: <source>" with the link of the entry, and the link "Im Lagezentrum ansehen" (X-WT-14) | MUST |
| X-WT-14 | **Link to the entry in the Lagezentrum:** "Im Lagezentrum ansehen" leads to the start page with country, region (warnings, as before) and view of the entry and a filter that finds it (U-62 `q`): for a warning its area, without an area its title; for an IT security entry its number (`reference`, e.g. "WID-TW-2026-0413"), without one its title. A filter text longer than 100 characters is cut at the last space before that | MUST |
| X-WT-15 | **Labels in bold:** in the forum the label of a field (up to and including its colon) is bold. The integration sends every paragraph as its whole text and names the leading part that is the label; the forum package (version 1.0.4) writes that part in bold. A package before 1.0.4 posts the same text without bold | MUST |
| X-WT-07 | *(changed)* **Preview:** the dialog shows the title and the same fields in the same order and wording as the post, as plain text: nothing is bold there, and the links are shown by their text | MUST |

**Acceptance criteria** (the warning **W**: CH, MeteoAlarm, level yellow, hazard "Schneefall", area "Bregaglia", valid from 2026-12-19 18:00 to 2026-12-20 12:00 Europe/Zurich, description "Warnung gilt oberhalb von 1200 m ü.M.", advice "Das Auto auf Wintertauglichkeit prüfen (Winterreifen).", source "MeteoAlarm", link `https://meteoalarm.org/de/live/region/CH`, no region of its own)

- **U-62.AC01** Given the address `?country=CH&view=events&q=Bregaglia`, when the page opens, then the filter field of "Warnungen" holds "Bregaglia" and the list shows only the warnings that contain it.
- **U-62.AC02** Given the view "Warnungen" with an empty filter, when the visitor types "Sturm" into the filter, then the address has `q=Sturm` beside country and view; when the visitor empties the filter, then the address has no `q`.
- **U-62.AC03** Given the address of AC01, when the visitor switches to "IT-Security", then the filter is empty (U-30, as before) and the address has no `q`.
- **U-62.AC04** Given `?country=CH&q=Bregaglia` (view "Übersicht"), then the page opens as without `q`, and the address keeps no `q`.
- **U-62.AC05** Given a `q` of 250 characters, then the filter holds its first 200.
- **U-62.AC06** Given `?country=CH&view=itsecurity&q=WID-TW-2026-0413`, then the list of "IT-Security" shows only the entry with that number.
- **X-WT-05.AC03** *(replaces AC01)* Given W, then the title is "Warnstufe Gelb Schneefall: Bregaglia".
- **X-WT-05.AC04** Given a warning without colour level, severity `Severe`, hazard "Hochwasser", area "Wallis", then the title is "Warnstufe Schwer Hochwasser: Wallis".
- **X-WT-05.AC05** *(replaces AC02)* Given an area of 300 characters, then the title has 255 characters, starts with "Warnstufe " and ends with "…".
- **X-WT-06.AC04** *(replaces AC01)* Given W, then the first post is, in this order: "Warnstufe: Gelb", "Warnung vor: Schneefall", "Warnregion: Bregaglia", "Gültig ab: 19.12., 18:00", "Gültig bis: 20.12., 12:00", "Warninhalt:" with "Warnung gilt oberhalb von 1200 m ü.M." below it, "Maßnahmenempfehlung:" with "Das Auto auf Wintertauglichkeit prüfen (Winterreifen)." below it, "Originalquelle: MeteoAlarm" with "MeteoAlarm" linking to `https://meteoalarm.org/de/live/region/CH`, and "Im Lagezentrum ansehen" linking to `<start page>?country=CH&view=events&q=Bregaglia`.
- **X-WT-06.AC05** Given W without an end of validity and without advice, then the post has no "Gültig bis:" and no "Maßnahmenempfehlung:"; given W without any text, then it has no "Warninhalt:" either.
- **X-WT-06.AC06** Given a warning with the texts description "A", situation "B", advice "C" and impact "D", delivered in this order, then "Warninhalt:" is followed by "A", "B" and "D", and "Maßnahmenempfehlung:" by "C".
- **X-WT-11.AC03** *(replaces AC01)* Given the entry "DrayTek Vigor: Mehrere Schwachstellen", then the title of the thread is "IT-SECURITY DrayTek Vigor: Mehrere Schwachstellen".
- **X-WT-11.AC04** *(replaces AC02)* Given an entry title of 300 characters, then the title of the thread has 255 characters, starts with "IT-SECURITY " and ends with "…".
- **X-WT-12.AC05** *(replaces AC01)* Given the DE entry of X-WT-12.AC01 with the number "WID-TW-2026-0412", then the first post is, in this order: "Warnstufe: Schwer", "Betrifft: Browser", "Veröffentlicht: 18.12., 09:15", "Beschreibung:" with "Google hat mehrere Schwachstellen in Chrome behoben." below it, "Originalquelle: BSI / Bürger-CERT" with the source linking to `https://wid.cert-bund.de/portal/wid/kurzinformationen?id=1`, and "Im Lagezentrum ansehen" linking to `<start page>?country=DE&view=itsecurity&q=WID-TW-2026-0412`.
- **X-WT-12.AC06** *(replaces AC02, AC03)* Given the same entry without level, then the post starts with "Betrifft: Browser"; given it without short text, then "Veröffentlicht: 18.12., 09:15" is followed directly by "Originalquelle: BSI / Bürger-CERT".
- **X-WT-14.AC01** Given the AT warning of X-WT-06.AC01 (area "Wien, Niederösterreich", region `AT-9`), then the link is `<start page>?country=AT&region=AT-9&view=events&q=Wien%2C+Nieder%C3%B6sterreich`, and opened in the Lagezentrum it shows that warning in the list.
- **X-WT-14.AC02** Given a warning without area and the title "Sperrzone Blatten", then `q` is "Sperrzone Blatten".
- **X-WT-14.AC03** Given an area of 140 characters made of words of 9 characters separated by spaces, then `q` is its first 99 characters (ten words), ending with a whole word.
- **X-WT-14.AC04** Given an IT security entry without number and the title "Google Chrome: Mehrere Schwachstellen", then `q` is that title.
- **X-WT-15.AC01** Given W and forum package 1.0.4, when the thread is created, then in the first post "Warnstufe:", "Warnung vor:", "Warnregion:", "Gültig ab:", "Gültig bis:", "Warninhalt:", "Maßnahmenempfehlung:" and "Originalquelle:" are bold and nothing else is.
- **X-WT-15.AC02** Given the call for W, then every paragraph carries its whole text (e.g. "Warnstufe: Gelb") and names its label ("Warnstufe:"); the paragraph of the link "Im Lagezentrum ansehen" names none.
- **X-WT-15.AC03** Given a paragraph whose named label is not the beginning of its text, or contains markup, then the package writes the paragraph without bold and the markup as text.
- **X-WT-15.AC04** Given a call without labels (integration before this change), then package 1.0.4 creates the post as before.
- **X-WT-07.AC02** *(replaces AC01)* Given the dialog for W, then its preview shows the title of X-WT-05.AC03 and the lines of X-WT-06.AC04 as plain text, the last two as "Originalquelle: MeteoAlarm" and "Im Lagezentrum ansehen".
- **X-WT-07.AC03** *(replaces X-WT-12.AC04)* Given the dialog for the entry of X-WT-12.AC05, then its preview shows the title "IT-SECURITY Google Chrome: Mehrere Schwachstellen" and the lines of X-WT-12.AC05.

Retired by this change, because the statement they checked no longer holds: X-WT-05.AC01, AC02; X-WT-06.AC01; X-WT-07.AC01; X-WT-11.AC01, AC02; X-WT-12.AC01 to AC04. Their test cases and tests are marked retired and replaced.

*Decided with the product owner (review of 2026-12-20, "as proposed"): the direct link works through the filter in the address, not through a parameter that opens one entry; the source link stays the one the source delivers, because most sources (DWD, GeoSphere Austria, Alertswiss, MeteoAlarm) only deliver the address of their overview; the link text is "Im Lagezentrum ansehen"; "Warninhalt" and "Maßnahmenempfehlung" follow how the source labels its texts, so a source that mixes them is posted mixed; the form for IT security follows that of the warnings. Assumed without asking: existing threads stay as they are; the filter in the address works for every list view and every visitor, not only for links from the forum; a filter can show several entries, or none once the entry is gone; the labels are bold in the forum only, the preview is plain text; 200 and 100 characters as limits.*

### 13.5 Change 3 to 13: tag in the title of a thread, one thread per IT security entry

Status: **Approved** by the product owner on 2026-12-22. Written the same day after the product owner's instructions ("Add country code to thread title. Also uppercase "Warnstufe" => "DE WARNSTUFE Gering ...."; then: "Make it this way: [DE WARNSTUFE] and [IT-SECURITY] on global sec issues, [CH IT-SECURITY] on country related"), given when the review of change 9 to 3.11 showed that the same IT security entry, now shown in all three countries (Q-IT-18), could get a thread from each of them.

| ID | Requirement | Prio |
|---|---|---|
| X-WT-05 | *(changed)* **Title:** "[<country> WARNSTUFE] <level> <hazard>: <area>", e.g. "[CH WARNSTUFE] Gelb Schneefall: Bregaglia": in brackets the code of the country of the warning (`DE`, `AT`, `CH`; for a warning of the border zone the code of its own country, e.g. `IT`) and "WARNSTUFE" in capitals. Level, hazard, the replacement of an unknown hazard and the cut to 255 characters as before. The label "Warnstufe:" of the first post is unchanged | MUST |
| X-WT-11 | *(changed)* **Title of an IT security thread:** "[IT-SECURITY] " and the title of the entry as delivered for a general entry; "[<country> IT-SECURITY] " for a country related one, with the country it concerns (`affectedCountry`, Q-IT-19), e.g. "[CH IT-SECURITY] Phishing im Namen der Eidgenössischen Steuerverwaltung (ESTV)". The country the entry is shown for when the thread is created plays no part. Cut to 255 characters with "…" | MUST |
| X-WT-16 | **One thread per IT security entry:** the key of an IT security entry (X-WT-04, X-WT-10) is the same for all three countries: `DE`, the layer and the item id, whatever country the entry is shown for. A thread created from the view of one country is `done` with its link in the views of the others. Warnings keep the key with their scope | MUST |
| X-WT-07 | *(changed)* The preview shows these titles | MUST |

**Acceptance criteria of change 3** (W, W1 and E1 as in change 2)

- **X-WT-05.AC06** *(replaces AC03)* Given W (CH), then the title is "[CH WARNSTUFE] Gelb Schneefall: Bregaglia"; given the AT warning W1 with the hazard "Murgang", then "[AT WARNSTUFE] Orange Murgang: Wien, Niederösterreich".
- **X-WT-05.AC07** *(replaces AC04)* Given a CH warning without colour level, severity `Severe`, hazard "Hochwasser", area "Wallis", then the title is "[CH WARNSTUFE] Schwer Hochwasser: Wallis" and the first line of the post is "Warnstufe: Schwer".
- **X-WT-05.AC08** *(replaces AC05)* Given W with an area of 300 characters, then the title has 255 characters, starts with "[CH WARNSTUFE] Gelb Schneefall: " and ends with "…".
- **X-WT-05.AC09** Given a warning of the border zone with the country `IT`, level yellow, hazard snow and area "Vinschgau", then the title is "[IT WARNSTUFE] Gelb Schnee: Vinschgau".
- **X-WT-11.AC05** *(replaces AC03)* Given the entry "DrayTek Vigor: Mehrere Schwachstellen" without `affectedCountry`, then the title of the thread is "[IT-SECURITY] DrayTek Vigor: Mehrere Schwachstellen".
- **X-WT-11.AC06** *(replaces AC04)* Given such an entry with a title of 300 characters, then the title of the thread has 255 characters, starts with "[IT-SECURITY] " and ends with "…"; a title of 241 characters stays whole.
- **X-WT-11.AC07** Given the entry "Google Chrome: Mehrere Schwachstellen" without `affectedCountry`, shown for DE, for AT or for CH, then the title is "[IT-SECURITY] Google Chrome: Mehrere Schwachstellen" each time.
- **X-WT-11.AC08** Given the entry "Phishing im Namen der Eidgenössischen Steuerverwaltung (ESTV)" with `affectedCountry` `CH`, shown for CH, for DE or for AT, then the title is "[CH IT-SECURITY] Phishing im Namen der Eidgenössischen Steuerverwaltung (ESTV)" each time.
- **X-WT-16.AC01** Given the entry `bsi-buergercert:2026-0815` shown for DE, for AT or for CH, when its thread is created or its state asked, then the key is `DE|itsecurity|bsi-buergercert:2026-0815` each time.
- **X-WT-16.AC02** Given the CH warning W, then its key is `CH|warnings|meteoalarm:ch1` as before.
- **X-WT-07.AC04** *(replaces AC02)* Given the dialog for W, then its preview shows the title of X-WT-05.AC06 and the lines of X-WT-06.AC04 as plain text, the last two as "Originalquelle: MeteoAlarm" and "Im Lagezentrum ansehen".
- **X-WT-07.AC05** *(replaces AC03)* Given the dialog for the entry of X-WT-12.AC05, then its preview shows the title "[IT-SECURITY] Google Chrome: Mehrere Schwachstellen" and the lines of X-WT-12.AC05.

Retired by this change, because the statement they checked no longer holds: X-WT-05.AC03 to AC05; X-WT-07.AC02, AC03; X-WT-11.AC03, AC04. Their test cases are marked retired and their tests replaced.

*Assumed without asking: one thread for an IT security entry over all countries (X-WT-16), because its title no longer says which country it was created from and three threads with the same title would be the result; the key names `DE` and no new form, so that the threads created for DE entries since 2026-12-20 stay linked; only the word in the title is in capitals, the label "Warnstufe:" in the post stays; the link "Im Lagezentrum ansehen" of an IT security thread opens the country the thread was created from; threads that exist keep their titles; an entry of a snapshot from before Q-IT-19 has no `affectedCountry` and counts as general until its layer is fetched again.*

### 13.6 Change 4 to 13: the level inside the tag of a warning thread

Status: **Approved** by the product owner on 2026-12-22. Written the same day after the product owner's instruction, given once the titles of change 3 were live ("Criticality uppercse with brackets: [DE WARNSTUFE] Schwer => [DE WARNSTUFE SCHWER]").

| ID | Requirement | Prio |
|---|---|---|
| X-WT-05 | *(changed)* **Title:** "[<country> WARNSTUFE <LEVEL>] <hazard>: <area>", e.g. "[CH WARNSTUFE GELB] Schneefall: Bregaglia": the level stands inside the brackets, in capitals ("Mäßig" as "MÄSSIG"). Country, the choice of the level (colour, otherwise severity), hazard, the replacement of an unknown hazard and the cut to 255 characters as before. The first line of the post stays "Warnstufe: <level>" in its usual spelling | MUST |
| X-WT-07 | *(changed)* The preview shows this title | MUST |

X-WT-11 is unchanged: the title of an IT security thread names no level.

**Acceptance criteria of change 4** (W, W1 as in change 2)

- **X-WT-05.AC10** *(replaces AC06)* Given W (CH), then the title is "[CH WARNSTUFE GELB] Schneefall: Bregaglia"; given the AT warning W1 with the hazard "Murgang", then "[AT WARNSTUFE ORANGE] Murgang: Wien, Niederösterreich".
- **X-WT-05.AC11** *(replaces AC07)* Given a CH warning without colour level, severity `Severe`, hazard "Hochwasser", area "Wallis", then the title is "[CH WARNSTUFE SCHWER] Hochwasser: Wallis" and the first line of the post is "Warnstufe: Schwer"; given W without colour level and with severity `Moderate`, then the title is "[CH WARNSTUFE MÄSSIG] Schneefall: Bregaglia" and the first line "Warnstufe: Mäßig".
- **X-WT-05.AC12** *(replaces AC08)* Given W with an area of 300 characters, then the title has 255 characters, starts with "[CH WARNSTUFE GELB] Schneefall: " and ends with "…".
- **X-WT-05.AC13** *(replaces AC09)* Given a warning of the border zone with the country `IT`, level yellow, hazard snow and area "Vinschgau", then the title is "[IT WARNSTUFE GELB] Schnee: Vinschgau".
- **X-WT-07.AC06** *(replaces AC04)* Given the dialog for W, then its preview shows the title of X-WT-05.AC10 and the lines of X-WT-06.AC04 as plain text, the last two as "Originalquelle: MeteoAlarm" and "Im Lagezentrum ansehen".

Retired by this change, because the statement they checked no longer holds: X-WT-05.AC06 to AC09; X-WT-07.AC04. Their test cases are marked retired and their tests replaced.

*Assumed without asking: "ß" in capitals is "SS" ("MÄSSIG"), not "ẞ"; only the title changes, the post keeps "Warnstufe: Schwer"; the titles of IT security threads stay as in change 3; threads that exist keep their titles.*

## Appendix A: Master data per country

| | DE | AT | CH |
|---|---|---|---|
| Name | Deutschland | Österreich | Schweiz |
| Bounds (S/W - N/E) | 47.25/5.6 - 55.08/15.45 | 46.36/9.45 - 49.1/17.18 | 45.75/5.93 - 47.83/10.5 |
| Warning source (display) | BBK / NINA · Deutscher Wetterdienst | GeoSphere Austria · AT-Alert | MeteoSchweiz · MeteoAlarm · Alertswiss |
| Warnings (link) | https://warnung.bund.de/ | https://warnungen.zamg.at/ | https://www.naturgefahren.ch/ |
| Gauges (link) | https://www.pegelonline.wsv.de/ | https://ehyd.gv.at/ | https://www.hydrodaten.admin.ch/ |
| Radiation (link) | https://odlinfo.bfs.de/ | https://mb.strahlenschutz.gv.at/ | https://www.naz.ch/aktuell/tagesmittelwerte |
| Traffic (link) | https://www.autobahn.de/unterwegs | https://www.oeamtc.at/verkehrsservice/ | https://www.tcs.ch/de/tools/verkehrsinfo-verkehrslage/ |
| News on failure | https://www.tagesschau.de/ | https://orf.at/ | https://www.srf.ch/news |

**Places for weather and air** (each with region ID):

- **DE (16):** Berlin, Hamburg, München, Köln, Frankfurt, Stuttgart, Dresden plus model points Brandenburg, Bremen, Mecklenburg-Vorpommern, Niedersachsen, Rheinland-Pfalz, Saarland, Sachsen-Anhalt, Schleswig-Holstein, Thüringen
- **AT (9):** Wien, Linz, Graz, Salzburg, Innsbruck, Klagenfurt, Bregenz plus model points Burgenland, Niederösterreich
- **CH (26):** Bern, Zürich, Basel, Genf, Luzern, Lugano, Chur plus model points for the remaining 19 cantons

**Regions:** IDs according to ISO 3166-2 (DE-BW ..., CH-AG ...) or `AT-1` ... `AT-9` (state code). Per region: name, aliases (CH: Fribourg, Genève, Neuchâtel, Ticino, Vaud, Valais), bounding box, reference point, border area (`contract/regions/{country}.geojson`, properties `id`, `name`).

## Appendix B: Gauge legend texts per country

- **DE:** orange from MHW (mean high water level), red from HSW (highest navigable water level), according to PEGELONLINE. HSW is a navigation limit and not a general flooding limit. Missing thresholds are not estimated.
- **AT:** orange at eHYD flood level 1 (HQ1 to below HQ10), red at levels 2 and 3 (from HQ10). Low/mean water and elevated flow below HQ1 keep the layer color.
- **CH:** orange at BAFU danger levels 2 and 3, red at levels 4 and 5. The exact official level is shown at the measuring point; the colors of the map merge levels.
- For all: without a threshold being exceeded, in layer color (blue).

## Appendix C: Region borders (origin and attribution)

| Country | Source | As of | Attribution | License |
|---|---|---|---|---|
| DE | BKG via geoBoundaries gbOpen ADM1 (`DEU-ADM1-10402087`) | 2021 | © BKG (2021), geoBoundaries | dl-de/by-2-0 |
| AT | BEV via geoBoundaries gbOpen ADM1 (`AUT-ADM1-97560089`) | 2017 | © BEV / geoBoundaries (2017) | CC BY-SA 2.0 |
| CH | swisstopo swissBOUNDARIES3D, cantons | 2026-01-01 (incl. the move of Moutier to Jura) | © swisstopo (2026) | swisstopo terms of use |

Preparation: geometry-preserving simplification (tolerance 0.0001°), rounding to 5 decimal places; the preparation is done by `tools/regions/`.

## Appendix D: Further official information (links per country)

| DE | AT | CH |
|---|---|---|
| Warnung Bund - https://warnung.bund.de/ | AT-Alert - https://warnungen.at-alert.at/ | Alertswiss - https://www.alert.swiss/de/home.html |
| Hochwasserzentralen - https://www.hochwasserzentralen.de/ | HORA · Naturgefahren - https://hora.gv.at/ | Naturgefahrenportal - https://www.naturgefahren.ch/ |
| Lawinenwarndienst Bayern - https://lawinenwarndienst.bayern.de/ | Lawinenwarndienste - https://lawinen.at/ | SLF · Lawinenbulletin - https://www.slf.ch/de/lawinenbulletin-und-schneesituation/ |
