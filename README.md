# SmokyFans Business Widget

SmokyFans Business Widget is a small, SmokyFans-native WordPress plugin that renders crawlable, server-side business listing cards from local WordPress/Directorist data.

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

## Install

1. Upload the plugin folder to `wp-content/plugins/smokyfans-business-widget`, or upload `smokyfans-business-widget.zip` from **Plugins → Add New → Upload Plugin**.
2. Activate **SmokyFans Business Widget** in WordPress.
3. Add the shortcode to an Elementor shortcode widget, WordPress editor block, or page content.

## Shortcode examples

```text
[smokyfans_business_widget]
[smokyfans_business_widget limit="6"]
[smokyfans_business_widget category="attractions" limit="6"]
[smokyfans_business_widget featured="true" limit="3"]
[smokyfans_business_widget layout="list" limit="5"]
```

## What the widget renders

Each card can show:

- Business name as a real heading.
- Featured image/logo when the listing has a featured image.
- Custom tagline when a supported tagline meta value exists.
- Category and location text when Directorist taxonomies are available.
- Short excerpt/description from the local listing.
- **View Listing** button using the local listing permalink from WordPress.
- **Visit Website** button only when a valid website URL exists in listing meta.

The widget does not harvest public SmokyFans pages and does not copy public page text, images, reviews, or descriptions.

## Directorist assumptions

Defaults are intentionally easy to adjust with WordPress filters:

- Listing post type: `at_biz_dir`
- Category taxonomy: `at_biz_dir-category`
- Location taxonomy: `at_biz_dir-location`

If Directorist is inactive or the listing post type is different, the shortcode shows a calm public fallback. Logged-in admins with `manage_options` also see a diagnostic note.

## Website URL meta keys

The plugin checks these likely local meta keys, in order:

```text
_website
website
atbd_website
atbdp_website
_atbdp_website
```

Bare domains such as `example.com` are normalized to `https://example.com` before validation. Adjust with the `sfbw_website_meta_keys` filter after the exact Directorist setup is confirmed.

## Tagline meta keys

The plugin checks these local tagline meta keys, in order:

```text
sfbw_tagline
tagline
business_tagline
_tagline
```

The plugin never invents, generates, or auto-creates taglines. Adjust with the `sfbw_tagline_meta_keys` filter if needed.

## Plan-tier placeholders

The current SmokyFans annual plan context is preserved only as a future placeholder. This pass does not enforce Free, Standard, or Premium listing rules because the exact local plan meta data has not been confirmed.

Future plan logic should be added only after Keith/AGUL confirms the exact local plan fields. Until then, the widget does not hide or show website links, logos, badges, social links, homepage features, blog shoutouts, or priority placement based on plan.

## Remote-update lane truth

The shortcode is the stable wrapper Keith can place once. Local Directorist listing updates will appear automatically because the shortcode queries local WordPress data on render.

A safe future remote JSON config lane is included but disabled by default. Later, trusted hosts can be allow-listed with filters so remote JSON may adjust display-only settings such as:

- Section title.
- Intro text.
- Button text.
- Website button text.
- Theme class.
- Default limit.
- Remote CSS URL.

The plugin does **not** execute remote server-side code, does **not** blindly run remote JavaScript, does **not** claim true remote code updates, does **not** pull private business data from a remote server, and does **not** harvest public pages.

## Filters for future setup

```php
add_filter( 'sfbw_listing_post_type', fn() => 'at_biz_dir' );
add_filter( 'sfbw_category_taxonomy', fn() => 'at_biz_dir-category' );
add_filter( 'sfbw_location_taxonomy', fn() => 'at_biz_dir-location' );
add_filter( 'sfbw_website_meta_keys', fn( $keys ) => $keys );
add_filter( 'sfbw_tagline_meta_keys', fn( $keys ) => $keys );
add_filter( 'sfbw_query_args', fn( $args ) => $args );
```

Remote config/CSS remains disabled until trusted HTTPS hosts are explicitly allow-listed:

```php
add_filter( 'sfbw_remote_config_url', fn() => 'https://updates.example.com/smokyfans-business-widget.json' );
add_filter( 'sfbw_allowed_remote_config_hosts', fn() => array( 'updates.example.com' ) );
add_filter( 'sfbw_allowed_remote_asset_hosts', fn() => array( 'updates.example.com' ) );
```

## Staging test checklist

1. Activate Directorist and confirm public listings exist.
2. Activate SmokyFans Business Widget.
3. Add `[smokyfans_business_widget limit="6"]` to a staging Advertise page section.
4. Confirm cards render server-side HTML without embedded frames.
5. Confirm **View Listing** opens the Directorist listing permalink.
6. Confirm **Visit Website** appears only for listings with valid website meta.
7. Confirm category filtering with a known category slug.
8. Confirm featured filtering only after the local featured meta key is verified.
9. Confirm grid layout on desktop/tablet/mobile.
10. Confirm list layout with `[smokyfans_business_widget layout="list" limit="5"]`.

## Not included in this pass

- Claim This Business system.
- Payment flows.
- Claim approval.
- Owner dashboard.
- Bulk public-page importer.
- Event calendar.
- AI tagline generator.
- External SaaS/API platform.
- Full schema system.
- Custom Elementor widget.
- Remote server-side code execution.
- Generic resale product architecture.
