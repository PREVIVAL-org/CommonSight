# Test cases for Q-NE-08 (version 1)

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | Q-NE-08, approved 2026-12-13 (`doc/REQUIREMENTS.md` 3.9) |
| Accepted by | thomas, 2026-12-13 |

Input is a feed with the given notices (all within 72 hours, valid URL); the model is a fake answering as stated. The result is the news snapshot.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-NE-08.AC01.TC01 | AC01 | Normal case: topic without keyword | model available | notice "Schüsse in Berlin-Neukölln"; model: `conflict`, words "Schüsse" | notice in the snapshot with category `conflict` |
| Q-NE-08.AC01.TC02 | AC01 | Equivalence class: other topic | model available | notice "SRG von Cybervorfall betroffen"; model: `infrastructure`, words "Cybervorfall" | category `infrastructure` |
| Q-NE-08.AC01.TC03 | AC01 | Model beats keyword precedence | model available | notice "Stromausfall nach Raketenangriff in Kiew"; model: `conflict`, words "Raketenangriff" | category `conflict` (keywords would give `infrastructure`) |
| Q-NE-08.AC02.TC01 | AC02 | Normal case: no topic despite keyword | model available | notice "SpaceX fängt Riesen-Rakete Starship erstmals wieder auf"; model: `none` | notice not in the snapshot |
| Q-NE-08.AC03.TC01 | AC03 | Keyword match | no `languageModel` | notice "SpaceX fängt Riesen-Rakete Starship erstmals wieder auf" | category `conflict`, matches `[Riesen-Rakete/title]` |
| Q-NE-08.AC03.TC02 | AC03 | No keyword | no `languageModel` | notice "Schüsse in Berlin-Neukölln" | notice not in the snapshot |
| Q-NE-08.AC04.TC01 | AC04 | Error case: server error | model available; API answers HTTP 500 | notices "SpaceX fängt Riesen-Rakete …" and "Schüsse in Berlin-Neukölln" | SpaceX notice `conflict` by keywords; Schüsse notice not in the snapshot; layer status not `partial`, no issue about the model |
| Q-NE-08.AC04.TC02 | AC04 | Error case: daily limit | model available; limit of F-22 reached | as TC01 | as TC01; no request sent |
| Q-NE-08.AC05.TC01 | AC05 | Answer lacks a notice | model available | notices "Schüsse in Berlin-Neukölln" (1) and "Stromausfall in Graz" (2); model answers only for 1: `conflict`, "Schüsse" | 1 `conflict` (model); 2 `infrastructure`, matches `[Stromausfall/title]` (keywords) |
| Q-NE-08.AC05.TC02 | AC05 | Unknown topic | model available | notices as TC01; model: 1 `conflict` "Schüsse", 2 `sport` "Stromausfall" | 1 `conflict`; 2 `infrastructure` by keywords |
| Q-NE-08.AC05.TC03 | AC05 | Invalid words | model available | notices as TC01; model: 1 `conflict` "Schüsse", 2 `infrastructure` "Blackout" | 1 `conflict`; 2 `infrastructure` with matches `[Stromausfall/title]` (keywords) |
