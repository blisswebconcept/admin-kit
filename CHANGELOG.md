# Changelog

Admin Kit follows [semantic versioning](https://semver.org/). Until 1.0, a minor version (0.x.0) may change the PHP API; each one says what changed here.

## 0.6.1 (2026-12-30)

- **List drawer:** a box somebody unticks stays unticked when the save is refused. It came back ticked, so saving again after fixing the message turned the setting on. The same for checkbox lists, pickers, ordered lists and repeaters that were emptied.

## 0.6.0 (2026-12-23)

- **Blocks:** `notes` can show a few at a time with pages under them: `'perPage' => 3`. The page is in the URL as `param` (default `notes`); give each paged block on a screen its own.

## 0.5.0 (2026-12-23)

Found while moving VELO Insights onto the kit. A minor release: new options for reports, and fixes. A 0.4 plugin needs no changes.

- **ReportScreen:** a tab can be a ListScreen (`'tabs' => array( 'members' => $kit->list_screen( … ) )`), with everything the list does on its own. Its links, forms, pages and export keep the report's page, tab and `persist` params; its buttons and Export go in the report's head. Its callbacks find the params in `$view['persist']`. A user without the list's capability doesn't see the tab.
- **ReportScreen:** a tab can have URL parameters of its own, `'params' => array( 'coupon' => 'text', 'lesson' => 'int' )` (`key`, `text` or `int`). Its callbacks get them in `$view['params']`; its links, filter form and export carry them.
- **ReportScreen:** a tab's filters are read only when the tab is shown, so options from a callable cost nothing on other admin pages.
- **Blocks:** charts, tables, facts, progress, profiles, timelines and titled notes take `id` (to link to), `foot` (a line under the panel) and `actions_html` (escaped HTML, beside the title). `Chart` and `Timeline` take `actions_html` too.
- **Blocks:** a `table` item's `_state` can be `current` or `quiet`; a `facts` item can have `value_html` (escaped HTML); a `cards` item's `meta` can be a list of lines.
- **Blocks:** `notes` can have a `title`, `description` and `empty`, and each note a `title`.
- **Blocks:** a `profile` can have `pills` and a row of buttons (`actions_html`).
- **Line chart:** `'marker' => array( 'at' => 80, 'label' => 'Unlock point (80%)' )` draws a dashed line at a percentage of the width. The label is in the summary for screen readers.
- **Tables:** numbers stay on one line; `bwc-table__nowrap` does the same for a cell's own HTML, such as a date.
- **SettingsScreen:** a page opened before the settings last changed saves nothing and says so. It posts every group, so it used to undo the newer changes.
- **Cache:** `forget()` clears the entry even when the cache's index has lost it.
- **SettingsScreen:** `danger` can name its `group`; without one the card stays in the last group.

## 0.4.2 (2026-12-23)

- **User picker:** without JavaScript, a list where no name matches an account keeps the saved people and says which names it didn't find. It used to empty the list.

## 0.4.1 (2026-12-23)

Found by moving VELO Core's settings onto the kit. A patch release: fixes only.

- **Screens:** the page keeps a gap on its right side, like the one on its left. It ran to the edge of the window on anything narrower than 1200px.
- **Picker:** the search box and its list are wide enough for page names, and opening the list no longer moves the page under it: the number found is inside the list.
- **Checkbox and radio lists:** `columns` works. The list was as narrow as its longest choice, so it never had room for a second one.
- **Settings:** the "Advanced" fold has the same arrow as the reference tables.
- **Settings:** the first heading in search results no longer touches its card when the group's first section is hidden.
- **Wording:** no middle dots. A picker's result reads "Page: /login/", a log's run "Today, Dec 13", a funnel's step "5 (25%)".

## 0.4.0 (2026-12-13)

Found while checking what VELO Core needs from the kit. A minor release: new options for profile sections; nothing a 0.3 plugin uses changed.

- **Profile sections:** `show` limits a section to some profiles. It's given the ID of the user being edited (`static fn( int $user_id ): bool => user_can( $user_id, 'manage_options' )`), and a profile it leaves out gets no section and can't be saved, from the form or the REST API.
- **Profile sections:** a field's `label`, `description`, `checkbox_label` and `placeholder` can be a closure given the user's ID and whether it's the viewer's own profile, for words like "Notify me" on your own profile and "Notify them" on someone else's. Sub-fields (a pair's, a repeater's) take them too.
- **Profile sections:** after a section saves, the kit fires `{hook}_bwc_user_{id}_saved` with the user's ID and the section's values after and before, for what has to follow a change.

## 0.3.1 (2026-11-29)

A patch release: two fixes, no new options.

- **Scroll bars (bug fix):** the thumb is the colour scheme's accent (`--bwc-color-scrollbar`, `--bwc-color-scrollbar-hover`), not a grey.
- **LogScreen (bug fix):** at the end of the run list the page scrolls on, instead of the wheel stopping there. The list's bar has a lane of its own, so it doesn't run over a run or its highlight.

## 0.3.0 (2026-11-29)

Found by clicking through a real plugin's settings, lists and drawers in a browser. A minor release: new options (`Drawer`'s `unsaved`, `Form`'s `summary_text`, field errors from a drawer's `save`, two strings and four tokens) and fixes; nothing a 0.2 plugin uses was removed.

- **Settings (bug fix):** saving with a mistake in a group that isn't open (or one the search hides, or in a closed Advanced fold) did nothing at all, because the browser can't point at a field it can't show. The group now opens and the browser says what's wrong.
- **Settings:** the save notice also names values that were changed to fit (a number set to its limit), with a link to each, so a change in another group isn't missed: "Settings saved. 1 was changed to fit; see the note by it."
- **Settings (bug fix):** a group shown on its own starts level with the side menu; only groups listed together by a search are spaced apart.
- **Drawer (bug fix):** a failed save showed two notices, one saying "settings". It shows one, in the drawer's words, with a link to each field.
- **Drawer:** the plugin's `save` can name the field its error is about (`new WP_Error( $code, $message, array( 'field' => 'slug' ) )`); the message is shown on that field, like the kit's own checks.
- **Drawer:** closing it (Cancel, ×, Escape, the backdrop) asks first when something typed would be lost, including what a failed save left. `Drawer` takes `unsaved`.
- **Form:** `summary_text` gives the error summary its own words.
- **Fields (bug fix):** a field with a `prefix` shows its mistake with a red border, as other fields do.
- **LogScreen (accessibility):** the run list's pages have their own name ("Newer and older runs"), not the list's.
- **Scroll bars:** every box in the kit that scrolls (wide tables, the drawer, the log's runs, a picker's results) has a thin bar: a quiet thumb in the scheme's text colour on no track (`--bwc-color-scrollbar`, `--bwc-color-scrollbar-hover`).
- **Header bar:** when its tabs don't fit beside the title, they take a row of their own under it (`is-tabs-below`, set by the screen-bar script), instead of scrolling on a desktop screen.
- **Tab rows (bug fix):** a row of tabs that scrolls (the header's on a phone, a panel's) no longer shows a bar over the tabs. The edge with more tabs past it fades out (`--bwc-scroll-fade`), a focused tab scrolls clear of the fade, and a mouse wheel scrolls the row sideways until it ends. Without scripts the bar shows as before.

## 0.2.0 (2026-11-22)

Found while moving a first real plugin onto the kit. A minor release: new options and two fixes; nothing a 0.1 plugin uses was removed, though `ListScreen`'s `before` now prints under the page title.

- **Jobs:** an item can take more than one batch. `work()` puts it in the state's `again` list, and it stays first in line, not counted as done, until a batch finishes it.
- **Jobs:** `lock_seconds()` can be overridden by a job whose batches may take longer than the runner's 60-second lock (a feed page plus a logo download).
- **Settings storage (bug fix):** the sanitize callback remembered its first result for the rest of the request, so a second `update_option()` of the same option in one request (cron, WP-CLI, a plugin saving twice) stored the first value again. Now only WordPress's second pass over the value it just returned (`add_option()` after `update_option()`) gets it back; any other write is sanitized on its own.
- **Notices:** field messages from a save with no user (cron, WP-CLI) are dropped, as `flash()` already did, instead of waiting in a transient shared by every logged-out request.
- **LogScreen:** the filter chips show how many entries each one has; a run can give its notes a heading (`notes_title`); `run_empty` is shown for a run with no entries.
- **ListScreen:**
  - `before` now prints between the page title and the list, not above the title, so tiles and notices sit under the heading they belong to.
  - `note` puts a line under the list (the Panel's note).
  - `sorts` names the orders the sort select offers (`array( 'clicks:desc' => 'Most clicks first' )`); only those are offered.
  - A chip filter's "All" shows a count when the query returns one under the empty value (`counts[field]['']`); an element can have `'tone' => 'danger'`.
  - A checkbox filter with `'hide_empty' => true` isn't offered while its total is 0, unless it's ticked.
  - An export can have columns of its own: `headings( $view )` and `rows( $view )`, whose rows are already cells (clicks per month).
  - A drawer can show the plugin's own notice about the record at its top: `notice( ?array $record )`, escaped HTML.
  - A list is read (fields normalised, defaults worked out) only when it's first shown, and `fields` and a field's `elements` may be callables, so filter options from the database cost nothing on other admin pages.
  - "All" on a chip or segmented filter turns off a default that picks a value ("Active"); a default that hides something ("not old") still stays under "All".
  - `note` may be a callable given the view; `meta` puts a line by the title (string or callable given the view).
  - A list's `layout` can set `min_width` (`medium`, `wide`, or `none` for tables): on narrow screens a wide list scrolls sideways at 900px instead of squeezing its columns. Grouped lists take it too.
  - Codes in table cells stay on one line, and a grouped list's fixed columns cut what doesn't fit at the cell's edge instead of drawing it over the next cell.
  - A list field with `hide_label` keeps its column heading for screen readers only (an actions column), in tables and grouped lists.
- **Buttons:** `title` (shown on hover); `Actions::button()` passes `disabled` and `title` on, so a "Run the check" button can be off while the check runs.
- **Discard (bug fix):** Discard now puts back the fields scripts build too: ordered chips' order and choices, a picker's chips, and a repeater's rows (added ones go, removed ones come back, in their first order). Each restores itself on the form's `reset` event. The save bar also takes its "nothing changed" snapshot once every behaviour has started, so a field whose plain control a script replaced can read as unchanged again, and it ends at "no changes" after Discard.
- **LogScreen:** the run list comes a page at a time (20 runs unless `per_page` says), with Newer and Older under it; the page is `runs_page` in the URL, kept when a run is opened, and the chosen run stays open when paging. `runs( $days, $offset, $limit )` can return `array( 'runs' => …, 'total' => … )` to read one page itself; a plain list still works and the kit takes the page from it. The side column is no taller than the window and scrolls on its own.
- **Header bar:** on wide screens (from 783px, WordPress's desktop admin) the screen's header bar (title, tabs with their badges, actions, version) stays under the admin bar while the page scrolls; once stuck, its top corners go square and a soft shadow shows under it (`--bwc-shadow-stuck`). On narrower screens it scrolls away as before. Its height goes into `--bwc-screen-bar-height` (a small script, `screen-bar`, with a ResizeObserver, so a wrapped bar counts), and `--bwc-sticky-offset` on the screen says where sticky parts stop: the settings side menu, the log's run list and jumps to an element with an id now stop under the bar instead of behind it. Without the script the bar's height is taken as 72px. The drawer (a modal dialog) still covers it.
- **Status dots and pill dots** use the fill colours (`--bwc-color-success-fill`, `--bwc-color-warning-fill`): WordPress 7.1's success text colour is so dark that a "Works" or "Connected" dot read as black.
- **Stack:** its gap is the only space between its children; a paragraph or list inside it drops WordPress's margins.
- **Cards:** a long address or error code wraps inside the card instead of running out of it.
- **Fields:** a text, URL or email field can show a `prefix` inside the box before the value ("example.com/"), read by screen readers as the input's description.

## 0.1.0 (2026-11-20)

The first release.

- **Kit and build:** `Kit::boot()`, one kit per plugin, tokens that follow WordPress's admin colour scheme, the Strings and Assets services, and `bin/bwc-build`, which scopes the kit's CSS and scripts to one plugin.
- **Shell and layout:** header bar, tabs and side menu with badges, page head; stack, row, grid, side-and-main.
- **Content:** tile, pill, status dot, notice, card, panel, empty state, placeholder, status card, callout, key-value list, legend, avatar, features, icons, live region.
- **Controls and data:** buttons, switch, search, chips, segmented control, prefixed input, pagination like WordPress's list tables, copy button; table with sortable headers and bulk select, grouped list, collapsible group, feed, timeline, run list, reference table.
- **Fields and storage:** the field wrapper and registry, 18 field types, dependent fields, validation messages; option, post, term and user meta storage; REST schemas.
- **More fields:** secret (encrypted with sodium, a `wp-config.php` constant wins), searchable post, user and term pickers, ordered chips, the repeater, a radio option with its own field, lists of users.
- **Screens:** SettingsScreen (side menu or tabs, module switches, search, save bar, Discard, leave-page warning, Advanced, delete-data card), ListScreen (view state in the URL, filters, sorting, bulk actions, CSV export of the current view, drawer forms), ReportScreen (tabs of typed blocks, freshness and Refresh), DetailScreen, LogScreen.
- **Services:** Actions, Notices, CSV export (safe from formula injection), Secrets, Cache with refresh, background Jobs with a lock, Stop and "do the failed ones again".
- **Charts:** line and area, stacked and grouped bars, funnel, spark and strip, each with a "Show the numbers" table.
- **Gallery:** a dev-only plugin that shows every part in every state and runs axe over every page.
- **Security:** a review before release (2026-11-20) closed the paths around the kit's own forms. Meta keys follow their form's whole test, and read-only fields and `single_key` can't be changed from outside. Post and term meta are out of the REST API unless a box or set asks, and then only for editors. Settings are held to their screen's capability on `options.php` and REST too. Pickers are searched only by users who may use the form they sit in, with the post type's own capability, and items of non-public post types are only listed for their editors. Secret fields are kept to settings, and links built from the request are encoded.
- **Release review:** every part was reviewed before release, and axe finds nothing on any gallery page or settings group at 320, 768 and 1440px in six colour schemes. The accent is held to 50% lightness at most, so text and buttons stay readable in light schemes such as Sunrise.

**Planned, not in 0.1.0:** the `class` and `attrs` props on every component; the save bar and Advanced fold as components of their own; a multi-select over 12 options turning into the picker; Undo after removing a repeater row and `Repeater::parse_lines()`; warnings for unknown field keys; `number`'s `step` on save and in REST; `single_key` in the REST API; an error summary on term and profile forms.
