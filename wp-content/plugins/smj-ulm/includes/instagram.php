<?php
/**
 * Block "Instagram": Bilder und Link zum Profil.
 *
 * Ohne weitere Einrichtung zeigt der Block Bilder aus der eigenen Mediathek und verlinkt auf das
 * Profil. Dabei wird nichts von Instagram geladen, es ist also keine Einwilligung nötig.
 *
 * Ist das Plugin "Smash Balloon Social Photo Feed" (instagram-feed) installiert und mit dem
 * Konto verbunden, erscheinen stattdessen automatisch die neuesten Instagram-Beiträge.
 *
 * @package SMJ_Ulm
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'smj_ulm_register_instagram' );

/**
 * Registriert den Block. Die Editor-Oberfläche steht in assets/bloecke.js.
 */
function smj_ulm_register_instagram() {
	register_block_type(
		'smj/instagram',
		array(
			'api_version'     => 3,
			'title'           => 'Instagram',
			'category'        => 'widgets',
			'editor_script'   => 'smj-ulm-bloecke',
			'render_callback' => 'smj_ulm_render_instagram',
			'supports'        => array( 'align' => array( 'wide', 'full' ) ),
			'attributes'      => array(
				'profil'       => array(
					'type'    => 'string',
					'default' => 'smj_ulm',
				),
				'ueberschrift' => array(
					'type'    => 'string',
					'default' => 'Folg uns auf Instagram',
				),
				'text'         => array(
					'type'    => 'string',
					'default' => 'Bilder und Storys von Zeltlager, Wochenenden und Gruppenstunden.',
				),
				'bilder'       => array(
					'type'    => 'array',
					'default' => array(),
					'items'   => array( 'type' => 'object' ),
				),
				'align'        => array( 'type' => 'string' ),
			),
		)
	);
}

/**
 * Feed von Smash Balloon, sofern das Plugin mit einem Instagram-Konto verbunden ist.
 *
 * @return int ID des ersten Feeds oder 0.
 */
function smj_ulm_instagram_feed() {
	global $wpdb;
	$quellen = $wpdb->prefix . 'sbi_sources';
	$feeds   = $wpdb->prefix . 'sbi_feeds';
	if ( ! shortcode_exists( 'instagram-feed' ) || ! smj_ulm_table_exists( $quellen ) || ! smj_ulm_table_exists( $feeds ) ) {
		return 0;
	}
	if ( ! $wpdb->get_var( "SELECT COUNT(*) FROM {$quellen}" ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return 0;
	}
	return (int) $wpdb->get_var( "SELECT MIN(id) FROM {$feeds}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * Bilder, solange keine ausgewählt sind: vier Bilder aus der neuesten Zeltlager-Galerie,
 * sonst die Beitragsbilder der neuesten Beiträge.
 *
 * @return int[] Bild-IDs.
 */
function smj_ulm_instagram_standardbilder() {
	$galerie = get_posts(
		array(
			'post_type'      => 'post',
			'posts_per_page' => 1,
			'category_name'  => 'zetlager-galerie',
		)
	);
	if ( $galerie && preg_match_all( '/\bwp-image-(\d+)/', $galerie[0]->post_content, $m ) ) {
		$ids = array_values( array_filter( array_unique( array_map( 'intval', $m[1] ) ), 'wp_attachment_is_image' ) );
		if ( count( $ids ) >= 4 ) {
			// Über die ganze Galerie verteilt, damit nicht vier fast gleiche Bilder erscheinen.
			$schritt = count( $ids ) / 4;
			return array_map( static fn( $i ) => $ids[ (int) floor( $i * $schritt ) ], range( 0, 3 ) );
		}
	}
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'posts_per_page' => 4,
			'fields'         => 'ids',
			'meta_key'       => '_thumbnail_id',
		)
	);
	return array_values( array_filter( array_map( 'get_post_thumbnail_id', $posts ), 'wp_attachment_is_image' ) );
}

/**
 * Ausgabe des Blocks.
 *
 * @param array $attributes Block-Attribute.
 * @return string
 */
function smj_ulm_render_instagram( $attributes ) {
	$profil = preg_replace( '/[^A-Za-z0-9._]/', '', (string) ( $attributes['profil'] ?? '' ) );
	if ( '' === $profil ) {
		return '';
	}
	$url = 'https://www.instagram.com/' . $profil . '/';

	$inhalt = '';
	$feed   = smj_ulm_instagram_feed();
	if ( $feed ) {
		$inhalt = '<div class="smj-instagram__feed">' . do_shortcode( '[instagram-feed feed=' . $feed . ' num=4 cols=4 colsmobile=2 showheader=false showbutton=false showfollow=false]' ) . '</div>';
	} else {
		$ids = array_filter( array_map( static fn( $b ) => (int) ( $b['id'] ?? 0 ), (array) ( $attributes['bilder'] ?? array() ) ), 'wp_attachment_is_image' );
		foreach ( array_slice( $ids ?: smj_ulm_instagram_standardbilder(), 0, 8 ) as $id ) {
			$inhalt .= wp_get_attachment_image(
				$id,
				'medium_large',
				false,
				array(
					'class'   => 'smj-instagram__bild',
					'alt'     => '',
					'loading' => 'lazy',
					'sizes'   => '(max-width: 700px) 45vw, 280px',
				)
			);
		}
		// Die Bilder führen gemeinsam zum Profil; für Screenreader reicht der Button.
		$inhalt = $inhalt ? '<a class="smj-instagram__bilder" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">' . $inhalt . '</a>' : '';
	}

	$icon = '<svg class="smj-instagram__icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r="0.6" fill="currentColor"/></svg>';

	return '<section ' . get_block_wrapper_attributes( array( 'class' => 'smj-instagram' ) ) . '>'
		. '<div class="smj-instagram__kopf"><div><p class="smj-eyebrow">@' . esc_html( $profil ) . '</p>'
		. '<h2 class="smj-instagram__titel">' . esc_html( $attributes['ueberschrift'] ?? '' ) . '</h2>'
		. ( ! empty( $attributes['text'] ) ? '<p class="smj-instagram__text">' . esc_html( $attributes['text'] ) . '</p>' : '' ) . '</div>'
		. '<a class="smj-button" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . $icon . 'Zum Profil<span class="screen-reader-text"> auf Instagram (neues Fenster)</span></a></div>'
		. $inhalt . '</section>';
}
