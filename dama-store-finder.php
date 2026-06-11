<?php
/**
 * Plugin Name:       DAMA Store Finder
 * Plugin URI:        https://example.com/dama-store-finder
 * Description:       A location-based store/retailer finder. Add shop providers (with their location) from the admin dashboard; they appear automatically on a front-end Store Finder page with a Leaflet map, country/region filtering and detail popups. Marker images are configurable from the dashboard. Fully self-contained and scoped so it never affects Elementor or theme styles.
 * Version:           1.0.0
 * Author:            DAMA
 * License:           GPL-2.0-or-later
 * Text Domain:       dama-store-finder
 *
 * The whole front end is rendered by the [dama_store_finder] shortcode, so you can
 * drop it into any Elementor (or Gutenberg) page without touching theme markup.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

define( 'DAMA_SF_VERSION', '1.0.0' );
define( 'DAMA_SF_FILE', __FILE__ );
define( 'DAMA_SF_DIR', plugin_dir_path( __FILE__ ) );
define( 'DAMA_SF_URL', plugin_dir_url( __FILE__ ) );
define( 'DAMA_SF_CPT', 'dama_provider' );          // Custom post type slug.
define( 'DAMA_SF_TAX_COUNTRY', 'dama_country' );    // Country taxonomy slug.
define( 'DAMA_SF_TAX_REGION', 'dama_region' );      // Region taxonomy slug.

require_once DAMA_SF_DIR . 'includes/class-dama-cpt.php';
require_once DAMA_SF_DIR . 'includes/class-dama-meta.php';
require_once DAMA_SF_DIR . 'includes/class-dama-settings.php';
require_once DAMA_SF_DIR . 'includes/class-dama-importer.php';
require_once DAMA_SF_DIR . 'includes/class-dama-shortcode.php';

/**
 * Boot the plugin.
 */
function dama_sf_init() {
	DAMA_SF_CPT_Registrar::instance();
	DAMA_SF_Meta::instance();
	DAMA_SF_Settings::instance();
	DAMA_SF_Importer::instance();
	DAMA_SF_Shortcode::instance();
}
add_action( 'plugins_loaded', 'dama_sf_init' );

/**
 * Activation: register CPT/taxonomies once, then flush rewrite rules so the
 * auto-generated single provider pages get pretty permalinks immediately.
 */
function dama_sf_activate() {
	require_once DAMA_SF_DIR . 'includes/class-dama-cpt.php';
	DAMA_SF_CPT_Registrar::instance()->register_cpt();
	DAMA_SF_CPT_Registrar::instance()->register_taxonomies();
	flush_rewrite_rules();

	// Seed default options.
	if ( false === get_option( 'dama_sf_settings' ) ) {
		add_option(
			'dama_sf_settings',
			array(
				'marker_url'      => '',
				'marker_width'    => 32,
				'marker_height'   => 42,
				'map_tiles'       => 'carto_light',
				'default_lat'     => 51.1657,   // Centre of Germany – matches the demo screenshots.
				'default_lng'     => 10.4515,
				'default_zoom'    => 5,
				'accent_color'    => '#8a1f2b', // DAMA deep red.
				'bg_color'        => '#e9e4dc', // DAMA cream.
			)
		);
	}
}
register_activation_hook( __FILE__, 'dama_sf_activate' );

/**
 * Deactivation: flush rewrite rules.
 */
function dama_sf_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'dama_sf_deactivate' );
