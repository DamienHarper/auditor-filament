---
description: "Overview of auditor-filament, the Filament plugin of auditor: the audit log viewer in a panel, the history of a record on its page and in a slide-over."
id: index
title: Introduction
slug: /
---

# auditor-filament

> **The audit log of your application, in your Filament panel**

[![Latest Stable Version](https://poser.pugx.org/damienharper/auditor-filament/v/stable)](https://packagist.org/packages/damienharper/auditor-filament)
[![auditor-filament CI](https://github.com/DamienHarper/auditor-filament/actions/workflows/ci.yml/badge.svg)](https://github.com/DamienHarper/auditor-filament/actions/workflows/ci.yml)
[![License](https://poser.pugx.org/damienharper/auditor-filament/license)](https://packagist.org/packages/damienharper/auditor-filament)

**auditor-filament** shows the audit log recorded by
[auditor-laravel](https://damienharper.github.io/auditor-docs/auditor-laravel) in a [Filament](https://filamentphp.com)
panel. auditor-laravel does the auditing: which models are audited, who is blamed, how long the entries are kept. This
package only shows the result.

The plugin is listed in the [Filament plugin directory](https://filamentphp.com/plugins/damien-harper-auditor).

## 🔍 What it adds

| Class | What it shows |
|---|---|
| [`AuditorPlugin`](viewer.md) | The whole audit log viewer inside a panel, with an item in its navigation |
| [`HistoryEntry`](history.md#on-the-page-of-a-record) | The history of a record on its page, among the entries of its infolist |
| [`HistoryAction`](history.md#in-a-slide-over) | The history of a record in a slide-over, from the row of a table or the header of a page |

The pages follow the color scheme of the panel, light or dark, and its SPA mode. Actions are told as phrases in the
9 languages of auditor-laravel.

## 🔐 Who sees what

- **The viewer** needs a user signed in to the panel, then the `viewAudit` gate when your application defines it. The
  navigation item is hidden from the users the gate refuses.
- **The histories** need the `view` role of the model, when it has roles. The entry and the action are hidden from the
  users who do not have it.

Both apply the `read_scope` of auditor-laravel. See
[Access Control](https://damienharper.github.io/auditor-docs/auditor-laravel/viewer#-access-control).

## 📋 Requirements

| Version | PHP    | Filament          | Laravel | auditor-laravel |
|---------|--------|-------------------|---------|-----------------|
| 1.x     | >= 8.4 | 5 (>= 5.8)        | 13      | >= 1.3          |

## 🚀 Next

[Install the package](getting-started/installation.md), then choose where the
[viewer](viewer.md) and the [histories](history.md) appear.
