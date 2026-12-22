---
description: "Install auditor-filament in a Laravel application that has a Filament 5 panel: package, assets, audit tables and plugin."
title: Installation
---

# Installation

You need a Laravel 13 application with a Filament 5.8 (or later 5.x) panel.

## 1. Install the package

```bash
composer require damienharper/auditor-filament
```

It installs [auditor-laravel](https://damienharper.github.io/auditor-docs/auditor-laravel) when your application does
not have it yet.

## 2. Configure auditor-laravel

```bash
php artisan auditor:install   # config/auditor.php, and the assets of the viewer in public/vendor/auditor
```

When your application already uses auditor-laravel, it only updates the assets, which the panel needs in version 1.3 or
later. Skip the rest of this step when your models are audited already.

Mark the models to audit, then create their audit tables:

```php
use DH\Auditor\Attribute\Auditable;

#[Auditable]
class Post extends Model
{
}
```

```bash
php artisan audit:schema:update
```

See [Auditing models](https://damienharper.github.io/auditor-docs/auditor-laravel/configuration/attributes) for the
options.

## 3. Add the plugin to a panel

```php
use DH\AuditorFilament\AuditorPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // …
        ->plugin(AuditorPlugin::make());
}
```

The audit log is at `/admin/audit`, and in the navigation of the panel. When your routes or your configuration are
cached, run `php artisan optimize` again.

## Assets

The pages use the stylesheet and the script of auditor-laravel, in `public/vendor/auditor`. Publish them again each time
you update auditor-laravel:

```bash
php artisan vendor:publish --tag=auditor-assets --force
```

They are also part of the `laravel-assets` tag, which the `post-update-cmd` script of a new Laravel application
publishes on each `composer update`.
