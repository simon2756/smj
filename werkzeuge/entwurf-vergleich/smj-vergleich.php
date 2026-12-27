<?php
/**
 * Plugin Name: SMJ Ulm – Entwürfe vergleichen (nur Staging)
 * Description: Zeigt zwei Fassungen des neuen Designs mit einem Umschalter am unteren Rand. Enthält Theme und Funktions-Plugin beider Fassungen, sonst muss nichts installiert sein. Nicht für die Live-Seite.
 * Version:     1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Author:      SMJ Ulm/Alb/Donau
 * License:     GPL-2.0-or-later
 *
 * Die Ordner a/ und b/ (je theme und plugin) legt bauen.sh aus der Git-Historie an.
 *
 * @package SMJ_Vergleich
 */

defined( 'ABSPATH' ) || exit;

const SMJ_VERGLEICH = array(
	'a' => 'Entwurf A',
	'b' => 'Entwurf B',
);

register_activation_hook( __FILE__, 'smj_vergleich_an' );
register_deactivation_hook( __FILE__, 'smj_vergleich_aus' );

/**
 * Welche Fassung diese Person gerade sieht: aus dem Link (?entwurf=a), sonst aus dem Cookie.
 *
 * @return string "a" oder "b".
 */
function smj_vergleich_fassung() {
	static $fassung = null;
	if ( null === $fassung ) {
		$wahl    = $_GET['entwurf'] ?? $_COOKIE['smj_entwurf'] ?? 'b'; // phpcs:ignore WordPress.Security
		$fassung = is_string( $wahl ) && isset( SMJ_VERGLEICH[ $wahl ] ) ? $wahl : 'b';
	}
	return $fassung;
}

/**
 * Läuft WordPress unter der Hauptadresse der Live-Seite?
 *
 * @return bool
 */
function smj_vergleich_ist_live() {
	$adresse = wp_parse_url( home_url() );
	return in_array( strtolower( $adresse['host'] ?? '' ), array( 'smj-ulm.de', 'www.smj-ulm.de' ), true )
		&& '' === trim( $adresse['path'] ?? '', '/' );
}

/**
 * Aktivieren: auf der Live-Seite verweigern, sonst das einzelne Funktions-Plugin ablösen.
 */
function smj_vergleich_an() {
	if ( smj_vergleich_ist_live() ) {
		wp_die( 'Dieses Plugin ist nur für die Staging-Seite gedacht und wurde auf der Live-Seite nicht aktiviert.', '', array( 'back_link' => true ) );
	}
	if ( is_plugin_active( 'smj-ulm/smj-ulm.php' ) ) {
		deactivate_plugins( 'smj-ulm/smj-ulm.php' );
		update_option( 'smj_vergleich_vorher', 1, false );
	}
	delete_option( 'smj_vergleich_bereit' );
}

/**
 * Deaktivieren: vorherigen Zustand wiederherstellen.
 */
function smj_vergleich_aus() {
	if ( get_option( 'smj_vergleich_vorher' ) ) {
		// Erst am Ende der Anfrage eintragen: Jetzt sind dieselben Funktionen noch aus diesem Plugin geladen.
		add_action(
			'shutdown',
			static function () {
				$aktiv   = (array) get_option( 'active_plugins', array() );
				$aktiv[] = 'smj-ulm/smj-ulm.php';
				update_option( 'active_plugins', array_values( array_unique( $aktiv ) ) );
			}
		);
	}
	delete_option( 'smj_vergleich_vorher' );
	delete_option( 'smj_vergleich_bereit' );
	flush_rewrite_rules();
}

// Beim Aktivieren kann das einzelne Plugin in dieser Anfrage noch geladen sein.
if ( defined( 'SMJ_ULM_VERSION' ) || smj_vergleich_ist_live() ) {
	return;
}

require_once __DIR__ . '/' . smj_vergleich_fassung() . '/plugin/smj-ulm.php';

register_theme_directory( __DIR__ . '/themes' );
add_filter( 'pre_option_template', 'smj_vergleich_theme' );
add_filter( 'pre_option_stylesheet', 'smj_vergleich_theme' );
add_filter( 'pre_option_template_root', 'smj_vergleich_theme_ordner' );
add_filter( 'pre_option_stylesheet_root', 'smj_vergleich_theme_ordner' );
add_filter( 'pre_option_theme_mods_smj-entwurf-a', 'smj_vergleich_einstellungen' );
add_filter( 'pre_option_theme_mods_smj-entwurf-b', 'smj_vergleich_einstellungen' );
// Beide Fassungen haben dieselben Adressen; ohne das würde jeder Wechsel sie neu einlesen.
add_filter( 'pre_option_smj_ulm_version', static fn() => SMJ_ULM_VERSION );
add_action( 'init', 'smj_vergleich_init', 100 );
add_action( 'wp_footer', 'smj_vergleich_leiste', 100 );

/**
 * Theme der gewählten Fassung.
 *
 * @return string
 */
function smj_vergleich_theme() {
	return 'smj-entwurf-' . smj_vergleich_fassung();
}

/**
 * Ordner, in dem die beiden Themes liegen.
 *
 * @return string
 */
function smj_vergleich_theme_ordner() {
	return __DIR__ . '/themes';
}

/**
 * Menü-Zuordnung vom eigentlich aktiven Theme übernehmen (die Positionen heißen überall gleich).
 *
 * @return array
 */
function smj_vergleich_einstellungen() {
	global $wpdb;
	$aktiv = (string) $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'stylesheet'" );
	foreach ( array_unique( array( $aktiv, 'smj-ulm', 'understrap_smj_ulm' ) ) as $theme ) {
		$mods = get_option( 'theme_mods_' . $theme );
		if ( ! empty( $mods['nav_menu_locations'] ) ) {
			return array( 'nav_menu_locations' => $mods['nav_menu_locations'] );
		}
	}
	return array();
}

/**
 * Wahl merken und einmalig die Adressen (/anmeldungen/ usw.) einlesen.
 */
function smj_vergleich_init() {
	if ( isset( $_GET['entwurf'] ) && ! headers_sent() ) { // phpcs:ignore WordPress.Security.NonceVerification
		setcookie( 'smj_entwurf', smj_vergleich_fassung(), time() + MONTH_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
	}
	// Zwei Fassungen unter derselben Adresse dürfen nicht zwischengespeichert werden.
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	if ( ! is_admin() ) {
		nocache_headers();
	}
	if ( ! get_option( 'smj_vergleich_bereit' ) ) {
		flush_rewrite_rules( false );
		update_option( 'smj_vergleich_bereit', 1 );
	}
}

/**
 * Umschalter am unteren Rand. Er bleibt beim Wechsel auf derselben Seite.
 */
function smj_vergleich_leiste() {
	echo '<style>.smj-vergleich{position:fixed;left:50%;bottom:12px;z-index:9999;transform:translateX(-50%);display:flex;background:#111;color:#fff;font:600 15px/1.2 system-ui,sans-serif;box-shadow:0 2px 12px rgba(0,0,0,.35)}.smj-vergleich a{display:block;padding:13px 18px;color:#fff;text-decoration:none;white-space:nowrap}.smj-vergleich a:hover{text-decoration:underline}.smj-vergleich a[aria-current]{background:#fff;color:#111}@media print{.smj-vergleich{display:none}}</style>';
	echo '<nav class="smj-vergleich" aria-label="Entwürfe vergleichen">';
	foreach ( SMJ_VERGLEICH as $id => $name ) {
		printf(
			'<a href="%s"%s>%s</a>',
			esc_url( add_query_arg( 'entwurf', $id ) ),
			smj_vergleich_fassung() === $id ? ' aria-current="true"' : '',
			esc_html( $name )
		);
	}
	echo '</nav>';
}
