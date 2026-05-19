# SmokyFans Business Widget

SmokyFans Business Widget is a small, SmokyFans-native WordPress plugin that renders crawlable, server-side business listing cards from local WordPress/Directorist data.

Current pass/version: **0.1.2 (Pass 1.2 layout/default cleanup)**.

Shortcode:

```text
[smokyfans_business_widget]
```

## Files

```text
smokyfans-business-widget.php
assets/smokyfans-business-widget.css
README.md
```

A WordPress upload package can be built as `smokyfans-business-widget.zip`. The ZIP should contain one top-level folder named `smokyfans-business-widget` with the same files inside it.

## Default behavior (0.1.2)

- Default card limit: **4** listings.
- Default desktop layout: **2-column grid**.
- Tablet: **2 columns when space allows**.
- Mobile: **1 column**.
- `layout="list"` remains available and renders as list layout.

## Install

1. Upload the plugin folder to `wp-content/plugins/smokyfans-business-widget`, or upload `smokyfans-business-widget.zip` from **Plugins → Add New → Upload Plugin**.
2. Activate **SmokyFans Business Widget** in WordPress.
3. Add the shortcode to an Elementor shortcode widget, WordPress editor block, or page content.

## Shortcode examples

```text
[smokyfans_business_widget]
[smokyfans_business_widget limit="4"]
[smokyfans_business_widget limit="4" columns="2"]
[smokyfans_business_widget limit="2" layout="list"]
```

Notes:
- `columns` is sanitized to safe values only: `1`, `2`, or `3`.
- Invalid or missing `columns` defaults to `2`.

## What the widget renders

Each card can show:

- Business name as a real heading.
- Featured image/logo when the listing has a featured image.
- Custom tagline when a supported tagline meta value exists.
- Category and location text when Directorist taxonomies are available.
- Short excerpt/description from the local listing.
- **View Listing** button using the local listing permalink from WordPress.
- **Visit Website** button only when a valid website URL exists in listing meta.

## Staging test checklist

- Plugin activates.
- `/es/` renders.
- 4 cards show by default.
- Desktop shows 2 columns.
- Mobile shows 1 column.
- View Listing opens Directorist listing.
- Visit Website opens external website if available.
- `limit`/`layout`/`columns` shortcode attributes work.

## Safety and scope reminders

The plugin:
- Uses local WordPress/Directorist data.
- Keeps View Listing separate from Visit Website.
- Preserves URL normalization/validation.
- Preserves tagline support.
- Keeps remote config disabled/deferred by default unless trusted hosts are explicitly allow-listed.
- Uses SEO-friendly server-side HTML.
- Uses scoped `.sfbw-` CSS.
- Does not scrape public pages.
- Does not hardcode functional `/ad/...` listing URLs.

## Build plugin ZIP

Local build:

```bash
bash scripts/build-plugin-zip.sh
```

GitHub Actions build/download:

1. Go to **Actions**.
2. Open **Build Plugin ZIP**.
3. Click **Run workflow**.
4. Download artifact **smokyfans-business-widget-zip**.
