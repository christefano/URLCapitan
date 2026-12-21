# Installation

## Requirements

- Kanboard 1.2.54 or later (tested up to 1.2.58).
- URL rewriting set up, with `ENABLE_URL_REWRITE` set to `true` in `config.php`.
- Nothing else. *URLCapitan* works with or without other plugins.
- No tables and no database changes.

## Install

1. Copy the `URLCapitan` folder into Kanboard's `plugins/` directory. The folder name is case-sensitive.
2. Reload PHP-FPM if OPcache is on and a changed file doesn't show up. A first install has no old copy, so it loads right away.
3. Open any page and look at a link. It should be short.

There's no settings page.

## Update

Replace the `plugins/URLCapitan` folder with the new one. Reload PHP-FPM if OPcache is on.

## Remove

Delete `plugins/URLCapitan`. There are no tables to drop and no settings to clean up. Links go back to Kanboard's own form on the next page load.

## Conflicts

- Another plugin that replaces Kanboard's `url` helper loses to *URLCapitan*.
- A page that already has a route keeps it. *URLCapitan* skips any page in [docs/ROUTES.md](docs/ROUTES.md) that core or an earlier plugin has covered.
- [URLCleaner](https://github.com/aljawaid/URLCleaner) works alongside it. Install both if you want its aliases and short links with extra parameters.
- If the log says `could not replace the url helper`, links use Kanboard's own builder. Nothing breaks.
