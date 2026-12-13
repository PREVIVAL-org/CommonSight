# Test cases for Q-NE-10 (version 2)

| Field | Value |
|---|---|
| Status | Accepted (version 2: AC07 added) |
| Derived from | Q-NE-10, approved 2026-12-13 (`doc/REQUIREMENTS.md` 3.9) |
| Accepted by | thomas, 2026-12-13 (version 1 and version 2) |

Model available. Notice `n1`: title "Schüsse in Berlin-Neukölln", description "Zwei Menschen verletzt". Run 1 at 2026-12-13T10:00:00Z; the model answers `conflict`, "Schüsse" unless stated. "Sent" = part of a request to the model.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-NE-10.AC01.TC01 | AC01 | Normal case | run 1 done | run 2 at 2026-12-13T10:05:00Z, same feed | `n1` not sent (0 requests); `n1` category `conflict`, matches `[Schüsse/title]` |
| Q-NE-10.AC01.TC02 | AC01 | Boundary: just under 7 days | run 1 done | run 2 at 2026-12-20T09:59:59Z | `n1` not sent |
| Q-NE-10.AC02.TC01 | AC02 | Kept "no topic" | run 1 done with model answer `none` | run 2 at 2026-12-13T10:05:00Z | `n1` not sent and not in the snapshot |
| Q-NE-10.AC03.TC01 | AC03 | Title changed | run 1 done | run 2 with title "Schüsse in Berlin-Neukölln: Täter gefasst" | `n1` sent |
| Q-NE-10.AC03.TC02 | AC03 | Description changed | run 1 done | run 2 with description "Drei Menschen verletzt" | `n1` sent |
| Q-NE-10.AC03.TC03 | AC03 | Other id, same text | run 1 done | run 2 with a notice `n2` with the same title and description | `n2` sent |
| Q-NE-10.AC04.TC01 | AC04 | Boundary: exactly 7 days | run 1 done | run 2 at 2026-12-20T10:00:00Z | `n1` sent |
| Q-NE-10.AC05.TC01 | AC05 | Whole request failed often | runs 1 to 5 with the API answering HTTP 500 | run 6, API answers | `n1` sent in run 6 |
| Q-NE-10.AC06.TC01 | AC06 | Boundary: third time missing | runs 1 to 3: answer lacks `n1` | run 4 | `n1` not sent; category by keywords (not in the snapshot, no keyword) |
| Q-NE-10.AC06.TC02 | AC06 | Boundary: second time missing | runs 1 and 2: answer lacks `n1` | run 3 | `n1` sent |
| Q-NE-10.AC06.TC03 | AC06 | Missing and invalid count together | run 1 lacks `n1`, run 2 answers `sport`, run 3 names "Schießerei" | run 4 | `n1` not sent |
| Q-NE-10.AC07.TC01 | AC07 | Store cannot be written | plugin store throws on every write ("Cannot write file") | run 1 | `n1` sent; item `n1` delivered with category `conflict`, matches `[Schüsse/title]`; diagnostic `warning` `news.topicMemoryFailed` |
| Q-NE-10.AC07.TC02 | AC07 | Store cannot be read | plugin store throws on every read | run 1 | `n1` sent; item `n1` delivered with category `conflict`; diagnostic `warning` `news.topicMemoryFailed` |
| Q-NE-10.AC07.TC03 | AC07 | Store fails and the model fails | plugin store throws on every read and write; the API answers HTTP 500 | run 1 with notice `n2` "SpaceX fängt Riesen-Rakete Starship erstmals wieder auf" | item `n2` delivered with category `conflict` by keyword, matches `[Riesen-Rakete/title]`; diagnostic `news.topicMemoryFailed` |
