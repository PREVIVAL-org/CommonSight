# Language model API: claude

| Section | Content |
|---|---|
| Serves | the Claude models of Anthropic, `languageModel.model` `claude://<model>`, e.g. `claude://claude-haiku-5-5` (F-21) |
| Endpoint | `POST https://api.anthropic.com/v1/messages`, `anthropic-version: 2023-06-01` |
| Request | instruction as `system`, input as the one user message, the schema of the answer as structured output (`output_config.format`, `json_schema`), `thinking` disabled, `max_tokens` from the question |
| Settings | `apiKey` (required): key of the Anthropic Console; sent only in the header `x-api-key`, never logged |
| Answer | the text of the answer as JSON; `stop_reason` `refusal`, `max_tokens` or anything else than `end_turn` is "not available" |
| Data sent | only what the asking plugin puts into the question; for the news (Q-NE-08) title and description of public notices |
| Cost | Claude Haiku 5.5: $0.10 per million input tokens, $0.50 per million output tokens (as of 2026-12) |
| Code | `ClaudeApiFactory` (settings), `ClaudeApi` (request and answer) |
| History | first language model API, 2026-12-13 |
