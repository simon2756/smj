<?php
/**
 * Assistent "Seiten verbessern" (Werkzeuge → SMJ: Seiten verbessern).
 *
 * Trägt Textkorrekturen und neu gestaltete Seiteninhalte mit einem Klick ein. Jede Änderung wird
 * vorher angezeigt und lässt sich über die Revisionen der Seite rückgängig machen. Außerdem
 * setzt der Assistent Vorlagen zurück, die im Website-Editor gespeichert wurden und deshalb
 * die Vorlagen des Themes verdecken.
 *
 * @package SMJ_Ulm
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'smj_ulm_verbesserungen_menu' );
add_action( 'admin_post_smj_ulm_verbessern', 'smj_ulm_verbessern' );
add_action( 'admin_notices', 'smj_ulm_verbesserungen_hinweis' );

/**
 * Menüpunkt unter "Werkzeuge".
 */
function smj_ulm_verbesserungen_menu() {
	add_management_page( 'SMJ: Seiten verbessern', 'SMJ: Seiten verbessern', 'manage_options', 'smj-verbesserungen', 'smj_ulm_verbesserungen_seite' );
}

/**
 * Alle Verbesserungen.
 *
 * - seite:  letzter Teil der Adresse
 * - text:   Muster => Ersatz (regulärer Ausdruck); Muster dürfen nur die alte Fassung treffen
 * - titel:  neuer Seitentitel
 * - karte:  [Kartentitel, Feldname, Wert] für ein Feld in einer Gruppen- oder Kreiskarte
 * - inhalt: Funktion, die den kompletten neuen Seiteninhalt liefert
 *
 * @return array[]
 */
function smj_ulm_verbesserungen() {
	// Leerzeichen und Striche stehen je nach Editor als Zeichen oder als HTML-Code im Text.
	$leer   = '(?:\s|&nbsp;|\xC2\xA0)';
	$strich = '(?:-|–|&#8211;|&ndash;|\\\\u2013)';

	return array(
		'termine-neu'        => array(
			'seite'  => 'termine',
			'was'    => 'Seite neu aufbauen: Abo-Box mit gleichmäßigen Buttons, darunter eine einzige Liste nach Monaten. Termine mit den Mädels sind mit „gemeinsam mit der MJF“ gekennzeichnet; der extra Abo-Link und der Link zum internen Gesamtkalender entfallen.',
			'inhalt' => 'smj_ulm_inhalt_termine',
		),
		'termine-link'       => array(
			'seite' => 'termine',
			'was'   => 'Anmelde-Button führt zur neuen Übersicht aller offenen Anmeldungen',
			'text'  => array( '#href="(?:https?://[^"/]+)?/category/anmeldung/?"#' => 'href="/anmeldungen/"' ),
		),
		'gruppen-komma'      => array(
			'seite' => 'gruppen',
			'was'   => 'Komma: „kreative Projekte angepackt, aber auch“',
			'text'  => array( '/angepackt aber auch/u' => 'angepackt, aber auch' ),
		),
		'gruppen-jahrgaenge' => array(
			'seite' => 'gruppen',
			'was'   => 'Ben und Tobis Gruppe: Jahrgänge 2010-2013',
			'karte' => array( 'Ben und Tobis Gruppe', 'Jahrg', '2010-2013' ),
		),
		'gruppen-ort'        => array(
			'seite' => 'gruppen',
			'was'   => 'Tippfehler „Bausteten“ → „Baustetten“ (Tims Gruppe)',
			'text'  => array( '/Bausteten\b/u' => 'Baustetten' ),
		),
		'kreise-text'        => array(
			'seite' => 'kreise',
			'was'   => 'Beschreibung: doppeltes „wird“ entfernt, „überregional“ ergänzt, „unser Abteilung“ → „unserer Abteilung“',
			'text'  => array(
				'/und wird im Normalfall wird ein Kreis von ehemals aktiven Personen unser(?:er)? Abteilung geleitet\./u' => 'und wird im Normalfall von ehemals aktiven Personen unserer Abteilung geleitet. Die Kreise sind überregional: Hier treffen sich Jungs aus verschiedenen Orten.',
				'/z\.B dem Zeltlager zusammen/u'        => 'z. B. dem Zeltlager, zusammen',
				"/umfasst 2{$leer}*{$strich}{$leer}*3 Jahrgänge/u" => 'umfasst 2–3 Jahrgänge',
			),
		),
		'kreise-jahr'        => array(
			'seite' => 'kreise',
			'was'   => 'Tippfehler beim 13. Kreis: „1990-19192“ → „1990-1992“',
			'text'  => array( '/19192/' => '1992' ),
		),
		'ite-satz'           => array(
			'seite' => 'ite',
			'was'   => '„die drei Mal jährlich produziert und versandt wird“ gestrichen',
			'text'  => array( '/Diese Abteilungszeitung, die drei Mal jährlich produziert und versandt wird, versucht/u' => 'Diese Abteilungszeitung versucht' ),
		),
		'geschichte-tippfehler' => array(
			'seite' => 'geschichte-abteilung',
			'was'   => 'Tippfehler: „Jungedlichen“, „Schon bereits“, „Renovierungungsarbeiten in Enabeuren“',
			'text'  => array(
				'/Jungedlichen/u'            => 'Jugendlichen',
				'/Schon bereits wenige/u'    => 'Bereits wenige',
				'/Renovierungungsarbeiten/u' => 'Renovierungsarbeiten',
				'/\bEnabeuren\b/u'           => 'Ennabeuren',
			),
		),
		'geschichte-link'    => array(
			'seite' => 'geschichte-abteilung',
			'was'   => 'Link „Hier geht’s zur Geschichte von Schönstatt!“ mit Pfeil davor, ohne Klammern und Leerzeichen',
			'text'  => array( "/\({$leer}*(<a\b[^>]*>){$leer}*Hier geht[’'´]?s zur Geschichte von Schönstatt!{$leer}*<\/a>{$leer}*\)/u" => '<br>$1→ Hier geht’s zur Geschichte von Schönstatt!</a>' ),
		),
		'schoenstatt-link'   => array(
			'seite' => 'geschichte-schoenstatt',
			'was'   => 'Link „Hier geht es zur Geschichte unserer Abteilung!“ mit Pfeil davor, ohne Klammern',
			'text'  => array( "/\({$leer}*(<a\b[^>]*>){$leer}*Hier geht es zur Geschichte unserer Abteilung!{$leer}*<\/a>{$leer}*\)/u" => '<br>$1→ Hier geht es zur Geschichte unserer Abteilung!</a>' ),
		),
		'knigge-neu'         => array(
			'seite'  => 'uebefallknigge',
			'was'    => 'Seite neu gestalten: Regeln mit klaren Zwischenüberschriften, „Üüüüüüüüüüberfall!“, nur noch ein Download-Button. Datum auf 2027 (06.–13.08.) geändert, das Hajk-Datum 10.08. ist entfallen.',
			'inhalt' => 'smj_ulm_inhalt_knigge',
		),
		'team-titel'         => array(
			'seite' => 'zeltlager-team',
			'was'   => 'Überschrift „Zeltlager-Team“',
			'titel' => 'Zeltlager-Team',
		),
		'team-text'          => array(
			'seite' => 'zeltlager-team',
			'was'   => '„Know-how erworben, um eine Woche mit Jugendlichen zu arbeiten“',
			'text'  => array( '/Know-How erworben um eine Woche mit Jugendlichen zu Arbeiten/u' => 'Know-how erworben, um eine Woche mit Jugendlichen zu arbeiten' ),
		),
		'galerien-titel'     => array(
			'seite' => 'bilder-galerien',
			'was'   => 'Überschrift „Zeltlager-Bildergalerien“',
			'titel' => 'Zeltlager-Bildergalerien',
		),
		'zeltlager-jahr'     => array(
			'seite' => 'zeltlager',
			'was'   => 'Zeltlager 2027: Datum „13.08.2026“ → „13.08.2027“ und Verwendungszweck „Lager 2026“ → „Lager 2027“, die 7 in „Zeltlager 2027“ fett',
			'text'  => array(
				'/13\.08\.2026/'                       => '13.08.2027',
				'/(<strong>Zeltlager 202)<\/strong>7/'  => '${1}7</strong>',
				"/(Betreff:(?:{$leer}|<[^>]+>)*)Lager 2026/u" => '${1}Lager 2027',
			),
		),
	);
}

/**
 * Seite zu einer Verbesserung.
 *
 * @param string $slug Letzter Teil der Adresse.
 * @return WP_Post|null
 */
function smj_ulm_seite( $slug ) {
	$seiten = get_posts(
		array(
			'post_type'      => 'page',
			'name'           => $slug,
			'post_status'    => array( 'publish', 'private', 'draft' ),
			'posts_per_page' => 1,
		)
	);
	return $seiten ? $seiten[0] : null;
}

/**
 * Setzt ein Feld in einer Karte ("Ben und Tobis Gruppe" → "Jahrgänge"). Die Karten stehen je nach
 * Seite als Block mit Feldern oder als fertiges HTML im Inhalt; beides wird unterstützt.
 *
 * @param string $inhalt Seiteninhalt.
 * @param array  $karte  Kartentitel, Anfang des Feldnamens, Wert.
 * @return string
 */
function smj_ulm_setze_kartenfeld( $inhalt, $karte ) {
	list( $titel, $feld, $wert ) = $karte;

	// Fertiges HTML: das leere Feld zwischen diesem Kartentitel und der nächsten Karte füllen.
	$html = preg_replace(
		'/(>\s*' . preg_quote( $titel, '/' ) . '\s*<\/h\d>(?:(?!<h\d).)*?<strong>' . $feld . '[^<]*<\/strong>)(?:\s|&nbsp;)*(<\/p>)/su',
		'${1} ' . $wert . '$2',
		$inhalt,
		1,
		$anzahl
	);
	if ( $anzahl ) {
		return $html;
	}

	// Block mit Feldern: Feldname aus dieser oder einer der anderen Karten ableiten.
	$bloecke   = parse_blocks( $inhalt );
	$schluessel = '';
	$suche     = static function ( $liste ) use ( &$suche, &$schluessel, $feld ) {
		foreach ( $liste as $block ) {
			foreach ( array_keys( (array) $block['attrs'] ) as $name ) {
				if ( 0 === stripos( (string) $name, $feld ) ) {
					$schluessel = $name;
					return;
				}
			}
			$suche( $block['innerBlocks'] );
		}
	};
	$suche( $bloecke );
	if ( ! $schluessel ) {
		return $inhalt;
	}
	$geaendert = false;
	$setze     = static function ( &$liste ) use ( &$setze, &$geaendert, $schluessel, $titel, $wert ) {
		foreach ( $liste as &$block ) {
			if ( in_array( $titel, array_filter( (array) $block['attrs'], 'is_string' ), true ) && empty( $block['attrs'][ $schluessel ] ) ) {
				$block['attrs'][ $schluessel ] = $wert;
				$geaendert                     = true;
			}
			$setze( $block['innerBlocks'] );
		}
	};
	$setze( $bloecke );
	return $geaendert ? serialize_blocks( $bloecke ) : $inhalt;
}

/**
 * Wendet eine Verbesserung auf eine Seite an, ohne zu speichern.
 *
 * @param array   $v    Verbesserung.
 * @param WP_Post $post Seite.
 * @return array Geänderte Felder für wp_update_post(); leer, wenn nichts zu tun ist.
 */
function smj_ulm_verbesserung_berechnen( $v, $post ) {
	if ( isset( $v['titel'] ) ) {
		return $post->post_title === $v['titel'] ? array() : array( 'post_title' => $v['titel'] );
	}
	if ( isset( $v['inhalt'] ) ) {
		$neu = call_user_func( $v['inhalt'], $post );
	} elseif ( isset( $v['karte'] ) ) {
		$neu = smj_ulm_setze_kartenfeld( $post->post_content, $v['karte'] );
	} else {
		$neu = preg_replace( array_keys( $v['text'] ), array_values( $v['text'] ), $post->post_content );
	}
	return is_string( $neu ) && '' !== $neu && $neu !== $post->post_content ? array( 'post_content' => $neu ) : array();
}

/**
 * Vorlagen, die im Website-Editor gespeichert wurden. Sie haben Vorrang vor den Dateien des Themes,
 * deshalb sind Verbesserungen aus einem Update dort nicht zu sehen.
 *
 * @return WP_Post[]
 */
function smj_ulm_gespeicherte_vorlagen() {
	if ( 'smj-ulm' !== get_template() ) {
		return array();
	}
	return get_posts(
		array(
			'post_type'      => array( 'wp_template', 'wp_template_part' ),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'tax_query'      => array(
				array(
					'taxonomy' => 'wp_theme',
					'field'    => 'name',
					'terms'    => get_stylesheet(),
				),
			),
		)
	);
}

/**
 * Hauptmenü, in dem der Link zur Übersicht der Anmeldungen noch fehlt.
 *
 * @return int Menü-ID oder 0.
 */
function smj_ulm_menue_ohne_anmeldungen() {
	$menue = (int) ( get_nav_menu_locations()['primary'] ?? 0 );
	$link  = get_post_type_archive_link( 'smj_aktion' );
	if ( ! $menue || ! $link ) {
		return 0;
	}
	foreach ( (array) wp_get_nav_menu_items( $menue ) as $punkt ) {
		if ( untrailingslashit( $punkt->url ) === untrailingslashit( $link ) || ( 'post_type_archive' === $punkt->type && 'smj_aktion' === $punkt->object ) ) {
			return 0;
		}
	}
	return $menue;
}

/**
 * Hinweis im Adminbereich, solange gespeicherte Vorlagen das neue Design verdecken.
 */
function smj_ulm_verbesserungen_hinweis() {
	$screen = get_current_screen();
	if ( ! current_user_can( 'manage_options' ) || ! $screen || ! in_array( $screen->id, array( 'dashboard', 'themes', 'plugins' ), true ) || ! smj_ulm_gespeicherte_vorlagen() ) {
		return;
	}
	echo '<div class="notice notice-info"><p><strong>SMJ Ulm:</strong> Im Website-Editor gespeicherte Vorlagen verdecken das aktuelle Design. '
		. '<a href="' . esc_url( admin_url( 'tools.php?page=smj-verbesserungen' ) ) . '">Ansehen und zurücksetzen</a></p></div>';
}

/**
 * Admin-Seite.
 */
function smj_ulm_verbesserungen_seite() {
	$fertig   = isset( $_GET['fertig'] ) ? absint( $_GET['fertig'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification
	$vorlagen = smj_ulm_gespeicherte_vorlagen();
	$offen    = 0;
	?>
	<div class="wrap">
		<h1>SMJ: Seiten verbessern</h1>
		<p style="max-width: 70ch">Hier trägst du die gesammelten Verbesserungen mit einem Klick in die Seiten ein. Haken bei allem entfernen, was du nicht möchtest.
			Jede Änderung lässt sich auf der jeweiligen Seite unter „Revisionen“ zurücknehmen.</p>
		<?php if ( null !== $fertig ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( 1 === $fertig ? 'Eine Änderung eingetragen.' : $fertig . ' Änderungen eingetragen.' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="smj_ulm_verbessern">
			<?php wp_nonce_field( 'smj_ulm_verbessern' ); ?>

			<?php if ( $vorlagen ) : ?>
				<h2>Gespeicherte Vorlagen</h2>
				<p style="max-width: 70ch">Diese Vorlagen wurden im Website-Editor gespeichert und verdecken deshalb das aktuelle Design. Beim Zurücksetzen gehen dort gemachte Einstellungen verloren, zum Beispiel ausgewählte Diashow-Bilder. Die alte Fassung liegt danach 30 Tage im Papierkorb der Datenbank.</p>
				<?php foreach ( $vorlagen as $vorlage ) : ?>
					<p><label><input type="checkbox" name="vorlage[]" value="<?php echo (int) $vorlage->ID; ?>" checked>
						<?php echo esc_html( ( $vorlage->post_title ?: $vorlage->post_name ) . ' zurücksetzen (zuletzt gespeichert am ' . get_the_modified_date( 'd.m.Y', $vorlage ) . ')' ); ?></label></p>
				<?php endforeach; ?>
				<?php $offen += count( $vorlagen ); ?>
			<?php endif; ?>

			<?php if ( smj_ulm_menue_ohne_anmeldungen() ) : ?>
				<?php ++$offen; ?>
				<h2>Hauptmenü</h2>
				<p><label><input type="checkbox" name="menue" value="1" checked> Menüpunkt „Anmeldungen“ mit der Übersicht aller offenen Anmeldungen ergänzen</label></p>
			<?php endif; ?>

			<h2>Texte und Seiten</h2>
			<table class="widefat striped" style="max-width: 1000px">
				<thead><tr><td class="check-column"></td><th>Seite</th><th>Änderung</th><th>Stand</th></tr></thead>
				<tbody>
				<?php
				foreach ( smj_ulm_verbesserungen() as $id => $v ) :
					$post = smj_ulm_seite( $v['seite'] );
					$tun  = $post && smj_ulm_verbesserung_berechnen( $v, $post );
					$offen += $tun ? 1 : 0;
					?>
					<tr>
						<th class="check-column" scope="row"><?php if ( $tun ) : ?><input type="checkbox" id="smj-<?php echo esc_attr( $id ); ?>" name="punkt[]" value="<?php echo esc_attr( $id ); ?>" checked><?php endif; ?></th>
						<td><?php if ( $post ) : ?><a href="<?php echo esc_url( get_permalink( $post ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $post->post_title ); ?></a><?php else : ?><?php echo esc_html( $v['seite'] ); ?><?php endif; ?></td>
						<td><label for="smj-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $v['was'] ); ?></label></td>
						<td><?php echo $tun ? '<strong>offen</strong>' : ( $post ? 'nichts zu tun' : 'Seite nicht gefunden' ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $offen ) : ?>
				<p><button class="button button-primary button-hero">Ausgewählte Änderungen eintragen</button></p>
			<?php else : ?>
				<p><strong>Alles erledigt.</strong></p>
			<?php endif; ?>
		</form>
	</div>
	<?php
}

/**
 * Trägt die ausgewählten Änderungen ein.
 */
function smj_ulm_verbessern() {
	check_admin_referer( 'smj_ulm_verbessern' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}

	$auswahl  = array_map( 'sanitize_key', (array) wp_unslash( $_POST['punkt'] ?? array() ) );
	$vorlagen = array_map( 'absint', (array) wp_unslash( $_POST['vorlage'] ?? array() ) );
	$anzahl   = 0;

	foreach ( smj_ulm_gespeicherte_vorlagen() as $vorlage ) {
		if ( in_array( $vorlage->ID, $vorlagen, true ) && wp_trash_post( $vorlage->ID ) ) {
			++$anzahl;
		}
	}

	$menue = empty( $_POST['menue'] ) ? 0 : smj_ulm_menue_ohne_anmeldungen();
	if ( $menue ) {
		$punkt = wp_update_nav_menu_item(
			$menue,
			0,
			array(
				'menu-item-title'  => 'Anmeldungen',
				'menu-item-type'   => 'post_type_archive',
				'menu-item-object' => 'smj_aktion',
				'menu-item-status' => 'publish',
			)
		);
		$anzahl += is_wp_error( $punkt ) ? 0 : 1;
	}

	foreach ( smj_ulm_verbesserungen() as $id => $v ) {
		if ( ! in_array( $id, $auswahl, true ) ) {
			continue;
		}
		$post = smj_ulm_seite( $v['seite'] );
		$neu  = $post ? smj_ulm_verbesserung_berechnen( $v, $post ) : array();
		if ( ! $neu ) {
			continue;
		}
		// Die bisherige Fassung als Revision sichern, falls es noch keine gibt.
		wp_save_post_revision( $post->ID );
		$ergebnis = wp_update_post( wp_slash( array( 'ID' => $post->ID ) + $neu ), true );
		if ( ! is_wp_error( $ergebnis ) ) {
			++$anzahl;
		}
	}

	wp_safe_redirect( admin_url( 'tools.php?page=smj-verbesserungen&fertig=' . $anzahl ) );
	exit;
}

/**
 * Neuer Inhalt der Termine-Seite. Leer, wenn die Seite schon umgestellt ist.
 *
 * @param WP_Post $post Seite.
 * @return string
 */
function smj_ulm_inhalt_termine( $post ) {
	if ( has_block( 'smj/termine', $post ) ) {
		return '';
	}
	// Vorhandene Anleitung weiterverwenden.
	$abo = preg_match( '#(?:https?://[^"\'\s]+)?/wp-content/uploads/[^"\'\s]+\.pdf#i', $post->post_content, $m )
		? ' ' . wp_json_encode( array( 'anleitung' => $m[0], 'align' => 'wide' ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )
		: ' {"align":"wide"}';

	return '<!-- wp:smj/kalender-abo' . $abo . ' /-->' . "\n\n"
		. '<!-- wp:smj/termine {"anzahl":60,"monate":14,"nachMonat":true} /-->' . "\n\n"
		. '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->' . "\n"
		. '<div class="wp-block-buttons"><!-- wp:button -->' . "\n"
		. '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/anmeldungen/">Zu den Anmeldungen</a></div>' . "\n"
		. '<!-- /wp:button --></div>' . "\n" . '<!-- /wp:buttons -->';
}

/**
 * Neuer Inhalt des Überfallknigge: gleiche Regeln, als Karten gegliedert.
 *
 * @param WP_Post $post Seite.
 * @return string Leer, wenn die Seite schon umgestellt ist.
 */
function smj_ulm_inhalt_knigge( $post ) {
	if ( false !== strpos( $post->post_content, 'smj-knigge' ) ) {
		return '';
	}
	$absatz = static fn( $text, $klasse = '' ) => '<!-- wp:paragraph' . ( $klasse ? ' {"className":"' . $klasse . '"}' : '' ) . ' -->' . "\n"
		. '<p' . ( $klasse ? ' class="' . $klasse . '"' : '' ) . '>' . $text . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n";
	$titel  = static fn( $text ) => '<!-- wp:heading -->' . "\n" . '<h2 class="wp-block-heading">' . $text . '</h2>' . "\n" . '<!-- /wp:heading -->' . "\n";
	$gruppe = static fn( $klasse, $inhalt ) => '<!-- wp:group {"className":"' . $klasse . '","layout":{"type":"default"}} -->' . "\n"
		. '<div class="wp-block-group ' . $klasse . '">' . $inhalt . '</div>' . "\n" . '<!-- /wp:group -->' . "\n";

	$verbote = '';
	foreach (
		array(
			'<strong>Zelte einwerfen bei Regen</strong><br>Strengstens untersagt.',
			'<strong>Krafteinsatz</strong><br>Sollte unsere Nachtwache euch zu arg sein, kommuniziert das direkt. Wir wollen euch nicht wehtun.',
			'<strong>Glocke läuten</strong><br>Unsere Zeltlagerglocke begleitet uns seit dem ersten Zeltlager 1970. Damit sie auch die nächsten 55 Jahre übersteht, bitten wir euch, nicht an der Glocke zu läuten.',
			'<strong>Überfall während des Hajks</strong><br>Von Montag auf Dienstag sind wir auf dem Hajk. Da ist leider niemand vor Ort.',
		) as $punkt
	) {
		$verbote .= '<!-- wp:list-item -->' . "\n" . '<li>' . $punkt . '</li>' . "\n" . '<!-- /wp:list-item -->' . "\n";
	}
	$verbote = '<!-- wp:list -->' . "\n" . '<ul class="wp-block-list">' . $verbote . '</ul>' . "\n" . '<!-- /wp:list -->' . "\n";

	$pdf = preg_match( '#(?:https?://[^"\'\s]+)?/wp-content/uploads/[^"\'\s]+\.pdf#i', $post->post_content, $m )
		? '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->' . "\n"
			. '<div class="wp-block-buttons"><!-- wp:button -->' . "\n"
			. '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $m[0] ) . '">Überfallknigge als PDF</a></div>' . "\n"
			. '<!-- /wp:button --></div>' . "\n" . '<!-- /wp:buttons -->' . "\n"
		: '';

	return $absatz( 'Liebe Überfäller,<br>der rote Teppich war ausverkauft, deshalb empfangen wir euch auch dieses Jahr wieder vom <strong>06. bis 13.08.2027</strong> auf dem Bühl. Freut euch auf unser bewährtes All-Inclusive-Programm: Heidegras-Kneippen, eine Schminkoase mit stiftverliebten Kreativköpfen und unermüdlichen Testern sowie ein Getränk aufs Haus – alles liebevoll für euch vorbereitet.', 'smj-knigge__start' )
		. "\n" . $gruppe(
			'smj-knigge',
			$gruppe( 'smj-knigge__karte', $titel( 'Das Ziel' ) . $absatz( 'Das Hauptziel ist es, die Fahne unseres Zeltlagers zu erobern. Selbstverständlich sind auch jegliche andere kreative Ideen herzlich willkommen, solange niemand gefährdet und kein Material zerstört wird.' ) )
			. $gruppe( 'smj-knigge__karte', $titel( 'Zelte einwerfen' ) . $absatz( 'Beim Einschmeißen der Zelte bitten wir euch, euch auf die ältesten Zelte zu beschränken (befinden sich Richtung Pool/Dixi).' ) . $absatz( 'Falls ihr gerne alle Zelte einschmeißen möchtet, seid ihr am Abbausamstag herzlich willkommen.' ) )
			. $gruppe( 'smj-knigge__karte smj-knigge__karte--nicht', $titel( 'Don’ts' ) . $verbote )
			. $gruppe( 'smj-knigge__karte smj-knigge__karte--breit', $titel( 'Das Bühlabenteuer mit Spaß' ) . $absatz( 'Die Kinder stehen im Zentrum des Überfalls – sie sollen ihn genießen dürfen. Gleichzeitig wollen wir, dass auch ihr euren Überfall genießen könnt. Lasst uns daher auf ein gutes Miteinander achten – Spaß ist, wenn alle lachen!' ) )
			. $gruppe( 'smj-knigge__schluss', $absatz( 'Wir freuen uns auf euch und darauf, dass es nachts auf dem Bühl bald wieder schreit:' ) . $absatz( '„Üüüüüüüüüüberfall!“', 'smj-knigge__ruf' ) )
		)
		. "\n" . $pdf;
}
