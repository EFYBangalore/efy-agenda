=== EFY Event Management ===
Contributors: efygroup
Tags: agenda, schedule, conference, event
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.8.2
License: GPLv2 or later

Conference schedule, speakers, Advisory Council and sponsor logos for EFY Expos. Entered in WP admin and shown with shortcodes such as [efy_agenda event="slug" hero="no"] and [efy_sponsors event="slug"].

== Changelog ==

= 1.8.2 =
* Stricter checking of links in imported files. Web addresses in the event block get the same check as on the Events screen.
* Import skips a field of the wrong kind (for example a list where one value is expected) instead of stopping halfway.
* Schedule: the initials shown when a speaker photo does not load are drawn in a simpler, safer way. They look the same.
* Sessions list in the admin: the Speakers column only lists speakers.
* No change to how schedules, speakers, advisors or sponsors look.

= 1.8.1 =
* Sponsor imports accept "status": "draft" or "publish" on each sponsor. Draft sponsors are saved hidden, so logos can be loaded ahead of time and published one by one. Without "status", new sponsors are published and existing ones keep their status, as before. The import preview says how many will be saved as Draft.

= 1.8.0 =
* Plugin renamed to "EFY Event Management" (name in the Plugins list and the admin menu). Folder, shortcodes and settings are unchanged, so updates and existing pages keep working.
* New [efy_sponsors event="slug"] block for the "Sponsors & Exhibitors" section of the 2027 homepages. Logos are added under Sponsors & Exhibitors (name, logo, website, event, section, order).
* Sponsor sections (Platinum Sponsor, Registration Partner, Exhibitors, Media Partners, or any new tier) each have a style, a logo width, a label colour and a position. "Box with label" shows each logo in a bordered box with the section name on a coloured label; "Logo grid" shows a heading and equal tiles with a short last row centred. The logo width sets the tier size: for example a 400 px box for Platinum and a 280 px box (30% smaller) for Registration Partner.
* An empty grid section can show a "To be announced" box with a link (for example "Exhibit with us").
* Shortcode options: title="..." adds the homepage heading with the castle icon; section="..." shows only some sections; empty="no" hides the "To be announced" boxes; font="theme".
* Import and export include sponsorSections and sponsors. Sponsors are matched by name within the event, so re-importing updates them. A file with only sponsors leaves sessions alone.
* Test site script: a second run on an existing site no longer stops with an error.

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
