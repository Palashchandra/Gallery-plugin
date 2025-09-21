<?php
/*
Plugin Name: Photo Gallery
Plugin URI:
Description: Photo Gallery Extension for Elementor
Version: 1.0
Author: Palash Chandra
Author URI: https://github.com/palashchandra
License: GPLv2 or later
Text Domain: photoGallery
Domain Path: /languages/
*/

final class Elementor_photoGallery_Extension {

	const VERSION = '1.0.0';
	const MINIMUM_ELEMENTOR_VERSION = '2.0.0';
	const MINIMUM_PHP_VERSION       = '7.0';

	private static $_instance = null;

	public static function instance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}

	public function __construct() {
		add_action( 'init', [ $this, 'i18n' ] );
		add_action( 'plugins_loaded', [ $this, 'init' ] );

		// Assets + AJAX (kept in the main file per your structure)
		add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ] );
		add_action( 'wp_ajax_pgw_load_more', [ $this, 'ajax_load_more' ] );
		add_action( 'wp_ajax_nopriv_pgw_load_more', [ $this, 'ajax_load_more' ] );
	}

	public function i18n() {
		load_plugin_textdomain( 'photoGallery', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}

	public function init() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', [ $this, 'admin_notice_missing_main_plugin' ] );
			return;
		}

		if ( ! version_compare( ELEMENTOR_VERSION, self::MINIMUM_ELEMENTOR_VERSION, '>=' ) ) {
			add_action( 'admin_notices', [ $this, 'admin_notice_minimum_elementor_version' ] );
			return;
		}

		if ( version_compare( PHP_VERSION, self::MINIMUM_PHP_VERSION, '<' ) ) {
			add_action( 'admin_notices', [ $this, 'admin_notice_minimum_php_version' ] );
			return;
		}

		// Your chosen Elementor hook
		add_action( 'elementor/widgets/widgets_registered', [ $this, 'init_widgets' ] );
	}

	public function register_assets() {
		$base_url = plugins_url( '', __FILE__ );
		$ver      = self::VERSION;

		// Magnific Popup (vendor)
		wp_register_style(
			'magnific-popup',
			$base_url . '/assets/vendor/magnific-popup/magnific-popup.css',
			[],
			'1.1.0'
		);
		wp_register_script(
			'magnific-popup',
			$base_url . '/assets/vendor/magnific-popup/jquery.magnific-popup.min.js',
			[ 'jquery' ],
			'1.1.0',
			true
		);

		// Your gallery JS depends on Magnific
		wp_register_script(
			'pgw-infinite',
			$base_url . '/assets/js/pgw-infinite.js',
			[ 'jquery', 'magnific-popup' ],
			$ver,
			true
		);
		wp_localize_script( 'pgw-infinite', 'pgwInfinite', [
			'ajax_url' => admin_url( 'admin-ajax.php' ),
		] );

		// Optional grid styles + vendor css
		wp_register_style(
			'pgw-styles',
			$base_url . '/assets/css/pgw.css',
			[ 'magnific-popup' ],
			$ver
		);
	}


	public function ajax_load_more() {
		check_ajax_referer( 'pgw_load_more', 'nonce' );

		$token      = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$offset     = isset( $_POST['offset'] ) ? max( 0, intval( $_POST['offset'] ) ) : 0;
		$per_page   = isset( $_POST['per_page'] ) ? max( 1, min( 50, intval( $_POST['per_page'] ) ) ) : 12;
		$thumb_size = isset( $_POST['thumb_size'] ) ? sanitize_key( $_POST['thumb_size'] ) : 'large';

		$allowed_sizes = array_keys( wp_get_registered_image_subsizes() );
		$allowed_sizes = array_unique( array_merge( $allowed_sizes, [ 'thumbnail', 'medium', 'medium_large', 'large', 'full' ] ) );
		if ( ! in_array( $thumb_size, $allowed_sizes, true ) ) {
			$thumb_size = 'large';
		}

		if ( empty( $token ) ) {
			wp_send_json_error( [ 'message' => 'Missing token' ], 400 );
		}

		$ids = get_transient( $token );
		if ( ! $ids || ! is_array( $ids ) ) {
			wp_send_json_error( [ 'message' => 'Invalid or expired token' ], 410 );
		}

		$total = count( $ids );
		if ( $offset >= $total ) {
			wp_send_json_success( [
				'html'        => '',
				'has_more'    => false,
				'next_offset' => $offset,
			] );
		}

		$batch = array_slice( $ids, $offset, $per_page );
		$html  = '';

		foreach ( $batch as $id ) {
			$thumb   = wp_get_attachment_image_src( $id, $thumb_size );
			$full    = wp_get_attachment_image_src( $id, 'full' );
			$title   = wp_get_attachment_caption( $id );
			if ( ! $title ) { $title = get_post_meta( $id, '_wp_attachment_image_alt', true ); }
			if ( $thumb && $full ) {
				$html .= '<div class="gallery-item aux-hover-active aux-iso-item"><div class="aux-frame-mask-plain aux-frame-ratio">';
				$html .= '<a data-elementor-open-lightbox="no" class="pgw-item aux-frame-darken" href="' . esc_url( $full[0] ) . '" data-title="' . esc_attr( $title ) . '">';
				$html .= '<div class="aux-hover-scale-circle-plus2"><span class="aux-symbol-plus"></span><span class="aux-symbol-circle"></span></div>';
				$html .= '<img src="' . esc_url( $thumb[0] ) . '" loading="lazy" alt="' . esc_attr( $title ) . '" />';
				$html .= '</a>';
				$html .= '</div></div>';
			}
		}

		$next_offset = $offset + count( $batch );
		$has_more    = $next_offset < $total;

		wp_send_json_success( [
			'html'        => $html,
			'has_more'    => $has_more,
			'next_offset' => $next_offset,
		] );
	}


	public function admin_notice_missing_main_plugin() {
		if ( isset( $_GET['activate'] ) ) unset( $_GET['activate'] );

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			sprintf(
				esc_html__( '"%1$s" requires "%2$s" to be installed and activated.', 'photoGallery' ),
				'<strong>' . esc_html__( 'Photo Gallery', 'photoGallery' ) . '</strong>',
				'<strong>' . esc_html__( 'Elementor', 'photoGallery' ) . '</strong>'
			)
		);
	}

	public function admin_notice_minimum_elementor_version() {
		if ( isset( $_GET['activate'] ) ) unset( $_GET['activate'] );

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			sprintf(
				esc_html__( '"%1$s" requires "%2$s" version %3$s or greater.', 'photoGallery' ),
				'<strong>' . esc_html__( 'Photo Gallery', 'photoGallery' ) . '</strong>',
				'<strong>' . esc_html__( 'Elementor', 'photoGallery' ) . '</strong>',
				self::MINIMUM_ELEMENTOR_VERSION
			)
		);
	}

	public function admin_notice_minimum_php_version() {
		if ( isset( $_GET['activate'] ) ) unset( $_GET['activate'] );

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			sprintf(
				esc_html__( '"%1$s" requires "%2$s" version %3$s or greater.', 'photoGallery' ),
				'<strong>' . esc_html__( 'Photo Gallery', 'photoGallery' ) . '</strong>',
				'<strong>' . esc_html__( 'PHP', 'photoGallery' ) . '</strong>',
				self::MINIMUM_PHP_VERSION
			)
		);
	}

	public function init_widgets() {
		require_once __DIR__ . '/widgets/gallery.php';
		// Your original registration API
		\Elementor\Plugin::instance()->widgets_manager->register_widget_type( new \photoGallery_widget() );
	}
}

Elementor_photoGallery_Extension::instance();
