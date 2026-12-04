# InstaWeb: AI Builds My Website

A business owner shares what they have (name + city, social links, Google Business listing, PDFs, price lists, photos). InstaWeb reads it, searches the web, uses AI to create a proper website, lets the user **edit**, **regenerate a section**, and **publish to a public URL**. Everything is saved in MySQL.

> **Golden rule: never invent facts. If unsure, ask the user.**

**Stack:** Laravel 13 · MySQL 8 · Blade + Tailwind v4 + Alpine.js · Gemini (free key) · database queue.

## Build status

| Phase | Scope | Status |
|---|---|---|
| 1 | Foundation: Laravel, MySQL schema, models, UI shell | ✅ |
| 2 | Intake: form, uploads, business disambiguation | ⏳ |
| 3 | Extraction: files, links, web search, facts with sources, conflicts | ⏳ |
| 4 | AI generation (structured JSON, facts-only) | ⏳ |
| 5 | Editor, regenerate section, publish | ⏳ |
| 6 | Polish, DECISIONS.md, demo | ⏳ |

## Setup

Requirements: PHP 8.3+, Composer, Node 20+, MySQL 8.

```bash
git clone https://github.com/CodebyJanak/instaweb.git && cd instaweb
cp .env.example .env
# create the database, then set DB_* and GEMINI_API_KEY in .env
mysql -u root -p -e "CREATE DATABASE instaweb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
composer install
php artisan key:generate
php artisan migrate
php artisan storage:link
npm install && npm run build
```

Run (three terminals, or use `npm run dev` for hot reload):

```bash
php artisan serve          # app on http://localhost:8000
php artisan queue:work     # background jobs (extraction + generation)
npm run dev                # optional, Vite dev server
```

## Environment

All secrets live in `.env` (never committed). See `.env.example`.

| Key | Purpose |
|---|---|
| `GEMINI_API_KEY` | Free key from Google AI Studio |
| `GEMINI_MODEL` | Defaults to `gemini-2.5-flash` |
| `SERPER_API_KEY` or `GOOGLE_CSE_KEY` + `GOOGLE_CSE_ID` | Optional web search |

## Data model

`sites` (one per business build) → `sources` (links, files, web pages with status) → `facts` (each claim with its source and status) → `sections` (generated website blocks as JSON) · `questions` (what we need to ask the user).
