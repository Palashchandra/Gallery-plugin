<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class photoGallery_widget extends \Elementor\Widget_Base {

	public function get_name() { return 'image_gallery_widget'; }
	public function get_title() { return __( 'Image Gallery', 'photoGallery' ); }
	public function get_icon() { return 'eicon-gallery-grid'; }
	public function get_categories() { return [ 'general' ]; }

	public function get_script_depends() { return [ 'pgw-infinite' ]; }
	public function get_style_depends()  { return [ 'pgw-styles', 'magnific-popup' ]; }

	protected function _register_controls() {
		$this->start_controls_section(
			'content_section',
			[
				'label' => __( 'Content', 'photoGallery' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			]
		);

		$repeater = new \Elementor\Repeater();
		$repeater->add_control(
			'gallery_images',
			[
				'label'   => __( 'Gallery Images', 'photoGallery' ),
				'type'    => \Elementor\Controls_Manager::GALLERY,
				'default' => [],
			]
		);

		$this->add_control(
			'gallery_groups',
			[
				'label'   => __( 'Gallery Groups', 'photoGallery' ),
				'type'    => \Elementor\Controls_Manager::REPEATER,
				'fields'  => $repeater->get_controls(),
				'default' => [],
			]
		);

		$this->add_control(
			'thumb_size',
			[
				'label'   => __( 'Thumbnail Size', 'photoGallery' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'large',
				'options' => [
					'thumbnail'    => __( 'Thumbnail', 'photoGallery' ),
					'medium'       => __( 'Medium', 'photoGallery' ),
					'medium_large' => __( 'Medium Large', 'photoGallery' ),
					'large'        => __( 'Large', 'photoGallery' ),
					'full'         => __( 'Full', 'photoGallery' ),
				],
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings   = $this->get_settings_for_display();
		$all_ids    = [];
		$per_page   = 12;
		$thumb_size = ! empty( $settings['thumb_size'] ) ? $settings['thumb_size'] : 'large';

		if ( ! empty( $settings['gallery_groups'] ) ) {
			foreach ( $settings['gallery_groups'] as $group ) {
				if ( ! empty( $group['gallery_images'] ) && is_array( $group['gallery_images'] ) ) {
					foreach ( $group['gallery_images'] as $img ) {
						if ( isset( $img['id'] ) && $img['id'] ) {
							$all_ids[] = (int) $img['id'];
						} elseif ( isset( $img['url'] ) && $img['url'] ) {
							$maybe_id = attachment_url_to_postid( $img['url'] );
							if ( $maybe_id ) $all_ids[] = (int) $maybe_id;
						}
					}
				}
			}
		}

		if ( empty( $all_ids ) ) return;

		$token = 'pgw_' . wp_generate_uuid4();
		set_transient( $token, $all_ids, 6 * HOUR_IN_SECONDS );

		$nonce     = wp_create_nonce( 'pgw_load_more' );
		$total     = count( $all_ids );
		$initial   = array_slice( $all_ids, 0, $per_page );
		$has_more  = $total > $per_page;
		$next_off  = $per_page;

		echo '<div class="custom-gallery pgw-wrap"
				data-pgw="1"
				data-token="' . esc_attr( $token ) . '"
				data-nonce="' . esc_attr( $nonce ) . '"
				data-per-page="' . esc_attr( $per_page ) . '"
				data-offset="' . esc_attr( $next_off ) . '"
				data-thumb-size="' . esc_attr( $thumb_size ) . '">';

		echo '<div class="pgw-items aux-gallery-container">';
		foreach ( $initial as $id ) {
			$thumb = wp_get_attachment_image_src( $id, $thumb_size );
			$full  = wp_get_attachment_image_src( $id, 'full' );
			$title = wp_get_attachment_caption( $id );
			if ( ! $title ) { $title = get_post_meta( $id, '_wp_attachment_image_alt', true ); }
			if ( $thumb && $full ) {
				echo '<div class="gallery-item aux-hover-active aux-iso-item"><div class="aux-frame-mask-plain aux-frame-ratio">';
				echo '<a data-elementor-open-lightbox="no" class="pgw-item aux-frame-darken" href="' . esc_url( $full[0] ) . '" data-title="' . esc_attr( $title ) . '">';
				echo '<div class="aux-hover-scale-circle-plus2"><span class="aux-symbol-plus"></span><span class="aux-symbol-circle"></span></div>';
				echo '<img src="' . esc_url( $thumb[0] ) . '" loading="lazy" alt="' . esc_attr( $title ) . '" />';
				echo '</a>';
				echo '</div></div>';
			}
		}
		echo '</div>';

		if ( $has_more ) {
			echo '<div class="pgw-sentinel" aria-hidden="true"></div>';
		}

		echo '<div class="pgw-loader" style="display:none;">' . esc_html__( 'Loading…', 'photoGallery' ) . '</div>';
		echo '</div>';
	}

	protected function _content_template() {}
}
