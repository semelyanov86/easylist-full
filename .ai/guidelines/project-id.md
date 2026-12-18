# Shared Memory Project ID

Project ID: `easylist-full`

- Use `easylist-full` as the shared-memory (MCP knowledge graph) namespace for this repository. It is the Git repository name (`semelyanov86/easylist-full`). Do not use `easylist` (local checkout basename, app/site name) — that would split the project knowledge.
- Root entity: `Project:easylist-full`; components: `<Type>:easylist-full:<Name>`, e.g. `Module:easylist-full:AiProviders`, `Decision:easylist-full:PolzaDefaultProvider`, `Bug:easylist-full:<ShortName>`.
- Prefix every observation with its provenance: `[Code verified <date> @ <commit>]`, `[Documented]`, `[Historical <date>]` or `[Unverified]`.
- Server provisioning belongs to other projects: `web-server` (host vds01, site `easylist`) and `serv-infrastracture` (ask.sergeyem.ru skill server; the standalone `easylist-mcp` it used to host was retired in 2026-12, MCP now lives in this app at `/mcp`). Link to their entities with relations instead of copying their facts.
