<?php
/**
 * Registers the "Shop Provider" custom post type plus Country and Region
 * taxonomies. Using a CPT means every provider you add in the dashboard
 * automatically gets its own front-end page and shows up in the store finder.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DAMA_SF_CPT_Registrar {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'register_cpt' ) );
		add_action( 'init', array( $this, 'register_taxonomies' ) );
		// Make the admin list useful.
		add_filter( 'manage_' . DAMA_SF_CPT . '_posts_columns', array( $this, 'admin_columns' ) );
		add_action( 'manage_' . DAMA_SF_CPT . '_posts_custom_column', array( $this, 'admin_column_content' ), 10, 2 );
	}

	/**
	 * The Shop Provider post type.
	 */
	public function register_cpt() {
		$labels = array(
			'name'               => __( 'Shop Providers', 'dama-store-finder' ),
			'singular_name'      => __( 'Shop Provider', 'dama-store-finder' ),
			'menu_name'          => __( 'Store Finder', 'dama-store-finder' ),
			'add_new'            => __( 'Add Provider', 'dama-store-finder' ),
			'add_new_item'       => __( 'Add New Shop Provider', 'dama-store-finder' ),
			'edit_item'          => __( 'Edit Shop Provider', 'dama-store-finder' ),
			'new_item'           => __( 'New Shop Provider', 'dama-store-finder' ),
			'view_item'          => __( 'View Shop Provider', 'dama-store-finder' ),
			'search_items'       => __( 'Search Providers', 'dama-store-finder' ),
			'not_found'          => __( 'No providers found', 'dama-store-finder' ),
			'all_items'          => __( 'All Providers', 'dama-store-finder' ),
		);

		register_post_type(
			DAMA_SF_CPT,
			array(
				'labels'        => $labels,
				'public'        => true,
				'show_ui'       => true,
				'show_in_menu'  => true,
				'show_in_rest'  => true, // Gutenberg + REST.
				'menu_icon'     => 'dashicons-location-alt',
				'menu_position' => 26,
				'supports'      => array( 'title', 'editor', 'thumbnail' ),
				'has_archive'   => false,
				'rewrite'       => array( 'slug' => 'retailer' ),
			)
		);
	}

	/**
	 * Country + Region taxonomies. These power the left-hand "Countries and
	 * regions" filter list, and Region nests visually under each country.
	 */
	public function register_taxonomies() {
		register_taxonomy(
			DAMA_SF_TAX_COUNTRY,
			DAMA_SF_CPT,
			array(
				'label'             => __( 'Countries', 'dama-store-finder' ),
				'hierarchical'      => true,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'retailer-country' ),
			)
		);

		register_taxonomy(
			DAMA_SF_TAX_REGION,
			DAMA_SF_CPT,
			array(
				'label'             => __( 'Regions', 'dama-store-finder' ),
				'hierarchical'      => true,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'retailer-region' ),
			)
		);
	}

	public function admin_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['dama_city']   = __( 'City', 'dama-store-finder' );
				$new['dama_coords'] = __( 'Coordinates', 'dama-store-finder' );
			}
		}
		return $new;
	}

	public function admin_column_content( $column, $post_id ) {
		if ( 'dama_city' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_dama_city', true ) );
		}
		if ( 'dama_coords' === $column ) {
			$lat = get_post_meta( $post_id, '_dama_lat', true );
			$lng = get_post_meta( $post_id, '_dama_lng', true );
			if ( $lat && $lng ) {
				echo esc_html( $lat . ', ' . $lng );
			} else {
				echo '<span style="color:#b32d2e;">' . esc_html__( 'Not geocoded', 'dama-store-finder' ) . '</span>';
			}
		}
	}
}
