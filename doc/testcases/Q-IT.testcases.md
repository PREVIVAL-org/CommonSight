# Test cases for Q-IT-01 to Q-IT-09, U-37, U-38 and R-07 (version 1)

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | Q-IT-01 to Q-IT-09, U-37, U-38, R-07, approved 2026-12-20 (`doc/REQUIREMENTS.md` 3.11), with the criteria Q-IT-02.AC01, Q-IT-07.AC03, Q-IT-08.AC04 and Q-IT-09.AC01 added and approved the same day |
| Accepted by | thomas, 2026-12-20 |

Common initial state unless stated: the layer `itsecurity` with its four sources; now is `2026-12-20T10:00:00Z`. Feed entries:

- **CSW1** (BSI Cyber-Sicherheitswarnungen): `guid` and `link` `https://www.bsi.bund.de/SharedDocs/Cybersicherheitswarnungen/DE/2026/2026-315732-1032_bits.html`, title "Version 1.0: Microsoft Internet Information Services (IIS) - Neue Schwachstelle wird aktiv ausgenutzt", `pubDate` `Fri, 11 Dec 2026 12:25:00 +0100`.
- **BC1** (BSI Bürger-CERT): `id` `WID-TW-2026-0413`, title "DrayTek Vigor: Mehrere Schwachstellen", `link` `https://wid.cert-bund.de/portal/wid/buergercert/details?uuid=ebc4a292-5318-41ee-b336-31c5a5bb0e68`, description "Ein Angreifer mit gültigen Zugangsdaten kann über das Netzwerk mehrere Schwachstellen in DrayTek Vigor ausnutzen, um schädliche Befehle auf dem Router auszuführen.", `pubDate` `Fri, 18 Dec 2026 12:40:46 GMT`.
- **BC2** (BSI Bürger-CERT): `id` `WID-TW-2026-0412`, title "Google Chrome: Mehrere Schwachstellen", `link` `https://wid.cert-bund.de/portal/wid/buergercert/details?uuid=566a1606-6fa0-42d7-b446-bf8952c7de3b`, description "Ein Angreifer kann mehrere Schwachstellen in Google Chrome ausnutzen, um schädlichen Programmcode auszuführen.", `pubDate` `Mon, 14 Dec 2026 11:05:00 GMT`.
- **CA1** (CERT.at Warnungen): `guid` and `link` `https://www.cert.at/de/warnungen/2026/12/weitere-kritische-sicherheitslucke-in-microsoft-internet-information-services-iis-aktiv-ausgenutzt-updates-verfugbar`, title "Weitere kritische Sicherheitslücke in Microsoft Internet Information Services (IIS) - aktiv ausgenutzt - Updates verfügbar", `pubDate` `Thu, 10 Dec 2026 22:01:17 GMT`, description of three HTML paragraphs ("Beschreibung", "Auswirkungen", "Abhilfe").
- **BA1** (BACS page): entry dated "18. November 2026", title "Java4Shell: Kritische Schwachstelle in Java - Sicherheits-Updates sofort einspielen", link `/de/warnung-java-2-de`, summary "Die kritische Schwachstelle «Java4Shell» (CVE-2026-114938) ermöglicht Angreifern, über das Netzwerk Schadcode auf betroffenen Systemen auszuführen."

**Method automated, backend:** the tests of the source plugins and of the layer, with recorded bodies of the feeds and of the BACS page. **Method automated, frontend:** `frontend/tests/`. **Method manual:** in the development environment against the live sources, by the product owner.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-IT-01.AC01.TC01 | AC01 | automated, frontend: layer list | advisories CSW1, BC1 for DE | open "Lagekarte" | the layer list has no entry "IT-Security"; its counter counts only the layers of the list |
| Q-IT-01.AC01.TC02 | AC01 | automated, frontend: tiles | the same | open "Lagekarte" | "Messwerte im Überblick" has no tile of `itsecurity` |
| Q-IT-01.AC01.TC03 | AC01 | automated, frontend: map | the same | open "Lagekarte" | the map has no source and no layer of `itsecurity` |
| Q-IT-01.AC02.TC01 | AC02 | automated, backend: no warnings | DE without warnings: situation level 1 | add CSW1 and BC1, ask `api/situation.php` for DE | level 1 |
| Q-IT-01.AC02.TC02 | AC02 | automated, backend: with warnings | DE with warnings that give level 3 | add CSW1 and BC1, ask for DE | level 3 |
| Q-IT-02.AC01.TC01 | AC01 | automated, backend: markup and entities | BC1 with the description `Mehrere &lt;b&gt;Schwachstellen&lt;/b&gt; in  Chrome &amp; Edge` | read the feed | `summary` "Mehrere Schwachstellen in Chrome & Edge" |
| Q-IT-03.AC01.TC01 | AC01 | automated, backend: normal case | feed with CSW1 | read the feed | DE: one item, kind `advisory`, id and url = the `guid` of CSW1, title of CSW1, `time` `2026-12-11T11:25:00Z`, source "BSI", no `summary`, no `reference` |
| Q-IT-03.AC01.TC02 | AC01 | automated, backend: summer time | now `2025-09-01T10:00:00Z`; entry with `pubDate` `Wed, 27 Aug 2025 12:15:00 +0200` | read the feed | `time` `2025-08-27T10:15:00Z` |
| Q-IT-03.AC01.TC03 | AC01 | manual: live feed | development environment | run the fetcher for `itsecurity`, open "IT-Security" for DE | the BSI warnings of the last 30 days as on `bsi.bund.de`, each linking to its page |
| Q-IT-04.AC01.TC01 | AC01 | automated, backend: normal case | feed with BC1 | read the feed | DE: one item, id and `reference` `WID-TW-2026-0413`, title and url of BC1, `summary` = the description of BC1, `time` `2026-12-18T12:40:46Z`, source "BSI Bürger-CERT" |
| Q-IT-04.AC01.TC02 | AC01 | manual: live feed | development environment | run the fetcher, open "IT-Security" for DE | the Bürger-CERT warnings of the last 30 days as on `wid.cert-bund.de`, with short text and number |
| Q-IT-05.AC01.TC01 | AC01 | automated, backend: normal case | feed with CA1 | read the feed | AT: one item, id and url = the `guid` of CA1, title of CA1, `time` `2026-12-10T22:01:17Z`, source "CERT.at", no `summary`, no `reference` |
| Q-IT-05.AC01.TC02 | AC01 | manual: live feed | development environment | run the fetcher, open "IT-Security" for AT | the CERT.at warnings of the last 30 days as on `cert.at`, without text |
| Q-IT-06.AC01.TC01 | AC01 | automated, backend: normal case, winter time | now `2026-12-01T10:00:00Z`; page with BA1 | read the page | CH: one item, title of BA1, url and id `https://www.bacs.admin.ch/de/warnung-java-2-de`, `time` `2026-11-17T23:00:00Z`, source "BACS", no `summary` |
| Q-IT-06.AC01.TC02 | AC01 | automated, backend: summer time | now `2026-08-05T10:00:00Z`; page with an entry dated "31. Juli 2026" | read the page | `time` `2026-07-30T22:00:00Z` |
| Q-IT-06.AC01.TC03 | AC01 | manual: live page | development environment | run the fetcher, open "IT-Security" for CH | the entries of the last 30 days as on `bacs.admin.ch/de/aktuelle-vorfaelle`, without text |
| Q-IT-07.AC01.TC01 | AC01 | automated, backend: just inside | BC1 with `pubDate` `Fri, 20 Nov 2026 10:00:01 GMT` | read the feed | the item is delivered |
| Q-IT-07.AC01.TC02 | AC01 | automated, backend: just outside | BC1 with `pubDate` `Fri, 20 Nov 2026 09:59:59 GMT` | read the feed | no item |
| Q-IT-07.AC03.TC01 | AC03 | automated, backend: on the boundary | BC1 with `pubDate` `Fri, 20 Nov 2026 10:00:00 GMT` | read the feed | the item is delivered |
| Q-IT-07.AC02.TC01 | AC02 | automated, backend: order within a source | Bürger-CERT feed with entries of 18, 11 and 14 December in this order | read the feed | items in the order 18, 14, 11 December |
| Q-IT-07.AC02.TC02 | AC02 | automated, backend: order across the sources of DE | BC1 (18 December), CSW1 (11 December), BC2 (14 December) | fetch DE | items in the order BC1, BC2, CSW1 |
| Q-IT-08.AC01.TC01 | AC01 | automated, backend: one source answers with an error | Bürger-CERT answers HTTP 500, Cyber-Sicherheitswarnungen delivers CSW1 | fetch DE | status `partial`, one item: CSW1 |
| Q-IT-08.AC01.TC02 | AC01 | automated, backend: the other source fails | Cyber-Sicherheitswarnungen answers HTTP 500, Bürger-CERT delivers BC1 | fetch DE | status `partial`, one item: BC1 |
| Q-IT-08.AC01.TC03 | AC01 | automated, backend: body is not a feed | Bürger-CERT answers HTTP 200 with an HTML error page, Cyber-Sicherheitswarnungen delivers CSW1 | fetch DE | status `partial`, one item: CSW1 |
| Q-IT-08.AC02.TC01 | AC02 | automated, backend: structure changed | last good state of CH: BA1; the page is delivered (HTTP 200) with its frame but without a readable entry | fetch CH | the fetch is failed; CH still delivers BA1 |
| Q-IT-08.AC03.TC01 | AC03 | automated, backend: only old entries | CERT.at feed whose newest entry has `pubDate` `Thu, 05 Nov 2026 10:00:00 GMT` | fetch AT | status `ok`, no items |
| Q-IT-08.AC04.TC01 | AC04 | automated, backend: unusable entries | Bürger-CERT feed with BC1 without title, BC2 with the link `javascript:alert(1)`, and a third entry `WID-TW-2026-0411` "GIMP: Schwachstelle ermöglicht Denial of Service" of 16 December with an `https` link | read the feed | one item: `WID-TW-2026-0411`; the fetch is not failed |
| Q-IT-09.AC01.TC01 | AC01 | automated, backend: before the interval | the CERT.at source was fetched at `09:31:00Z` | run the fetcher at `10:00:00Z` | no request to CERT.at |
| Q-IT-09.AC01.TC02 | AC01 | automated, backend: at the interval | the CERT.at source was fetched at `09:30:00Z` | run the fetcher at `10:00:00Z` | exactly one request to CERT.at |
| U-37.AC01.TC01 | AC01 | automated, frontend: tabs | the layer `itsecurity` | open the start page | tabs "Lagekarte", "Messwerte", "Warnungen", "IT-Security" in this order |
| U-37.AC02.TC01 | AC02 | automated, frontend: link | AT with CA1, DE with BC1 | open `?country=AT&view=itsecurity` | the view "IT-Security" is selected and shows CA1, not BC1; it has no selection of a layer |
| U-37.AC03.TC01 | AC03 | automated, frontend: region | DE with CSW1, BC1, BC2; country DE, region `DE-BY` | open "IT-Security" | the list shows CSW1, BC1 and BC2 |
| U-37.AC04.TC01 | AC04 | automated, frontend: match in the title | DE with BC1 and BC2 | type "chrome" into the text filter | only BC2 |
| U-37.AC04.TC02 | AC04 | automated, frontend: match in the short text | DE with BC1 and BC2 | type "Router" | only BC1 |
| U-37.AC05.TC01 | AC05 | automated, frontend: empty | AT with status `ok` and no items | open "IT-Security" for AT | "Keine Einträge im abgefragten Umfang" and below it the layer notice |
| U-38.AC01.TC01 | AC01 | automated, frontend: compact box | the item of BC1 | open "IT-Security" for DE | its box shows "IT-Security", the time, "DrayTek Vigor: Mehrere Schwachstellen", the short text of BC1, "WID-TW-2026-0413", "BSI Bürger-CERT" and a link to the `link` of BC1; no "Auf Karte anzeigen" |
| U-38.AC01.TC02 | AC01 | automated, frontend: detail sheet | the same | open the item | the detail sheet shows the same content as the box |
| U-38.AC02.TC01 | AC02 | automated, frontend: without short text and number | the item of CA1 | open "IT-Security" for AT | its box shows "IT-Security", the time, the title of CA1, "CERT.at" and the link; no short text, no number |
| R-07.AC01.TC01 | AC01 | manual: review | the README | read "Terms of use of the data sources" | one row each for the plugins of the BSI Cyber-Sicherheitswarnungen, the BSI Bürger-CERT, CERT.at and BACS, with plugin id, data, terms and "Use allowed?"; the rows of CERT.at and BACS say to ask for consent or to switch the source off |

## Not covered, and why

- Q-IT-01: "not among the saved active layers" has no criterion of its own; a saved value naming `itsecurity` falls under U-60 (invalid saved values are discarded).
- Q-IT-08: all sources of a country failing, and a source that is not reachable at all, fall under Q-01 and F-05, which have their own tests.
- U-37: the status line, incremental loading and the other empty states are those of U-31, U-34 and U-35; the view uses them unchanged.

# Test cases for change 1 to 3.11: warning level (Q-IT-10, Q-IT-11, U-37.AC06, U-38.AC03 to AC06, R-07.AC02)

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "Change 1 to 3.11: warning level", approved 2026-12-20 (`doc/REQUIREMENTS.md`); with the criteria Q-IT-11.AC08, Q-IT-11.AC09 and U-38.AC06 added and approved the same day |
| Accepted by | thomas, 2026-12-20 |

Common initial state unless stated: the layer `itsecurity`; now is `2026-12-20T10:00:00Z`; DE has three sources, and a source not named in a case delivers an empty, readable answer. Entries as above (CSW1, BC1), and:

- **Page of CSW1:** the address of CSW1, HTML with `<h1>` (the title of CSW1), then `<div class="riskLevel"><p>Kritikalität 2</p></div>`, then the text of the warning.
- **CB1** (CERT-Bund): `name` `WID-SEC-2026-5413`, `title` "ServiceNow AI Platform: Mehrere Schwachstellen", `classification` `kritisch`, `published` `2026-12-18T12:20:47.231Z`, `status` `NEU`, `basescore` 98.
- **CB2** (CERT-Bund): `name` `WID-SEC-2026-5424`, `title` "Red Hat Ansible Automation Platform: Schwachstelle ermöglicht Umgehen von Sicherheitsvorkehrungen", `classification` `hoch`, `published` `2026-12-18T12:50:46.908Z`.
- **A CERT-Bund page** is `{"content": [...], "page": {"size": 1000, "number": n, ...}}`, newest first.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-IT-10.AC01.TC01 | AC01 | (retired by change 2) automated, backend: normal case | feed with CSW1, page of CSW1 | fetch DE | the item of CSW1 has `level` `rank` 2, `label` "Kritikalität 2 / Gelb"; its other fields as in Q-IT-03.AC01.TC01 |
| Q-IT-10.AC02.TC01 | AC02 | (retired by change 2) automated, backend: lowest | page of CSW1 with "Kritikalität 1" | fetch DE | `rank` 1, `label` "Kritikalität 1 / Grau" |
| Q-IT-10.AC02.TC02 | AC02 | (retired by change 2) automated, backend | page with "Kritikalität 3" | fetch DE | `rank` 3, `label` "Kritikalität 3 / Orange" |
| Q-IT-10.AC02.TC03 | AC02 | (retired by change 2) automated, backend: highest | page with "Kritikalität 4" | fetch DE | `rank` 4, `label` "Kritikalität 4 / Rot" |
| Q-IT-10.AC03.TC01 | AC03 | automated, backend: page fails | feed with CSW1; its page answers HTTP 500 | fetch DE | one item, CSW1, without `level`; status `ok` |
| Q-IT-10.AC04.TC01 | AC04 | automated, backend: no level on the page | page of CSW1 without "Kritikalität" (heading and text only) | fetch DE | CSW1 without `level`; status `ok` |
| Q-IT-10.AC04.TC02 | AC04 | automated, backend: above the scale | page with "Kritikalität 7" | fetch DE | CSW1 without `level`; status `ok` |
| Q-IT-10.AC04.TC03 | AC04 | automated, backend: below the scale | page with "Kritikalität 0" | fetch DE | CSW1 without `level`; status `ok` |
| Q-IT-10.AC05.TC01 | AC05 | automated, backend: only recent warnings | feed with CSW1 (11 December 2026) and a warning with `pubDate` `Thu, 05 Nov 2026 10:00:00 +0100` | fetch DE | exactly one request for a warning page, that of CSW1; one item |
| Q-IT-10.AC01.TC02 | AC01 | (retired by change 2) manual: live pages | development environment | run the fetcher, open "IT-Security" for DE | each BSI warning shows the "Kritikalität" of its page on `bsi.bund.de` |
| Q-IT-11.AC01.TC01 | AC01 | automated, backend: normal case | one page with CB1 | fetch DE | one item: kind `advisory`, id and `reference` `WID-SEC-2026-5413`, title of CB1, url `https://wid.cert-bund.de/portal/wid/securityadvisory?name=WID-SEC-2026-5413`, `time` `2026-12-18T12:20:47Z`, source "CERT-Bund", `level` `rank` 4 and `label` "kritisch", no `summary` |
| Q-IT-11.AC01.TC02 | AC01 | manual: live interface | development environment | run the fetcher, open "IT-Security" for DE | the critical advisories of the last 7 days as on `wid.cert-bund.de` (filter "kritisch"), each linking to its page |
| Q-IT-11.AC02.TC01 | AC02 | automated, backend: other levels | one page with CB2 (`hoch`), and advisories like CB1 but `mittel` and `niedrig` | fetch DE | no items; status `ok` |
| Q-IT-11.AC03.TC01 | AC03 | automated, backend: on the boundary | CB1 with `published` `2026-12-13T10:00:00.000Z` | fetch DE | the item is delivered |
| Q-IT-11.AC03.TC02 | AC03 | automated, backend: just outside | CB1 with `published` `2026-12-13T09:59:59.999Z` | fetch DE | no item |
| Q-IT-11.AC04.TC01 | AC04 | automated, backend: a second page | page 0 ends with an entry of `2026-12-15T08:00:00.000Z`; page 1 holds CB1-like `WID-SEC-2026-5001`, `kritisch`, `2026-12-14T08:00:00.000Z`, and ends with an entry of `2026-12-12T08:00:00.000Z` | fetch DE | exactly two requests to CERT-Bund (`page` 0 and 1); `WID-SEC-2026-5001` is delivered |
| Q-IT-11.AC04.TC02 | AC04 | automated, backend: one page is enough | page 0 with CB1, ending with an entry of `2026-12-12T08:00:00.000Z` | fetch DE | exactly one request to CERT-Bund |
| Q-IT-11.AC05.TC01 | AC05 | automated, backend: page cap | pages 0, 1, 2 each with one critical advisory (`WID-SEC-2026-5301`, `-5302`, `-5303`) and each ending with an entry of `2026-12-19T08:00:00.000Z` | fetch DE | exactly three requests; the three advisories are delivered |
| Q-IT-11.AC06.TC01 | AC06 | automated, backend: error | CERT-Bund answers HTTP 500; feeds with CSW1 (and its page) and BC1 | fetch DE | status `partial`; items BC1 and CSW1 |
| Q-IT-11.AC06.TC02 | AC06 | automated, backend: not its JSON | CERT-Bund answers HTTP 200 with `<html><body>Wartung</body></html>`; feeds as before | fetch DE | status `partial`; items BC1 and CSW1 |
| Q-IT-11.AC06.TC03 | AC06 | automated, backend: JSON without the list | CERT-Bund answers `{"timestamp":"2026-12-20T10:00:00Z","status":404,"error":"Not Found"}` with HTTP 200; feeds as before | fetch DE | status `partial`; items BC1 and CSW1 |
| Q-IT-11.AC07.TC01 | AC07 | automated, backend: two windows | BC1 with `pubDate` `Wed, 25 Nov 2026 09:00:00 GMT`; CB1 with `published` `2026-12-12T08:00:00.000Z` | fetch DE | one item: BC1 |
| Q-IT-11.AC08.TC01 | AC08 | automated, backend: same advisory on two pages | page 0 with CB1 (`2026-12-18T12:20:47.231Z`), ending within 7 days; page 1 with CB1 again at `2026-12-17T09:00:00.000Z`, ending with an entry of 12 December | fetch DE | one item `WID-SEC-2026-5413` with `time` `2026-12-18T12:20:47Z` |
| Q-IT-11.AC09.TC01 | AC09 | automated, backend: unusable entries | one page with CB1 without `name`, a critical advisory `WID-SEC-2026-5410` with an empty `title`, and `WID-SEC-2026-5411` "PingIdentity PingAM: Schwachstelle ermöglicht Privilegieneskalation", `kritisch`, `2026-12-18T12:20:00.000Z` | fetch DE | one item: `WID-SEC-2026-5411`; the status is not `error` and CERT-Bund is not reported as failed |
| U-37.AC06.TC01 | AC06 | (retired by change 2) automated, frontend: colour word | DE with CSW1 (level "Kritikalität 2 / Gelb") and CB1 (level "kritisch") | type "gelb" into the text filter | only CSW1 |
| U-37.AC06.TC02 | AC06 | (retired by change 2) automated, frontend: level word | the same | type "kritisch" | only CB1 |
| U-38.AC03.TC01 | AC03 | (retired by change 2) automated, frontend: compact box | the item of CB1 | open "IT-Security" for DE | its box shows "IT-Security", the time, the title of CB1, the badge "kritisch", "WID-SEC-2026-5413", "CERT-Bund" and a link to `https://wid.cert-bund.de/portal/wid/securityadvisory?name=WID-SEC-2026-5413`; no short text |
| U-38.AC03.TC02 | AC03 | (retired by change 2) automated, frontend: detail sheet | the same | open the item | the detail sheet shows the same content as the box, with the badge |
| U-38.AC04.TC01 | AC04 | (retired by change 2) automated, frontend: BSI warning | the item of CSW1 with level `rank` 2 | open "IT-Security" for DE | its box shows the badge "Kritikalität 2 / Gelb" |
| U-38.AC04.TC02 | AC04 | (retired by change 2) automated, frontend: no level | the item of BC1 | open "IT-Security" for DE | its box has no badge |
| U-38.AC05.TC01 | AC05 | automated, frontend: order | DE with CB1 moved to `2026-12-18T12:20:47Z` (level "kritisch") and BC1 moved to `2026-12-19T09:00:00Z` (no level), delivered in this order: BC1, CB1 | open "IT-Security" for DE | BC1 is listed before CB1 |
| U-38.AC05.TC02 | AC05 | automated, backend: order | BC1 with `pubDate` `Sat, 19 Dec 2026 09:00:00 GMT`, CB1 | fetch DE | items in the order BC1, CB1 |
| U-38.AC06.TC01 | AC06 | (retired by change 2) automated, frontend: colours | four advisories with levels of rank 1, 2, 3, 4 | open "IT-Security" | their badges are marked grey, yellow, orange and red in this order |
| R-07.AC02.TC01 | AC02 | manual: review | the README | read the section "IT security" | a row for the plugin of the CERT-Bund advisories with plugin id, data, terms and "yes, under the terms" |

## Not covered, and why

- Q-IT-09 (changed): the number of requests per run is covered by Q-IT-10.AC05 and Q-IT-11.AC04/AC05; the interval of 30 minutes by Q-IT-09.AC01, which holds for every source.
- Q-IT-11: "whether new or updated" needs no case of its own: `status` is not read; CB1 is `NEU`, and Q-IT-11.AC08 covers an advisory seen twice.
- U-38: the badge in dark mode and its exact colour values are a matter of the theme (T-*), checked by eye.

# Test cases for change 2 to 3.11: wording of the level as for warnings

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "Change 2 to 3.11: wording of the level as for warnings", approved 2026-12-20 (`doc/REQUIREMENTS.md`); its badge cases were replaced by changes 3 and 4 |
| Accepted by | thomas, 2026-12-20 |

Data as for change 1. The cases marked "(retired by change 2)" above are replaced by these.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-IT-10.AC06.TC01 | AC06 | automated, backend: normal case | feed with CSW1, page of CSW1 | fetch DE | the item of CSW1 has `level` `rank` 2, `label` "Kritikalität 2"; its other fields as in Q-IT-03.AC01.TC01 |
| Q-IT-10.AC06.TC02 | AC06 | manual: live pages | development environment | run the fetcher, open "IT-Security" for DE | each BSI warning shows the word of the "Kritikalität" of its page on `bsi.bund.de` (2 "Mäßig", 3 "Schwer") |
| Q-IT-10.AC07.TC01 | AC07 | automated, backend: lowest | page of CSW1 with "Kritikalität 1" | fetch DE | `rank` 1, `label` "Kritikalität 1" |
| Q-IT-10.AC07.TC02 | AC07 | automated, backend | page with "Kritikalität 3" | fetch DE | `rank` 3, `label` "Kritikalität 3" |
| Q-IT-10.AC07.TC03 | AC07 | automated, backend: highest | page with "Kritikalität 4" | fetch DE | `rank` 4, `label` "Kritikalität 4" |
| U-38.AC07.TC01 | AC07 | (retired by change 3) automated, frontend: compact box | the item of CB1 (`rank` 4, `label` "kritisch") | open "IT-Security" for DE | its box shows "IT-Security", the time, the title of CB1, the badge "Extrem", "WID-SEC-2026-5413", "CERT-Bund" and a link to `https://wid.cert-bund.de/portal/wid/securityadvisory?name=WID-SEC-2026-5413`; no short text; not the word "kritisch" |
| U-38.AC07.TC02 | AC07 | (retired by change 3) automated, frontend: detail sheet | the same | open the item | the detail sheet shows the same content as the box, with the badge |
| U-38.AC08.TC01 | AC08 | (retired by change 3) automated, frontend: BSI warning | the item of CSW1 with `rank` 2, `label` "Kritikalität 2" | open "IT-Security" for DE | its box shows the badge "Mäßig"; "Kritikalität" is not shown |
| U-38.AC08.TC02 | AC08 | (retired by change 3) automated, frontend: no level | the item of BC1 | open "IT-Security" for DE | its box has no badge |
| U-38.AC09.TC01 | AC09 | (retired by change 3) automated, frontend: words and colours | four advisories with levels of rank 1, 2, 3, 4 | open "IT-Security" | their badges read "Gering", "Mäßig", "Schwer", "Extrem" and carry the colours of the severities Minor, Moderate, Severe, Extreme, in this order |

## Not covered, and why

- U-37 (changed back): that the filter does not match the level has no criterion of its own; U-37.AC04 states what it matches.

# Test cases for change 3 to 3.11: what is affected, for private persons

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "Change 3 to 3.11: what is affected, for private persons", approved 2026-12-20 (`doc/REQUIREMENTS.md`); the keyword list of Q-IT-12 confirmed the same day with additions (Office programs, browsers, Linux) |
| Accepted by | thomas, 2026-12-20 |

**Fixed data of the earlier cases changes.** Four entries of the catalogues above have titles without a keyword and would no longer be delivered. Their titles are replaced; ids, links, times and every expected result of the earlier cases stay as they are, and every delivered item additionally has its category:

- **CSW1:** "Version 1.0: Google Chrome - Neue Schwachstelle wird aktiv ausgenutzt" (`browser`)
- **CA1:** "Kritische Sicherheitslücke in Google Chrome - aktiv ausgenutzt - Updates verfügbar" (`browser`)
- **BA1:** "Warnung: E-Vignette Phishing E-Mails" (`accounts`)
- **CB1:** "Apple iOS: Mehrere Schwachstellen" (`mobile`); the other CERT-Bund advisories of the cases of Q-IT-11 get the same title
Titles made up for single cases of the earlier catalogues ("A", "Alte Warnung", "Version 1.0: Sommerzeit", the second CERT-Bund advisory of Q-IT-11.AC09.TC01) get a keyword in the same way.

- BC1 ("DrayTek Vigor: Mehrere Schwachstellen", `network`) and BC2 ("Google Chrome: Mehrere Schwachstellen", `browser`) stay.

A Bürger-CERT warning "with the title T" below is BC1 with that title.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-IT-12.AC01.TC01 | AC01 | automated, backend: browser | Bürger-CERT warning "Google Chrome: Mehrere Schwachstellen" | fetch DE | `category` `browser` |
| Q-IT-12.AC01.TC02 | AC01 | automated, backend: mobile | "Samsung Android: Mehrere Schwachstellen" | fetch DE | `mobile` |
| Q-IT-12.AC01.TC03 | AC01 | automated, backend: computer, phrase | "Microsoft Patchday Dezember 2026" | fetch DE | `computer` |
| Q-IT-12.AC01.TC04 | AC01 | automated, backend: network | "DrayTek Vigor: Mehrere Schwachstellen" | fetch DE | `network` |
| Q-IT-12.AC01.TC05 | AC01 | automated, backend: apps | "LibreOffice: Mehrere Schwachstellen" | fetch DE | `apps` |
| Q-IT-12.AC02.TC01 | AC02 | automated, backend: accounts, keyword after a hyphen | BACS entry "Kryptowallet-Phishing: Briefe mit QR-Code im Umlauf" | fetch CH | `accounts` |
| Q-IT-12.AC02.TC02 | AC02 | automated, backend: payment | BACS entry "Betrugsversuche im E-Banking nehmen zu" | fetch CH | `payment` |
| Q-IT-12.AC02.TC03 | AC02 | automated, backend: smarthome | Bürger-CERT warning "Samsung Smart-TV: Schwachstelle ermöglicht Codeausführung" | fetch DE | `smarthome` |
| Q-IT-12.AC03.TC01 | AC03 | automated, backend: order, mobile first | "Apple iOS, iPadOS, macOS und Safari: Mehrere Schwachstellen" | fetch DE | `mobile` |
| Q-IT-12.AC03.TC02 | AC03 | automated, backend: order, browser before apps | "Mozilla Firefox, Firefox ESR und Thunderbird: Mehrere Schwachstellen" | fetch DE | `browser` |
| Q-IT-12.AC04.TC01 | AC04 | automated, backend: case | "GOOGLE CHROME: mehrere schwachstellen" | fetch DE | `browser` |
| Q-IT-12.AC05.TC01 | AC05 | automated, backend: phrase, not its part | "Cisco IOS XE: Mehrere Schwachstellen" | fetch DE | no item |
| Q-IT-12.AC05.TC02 | AC05 | automated, backend: whole word | "Brandbank: Schwachstelle ermöglicht Codeausführung" | fetch DE | no item |
| Q-IT-12.AC05.TC03 | AC05 | automated, backend: whole word, second | "OfficeScan: Mehrere Schwachstellen" | fetch DE | no item |
| Q-IT-12.AC06.TC01 | AC06 | automated, backend: level kept | CERT-Bund page with `WID-SEC-2026-5413`, "Apple iOS: Mehrere Schwachstellen", `kritisch` | fetch DE | one item with `category` `mobile`, `level` `rank` 4 and `label` "kritisch" |
| Q-IT-13.AC01.TC01 | AC01 | automated, backend: CERT-Bund | CERT-Bund page with "ServiceNow AI Platform: Mehrere Schwachstellen", `kritisch`, 18 December | fetch DE | no item; status `ok` |
| Q-IT-13.AC01.TC02 | AC01 | automated, backend: BSI warning | feed with "Version 1.0: F5 BIG-IP APM - Zero-Day Schwachstelle wird aktiv ausgenutzt" | fetch DE | no item; status `ok` |
| Q-IT-13.AC01.TC03 | AC01 | automated, backend: Bürger-CERT | "Moodle: Mehrere Schwachstellen" | fetch DE | no item; status `ok` |
| Q-IT-13.AC01.TC04 | AC01 | automated, backend: mixed | Bürger-CERT feed with BC2 and "Moodle: Mehrere Schwachstellen" | fetch DE | one item, BC2 |
| Q-IT-13.AC02.TC01 | AC02 | automated, backend: country without a match | CERT.at feed with only "Kritische Sicherheitslücke in F5 BIG-IP APM - aktiv ausgenutzt - Hotfixes verfügbar" | fetch AT | no items; status `ok` |
| Q-IT-13.AC01.TC05 | AC01 | manual: live sources | development environment | run the fetcher, open "IT-Security" for DE, AT and CH | only entries about things private persons use, each with a fitting badge; no ServiceNow, SAP, Cisco or the like |
| U-38.AC10.TC01 | AC10 | (retired by change 4) automated, frontend: compact box | BC2-like item with `category` `browser`, `level` `rank` 4, `label` "kritisch" | open "IT-Security" for DE | its box shows the badge "Browser"; neither "Extrem" nor "kritisch" |
| U-38.AC10.TC02 | AC10 | (retired by change 4) automated, frontend: detail sheet | the same | open the item | the detail sheet shows the same badge and neither word |
| U-38.AC11.TC01 | AC11 | automated, frontend: names and colour | eight items, one per category, in the order `mobile`, `computer`, `browser`, `apps`, `network`, `smarthome`, `payment`, `accounts` | open "IT-Security" | their badges read "Smartphone & Tablet", "Computer & Betriebssystem", "Browser", "Apps & Programme", "Router & Heimnetz", "Smart Home", "Online-Banking & Bezahlen", "Konten & Online-Dienste"; all carry the same colour |

## Not covered, and why

- Q-IT-12: not every keyword of the list has a case; one per category, the phrases and the boundaries stand for the rest. The list itself is checked by eye against Q-IT-12.
- Q-IT-02 (changed): that every delivered advisory has a `category` has no case of its own; the test over the recordings of all three countries asserts it for every item.

# Test cases for change 4 to 3.11: the level stays beside the category

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "Change 4 to 3.11: the level stays beside the category", approved 2026-12-20 (`doc/REQUIREMENTS.md`) |
| Accepted by | thomas, 2026-12-20 |

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| U-38.AC12.TC01 | AC12 | automated, frontend: compact box | BC2 with `category` `browser`, `level` `rank` 4, `label` "kritisch" | open "IT-Security" for DE | its box shows the badges "Extrem" and "Browser" in this order; "kritisch" is not shown |
| U-38.AC12.TC02 | AC12 | automated, frontend: detail sheet | the same | open the item | the detail sheet shows the same two badges and not "kritisch" |
| U-38.AC13.TC01 | AC13 | automated, frontend: no level | BC1 (`category` `network`, no level) | open "IT-Security" for DE | exactly one badge, "Router & Heimnetz" |
| U-38.AC14.TC01 | AC14 | automated, frontend: words and colours | four advisories with levels of rank 1, 2, 3, 4 | open "IT-Security" | their first badges read "Gering", "Mäßig", "Schwer", "Extrem" and carry the colours of the severities Minor, Moderate, Severe, Extreme, in this order |
| U-38.AC12.TC03 | AC12 | manual: live sources | development environment | run the fetcher, open "IT-Security" for DE | CERT-Bund entries show "Extrem" and their category; Bürger-CERT entries only their category |

# Test cases for change 5 to 3.11: IT security in the situation answer

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "Change 5 to 3.11: IT security in the situation answer", approved 2026-12-20 (`doc/REQUIREMENTS.md`) |
| Accepted by | thomas, 2026-12-20 |

Now is `2026-12-20T10:00:00Z`. Fixed advisories:

- **D1:** DE, `browser`, `2026-12-18T12:40:46Z`, no level
- **D2:** DE, `mobile`, `2026-12-15T08:00:00Z`, level rank 4
- **D3:** DE, `browser`, `2026-12-01T08:00:00Z`, level rank 2
- **A1:** AT, `network`, `2026-12-19T09:00:00Z`, no level

"Overview of DE" below is the `stats.overview` of D1, D2, D3: `count` 3, `recent` 2, `highest` 4, `browser` 2, `mobile` 1, `newest` `2026-12-18T12:40:46Z`. "Overview of AT" is that of A1: `count` 1, `recent` 1, `highest` `null`, `network` 1, `newest` `2026-12-19T09:00:00Z`. "Empty overview": `count` 0, `recent` 0, `highest` `null`, all categories 0, `newest` `null`.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-IT-14.AC01.TC01 | AC01 | automated, backend: normal case | DE delivers D1 (Bürger-CERT), D2 (CERT-Bund, `kritisch`) and D3 (BSI warning whose page says "Kritikalität 2") | fetch DE | `stats.overview`: `count` 3, `recent` 2, `highest` 4, `categories` `browser` 2, `mobile` 1, `computer`, `apps`, `network`, `smarthome`, `payment`, `accounts` 0, `newest` `2026-12-18T12:40:46Z` |
| Q-IT-14.AC02.TC01 | AC02 | automated, backend: no advisories | AT with an empty feed | fetch AT | the empty overview |
| Q-IT-14.AC02.TC02 | AC02 | automated, backend: only advisories that are not shown | AT with one CERT.at warning on F5 BIG-IP (no category) | fetch AT | the empty overview |
| Q-IT-14.AC03.TC01 | AC03 | automated, backend: 7 days, both sides | DE with Bürger-CERT warnings of `2026-12-13T10:00:00Z` and `2026-12-13T09:59:59Z`, both `browser` | fetch DE | `count` 2, `recent` 1 |
| Q-IT-15.AC01.TC01 | AC01 | automated, backend: three countries | layer `itsecurity`: DE with the overview of DE, AT with the overview of AT, CH with the empty overview; all `ok` and checked at `2026-12-20T09:58:00Z` | ask `api/situation.php` | `itsecurity`: `count` 4, `recent` 3, `highest` 4, `categories` `browser` 2, `mobile` 1, `network` 1, the other five 0, `newest` `2026-12-19T09:00:00Z`, `incomplete` `false` |
| Q-IT-15.AC02.TC01 | AC02 | automated, backend: no snapshot | as before, but CH has no state of the layer | ask | figures of DE and AT (`count` 4, `recent` 3); `incomplete` `true` |
| Q-IT-15.AC02.TC02 | AC02 | automated, backend: failed | as before, but CH has the status `error` | ask | the same |
| Q-IT-15.AC02.TC03 | AC02 | automated, backend: outdated | as before, but the layer of CH is outdated since `2026-12-20T09:00:00Z` | ask | the same |
| Q-IT-15.AC03.TC01 | AC03 | automated, backend: partial | as Q-IT-15.AC01.TC01, but DE has the status `partial` | ask | `count` 4, `recent` 3, `highest` 4; `incomplete` `true` |
| Q-IT-15.AC03.TC02 | AC03 | automated, backend: stale | as Q-IT-15.AC01.TC01, but one source of DE is late (the layer is stale, not outdated) | ask | `count` 4; `incomplete` `true` |
| Q-IT-15.AC04.TC01 | AC04 | automated, backend: nothing known | no country has a state of the layer `itsecurity` | ask | `itsecurity`: `count`, `recent`, `highest`, `categories`, `newest` `null`; `incomplete` `false` |
| Q-IT-15.AC05.TC01 | AC05 | automated, backend: countries untouched | warnings of DE, AT, CH as in the tests of the situation level; once without and once with the layer `itsecurity` as in Q-IT-15.AC01.TC01 | ask twice | `countries` is identical in both answers |
| Q-IT-15.AC01.TC02 | AC01 | manual: live | development environment, all three countries fetched | open `http://localhost:8090/api/situation.php` | a block `itsecurity` whose `count` equals the entries of the view "IT-Security" over DE, AT and CH together |

## Not covered, and why

- Q-IT-15: "the highest `highest`" and "the latest `newest`" across countries are covered by Q-IT-15.AC01.TC01 (DE has the level, AT the newest); a case with levels in two countries does not exist in the sources.
- The answer's schema (`situation.schema.json`) is checked on every answer the tests build.

# Test cases for change 6 to 3.11: keywords at the beginning of a word, variants

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "Change 6 to 3.11: keywords at the beginning of a word, variants", approved 2026-12-20 (`doc/REQUIREMENTS.md`) |
| Accepted by | thomas, 2026-12-20 |

Each case: a Bürger-CERT warning with the given title (BC1 with that title), fetch DE.

| ID | Criterion | Method | Title | Expected result |
|---|---|---|---|---|
| Q-IT-12.AC07.TC01 | AC07 | automated, backend: plural | "Sicherheitslücke in Smartphones mehrerer Hersteller" | `mobile` |
| Q-IT-12.AC07.TC02 | AC07 | automated, backend: inflected | "Angriffe auf ungeschützte Routern nehmen zu" | `network` |
| Q-IT-12.AC07.TC03 | AC07 | automated, backend: compound | "Neue Phishingwelle im Namen der Post" | `accounts` |
| Q-IT-12.AC07.TC04 | AC07 | automated, backend: still not inside a word | "Datenbankserver: Mehrere Schwachstellen" | no item |
| Q-IT-12.AC08.TC01 | AC08 | automated, backend: variant with hyphen | "Smart-Home-Zentrale: Schwachstelle ermöglicht Codeausführung" | `smarthome` |
| Q-IT-12.AC08.TC02 | AC08 | automated, backend: variant with umlaut | "Millionen Passwörter im Umlauf" | `accounts` |
| Q-IT-12.AC08.TC03 | AC08 | automated, backend: variant of a brand | "FritzBox: Schwachstelle ermöglicht Umgehen von Sicherheitsvorkehrungen" | `network` |
| Q-IT-12.AC09.TC01 | AC09 | automated, backend: whole word only | "Operation Endgame: Infrastruktur beschlagnahmt" | no item |
| Q-IT-12.AC09.TC02 | AC09 | automated, backend: whole word only, second | "NASA cFS: Mehrere Schwachstellen" | no item |
| Q-IT-12.AC09.TC03 | AC09 | automated, backend: the whole word is still found | "Opera: Mehrere Schwachstellen" | `browser` |

# Test cases for change 7 to 3.11: short text of the CERT-Bund advisories

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "Change 7 to 3.11: short text of the CERT-Bund advisories", approved 2026-12-20 (`doc/REQUIREMENTS.md`) |
| Accepted by | thomas, 2026-12-20 |

Data as before: CB1 is `WID-SEC-2026-5413`, "Apple iOS: Mehrere Schwachstellen", `kritisch`, `2026-12-18T12:20:47.231Z`. **Document of CB1:** `{"document": {"notes": [{"category": "legal_disclaimer", "text": "Das BSI ist …"}, {"category": "description", "title": "Produktbeschreibung", "text": "Das Apple iOS ist das Betriebssystem für das iPhone."}, {"category": "summary", "title": "Angriff", "text": "Ein entfernter, anonymer Angreifer kann mehrere Schwachstellen in Apple iOS ausnutzen, um beliebigen Programmcode auszuführen."}]}}` at `https://wid.cert-bund.de/.well-known/csaf/white/2026/wid-sec-w-2026-5413.json`.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-IT-16.AC01.TC01 | AC01 | automated, backend: normal case | CB1 and its document | fetch DE | the item has the `summary` "Ein entfernter, anonymer Angreifer kann mehrere Schwachstellen in Apple iOS ausnutzen, um beliebigen Programmcode auszuführen."; exactly one request for a document, to the address above |
| Q-IT-16.AC02.TC01 | AC02 | automated, backend: document fails | CB1; its document answers HTTP 500 | fetch DE | CB1 without `summary`; status `ok` |
| Q-IT-16.AC02.TC02 | AC02 | automated, backend: not JSON | the document is `<html><body>Wartung</body></html>` | fetch DE | CB1 without `summary`; status `ok` |
| Q-IT-16.AC02.TC03 | AC02 | automated, backend: no summary note | the document has only the notes `legal_disclaimer` and `description` | fetch DE | CB1 without `summary`; status `ok` |
| Q-IT-16.AC03.TC01 | AC03 | automated, backend: not delivered | a page with `WID-SEC-2026-5424` (`hoch`, 18 December) and `WID-SEC-2026-4001` (`kritisch`, `2026-12-12T08:00:00.000Z`) | fetch DE | no request for a document |
| Q-IT-16.AC04.TC01 | AC04 | automated, backend: kept | CB1 and its document; fetched at `2026-12-20T09:25:00Z` | fetch again at `2026-12-20T10:00:00Z` | the list is asked in both runs, the document once |
| Q-IT-16.AC04.TC02 | AC04 | automated, backend: updated advisory | as before, but in the second run CB1 has `published` `2026-12-20T09:40:00.000Z` | fetch again | the document is asked in both runs |
| Q-IT-16.AC05.TC01 | AC05 | automated, backend: 10 per run | 12 critical advisories `WID-SEC-2026-5401` to `-5412`, all "Apple iOS: Mehrere Schwachstellen", of 18 December, each with a document | fetch DE | 10 requests for documents; 12 items, 10 with `summary`, 2 without |
| Q-IT-16.AC01.TC02 | AC01 | manual: live | development environment | run the fetcher, open "IT-Security" for DE | the CERT-Bund entries show a short text as on their page of `wid.cert-bund.de` |

# Test cases for change 8 to 3.11: PREVCON level of IT security in the situation answer

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "Change 8 to 3.11: PREVCON level of IT security in the situation answer", approved 2026-12-20 (`doc/REQUIREMENTS.md`) |
| Accepted by | thomas, 2026-12-20 |

Now is `2026-12-20T10:00:00Z`. Overviews as in the test cases for change 5: "overview of DE" (`count` 3, `highest` 4), "overview of AT" (`count` 1, `highest` `null`), "empty overview" (`count` 0, `highest` `null`). "Overview of DE with `highest` n" is the overview of DE with that value for `highest` and nothing else changed. Unless stated, all three countries are `ok` and were checked at `2026-12-20T09:58:00Z`.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-IT-17.AC01.TC01 | AC01 | automated, backend: highest rank 4 | layer `itsecurity`: DE with the overview of DE, AT with the overview of AT, CH with the empty overview | ask `api/situation.php` | `itsecurity`: `highest` 4, `level` 4, `incomplete` `false` |
| Q-IT-17.AC02.TC01 | AC02 | automated, backend: rank 3 | DE with the overview of DE with `highest` 3, AT with the overview of AT, CH with the empty overview | ask | `highest` 3, `level` 3 |
| Q-IT-17.AC02.TC02 | AC02 | automated, backend: rank 2 | as before, DE with `highest` 2 | ask | `highest` 2, `level` 2 |
| Q-IT-17.AC02.TC03 | AC02 | automated, backend: rank 1 | as before, DE with `highest` 1 | ask | `highest` 1, `level` 1 |
| Q-IT-17.AC02.TC04 | AC02 | automated, backend: the highest of two countries | DE with the overview of DE with `highest` 2, AT with the overview of AT with `highest` 3, CH with the empty overview | ask | `highest` 3, `level` 3 |
| Q-IT-17.AC03.TC01 | AC03 | automated, backend: advisories without a level | DE with the overview of DE with `highest` `null`, AT with the overview of AT, CH with the empty overview | ask | `count` 4, `highest` `null`, `level` 1 |
| Q-IT-17.AC03.TC02 | AC03 | automated, backend: no advisories | DE, AT and CH each with the empty overview | ask | `count` 0, `highest` `null`, `level` 1 |
| Q-IT-17.AC04.TC01 | AC04 | automated, backend: no snapshot | as Q-IT-17.AC01.TC01, but CH has no state of the layer | ask | `level` 4; `incomplete` `true` |
| Q-IT-17.AC04.TC02 | AC04 | automated, backend: failed | as Q-IT-17.AC01.TC01, but CH has the status `error` | ask | the same |
| Q-IT-17.AC04.TC03 | AC04 | automated, backend: outdated | as Q-IT-17.AC01.TC01, but the layer of CH is outdated since `2026-12-20T09:00:00Z` | ask | the same |
| Q-IT-17.AC04.TC04 | AC04 | automated, backend: the country with the level does not count | as Q-IT-17.AC01.TC01, but DE has the status `error` | ask | figures of AT and CH: `count` 1, `highest` `null`, `level` 1; `incomplete` `true` |
| Q-IT-17.AC05.TC01 | AC05 | automated, backend: nothing known | no country has a state of the layer `itsecurity` | ask | `itsecurity`: `level` `null`, as `count` and `highest`; `incomplete` `false` |
| Q-IT-17.AC06.TC01 | AC06 | automated, backend: the other figures stay | as Q-IT-17.AC01.TC01 | ask | `count` 4, `recent` 3, `highest` 4, `categories` `browser` 2, `mobile` 1, `network` 1, the other five 0, `newest` `2026-12-19T09:00:00Z`, `incomplete` `false`: the expected result of Q-IT-15.AC01.TC01 |
| Q-IT-17.AC06.TC02 | AC06 | automated, backend: countries untouched | warnings of DE, AT, CH as in the tests of the situation level; once without and once with the layer `itsecurity` as in Q-IT-17.AC01.TC01 | ask twice | `countries` is identical in both answers |
| E-08.AC01.TC01 | AC01 | automated, backend: answer | warnings of DE (level 2), AT and CH as in the tests of the situation level, and the layer `itsecurity` as in Q-IT-17.AC01.TC01 | ask | DE, AT, CH and `itsecurity` each carry `level`, a whole number from 1 to 5 |
| E-08.AC01.TC02 | AC01 | automated, backend: unknown | no layer has a state | ask | DE, AT, CH and `itsecurity` each carry `level` `null` |
| E-08.AC01.TC03 | AC01 | automated, contract: description | `contract/schema/situation.schema.json` | read the description of a country and of the block `itsecurity` | both require `level` as `null` or a whole number; for a country 1 to 5, for `itsecurity` 1 to 4 |
| E-08.AC01.TC04 | AC01 | automated, contract: answers fit | the answers of Q-IT-17.AC01.TC01 and Q-IT-17.AC05.TC01 | check each against `contract/schema/situation.schema.json` | both are valid; an `itsecurity` block without `level`, or with `level` 5, is not |
| Q-IT-17.AC01.TC02 | AC01 | manual: live | production after the deploy, forum box switched to `itsecurity.level` | open `https://lagezentrum.previval.org/api/situation.php` and `https://previval.org/forum/` | the block carries `level`; the tile "IT-Security" of the box shows "PREVCON" with that number and its colour |

## Not covered, and why

- E-08 "a future topic gets its level by a rule of its own on this scale": a rule for whoever writes the next requirement, not something a test of today's answer can show.
- E-08 "whoever shows the answer reads the level from it": the box of previval.org lives in the forum, outside the repository; covered by the manual case Q-IT-17.AC01.TC02.
- Q-IT-17 "there is no 5": covered by E-08.AC01.TC03 and TC04 (the description of the answer refuses 5 for the block).

# Test cases for change 9 to 3.11: the advisories of all authorities in every country

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "Change 9 to 3.11: the advisories of all authorities in every country", approved 2026-12-22 (`doc/REQUIREMENTS.md`) |
| Accepted by | thomas, 2026-12-22 |

Now is `2026-12-20T10:00:00Z`. The layer `itsecurity` with its five sources, each fetched for DE, AT and CH; a source a case does not name delivers nothing that is shown (the feeds and the CERT-Bund list empty, the BACS page with one entry of 3 January 2022). BC1, BC2, CSW1 as in version 1 with the titles of change 3 (CSW1 "Version 1.0: Google Chrome - Neue Schwachstelle wird aktiv ausgenutzt"); **CA2**: CA1 with the title "Kritische Sicherheitslücke in Google Chrome - aktiv ausgenutzt - Updates verfügbar"; **CB1** as in change 7 ("Apple iOS: Mehrere Schwachstellen", `kritisch`, `2026-12-18T12:20:47.231Z`, with its document). The cases retired by this change: Q-IT-08.AC02.TC01, Q-IT-09.AC01.TC01, Q-IT-09.AC01.TC02, Q-IT-15.AC01.TC02.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-IT-18.AC01.TC01 | AC01 | automated, backend: at home | Bürger-CERT feed with BC2 | fetch DE | status `ok`; one item: id and `reference` `WID-TW-2026-0412`, title and link of BC2, a `summary`, source "BSI Bürger-CERT", category `browser` |
| Q-IT-18.AC01.TC02 | AC01 | automated, backend: abroad | the same | fetch AT | the same |
| Q-IT-18.AC01.TC03 | AC01 | automated, backend: abroad | the same | fetch CH | the same |
| Q-IT-18.AC02.TC01 | AC02 | automated, backend: CERT.at abroad | CERT.at feed with CA2 | fetch DE | one item: id = link of CA2, source "CERT.at", category `browser`, no `summary` |
| Q-IT-18.AC02.TC02 | AC02 | automated, backend: CERT.at at home | the same | fetch AT | the same |
| Q-IT-18.AC02.TC03 | AC02 | automated, backend: CERT.at abroad | the same | fetch CH | the same |
| Q-IT-18.AC02.TC04 | AC02 | automated, backend: CERT-Bund abroad | CERT-Bund list with CB1 and its document | fetch AT | one item: `WID-SEC-2026-5413`, source "CERT-Bund", category `mobile`, `level` `rank` 4, `summary` = the short text of the document |
| Q-IT-18.AC02.TC05 | AC02 | automated, backend: CERT-Bund abroad | the same | fetch CH | the same |
| Q-IT-18.AC03.TC01 | AC03 | automated, backend: accounts, at home | BACS page with "Kryptowallet-Phishing: Briefe mit QR-Code im Umlauf" of "18. Dezember 2026" | fetch CH | one item, category `accounts`, source "BACS"; status `ok` |
| Q-IT-18.AC03.TC02 | AC03 | automated, backend: accounts, abroad | the same | fetch DE | the same, source "BACS" |
| Q-IT-18.AC03.TC03 | AC03 | automated, backend: accounts, abroad | the same | fetch AT | the same, source "BACS" |
| Q-IT-18.AC03.TC04 | AC03 | automated, backend: payment, at home | BACS page with "Betrugsversuche im E-Banking nehmen zu" of "18. Dezember 2026" | fetch CH | one item, category `payment`, source "BACS"; status `ok` |
| Q-IT-18.AC03.TC05 | AC03 | automated, backend: payment, abroad | the same | fetch DE | the same, source "BACS" |
| Q-IT-18.AC03.TC06 | AC03 | automated, backend: payment, abroad | the same | fetch AT | the same, source "BACS" |
| Q-IT-18.AC03.TC07 | AC03 | automated, backend: German issuer, at home | Bürger-CERT feed with BC1 titled "Phishing-Welle im Namen der Sparkassen" | fetch DE | one item, category `accounts` |
| Q-IT-18.AC03.TC08 | AC03 | automated, backend: German issuer, abroad | the same | fetch AT | the same |
| Q-IT-18.AC03.TC09 | AC03 | automated, backend: German issuer, abroad | the same | fetch CH | the same |
| Q-IT-18.AC04.TC01 | AC04 | automated, backend: order across the authorities | BSI warnings with CSW1 (11 December), Bürger-CERT with BC1 (18 December), CERT.at with CA2 (10 December), BACS page with "Schwachstelle in QNAP-Geräten: Updates einspielen", link `/de/qnap`, of "15. Dezember 2026" | fetch AT | four items in the order `WID-TW-2026-0413`, `https://www.bacs.admin.ch/de/qnap`, the link of CSW1, the link of CA2 |
| Q-IT-18.AC01.TC04 | AC01 | manual: live sources | development environment, all sources fetched | open "IT-Security" for DE, AT and CH | DE, AT and CH show the same entries, those on phishing or banking included; the status line names the three authorities, the one of the country first |
| Q-IT-08.AC05.TC01 | AC05 | automated, backend: structure changed | now `2026-12-01T10:00:00Z`; all sources answer; the BACS page with "Warnung: E-Vignette Phishing E-Mails", link `/de/warnung-java-2-de`, of "18. November 2026"; the lane has run: CH `ok` with one item | deliver the BACS page (HTTP 200) with its frame but without a readable entry, run the lane at `10:30:00Z` | the run of CH is not failed; CH has the status `partial` and one item, the BACS entry |
| Q-IT-08.AC06.TC01 | AC06 | automated, backend: own authority fails | the CERT.at feed answers with HTTP 500; Bürger-CERT feed with BC2 | fetch AT | status `partial`; one item: `WID-TW-2026-0412` |
| Q-IT-09.AC02.TC01 | AC02 | automated, backend: before the interval | the CERT.at source was fetched for the three countries at `09:31:00Z` | run the fetcher at `10:00:00Z` | no request to CERT.at |
| Q-IT-09.AC02.TC02 | AC02 | automated, backend: at the interval | the CERT.at source was fetched for the three countries at `09:30:00Z` | run the fetcher at `10:00:00Z` | exactly three requests to CERT.at |
| Q-IT-14.AC04.TC01 | AC04 | automated, backend: country of one issuer | Bürger-CERT feed with BC2 (`2026-12-14T11:05:00Z`), CERT.at feed with CA2 (`2026-12-10T22:01:17Z`) | fetch DE | two items, BC2 and CA2; `stats.overview`: `count` 1, `browser` 1, `newest` `2026-12-14T11:05:00Z` |
| Q-IT-14.AC04.TC02 | AC04 | automated, backend: country of the other issuer | the same | fetch AT | the same two items; `count` 1, `browser` 1, `newest` `2026-12-10T22:01:17Z` |
| Q-IT-14.AC04.TC03 | AC04 | automated, backend: country of neither | the same | fetch CH | the same two items; `count` 0, `browser` 0, `newest` `null` |
| Q-IT-15.AC01.TC03 | Q-IT-15.AC01 | manual: live (replaces Q-IT-15.AC01.TC02) | development environment, all three countries fetched | open `http://localhost:8090/api/situation.php` and "IT-Security" for DE, AT and CH | the `count` of the block `itsecurity` equals the number of different entries over the three views together: an entry shown in all three countries counts once |

## Not covered, and why

- Q-IT-18 "window, order and duplicates, category and filter hold for every source in every country": the cases of versions 1 to 8 run with all five sources answering in the country they fetch; a second copy of each for the other countries would show nothing new, because the layer treats an advisory from abroad like one of its own country.
- Q-IT-09 (changed), "pages and documents are not requested again per country": covered by the cases of the review finding of change 1 (the page of a warning once over two runs) and Q-IT-16.AC04, whose expected numbers of list requests are now three per run.
- U-37 (changed), names in the status line: checked by eye with Q-IT-18.AC01.TC04; the names are data of the layer (`data/names.json`).

# Test cases for change 10 to 3.11: general and country related advisories

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "Change 10 to 3.11: general and country related advisories", approved 2026-12-22 (`doc/REQUIREMENTS.md`) |
| Accepted by | thomas, 2026-12-22 |

Initial state and data as in the test cases for change 9.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-IT-19.AC01.TC01 | AC01 | automated, backend: accounts, at home | BACS page with "Kryptowallet-Phishing: Briefe mit QR-Code im Umlauf" of "18. Dezember 2026" | fetch CH | one item with `affectedCountry` `CH` |
| Q-IT-19.AC01.TC02 | AC01 | automated, backend: accounts, shown abroad | the same | fetch DE | the same |
| Q-IT-19.AC01.TC03 | AC01 | automated, backend: accounts, shown abroad | the same | fetch AT | the same |
| Q-IT-19.AC01.TC04 | AC01 | automated, backend: payment, at home | BACS page with "Betrugsversuche im E-Banking nehmen zu" of "18. Dezember 2026" | fetch CH | one item with `affectedCountry` `CH` |
| Q-IT-19.AC01.TC05 | AC01 | automated, backend: payment, shown abroad | the same | fetch DE | the same |
| Q-IT-19.AC01.TC06 | AC01 | automated, backend: payment, shown abroad | the same | fetch AT | the same |
| Q-IT-19.AC01.TC07 | AC01 | automated, backend: German issuer, at home | Bürger-CERT feed with BC1 titled "Phishing-Welle im Namen der Sparkassen" | fetch DE | one item with `affectedCountry` `DE` |
| Q-IT-19.AC01.TC08 | AC01 | automated, backend: German issuer, shown abroad | the same | fetch AT | the same |
| Q-IT-19.AC01.TC09 | AC01 | automated, backend: German issuer, shown abroad | the same | fetch CH | the same |
| Q-IT-19.AC02.TC01 | AC02 | automated, backend: general | Bürger-CERT feed with BC2 (`browser`) | fetch DE | one item without `affectedCountry` |
| Q-IT-19.AC02.TC02 | AC02 | automated, backend: general | the same | fetch AT | the same |
| Q-IT-19.AC02.TC03 | AC02 | automated, backend: general | the same | fetch CH | the same |

## Not covered, and why

- Q-IT-19: one general category (`browser`) stands for the six; the rule names the two country related categories, and both have cases.
