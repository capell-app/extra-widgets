# Extra widgets

<!-- prettier-ignore-start -->

Ten page widgets come in one package, so an editor can try them all before choosing which to use. The package has no settings screen of its own.

For images there is a before and after slider, numbered points on a single picture and a slideshow of up to twenty slides. A playlist of recordings with transcripts and chapters sits beside a YouTube video that loads only when a visitor presses Play. Visitors can watch a countdown to an event or read a chart built from figures you type in. A list of up to twenty places links each one to OpenStreetMap. A poll asks one question and takes one vote per browser, and cards can open a pop-up or side panel.

Every widget has its own fields and limits and needs Layout Builder, where editors add widgets to a page. Install Extra widgets from Capell's package manager and all ten appear under their own names in the widget list.

- **Price and availability:** Check current availability and price on the [Capell Marketplace listing](https://capell.app/marketplace/extensions/extra-widgets).
- **Licence:** Published under MIT in `composer.json`.
- **Requires:** `PHP ^8.4`, `capell-app/admin ^1.0.42`, `capell-app/core ^1.0.92`, `capell-app/frontend ^1.0.79`, `capell-app/layout-builder ^1.0.44`, `laravel/framework ^12.0 || ^13.0`, `lorisleiva/laravel-actions ^2.8`, `spatie/laravel-package-tools ^1.0`.
- **Install:** `composer require capell-app/extra-widgets:@beta`.

## Quick Start

1. Install the package: `composer require capell-app/extra-widgets:@beta`.
2. For site owners and developers adding the ten widgets to a Capell site: Layout Builder is installed. Running `composer require` only downloads the package; the widgets stay inactive until the package is installed in Capell.
3. Open `/admin/extensions`. Install **Extra widgets**, or run `php artisan capell:extension-install capell-app/extra-widgets`.
4. Check the result: All ten widgets appear by name in the Layout Builder widget list. Next: Open a page, click **Layout builder**, **Add widgets**, then choose a widget such as **Slideshow** or **Countdown**.

## For Developers

One package registers all ten widgets, and each widget keeps its own provider, PHP namespace and view namespace.

## Configure

- **Configuration files:** `config/capell-widget-live-poll.php`.

## Limits And Pitfalls

- Install the required Capell packages at the versions in `composer.json`: `capell-app/admin ^1.0.42`, `capell-app/core ^1.0.92`, `capell-app/frontend ^1.0.79`, `capell-app/layout-builder ^1.0.44`.
- Run migrations before opening package resources or public routes.
- Review middleware, throttling, signatures, and public-output safety in `routes/web.php` before exposing routes.
- Keep the host Laravel scheduler running so package-registered schedules can execute: `capell:polls:prune-voters (daily; manifest declared)`.
- Keep public Blade and cached HTML free of authoring markers, model IDs, permissions, signed editor URLs, and lazy database queries.
- Custom write integrations must preserve invalidation for `extra-widgets`, `widget-audio-playlist`, `widget-before-after`, `widget-content-reveal`, `widget-countdown`, `widget-data-chart`, `widget-hotspots`, `widget-live-poll`, `widget-location-map`, `widget-slideshow`, `widget-youtube` cache tags.

## Screens And Workflow

![Part of a public page with the foot of a patterned bar chart, a Chart data line and a corridor photo with two numbered dots](docs/assets/marketplace/listing-extra-widgets-installed.png)

- Extra widgets extension card (marketplace).

## Install Impact

- Required packages: `capell-app/admin`, `capell-app/core`, `capell-app/frontend`, `capell-app/layout-builder`.
- Admin navigation: no admin page or resource contribution is declared.
- Admin/editor extensions: `content-widget: WidgetAudioPlaylistContribution`, `content-widget: WidgetBeforeAfterContribution`, `content-widget: WidgetContentRevealContribution`, `content-widget: WidgetCountdownContribution`, `content-widget: WidgetDataChartContribution`, `content-widget: WidgetHotspotsContribution`, `content-widget: WidgetLivePollContribution`, `content-widget: WidgetLocationMapContribution`, `content-widget: WidgetSlideshowContribution`, `content-widget: WidgetYouTubeContribution`.
- Permissions: no package permission declarations or Shield gates detected; host access rules still apply.
- Public routes: loads `routes/web.php`.
- Database changes: package migrations are declared.
- Config: `config/capell-widget-live-poll.php`.
- Settings: no package settings declared.
- Queues or schedules: scheduled commands `capell:polls:prune-voters (daily; manifest declared)`.
- Cache tags: `extra-widgets`, `widget-audio-playlist`, `widget-before-after`, `widget-content-reveal`, `widget-countdown`, `widget-data-chart`, `widget-hotspots`, `widget-live-poll`, `widget-location-map`, `widget-slideshow`, `widget-youtube`.
- Commands: none declared.

## Troubleshooting

| Symptom | Likely cause | Check | Fix |
| --- | --- | --- | --- |
| Package surface is missing after install | Provider or manifest is not loaded | Confirm `capell.json`, package `composer.json`, and provider registration | Reinstall the package, refresh Composer autoload, and clear host caches |
| Admin screen or command fails on missing table | Package migrations have not run | Check the tables listed in `Data Model` | Run host migrations and rerun the focused package test |
| Route returns unexpected output | Route cache, middleware, or signed URL setup does not match the package route file | Check the route files listed in `Technical Shape` | Clear route cache and verify middleware before exposing public routes |
| Background work does not run | Queue worker or declared schedule is not active | Check the jobs and scheduled commands listed in `Technical Shape` | Start the queue worker or host scheduler, then run the focused command or package test |
| Public output leaks unexpected state | Render data, cache variation, or authoring boundary has regressed | Check public Blade, cache tags, and public-output safety tests | Move data loading out of Blade and rerun the package public-output tests |

## Upgrading

No manual steps between minor versions.

Read [CHANGELOG.md](CHANGELOG.md) before upgrading.

## Next Steps

- [Package docs](docs/README.md)
- [Overview](docs/overview.md)
- Configuration files: [`config/capell-widget-live-poll.php`](config/capell-widget-live-poll.php).
- [Troubleshooting](#troubleshooting)
- [Developer reference](docs/reference.md)
- [Marketplace assets](docs/assets/marketplace/)
- [Capell content language plan](../../docs/CONTENT_LANGUAGE_PLAN.md)
- [Capell documentation design system](../../docs/DESIGN_SYSTEM.md)
- [Capell and package ERD notes](../../docs/erd/capell-and-package-erds.md)
- Related packages: [Layout Builder](../layout-builder/README.md), [Privacy Centre](../privacy-center/README.md).

<!-- prettier-ignore-end -->
