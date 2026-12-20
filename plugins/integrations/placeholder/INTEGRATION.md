# Integration: placeholder

| Section | Content |
|---|---|
| Offers | the action `placeholder` ("Aktion") on every warning (layer `warnings`, kind `warning`) and the action `placeholder-advisory` ("Aktion") on every IT security entry (layer `itsecurity`, kind `advisory`), both always available |
| Does | nothing: the preview says "Kein Plugin verfügbar" and that no plugin is set up for this entry, and that there is nothing to carry out; the dialog only offers "Schließen" |
| Sends | nothing to any other system |
| Settings | none: `'integrations' => ['placeholder' => []]` |
| Needs | nothing about the visitor: works for every visitor the start page admits, also without an auth provider |
| Purpose | trying the buttons and the dialog of the integrations before a real integration exists |
| Code | `PlaceholderFactory` (description), `Placeholder` (state, preview) |
