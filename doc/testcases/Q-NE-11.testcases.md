# Test cases for Q-NE-11 (version 1)

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | Q-NE-11, approved 2026-12-13 (`doc/REQUIREMENTS.md` 3.9) |
| Accepted by | thomas, 2026-12-13 |

Model available; one feed; notices `n01` … `n30`, `n30` newest; none has a kept answer unless stated.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-NE-11.AC01.TC01 | AC01 | Above the maximum | 30 notices | run 1; then run 2 with the same feed | run 1: 1 request with `n06` … `n30`; `n01` … `n05` assigned by keywords. Run 2: 1 request with `n01` … `n05` |
| Q-NE-11.AC01.TC02 | AC01 | Boundary: exactly 25 | `n01` … `n25` | run 1 | 1 request with all 25 |
| Q-NE-11.AC01.TC03 | AC01 | Boundary: 26 | `n01` … `n26` | run 1 | 1 request with `n02` … `n26`; `n01` by keywords |
| Q-NE-11.AC02.TC01 | AC02 | All kept | `n01` … `n05` with kept answers | run | 0 requests |
| Q-NE-11.AC02.TC02 | AC02 | Empty feed | feed without notices | run | 0 requests |
| Q-NE-11.AC03.TC01 | AC03 | Only keyword candidates | `modelScope` `keywordMatches` | notices "SpaceX fängt Riesen-Rakete …" and "Schüsse in Berlin-Neukölln" | the request carries only the SpaceX notice; the Schüsse notice is not in the snapshot |
| Q-NE-11.AC04.TC01 | AC04 | Default | no `modelScope` | notices as AC03.TC01 | the request carries both notices |
| Q-NE-11.AC04.TC02 | AC04 | Invalid value | `modelScope` `alle` | `fetcher.php check` | refused; message names `layers.news.settings.modelScope` |
