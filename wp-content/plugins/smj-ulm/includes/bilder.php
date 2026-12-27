<?php
/**
 * Bilder aus der neuesten Zeltlager-Galerie für Diashow und Instagram-Vorschau.
 *
 * @package SMJ_Ulm
 */

defined( 'ABSPATH' ) || exit;

/**
 * Auswahl aus der neuesten Bildergalerie eines Zeltlagers (Kategorie "Zeltlager Galerie"),
 * gleichmäßig über die Galerie verteilt. Querformate haben Vorrang, weil sie in der Diashow
 * nicht stark beschnitten werden.
 *
 * @param int   $anzahl  Anzahl der Bilder.
 * @param float $versatz Verschiebung zwischen 0 und 1, damit zwei Bereiche verschiedene Bilder zeigen.
 * @return int[] Bild-IDs; leer, wenn es keine passende Galerie gibt.
 */
function smj_ulm_zeltlager_bilder( $anzahl = 6, $versatz = 0.0 ) {
	$galerien = get_posts(
		array(
			'post_type'      => 'post',
			'posts_per_page' => 3,
			'category_name'  => 'zetlager-galerie',
		)
	);

	foreach ( $galerien as $galerie ) {
		preg_match_all( '/\bwp-image-(\d+)/', $galerie->post_content, $m );
		$ids = array_map( 'intval', $m[1] );
		if ( preg_match_all( '/\[gallery[^\]]*\bids="([\d,\s]+)"/', $galerie->post_content, $m ) ) {
			$ids = array_merge( $ids, wp_parse_id_list( implode( ',', $m[1] ) ) );
		}
		$ids = array_values( array_unique( $ids ) );
		if ( ! $ids ) {
			continue;
		}
		_prime_post_caches( $ids, false, true );
		$ids  = array_values( array_filter( $ids, 'wp_attachment_is_image' ) );
		$quer = array_values(
			array_filter(
				$ids,
				static function ( $id ) {
					$meta = wp_get_attachment_metadata( $id );
					return ! empty( $meta['width'] ) && ! empty( $meta['height'] ) && $meta['width'] > $meta['height'];
				}
			)
		);
		$ids = count( $quer ) >= $anzahl ? $quer : $ids;
		if ( count( $ids ) < $anzahl ) {
			continue;
		}
		$schritt = count( $ids ) / $anzahl;
		return array_map( static fn( $i ) => $ids[ (int) floor( ( $i + $versatz ) * $schritt ) ], range( 0, $anzahl - 1 ) );
	}
	return array();
}
