---
description: "Show the audit history of a record in Filament: HistoryEntry on the page of the record, HistoryAction in a slide-over from a table or a page header."
title: History of a record
---

# History of a record

Who changed this record, what and when: on its page, or in a slide-over. Both need the plugin in the panel, which loads
their styles (`AuditorPlugin::make()`, with `viewer(false)` when the panel does not show the
[viewer](viewer.md#several-panels)).

## On the page of a record

`HistoryEntry` takes its place among the entries of an infolist, or of the form of an edit page:

```php
use DH\AuditorFilament\Infolists\HistoryEntry;

public static function infolist(Schema $schema): Schema
{
    return $schema->components([
        TextEntry::make('title'),
        HistoryEntry::make()->limit(10),
    ]);
}
```

It spans the whole width and has no label, since the history has its own title.

## In a slide-over

`HistoryAction` opens the history from the row of a table or the header of a page:

```php
use DH\AuditorFilament\Actions\HistoryAction;

public static function table(Table $table): Table
{
    return $table
        // …
        ->recordActions([HistoryAction::make()]);
}
```

```php
protected function getHeaderActions(): array
{
    return [HistoryAction::make()];
}
```

It is a Filament action: `label()`, `icon()`, `color()`, `modalWidth()` or `slideOver(false)` change it.

## Options

`HistoryEntry` and `HistoryAction` have the same ones, each a value or a closure:

| Method | Default | Description |
|---|---|---|
| `limit(int\|null)` | page size of the viewer | Actions per page |
| `attached(bool)` | `true` | Whether the actions on the models attached to the record ([audit roots](https://damienharper.github.io/auditor-docs/auditor-laravel/histories)) are included |
| `details(bool\|string)` | `false` | Technical details of the actions: `true`, or the gate ability that sees them |

"Older" and "Newer" change the page of the history in place, without reloading the page nor closing the slide-over.
In an infolist, "Older" may also be opened in a new tab, where a button leads back to the latest actions.

## Who sees it

The entry and the action are hidden when the record has no history to show: a model that is not audited, a record not
saved yet, or a user without the `view` role of the model. `visible()` and `hidden()` add your own condition to that
rule, checked when the page is rendered: to restrict who reads the history of a model, declare its `view` roles, which
each page of the history checks.

The history of a page is read again when it has a new action, such as after a save of the record.

The history links to the viewer when a panel shows it. A user whom the `viewAudit` gate refuses gets a 403 there.
