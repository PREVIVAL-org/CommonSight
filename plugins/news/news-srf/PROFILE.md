# Profile: news-srf

| Section | Content |
|---|---|
| Provider | SRF News |
| Endpoint | `GET https://www.srf.ch/news/bnf/rss/1646` |
| Format | RSS 2.0 (the reader also accepts RDF and Atom); German |
| Authentication | none |
| License | rights with the provider; only headline, link and time are shown |
| Attribution | "News: SRF News"; terms "SRG SSR terms of use (all rights reserved)": republication, also in parts, needs prior written consent of the SRG (checked 2026-12-14) |
| Terms of use | to be checked (provider contacted, approval assumed) |
| Update rate | every minute |
| Volume | some dozen entries |
| Quirks | only entries with a topic (weather, conflict, infrastructure) and a valid link are kept (`NewsTopicClassifier`) |
| Code | only `NewsSrfFactory`; feed reader, topic classifier and mapper are the news parts of the SDK (`CommonSight\Sdk\News`) |
| History | moved into a plugin on 2026-10-03 (concept: sources as plugins, P5) |
