---
name: auditor-filament
description: Use when showing the audit log or the change history of a record in a Filament 5 panel with damienharper/auditor-filament 1.x, on top of auditor-laravel. Covers install, AuditorPlugin (viewer in the panel, navigation item, access), HistoryEntry in an infolist and HistoryAction in a slide-over.
---

# auditor-filament (audit log in Filament, 1.x)

`damienharper/auditor-filament` (namespace `DH\AuditorFilament`) shows the audit log recorded by
`damienharper/auditor-laravel` in a Filament 5 panel. The auditing itself (models, blame, retention, roles) is
configured in auditor-laravel (`config/auditor.php`, `#[Auditable]`).

Full documentation: https://damienharper.github.io/auditor-docs/auditor-filament

## 1. Install

```bash
composer require damienharper/auditor-filament
php artisan auditor:install        # config/auditor.php and public/vendor/auditor
php artisan audit:schema:update    # audit tables of the #[Auditable] models
```

## 2. Viewer in a panel

```php
use DH\AuditorFilament\AuditorPlugin;

$panel->plugin(AuditorPlugin::make()->path('audit')->navigationGroup('Administration')->navigationSort(100));
```

- The viewer is at `/{panel path}/audit`. The plugin sets `auditor.viewer.enabled`, `prefix`, `domain` and `layout`:
  do not set them in `config/auditor.php`; its `middleware` are added after the ones of the panel. The other viewer
  options stay there.
- Access: signed in to the panel (verified email and MFA when it requires them), then the `viewAudit` gate when it is
  defined, then the `view` roles of each model.
- One panel only shows the viewer; the plugin of the others calls `viewer(false)`. A panel with tenants or
  several domains must call it too.
- Navigation: `navigation(bool|Closure)`, `navigationLabel()`, `navigationGroup()`, `navigationIcon()`,
  `navigationSort()`.

## 3. History of a record

```php
use DH\AuditorFilament\Actions\HistoryAction;
use DH\AuditorFilament\Infolists\HistoryEntry;

$schema->components([TextEntry::make('title'), HistoryEntry::make()->limit(10)]);   // infolist or form
$table->recordActions([HistoryAction::make()]);                                      // slide-over
```

- Options of both: `limit(int)`, `attached(bool)` (models attached through audit roots), `details(bool|string)`
  (`true`, or a gate ability). Closures are accepted.
- The panel needs the plugin (its styles). Both are hidden when the model is not audited or the user lacks its `view`
  role.

## Checks

- Unstyled histories: the assets are not published (`php artisan vendor:publish --tag=auditor-assets --force`) or the
  panel lacks the plugin.
- 404 on `/admin/audit`: cached routes or configuration, run `php artisan optimize` again.
