# DECISIONS

Key choices, what I cut, and what comes next.

## The one rule that shaped everything

**Never invent facts. If unsure, ask the user.**

A website with a wrong phone number or a made-up price is worse than no website, so the design makes invention hard instead of asking the model to behave:

1. **Facts are the only input to writing.** Every source (file, link, pasted text, web listing) is turned into rows in `facts`, each with its source and the exact quote it came from. The writer never sees raw pages.
2. **Quotes are verified.** For text sources (web pages, pasted text, CSV/TXT) a fact is kept only if its quote really appears in the source, and phones/emails must appear in the text. The model cannot launder a guess into a fact.
3. **Disagreement and gaps become questions.** Two phone numbers, two addresses, several businesses with the same name, a social site that blocks reading, a missing phone/address/hours/services: each creates a `question` for the user. Nothing is picked silently and nothing is filled in.
4. **Code builds what must be exact.** Contact details, prices, reviews, photos and service names are copied from facts by code. The AI only writes prose (hero, about, service descriptions, FAQ) and must cite the fact ids it used. About text and FAQ answers with no valid fact id are dropped.
5. **Output guard.** Any number, email or URL in generated prose that is not in the facts triggers one rewrite; if it survives, the sentence is deleted (`Guard.php`).

## Stack choices

| Choice | Why |
|---|---|
| Laravel 13 + MySQL | Required by the brief. Eloquent models map directly to the build pipeline. |
| Blade + Tailwind v4 + Alpine.js (no Livewire/SPA) | Fastest to build and run in a short window, no extra moving parts, one `npm run build`. Alpine covers the interactive bits (live status, repeatable rows, preview toggle). |
| Gemini (free key) via plain REST | Free tier, accepts PDFs and images directly (no PDF parser or OCR dependency), supports JSON-schema output and Google Search grounding. No SDK, so fewer dependencies. Key only in `.env`. |
| Database queue | Extraction and generation take longer than a web request. `php artisan queue:work` is the only extra process. |
| Session-based ownership (`owner_token`) | No login in the brief. Each browser owns the sites it created. Easy to swap for real auth later. |
| One `sections` row per block, content as JSON | Editing, regenerating a single section and rendering are all per-block operations. |

## How the three edge cases are handled

| Edge case | Behaviour |
|---|---|
| **Several businesses with the same name** | Candidates come from Google Maps listings (Serper) or Gemini with Google Search grounding. A candidate is picked automatically only if what the user already gave matches it (website host, phone, or address); a single strong name match is also accepted. Otherwise the user chooses from a list (name, address, category) or says "none of these". |
| **Sources disagree (e.g. two phone numbers)** | Phones are compared by their last 10 digits, emails case-insensitively, text fields by normalized wording. Conflicting facts are marked `conflict` and the user picks one, types the right value, or (phone/email) keeps both. |
| **Social sites that block scraping** | Fetch is polite and safe; a 403/429/login wall or near-empty page is marked `blocked` (never guessed). The user is asked to paste the bio/contact text, which is then extracted like any other source. Google Maps pages are JavaScript-only, so only the place name in the link is used; the listing itself is found by search. |

## Safety details

- Link fetching allows only http(s), resolves the host and refuses private/internal addresses (also on redirects), with timeouts and a size cap.
- Uploads are validated by type and size, stored on the private disk, and only images that are in a published gallery are served publicly.
- Editor input is stripped of HTML, length-limited and shape-checked per section type. The gallery editor can only remove photos, never add arbitrary file ids.
- User-supplied tone hints for regeneration are treated as style-only and cannot add facts.
- No API keys in the repo; `.env` is git-ignored and `.env.example` lists every variable.

## What I cut (on purpose)

- **Login / multi-user accounts.** Browser-session ownership instead.
- **Custom domains, SSL, hosting per site.** Publish means a public URL on this app (`/s/{slug}`).
- **JavaScript-rendered scraping** (headless browser). Blocked pages fall back to asking the user.
- **Excel price lists.** PDF, image, CSV and TXT are supported.
- **AI image generation / stock photos.** Only the owner's own uploaded photos are used.
- **Full version history and undo.** Sections have a `version` counter and an "edited by you" flag that protects edits from being overwritten, but no diff/rollback UI.
- **Rate limiting and abuse protection** beyond input validation (would be required before opening this to the public internet).
- **Multi-language sites.** The copy follows the language of the facts.

## Known limitations (honest list)

- **Service descriptions** are AI prose. The guard catches invented numbers, emails and URLs, but cannot catch every unsupported adjective or claim. Each description is limited to what the cited service fact allows by prompt, not by proof. The owner can edit or clear any description.
- **Evidence checks do not apply to PDFs and images**, because there is no source text to compare against. They still require a quote and go through the same conflict and question flow.
- **Same-name detection quality depends on the search provider.** Serper Google Maps data is the most reliable; the Gemini-grounded fallback depends on what search returns.
- **DNS rebinding** between the safety check and the actual request is not fully closed in the page fetcher.
- The pipeline is idempotent and re-runs after every answer, but a job killed halfway can leave a site on "failed"; the Try again button re-runs it.

## What's next

1. Headless-browser fetch for JavaScript-only sites, behind the same safety checks.
2. Per-section "why is this here" popovers on the public editor (the fact ids are already stored).
3. Excel/Word price-list support and photo captions via vision.
4. Real auth, a per-user site limit, rate limiting and a scheduled cleanup of abandoned drafts.
5. Version history with diff and one-click revert.
6. Custom domains.
