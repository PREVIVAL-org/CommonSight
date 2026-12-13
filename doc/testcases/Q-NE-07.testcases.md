# Test cases for Q-NE-07 (version 1)

| Field | Value |
|---|---|
| Status | Accepted |
| Derived from | Q-NE-07 with Q-NE-05, approved 2026-12-13 (`doc/REQUIREMENTS.md` 3.9) |
| Accepted by | thomas, 2026-12-13 |

Input is a feed entry (title, description); the result is the mapped news item. A *word* is the longest run of letters, digits and hyphens around the keyword, without leading or trailing hyphens. `t` = `title`, `d` = `description`.

| ID | Criterion | Method | Initial state | Input / action | Expected result |
|---|---|---|---|---|---|
| Q-NE-07.AC01.TC01 | AC01 | Normal case | – | title "SpaceX fängt Riesen-Rakete Starship erstmals wieder auf", description "" | category `conflict`; matches `[Riesen-Rakete/t]` |
| Q-NE-07.AC01.TC02 | AC01 | Boundary: word at text start, no hyphen | – | title "Rakete startet in Florida", description "" | matches `[Rakete/t]` |
| Q-NE-07.AC01.TC03 | AC01 | Boundary: trailing hyphen is not part of the word | – | title "Raketen- und Drohnenabwehr verstärkt", description "" | matches `[Raketen/t, Drohnenabwehr/t]` |
| Q-NE-07.AC02.TC01 | AC02 | Normal case: match only in description | – | title "Bahn zieht positive Bilanz zu Alkoholverbot an Bahnhöfen", description "Weniger Angriffe auf Personal" | category `conflict`; matches `[Angriffe/d]` |
| Q-NE-07.AC03.TC01 | AC03 | Normal case: two keywords in one compound | – | title "Drohnenangriff auf Kiew", description "" | matches `[Drohnenangriff/t]` (exactly one entry) |
| Q-NE-07.AC04.TC01 | AC04 | Decision table: weather beats conflict | – | title "Hochwasser im Süden, Angriff abgewehrt", description "" | category `weather`; matches `[Hochwasser/t]` |
| Q-NE-07.AC04.TC02 | AC04 | Decision table: infrastructure beats conflict | – | title "Stromausfall nach Raketenangriff", description "" | category `infrastructure`; matches `[Stromausfall/t]` |
| Q-NE-07.AC05.TC01 | AC05 | Duplicate in title and description, other letter case | – | title "Angriff auf Kiew", description "Der ANGRIFF dauerte die ganze Nacht" | matches `[Angriff/t]` |
| Q-NE-07.AC05.TC02 | AC05 | Duplicate within the title | – | title "Krieg, Krieg und kein Ende", description "" | matches `[Krieg/t]` |
| Q-NE-07.AC06.TC01 | AC06 | Boundary: exactly 5 words | – | title "Krieg: Russland greift Ukraine mit Drohnen und Raketen an", description "" | matches `[Krieg/t, Russland/t, Ukraine/t, Drohnen/t, Raketen/t]` |
| Q-NE-07.AC06.TC02 | AC06 | Boundary: 6 words, sixth in description | – | title as TC01, description "NATO berät über die Lage" | matches as TC01; `NATO` is not listed |
| Q-NE-07.AC07.TC01 | AC07 | Excluded word next to a real match | – | title "Tarifkonflikt bei der Bahn, Angriff auf Schaffner", description "" | category `conflict`; matches `[Angriff/t]` |
| Q-NE-07.AC07.TC02 | AC07 | Excluded word next to a real match | – | title "Kostenexplosion nach Hackerangriff", description "" | category `infrastructure`; matches `[Hackerangriff/t]` |
| Q-NE-07.AC07.TC03 | AC07 | Excluded word next to a real match | – | title "Sturm Graz: Fans nach Angriff verurteilt", description "" | category `conflict`; matches `[Angriff/t]` |
| Q-NE-07.AC08.TC01 | AC08 | Invalid class: field missing | news snapshot with one valid news item | remove `matches` from the item, validate against the contract | validation fails |
| Q-NE-07.AC08.TC02 | AC08 | Invalid class: empty list | as TC01 | set `matches` to `[]`, validate | validation fails |
| Q-NE-07.AC08.TC03 | AC08 | Valid class | as TC01 | `matches` = `[{ "word": "Angriff", "in": "title" }]`, validate | validation passes |
