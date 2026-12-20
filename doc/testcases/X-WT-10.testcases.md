# Test cases for X-WT-10 to X-WT-13 (version 1)

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | X-WT-10 to X-WT-13, approved 2026-12-20 (`doc/REQUIREMENTS.md` 13.3) |
| Accepted by | thomas, 2026-12-20 |

Common initial state unless stated: the integration `woltlab-thread` with `forumUrl` `https://previval.org/forum/`, `board` 69, `advisoryBoard` 70, a secret of 36 characters, `cookie` `wsc_user_session`; start page `https://lagezentrum.example/`. Entry **E1** (scope DE, layer `itsecurity`, kind `advisory`): id `bsi-buergercert:2026-0815`, title "Google Chrome: Mehrere Schwachstellen", source "BSI / Bürger-CERT", level rank 3, category `browser`, published `2026-12-18T08:15:00Z`, short text "Google hat mehrere Schwachstellen in Chrome behoben.", link `https://wid.cert-bund.de/portal/wid/kurzinformationen?id=1`. Warning **W1** as in `X-WT.testcases.md` (scope AT, id `geosphere:w1`). Member **M1**: logged in to the forum, may start threads in boards 69 and 70; their request carries the cookie `wsc_user_session`.

**Method automated:** `plugins/integrations/woltlab-thread/tests/`, the forum package is a fake. **Method manual:** on the forum with the installed forum package 1.0.3, by the product owner (test board 41 in place of 69 and 70 where the settings say so).

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| X-WT-10.AC01.TC01 | AC01 | automated: two actions | – | describe the integration | two actions: `thread` on `warnings`/`warning` and `advisory-thread` on `itsecurity`/`advisory`; both with label "Thema im Forum erstellen" and confirm label "Im Forum posten" |
| X-WT-10.AC02.TC01 | AC02 | automated: without the setting | settings without `advisoryBoard` | describe the integration | one action: `thread` on `warnings`/`warning` |
| X-WT-10.AC03.TC01 | AC03 | automated: board of an entry | the fake answers `done` with `https://previval.org/forum/index.php?thread/4712/` | carry out `advisory-thread` for E1 with M1's cookie | one call with op `create`, board 70, key `DE\|itsecurity\|bsi-buergercert:2026-0815`; result `done` with that link, link text "Zum Thema im Forum", confirmation "Das Thema wurde im Forum erstellt." |
| X-WT-10.AC03.TC02 | AC03 | automated: board of a warning | as TC01 | carry out `thread` for W1 | one call with op `create`, board 69, key `AT\|warnings\|geosphere:w1` |
| X-WT-10.AC03.TC03 | AC03 | automated: state of an entry | the fake answers `available` | ask the state of `advisory-thread` for E1 | `available`; the call has board 70 and op `state` |
| X-WT-10.AC03.TC04 | AC03 | automated: limit and permission for entries | the fake answers `refused` with reason `limit`; then with reason `permission` | carry out `advisory-thread` for E1, twice | `unavailable` with "Zu viele Aktionen. Bitte später erneut versuchen."; then with "Du darfst in diesem Forum keine Themen erstellen." |
| X-WT-10.AC03.TC05 | AC03 | manual: thread of an entry | `advisoryBoard` = the test board; M1 logged in | press "Thema im Forum erstellen" on an IT security card and confirm | a new thread in that board, author M1, with the title of the entry; the card shows "Zum Thema im Forum" |
| X-WT-10.AC04.TC01 | AC04 | automated: invalid setting | `advisoryBoard` = `0`; then = `"x"`; then = `-3` | create the integration | each a configuration error starting with `advisoryBoard` |
| X-WT-10.AC05.TC01 | AC05 | automated: existing thread | the fake answers `done` with `https://previval.org/forum/index.php?thread/4712/` | ask the state of `advisory-thread` for E1 | `done` with that link and link text "Zum Thema im Forum" |
| X-WT-10.AC05.TC02 | AC05 | manual: another member | thread for an entry created by M1 | member M2 opens the view "IT-Security" | the card of that entry shows the link "Zum Thema im Forum" to that thread |
| X-WT-11.AC01.TC01 | AC01 | automated: normal case | E1 | write the thread | title "Google Chrome: Mehrere Schwachstellen" |
| X-WT-11.AC02.TC01 | AC02 | automated: boundary 300 | E1 with a title of 300 characters "Ä" | write the thread | title of 255 characters: 254 "Ä" and "…" |
| X-WT-11.AC02.TC02 | AC02 | automated: boundary 255 | E1 with a title of 255 characters "Ä" | write the thread | title unchanged, 255 "Ä", no "…" |
| X-WT-12.AC01.TC01 | AC01 | automated: normal case | E1 | write the thread | lines, in this order: "Warnstufe Schwer · Browser", "Veröffentlicht: 18.12., 09:15", "Google hat mehrere Schwachstellen in Chrome behoben.", "Quelle: BSI / Bürger-CERT" (link `https://wid.cert-bund.de/portal/wid/kurzinformationen?id=1`), "In CommonSight ansehen" (link `https://lagezentrum.example/?country=DE&view=itsecurity`) |
| X-WT-12.AC01.TC02 | AC01 | automated: each level and category | E1 with rank 1 and category `mobile`; rank 2 and `payment`; rank 4 and `accounts` | write the thread | first line "Warnstufe Gering · Smartphone & Tablet"; "Warnstufe Mäßig · Online-Banking & Bezahlen"; "Warnstufe Extrem · Konten & Online-Dienste" |
| X-WT-12.AC01.TC03 | AC01 | automated: other country | E1 in scope CH, published `2026-07-01T22:30:00Z` | write the thread | "Veröffentlicht: 02.07., 00:30"; the last link is `https://lagezentrum.example/?country=CH&view=itsecurity` |
| X-WT-12.AC02.TC01 | AC02 | automated: no level | E1 without level | write the thread | first line "Browser"; the other lines as AC01.TC01 |
| X-WT-12.AC03.TC01 | AC03 | automated: no short text | E1 without short text | write the thread | four lines: "Warnstufe Schwer · Browser", "Veröffentlicht: 18.12., 09:15", "Quelle: BSI / Bürger-CERT", "In CommonSight ansehen" |
| X-WT-12.AC04.TC01 | AC04 | automated: preview equals post | the fake answers `done` | load the preview of `advisory-thread` for E1, then carry out | title and lines of the preview equal title and paragraphs sent to the forum; the preview called the forum not at all |
| X-WT-13.AC01.TC01 | AC01 | automated: the integration asks once | the fake answers `{"states": {"<key of E1>": {"state": "done", "link": "https://previval.org/forum/index.php?thread/4712/"}, "<key of E2>": {"state": "available"}}}`; E2 = E1 with id `bsi-buergercert:2026-0816` | ask the states of `advisory-thread` for E1 and E2 with M1's cookie | one call with op `states`, board 70, the cookie value and the two keys `DE\|itsecurity\|bsi-buergercert:2026-0815`, `DE\|itsecurity\|bsi-buergercert:2026-0816`; E1 `done` with that link and "Zum Thema im Forum", E2 `available` |
| X-WT-13.AC01.TC02 | AC01 | automated: warnings | the fake answers both keys `available` | ask the states of `thread` for W1 and a second AT warning `geosphere:w2` | one call with op `states`, board 69 and the keys `AT\|warnings\|geosphere:w1`, `AT\|warnings\|geosphere:w2` |
| X-WT-13.AC01.TC03 | AC01 | automated: answer without a key | the fake answers only the key of E1 | ask the states for E1 and E2 | E2 is `unavailable` |
| X-WT-13.AC01.TC04 | AC01 | automated: forum failing | the fake: no answer in time; HTTP 401; not JSON | ask the states for E1 and E2 | the call fails as a whole (the core answers every item `unavailable`, X-10.AC07) |
| X-WT-13.AC01.TC05 | AC01 | manual: package answer | package 1.0.3; a thread exists for key `k1`, none for `k2`; M1's session cookie | signed `POST` with op `states`, the test board, keys `k1`, `k2` | HTTP 200, `{"states": {"k1": {"state": "done", "link": "<address of the thread>"}, "k2": {"state": "available"}}}` |
| X-WT-13.AC02.TC01 | AC02 | automated: no session cookie | request without `wsc_user_session`; the fake answers E1 `done` with a link, E2 `unavailable` reason `session` | ask the states for E1 and E2 | the forum is called once with an empty session; E1 `done` with its link, E2 `unavailable` |
| X-WT-13.AC02.TC02 | AC02 | manual: no session | as AC01.TC05 with session `x` | the same call | `k1` `done` with its link; `k2` `{"state": "unavailable", "reason": "session"}` |
| X-WT-13.AC03.TC01 | AC03 | manual: no permission | as AC01.TC05 with the session of a member who may not start threads in the board | the same call | `k1` `done` with its link; `k2` `{"state": "unavailable", "reason": "permission"}` |
| X-WT-13.AC04.TC01 | AC04 | manual: wrong signature | – | `POST` with op `states` and signature `00…0` | HTTP 401 |
| X-WT-13.AC05.TC01 | AC05 | manual: 51 keys | M1's session | signed `POST` with op `states` and 51 keys | HTTP 400 |
| X-WT-13.AC05.TC02 | AC05 | manual: 50 keys | M1's session | signed `POST` with op `states` and 50 keys without threads | HTTP 200 with 50 states `available` |
