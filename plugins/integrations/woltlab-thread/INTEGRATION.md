# Integration: woltlab-thread

A forum thread for a warning in a WoltLab forum (REQUIREMENTS 13.2), first for previval.org, board 69 "Warnmeldungen DE/AT/CH".

| Section | Content |
|---|---|
| Offers | the action `thread` "Thema im Forum erstellen" on every warning (layer `warnings`, kind `warning`), confirm label "Im Forum posten"; once a thread exists: the link "Zum Thema im Forum" |
| Does | shows title and first post of the thread (X-WT-05 to X-WT-07, X-WT-11, X-WT-12) and, on confirmation, asks the forum package to create it; the forum creates it in the name of the logged-in member. The title is "[<country> WARNSTUFE <LEVEL>] <hazard>: <area>" for a warning (the level in capitals, change 4 to 13) and, for an IT security entry, "[IT-SECURITY] <title>" if it is general or "[<country> IT-SECURITY] <title>" if it concerns one country (X-WT-05, X-WT-11 as of change 3 to 13). The post is a list of labelled fields ("Warnstufe:", "Warnung vor:", "Warnregion:", "Gültig ab:", "Gültig bis:", "Warninhalt:", "Maßnahmenempfehlung:"; for an entry "Warnstufe:", "Betrifft:", "Veröffentlicht:", "Beschreibung:"), a field without content left out, then "Originalquelle:" with the link the source delivers and "Im Lagezentrum ansehen", a link to the start page with country, region, view and a filter that finds the entry (X-WT-14: `…&q=<area or number>`) |
| Sends | to the forum package only: op, board, the forum's own session cookie, the key of the warning (scope, layer, item id; for an IT security entry always `DE` as scope, so that it has one thread for all countries, X-WT-16) and, to create, title and paragraphs. Every call signed with the shared secret |
| Settings | `forumUrl` (the https address of the forum app, ending with `/`), `board` (id of the board), `secret` (at least 32 characters, the same as in the forum package), `cookie` (name of the forum's session cookie, `<cookie prefix>user_session`, e.g. `wsc_user_session`); optional `advisoryBoard` (id of the board for threads of IT security entries: with it the integration offers "Thema im Forum erstellen" on the cards of the view "IT-Security" too, without it not; REQUIREMENTS 13.3, X-WT-10) |
| Needs | the forum package installed in the forum; forum and CommonSight on the same domain (or subdomains with the forum's cookie domain), so the browser sends the forum's session cookie to CommonSight. No auth provider: who acts is the forum's business (X-06) |
| Code | `WoltlabThreadFactory` (description, settings), `WoltlabThread` (state, preview, run), `ThreadWriter` and `Wording` (title and post, own German texts), `ForumClient` (signed call), `ForumAnswer` |

## The two parts

```text
plugins/integrations/woltlab-thread/
├─ plugin.php, backend/, messages/, tests/   the CommonSight side: runs in CommonSight, part of its release
├─ forum-package/                            the forum side: a WoltLab package, runs in the forum, not in the release
│  ├─ package.xml, option.xml, language/
│  ├─ files/acp/database/                    the table wcf1_commonsight_thread
│  └─ files_wbb/lib/                         action/CommonsightThreadAction, system/commonsight/*
└─ tools/build-forum-package.sh              packs forum-package/ into the archive for the forum
```

Neither part is core code. The core knows only the integration interface (`CommonSight\Sdk\Integration`). `forum-package/` is WoltLab code: CommonSight's autoloader, phpstan, deptrac, php-cs-fixer and the release package leave it out.

## Installation

1. **Build the forum package:** `plugins/integrations/woltlab-thread/tools/build-forum-package.sh` writes `build/woltlab-thread/org.commonsight.woltlab.thread.tar`.
2. **Install it in the forum** (WoltLab Suite 6 with Burning Board): ACP, Pakete, Paket installieren, upload the archive.
3. **Set the secret in the forum:** ACP, Optionen, Allgemein, CommonSight, "Gemeinsames Geheimnis": a random value of at least 32 characters, e.g. `openssl rand -hex 32`.
4. **Activate the integration in CommonSight's `config.php`:**

   ```php
   'integrations' => [
       'woltlab-thread' => ['settings' => [
           'forumUrl' => 'https://previval.org/forum/',
           'board' => 69,
           'secret' => '<the same value as in the forum>',
           'cookie' => 'wsc_user_session',
       ]],
   ],
   ```

5. `fetcher.php check` lists `woltlab-thread` with its action; invalid settings fail the check.

## Protocol between the parts

`POST <forumUrl>index.php?commonsight-thread/`, JSON body, headers `X-CommonSight-Time` (Unix time) and `X-CommonSight-Signature` (HMAC-SHA256 over `<time>\n<body>`, hex). The package refuses a wrong signature or a time more than 5 minutes off (`401`).

| Call | Answer (200) |
|---|---|
| `{"op":"states","board":69,"session":"… or empty","keys":["AT\|warnings\|<id>", …]}` (at most 50 keys, package 1.0.3) | `{"states":{"<key>":{"state":…}, …}}`, each as `state` would answer it; asked once for the cards of a list (X-WT-13) |
| `{"op":"state","board":69,"session":"…","key":"AT\|warnings\|<id>"}` | `{"state":"done","link":"…"}` if the warning has a thread, otherwise `available`, or `unavailable` with reason `session` (no logged-in member) or `permission` |
| `{"op":"create", …, "title":"…","paragraphs":[{"text":"Warnstufe: Gelb","label":"Warnstufe:"}, {"text":"Originalquelle: ","label":"Originalquelle:","link":{"text":"GeoSphere Austria","href":"https://…"}}, …]}`; `label` is the beginning of the text that package 1.0.4 writes in bold (X-WT-15), an older package posts the same text without bold | `done` with the link of the new (or already existing) thread, or `refused` with reason `session`, `permission` or `limit` (10 threads per member and hour, X-WT-09) |

## What the forum package does

- **Who:** it reads the user from the session cookie: the signed WoltLab string, then the session in `wcf1_user_session`. A banned user, a guest or a user without "Themen erstellen" in the board gets `unavailable`. It checks the permission as that user, and again when creating.
- **One thread per warning:** it keeps the key (SHA-256) with the thread in `wcf1_commonsight_thread`. A deleted or trashed thread frees the warning. A MySQL lock per warning makes the second of two simultaneous users get the first one's thread.
- **Creating:** with `ThreadAction` of Burning Board, so counters, notifications and search index stay right. Text and links are escaped: markup from a source shows as written. If the board needs moderation for the user, the thread is created disabled.

## Testing

- **CommonSight side:** `tests/` with the forum package as a fake (doc/testcases/X-WT.testcases.md, the cases marked automated).
- **Forum side:** no test forum, so these are tested by hand on the forum (the cases marked manual). Points to check first, because they rely on WoltLab APIs not tried yet:
  - `CryptoUtil::getValueFromSignedString` for the session cookie
  - `SessionHandler::changeUser($user, true)` for checking permissions as the user
  - `Board::canStartThread()` and `getPermission('canStartThreadWithoutModeration')`
  - the parameters of `ThreadAction::create`
  - that a guest call to `index.php?commonsight-thread/` reaches the controller
