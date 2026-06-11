<?php
/**
 * Imports the existing-customers list (bundled assets/data/existing-customers.json,
 * built from your Excel sheet) into Shop Provider posts, geocoding each address
 * via OpenStreetMap Nominatim. Runs in small AJAX batches to respect Nominatim's
 * usage policy (1 request/second).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DAMA_SF_Importer {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_dama_sf_import_batch', array( $this, 'ajax_import_batch' ) );
	}

	private function data_file() {
		return DAMA_SF_DIR . 'assets/data/existing-customers.json';
	}

	public function get_records() {
		$file = $this->data_file();
		if ( ! file_exists( $file ) ) {
			return array();
		}
		$json = file_get_contents( $file );
		$data = json_decode( $json, true );
		return is_array( $data ) ? $data : array();
	}

	public function menu() {
		add_submenu_page(
			'edit.php?post_type=' . DAMA_SF_CPT,
			__( 'Import existing customers', 'dama-store-finder' ),
			__( 'Import customers', 'dama-store-finder' ),
			'manage_options',
			'dama-sf-import',
			array( $this, 'render' )
		);
	}

	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'dama-sf-import' ) ) {
			return;
		}
		wp_enqueue_script(
			'dama-sf-importer',
			DAMA_SF_URL . 'assets/js/admin-importer.js',
			array( 'jquery' ),
			DAMA_SF_VERSION,
			true
		);
		wp_localize_script(
			'dama-sf-importer',
			'DAMA_SF_IMPORT',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'dama_sf_import' ),
				'total'    => count( $this->get_records() ),
				'batch'    => 3, // Keep small: Nominatim allows ~1 req/sec.
			)
		);
	}

	public function render() {
		$records = $this->get_records();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Import existing customers', 'dama-store-finder' ); ?></h1>
			<p>
				<?php
				printf(
					/* translators: %d number of records */
					esc_html__( '%d retailers from your customer list are bundled with this plugin. Importing creates a Shop Provider for each and looks up its map coordinates from the address.', 'dama-store-finder' ),
					count( $records )
				);
				?>
			</p>
			<p class="description">
				<?php esc_html_e( 'Geocoding uses the free OpenStreetMap Nominatim service and is rate-limited, so a full import of ~90 addresses takes a couple of minutes. You can safely re-run it — existing providers are matched by name and skipped, not duplicated.', 'dama-store-finder' ); ?>
			</p>
			<p>
				<button class="button button-primary" id="dama-import-start"><?php esc_html_e( 'Start / resume import', 'dama-store-finder' ); ?></button>
			</p>
			<div id="dama-import-progress" style="display:none;max-width:600px;">
				<div style="background:#e2e2e2;border-radius:4px;overflow:hidden;height:22px;">
					<div id="dama-import-bar" style="background:#46b450;height:100%;width:0;transition:width .3s;"></div>
				</div>
				<p id="dama-import-log" style="margin-top:8px;font-family:monospace;white-space:pre-wrap;max-height:300px;overflow:auto;"></p>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX: process one batch starting at offset.
	 */
	public function ajax_import_batch() {
		check_ajax_referer( 'dama_sf_import', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'forbidden' );
		}

		$offset  = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
		$batch   = isset( $_POST['batch'] ) ? max( 1, absint( $_POST['batch'] ) ) : 3;
		$records = $this->get_records();
		$slice   = array_slice( $records, $offset, $batch );
		$log     = array();

		foreach ( $slice as $rec ) {
			$name = trim( $rec['name'] ?? '' );
			if ( '' === $name ) {
				continue;
			}

			if ( $this->provider_exists( $name ) ) {
				$log[] = "↷ Skipped (already exists): {$name}";
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'   => DAMA_SF_CPT,
					'post_title'  => $name,
					'post_status' => 'publish',
				)
			);
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				$log[] = "✗ Failed to create: {$name}";
				continue;
			}

			$fields = array( 'address', 'postcode', 'city', 'country', 'region', 'phone', 'email', 'website' );
			foreach ( $fields as $f ) {
				update_post_meta( $post_id, '_dama_' . $f, sanitize_text_field( $rec[ $f ] ?? '' ) );
			}

			// Country/region taxonomy mirror.
			$this->assign_term( $post_id, $rec['country'] ?? '', DAMA_SF_TAX_COUNTRY );
			$this->assign_term( $post_id, $rec['region'] ?? '', DAMA_SF_TAX_REGION );

			// Geocode.
			$coords = $this->geocode( $rec );
			if ( $coords ) {
				update_post_meta( $post_id, '_dama_lat', (string) $coords['lat'] );
				update_post_meta( $post_id, '_dama_lng', (string) $coords['lng'] );
				$log[] = "✓ {$name} → {$coords['lat']}, {$coords['lng']}";
			} else {
				$log[] = "⚠ {$name} created, but address could not be geocoded (set coordinates manually).";
			}
		}

		$done      = min( $offset + $batch, count( $records ) );
		$completed = $done >= count( $records );

		wp_send_json_success(
			array(
				'next_offset' => $done,
				'total'       => count( $records ),
				'done'        => $done,
				'completed'   => $completed,
				'log'         => $log,
			)
		);
	}

	/**
	 * Find an existing provider by exact title (replaces deprecated get_page_by_title).
	 */
	private function provider_exists( $title ) {
		$q = new WP_Query(
			array(
				'post_type'              => DAMA_SF_CPT,
				'post_status'            => 'any',
				'title'                  => $title,
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		return ! empty( $q->posts );
	}

	private function assign_term( $post_id, $name, $taxonomy ) {
		$name = trim( (string) $name );
		if ( '' === $name ) {
			return;
		}
		$term = term_exists( $name, $taxonomy );
		if ( ! $term ) {
			$term = wp_insert_term( $name, $taxonomy );
		}
		if ( ! is_wp_error( $term ) ) {
			wp_set_object_terms( $post_id, (int) $term['term_id'], $taxonomy, true );
		}
	}

	/**
	 * Geocode an address with Nominatim. Falls back to a postcode/city query,
	 * then to a city/country query, to maximise hit rate.
	 */
	private function geocode( $rec ) {
		$queries = array();
		$parts   = array_filter( array( $rec['address'] ?? '', $rec['postcode'] ?? '', $rec['city'] ?? '', $rec['country'] ?? '' ) );
		if ( $parts ) {
			$queries[] = implode( ', ', $parts );
		}
		$parts2 = array_filter( array( $rec['postcode'] ?? '', $rec['city'] ?? '', $rec['country'] ?? '' ) );
		if ( $parts2 ) {
			$queries[] = implode( ', ', $parts2 );
		}
		$parts3 = array_filter( array( $rec['city'] ?? '', $rec['country'] ?? '' ) );
		if ( $parts3 ) {
			$queries[] = implode( ', ', $parts3 );
		}

		foreach ( $queries as $q ) {
			$url      = add_query_arg(
				array(
					'q'      => rawurlencode( $q ),
					'format' => 'json',
					'limit'  => 1,
				),
				'https://nominatim.openstreetmap.org/search'
			);
			$response = wp_remote_get(
				$url,
				array(
					'timeout'    => 15,
					'user-agent' => 'DAMA-Store-Finder/' . DAMA_SF_VERSION . ' (WordPress plugin)',
					'headers'    => array( 'Accept-Language' => 'en' ),
				)
			);
			// Be polite to the public service.
			usleep( 1100000 );

			if ( is_wp_error( $response ) ) {
				continue;
			}
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! empty( $body[0]['lat'] ) && ! empty( $body[0]['lon'] ) ) {
				return array(
					'lat' => round( floatval( $body[0]['lat'] ), 6 ),
					'lng' => round( floatval( $body[0]['lon'] ), 6 ),
				);
			}
		}
		return false;
	}
}
