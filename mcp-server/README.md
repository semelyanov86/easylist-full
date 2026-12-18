# EasyList MCP Server

MCP server for [EasyList](https://easylist.sergeyem.ru) — manage jobs, shopping lists, contacts, and more through Claude.

## Quick Start

1. Download `easylist-mcp.cjs` from the [latest release](https://github.com/TODO/releases)
2. Add to your Claude config:

### Claude Desktop

Edit `~/Library/Application Support/Claude/claude_desktop_config.json` (macOS) or `%APPDATA%\Claude\claude_desktop_config.json` (Windows):

```json
{
  "mcpServers": {
    "easylist": {
      "command": "node",
      "args": ["/path/to/easylist-mcp.cjs"],
      "env": {
        "EASYLIST_API_TOKEN": "your-bearer-token-here"
      }
    }
  }
}
```

### Claude Code

Add to `.mcp.json` in your project or `~/.claude.json`:

```json
{
  "mcpServers": {
    "easylist": {
      "command": "node",
      "args": ["/path/to/easylist-mcp.cjs"],
      "env": {
        "EASYLIST_API_TOKEN": "your-bearer-token-here"
      }
    }
  }
}
```

## Environment Variables

| Variable | Required | Default | Description |
|---|---|---|---|
| `EASYLIST_API_TOKEN` | Yes | — | Your EasyList API bearer token |
| `EASYLIST_API_URL` | No | `https://easylist.sergeyem.ru` | API base URL |

## Available Tools (45)

### Auth
- `get-me` — Get current user

### Jobs
- `list-jobs` — List jobs: filters (search, title, company, city, status, category, favorite, dates, skills with `any`/`all` match), sorting (`sort`, e.g. `-salary`, `status`) and pagination
- `create-job` — Create a job; skills by ID (`skill_ids`) or by name (`skills`, missing ones are created)
- `show-job` — Show job details
- `update-job` — Partially update a job (PATCH): only the passed fields change; `skill_ids`/`skills` replace the job's skills
- `delete-job` — Delete a job (soft delete)
- `move-job-status` — Change job status
- `toggle-job-favorite` — Toggle favorite
- `share-job` — Generate public link

### Job Categories
- `list-job-categories` — List all categories with `jobs_count`
- `show-job-category` — Show category
- `list-category-jobs` — List jobs in category (same filters and sorting as `list-jobs`)

### Job Statuses
- `list-job-statuses` — All statuses in the user's order with `jobs_count` (optionally counted within a category)

### Skills
- `list-skills` — Whole skill (tag) directory with `jobs_count`, search and sorting by title
- `create-skill` — Create a skill or return the existing one (case-insensitive)

### Comments & Documents
- `list-job-comments` / `create-job-comment`
- `list-job-documents`

### Contacts
- `list-job-contacts` / `create-job-contact` / `delete-job-contact`

### Tasks & Statistics
- `list-pending-tasks` — Pending tasks
- `get-statistics` — Dashboard statistics

### AI (Premium)
- `analyze-company` — AI company analysis
- `find-contacts` — AI contact search

### Folders
- `list-folders` / `create-folder` / `show-folder` / `update-folder` / `delete-folder`

### Shopping Lists
- `list-shopping-lists` / `create-shopping-list` / `show-shopping-list` / `update-shopping-list` / `delete-shopping-list`
- `list-folder-shopping-lists` / `send-shopping-list-email`

### Shopping Items
- `list-shopping-items` / `create-shopping-item` / `show-shopping-item` / `update-shopping-item` / `delete-shopping-item`
- `list-shopping-list-items` / `delete-all-items` / `uncross-all-items`

## Requirements

- Node.js >= 18

## Development

```bash
cd mcp-server
npm install
npm test         # Tool → API request tests (node:test)
npm run build    # TypeScript → dist/
npm run bundle   # bundle/easylist-mcp.cjs (stdio) and bundle/easylist-mcp-http.cjs (HTTP, production)
```

## License

MIT
