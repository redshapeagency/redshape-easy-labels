# REDSHAPE Easy Labels

Current release: **1.6.0**

A backend-only WordPress plugin for organizing editorial workflows with colored labels, private notes, quick filters, bulk actions, and dashboard widgets.

Labels and notes are never shown on the public website.

## Features

- Create colored labels with custom text color, borders, border radius, and optional blinking effects.
- Assign multiple labels to posts, pages, and enabled custom post types.
- Display labels inline in the content list, in a dedicated column, or both.
- Add internal notes to content for editorial collaboration.
- Filter content instantly from the list table with draggable quick filters.
- Combine multiple labels with `AND` or `OR` logic.
- Apply or remove labels in bulk from the WordPress content list.
- Configure the default `All` and `No Label` filters.
- Build dashboard widgets using pie, donut, bar, list, or statistics views.
- Click dashboard data to open the corresponding filtered content list.
- Clone and reorder labels and dashboard widgets with drag and drop.
- Control access to the plugin, labels, and notes by WordPress role.
- Export and import the plugin configuration as JSON.
- Includes bundled translations for English, Italian, French, German, Spanish, Russian, Simplified Chinese, Japanese, Korean, and Hindi.

## Requirements

- WordPress 5.0 or later
- PHP 7.0 or later
- A WordPress administrator account for initial configuration

## Installation

1. Download the plugin ZIP or copy this directory into `wp-content/plugins/`.
2. Activate **REDSHAPE Easy Labels** from **Plugins** in WordPress.
3. Open **Tools → Easy Labels**.
4. Enable the content types and roles that should use labels.
5. Create your labels and save the settings.

## Getting started

1. In **Tools → Easy Labels → Labels**, create the labels used by your workflow.
2. In **Post Types**, enable posts, pages, or supported custom post types.
3. Open a content item and assign labels from the Easy Labels meta box.
4. Use the quick-filter bar in the content list to filter by label.
5. Use **Bulk actions** to assign or remove a label on multiple selected items.
6. Optionally create dashboard widgets to monitor label distribution and jump to filtered content.

## Permissions and data

Access to the settings page, labels, and internal notes can be configured independently by role.

The plugin stores its own namespaced post meta and performs backward-compatible data migrations when needed. Uninstall cleanup targets plugin-owned data only.

## Translations

Translation catalogs are included in `languages/`. To regenerate them during development:

```bash
php bin/generate-languages.php
```

## License

GPL-2.0-or-later
