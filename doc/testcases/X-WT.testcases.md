# Test cases for X-WT-01 to X-WT-09 (version 1)

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | X-WT-01 to X-WT-09, approved 2026-12-16, with the changes of 2026-12-16 (`doc/REQUIREMENTS.md` 13.2) |
| Accepted by | thomas, 2026-12-16 |

Common initial state unless stated: the integration `woltlab-thread` with `forumUrl` `https://previval.org/forum/`, `board` 69, a secret of 36 characters, `cookie` `wsc_user_session`; start page `https://lagezentrum.example/`. Warning **W1** (scope AT, layer `warnings`): id `geosphere:w1`, level orange, hazard `hazard.thunderstorm`, severity `Severe`, area "Wien, Niederösterreich", regions `AT-9`, `AT-3`, onset `2026-09-28T10:00:00Z`, expires `2026-09-29T06:00:00Z`, link `https://warnungen.zamg.at/`, sections "Gewitter mit Hagel." and "Verlegen Sie Aktivitäten ins Haus.", no `source`. Member **M1**: logged in to the forum, may start threads in board 69; their request carries the cookie `wsc_user_session`.

**Method automated:** `plugins/integrations/woltlab-thread/tests/`, the forum package is a fake. **Method manual:** on the forum with the installed forum package, by the product owner (no test forum).

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| X-WT-01.AC01.TC01 | AC01 | automated: label | – | describe the integration | action `thread` on `warnings`/`warning`, label "Thema im Forum erstellen", confirm label "Im Forum posten" |
| X-WT-01.AC01.TC02 | AC01 | automated: normal case | the fake answers `available` | ask the state for W1 with M1's cookie | `available`; one call to `https://previval.org/forum/index.php?commonsight-thread/` with board 69, op `state`, the cookie value, key `AT\|warnings\|geosphere:w1` |
| X-WT-01.AC01.TC03 | AC01 | automated: invalid class, no session cookie | request without `wsc_user_session` | ask the state for W1 | `unavailable`; the forum is not called |
| X-WT-01.AC01.TC04 | AC01 | automated: invalid settings | settings with `http://` address, address without `/`, board 0, secret of 31 characters, empty cookie name | create the integration | configuration error starting with the name of the setting |
| X-WT-01.AC01.TC05 | AC01 | manual: normal case | forum package installed, secret set on both sides; M1 logged in | open the detail sheet of an AT warning without thread | button "Thema im Forum erstellen" |
| X-WT-02.AC01.TC01 | AC01 | automated: signature | time 1790000000 | ask the state for W1 | header `X-CommonSight-Time` 1790000000, `X-CommonSight-Signature` = HMAC-SHA256 over "1790000000\n<body>" with the secret; the signature is marked secret (not logged) |
| X-WT-02.AC01.TC02 | AC01 | manual: wrong signature | – | `curl` POST to the controller with signature `00…0` | HTTP 401, no thread |
| X-WT-02.AC01.TC03 | AC01 | manual: old time stamp | – | POST signed right, time stamp 6 minutes old | HTTP 401, no thread |
| X-WT-02.AC02.TC01 | AC02 | manual: normal case | M1, W1 without thread | confirm in the dialog | new thread in board 69, author M1; thread and post counters of the board +1; the thread found by the forum search for "Gewitter" |
| X-WT-03.AC01.TC01 | AC01 | automated: no permission | the fake answers `unavailable`, reason `permission` | ask the state | `unavailable` |
| X-WT-03.AC01.TC02 | AC01 | manual: banned user | M1 banned | open the detail sheet | no button |
| X-WT-03.AC01.TC03 | AC01 | manual: group without permission | M1 in a group without "Themen erstellen" in board 69 | open the detail sheet | no button |
| X-WT-03.AC02.TC01 | AC02 | automated: permission lost | the fake answers `refused`, reason `permission` | carry out | `unavailable` with "Du darfst in diesem Forum keine Themen erstellen." |
| X-WT-03.AC02.TC02 | AC02 | manual: permission lost | M1 opens the dialog, the admin takes the permission | confirm | no thread; the dialog shows "Du darfst in diesem Forum keine Themen erstellen." |
| X-WT-04.AC01.TC01 | AC01 | automated: existing thread | the fake answers `done` with `https://previval.org/forum/index.php?thread/4711/` | ask the state | `done` with that link and link text "Zum Thema im Forum" |
| X-WT-04.AC01.TC02 | AC01 | automated: carried out | the fake answers `done` with the same link | carry out | `done` with that link and "Das Thema wurde im Forum erstellt." |
| X-WT-04.AC01.TC03 | AC01 | manual: another member | thread for a warning created by M1 | member M2 opens that warning | link "Zum Thema im Forum" to that thread |
| X-WT-04.AC02.TC01 | AC02 | manual: updated warning | thread for a warning; the source updates the warning (same id, new end time) | open the detail sheet | still the link to the same thread |
| X-WT-04.AC03.TC01 | AC03 | manual: deleted thread | thread for a warning, deleted (or moved to the trash) by a moderator | open the detail sheet | button "Thema im Forum erstellen" again |
| X-WT-04.AC04.TC01 | AC04 | manual: at the same time | M1 and M2 with the dialog of the same warning open | both confirm within a second | exactly one thread; both dialogs end with its link |
| X-WT-05.AC01.TC01 | AC01 | *(retired 2026-12-20 by change 13.4, see `X-WT-14.testcases.md`)* automated: normal case | W1 | write the thread | title "Orange Gewitter: Wien, Niederösterreich" |
| X-WT-05.AC01.TC02 | AC01 | *(retired 2026-12-20 by change 13.4, see `X-WT-14.testcases.md`)* automated: no colour level | warning without level, severity `Severe`, hazard `hazard.civilProtection`, area "Hude/Vielstedt" | write the thread | title "Schwer Bevölkerungsschutz: Hude/Vielstedt", first line "Schwer · Bevölkerungsschutz" |
| X-WT-05.AC01.TC03 | AC01 | *(retired 2026-12-20 by change 13.4, see `X-WT-14.testcases.md`)* automated: hazard named by the source | hazard `hazard.source` with text "Murgang" | write the thread | title "Orange Murgang: Wien, Niederösterreich" |
| X-WT-05.AC01.TC04 | AC01 | *(retired 2026-12-20 by change 13.4, see `X-WT-14.testcases.md`)* automated: hazard the plugin does not know | hazard `source.other.hazard.x` | write the thread | the hazard is replaced by the title of the warning: "Orange Gewitterwarnung · Orange: Wien, Niederösterreich" |
| X-WT-05.AC02.TC01 | AC02 | *(retired 2026-12-20 by change 13.4, see `X-WT-14.testcases.md`)* automated: boundary | area of 300 characters "Ä" | write the thread | title of 255 characters, ending with "…" |
| X-WT-06.AC01.TC01 | AC01 | *(retired 2026-12-20 by change 13.4, see `X-WT-14.testcases.md`)* automated: normal case | W1 | write the thread | lines "Warnstufe Orange · Gewitter", "Wien, Niederösterreich", "Gültig ab 28.09., 12:00 bis 29.09., 08:00", "Gewitter mit Hagel.", "Verlegen Sie Aktivitäten ins Haus.", "Quelle: GeoSphere Austria" (link `https://warnungen.zamg.at/`), "In CommonSight ansehen" (link `https://lagezentrum.example/?country=AT&region=AT-9&view=events`) |
| X-WT-06.AC01.TC02 | AC01 | *(retired 2026-12-20 by change 13.4, see `X-WT-14.testcases.md`)* automated: named source, only an end | W1 with source "AT-Alert · Land Tirol", without onset | write the thread | lines contain "Gültig bis 29.09., 08:00" and "Quelle: AT-Alert · Land Tirol" |
| X-WT-06.AC01.TC04 | AC01 | *(retired 2026-12-20 by change 13.4, see `X-WT-14.testcases.md`)* automated: warning without link (added in review 2026-12-16, acceptance pending) | W1 without link | write the thread | line "Quelle: GeoSphere Austria" as plain text, without link |
| X-WT-06.AC01.TC03 | AC01 | manual: markup is shown | a warning whose text contains `<b>` | create its thread | the post shows `<b>` as written |
| X-WT-07.AC01.TC01 | AC01 | *(retired 2026-12-20 by change 13.4, see `X-WT-14.testcases.md`)* automated: preview equals post | the fake answers `done` | load the preview, then carry out | title and lines of the preview equal title and paragraphs sent to the forum; the preview called the forum not at all |
| X-WT-09.AC01.TC01 | AC01 | automated: limit | the fake answers `refused`, reason `limit` | carry out | `unavailable` with "Zu viele Aktionen. Bitte später erneut versuchen." |
| X-WT-09.AC01.TC02 | AC01 | manual: limit | M1 created 10 threads through CommonSight within the hour | confirm an eleventh | no thread; the dialog shows "Zu viele Aktionen. Bitte später erneut versuchen." |
| X-WT-08.AC01.TC01 | AC01 | automated: forum failing | the fake: no answer in time, HTTP 401, not JSON, unknown state, `done` with an `http://` link, `available` after creating | carry out | the action fails (dialog: "Aktion fehlgeschlagen. Bitte später erneut versuchen.") |
| X-WT-08.AC01.TC02 | AC01 | manual: forum not reachable | wrong `forumUrl` host | confirm | the dialog shows "Aktion fehlgeschlagen. Bitte später erneut versuchen."; no thread |

