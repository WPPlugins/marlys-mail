<?php
/**
 * L'interception des courriels sortants.
 *
 * @package Marlys_Mail
 */

defined( 'ABSPATH' ) || exit;

final class MARLMA_Envoi {

	/** Évite d'habiller deux fois le même message. */
	private static $en_cours = false;

	public static function init() {
		if ( ! MARLMA_Reglages::get( 'actif' ) ) {
			return;
		}
		add_filter( 'wp_mail', array( __CLASS__, 'habiller' ), 20 );
		add_filter( 'wp_mail_from', array( __CLASS__, 'expediteur' ), 20 );
		add_filter( 'wp_mail_from_name', array( __CLASS__, 'nom_expediteur' ), 20 );
		add_action( 'phpmailer_init', array( __CLASS__, 'preparer' ), 20 );
	}

	public static function expediteur( $a ) {
		$n = MARLMA_Reglages::expediteur();
		return $n ? $n : $a;
	}

	public static function nom_expediteur( $n ) {
		$v = MARLMA_Reglages::nom_expediteur();
		return $v ? $v : $n;
	}

	/**
	 * ⚠ ENCODAGE EN BASE64 — ce n'est pas un détail de confort.
	 *
	 * Un corps HTML parti en 8 bits, sur une seule ligne de plusieurs milliers
	 * de caractères — bien au-delà des 998 octets qu'autorise SMTP — se voit
	 * requalifié « quoted-printable » sans être encodé pour autant. Chaque « = »
	 * est alors relu comme une échappée hexadécimale et les liens arrivent
	 * cassés. Le base64 met fin au problème par construction : aucun « = »
	 * significatif, repli en lignes de 76 caractères, décodé partout.
	 */
	public static function preparer( $phpmailer ) {
		if ( 'text/html' === strtolower( (string) $phpmailer->ContentType ) ) {
			$phpmailer->Encoding = 'base64';
			if ( '' === trim( (string) $phpmailer->AltBody ) ) {
				$phpmailer->AltBody = MARLMA_Gabarit::version_texte( (string) $phpmailer->Body );
			}
		}
	}

	/**
	 * @param array $args to, subject, message, headers, attachments
	 */
	public static function habiller( $args ) {
		if ( self::$en_cours ) {
			return $args;
		}
		$message = (string) ( $args['message'] ?? '' );
		if ( '' === trim( $message ) ) {
			return $args;
		}

		// WooCommerce compose déjà un HTML complet : il est traité ailleurs,
		// par MARLMA_Woo, qui remplace son en-tête et son pied plutôt que
		// d'emballer une page dans une autre.
		if ( self::est_deja_habille( $message ) ) {
			return $args;
		}

		$entetes = (array) ( $args['headers'] ?? array() );
		$html    = self::est_html( $entetes );

		$corps = $html
			? $message
			: self::texte_en_html( $message );

		self::$en_cours = true;
		$args['message'] = MARLMA_Gabarit::habiller( $corps, array( 'titre' => '' ) );
		self::$en_cours = false;

		$args['headers'] = self::forcer_html( $entetes );
		return $args;
	}

	private static function est_deja_habille( $message ) {
		return (bool) preg_match( '~<(html|!doctype)~i', $message );
	}

	private static function est_html( $entetes ) {
		foreach ( (array) $entetes as $h ) {
			if ( is_string( $h ) && false !== stripos( $h, 'text/html' ) ) {
				return true;
			}
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Filtre du cœur de WordPress, lu et non déclaré.
		return 'text/html' === apply_filters( 'wp_mail_content_type', 'text/plain' );
	}

	/** Un message brut devient du HTML lisible sans devenir du HTML inventé. */
	private static function texte_en_html( $texte ) {
		$blocs = preg_split( "~\n\s*\n~", trim( $texte ) );
		$out   = '';
		foreach ( $blocs as $b ) {
			$b = trim( $b );
			if ( '' === $b ) {
				continue;
			}
			// les adresses en clair deviennent cliquables, rien d'autre n'est touché
			$b = esc_html( $b );
			$b = preg_replace(
				'~(https?://[^\s<]+)~',
				'<a href="$1" style="color:inherit">$1</a>',
				$b
			);
			$out .= '<p style="margin:0 0 14px">' . nl2br( $b ) . '</p>';
		}
		return $out;
	}

	private static function forcer_html( $entetes ) {
		$garde = array();
		foreach ( (array) $entetes as $h ) {
			if ( is_string( $h ) && 0 === stripos( trim( $h ), 'content-type:' ) ) {
				continue;
			}
			$garde[] = $h;
		}
		$garde[] = 'Content-Type: text/html; charset=UTF-8';
		return $garde;
	}
}
