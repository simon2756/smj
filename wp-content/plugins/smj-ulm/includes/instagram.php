<?php
/**
 * Block "Instagram": Vorschau der neuesten Beiträge des Profils.
 *
 * Die Vorschau ist das offizielle Einbettungsfenster von Instagram; es braucht weder ein
 * Business-Konto noch Zugangsdaten. Weil dabei Daten an Instagram gehen, lädt es erst nach einem
 * Klick. Bis dahin sind Bilder aus der eigenen Mediathek zu sehen. Die Zustimmung merkt sich
 * der Browser (assets/instagram.js) und lässt sich dort auch zurücknehmen.
 *
 * @package SMJ_Ulm
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'smj_ulm_register_instagram' );

/**
 * Registriert den Block. Die Editor-Oberfläche steht in assets/bloecke.js.
 */
function smj_ulm_register_instagram() {
	wp_register_script(
		'smj-ulm-instagram',
		SMJ_ULM_URL . 'assets/instagram.js',
		array(),
		SMJ_ULM_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	register_block_type(
		'smj/instagram',
		array(
			'api_version'     => 3,
			'title'           => 'Instagram',
			'category'        => 'widgets',
			'editor_script'   => 'smj-ulm-bloecke',
			'view_script'     => 'smj-ulm-instagram',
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
					'default' => 'Hier siehst du, was bei uns gerade los ist: Zeltlager, Wochenenden und Gruppenstunden.',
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
 * Bilder, solange keine ausgewählt sind: sechs Bilder aus der neuesten Zeltlager-Galerie,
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
		if ( count( $ids ) >= 6 ) {
			// Über die ganze Galerie verteilt, damit nicht lauter fast gleiche Bilder erscheinen.
			$schritt = count( $ids ) / 6;
			return array_map( static fn( $i ) => $ids[ (int) floor( $i * $schritt ) ], range( 0, 5 ) );
		}
	}
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'posts_per_page' => 6,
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

	$ids     = array_filter( array_map( static fn( $b ) => (int) ( $b['id'] ?? 0 ), (array) ( $attributes['bilder'] ?? array() ) ), 'wp_attachment_is_image' );
	$kacheln = '';
	foreach ( array_slice( $ids ?: smj_ulm_instagram_standardbilder(), 0, 6 ) as $id ) {
		$kacheln .= wp_get_attachment_image(
			$id,
			'medium_large',
			false,
			array(
				'class'   => 'smj-instagram__bild',
				'alt'     => '',
				'loading' => 'lazy',
				'sizes'   => '180px',
			)
		);
	}

	$icon = '<svg class="smj-instagram__icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r="0.6" fill="currentColor"/></svg>';

	return '<section ' . get_block_wrapper_attributes( array( 'class' => 'smj-instagram' ) ) . '>'
		. '<div class="smj-instagram__text">'
		. '<p class="smj-instagram__profil">' . $icon . '@' . esc_html( $profil ) . '</p>'
		. '<h2 class="smj-instagram__titel">' . esc_html( $attributes['ueberschrift'] ?? '' ) . '</h2>'
		. ( ! empty( $attributes['text'] ) ? '<p>' . esc_html( $attributes['text'] ) . '</p>' : '' )
		. '<a class="smj-button" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">Jetzt folgen<span class="screen-reader-text"> auf Instagram (neues Fenster)</span></a>'
		. '<button type="button" class="smj-instagram__aus" hidden>Instagram-Vorschau wieder ausschalten</button>'
		. '</div>'
		. '<div class="smj-instagram__fenster" data-src="' . esc_url( $url . 'embed/' ) . '" data-titel="' . esc_attr( 'Neueste Instagram-Beiträge von ' . $profil ) . '">'
		. '<div class="smj-instagram__vorschau">'
		. '<div class="smj-instagram__kacheln" aria-hidden="true">' . $kacheln . '</div>'
		. '<div class="smj-instagram__frage">'
		. '<button type="button" class="smj-button smj-button--fire smj-instagram__laden">Neueste Beiträge anzeigen</button>'
		. '<p>Beim Anzeigen werden Daten an Instagram (Meta) übertragen.</p>'
		. '</div></div></div></section>';
}
