# CMS Pages API

This document describes the public CMS Pages API to be consumed by the Flutter frontend.

Base URL: `/api`

Endpoints

- `GET /pages` — returns a list of published pages.
- `GET /pages/{slug}` — returns a single page with structured `sections`.

Example response for `GET /pages/about`:

```json
{
  "data": {
    "id": 1,
    "title": "About NumoniX",
    "slug": "about",
    "subtitle": "Functional Numeric Harmony (FNH)",
    "hero_image": null,
    "settings": {},
    "sections": [
      {
        "id": 1,
        "type": "intro",
        "order": 1,
        "content": { "paragraphs": ["..."], "bullets": ["..."] }
      }
    ]
  }
}
```

OpenAPI spec is available in `docs/api/openapi.yaml`.

Integration notes for Flutter
- Render sections by `type`:
  - `intro`: show paragraphs and an optional bullet box.
  - `glossary_list`: list of cards with `term` and `definition`.
  - `steps`: numbered cards with `title` and `body`.
  - `complete_glossary`: grouped items with small title + body.

If you need admin APIs for remote editing, request Sanctum-protected endpoints and I will add them.
