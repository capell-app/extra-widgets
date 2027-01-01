# Extra widgets reference

<!-- prettier-ignore-start -->

Developer reference for `capell-app/extra-widgets`. Start with the [README](../README.md) for what the extension does and how to install it.

## Package Details

Extra widgets is an **Available** Capell package in the **Capell Essentials** product group. It ships as `capell-app/extra-widgets` and extends these surfaces: admin, frontend, console.

- Status: Available
- Tier: free
- Bundle: foundation
- Composer package: `capell-app/extra-widgets`
- Namespace: `Capell\ExtraWidgets`
- Theme key: not applicable

## Technical Shape

### Service providers

- `Capell\WidgetLivePoll\Providers\MigrationMetadataServiceProvider`
- `Capell\ExtraWidgets\Providers\ExtraWidgetsServiceProvider`
- `Capell\WidgetAudioPlaylist\Providers\WidgetAudioPlaylistServiceProvider`
- `Capell\WidgetBeforeAfter\Providers\WidgetBeforeAfterServiceProvider`
- `Capell\WidgetContentReveal\Providers\WidgetContentRevealServiceProvider`
- `Capell\WidgetCountdown\Providers\WidgetCountdownServiceProvider`
- `Capell\WidgetDataChart\Providers\WidgetDataChartServiceProvider`
- `Capell\WidgetHotspots\Providers\WidgetHotspotsServiceProvider`
- `Capell\WidgetLivePoll\Providers\WidgetLivePollServiceProvider`
- `Capell\WidgetLocationMap\Providers\WidgetLocationMapServiceProvider`
- `Capell\WidgetSlideshow\Providers\WidgetSlideshowServiceProvider`
- `Capell\WidgetYouTube\Providers\WidgetYouTubeServiceProvider`
- `AbstractExtraWidgetServiceProvider`
- `ProvidesExtraWidget`

### Config files

- `packages/extra-widgets/config/capell-widget-live-poll.php`

### Migrations

- `packages/extra-widgets/database/migrations/2026_07_09_000001_create_capell_polls_table.php`
- `packages/extra-widgets/database/migrations/2026_07_09_000002_create_capell_poll_options_table.php`
- `packages/extra-widgets/database/migrations/2026_07_09_000003_create_capell_poll_votes_table.php`
- `packages/extra-widgets/database/migrations/2026_10_04_000001_remove_implicit_timestamp_updates_from_widget_live_poll.php`
- `packages/extra-widgets/database/migrations/2026_12_30_000010_index_the_columns_extra_widgets_looks_up.php`

### Route files

- `packages/extra-widgets/routes/web.php`

### Scheduled commands

- `capell:polls:prune-voters (daily; manifest declared)`

### Manifest contributions

- `asset: Capell\WidgetAudioPlaylist\WidgetAudioPlaylistContribution`
- `asset: Capell\WidgetBeforeAfter\WidgetBeforeAfterContribution`
- `asset: Capell\WidgetContentReveal\WidgetContentRevealContribution`
- `asset: Capell\WidgetCountdown\WidgetCountdownContribution`
- `asset: Capell\WidgetDataChart\WidgetDataChartContribution`
- `asset: Capell\WidgetHotspots\WidgetHotspotsContribution`
- `asset: Capell\WidgetLivePoll\WidgetLivePollContribution`
- `asset: Capell\WidgetLocationMap\WidgetLocationMapContribution`
- `asset: Capell\WidgetSlideshow\WidgetSlideshowContribution`
- `asset: Capell\WidgetYouTube\WidgetYouTubeContribution`
- `content-widget: Capell\WidgetAudioPlaylist\WidgetAudioPlaylistContribution`
- `content-widget: Capell\WidgetBeforeAfter\WidgetBeforeAfterContribution`
- `content-widget: Capell\WidgetContentReveal\WidgetContentRevealContribution`
- `content-widget: Capell\WidgetCountdown\WidgetCountdownContribution`
- `content-widget: Capell\WidgetDataChart\WidgetDataChartContribution`
- `content-widget: Capell\WidgetHotspots\WidgetHotspotsContribution`
- `content-widget: Capell\WidgetLivePoll\WidgetLivePollContribution`
- `content-widget: Capell\WidgetLocationMap\WidgetLocationMapContribution`
- `content-widget: Capell\WidgetSlideshow\WidgetSlideshowContribution`
- `content-widget: Capell\WidgetYouTube\WidgetYouTubeContribution`
- `migration: Capell\WidgetLivePoll\Manifest\WidgetLivePollMigrationsContribution`
- `scheduled-job: Capell\WidgetLivePoll\Manifest\LivePollPruneScheduleContribution`

### Health checks

- `Capell\WidgetAudioPlaylist\Health\WidgetAudioPlaylistHealthCheck`
- `Capell\WidgetBeforeAfter\Health\WidgetBeforeAfterHealthCheck`
- `Capell\WidgetContentReveal\Health\WidgetContentRevealHealthCheck`
- `Capell\WidgetCountdown\Health\WidgetCountdownHealthCheck`
- `Capell\WidgetDataChart\Health\WidgetDataChartHealthCheck`
- `Capell\WidgetHotspots\Health\WidgetHotspotsHealthCheck`
- `Capell\WidgetLivePoll\Health\WidgetLivePollHealthCheck`
- `Capell\WidgetLocationMap\Health\WidgetLocationMapHealthCheck`
- `Capell\WidgetSlideshow\Health\WidgetSlideshowHealthCheck`
- `Capell\WidgetYouTube\Health\WidgetYouTubeHealthCheck`

### Cache tags

- `extra-widgets`
- `widget-audio-playlist`
- `widget-before-after`
- `widget-content-reveal`
- `widget-countdown`
- `widget-data-chart`
- `widget-hotspots`
- `widget-live-poll`
- `widget-location-map`
- `widget-slideshow`
- `widget-youtube`


## Data Model

- Required tables: `capell_polls`, `capell_poll_options`, `capell_poll_votes`.
- Core record references in migrations: `sites via site_id`, `languages via language_id`.
- Migration files: `2026_07_09_000001_create_capell_polls_table.php`, `2026_07_09_000002_create_capell_poll_options_table.php`, `2026_07_09_000003_create_capell_poll_votes_table.php`, `2026_10_04_000001_remove_implicit_timestamp_updates_from_widget_live_poll.php`, `2026_12_30_000010_index_the_columns_extra_widgets_looks_up.php`.
- Migration impact: run host migrations through the package install flow before opening package surfaces.
- Deletion/retention behaviour: migrations declare cascade-on-delete relationships; retention is scheduled through `capell:polls:prune-voters` (daily; declared in the manifest).

<!-- prettier-ignore-end -->
