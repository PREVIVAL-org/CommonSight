# Profile: news-orf

| Section | Content |
|---|---|
| Provider | ORF.at |
| Endpoint | `GET https://rss.orf.at/news.xml` |
| Format | RSS 2.0 (the reader also accepts RDF and Atom); German |
| Authentication | none |
| License | rights with the provider; only headline, link and time are shown |
| Attribution | "News: ORF.at"; licence "ORF.at Open News: free for non-commercial purposes" (rss.orf.at: the feeds are free for non-commercial purposes; checked 2026-12-14) |
| Terms of use | to be checked (provider contacted, approval assumed) |
| Update rate | every minute |
| Volume | some dozen entries |
| Quirks | only entries with a topic (weather, conflict, infrastructure) and a valid link are kept (`NewsTopicClassifier`) |
| Code | only `NewsOrfFactory`; feed reader, topic classifier and mapper are the news parts of the SDK (`CommonSight\Sdk\News`) |
| History | moved into a plugin on 2026-10-03 (concept: sources as plugins, P5) |
