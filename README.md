# CommonSight

CommonSight is a public situation picture for civil preparedness in Germany, Austria and Switzerland (DACH). It brings official warnings, measured values, model values, events and news from public sources together on one map, in lists and in key figures: weather warnings and civil protection alerts, weather, air quality and pollen, water levels, ambient gamma dose rate, space weather, earthquakes and traffic notices.

Every value shows its source, the time of measurement and a link to the official source, and gaps in the data stay visible. CommonSight supplements official information; it does not replace it. Data gaps are no all-clear, and official instructions always take precedence.

A border zone of 300 km beyond DACH (switch "Grenzgebiet") adds the measuring points of the neighbouring countries, so that residents of border regions see their whole surroundings: weather and air, water levels in France, the Netherlands, the Czech Republic and Poland, and the dose rate in Poland and South Tyrol.

CommonSight is an independent project. It is embedded as a web component (`<commonsight-map>`) into a host page and is currently hosted, for example, at <https://lagezentrum.previval.org/>. Data are fetched server-side by a PHP fetcher and delivered as static, versioned snapshots; visitors never cause requests to the data sources.

## Licence

The source code is licensed under the GNU Affero General Public License v3.0 (AGPL-3.0), see `LICENSE`.

The displayed data remain subject to the terms of their providers (see the attributions in the application). Bundled third-party components keep their own licences; `LICENSES/` lists them with their texts.

## Terms of use of the data sources

Whoever runs CommonSight republishes the data of the sources below and is responsible for meeting their terms. The tables sum up what the providers publish (checked on 2026-12-14; terms change, check them again before going live). It is no legal advice. The attribution and the licence each source shows in the application are set in its plugin (`plugins/providers/<source>/`, `plugins/news/<source>/`).

**Use allowed?** means: may an operator fetch the data automatically and show them publicly, as CommonSight does? *Yes, under the licence*: the published licence allows it, provided its conditions (credit, non-commercial use etc.) are met. *Only with written consent*: the terms forbid it without the provider's consent. *Unclear*: no licence for these data, or the terms do not clearly cover this use; make sure the terms of use are met, e.g. by asking the provider.

**If the terms of a source are not met** – its consent is missing, an unclear case is not settled, or your installation does not fulfil one of its conditions (e.g. it is commercial) – switch the source off in `config.php`, by the plugin id given in parentheses in the tables:

```php
'sources' => [
    'oeamtc' => ['enabled' => false],
    'news-srf' => ['enabled' => false],
],
```

The source is then no longer fetched, and its layer shows it as switched off; the other sources of the layer go on (`doc/CONFIGURATION.md`, sources).

### Germany

| Source (plugin) | Data | Licence and terms | Use allowed? |
| --- | --- | --- | --- |
| Deutscher Wetterdienst (`dwd-warnings`) | weather warnings (GeoServer WFS) | [CC BY 4.0](https://www.dwd.de/DE/service/rechtliche_hinweise/rechtliche_hinweise_node.html); credit "Quelle: Deutscher Wetterdienst" next to the information ([templates](https://www.dwd.de/DE/service/rechtliche_hinweise/vorlagen_quellenangabe.html)). Official warnings that are changed must not carry the DWD credit. No guaranteed availability. | yes, under the licence |
| BBK / NINA (`bbk-mowas`) | MoWaS, KATWARN, BIWAPP, police and flood portal messages (`warnung.bund.de/api31`) | No open data licence. The [imprint](https://warnung.bund.de/impressum) allows passing on official federal warnings unchanged and with the source (§ 5 (2) UrhG); messages of states, municipalities and the flood portals are the senders' own. The API is the data call of the web app, not an offered interface. | unclear: make sure the terms of use are met (ask NINA@bbk.bund.de) |
| Bundesamt für Strahlenschutz (`bfs-odl`) | ambient dose rate (ODL, WFS) | [Geoportal terms](https://www.imis.bfs.de/geoportal/resources/sitepolicy.html): GeoNutzV or dl-de/by-2-0 per dataset (the metadata found say GeoNutzV); commercial use allowed. Credit "Quelle: © Bundesamt für Strahlenschutz", mark changes, present the data factually. | yes, under the licence |
| WSV / PEGELONLINE (`pegelonline`) | water levels (REST API) | [DL-DE->Zero-2.0](https://www.pegelonline.wsv.de/gast/nutzungsbedingungen), commercial use allowed, no credit required. Raw data without warranty; honour the caching headers. | yes, under the licence |
| Die Autobahn GmbH des Bundes (`autobahn`) | warnings, closures, roadworks (`verkehr.autobahn.de`) | No licence or terms published; the endpoints are the back end of the Autobahn app, documented by third parties (bund.dev). | unclear: make sure the terms of use are met (ask kontakt@autobahn.de) |

### Austria

| Source (plugin) | Data | Licence and terms | Use allowed? |
| --- | --- | --- | --- |
| GeoSphere Austria (`geosphere-warnings`) | weather warnings | [CC BY 4.0](https://data.hub.geosphere.at/en/dataset/warnungen-v1), automated access intended; credit "Datenquelle: GeoSphere Austria - https://data.hub.geosphere.at" ([legal notice](https://data.hub.geosphere.at/en/legal)). The warning areas are probably municipality boundaries of Statistik Austria (CC BY 4.0, credit "Datenquelle: Statistik Austria — data.statistik.gv.at"). | yes, under the licence |
| Hydrographie Österreich / BMLUK (`ehyd`) | water levels | CC BY 4.0 (Open Government Data Österreich, [metadata](https://geoportal.inspire.gv.at/metadatensuche/srv/api/records/6a67faa7-3ad7-4faf-91e9-17a518d10685)), commercial use allowed; credit "Datenquelle: ehyd.gv.at" with a link. The endpoint used is the website's data call; the documented interfaces are at `gis.lfrz.gv.at`. | yes, under the licence |
| Strahlenfrühwarnsystem, BMLUK (`umweltbundesamt`) | ambient dose rate (`mb.strahlenschutz.gv.at`) | No licence or terms for the data. The [BMLUK imprint](https://www.bmluk.gv.at/impressum.html) allows reprints with source except for commercial purposes; whether it covers the measurement data is not stated. | unclear: make sure the terms of use are met (ask BMLUK, radiation protection) |
| AT-Alert / RTR (`at-alert`) | public warnings (`warnungen.at-alert.at`) | No licence. The [RTR imprint](https://www.rtr.at/rtr/footer/impressum.de.html) requires written consent for reproduction beyond personal use. RTR must publish the warnings (§ 125 (4) TKG 2021), which grants no reuse right. The endpoint is the website's data call. | only with written consent (ask rtr@rtr.at) |
| ÖAMTC (`oeamtc`) | traffic notices (RSS) | All rights reserved: [website terms](https://www.oeamtc.at/mitgliedschaft/nutzungsbedingungen-fuer-services-der-oeamtc-websites-16186856) allow personal, non-commercial use only; distribution needs prior written consent. | only with written consent |

### Switzerland and Liechtenstein

| Source (plugin) | Data | Licence and terms | Use allowed? |
| --- | --- | --- | --- |
| Alertswiss / BABS (`alertswiss`) | alerts of the federal government and the cantons | [CC BY-NC-SA 2.5 CH](https://www.alert.swiss/de/home/meta/rechtliches.html): non-commercial, passed on free of charge only, share-alike, credit at least "Quelle: www.alert.swiss". The same page also asks for written consent for reproduction. The endpoint is the website's data call. | yes, under the licence, for free non-commercial use (written confirmation advisable); otherwise only with written consent |
| MeteoSchweiz via MeteoAlarm (`meteoalarm-ch`) | weather warnings (Atom/CAP feeds) | [Terms equivalent to CC BY 4.0](https://meteoalarm.org/en/live/page/terms-and-conditions) with additional duties: name the national service, show the time of issue, link to meteoalarm.org, show the MeteoAlarm disclaimer on time delays verbatim, redistribute without delay (on average under 5, never over 10 minutes), offer the unmodified original next to modified information. | yes, under the licence, if all duties are met |
| Nationale Alarmzentrale NAZ (`naz-nadam`) | NADAM ambient dose rate (HTML pages of naz.ch) | No licence; not on opendata.swiss. The federal [legal notice](https://www.admin.ch/gov/de/start/rechtliches.html) the site links requires prior written consent for reproduction. | only with written consent |
| BAFU via LINDAS (`bafu-lindas`) | water levels (SPARQL) | Open use (opendata.swiss "[Freie Nutzung](https://opendata.swiss/de/terms-of-use)"), commercial use allowed, credit recommended. BAFU's terms for its raw data: fetch at most every 10 minutes. | yes, under the licence |

### Other countries and global

| Source (plugin) | Data | Licence and terms | Use allowed? |
| --- | --- | --- | --- |
| Open-Meteo (`open-meteo-weather`, `-air`, `-pollen`) | weather; air quality and pollen from CAMS | [CC BY 4.0](https://open-meteo.com/en/licence), link to open-meteo.com where the data are shown. [Free API](https://open-meteo.com/en/terms) for **non-commercial use only** (sites with subscriptions or advertising count as commercial) and below 10,000 calls a day, 5,000 an hour, 600 a minute, 300,000 a month. Air quality and pollen also need the [CAMS credit](https://open-meteo.com/en/docs/air-quality-api) ("Contains modified Copernicus Atmosphere Monitoring Service Information"). | yes, under the licence, for non-commercial use; commercial use needs a paid plan |
| Rijkswaterstaat (`rijkswaterstaat`) | water levels (DD-API) | [CC0](https://www.rijkswaterstaat.nl/copyright) for the website; the API documentation names no licence. Credit "Bron: Rijkswaterstaat" requested. | yes, under the licence |
| Hub'Eau, OFB/BRGM (`hubeau`) | water levels | [Licence Ouverte (Etalab)](https://hubeau.eaufrance.fr/page/conditions-generales), commercial use allowed; cite the author of the data. Access may be refused for abusive use. | yes, under the licence |
| ČHMÚ (`chmi`) | water levels | [CC BY 4.0](https://www.chmi.cz/-/jak-mohu-pou%C5%BE%C3%ADvat-otev%C5%99en%C3%A1-data-%C4%8Dhm%C3%BA-) for ČHMÚ open data; name ČHMÚ and the licence. | yes, under the licence |
| IMGW-PIB (`imgw`) | water levels | [Terms of the portal](https://danepubliczne.imgw.pl/regulations): the sentence "Źródłem pochodzenia danych jest Instytut Meteorologii i Gospodarki Wodnej – Państwowy Instytut Badawczy" and, for processed data, that they were processed, are mandatory. Free use only for private purposes or for high-value data (EU 2023/138); whether these data count is not stated. | unclear: make sure the terms of use are met (ask IMGW) |
| Państwowa Agencja Atomistyki (`paa`) | ambient dose rate (WFS) | [CC BY 3.0 PL](https://www.gov.pl/web/paa/ponowne-wykorzystanie-informacji-publicznej) for information on the PAA website; the monitoring WFS names no licence. | unclear: make sure the terms of use are met (ask PAA) |
| Umweltagentur Südtirol (`appa-bz`) | ambient dose rate | [CC0](https://data.civis.bz.it/it/dataset/situazione-dell-aria). | yes, under the licence |
| NOAA SWPC (`noaa-kp`, `noaa-scales`) | space weather | [Public domain](https://www.weather.gov/disclaimer); do not present modified information as official, no NOAA logo. Query at most once or twice a minute. | yes, under the licence |
| USGS (`usgs`) | earthquakes | [Public domain](https://www.usgs.gov/information-policies-and-instructions/copyrights-and-credits), credit "U.S. Geological Survey" recommended. The [API](https://earthquake.usgs.gov/fdsnws/event/1/) asks automated applications to prefer the GeoJSON feeds. | yes, under the licence |

### News

The news panel shows only headline, link and time of each article.

| Source (plugin) | Data | Licence and terms | Use allowed? |
| --- | --- | --- | --- |
| ORF.at (`news-orf`) | news headlines (RSS) | [Open News](https://rss.orf.at/): the feeds are free for all internet users for non-commercial purposes. No credit prescribed. | yes, under the terms, for non-commercial use |
| SRF News (`news-srf`) | news headlines (RSS) | No terms for the feed; the [SRG SSR terms of use](https://www.srf.ch/rechtliches-nutzungsbedingungen) forbid republishing content, also in parts, without prior written consent, and allow private, non-commercial use only. | only with written consent |
| tagesschau.de (`news-tagesschau`) | news headlines (RSS) | The [RSS page](https://www.tagesschau.de/infoservices/rssfeeds) allows private, non-commercial use only and no publication, except for content explicitly under a CC licence; commercial platforms are asked to register in the ARD Publishing Portal. The feed marks none of its items as CC licensed (rights holder: ARD-aktuell / tagesschau.de). | only with written consent, unless the items used are explicitly CC licensed |

### IT security

The view "IT-Security" (layer `itsecurity`) is written for private persons: it shows only advisories whose headline names something they use (smartphone, computer, browser, apps, router, smart home, banking, accounts), found by a keyword list, with headline, link, time, that category and the level of the issuer where it gives one; the short text only for the two BSI sources that give one (Bürger-CERT, CERT-Bund). All five sources deliver to all three countries, so every country shows the same list. Terms checked on 2026-12-20. **CERT.at and BACS:** ask the provider for its consent before going live, or switch the source off in `config.php` (`'cert-at' => ['enabled' => false]`, `'bacs' => ['enabled' => false]`).

| Source (plugin) | Data | Licence and terms | Use allowed? |
| --- | --- | --- | --- |
| BSI, Cyber-Sicherheitswarnungen (`bsi-warnings`) | warnings: headline, link, time (RSS); the level ("Kritikalität") from the page of each warning | No open data licence. The [BSI terms of use](https://www.bsi.bund.de/DE/Service/Nutzungsbedingungen/Nutzungsbedingungen_node.html) allow non-commercial use that serves IT security, with the source named; no mirroring or framing of the pages, no BSI logo, no impression of a cooperation. | yes, under the terms; a commercial installation needs an agreement with the BSI |
| BSI, Bürger-CERT (`bsi-buergercert`) | warnings: headline, short text, number, link, time (RSS of `wid.cert-bund.de`) | As for `bsi-warnings` (BSI terms of use); the short text is quoted with the source named. The terms page of the portal itself could not be read. | yes, under the terms; a commercial installation needs an agreement with the BSI |
| BSI, CERT-Bund (`cert-bund`) | critical advisories of the last 7 days: headline, number, level, link, time (list of `wid.cert-bund.de`); the short text from the CSAF document of each advisory | As for `bsi-warnings` (BSI terms of use). The list is the back end of the portal and not a documented interface; it may change without notice. | yes, under the terms; a commercial installation needs an agreement with the BSI |
| CERT.at (`cert-at`) | warnings: headline, link, time (RSS) | No licence and no terms for reuse; [imprint](https://www.cert.at/de/ueber-uns/impressum) and disclaimer do not mention it. The text of the warnings in the feed is not shown. | unclear: ask CERT.at for its consent, or switch the source off |
| Bundesamt für Cybersicherheit BACS (`bacs`) | current incidents: headline, link, date (web page "Aktuelle Vorfälle"; the BACS offers no feed) | No licence. The federal [legal notice](https://www.admin.ch/de/rechtliches) requires prior written consent for reproduction. The short text of the page is not shown. | only with written consent: ask the BACS for it, or switch the source off |

### Candidates not yet included

Sources checked for later layers; each needs the provider's consent or a clarified licence first: TELERAD dose rate (FANC/AFCN, BE: permission required), Téléray dose rate (ASNR, FR: no public interface), MonRaS (SÚJB, CZ), Krško (URSJV, SI), Mochovce (SHMÚ, SK), gamma stations (SSM, SE), Paks (BM OKF, HU: prior written permission), water levels of SPW Wallonie (BE: written permission), VMM Vlaanderen (BE: free access token), OVF (HU), Arpae Emilia-Romagna (IT), and the MeteoAlarm warning area geometries (geocodes; no licence stated).

## Origins of this Project

Parts of the source code and documentation for this project were written by Claude, an AI model developed by Anthropic. The concept, architecture, requirements, and specifications were defined by the authors; the authors directed the development, reviewed and selected the outputs, and approved every change prior to merging.
