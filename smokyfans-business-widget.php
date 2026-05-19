<?php
/**
 * Plugin Name: SmokyFans Business Widget
 * Plugin URI: https://business.smokyfans.com/
 * Description: Renders SmokyFans-native, Directorist-friendly business listing cards with server-side HTML via the [smokyfans_business_widget] shortcode.
 * Version: 0.1.2
 * Author: SmokyFans / SmokyVerse
 * License: GPL-2.0-or-later
 * Text Domain: smokyfans-business-widget
 * Requires PHP: 8.0
 * Requires at least: 6.0
 *
 * @package SmokyFansBusinessWidget
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'SmokyFans_Business_Widget' ) ) {
	/**
	 * Main plugin class.
	 */
	final class SmokyFans_Business_Widget {
		/**
		 * Shortcode tag Keith can place once and keep stable.
		 */
		private const SHORTCODE = 'smokyfans_business_widget';

		/**
		 * Assumed Directorist listing post type. Filterable for site-specific setups.
		 */
		private const DEFAULT_POST_TYPE = 'at_biz_dir';

		/**
		 * Assumed Directorist category taxonomy. Filterable for site-specific setups.
		 */
		private const DEFAULT_CATEGORY_TAXONOMY = 'at_biz_dir-category';

		/**
		 * Assumed Directorist location taxonomy. Filterable for site-specific setups.
		 */
		private const DEFAULT_LOCATION_TAXONOMY = 'at_biz_dir-location';

		/**
		 * Local fallback config. A future trusted remote JSON endpoint can override safe display text only.
		 *
		 * Do not execute remote server-side code, JavaScript, or private data payloads here.
		 * Configure a trusted endpoint later with the sfbw_remote_config_url filter.
		 * Suggested future JSON keys: section_title, intro_text, view_listing_text,
		 * website_button_text, theme_class, default_limit, remote_css_url.
		 *
		 * @var array<string, mixed>|null
		 */
		private static ?array $display_config = null;

		/**
		 * Register WordPress hooks.
		 */
		public static function init(): void {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
			add_shortcode( self::SHORTCODE, array( __CLASS__, 'render_shortcode' ) );
		}

		/**
		 * Register the local CSS asset.
		 */
		public static function register_assets(): void {
			wp_register_style(
				'smokyfans-business-widget',
				plugins_url( 'assets/smokyfans-business-widget.css', __FILE__ ),
				array(),
				'0.1.2'
			);
		}

		/**
		 * Render the shortcode.
		 *
		 * @param array<string, mixed>|string $atts Shortcode attributes.
		 */
		public static function render_shortcode( $atts = array() ): string {
			$atts = shortcode_atts(
				array(
					'limit'    => self::get_display_config_value( 'default_limit', 4 ),
					'category' => '',
					'featured' => 'false',
					'layout'   => 'grid',
					'columns'  => 2,
				),
				is_array( $atts ) ? $atts : array(),
				self::SHORTCODE
			);

			$limit    = self::sanitize_limit( $atts['limit'] ?? 4 );
			$category = sanitize_title( (string) ( $atts['category'] ?? '' ) );
			$featured = filter_var( $atts['featured'] ?? false, FILTER_VALIDATE_BOOLEAN );
			$layout   = self::sanitize_layout( (string) ( $atts['layout'] ?? 'grid' ) );
			$columns  = self::sanitize_columns( $atts['columns'] ?? 2 );

			$post_type = self::get_listing_post_type();
			if ( ! post_type_exists( $post_type ) ) {
				return self::render_missing_directorist_message( $post_type );
			}

			wp_enqueue_style( 'smokyfans-business-widget' );
			self::register_remote_style_if_configured();
			if ( wp_style_is( 'smokyfans-business-widget-remote', 'registered' ) ) {
				wp_enqueue_style( 'smokyfans-business-widget-remote' );
			}

			$query = new WP_Query( self::build_query_args( $post_type, $limit, $category, $featured ) );

			ob_start();
			?>
			<section class="sfbw-widget sfbw-layout-<?php echo esc_attr( $layout ); ?> sfbw-columns-<?php echo esc_attr( $columns ); ?> <?php echo esc_attr( self::get_theme_class() ); ?>" aria-label="<?php esc_attr_e( 'SmokyFans business listings', 'smokyfans-business-widget' ); ?>">
				<?php self::render_section_header(); ?>

				<?php if ( $query->have_posts() ) : ?>
					<div class="sfbw-cards" data-sfbw-layout="<?php echo esc_attr( $layout ); ?>">
						<?php
						while ( $query->have_posts() ) :
							$query->the_post();
							self::render_card( get_the_ID() );
						endwhile;
						?>
					</div>
				<?php else : ?>
					<p class="sfbw-empty"><?php esc_html_e( 'No SmokyFans business listings are available for this widget yet.', 'smokyfans-business-widget' ); ?></p>
				<?php endif; ?>
			</section>
			<?php
			wp_reset_postdata();

			return trim( (string) ob_get_clean() );
		}

		/**
		 * Build safe listing query args.
		 *
		 * @return array<string, mixed>
		 */
		private static function build_query_args( string $post_type, int $limit, string $category, bool $featured ): array {
			$args = array(
				'post_type'           => $post_type,
				'post_status'         => 'publish',
				'posts_per_page'      => $limit,
				'orderby'             => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			);

			$category_taxonomy = self::get_category_taxonomy();
			if ( '' !== $category && taxonomy_exists( $category_taxonomy ) ) {
				$args['tax_query'] = array(
					array(
						'taxonomy' => $category_taxonomy,
						'field'    => 'slug',
						'terms'    => $category,
					),
				);
			}

			if ( $featured ) {
				$args['meta_query'] = array(
					'relation' => 'OR',
					array(
						'key'     => '_featured',
						'value'   => array( '1', 'true', 'yes', 'on' ),
						'compare' => 'IN',
					),
					array(
						'key'     => 'featured',
						'value'   => array( '1', 'true', 'yes', 'on' ),
						'compare' => 'IN',
					),
					array(
						'key'     => '_atbdp_featured',
						'value'   => array( '1', 'true', 'yes', 'on' ),
						'compare' => 'IN',
					),
				);
			}

			/**
			 * Future Free/Standard/Premium plan-tier logic belongs here after the exact
			 * local plan meta keys are confirmed. This pass intentionally does not hide
			 * logos, website links, social links, badges, or priority placement by plan.
			 */
			return apply_filters( 'sfbw_query_args', $args, $limit, $category, $featured );
		}

		/**
		 * Render a single listing card.
		 */
		private static function render_card( int $post_id ): void {
			$title       = get_the_title( $post_id );
			$permalink   = get_permalink( $post_id );
			$tagline     = self::get_first_meta_value( $post_id, self::get_tagline_meta_keys() );
			$website_url = self::get_website_url( $post_id );
			$terms_text  = self::get_terms_summary( $post_id );
			$excerpt     = self::get_listing_excerpt( $post_id );
			?>
			<article class="sfbw-card">
				<?php if ( has_post_thumbnail( $post_id ) ) : ?>
					<a class="sfbw-card__media" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'View %s listing', 'smokyfans-business-widget' ), $title ) ); ?>">
						<?php echo get_the_post_thumbnail( $post_id, 'medium_large', array( 'class' => 'sfbw-card__image' ) ); ?>
					</a>
				<?php endif; ?>

				<div class="sfbw-card__body">
					<h3 class="sfbw-card__title">
						<a class="sfbw-card__title-link" href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
					</h3>

					<?php if ( '' !== $tagline ) : ?>
						<p class="sfbw-card__tagline"><?php echo esc_html( $tagline ); ?></p>
					<?php endif; ?>

					<?php if ( '' !== $terms_text ) : ?>
						<p class="sfbw-card__meta"><?php echo esc_html( $terms_text ); ?></p>
					<?php endif; ?>

					<?php if ( '' !== $excerpt ) : ?>
						<p class="sfbw-card__excerpt"><?php echo esc_html( $excerpt ); ?></p>
					<?php endif; ?>

					<div class="sfbw-card__actions">
						<a class="sfbw-button sfbw-button--primary" href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( (string) self::get_display_config_value( 'view_listing_text', __( 'View Listing', 'smokyfans-business-widget' ) ) ); ?></a>
						<?php if ( '' !== $website_url ) : ?>
							<a class="sfbw-button sfbw-button--secondary" href="<?php echo esc_url( $website_url ); ?>" target="_blank" rel="noopener noreferrer nofollow"><?php echo esc_html( (string) self::get_display_config_value( 'website_button_text', __( 'Visit Website', 'smokyfans-business-widget' ) ) ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			</article>
			<?php
		}

		/**
		 * Render optional section heading and intro text.
		 */
		private static function render_section_header(): void {
			$section_title = (string) self::get_display_config_value( 'section_title', '' );
			$intro_text    = (string) self::get_display_config_value( 'intro_text', '' );

			if ( '' === $section_title && '' === $intro_text ) {
				return;
			}
			?>
			<div class="sfbw-header">
				<?php if ( '' !== $section_title ) : ?>
					<h2 class="sfbw-header__title"><?php echo esc_html( $section_title ); ?></h2>
				<?php endif; ?>

				<?php if ( '' !== $intro_text ) : ?>
					<p class="sfbw-header__intro"><?php echo esc_html( $intro_text ); ?></p>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Return display config, optionally merged with a future trusted remote JSON config.
		 *
		 * @return array<string, mixed>
		 */
		private static function get_display_config(): array {
			if ( null !== self::$display_config ) {
				return self::$display_config;
			}

			$config = array(
				'section_title'       => '',
				'intro_text'          => '',
				'view_listing_text'   => __( 'View Listing', 'smokyfans-business-widget' ),
				'website_button_text' => __( 'Visit Website', 'smokyfans-business-widget' ),
				'theme_class'         => '',
				'default_limit'       => 4,
				'remote_css_url'      => '',
			);

			$remote_config_url = apply_filters( 'sfbw_remote_config_url', '' );
			if ( is_string( $remote_config_url ) && '' !== $remote_config_url ) {
				$remote_config_url = self::normalize_url( $remote_config_url );
				if ( self::is_allowed_remote_config_url( $remote_config_url ) ) {
					$remote_config = self::get_cached_remote_config( $remote_config_url );
					if ( ! empty( $remote_config ) ) {
						$config = array_merge( $config, $remote_config );
					}
				}
			}

			self::$display_config = apply_filters( 'sfbw_display_config', $config );
			return self::$display_config;
		}

		/**
		 * Get one config value.
		 *
		 * @param mixed $default Fallback value.
		 * @return mixed
		 */
		private static function get_display_config_value( string $key, $default ) {
			$config = self::get_display_config();
			return array_key_exists( $key, $config ) ? $config[ $key ] : $default;
		}

		/**
		 * Register optional remote CSS only while the shortcode is rendering.
		 */
		private static function register_remote_style_if_configured(): void {
			$remote_css_url = self::get_display_config_value( 'remote_css_url', '' );
			if ( ! is_string( $remote_css_url ) || '' === $remote_css_url ) {
				return;
			}

			$remote_css_url = self::normalize_url( $remote_css_url );
			if ( self::is_allowed_remote_asset_url( $remote_css_url ) ) {
				wp_register_style( 'smokyfans-business-widget-remote', esc_url_raw( $remote_css_url ), array( 'smokyfans-business-widget' ), null );
			}
		}

		/**
		 * Fetch and cache sanitized remote display config for 15 minutes.
		 *
		 * @return array<string, mixed>
		 */
		private static function get_cached_remote_config( string $remote_config_url ): array {
			$transient_key = 'sfbw_remote_config_' . md5( $remote_config_url );
			$cached        = get_transient( $transient_key );

			if ( is_array( $cached ) ) {
				return $cached;
			}

			$remote_config = array();
			$response      = wp_safe_remote_get(
				$remote_config_url,
				array(
					'timeout'     => 3,
					'redirection' => 2,
				)
			);

			if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
				$remote = json_decode( wp_remote_retrieve_body( $response ), true );
				if ( is_array( $remote ) ) {
					$remote_config = self::sanitize_remote_config( $remote );
				}
			}

			set_transient( $transient_key, $remote_config, 15 * MINUTE_IN_SECONDS );

			return $remote_config;
		}

		/**
		 * Sanitize safe remote display-only settings.
		 *
		 * @param array<string, mixed> $remote Remote config.
		 * @return array<string, mixed>
		 */
		private static function sanitize_remote_config( array $remote ): array {
			$allowed = array();

			foreach ( array( 'section_title', 'intro_text', 'view_listing_text', 'website_button_text' ) as $text_key ) {
				if ( isset( $remote[ $text_key ] ) && is_scalar( $remote[ $text_key ] ) ) {
					$allowed[ $text_key ] = sanitize_text_field( (string) $remote[ $text_key ] );
				}
			}

			if ( isset( $remote['theme_class'] ) && is_scalar( $remote['theme_class'] ) ) {
				$allowed['theme_class'] = sanitize_html_class( (string) $remote['theme_class'] );
			}

			if ( isset( $remote['default_limit'] ) ) {
				$allowed['default_limit'] = self::sanitize_limit( $remote['default_limit'] );
			}

			if ( isset( $remote['remote_css_url'] ) && is_scalar( $remote['remote_css_url'] ) ) {
				$remote_css_url = self::normalize_url( (string) $remote['remote_css_url'] );
				if ( self::is_allowed_remote_asset_url( $remote_css_url ) ) {
					$allowed['remote_css_url'] = $remote_css_url;
				}
			}

			return $allowed;
		}

		/**
		 * Validate remote config URL. By default remote updates are disabled until Keith/AGUL allow hosts.
		 */
		private static function is_allowed_remote_config_url( string $url ): bool {
			return self::is_url_allowed_by_hosts( $url, apply_filters( 'sfbw_allowed_remote_config_hosts', array() ) );
		}

		/**
		 * Validate remote CSS URL. By default remote CSS is disabled until Keith/AGUL allow hosts.
		 */
		private static function is_allowed_remote_asset_url( string $url ): bool {
			return self::is_url_allowed_by_hosts( $url, apply_filters( 'sfbw_allowed_remote_asset_hosts', array() ) );
		}

		/**
		 * Shared host allow-list checker.
		 *
		 * @param array<int, string> $allowed_hosts Trusted hostnames.
		 */
		private static function is_url_allowed_by_hosts( string $url, array $allowed_hosts ): bool {
			$parts = wp_parse_url( $url );
			if ( empty( $parts['scheme'] ) || 'https' !== strtolower( (string) $parts['scheme'] ) || empty( $parts['host'] ) ) {
				return false;
			}

			$host          = strtolower( (string) $parts['host'] );
			$allowed_hosts = array_map( 'strtolower', array_filter( array_map( 'strval', $allowed_hosts ) ) );

			return in_array( $host, $allowed_hosts, true );
		}

		/**
		 * Retrieve a listing website URL from likely Directorist/custom-field meta keys.
		 */
		private static function get_website_url( int $post_id ): string {
			$value = self::get_first_meta_value( $post_id, self::get_website_meta_keys() );
			if ( '' === $value ) {
				return '';
			}

			$url = self::normalize_url( $value );
			return wp_http_validate_url( $url ) ? $url : '';
		}

		/**
		 * Normalize bare domains to HTTPS before validation.
		 */
		private static function normalize_url( string $url ): string {
			$url = trim( $url );
			if ( '' === $url ) {
				return '';
			}

			if ( ! preg_match( '#^https?://#i', $url ) ) {
				$url = 'https://' . ltrim( $url, '/' );
			}

			return esc_url_raw( $url, array( 'http', 'https' ) );
		}

		/**
		 * Return first non-empty meta value from a list of keys.
		 *
		 * @param array<int, string> $keys Meta keys.
		 */
		private static function get_first_meta_value( int $post_id, array $keys ): string {
			foreach ( $keys as $key ) {
				$value = get_post_meta( $post_id, $key, true );
				if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
					return sanitize_text_field( (string) $value );
				}
			}

			return '';
		}

		/**
		 * Likely website meta keys; filter after Keith/AGUL confirms the exact Directorist setup.
		 *
		 * @return array<int, string>
		 */
		private static function get_website_meta_keys(): array {
			return apply_filters(
				'sfbw_website_meta_keys',
				array(
					'_website',
					'website',
					'atbd_website',
					'atbdp_website',
					'_atbdp_website',
				)
			);
		}

		/**
		 * Likely tagline meta keys; filter after Keith/AGUL confirms the exact setup.
		 *
		 * @return array<int, string>
		 */
		private static function get_tagline_meta_keys(): array {
			return apply_filters(
				'sfbw_tagline_meta_keys',
				array(
					'sfbw_tagline',
					'tagline',
					'business_tagline',
					'_tagline',
				)
			);
		}

		/**
		 * Get category/location summary text.
		 */
		private static function get_terms_summary( int $post_id ): string {
			$groups = array();

			foreach ( array( self::get_category_taxonomy(), self::get_location_taxonomy() ) as $taxonomy ) {
				if ( ! taxonomy_exists( $taxonomy ) ) {
					continue;
				}

				$terms = get_the_terms( $post_id, $taxonomy );
				if ( is_wp_error( $terms ) || empty( $terms ) ) {
					continue;
				}

				$groups[] = implode( ', ', wp_list_pluck( $terms, 'name' ) );
			}

			return implode( ' • ', array_filter( $groups ) );
		}

		/**
		 * Get a trimmed listing excerpt/description.
		 */
		private static function get_listing_excerpt( int $post_id ): string {
			$excerpt = has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : wp_strip_all_tags( get_post_field( 'post_content', $post_id ) );
			$excerpt = trim( preg_replace( '/\s+/', ' ', (string) $excerpt ) );

			return '' === $excerpt ? '' : wp_trim_words( $excerpt, 28, '…' );
		}

		/**
		 * Render calm missing-post-type fallback.
		 */
		private static function render_missing_directorist_message( string $post_type ): string {
			$message = '<div class="sfbw-widget sfbw-widget--notice"><p class="sfbw-empty">' . esc_html__( 'SmokyFans business listings are not available right now.', 'smokyfans-business-widget' ) . '</p>';

			if ( current_user_can( 'manage_options' ) ) {
				$message .= '<p class="sfbw-admin-note">' . esc_html( sprintf( __( 'Admin note: expected listing post type "%s" was not found. Confirm Directorist is active or adjust the sfbw_listing_post_type filter.', 'smokyfans-business-widget' ), $post_type ) ) . '</p>';
			}

			$message .= '</div>';
			return $message;
		}

		/**
		 * Sanitize limit with guardrails.
		 *
		 * @param mixed $limit Requested limit.
		 */
		private static function sanitize_limit( $limit ): int {
			$limit = absint( $limit );
			if ( 0 === $limit ) {
				$limit = 4;
			}

			return min( $limit, 24 );
		}


		/**
		 * Sanitize columns value for grid layouts.
		 *
		 * @param mixed $columns Requested column count.
		 */
		private static function sanitize_columns( $columns ): int {
			$columns = absint( $columns );
			return in_array( $columns, array( 1, 2, 3 ), true ) ? $columns : 2;
		}

		/**
		 * Sanitize layout value.
		 */
		private static function sanitize_layout( string $layout ): string {
			return in_array( $layout, array( 'grid', 'list' ), true ) ? $layout : 'grid';
		}

		/**
		 * Return optional scoped theme class.
		 */
		private static function get_theme_class(): string {
			$theme_class = (string) self::get_display_config_value( 'theme_class', '' );
			return '' === $theme_class ? '' : 'sfbw-theme-' . sanitize_html_class( $theme_class );
		}

		/**
		 * Filterable Directorist post type assumption.
		 */
		private static function get_listing_post_type(): string {
			return sanitize_key( (string) apply_filters( 'sfbw_listing_post_type', self::DEFAULT_POST_TYPE ) );
		}

		/**
		 * Filterable Directorist category taxonomy assumption.
		 */
		private static function get_category_taxonomy(): string {
			return sanitize_key( (string) apply_filters( 'sfbw_category_taxonomy', self::DEFAULT_CATEGORY_TAXONOMY ) );
		}

		/**
		 * Filterable Directorist location taxonomy assumption.
		 */
		private static function get_location_taxonomy(): string {
			return sanitize_key( (string) apply_filters( 'sfbw_location_taxonomy', self::DEFAULT_LOCATION_TAXONOMY ) );
		}
	}
}

SmokyFans_Business_Widget::init();
