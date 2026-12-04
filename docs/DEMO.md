# 5-minute demo script

Goal: show the product working on **two real businesses** and prove it never invents facts.

## Before recording

- `php artisan serve`, `php artisan queue:work`, `npm run dev` (or a built app) all running.
- `.env` has `GEMINI_API_KEY` (and `SERPER_API_KEY` if you have it).
- Pick two real, local businesses:
  - **Business A: ambiguous name.** A name that exists in several places (or several branches). Shows disambiguation.
  - **Business B: rich inputs.** An Instagram or Facebook link, a Google Maps link, and a PDF menu/price list or photos. Ideally with two different phone numbers across sources. Shows conflicts, blocked social sites and files.
- Screen recorder, 1080p, mic on. Close unrelated tabs.

## Timeline

| Time | Show | Say |
|---|---|---|
| 0:00 to 0:30 | Home page, then "New site" | "Business owner shares what they have. The app turns it into a website and never invents facts." |
| 0:30 to 1:30 | **Business A.** Enter only name + city, submit. Progress page. | "Several businesses share this name. It found candidates and is asking me which is mine instead of guessing." Pick one. |
| 1:30 to 2:00 | Facts panel | "Every fact shows its source. Only these can appear on the site." |
| 2:00 to 2:30 | Missing-info question on A (e.g. no opening hours). Answer one, skip one. | "If it can't find something it asks. Skipped means it stays off the site." |
| 2:30 to 3:30 | **Business B.** Paste Instagram + Maps link, upload the PDF/photos. | "Instagram blocks scraping, so it asks me to paste the bio rather than guessing." Paste text. Show the conflict question if two phones disagree and choose one. |
| 3:30 to 4:15 | Editor for B | Edit a headline. Click **Regenerate** on About with a tone hint ("shorter"). Toggle Phone preview. Switch the Look. Open "Based on N verified facts". |
| 4:15 to 4:45 | Publish | Choose a slug, publish, open `/s/slug` in a new tab, show it on a phone-size window. |
| 4:45 to 5:00 | Repo | Show README, DECISIONS.md and `.env.example` (no keys). |

## Tips

- Keep the mouse slow and narrate what the app is deciding (identify, verify, ask).
- If generation takes a few seconds, say what is happening ("reading sources, checking facts") instead of cutting.
- If something fails on camera, show the **Try again** button; it is part of the product.
- Upload the video (YouTube unlisted or Drive with link access) and paste the link into the README under "Demo".

## Before you submit

- [ ] Fresh clone works from the README steps.
- [ ] `composer test` passes.
- [ ] No keys in the repo (`git log -p | grep -i api_key` shows nothing real).
- [ ] Repo is public, video link opens without login.
- [ ] Email sent to hr@websites.co.in before the deadline (06 Dec 2026).
