# URLCapitan

URLCapitan is a [Kanboard](https://github.com/kanboard) plugin that keeps URLs short. Kanboard builds a short URL when its parameters match a route, but add just one extra parameter (a page number, a search term, a [LoveTheme](https://github.com/christefano/LoveTheme)’s view switch) and the URLs fall back to a long one. Both URLs open the same page, but the long one is just harder to read and inconvenient to share.

*URLCapitan* swaps in a URL builder that keeps the short path and puts the extra parameters after it. It turns  `/?controller=BoardViewController&action=show&project_id=3&jv=x` a URL that's nice and short like `/board/3?jv=x`.


## Quick start

1. First set up URL rewriting (see Kanboard doc's for [URL rewriting](https://docs.kanboard.org/v1/admin/url_rewriting/)). Without it, Kanboard only makes long URLs and *URLCapitan* won't do anything.
2. Copy `URLCapitan` into Kanboard's `plugins/` directory.
3. Reload PHP-FPM if OPcache is on and a changed file doesn't show up.
4. Open any page. URLs that used to be long are now short :)

[INSTALL.md](INSTALL.md) covers requirements, updating, removal, and conflicts.


## What URLCapitan does

- **Keeps the short path.** A URL with extra parameters gets the best matching route plus a query string. The route that fits the most parameters takes priority.
- **Leaves short URLs alone.** Every URL Kanboard already makes short stays short.
- **Adds short routes.** Kanboard doesn't have short routes for 21 of its own pages, and *URLCapitan* adds them. It also adds routes for seven settings and calendar pages for the [Wiki](https://github.com/funktechno/kanboard-plugin-wiki), [Gantt](https://github.com/jarbid/kanboard_frappe-Gantt), [Calendar](https://codeberg.org/abu/Calendar), and [board-sort](https://github.com/manne65-hd/kanboard-SortBoardByDates) plugins (if they're installed). The full list is in [docs/ROUTES.md](docs/ROUTES.md).
- **No setup.** There's no settings page, no menu entry, and no database tables.

URLCapitan never lists parameter names. A parameter from a theme or a plugin rides along as `?name=value` without *URLCapitan* knowing about it.


## URLCleaner

[URLCleaner](https://github.com/aljawaid/URLCleaner) is a plugin gives a few other plugins ([BigBoard](https://github.com/mrsuner/kanboard_plugin_bigboard), [Wiki](https://github.com/funktechno/kanboard-plugin-wiki), [Calendar](https://codeberg.org/abu/Calendar), and [MetaMagik](https://github.com/creecros/MetaMagik)) clean URLs like `/my-calendar`. It works together with *URLCapitan*, and neither plugin affects the other, and the plugins' load order doesn't matter.

### What *URLCapitan* fixes in URLCleaner

I tested URLCleaner 3.0.3 on a clean Kanboard 1.2.58, and two things break without *URLCapitan*:

- **Calendar aliases don't open.** URLCleaner adds its URLs in `onStartup`, but Kanboard looks up the requested path before that runs (see `index.php`). With URLCleaner and Calendar 1.5.0 installed, the dashboard linked to `/my-calendar`, and opening it showed the dashboard. `/settings/calendar` did the same. Anyone who clicks a Calendar URL that URLCleaner built lands on the wrong page. With *URLCapitan* added, `/my-calendar` opened the calendar and `/settings/calendar` opened the Calendar settings page.
- **A URL with an extra parameter goes long.** An alias only matches a URL with exact parameters. `/project/4/calendar?search=x` falls back to the long form, and *URLCapitan* keeps the short path.

BigBoard v1.6.0 and Wiki 0.4.1 work fine with URLCleaner, but it doesn't actually do anything with them. Both plugins register every route URLCleaner lists, so URLCleaner skips them. I didn't test MetaMagik URLs since I don't use MetaMagik.

I compared URLCleaner's docs to its code, and I found a couple issues:

- **Show current native Kanboard routes:** The settings page doesn't read Kanboard's routes. It shows a fixed list of about 30 sample URLs with made up IDs (a task 662, a project 37) and hides any URLs that has no route.
- **Automatic light and dark presentation:** The stylesheet doesn't actually have dark mode (no `prefers-color-scheme`) and borrows Kanboard's link color.

URLCleaner v3.0.3 is still worth using, though. I love URLCleaner, and its admin check, option validation, and CSRF check are great. Use it if you also use [BigBoard](https://github.com/mrsuner/kanboard_plugin_bigboard), [Wiki](https://github.com/funktechno/kanboard-plugin-wiki), [Calendar](https://codeberg.org/abu/Calendar), or [MetaMagik](https://github.com/creecros/MetaMagik).


## For plugin developers

Register a route in `initialize()` the normal way and its URLs stay short. [docs/EXTENDING.md](docs/EXTENDING.md) has the rules. You don't need to call *URLCapitan*.


## How URLCapitan replaces the link builder

*URLCapitan* replaces Kanboard's `url` helper (the code every template and plugin uses to build a URL link). Kanboard locks a helper once something uses it, so *URLCapitan* registers its helper as early as possible. If the helper is locked or another plugin replaced it then *URLCapitan* reclaims it after startup. Another plugin that registers its own `url` helper might not work.


## What stays long

- URLs that a plugin or theme builds (in a template or in JavaScript) won't pass through Kanboard's builder.
- Pages with no route stay long. Most of those are pop-up forms and background requests.


## Limitations

- *URLCapitan* only sees routes that exist when a URL is built.
- If two routes fit the same number of parameters, the first one registered takes priority.
- A URL with more than six parameters skips the search and uses Kanboard's long form.


## Compatibility

- Kanboard 1.2.54 or later (tested up to 1.2.58).
- Works alone. It needs no other plugin.


## Support

Report a bug or ask for a route on [GitHub](https://github.com/christefano/URLCapitan/issues).


## License

[GPL v2](LICENSE).
