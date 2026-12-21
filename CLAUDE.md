# EFY Event Management (WordPress plugin, formerly EFY Agenda)

Conference schedule, speaker grid, Advisory Council and sponsor logo blocks for EFY Group's expo sites (gujarat.efyexpo.com, pune.efyexpo.com and others). Owner: Dilin (SVP, EFY Group). Sessions and speakers are entered in WP admin or imported from a JSON file; the shortcodes render them.

## Releasing: read this first

- Every site checks this repo's `main` branch for updates (Plugin Update Checker, `lib/plugin-update-checker`). Most sites have auto-updates on, so **a push to `main` goes live on every site within about 12 hours.**
- **Never push to `main` without Dilin's explicit OK.** Never push during an event week (for example 3–5 Dec 2026 for Gujarat) unless he asks for that specific change.
- **Always work on a new branch** named `<tool>/<short-description>` (for example `claude/advisor-order` or `codex/search-fix`), push it, and open a pull request with a plain-English summary and what you tested. Never commit directly to `main`; Dilin merges pull requests when he approves them. `main` is protected on GitHub, so direct pushes are refused anyway.
- A release must bump the version in **three** places: the `Version:` header and `EFYA_VER` in `efy-agenda.php`, and `Stable tag:` in `readme.txt`. Add a changelog entry in `readme.txt`. Sites only see an update when the header version is higher.
- The repo is public. **Never commit event data** (speaker bios, phone numbers, emails, real agenda JSON). Only `examples/sample-event.json`, which is fictional.

## Layout

| Path | What it does |
|---|---|
| `efy-agenda.php` | Header, constants, includes, GitHub update checker |
| `includes/types.php` | Post types `efya_session`, `efya_speaker`; taxonomies `efya_event`, `efya_hall`, `efya_track`; session types; event fields (term meta) |
| `includes/admin.php` | Menu, meta boxes, term fields (hall/track colour, hall "show name"), list columns, Quick Edit (LinkedIn), cache busting, How to use page |
| `includes/data.php` | `efya_get_data( $slug )`: builds the event array (cached in a transient keyed by `efya_cache_ver`), `efya_jsonld()` |
| `includes/shortcode.php` | `[efy_agenda]`, asset loading, server-rendered SEO list, JSON-LD in footer, Elementor preview loading |
| `includes/speakers.php` | `[efy_speakers]`, `[efy_advisors]`, shared `efya_people_grid()` |
| `includes/sponsors.php` | Post type `efya_sponsor`, taxonomy `efya_sponsor_section` (style box/grid, logo width, label colour, position, empty text), `[efy_sponsors]`, sponsor import/export helpers |
| `includes/tools.php` | Settings & Import page, JSON import/export, "Shortcodes for this site" help panel |
| `assets/agenda.js` | Schedule app (vanilla JS, no build step). Reads JSON from `script.efya-data` inside each `.efya` root |
| `assets/agenda.css` | Schedule styles, all scoped under `.efya` |
| `assets/speakers.css` | Speaker and advisor grids, scoped under `.efys`; sponsor logos under `.efysp` |
| `examples/sample-event.json` | Fictional event showing the import format |

## Data contract (import/export JSON and the `efya-data` payload)

`event` (name, venue, utcOffset, registerUrl, url = schedule page address, …), `halls[]` (id, name, color, showName), `tracks[]` (id, name, color), `speakers{}` keyed by id (name, designation, company, photo, linkedin, bio, advisory, order), `sessions[]` (id, date `YYYY-MM-DD`, start/end `HH:MM` 24-hour local time, hall, track, type, title, speakers[], moderator, abstract, takeaways one per line, note, price, link, linkLabel). Optional `sponsorSections[]` (id, name, style `box`|`grid`, width px, color, order, emptyText, emptyLabel, emptyLink) and `sponsors[]` (name, section[] of section ids, logo, link, order, status `draft`|`publish` optional). Session `type`: talk, keynote, panel, fireside, workshop, inaugural, break. A break with an empty hall shows in every hall. See `examples/sample-event.json`.

Import matches speakers by name, sponsors by name within the event and sessions by slug within the event, so re-importing updates rather than duplicates. Sessions of the event that are not in the file are moved to Draft, never deleted.

## Behaviour worth knowing

- Multi-track days: each track is its own block (all its sessions, then the next track). Desktop: conference tracks stacked in the left column; halls flagged `showName` (Workshop Hall) in a parallel right column. Phone: conference tracks first, Workshop Hall last.
- Lanes are labelled by track name, except halls flagged `showName`.
- Cards always show the hall (pin icon) and a "Details" link. Under a track heading, cards are drawn plain (grey border) and indented; the heading carries the track colour. In ungrouped views (search, My agenda, speaker view) cards keep a coloured top line.
- A one-time tip about stars shows above the day's list until dismissed or until the first star (localStorage `efya:<event>:hint`).
- URL hashes: `#s-<session-id>` opens a session; `#p-<speaker-id>` opens the speaker view (profile + all their sessions). Speaker cards link to `#p-`.
- Live mode: "Live now / Up next" uses the event's UTC offset. Editors can preview with `?efya_now=2026-12-04T12:05`.
- Themes (Elementor) style `button` and `a:hover` globally. Keep the "Theme guards" block at the end of `agenda.css`, and prefix new rules with `.efya`.
- No rounded corners in the schedule (matches the site's agenda page). The speaker grids use round photos to match the homepage.

## Testing

No build step. Use the throwaway test site in your cloud workspace; Dilin prefers this to installing anything locally.

1. `bin/test-site.sh` builds WordPress (SQLite, no MySQL) at `http://localhost:8099` in about 10 seconds on a fresh workspace, links this repo as the plugin, imports `examples/sample-event.json` as event `sample`, and creates `/schedule/` and `/speakers/`. Login `admin` / `admin`. Edits in the repo show up on refresh. `bin/test-site.sh reset` rebuilds from scratch; `bin/test-site.sh stop` stops the server. Nothing is public.
2. `php -l` every PHP file, and `node -e "new Function(require('fs').readFileSync('assets/agenda.js','utf8'))"` for a JS syntax check.
3. With Playwright (or any headless browser) check `/schedule/` and `/speakers/` at 390 px and 1366 px:
   - open a session, close it, and click something else (a past bug left an invisible overlay blocking clicks);
   - the Track dropdown, search, My agenda stars;
   - a speaker card opens `/schedule/#p-<id>` with all their sessions;
   - a short last row in the speaker grids is centred;
   - no errors in the browser console or `/tmp/efya-test-site/wp-content/debug.log`.
4. Re-import the same file (Settings & Import) and confirm nothing is duplicated.
5. To check something on a live site (for example gujarat.efyexpo.com), ask Dilin first; never change live data without his OK.

## Writing style for UI copy and messages to Dilin

Plain, direct English. No em dashes. Sentence case for labels.
