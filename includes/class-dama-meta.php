<?php
/**
 * Provider detail fields (address, contact, coordinates) shown on the
 * Add/Edit Shop Provider screen, plus a one-click geocode helper.
 *
 * Country/Region are stored as post meta for convenience and ALSO mirrored
 * into the country/region taxonomies on save, so the front-end filter list
 * is built automatically — the editor never has to touch taxonomy terms.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DAMA_SF_Meta {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/** Field => label. */
	public static function fields() {
		return array(
			'address'  => __( 'Street address', 'dama-store-finder' ),
			'postcode' => __( 'Postal code', 'dama-store-finder' ),
			'city'     => __( 'City', 'dama-store-finder' ),
			'country'  => __( 'Country', 'dama-store-finder' ),
			'region'   => __( 'Region / State', 'dama-store-finder' ),
			'phone'    => __( 'Phone', 'dama-store-finder' ),
			'email'    => __( 'Email', 'dama-store-finder' ),
			'website'  => __( 'Website (URL)', 'dama-store-finder' ),
			'lat'      => __( 'Latitude', 'dama-store-finder' ),
			'lng'      => __( 'Longitude', 'dama-store-finder' ),
		);
	}

	private function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_box' ) );
		add_action( 'save_post_' . DAMA_SF_CPT, array( $this, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
	}

	public function add_box() {
		add_meta_box(
			'dama_sf_details',
			__( 'Provider details & location', 'dama-store-finder' ),
			array( $this, 'render' ),
			DAMA_SF_CPT,
			'normal',
			'high'
		);
	}

	public function render( $post ) {
		wp_nonce_field( 'dama_sf_save', 'dama_sf_nonce' );
		$v = array();
		foreach ( array_keys( self::fields() ) as $key ) {
			$v[ $key ] = get_post_meta( $post->ID, '_dama_' . $key, true );
		}
		?>
		<style>
			.dama-meta-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px 22px;margin-top:8px}
			.dama-meta-grid .full{grid-column:1 / -1}
			.dama-meta-grid label{display:block;font-weight:600;margin-bottom:4px}
			.dama-meta-grid input{width:100%}
			.dama-geo-row{grid-column:1 / -1;display:flex;align-items:center;gap:12px;margin-top:4px}
			.dama-geo-status{font-style:italic;color:#555}
		</style>
		<div class="dama-meta-grid">
			<p class="full"><label for="dama_address"><?php esc_html_e( 'Street address', 'dama-store-finder' ); ?></label>
				<input type="text" id="dama_address" name="dama_address" value="<?php echo esc_attr( $v['address'] ); ?>"></p>

			<p><label for="dama_postcode"><?php esc_html_e( 'Postal code', 'dama-store-finder' ); ?></label>
				<input type="text" id="dama_postcode" name="dama_postcode" value="<?php echo esc_attr( $v['postcode'] ); ?>"></p>

			<p><label for="dama_city"><?php esc_html_e( 'City', 'dama-store-finder' ); ?></label>
				<input type="text" id="dama_city" name="dama_city" value="<?php echo esc_attr( $v['city'] ); ?>"></p>

			<p><label for="dama_country"><?php esc_html_e( 'Country', 'dama-store-finder' ); ?></label>
				<input type="text" id="dama_country" name="dama_country" value="<?php echo esc_attr( $v['country'] ); ?>"></p>

			<p><label for="dama_region"><?php esc_html_e( 'Region / State (optional)', 'dama-store-finder' ); ?></label>
				<input type="text" id="dama_region" name="dama_region" value="<?php echo esc_attr( $v['region'] ); ?>"></p>

			<p><label for="dama_phone"><?php esc_html_e( 'Phone', 'dama-store-finder' ); ?></label>
				<input type="text" id="dama_phone" name="dama_phone" value="<?php echo esc_attr( $v['phone'] ); ?>"></p>

			<p><label for="dama_email"><?php esc_html_e( 'Email', 'dama-store-finder' ); ?></label>
				<input type="text" id="dama_email" name="dama_email" value="<?php echo esc_attr( $v['email'] ); ?>"></p>

			<p class="full"><label for="dama_website"><?php esc_html_e( 'Website (URL)', 'dama-store-finder' ); ?></label>
				<input type="url" id="dama_website" name="dama_website" placeholder="https://" value="<?php echo esc_attr( $v['website'] ); ?>"></p>

			<p><label for="dama_lat"><?php esc_html_e( 'Latitude', 'dama-store-finder' ); ?></label>
				<input type="text" id="dama_lat" name="dama_lat" value="<?php echo esc_attr( $v['lat'] ); ?>"></p>

			<p><label for="dama_lng"><?php esc_html_e( 'Longitude', 'dama-store-finder' ); ?></label>
				<input type="text" id="dama_lng" name="dama_lng" value="<?php echo esc_attr( $v['lng'] ); ?>"></p>

			<div class="dama-geo-row">
				<button type="button" class="button button-secondary" id="dama-geocode-btn">
					<?php esc_html_e( 'Find coordinates from address', 'dama-store-finder' ); ?>
				</button>
				<span class="dama-geo-status" id="dama-geo-status"></span>
			</div>
		</div>
		<p class="description" style="margin-top:10px;">
			<?php esc_html_e( 'Coordinates are required to place the marker on the map. Click the button above to look them up automatically from the address (OpenStreetMap), or enter them manually.', 'dama-store-finder' ); ?>
		</p>
		<?php
	}

	public function save( $post_id, $post ) {
		if ( ! isset( $_POST['dama_sf_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['dama_sf_nonce'] ), 'dama_sf_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( array_keys( self::fields() ) as $key ) {
			$raw = isset( $_POST[ 'dama_' . $key ] ) ? wp_unslash( $_POST[ 'dama_' . $key ] ) : '';
			if ( 'email' === $key ) {
				$val = sanitize_email( $raw );
			} elseif ( 'website' === $key ) {
				$val = esc_url_raw( $raw );
			} elseif ( in_array( $key, array( 'lat', 'lng' ), true ) ) {
				$val = is_numeric( $raw ) ? (string) floatval( $raw ) : '';
			} else {
				$val = sanitize_text_field( $raw );
			}
			update_post_meta( $post_id, '_dama_' . $key, $val );
		}

		// Mirror country/region into the taxonomies so the filter list builds itself.
		$country = sanitize_text_field( wp_unslash( $_POST['dama_country'] ?? '' ) );
		$region  = sanitize_text_field( wp_unslash( $_POST['dama_region'] ?? '' ) );

		if ( $country ) {
			$term = term_exists( $country, DAMA_SF_TAX_COUNTRY );
			if ( ! $term ) {
				$term = wp_insert_term( $country, DAMA_SF_TAX_COUNTRY );
			}
			if ( ! is_wp_error( $term ) ) {
				wp_set_object_terms( $post_id, (int) $term['term_id'], DAMA_SF_TAX_COUNTRY, false );
			}
		} else {
			wp_set_object_terms( $post_id, array(), DAMA_SF_TAX_COUNTRY, false );
		}

		if ( $region ) {
			$term = term_exists( $region, DAMA_SF_TAX_REGION );
			if ( ! $term ) {
				$term = wp_insert_term( $region, DAMA_SF_TAX_REGION );
			}
			if ( ! is_wp_error( $term ) ) {
				wp_set_object_terms( $post_id, (int) $term['term_id'], DAMA_SF_TAX_REGION, false );
			}
		} else {
			wp_set_object_terms( $post_id, array(), DAMA_SF_TAX_REGION, false );
		}
	}

	public function admin_assets( $hook ) {
		global $post_type;
		if ( DAMA_SF_CPT !== $post_type ) {
			return;
		}
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_script(
			'dama-sf-admin-geocode',
			DAMA_SF_URL . 'assets/js/admin-geocode.js',
			array( 'jquery' ),
			DAMA_SF_VERSION,
			true
		);
	}
}
