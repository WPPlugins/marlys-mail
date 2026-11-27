<?php
/**
 * Les réglages, à un seul endroit.
 *
 * @package Marlys_Mail
 */

defined( 'ABSPATH' ) || exit;

final class MARLMA_Reglages {

	const OPTION = 'marlys_mail_reglages';

	public static function defauts() {
		return array(
			'actif'        => 1,
			'logo'         => '',                       // adresse d'une image, PNG de préférence
			'logo_largeur' => 180,
			'accent'       => '#1A5FA8',
			'fond'         => '#F4F5F7',
			'carte'        => '#FFFFFF',
			'texte'        => '#2B2F36',
			'discret'      => '#6B7280',
			'pied'         => '',                       // vide = nom du site + adresse
			'expediteur'   => '',                       // vide = réglage WooCommerce ou admin
			'nom_exp'      => '',
			'woocommerce'  => 1,
		);
	}

	public static function tout() {
		return wp_parse_args( (array) get_option( self::OPTION, array() ), self::defauts() );
	}

	public static function get( $cle ) {
		$t = self::tout();
		return $t[ $cle ] ?? null;
	}

	public static function enregistrer( $valeurs ) {
		$propre  = array();
		$defauts = self::defauts();

		foreach ( $defauts as $cle => $defaut ) {
			$v = $valeurs[ $cle ] ?? $defaut;

			if ( in_array( $cle, array( 'accent', 'fond', 'carte', 'texte', 'discret' ), true ) ) {
				$c = sanitize_hex_color( (string) $v );
				$propre[ $cle ] = $c ? $c : $defaut;
			} elseif ( 'logo' === $cle ) {
				// HTTPS obligatoire : une image en http:// dans un courriel est
				// bloquée par une bonne partie des messageries, sans message.
				$u = esc_url_raw( trim( (string) $v ) );
				$propre[ $cle ] = $u ? set_url_scheme( $u, 'https' ) : '';
			} elseif ( 'expediteur' === $cle ) {
				$propre[ $cle ] = is_email( (string) $v ) ? sanitize_email( (string) $v ) : '';
			} elseif ( in_array( $cle, array( 'actif', 'woocommerce' ), true ) ) {
				$propre[ $cle ] = empty( $v ) ? 0 : 1;
			} elseif ( 'logo_largeur' === $cle ) {
				$propre[ $cle ] = max( 60, min( 400, (int) $v ) );
			} else {
				$propre[ $cle ] = sanitize_text_field( (string) $v );
			}
		}

		update_option( self::OPTION, $propre );
		return $propre;
	}

	public static function poser_les_defauts() {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defauts() );
		}
	}

	/** L'adresse d'expédition : la nôtre, celle de WooCommerce, puis l'administrateur. */
	public static function expediteur() {
		$a = (string) self::get( 'expediteur' );
		if ( is_email( $a ) ) {
			return $a;
		}
		$a = (string) get_option( 'woocommerce_email_from_address' );
		if ( is_email( $a ) ) {
			return $a;
		}
		$a = (string) get_option( 'admin_email' );
		return is_email( $a ) ? $a : '';
	}

	public static function nom_expediteur() {
		$n = trim( (string) self::get( 'nom_exp' ) );
		if ( '' !== $n ) {
			return $n;
		}
		$n = (string) get_option( 'woocommerce_email_from_name' );
		return '' !== $n ? $n : (string) get_bloginfo( 'name' );
	}
}
