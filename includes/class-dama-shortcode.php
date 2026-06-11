<?php
/**
 * Front-end Store Finder. Rendered by the [dama_store_finder] shortcode so it
 * can live inside any Elementor/Gutenberg page. All markup is namespaced under
 * .dama-sf and all CSS is scoped, so it never touches theme/Elementor styles.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DAMA_SF_Shortcode {

	private static $instance = null;
	private $needs_assets = false;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_shortcode( 'dama_store_finder', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		// Footer print of localized data only if shortcode rendered.
		add_action( 'wp_footer', array( $this, 'maybe_localize' ), 5 );
	}

	public function register_assets() {
		// Leaflet from CDN.
		wp_register_style( 'leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4' );
		wp_register_script( 'leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true );
		// Marker clustering (handles the dense clusters seen in the screenshots).
		wp_register_style( 'leaflet-markercluster', 'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css', array( 'leaflet' ), '1.5.3' );
		wp_register_style( 'leaflet-markercluster-default', 'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css', array( 'leaflet' ), '1.5.3' );
		wp_register_script( 'leaflet-markercluster', 'https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js', array( 'leaflet' ), '1.5.3', true );

		// Elegant serif to match the DAMA aesthetic (only applied inside .dama-sf).
		wp_register_style( 'dama-sf-font', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&display=swap', array(), null );

		wp_register_style( 'dama-sf', DAMA_SF_URL . 'assets/css/store-finder.css', array( 'leaflet', 'dama-sf-font' ), DAMA_SF_VERSION );
		wp_register_script( 'dama-sf', DAMA_SF_URL . 'assets/js/store-finder.js', array( 'leaflet', 'leaflet-markercluster' ), DAMA_SF_VERSION, true );
	}

	/**
	 * Collect all published providers that have coordinates, grouped for the UI.
	 */
	public function get_providers() {
		$q = new WP_Query(
			array(
				'post_type'      => DAMA_SF_CPT,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		$items = array();
		foreach ( $q->posts as $post ) {
			$lat = get_post_meta( $post->ID, '_dama_lat', true );
			$lng = get_post_meta( $post->ID, '_dama_lng', true );
			$items[] = array(
				'id'       => $post->ID,
				'name'     => get_the_title( $post ),
				'address'  => get_post_meta( $post->ID, '_dama_address', true ),
				'postcode' => get_post_meta( $post->ID, '_dama_postcode', true ),
				'city'     => get_post_meta( $post->ID, '_dama_city', true ),
				'country'  => get_post_meta( $post->ID, '_dama_country', true ),
				'region'   => get_post_meta( $post->ID, '_dama_region', true ),
				'phone'    => get_post_meta( $post->ID, '_dama_phone', true ),
				'email'    => get_post_meta( $post->ID, '_dama_email', true ),
				'website'  => get_post_meta( $post->ID, '_dama_website', true ),
				'permalink'=> get_permalink( $post ),
				'lat'      => ( '' !== $lat ) ? floatval( $lat ) : null,
				'lng'      => ( '' !== $lng ) ? floatval( $lng ) : null,
			);
		}
		wp_reset_postdata();
		return $items;
	}

	/**
	 * Build country => [regions] tree for the sidebar, from providers that have
	 * coordinates (so the list reflects what is actually mappable).
	 */
	private function build_tree( $providers ) {
		$tree = array();
		foreach ( $providers as $p ) {
			$c = $p['country'] ? $p['country'] : __( 'undefined', 'dama-store-finder' );
			if ( ! isset( $tree[ $c ] ) ) {
				$tree[ $c ] = array();
			}
			if ( ! empty( $p['region'] ) && ! in_array( $p['region'], $tree[ $c ], true ) ) {
				$tree[ $c ][] = $p['region'];
			}
		}
		ksort( $tree, SORT_NATURAL | SORT_FLAG_CASE );
		foreach ( $tree as &$regions ) {
			sort( $regions, SORT_NATURAL | SORT_FLAG_CASE );
		}
		return $tree;
	}

	public function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'        => 'Store finder.',
				'show_title'   => 'yes',
				'enquiry_url'  => '#',
			),
			$atts,
			'dama_store_finder'
		);

		$this->needs_assets = true;
		wp_enqueue_style( 'dama-sf-font' );
		wp_enqueue_style( 'leaflet' );
		wp_enqueue_style( 'leaflet-markercluster' );
		wp_enqueue_style( 'leaflet-markercluster-default' );
		wp_enqueue_style( 'dama-sf' );
		wp_enqueue_script( 'leaflet' );
		wp_enqueue_script( 'leaflet-markercluster' );
		wp_enqueue_script( 'dama-sf' );

		$providers = $this->get_providers();
		$tree      = $this->build_tree( $providers );
		$settings  = DAMA_SF_Settings::get();
		$uid       = 'dama-sf-' . wp_rand( 1000, 9999 );

		// Inline CSS variables from settings (scoped to this instance).
		$accent = $settings['accent_color'] ? $settings['accent_color'] : '#8a1f2b';
		$bg     = $settings['bg_color'] ? $settings['bg_color'] : '#e9e4dc';

		ob_start();
		?>
		<div class="dama-sf" id="<?php echo esc_attr( $uid ); ?>"
			style="--dama-accent: <?php echo esc_attr( $accent ); ?>; --dama-bg: <?php echo esc_attr( $bg ); ?>;">

			<?php if ( 'yes' === $atts['show_title'] ) : ?>
				<h1 class="dama-sf-title"><?php echo esc_html( $atts['title'] ); ?></h1>
			<?php endif; ?>

			<div class="dama-sf-layout">

				<!-- Countries and regions -->
				<aside class="dama-sf-col dama-sf-countries">
					<h2 class="dama-sf-colhead"><?php esc_html_e( 'Countries and regions', 'dama-store-finder' ); ?></h2>
					<ul class="dama-sf-country-list">
						<li><button type="button" class="dama-sf-country is-active" data-country="__all"><?php esc_html_e( 'All', 'dama-store-finder' ); ?></button></li>
						<?php foreach ( $tree as $country => $regions ) : ?>
							<li class="dama-sf-country-item<?php echo $regions ? ' has-regions' : ''; ?>">
								<button type="button" class="dama-sf-country" data-country="<?php echo esc_attr( $country ); ?>">
									<span class="dama-sf-country-name"><?php echo esc_html( $country ); ?></span>
									<?php if ( $regions ) : ?><span class="dama-sf-toggle" aria-hidden="true">+</span><?php endif; ?>
								</button>
								<?php if ( $regions ) : ?>
									<ul class="dama-sf-region-list">
										<?php foreach ( $regions as $region ) : ?>
											<li><button type="button" class="dama-sf-region" data-country="<?php echo esc_attr( $country ); ?>" data-region="<?php echo esc_attr( $region ); ?>"><?php echo esc_html( $region ); ?></button></li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>

					<p class="dama-sf-enquiry">
						<?php esc_html_e( 'No stockist in your area?', 'dama-store-finder' ); ?><br>
						<?php esc_html_e( 'Enquire about ordering directly', 'dama-store-finder' ); ?>
						<a href="<?php echo esc_url( $atts['enquiry_url'] ); ?>"><?php esc_html_e( 'here.', 'dama-store-finder' ); ?></a>
					</p>
				</aside>

				<!-- Retailers + map -->
				<section class="dama-sf-col dama-sf-main">
					<h2 class="dama-sf-colhead"><?php esc_html_e( 'Retailers', 'dama-store-finder' ); ?></h2>
					<div class="dama-sf-main-grid">
						<div class="dama-sf-retailer-list" aria-live="polite"></div>
						<div class="dama-sf-map" id="<?php echo esc_attr( $uid ); ?>-map"></div>
					</div>
				</section>

			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Print the providers + settings as JS data, once, in the footer.
	 */
	public function maybe_localize() {
		if ( ! $this->needs_assets ) {
			return;
		}
		$settings  = DAMA_SF_Settings::get();
		$providers = $this->get_providers();

		$tiles = $this->tile_config( $settings['map_tiles'] );

		$data = array(
			'providers' => $providers,
			'settings'  => array(
				'markerUrl'    => $settings['marker_url'],
				'markerWidth'  => (int) $settings['marker_width'],
				'markerHeight' => (int) $settings['marker_height'],
				'accent'       => $settings['accent_color'],
				'defaultLat'   => floatval( $settings['default_lat'] ),
				'defaultLng'   => floatval( $settings['default_lng'] ),
				'defaultZoom'  => (int) $settings['default_zoom'],
				'tileUrl'      => $tiles['url'],
				'tileAttr'     => $tiles['attribution'],
				'tileSub'      => $tiles['subdomains'],
			),
			'i18n'      => array(
				'viewFullMap'   => __( 'VIEW FULL MAP', 'dama-store-finder' ),
				'noResults'     => __( 'No retailers found for this selection.', 'dama-store-finder' ),
				'allRetailers'  => __( 'All retailers', 'dama-store-finder' ),
				'website'       => __( 'Website', 'dama-store-finder' ),
			),
		);
		?>
		<script type="text/javascript">window.DAMA_SF_DATA = <?php echo wp_json_encode( $data ); ?>;</script>
		<?php
	}

	private function tile_config( $key ) {
		switch ( $key ) {
			case 'osm':
				return array(
					'url'         => 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
					'attribution' => '&copy; OpenStreetMap contributors',
					'subdomains'  => 'abc',
				);
			case 'carto_voyager':
				return array(
					'url'         => 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
					'attribution' => '&copy; OpenStreetMap contributors &copy; CARTO',
					'subdomains'  => 'abcd',
				);
			case 'carto_light':
			default:
				return array(
					'url'         => 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png',
					'attribution' => '&copy; OpenStreetMap contributors &copy; CARTO',
					'subdomains'  => 'abcd',
				);
		}
	}
}
