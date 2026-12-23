# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project overview

`auditor-filament` (namespace `DH\AuditorFilament`) is the [Filament](https://filamentphp.com) 5 plugin of
[`auditor-laravel`](https://github.com/DamienHarper/auditor-laravel): it shows the viewer of that package in a panel and
the history of a record in its pages. No auditing, storage nor viewer code here: whatever is not about Filament belongs
to auditor-laravel. Default branch `main` (PHP ≥ 8.4, Laravel 13, Filament ^5.8, PHPUnit 12.5 or 13).

`docs/` (with `docs/sidebar.json`) is published to the documentation site (auditor-docs, section `auditor-filament`), read
from the highest `X.Y.Z` tag: `.github/workflows/docs-release.yml` asks auditor-docs to publish on each tag, and
`docs-check.yml` builds the site with the `docs/` of a pull request. Keep `docs/`, `README.md` and
`skills/auditor-filament/SKILL.md` in step with the options of the plugin.

Dependency order: auditor (core) → auditor-eloquent-provider → auditor-laravel → this package. The CI runs
against the released auditor-laravel: a change that needs its default branch requires `^x.y@dev` until the tag.

## Commands

```bash
composer test            # PHPUnit: Testbench with a panel, SQLite in memory
composer agent-test      # silent variant
composer agent-qa        # rector + php-cs-fixer + phpstan (level max)
vendor/bin/phpunit --filter=AuditorPluginTest
```

php-cs-fixer, phpstan and rector live in their own Composer projects under `tools/`: use the `composer` scripts.

In `.github/workflows/`, every action is pinned to a full commit SHA with its version in a comment (`@<sha> # v7.0.1`),
updated by Dependabot after a cooldown of 7 days (security fixes too: GitHub raises no alert for a SHA, update the pin by
hand when one is announced): never a tag nor a branch. The reusable workflow of auditor-docs is pinned the
same way and updated by hand.

## Architecture

| Class | Path | Purpose |
|---|---|---|
| `AuditorPlugin` | `src/AuditorPlugin.php` | Plugin of a panel: options, navigation item (hidden when the `viewAudit` gate refuses), assets in the head of every page (`panels::styles.after` hook) |
| `ViewerConfigurator` | `src/ViewerConfigurator.php` | The `auditor.viewer` options of a viewer shown in a panel: `enabled`, `prefix`, `domain`, `middleware` (the email verification and MFA checks Filament adds to each page included), `layout`; refuses two panels, one with tenants, several domains or no authentication, an empty path; the middleware of the application's options are kept after the ones of the panel |
| `AuditorFilamentServiceProvider` | `src/AuditorFilamentServiceProvider.php` | Applies `ViewerConfigurator` in a `booting()` callback of the provider of Filament, when Filament reads the panels (not sooner: `panel()` may use what the packages booted before set up), then loads the routes of auditor-laravel, which `deferRoutes()` held back; the result is the same when read again from a cached configuration |
| `ViewerPage` | `src/ViewerPage.php` | Stands for the Livewire component the layout of a panel expects of its page (title, render hook scopes, body attributes) |
| `HistoryEntry` | `src/Infolists/HistoryEntry.php` | Entry of an infolist |
| `HistoryAction` | `src/Actions/HistoryAction.php` | Slide-over |
| `History` | `src/Livewire/History.php` | Livewire component of both: `<x-auditor::history>` with a stack of cursors, its "older" link followed in place by the Alpine handler of the view |
| `HasHistoryOptions`, `ReadableHistory`, `Translation` | `src/Support/` | Options of the entry and the action; whether a record has a history the user may read, and the key of its component; texts |
| `Opening` | `src/Support/Opening.php` | Token of an opened modal, kept with the arguments of the mounted action: part of the key of the histories shown in it |

- `resources/views/layout.blade.php` is the `viewer.layout` of auditor-laravel; `assets.blade.php` maps the `--dh-*` tokens
  to the colors of the panel. No compiled CSS: the stylesheet and the script are the ones auditor-laravel publishes in
  `public/vendor/auditor`, so the views must not use a `dh:` class that auditor-laravel does not use.
- `ReadableHistory::key()`: with the same key twice on one page, Livewire renders the second component as an empty
  placeholder; with the same key after a save, it keeps the history as it was.
- The texts are in `lang/{locale}/auditor-filament.php`, in the 9 locales of auditor-laravel (`LanguageFilesTest`).

## Testing conventions

- Every test class: `/** @internal */`, `#[Small]`, `final`, assertions through `$this->assert…()`.
- `tests/TestCase.php` lists the providers in the order of a real application (this package before auditor-laravel and
  Filament). `tests/Fixtures/AdminPanelProvider::$plugin` customizes the plugin of a test, set in a `#[DefineEnvironment]`
  method; the `test.entities` configuration key replaces the audited models.
- The content of a modal is read with `getMountedActionModalHtml()`, not `html()`.
