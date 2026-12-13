# Test cases for Q-NE-09 (version 1)

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | Q-NE-09, approved 2026-12-13 (`doc/REQUIREMENTS.md` 3.9) |
| Accepted by | thomas, 2026-12-13 |

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-NE-09.AC01.TC01 | AC01 | Definitions word for word | model available | build the request for one notice "Stromausfall in Graz" | the instruction contains the three definitions of Q-NE-09 and the sentences "Events outside DE, AT and CH …" and "Everything else: no topic" exactly as in `doc/REQUIREMENTS.md` |
| Q-NE-09.AC01.TC02 | AC01 | Allowed answers | as TC01 | build the request | the instruction names `infrastructure`, `weather`, `conflict` and `none` |
