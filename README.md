# InstaWeb: AI Builds My Website

A business owner shares what they have (name + city, social links, Google Business listing, PDFs, price lists, photos). InstaWeb reads it, searches the web, uses AI to create a proper website, lets the user **edit**, **regenerate a section**, and **publish to a public URL**. Everything is saved in MySQL.

> **Golden rule: never invent facts. If unsure, ask the user.**

**Stack:** Laravel 13 · MySQL 8 · Blade + Tailwind v4 + Alpine.js · Gemini (free key) · database queue.

## Build status

| Phase | Scope | Status |
|---|---|---|
| 1 | Foundation: Laravel, MySQL schema, models, UI shell | ✅ |
| 2 | Intake: form, uploads, link classification, live status page | ✅ |
| 3 | Extraction: files, links, web search, facts with sources, conflicts, questions | ✅ |
| 4 | AI generation: facts-only copy, guard against invented claims | ✅ |
| 5 | Editor, regenerate section, publish | ⏳ |
| 6 | Polish, DECISIONS.md, demo | ⏳ |

## How it avoids inventing facts

1. **Facts with evidence.** The AI extracts facts from each source and must quote the exact text it used. For web/pasted/CSV text, the quote (and any phone/email) is checked against the source; unverifiable facts are dropped.
2. **Ask, don't guess.** Two phone numbers, two addresses, several businesses with the same name, a social site that blocks reading, or a missing essential all become a question for the user.
3. **Code builds the exact parts.** Contact details, prices, reviews, photos and service names are copied from facts by code. The AI only writes prose (hero, about, service descriptions, FAQ) and cites the fact ids it used.
4. **Output guard.** Any number, email or URL in generated prose that is not in the facts triggers one rewrite, then the offending sentence is removed.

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

Tests (pure unit tests, no database needed): `composer test`

## Environment

All secrets live in `.env` (never committed). See `.env.example`.

| Key | Purpose |
|---|---|
| `GEMINI_API_KEY` | Free key from Google AI Studio |
| `GEMINI_MODEL` | Defaults to `gemini-2.5-flash`; change it if that model name is retired |
| `SERPER_API_KEY` | Optional. Real Google Maps listings for telling same-name businesses apart. Without it, Gemini with Google Search grounding is used |

## Data model

`sites` (one per business build) → `sources` (links, files, web pages with status) → `facts` (each claim with its source, evidence and status) → `sections` (generated website blocks as JSON) · `questions` (what we need to ask the user).
