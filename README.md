# InstaWeb: AI Builds My Website

A business owner shares what they have: business name and city, social links, a Google Business listing, PDFs, price lists, photos. InstaWeb reads it all, searches the web, uses AI to build a proper website, lets the user **edit**, **regenerate a section** and **publish to a public URL**. Everything is saved in **MySQL**.

> **Golden rule: never invent facts. If unsure, ask the user.**

**Stack:** Laravel 13 · MySQL 8 · Blade + Tailwind v4 + Alpine.js · Gemini (free key) · database queue.

**Demo video (5 min, two real businesses):** _add link here_

Read [DECISIONS.md](DECISIONS.md) for key choices, what was cut and what's next.

## How it works

```
 intake            extraction                    questions              generation          editor + publish
 name/city  ──▶  read files, links, web  ──▶  same-name business?  ──▶  AI writes prose  ──▶  edit, regenerate,
 links      ──▶  facts + exact evidence       two phones? blocked?     code copies exact   live preview,
 files      ──▶  verified against source      missing essentials?      data from facts     publish /s/{slug}
```

| Stage | What happens |
|---|---|
| Intake | Any mix of inputs. Links are classified (social, Google Business, other). Files are stored privately. |
| Extraction | Pages are fetched safely, PDFs/images go straight to Gemini, CSV/TXT are read as text. Each fact is stored with its source and a quote; quotes are checked against the source text. |
| Identify | Business candidates come from Google Maps listings (Serper) or Gemini + Google Search. The user's own links/phone/address pin the right one; otherwise the user picks. |
| Questions | Conflicts, blocked sites and missing phone/address/hours/services become questions. The user answers or skips. |
| Generation | AI writes hero, about, service descriptions and FAQ from verified facts only. Contact, prices, reviews, photos and service names are copied by code. A guard removes unsupported numbers, emails and URLs. |
| Editor | Edit any section, hide it, regenerate it with a tone hint, switch the look (Modern, Warm, Bold), preview on desktop and phone. |
| Publish | Pick a slug, publish to `/s/{slug}`, unpublish any time. Only gallery photos are public. |

## Edge cases from the brief

| Edge case | Handling |
|---|---|
| Several businesses with the same name | Candidates are matched against what the user gave; if still ambiguous, the user picks from a list. |
| Sources disagree (two phone numbers) | The user chooses one, types the right value, or keeps both. Nothing is picked silently. |
| Social sites that block scraping | Marked as blocked, never guessed. The user pastes the bio text, which is then verified and used. |

## Setup

Requirements: PHP 8.3+ (with `mbstring`, `dom`, `curl`, `pdo_mysql`), Composer, Node 20+, MySQL 8.

```bash
git clone https://github.com/CodebyJanak/instaweb.git && cd instaweb
cp .env.example .env

# 1. create the database
mysql -u root -p -e "CREATE DATABASE instaweb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

# 2. edit .env: DB_USERNAME / DB_PASSWORD, and GEMINI_API_KEY

composer install
php artisan key:generate
php artisan migrate
php artisan storage:link
npm install && npm run build
```

Run it (three terminals):

```bash
php artisan serve          # http://localhost:8000
php artisan queue:work     # background jobs: reading sources + writing the site
npm run dev                # optional, hot reload while developing
```

Open http://localhost:8000, press **Build my website**, and make sure `queue:work` is running or nothing will progress.

Tests (pure unit tests, no database): `composer test`

## Environment

All secrets live in `.env`, which is git-ignored. `.env.example` lists every variable.

| Key | Required | Purpose |
|---|---|---|
| `GEMINI_API_KEY` | yes | Free key from https://aistudio.google.com/apikey |
| `GEMINI_MODEL` | no | Defaults to `gemini-2.5-flash`. Change it if that name is retired. |
| `SERPER_API_KEY` | no | Real Google Maps listings (free tier at https://serper.dev). Without it, Gemini with Google Search grounding is used. |
| `DB_*` | yes | MySQL connection |
| `INSTAWEB_MAX_UPLOAD_KB` | no | Max size per uploaded file (default 10240) |
| `INSTAWEB_FETCH_TIMEOUT` | no | Seconds to wait for a link (default 12) |

## Data model (MySQL)

| Table | Purpose |
|---|---|
| `sites` | One build per business: status, chosen business, theme, slug, published time, owner token |
| `sources` | Each link, file, pasted text or web listing, with read status and error |
| `facts` | Each claim with its field, source, exact evidence and status (`auto`, `confirmed`, `conflict`, `rejected`) |
| `questions` | What the app needs from the user (`candidate`, `conflict`, `missing`, `blocked`) and the answer |
| `sections` | Generated website blocks as JSON, with version and "edited by you" flag |
| `jobs`, `failed_jobs` | Queue |

## Project layout

```
app/Services/SitePipeline.php        orchestrates extraction -> identify -> questions
app/Services/Extraction/             FactExtractor (evidence-checked), FactStore, FactReconciler
app/Services/Web/                    PageFetcher (SSRF-safe), WebSearch (Serper / grounded Gemini)
app/Services/Generation/             SiteGenerator, SectionSchemas, Guard
app/Services/                        QuestionAnswerer, SectionEditor, Publisher, SiteRenderer
app/Jobs/                            ProcessSite, GenerateSite
resources/views/public/              the generated website (themes, sections)
resources/views/sites/               intake, progress, editor
tests/Unit/                          Guard, text helpers, link classifier
```

## Security notes

- No API keys in the repo. Uploads are type- and size-checked and stored privately.
- Fetching refuses non-http(s) and private/internal addresses, including after redirects.
- Editor input is stripped of HTML and length-limited; output is escaped by Blade.
- Public site serves only photos that are in its published gallery.

## License

MIT
