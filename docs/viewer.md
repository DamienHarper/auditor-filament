---
description: "Show the audit log viewer of auditor-laravel inside a Filament panel with AuditorPlugin: path, navigation item, access control, several panels, tenants."
title: Viewer in a panel
---

# Viewer in a panel

`AuditorPlugin` shows the [viewer of auditor-laravel](https://damienharper.github.io/auditor-docs/auditor-laravel/viewer)
inside a panel: overview, stream of a model, history of an object, transactions, revisions and their comparison, export.

```php
use DH\AuditorFilament\AuditorPlugin;
use Filament\Support\Icons\Heroicon;

$panel->plugin(
    AuditorPlugin::make()
        ->path('audit')
        ->navigationLabel('Audit log')
        ->navigationGroup('Administration')
        ->navigationIcon(Heroicon::OutlinedClock)
        ->navigationSort(100)
);
```

## Options

| Method | Default | Description |
|---|---|---|
| `path(string)` | `'audit'` | Path of the viewer under the one of the panel: `/admin/audit` |
| `navigation(bool\|Closure)` | `true` | Whether the navigation has an item for the viewer |
| `navigationLabel(string\|Closure\|null)` | `Audit log`, translated | Label of the item |
| `navigationGroup(string\|UnitEnum\|Closure\|null)` | none | Group of the item |
| `navigationIcon(string\|BackedEnum\|Htmlable\|Closure\|null)` | a clock | Icon of the item |
| `navigationSort(int\|Closure\|null)` | none | Position of the item |
| `viewer(bool)` | `true` | Whether this panel shows the viewer at all |

## What the plugin configures

The plugin sets five options of `auditor.viewer` when the application boots, over the ones of `config/auditor.php`:

| Option | Value |
|---|---|
| `enabled` | `true` |
| `prefix` | the path of the panel, then the one of the plugin |
| `domain` | the domain of the panel, if any |
| `middleware` | the middleware of the panel, its authentication middleware, then yours (without the default `web` and `auth`) |
| `layout` | the layout of the panel (`auditor-filament::layout`) |

The other ones stay yours: `page_size`, `cache`, `activity_graph`, `access_log`, `integrity`. The viewer has one URL, so it is
no longer at `/audit`. The HTTP endpoint of the
[MCP server](https://damienharper.github.io/auditor-docs/auditor-laravel/mcp), when it is on, follows the prefix of the
viewer: `/admin/audit/mcp`.

A panel on a [domain](https://filamentphp.com/docs/5.x/panel-configuration) shows its viewer on that domain only. The
path cannot be empty, nor the one of a page or resource of the panel: the pages of the viewer would take their URLs. A panel without authentication
middleware cannot show the viewer.

## Access control

A user must be signed in to the panel (`canAccessPanel()`), with a verified email address and multi-factor
authentication when the panel requires them. Define the `viewAudit` gate to choose who opens the viewer
among them:

```php
Gate::define('viewAudit', fn (User $user): bool => $user->is_admin);
```

The gate also hides the navigation item, as does an auditor that is disabled. The `view` roles of a model then apply to
its pages. A restriction among your `auditor.viewer.middleware` applies too, but does not hide the item: use
`navigation()` for that.

## Several panels

Only one panel can show the viewer: an exception tells it when the application boots. The plugin of the other panels
turns it off, and keeps the assets that `HistoryEntry` and `HistoryAction` need:

```php
$panel->id('support')->plugin(AuditorPlugin::make()->viewer(false));
```

The links of the histories of these panels lead to the panel that shows the viewer.

A panel with several domains cannot show the viewer, which has one URL.

## Panels with tenants

The viewer does not know the tenants of Filament: it would show the entries of all of them. The plugin refuses to show
it in a panel with tenants, call `viewer(false)` there. The histories work in such a panel, since they are the ones of
a record of the tenant. A
[`read_scope`](https://damienharper.github.io/auditor-docs/auditor-laravel/configuration#read_scope) bounds what any
page reads.

## Appearance

The viewer takes the background, the cards and the color scheme of the panel. Override its
[tokens](https://damienharper.github.io/auditor-docs/auditor-laravel/viewer#-theme) in the theme of the panel, outside
any `@layer` (`--dh-header-height` on `.fi-body`, the others on `:root`), to go further, or publish the views of the package:

```bash
php artisan vendor:publish --tag=auditor-filament-views
```

## Content Security Policy

The package adds one inline `<style>`, which carries the nonce of `Vite::useCspNonce()` as the ones of Filament do, and so does its script.
