# auditor-filament

[![Latest Stable Version](https://poser.pugx.org/damienharper/auditor-filament/v/stable)](https://packagist.org/packages/damienharper/auditor-filament)
[![Latest Unstable Version](https://poser.pugx.org/damienharper/auditor-filament/v/unstable)](https://packagist.org/packages/damienharper/auditor-filament)
[![auditor-filament CI](https://github.com/DamienHarper/auditor-filament/actions/workflows/ci.yml/badge.svg)](https://github.com/DamienHarper/auditor-filament/actions/workflows/ci.yml)
[![codecov](https://codecov.io/gh/DamienHarper/auditor-filament/branch/main/graph/badge.svg)](https://app.codecov.io/gh/DamienHarper/auditor-filament/branch/main)
[![License](https://poser.pugx.org/damienharper/auditor-filament/license)](https://packagist.org/packages/damienharper/auditor-filament)
[![Total Downloads](https://poser.pugx.org/damienharper/auditor-filament/downloads)](https://packagist.org/packages/damienharper/auditor-filament)

`auditor-filament` is a [Filament](https://filamentphp.com) plugin for
[`auditor-laravel`](https://github.com/DamienHarper/auditor-laravel), which records every change of your Eloquent models
in an audit log. It shows that log in your panel:

- **the whole viewer inside a panel**, with an item in its navigation: activity, history of an object, who did what,
  comparison of two revisions, export;
- **the history of a record on its page**, among the entries of its infolist;
- **the history of a record in a slide-over**, from the row of a table or the header of a page.

It follows the color scheme and the SPA mode of the panel, and the access rules of auditor-laravel.

The plugin is listed in the [Filament plugin directory](https://filamentphp.com/plugins/damien-harper-auditor).

## Quick start

```bash
composer require damienharper/auditor-filament
php artisan auditor:install
php artisan audit:schema:update
```

```php
use DH\AuditorFilament\Actions\HistoryAction;
use DH\AuditorFilament\AuditorPlugin;
use DH\AuditorFilament\Infolists\HistoryEntry;

// the panel: the audit log at /admin/audit
$panel->plugin(AuditorPlugin::make()->navigationGroup('Administration'));

// a resource: the history of the record, on its page and from the table
$schema->components([TextEntry::make('title'), HistoryEntry::make()->limit(10)]);
$table->recordActions([HistoryAction::make()]);
```

The models to audit are marked with `#[Auditable]`: see the
[quick start of auditor-laravel](https://damienharper.github.io/auditor-docs/auditor-laravel/getting-started/quick-start).

## Official Documentation
`auditor-filament` documentation can be found in [docs/](docs/index.md): [installation](docs/getting-started/installation.md),
[viewer in a panel](docs/viewer.md), [history of a record](docs/history.md).

## Version Information
| Version | Status                      | Requirements                                                  |
|:--------|:----------------------------|:--------------------------------------------------------------|
| 1.x     | Active development :rocket: | PHP >= 8.4, Laravel 13, Filament >= 5.8, auditor-laravel >= 1.3    |

Changelog is available in the [releases](https://github.com/DamienHarper/auditor-filament/releases).

## Contributing
`auditor-filament` is an open source project. Contributions made by the community are welcome.
Send us your ideas, code reviews, pull requests and feature requests to help us improve this project.

Do not forget to provide unit tests when contributing to this project: see [CONTRIBUTING.md](CONTRIBUTING.md).

## Security
Please report a vulnerability privately, not in a public issue: see [SECURITY.md](SECURITY.md).

## Credits
- Thanks to [all contributors](https://github.com/DamienHarper/auditor-filament/graphs/contributors)
- Special thanks to [JetBrains](https://www.jetbrains.com/?from=auditor) for their *Licenses for Open Source Development*

## License
`auditor-filament` is free to use and is licensed under the [MIT license](http://www.opensource.org/licenses/mit-license.php)
