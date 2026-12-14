# Profile: news-tagesschau

| Section | Content |
|---|---|
| Provider | tagesschau.de |
| Endpoint | `GET https://www.tagesschau.de/infoservices/alle-meldungen-100~rss2.xml` |
| Format | RSS 2.0 (the reader also accepts RDF and Atom); German |
| Authentication | none |
| License | rights with the provider; only headline, link and time are shown |
| Attribution | "News: tagesschau.de"; terms "tagesschau.de RSS terms: private, non-commercial use; publication only of content under a CC licence": publication is not allowed except for content explicitly under a CC licence; the feed marks none of its items so (only "ARD-aktuell / tagesschau.de" as rights holder, checked 2026-12-14) |
| Terms of use | to be checked (provider contacted, approval assumed) |
| Update rate | every minute |
| Volume | some dozen entries |
| Quirks | only entries with a topic (weather, conflict, infrastructure) and a valid link are kept (`NewsTopicClassifier`) |
| Code | only `NewsTagesschauFactory`; feed reader, topic classifier and mapper are the news parts of the SDK (`CommonSight\Sdk\News`) |
| History | moved into a plugin on 2026-10-03 (concept: sources as plugins, P5) |
