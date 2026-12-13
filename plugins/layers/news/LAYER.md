# Layer: news

| Section | Content |
|---|---|
| Purpose | Current headlines of public broadcasters, filtered by topic (Q-NE-*). |
| Scopes | global |
| Registry | color `#657488`, icon `newspaper`, on the map: no, region filter: no, list view: none, active by default: no |
| Sources | the source plugins that name the layer `news`; they assign the topics, by the language model of `languageModel` when one is configured (Q-NE-08), otherwise by keywords (Q-NE-04) |
| Settings | `modelScope` (`all` or `keywordMatches`, default `all`): which notices the sources send to the language model (Q-NE-11) |
| Display name and link | per scope in `data/names.json` (curated); composed from the sources where a scope has none |
| Notes | `messages/de.json` (`layer.news.note…`) |
| Code | `NewsLayerFactory` (description), `NewsLayer` (steps and note per scope; no key figures) |
| History | moved from the core into a package on 2026-10-03 (concept: layers as plugins, L2); topics by language model and `modelScope` on 2026-12-13 |
