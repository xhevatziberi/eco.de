<?php
namespace ElementorEco\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reusable version of the event impressions gallery.
 * Event pages continue to use their existing theme template.
 */
class EventImpressions extends Widget_Base {

	public function get_name() {
		return 'eco-event-impressions';
	}

	public function get_title() {
		return __( 'Event Impressions', 'elementor-eco' );
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_categories() {
		return [ 'eco' ];
	}

	public function get_style_depends() {
		return [ 'eco-event-impressions-style' ];
	}

	// Selected/current event content can change without editing this widget.
	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function register_controls() {
		$this->start_controls_section(
			'gallery_section',
			[
				'label' => __( 'Images', 'elementor-eco' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'image_source',
			[
				'label'   => __( 'Image Source', 'elementor-eco' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'manual',
				'options' => [
					'manual'   => __( 'Elementor Gallery', 'elementor-eco' ),
					'current'  => __( 'Current Event', 'elementor-eco' ),
					'selected' => __( 'Selected Event', 'elementor-eco' ),
				],
			]
		);

		$this->add_control(
			'manual_gallery',
			[
				'label'     => __( 'Choose Images', 'elementor-eco' ),
				'type'      => Controls_Manager::GALLERY,
				'default'   => [],
				'condition' => [ 'image_source' => 'manual' ],
			]
		);

		$this->add_control(
			'event_id',
			[
				'label'       => __( 'Select Event', 'elementor-eco' ),
				'type'        => Controls_Manager::SELECT2,
				'label_block' => true,
				'multiple'    => false,
				'options'     => $this->get_event_options(),
				'condition'   => [ 'image_source' => 'selected' ],
			]
		);

		$this->add_control(
			'image_limit',
			[
				'label'       => __( 'Maximum Images', 'elementor-eco' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 6,
				'min'         => 0,
				'step'        => 1,
				'description' => __( 'Use 0 to display all selected images.', 'elementor-eco' ),
			]
		);

		$this->add_control(
			'image_size',
			[
				'label'   => __( 'WordPress Image Size', 'elementor-eco' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'medium_large',
				'options' => [
					'medium_large' => __( 'Medium Large', 'elementor-eco' ),
					'large'        => __( 'Large', 'elementor-eco' ),
					'full'         => __( 'Full', 'elementor-eco' ),
				],
			]
		);

		$this->add_control(
			'gallery_layout',
			[
				'label'   => __( 'Layout', 'elementor-eco' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'mosaic',
				'options' => [
					'mosaic' => __( 'Event Mosaic', 'elementor-eco' ),
					'grid'   => __( 'Uniform Grid', 'elementor-eco' ),
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'heading_section',
			[
				'label' => __( 'Heading', 'elementor-eco' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'show_heading',
			[
				'label'        => __( 'Show Heading', 'elementor-eco' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'heading_source',
			[
				'label'       => __( 'Heading Source', 'elementor-eco' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'source',
				'options'     => [
					'source' => __( 'Default / Event Heading', 'elementor-eco' ),
					'custom' => __( 'Custom Heading', 'elementor-eco' ),
				],
				'description' => __( 'Use the event heading automatically or enter your own heading.', 'elementor-eco' ),
				'condition'   => [ 'show_heading' => 'yes' ],
			]
		);

		$this->add_control(
			'eyebrow',
			[
				'label'       => __( 'Eyebrow', 'elementor-eco' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Atmosphere', 'elementor-eco' ),
				'label_block' => true,
				'condition'   => [ 'show_heading' => 'yes', 'heading_source' => 'custom' ],
			]
		);

		$this->add_control(
			'heading_title',
			[
				'label'       => __( 'Title', 'elementor-eco' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Insights into our events', 'elementor-eco' ),
				'label_block' => true,
				'condition'   => [ 'show_heading' => 'yes', 'heading_source' => 'custom' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'album_section',
			[
				'label' => __( 'Album Button', 'elementor-eco' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'show_album_button',
			[
				'label'        => __( 'Show Album Button', 'elementor-eco' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'For event sources, the album link and label are read from the event.', 'elementor-eco' ),
			]
		);

		$this->add_control(
			'album_link',
			[
				'label'       => __( 'Album URL', 'elementor-eco' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://www.flickr.com/...',
				'default'     => [ 'url' => '', 'is_external' => true ],
				'options'     => [ 'url', 'is_external', 'nofollow' ],
				'condition'   => [ 'show_album_button' => 'yes', 'image_source' => 'manual' ],
			]
		);

		$this->add_control(
			'album_label',
			[
				'label'       => __( 'Button Text', 'elementor-eco' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'View Flickr album', 'elementor-eco' ),
				'label_block' => true,
				'condition'   => [ 'show_album_button' => 'yes', 'image_source' => 'manual' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'gallery_style',
			[
				'label' => __( 'Gallery', 'elementor-eco' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'gallery_gap',
			[
				'label'      => __( 'Gap', 'elementor-eco' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'default'    => [ 'size' => 14, 'unit' => 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
				'selectors'  => [ '{{WRAPPER}} .eco-event-impressions' => '--eco-impressions-gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'row_height',
			[
				'label'      => __( 'Row Height (Desktop / Tablet)', 'elementor-eco' ),
				'type'       => Controls_Manager::SLIDER,
				'devices'    => [ 'desktop', 'tablet' ],
				'size_units' => [ 'px' ],
				'default'    => [ 'size' => 160, 'unit' => 'px' ],
				'range'      => [ 'px' => [ 'min' => 80, 'max' => 500 ] ],
				'selectors'  => [ '{{WRAPPER}} .eco-event-impressions' => '--eco-impressions-row-height: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'image_radius',
			[
				'label'      => __( 'Image Border Radius', 'elementor-eco' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'default'    => [ 'size' => 8, 'unit' => 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
				'selectors'  => [ '{{WRAPPER}} .eco-event-impressions' => '--eco-impressions-radius: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'background_color',
			[
				'label'     => __( 'Background Color', 'elementor-eco' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .eco-event-impressions' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'heading_style',
			[
				'label' => __( 'Heading', 'elementor-eco' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'eyebrow_color',
			[
				'label'     => __( 'Eyebrow Color', 'elementor-eco' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#c2cf00',
				'selectors' => [ '{{WRAPPER}} .eco-event-impressions__eyebrow' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'eyebrow_typography',
				'label'    => __( 'Eyebrow Typography', 'elementor-eco' ),
				'selector' => '{{WRAPPER}} .eco-event-impressions__eyebrow',
			]
		);

		$this->add_control(
			'title_color',
			[
				'label'     => __( 'Title Color', 'elementor-eco' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1d1d1f',
				'selectors' => [ '{{WRAPPER}} .eco-event-impressions__title' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'title_typography',
				'label'    => __( 'Title Typography', 'elementor-eco' ),
				'selector' => '{{WRAPPER}} .eco-event-impressions__title',
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'button_style',
			[
				'label' => __( 'Album Button', 'elementor-eco' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'button_background',
			[
				'label'     => __( 'Background Color', 'elementor-eco' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#c2cf00',
				'selectors' => [ '{{WRAPPER}} .eco-event-impressions' => '--eco-impressions-button-bg: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'button_color',
			[
				'label'     => __( 'Text Color', 'elementor-eco' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111111',
				'selectors' => [ '{{WRAPPER}} .eco-event-impressions' => '--eco-impressions-button-color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .eco-event-impressions__button',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Only published, unprotected events can be picked for a reusable gallery.
	 * Include all languages so copied WPML selections remain valid in the editor.
	 */
	private function get_event_options(): array {
		$options = [];
		foreach ( get_posts( [
			'post_type'              => 'event',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'has_password'           => false,
			'suppress_filters'       => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		] ) as $event ) {
			$options[ $event->ID ] = sprintf( '%s (#%d)', html_entity_decode( wp_strip_all_tags( $event->post_title ), ENT_QUOTES, 'UTF-8' ), $event->ID );
		}

		return $options;
	}

	private function is_editor(): bool {
		return \Elementor\Plugin::instance()->editor->is_edit_mode();
	}

	private function get_event_id( array $settings ): int {
		$source = $settings['image_source'] ?? 'manual';

		if ( 'selected' === $source ) {
			$value = $settings['event_id'] ?? 0;
			$id = is_numeric( $value ) && (int) $value > 0 ? (int) $value : 0;
			if ( $id ) {
				// Prefer a translation when it exists; keep the selected source otherwise.
				$id = absint( apply_filters( 'wpml_object_id', $id, 'event', true ) );
			}
		} elseif ( 'current' === $source ) {
			$id = 0;
			foreach ( [ get_the_ID(), get_queried_object_id() ] as $candidate ) {
				if ( $candidate && 'event' === get_post_type( $candidate ) ) {
					$id = (int) $candidate;
					break;
				}
			}
		} else {
			return 0;
		}

		$event = $id ? get_post( $id ) : null;
		if ( ! $event || 'event' !== $event->post_type || post_password_required( $event ) ) {
			return 0;
		}

		if ( 'publish' === $event->post_status ) {
			// Do not make a password-protected event reusable on a public page,
			// even for visitors who happen to have its password cookie.
			return '' === $event->post_password || 'current' === $source ? $id : 0;
		}

		// Current-event previews may display an unpublished event only to editors.
		if ( 'current' === $source && in_array( $event->post_status, [ 'draft', 'pending', 'future', 'private' ], true )
			&& ( is_preview() || $this->is_editor() ) && current_user_can( 'edit_post', $id ) ) {
			return $id;
		}

		return 0;
	}

	private function event_field( string $name, int $event_id, $default = '' ) {
		if ( function_exists( 'eco_event_get_field' ) ) {
			return eco_event_get_field( $name, $event_id, $default );
		}

		$value = function_exists( 'get_field' ) ? get_field( $name, $event_id ) : get_post_meta( $event_id, $name, true );
		return null === $value || false === $value || '' === $value ? $default : $value;
	}

	private function default_heading(): array {
		return [
			'eyebrow' => __( 'Atmosphere', 'elementor-eco' ),
			'title'   => __( 'Insights into our events', 'elementor-eco' ),
		];
	}

	private function get_heading( array $settings, int $event_id ): array {
		if ( 'yes' !== ( $settings['show_heading'] ?? 'yes' ) ) {
			return [ 'eyebrow' => '', 'title' => '' ];
		}

		if ( 'custom' === ( $settings['heading_source'] ?? 'source' ) ) {
			return [
				'eyebrow' => trim( (string) ( $settings['eyebrow'] ?? '' ) ),
				'title'   => trim( (string) ( $settings['heading_title'] ?? '' ) ),
			];
		}

		$heading = $this->default_heading();
		if ( $event_id && function_exists( 'eco_event_get_section_heading' ) ) {
			return eco_event_get_section_heading( 'impressions', $event_id );
		}

		if ( $event_id ) {
			foreach ( [ 'eyebrow', 'title' ] as $key ) {
				$value = trim( (string) $this->event_field( 'impressions_section_' . $key, $event_id ) );
				if ( '' !== $value ) {
					$heading[ $key ] = $value;
				}
			}
		}

		return $heading;
	}

	private function safe_url( $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$url = esc_url_raw( trim( $value ), [ 'http', 'https' ] );
		return preg_match( '~^https?://~i', $url ) && wp_parse_url( $url, PHP_URL_HOST ) ? $url : '';
	}

	private function get_album( array $settings, int $event_id ): array {
		$empty = [ 'url' => '', 'label' => '', 'external' => false, 'nofollow' => false ];

		if ( 'yes' !== ( $settings['show_album_button'] ?? 'yes' ) ) {
			return $empty;
		}

		if ( $event_id ) {
			$url      = $this->safe_url( $this->event_field( 'impressions_flickr_url', $event_id ) );
			$label    = trim( (string) $this->event_field( 'impressions_flickr_label', $event_id ) );
			$external = true;
			$nofollow = false;
		} else {
			$link     = $settings['album_link'] ?? [];
			$url      = $this->safe_url( $link['url'] ?? '' );
			$label    = trim( (string) ( $settings['album_label'] ?? '' ) );
			$external = ! empty( $link['is_external'] );
			$nofollow = ! empty( $link['nofollow'] );
		}

		if ( ! $url ) {
			return $empty;
		}

		return [
			'url'      => $url,
			'label'    => $label ?: __( 'View Flickr album', 'elementor-eco' ),
			'external' => $external,
			'nofollow' => $nofollow,
		];
	}

	/**
	 * Handle Elementor gallery rows, SCF image arrays, raw attachment IDs, and
	 * URL-only galleries without creating empty grid items for missing images.
	 */
	private function render_image( $image, string $size ): string {
		$id  = 0;
		$url = '';
		$alt = null;

		if ( is_numeric( $image ) ) {
			$id = (int) $image;
		} elseif ( is_string( $image ) ) {
			$url = $this->safe_url( $image );
		} elseif ( is_array( $image ) ) {
			$id  = (int) ( $image['ID'] ?? $image['id'] ?? 0 );
			$url = $this->safe_url( $image['sizes'][ $size ] ?? '' ) ?: $this->safe_url( $image['url'] ?? '' );
			$alt = isset( $image['alt'] ) && is_string( $image['alt'] ) ? sanitize_text_field( $image['alt'] ) : null;
		}

		if ( $id > 0 && wp_attachment_is_image( $id ) ) {
			$attrs = [
				'class'    => 'eco-event-impressions__image',
				'loading'  => 'lazy',
				'decoding' => 'async',
			];
			if ( null !== $alt ) {
				$attrs['alt'] = $alt;
			}
			$html = wp_get_attachment_image( $id, $size, false, $attrs );
			if ( $html ) {
				return $html;
			}
		}

		if ( ! $url ) {
			return '';
		}

		return sprintf(
			'<img class="eco-event-impressions__image" src="%s" alt="%s" loading="lazy" decoding="async">',
			esc_url( $url ),
			esc_attr( $alt ?? '' )
		);
	}

	private function get_image_html( $images, string $size, int $limit ): array {
		if ( ! is_array( $images ) ) {
			return [];
		}

		if ( ! in_array( $size, [ 'medium_large', 'large', 'full' ], true ) ) {
			$size = 'medium_large';
		}
		$html = [];
		foreach ( $images as $image ) {
			$item = $this->render_image( $image, $size );
			if ( '' === $item ) {
				continue;
			}
			$html[] = $item;
			if ( $limit > 0 && count( $html ) >= $limit ) {
				break;
			}
		}
		return $html;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$source   = $settings['image_source'] ?? 'manual';
		$event_id = $this->get_event_id( $settings );

		if ( 'manual' !== $source && ! $event_id ) {
			$this->render_editor_placeholder();
			return;
		}

		$images = $event_id ? $this->event_field( 'impressions', $event_id, [] ) : ( $settings['manual_gallery'] ?? [] );
		$images = $this->get_image_html( $images, $settings['image_size'] ?? 'medium_large', max( 0, (int) ( $settings['image_limit'] ?? 6 ) ) );
		$album  = $this->get_album( $settings, $event_id );
		if ( ! $images && ! $album['url'] ) {
			$this->render_editor_placeholder();
			return;
		}

		$heading = $this->get_heading( $settings, $event_id );
		$layout  = 'grid' === ( $settings['gallery_layout'] ?? '' ) ? 'grid' : 'mosaic';
		?>
		<div class="eco-event-impressions eco-event-impressions--<?php echo esc_attr( $layout ); ?>">
			<?php if ( $heading['eyebrow'] || $heading['title'] ) : ?>
				<div class="eco-event-impressions__heading">
					<?php if ( $heading['eyebrow'] ) : ?>
						<div class="eco-event-impressions__eyebrow"><?php echo esc_html( $heading['eyebrow'] ); ?></div>
					<?php endif; ?>
					<?php if ( $heading['title'] ) : ?>
						<h2 class="eco-event-impressions__title"><?php echo esc_html( $heading['title'] ); ?></h2>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $images ) : ?>
				<div class="eco-event-impressions__gallery" data-image-count="<?php echo esc_attr( count( $images ) ); ?>">
					<?php foreach ( $images as $image ) : ?>
						<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress image markup or escaped URL/alt. ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( $album['url'] ) : ?>
				<div class="eco-event-impressions__actions">
					<?php
					$rel = [];
					if ( $album['external'] ) {
						$rel = [ 'noopener', 'noreferrer' ];
					}
					if ( $album['nofollow'] ) {
						$rel[] = 'nofollow';
					}
					?>
					<a class="eco-event-impressions__button" href="<?php echo esc_url( $album['url'] ); ?>"<?php if ( $album['external'] ) : ?> target="_blank"<?php endif; ?><?php if ( $rel ) : ?> rel="<?php echo esc_attr( implode( ' ', $rel ) ); ?>"<?php endif; ?>>
						<span class="eco-event-impressions__arrow" aria-hidden="true">→</span>
						<?php echo esc_html( $album['label'] ); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_editor_placeholder() {
		if ( $this->is_editor() ) {
			echo '<div class="eco-event-impressions__empty">' . esc_html__( 'Add images or choose an event with impressions.', 'elementor-eco' ) . '</div>';
		}
	}
}
