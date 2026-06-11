<?php
/**
 * Settings page (Store Finder → Settings). Lets the admin choose the marker
 * image (from the Media Library), the marker size, the map tile style, the
 * default map centre/zoom and the brand colours used by the front end.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DAMA_SF_Settings {

	private static $instance = null;
	const OPTION = 'dama_sf_settings';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public static function get( $key = null ) {
		$defaults = array(
			'marker_url'    => '',
			'marker_width'  => 32,
			'marker_height' => 42,
			'map_tiles'     => 'carto_light',
			'default_lat'   => 51.1657,
			'default_lng'   => 10.4515,
			'default_zoom'  => 5,
			'accent_color'  => '#8a1f2b',
			'bg_color'      => '#e9e4dc',
		);
		$opts = wp_parse_args( (array) get_option( self::OPTION, array() ), $defaults );
		if ( $key ) {
			return $opts[ $key ] ?? null;
		}
		return $opts;
	}

	public function menu() {
		add_submenu_page(
			'edit.php?post_type=' . DAMA_SF_CPT,
			__( 'Store Finder Settings', 'dama-store-finder' ),
			__( 'Settings', 'dama-store-finder' ),
			'manage_options',
			'dama-sf-settings',
			array( $this, 'render' )
		);
	}

	public function register() {
		register_setting(
			'dama_sf_settings_group',
			self::OPTION,
			array( $this, 'sanitize' )
		);
	}

	public function sanitize( $input ) {
		$out = self::get();
		$out['marker_url']    = isset( $input['marker_url'] ) ? esc_url_raw( $input['marker_url'] ) : '';
		$out['marker_width']  = max( 8, (int) ( $input['marker_width'] ?? 32 ) );
		$out['marker_height'] = max( 8, (int) ( $input['marker_height'] ?? 42 ) );
		$out['map_tiles']     = sanitize_text_field( $input['map_tiles'] ?? 'carto_light' );
		$out['default_lat']   = is_numeric( $input['default_lat'] ?? null ) ? floatval( $input['default_lat'] ) : 51.1657;
		$out['default_lng']   = is_numeric( $input['default_lng'] ?? null ) ? floatval( $input['default_lng'] ) : 10.4515;
		$out['default_zoom']  = min( 19, max( 1, (int) ( $input['default_zoom'] ?? 5 ) ) );
		$out['accent_color']  = sanitize_hex_color( $input['accent_color'] ?? '#8a1f2b' );
		$out['bg_color']      = sanitize_hex_color( $input['bg_color'] ?? '#e9e4dc' );
		return $out;
	}

	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'dama-sf-settings' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_script(
			'dama-sf-admin-settings',
			DAMA_SF_URL . 'assets/js/admin-settings.js',
			array( 'jquery', 'wp-color-picker' ),
			DAMA_SF_VERSION,
			true
		);
	}

	public function render() {
		$o = self::get();
		$tiles = array(
			'carto_light' => 'Carto Light (clean, matches DAMA)',
			'carto_voyager' => 'Carto Voyager (labelled streets)',
			'osm'         => 'OpenStreetMap Standard',
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Store Finder Settings', 'dama-store-finder' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'dama_sf_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Marker image', 'dama-store-finder' ); ?></th>
						<td>
							<input type="hidden" id="dama_marker_url" name="<?php echo esc_attr( self::OPTION ); ?>[marker_url]" value="<?php echo esc_attr( $o['marker_url'] ); ?>">
							<div id="dama-marker-preview" style="margin-bottom:8px;">
								<?php if ( $o['marker_url'] ) : ?>
									<img src="<?php echo esc_url( $o['marker_url'] ); ?>" style="max-height:60px;border:1px solid #ddd;padding:4px;background:#fff;">
								<?php else : ?>
									<em><?php esc_html_e( 'No image selected — a built-in teardrop marker in your accent colour is used.', 'dama-store-finder' ); ?></em>
								<?php endif; ?>
							</div>
							<button type="button" class="button" id="dama-marker-select"><?php esc_html_e( 'Select / Upload marker', 'dama-store-finder' ); ?></button>
							<button type="button" class="button" id="dama-marker-clear"><?php esc_html_e( 'Remove', 'dama-store-finder' ); ?></button>
							<p class="description"><?php esc_html_e( 'A PNG/SVG works best. The image is placed with its bottom-centre on the location point.', 'dama-store-finder' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Marker size (px)', 'dama-store-finder' ); ?></th>
						<td>
							<?php esc_html_e( 'Width', 'dama-store-finder' ); ?>
							<input type="number" min="8" name="<?php echo esc_attr( self::OPTION ); ?>[marker_width]" value="<?php echo esc_attr( $o['marker_width'] ); ?>" style="width:80px;">
							&nbsp; <?php esc_html_e( 'Height', 'dama-store-finder' ); ?>
							<input type="number" min="8" name="<?php echo esc_attr( self::OPTION ); ?>[marker_height]" value="<?php echo esc_attr( $o['marker_height'] ); ?>" style="width:80px;">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Map style', 'dama-store-finder' ); ?></th>
						<td>
							<select name="<?php echo esc_attr( self::OPTION ); ?>[map_tiles]">
								<?php foreach ( $tiles as $k => $label ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $o['map_tiles'], $k ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Default map view', 'dama-store-finder' ); ?></th>
						<td>
							<?php esc_html_e( 'Centre lat', 'dama-store-finder' ); ?>
							<input type="text" name="<?php echo esc_attr( self::OPTION ); ?>[default_lat]" value="<?php echo esc_attr( $o['default_lat'] ); ?>" style="width:120px;">
							&nbsp; <?php esc_html_e( 'Centre lng', 'dama-store-finder' ); ?>
							<input type="text" name="<?php echo esc_attr( self::OPTION ); ?>[default_lng]" value="<?php echo esc_attr( $o['default_lng'] ); ?>" style="width:120px;">
							&nbsp; <?php esc_html_e( 'Zoom', 'dama-store-finder' ); ?>
							<input type="number" min="1" max="19" name="<?php echo esc_attr( self::OPTION ); ?>[default_zoom]" value="<?php echo esc_attr( $o['default_zoom'] ); ?>" style="width:70px;">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Accent colour', 'dama-store-finder' ); ?></th>
						<td><input type="text" class="dama-color" name="<?php echo esc_attr( self::OPTION ); ?>[accent_color]" value="<?php echo esc_attr( $o['accent_color'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Background colour', 'dama-store-finder' ); ?></th>
						<td><input type="text" class="dama-color" name="<?php echo esc_attr( self::OPTION ); ?>[bg_color]" value="<?php echo esc_attr( $o['bg_color'] ); ?>"></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'How to display the Store Finder', 'dama-store-finder' ); ?></h2>
			<p><?php esc_html_e( 'Create a page (or an Elementor page) and add this shortcode anywhere in it:', 'dama-store-finder' ); ?></p>
			<p><code style="font-size:15px;padding:8px 12px;background:#fff;display:inline-block;">[dama_store_finder]</code></p>
			<p><?php esc_html_e( 'In Elementor, use a "Shortcode" widget and paste the same code. The finder is fully self-contained and will not affect any of your theme or Elementor styles.', 'dama-store-finder' ); ?></p>
		</div>
		<?php
	}
}
