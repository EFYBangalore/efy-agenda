=== EFY Agenda ===
Contributors: efygroup
Tags: agenda, schedule, conference, event
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.7.4
License: GPLv2 or later

Mobile-first conference schedule for EFY Expos. Sessions and speakers are entered in WP admin and shown with [efy_agenda event="slug" hero="no"].

== Changelog ==

= 1.7.4 =
* New layout="frame" option for [efy_speakers] and [efy_advisors]: square photo in a black frame with an offset outline (red and blue in turn), name and role left-aligned below, as in the Advisors block on the 2027 homepages. The LinkedIn icon sits under the outline's bottom-right corner. The whole card opens the profile. Default layout is unchanged.
* With layout="frame" the heading matches the homepages too: castle icon (blue for advisors, red for speakers) and a large left-aligned title. Names and headings use Space Grotesk and Inter when "Load fonts" is ticked in Settings (as for the schedule); font="theme" keeps the site's fonts.
* Import accepts a file with speakers but no sessions (for example the Advisory Council before the agenda is ready). Such a file never moves sessions to Draft and never blanks the settings of an existing event.

= 1.7.3 =
* Speaker and Advisory Council grids show a short line under the heading: "Tap a speaker to see their profile and where to meet them." and "Tap a name to see their profile." It reads "Click" on computers with a mouse. Change it with hint="..." or hide it with hint="".
* Advisory Council cards open the advisor profile on the schedule page even when they have no session. Their profile no longer shows "0 sessions".

= 1.7.2 =
* Every session card shows its hall, and a "Details" link.
* Track headings carry the colour; session cards under them are plain and indented.
* One-time tip about stars and details, hidden once dismissed or after the first star.

= 1.7.1 =
* On days with more than one track, each track's sessions are listed together, one track after another, instead of mixed by time.

= 1.7.0 =
* Import shows a preview first: it checks the file (missing or wrong dates, times, types, ids, halls, speakers) and lists what will be created, updated or moved to Draft. Nothing changes until you click Import now.
* Files with problems are stopped with a plain list of what to fix, instead of PHP warnings.
* The preview warns when sessions in the file share ids with another event on the site, since importing would move them.

= 1.6.1 =
* Speaker and advisor grids centre a short last row.

= 1.6.0 =
* Clicking a speaker opens a speaker view on the schedule page: profile plus all of their sessions.

= 1.5.4 =
* LinkedIn URL column on the speakers list, editable with Quick Edit.
* Menu renamed to Speakers & Advisors.

= 1.5.3 =
* Subtler LinkedIn button: small grey icon, LinkedIn blue on hover.

= 1.5.2 =
* LinkedIn buttons on the speaker grid too.
* Settings & Import shows ready-to-copy shortcodes for this site and new-site setup steps.

= 1.5.1 =
* LinkedIn button sits in the top-right corner of each card.

= 1.5.0 =
* New [efy_advisors] shortcode and an Advisory Council tick-box on speakers.
* Speaker grid hides LinkedIn by default; section titles use the homepage's green band style.

= 1.4.0 =
* New [efy_speakers] shortcode: speaker grid built from the agenda.

= 1.3.1 =
* Test release to confirm GitHub updates reach every site. No functional changes.

= 1.3.0 =
* Updates now come from GitHub (EFYBangalore/efy-agenda).
* Removed bundled Gujarat data; import an event JSON file instead.

= 1.2.6 =
* Schedule renders inside the Elementor editor preview.
