# Test cases for change 2 to 13: structure of the forum postings, and the filter in the address (version 1)

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "13.4 Change 2 to 13: structure of the forum postings, and the filter in the address", approved 2026-12-20 (`doc/REQUIREMENTS.md`): U-62 (extended), X-WT-05, X-WT-06, X-WT-07, X-WT-11, X-WT-12 (changed), X-WT-14, X-WT-15 |
| Accepted by | thomas, 2026-12-20 |

Common initial state unless stated: the integration `woltlab-thread` as in `X-WT-10.testcases.md` (board 69, `advisoryBoard` 70), start page `https://lagezentrum.example/`.

- **W** (scope CH, layer `warnings`): id `meteoalarm:ch1`, level yellow, hazard named by the source ("Schneefall"), severity `Moderate`, area "Bregaglia", no region, onset `2026-12-19T17:00:00Z`, expires `2026-12-20T11:00:00Z`, texts in this order: description "Warnung gilt oberhalb von 1200 m ü.M.", advice "Das Auto auf Wintertauglichkeit prüfen (Winterreifen).", source "MeteoAlarm", link `https://meteoalarm.org/de/live/region/CH`.
- **W1** as in `X-WT.testcases.md` (AT, orange, "Gewitter", area "Wien, Niederösterreich", regions `AT-9`, `AT-3`).
- **E1** as in `X-WT-10.testcases.md` (DE, "Google Chrome: Mehrere Schwachstellen", rank 3, `browser`, published `2026-12-18T08:15:00Z`), with the number (`reference`) "WID-TW-2026-0412".
- **Page data:** the view "Warnungen" of CH with W and a second warning with the area "Val de Bagnes"; the view "IT-Security" of DE with E1 and the entry "DrayTek Vigor: Mehrere Schwachstellen", number "WID-TW-2026-0413".

**Method automated, backend:** `plugins/integrations/woltlab-thread/tests/`, the forum package is a fake. **Method automated, page:** `frontend/tests/`. **Method manual:** on the forum with the installed forum package 1.0.4, by the product owner, test board 41.

## Filter in the address (U-62)

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| U-62.AC01.TC01 | AC01 | automated, page: address read | – | read the address `?country=CH&view=events&q=Bregaglia` | country CH, view "Warnungen", filter "Bregaglia" |
| U-62.AC01.TC02 | AC01 | automated, page: list filtered | page data; the page starts with that address | look at the list of "Warnungen" | the filter field holds "Bregaglia"; the list shows W and not "Val de Bagnes" |
| U-62.AC01.TC03 | AC01 | automated, page: several words, encoded | – | read `?country=AT&view=events&q=Wien%2C+Nieder%C3%B6sterreich` | filter "Wien, Niederösterreich" |
| U-62.AC02.TC01 | AC02 | automated, page: address follows | the page shows "Warnungen" of CH, filter empty, address `?country=CH&view=events` | set the filter to "Sturm" | the address is `?country=CH&view=events&q=Sturm` |
| U-62.AC02.TC02 | AC02 | automated, page: emptied | as after TC01 | empty the filter | the address is `?country=CH&view=events` |
| U-62.AC02.TC03 | AC02 | automated, page: parameters of the host page stay | address `?thread=5&country=CH&view=events` | set the filter to "Sturm" | the address is `?thread=5&country=CH&view=events&q=Sturm` |
| U-62.AC03.TC01 | AC03 | automated, page: other view | the page started with `?country=CH&view=events&q=Bregaglia` | switch to "IT-Security" | the filter is empty; the address is `?country=CH&view=itsecurity` |
| U-62.AC04.TC01 | AC04 | automated, page: overview | – | start the page with `?country=CH&q=Bregaglia` | view "Übersicht", filter empty; the address is `?country=CH` |
| U-62.AC05.TC01 | AC05 | automated, page: boundary 250 | – | read an address whose `q` is 250 characters "a" | the filter is 200 characters "a" |
| U-62.AC05.TC02 | AC05 | automated, page: boundary 200 | – | read an address whose `q` is 200 characters "a" | the filter is those 200 characters |
| U-62.AC06.TC01 | AC06 | automated, page: number of an entry | page data; the page starts with `?country=DE&view=itsecurity&q=WID-TW-2026-0412` | look at the list of "IT-Security" | the list shows E1 and not "DrayTek Vigor: Mehrere Schwachstellen" |

## Title and first post of a warning (X-WT-05, X-WT-06)

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| X-WT-05.AC03.TC01 | AC03 | *(retired 2026-12-22 by change 13.5, see below)* automated, backend: normal case | W | write the thread | title "Warnstufe Gelb Schneefall: Bregaglia" |
| X-WT-05.AC03.TC02 | AC03 | *(retired 2026-12-22 by change 13.5, see below)* automated, backend: hazard named by the source | W1 with hazard `hazard.source`, text "Murgang" | write the thread | title "Warnstufe Orange Murgang: Wien, Niederösterreich" |
| X-WT-05.AC03.TC03 | AC03 | *(retired 2026-12-22 by change 13.5, see below)* automated, backend: hazard the plugin does not know | W1 with hazard `source.other.hazard.x` and title "Gewitterwarnung · Orange" | write the thread | title "Warnstufe Orange Gewitterwarnung · Orange: Wien, Niederösterreich" |
| X-WT-05.AC04.TC01 | AC04 | *(retired 2026-12-22 by change 13.5, see below)* automated, backend: no colour level | warning without level, severity `Severe`, hazard "Hochwasser", area "Wallis" | write the thread | title "Warnstufe Schwer Hochwasser: Wallis"; first line "Warnstufe: Schwer" |
| X-WT-05.AC05.TC01 | AC05 | *(retired 2026-12-22 by change 13.5, see below)* automated, backend: boundary | W with an area of 300 characters "Ä" | write the thread | title of 255 characters, starting with "Warnstufe Gelb Schneefall: " and ending with "…" |
| X-WT-06.AC04.TC01 | AC04 | automated, backend: normal case | W | write the thread | lines, in this order: "Warnstufe: Gelb", "Warnung vor: Schneefall", "Warnregion: Bregaglia", "Gültig ab: 19.12., 18:00", "Gültig bis: 20.12., 12:00", "Warninhalt:" + line break + "Warnung gilt oberhalb von 1200 m ü.M.", "Maßnahmenempfehlung:" + line break + "Das Auto auf Wintertauglichkeit prüfen (Winterreifen).", "Originalquelle: MeteoAlarm" (link `https://meteoalarm.org/de/live/region/CH` on "MeteoAlarm"), "Im Lagezentrum ansehen" (link `https://lagezentrum.example/?country=CH&view=events&q=Bregaglia`) |
| X-WT-06.AC04.TC02 | AC04 | automated, backend: other country and season | W1 (onset `2026-09-28T10:00:00Z`, expires `2026-09-29T06:00:00Z`) | write the thread | "Gültig ab: 28.09., 12:00", "Gültig bis: 29.09., 08:00", "Originalquelle: GeoSphere Austria" |
| X-WT-06.AC04.TC03 | AC04 | automated, backend: warning without link | W without link | write the thread | line "Originalquelle: MeteoAlarm" as plain text, without link |
| X-WT-06.AC05.TC01 | AC05 | automated, backend: no end, no advice | W without `expires` and without the advice text | write the thread | no line starts with "Gültig bis:" or "Maßnahmenempfehlung:"; "Gültig ab: 19.12., 18:00" and "Warninhalt:" are there |
| X-WT-06.AC05.TC02 | AC05 | automated, backend: no text | W without texts | write the thread | no line starts with "Warninhalt:" or "Maßnahmenempfehlung:"; "Gültig bis: 20.12., 12:00" is followed directly by "Originalquelle: MeteoAlarm" |
| X-WT-06.AC05.TC03 | AC05 | automated, backend: no beginning | W without `onset` | write the thread | no line starts with "Gültig ab:"; "Warnregion: Bregaglia" is followed directly by "Gültig bis: 20.12., 12:00" |
| X-WT-06.AC06.TC01 | AC06 | automated, backend: texts sorted | W with the texts description "A", situation "B", advice "C", impact "D", in this order | write the thread | "Warninhalt:" followed by "A", "B", "D", each on a line of its own; "Maßnahmenempfehlung:" followed by "C" |
| X-WT-06.AC06.TC02 | AC06 | automated, backend: two advice texts, an update | W with the texts update "U", advice "C1", advice "C2" | write the thread | "Warninhalt:" followed by "U"; "Maßnahmenempfehlung:" followed by "C1" and "C2" |
| X-WT-06.AC04.TC04 | AC04 | manual: live | M1 logged in; a warning without thread | create its thread from its card | the thread has the title "Warnstufe <level> <hazard>: <area>" and the fields in the order of X-WT-06.AC04.TC01; "Im Lagezentrum ansehen" opens the Lagezentrum with the list filtered to that warning |

## Title and first post of an IT security entry (X-WT-11, X-WT-12)

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| X-WT-11.AC03.TC01 | AC03 | *(retired 2026-12-22 by change 13.5, see below)* automated, backend: normal case | E1 with the title "DrayTek Vigor: Mehrere Schwachstellen" | write the thread | title "IT-SECURITY DrayTek Vigor: Mehrere Schwachstellen" |
| X-WT-11.AC04.TC01 | AC04 | *(retired 2026-12-22 by change 13.5, see below)* automated, backend: boundary 300 | E1 with a title of 300 characters "Ä" | write the thread | title of 255 characters: "IT-SECURITY ", 242 "Ä" and "…" |
| X-WT-11.AC04.TC02 | AC04 | *(retired 2026-12-22 by change 13.5, see below)* automated, backend: boundary 243 | E1 with a title of 243 characters "Ä" | write the thread | title of 255 characters: "IT-SECURITY " and 243 "Ä", no "…" |
| X-WT-12.AC05.TC01 | AC05 | automated, backend: normal case | E1 | write the thread | lines, in this order: "Warnstufe: Schwer", "Betrifft: Browser", "Veröffentlicht: 18.12., 09:15", "Beschreibung:" + line break + "Google hat mehrere Schwachstellen in Chrome behoben.", "Originalquelle: BSI / Bürger-CERT" (link `https://wid.cert-bund.de/portal/wid/kurzinformationen?id=1` on the source), "Im Lagezentrum ansehen" (link `https://lagezentrum.example/?country=DE&view=itsecurity&q=WID-TW-2026-0412`) |
| X-WT-12.AC05.TC02 | AC05 | automated, backend: each level and category | E1 with rank 1 and category `mobile`; rank 2 and `payment`; rank 4 and `accounts` | write the thread | "Warnstufe: Gering" and "Betrifft: Smartphone & Tablet"; "Warnstufe: Mäßig" and "Betrifft: Online-Banking & Bezahlen"; "Warnstufe: Extrem" and "Betrifft: Konten & Online-Dienste" |
| X-WT-12.AC05.TC03 | AC05 | automated, backend: other country | E1 in scope CH, published `2026-07-01T22:30:00Z` | write the thread | "Veröffentlicht: 02.07., 00:30"; the last link starts with `https://lagezentrum.example/?country=CH&view=itsecurity&q=` |
| X-WT-12.AC06.TC01 | AC06 | automated, backend: no level | E1 without level | write the thread | first line "Betrifft: Browser"; the other lines as X-WT-12.AC05.TC01 |
| X-WT-12.AC06.TC02 | AC06 | automated, backend: no short text | E1 without short text | write the thread | five lines: "Warnstufe: Schwer", "Betrifft: Browser", "Veröffentlicht: 18.12., 09:15", "Originalquelle: BSI / Bürger-CERT", "Im Lagezentrum ansehen" |
| X-WT-12.AC05.TC04 | AC05 | manual: live | M1 logged in; an IT security entry without thread | create its thread from its card | the thread has the title "IT-SECURITY <title>" and the fields in the order of X-WT-12.AC05.TC01; "Im Lagezentrum ansehen" opens "IT-Security" filtered to that entry |

## Link to the entry in the Lagezentrum (X-WT-14)

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| X-WT-14.AC01.TC01 | AC01 | automated, backend: country, region, filter | W1 | write the thread | the last link is `https://lagezentrum.example/?country=AT&region=AT-9&view=events&q=Wien%2C+Nieder%C3%B6sterreich` |
| X-WT-14.AC01.TC02 | AC01 | automated, backend: start page with a query of its own | W, page address `https://previval.org/index.php?lagezentrum/` | write the thread | the last link is `https://previval.org/index.php?lagezentrum/&country=CH&view=events&q=Bregaglia` |
| X-WT-14.AC01.TC03 | AC01 | automated, page: the link finds the warning | the view "Warnungen" of AT with W1 and a warning with the area "Tirol" | start the page with the address of TC01 (start page `/`) | the list shows W1 and not "Tirol" |
| X-WT-14.AC02.TC01 | AC02 | automated, backend: no area | W without area, title "Sperrzone Blatten" | write the thread | the last link ends with `&q=Sperrzone+Blatten` |
| X-WT-14.AC03.TC01 | AC03 | automated, backend: boundary 140 | W with an area of 14 words "Abcdefghi" separated by spaces (139 characters) | write the thread | `q` is ten words, 99 characters |
| X-WT-14.AC03.TC02 | AC03 | automated, backend: boundary 100 | W with an area of 100 characters: ten words "Abcdefghi" separated by spaces and a final "X" | write the thread | `q` is the whole area, 100 characters |
| X-WT-14.AC03.TC03 | AC03 | automated, backend: one long word | W with an area of 120 characters "Ä" without a space | write the thread | `q` is 100 characters "Ä" |
| X-WT-14.AC04.TC01 | AC04 | automated, backend: entry without number | E1 without `reference` | write the thread | the last link is `https://lagezentrum.example/?country=DE&view=itsecurity&q=Google+Chrome%3A+Mehrere+Schwachstellen` |

## Labels in bold, preview (X-WT-15, X-WT-07)

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| X-WT-15.AC02.TC01 | AC02 | automated, backend: call | the fake answers `done` | carry out `thread` for W with M1's cookie | the paragraphs of the call carry, in this order, text and label: "Warnstufe: Gelb" / "Warnstufe:", "Warnung vor: Schneefall" / "Warnung vor:", "Warnregion: Bregaglia" / "Warnregion:", "Gültig ab: 19.12., 18:00" / "Gültig ab:", "Gültig bis: 20.12., 12:00" / "Gültig bis:", "Warninhalt:\n…" / "Warninhalt:", "Maßnahmenempfehlung:\n…" / "Maßnahmenempfehlung:", "Originalquelle: " with its link / "Originalquelle:"; the last paragraph (link "Im Lagezentrum ansehen") has no label |
| X-WT-15.AC02.TC02 | AC02 | automated, backend: call for an entry | the fake answers `done` | carry out `advisory-thread` for E1 | labels "Warnstufe:", "Betrifft:", "Veröffentlicht:", "Beschreibung:", "Originalquelle:"; each is the beginning of the text of its paragraph; the last paragraph has none |
| X-WT-15.AC01.TC01 | AC01 | manual: bold in the forum | package 1.0.4; M1 logged in | create the thread of a warning that has an end of validity and advice | in the first post exactly the eight labels of X-WT-15.AC01 are bold, each with its colon; values, texts and links are not |
| X-WT-15.AC03.TC01 | AC03 | manual: label that is not the beginning | package 1.0.4 | signed `curl` call with op `create`, one paragraph with text "Warnstufe: Gelb" and label "Gelb" | the post shows "Warnstufe: Gelb" without bold |
| X-WT-15.AC03.TC02 | AC03 | manual: markup in the label | package 1.0.4 | signed call, one paragraph with text and label `<i>x</i>:` | the post shows `<i>x</i>:` as written |
| X-WT-15.AC04.TC01 | AC04 | manual: call without labels | package 1.0.4 | signed call with op `create` and paragraphs without labels (the call of package 1.0.3) | the post is created as before, without bold |
| X-WT-07.AC02.TC01 | AC02 | *(retired 2026-12-22 by change 13.5, see below)* automated, backend: preview of a warning | the fake answers `done` | load the preview of `thread` for W, then carry out | preview title "Warnstufe Gelb Schneefall: Bregaglia"; its lines equal the texts of the paragraphs sent to the forum, the last two "Originalquelle: MeteoAlarm" and "Im Lagezentrum ansehen"; the preview called the forum not at all |
| X-WT-07.AC03.TC01 | AC03 | *(retired 2026-12-22 by change 13.5, see below)* automated, backend: preview of an entry | the fake answers `done` | load the preview of `advisory-thread` for E1, then carry out | preview title "IT-SECURITY Google Chrome: Mehrere Schwachstellen"; its lines equal the texts of the paragraphs sent to the forum |

## Retired by this change

Marked retired in their catalogues, their tests removed or replaced: `X-WT.testcases.md` X-WT-05.AC01.TC01 to TC04, X-WT-05.AC02.TC01, X-WT-06.AC01.TC01 to TC04, X-WT-07.AC01.TC01; `X-WT-10.testcases.md` X-WT-11.AC01.TC01, X-WT-11.AC02.TC01, TC02, X-WT-12.AC01.TC01 to TC03, X-WT-12.AC02.TC01, X-WT-12.AC03.TC01, X-WT-12.AC04.TC01.

## Not covered, and why

- X-WT-15.AC01, AC03, AC04 are manual only: the forum package runs inside the forum (WoltLab classes) and has no automated tests in this repository.
- X-WT-06.AC01.TC03 (markup of a source is shown as written) stays as it is in `X-WT.testcases.md`: this change does not touch it.
- U-62 "embedded in a page of another site the address is only used when that page switches it on": unchanged rule, covered by its existing tests; `q` goes through the same switch.

# Test cases for change 3 to 13: tag in the title of a thread, one thread per IT security entry

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "13.5 Change 3 to 13: tag in the title of a thread, one thread per IT security entry", approved 2026-12-22 (`doc/REQUIREMENTS.md`) |
| Accepted by | thomas, 2026-12-22 |

W, W1 and E1 as above (W is a warning of CH, W1 of AT; E1 is a general entry, without `affectedCountry`). **E3**: E1 with the title "Phishing im Namen der Eidgenössischen Steuerverwaltung (ESTV)", category `accounts` and `affectedCountry` `CH`. **Method automated, backend:** `plugins/integrations/woltlab-thread/tests/ThreadPostingTest.php`.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| X-WT-05.AC06.TC01 | AC06 | *(retired 2026-12-22 by change 13.6, see below)* automated, backend: normal case | W | write the thread | title "[CH WARNSTUFE] Gelb Schneefall: Bregaglia" |
| X-WT-05.AC06.TC02 | AC06 | *(retired 2026-12-22 by change 13.6, see below)* automated, backend: hazard named by the source | W1 with hazard `hazard.source`, text "Murgang" | write the thread | title "[AT WARNSTUFE] Orange Murgang: Wien, Niederösterreich" |
| X-WT-05.AC06.TC03 | AC06 | *(retired 2026-12-22 by change 13.6, see below)* automated, backend: hazard the plugin does not know | W1 with hazard `source.other.hazard.x` and title "Gewitterwarnung · Orange" | write the thread | title "[AT WARNSTUFE] Orange Gewitterwarnung · Orange: Wien, Niederösterreich" |
| X-WT-05.AC07.TC01 | AC07 | *(retired 2026-12-22 by change 13.6, see below)* automated, backend: no colour level | W without level, severity `Severe`, hazard "Hochwasser", area "Wallis" | write the thread | title "[CH WARNSTUFE] Schwer Hochwasser: Wallis"; first line "Warnstufe: Schwer" |
| X-WT-05.AC08.TC01 | AC08 | *(retired 2026-12-22 by change 13.6, see below)* automated, backend: boundary | W with an area of 300 characters "Ä" | write the thread | title of 255 characters, starting with "[CH WARNSTUFE] Gelb Schneefall: " and ending with "…" |
| X-WT-05.AC09.TC01 | AC09 | *(retired 2026-12-22 by change 13.6, see below)* automated, backend: border zone | warning of the scope `border` with `country` `IT`, level yellow, hazard `hazard.snow`, area "Vinschgau" | write the thread | title "[IT WARNSTUFE] Gelb Schnee: Vinschgau" |
| X-WT-11.AC05.TC01 | AC05 | automated, backend: normal case | E1 with the title "DrayTek Vigor: Mehrere Schwachstellen" | write the thread | title "[IT-SECURITY] DrayTek Vigor: Mehrere Schwachstellen" |
| X-WT-11.AC06.TC01 | AC06 | automated, backend: boundary 300 | E1 with a title of 300 characters "Ä" | write the thread | title of 255 characters: "[IT-SECURITY] ", 240 "Ä" and "…" |
| X-WT-11.AC06.TC02 | AC06 | automated, backend: boundary 241 | E1 with a title of 241 characters "Ä" | write the thread | title of 255 characters: "[IT-SECURITY] " and 241 "Ä", no "…" |
| X-WT-11.AC07.TC01 | AC07 | automated, backend: general, shown for DE | E1 | write the thread | title "[IT-SECURITY] Google Chrome: Mehrere Schwachstellen" |
| X-WT-11.AC07.TC02 | AC07 | automated, backend: general, shown for AT | E1 in the scope AT | write the thread | the same |
| X-WT-11.AC07.TC03 | AC07 | automated, backend: general, shown for CH | E1 in the scope CH | write the thread | the same |
| X-WT-11.AC08.TC01 | AC08 | automated, backend: country related, shown at home | E3 in the scope CH | write the thread | title "[CH IT-SECURITY] Phishing im Namen der Eidgenössischen Steuerverwaltung (ESTV)" |
| X-WT-11.AC08.TC02 | AC08 | automated, backend: country related, shown for DE | E3 in the scope DE | write the thread | the same |
| X-WT-11.AC08.TC03 | AC08 | automated, backend: country related, shown for AT | E3 in the scope AT | write the thread | the same |
| X-WT-16.AC01.TC01 | AC01 | automated, backend: key from DE | E1; the fake answers `done` | carry out `advisory-thread` for E1 | the call has the key `DE|itsecurity|bsi-buergercert:2026-0815` |
| X-WT-16.AC01.TC02 | AC01 | automated, backend: key from AT | E1 in the scope AT | the same | the same key |
| X-WT-16.AC01.TC03 | AC01 | automated, backend: key from CH | E1 in the scope CH | the same | the same key |
| X-WT-16.AC02.TC01 | AC02 | automated, backend: a warning keeps its country | W; the fake answers `done` | carry out `thread` for W | the call has the key `CH|warnings|meteoalarm:ch1` |
| X-WT-07.AC04.TC01 | AC04 | *(retired 2026-12-22 by change 13.6, see below)* automated, backend: preview of a warning | the fake answers `done` | load the preview of `thread` for W, then carry out | preview title "[CH WARNSTUFE] Gelb Schneefall: Bregaglia", equal to the title of the call; its lines as in X-WT-07.AC02.TC01 |
| X-WT-07.AC05.TC01 | AC05 | automated, backend: preview of an entry | the fake answers `done` | load the preview of `advisory-thread` for E1, then carry out | preview title "[IT-SECURITY] Google Chrome: Mehrere Schwachstellen", equal to the title of the call |
| X-WT-16.AC01.TC04 | AC01 | manual: forum | production after the deploy, a board for IT security threads | create a thread for an entry from the view of DE, then open "IT-Security" for AT | the card of that entry in AT shows "Zum Thema im Forum" to the same thread, no button to create one |

## Not covered, and why

- A warning with neither a country scope nor a country of its own (a country-independent layer) gets the tag "[WARNSTUFE]"; no action exists for such a layer today.
- X-WT-16 "the state asked": the state and the creation use the same key; the cases check the call that creates.

# Test cases for change 4 to 13: the level inside the tag of a warning thread

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | "13.6 Change 4 to 13: the level inside the tag of a warning thread", approved 2026-12-22 (`doc/REQUIREMENTS.md`) |
| Accepted by | thomas, 2026-12-22 |

W and W1 as above. **Method automated, backend:** `plugins/integrations/woltlab-thread/tests/ThreadPostingTest.php`.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| X-WT-05.AC10.TC01 | AC10 | automated, backend: normal case | W | write the thread | title "[CH WARNSTUFE GELB] Schneefall: Bregaglia" |
| X-WT-05.AC10.TC02 | AC10 | automated, backend: hazard named by the source | W1 with hazard `hazard.source`, text "Murgang" | write the thread | title "[AT WARNSTUFE ORANGE] Murgang: Wien, Niederösterreich" |
| X-WT-05.AC10.TC03 | AC10 | automated, backend: hazard the plugin does not know | W1 with hazard `source.other.hazard.x` and title "Gewitterwarnung · Orange" | write the thread | title "[AT WARNSTUFE ORANGE] Gewitterwarnung · Orange: Wien, Niederösterreich" |
| X-WT-05.AC11.TC01 | AC11 | automated, backend: no colour level | W without level, severity `Severe`, hazard "Hochwasser", area "Wallis" | write the thread | title "[CH WARNSTUFE SCHWER] Hochwasser: Wallis"; first line "Warnstufe: Schwer" |
| X-WT-05.AC11.TC02 | AC11 | automated, backend: level with "ß" | W without level, severity `Moderate` | write the thread | title "[CH WARNSTUFE MÄSSIG] Schneefall: Bregaglia"; first line "Warnstufe: Mäßig" |
| X-WT-05.AC12.TC01 | AC12 | automated, backend: boundary | W with an area of 300 characters "Ä" | write the thread | title of 255 characters, starting with "[CH WARNSTUFE GELB] Schneefall: " and ending with "…" |
| X-WT-05.AC13.TC01 | AC13 | automated, backend: border zone | warning of the scope `border` with `country` `IT`, level yellow, hazard `hazard.snow`, area "Vinschgau" | write the thread | title "[IT WARNSTUFE GELB] Schnee: Vinschgau" |
| X-WT-07.AC06.TC01 | AC06 | automated, backend: preview of a warning | the fake answers `done` | load the preview of `thread` for W, then carry out | preview title "[CH WARNSTUFE GELB] Schneefall: Bregaglia", equal to the title of the call; its lines as in X-WT-07.AC02.TC01 |

## Not covered, and why

- A warning without hazard: the title is then the tag and the area; every warning of the layer delivers a hazard or a title that replaces it.
