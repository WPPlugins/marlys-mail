<?php
/**
 * WooCommerce compose déjà des courriels complets, avec son propre en-tête et
 * son propre pied. On ne les emballe pas dans un second gabarit : on remplace
 * les siens par les nôtres, et le contenu de la commande reste intact.
 *
 * @package Marlys_Mail
 */

defined( 'ABSPATH' ) || exit;

final class MARLMA_Woo {

	public static function init() {
		if ( ! MARLMA_Reglages::get( 'actif' ) || ! MARLMA_Reglages::get( 'woocommerce' ) ) {
			return;
		}
		add_action( 'woocommerce_email_header', array( __CLASS__, 'entete' ), 5, 2 );
		add_action( 'woocommerce_email_footer', array( __CLASS__, 'pied' ), 5 );
		add_filter( 'woocommerce_email_styles', array( __CLASS__, 'styles' ), 20 );
	}

	/** Les couleurs de WooCommerce suivent celles réglées ici. */
	public static function styles( $css ) {
		$r = MARLMA_Reglages::tout();
		return $css . sprintf(
			'#template_container{border-radius:10px !important}'
			. '#template_header{background-color:%1$s !important;border-radius:10px 10px 0 0 !important}'
			. '#template_header h1{color:#ffffff !important;text-shadow:none !important}'
			. 'body{background-color:%2$s !important}'
			. '#body_content{background-color:%3$s !important}'
			. '#body_content_inner{color:%4$s !important}'
			. '#template_footer #credit{color:%5$s !important;font-size:12px !important}'
			. '.button, a.button{background-color:%1$s !important;color:#ffffff !important;'
			. 'border-radius:6px !important}',
			esc_attr( $r['accent'] ),
			esc_attr( $r['fond'] ),
			esc_attr( $r['carte'] ),
			esc_attr( $r['texte'] ),
			esc_attr( $r['discret'] )
		);
	}

	/** Le logo au-dessus de l'en-tête de WooCommerce, sans le remplacer. */
	public static function entete( $titre, $email ) {
		$logo = (string) MARLMA_Reglages::get( 'logo' );
		if ( '' === $logo ) {
			return;
		}
		printf(
			'<table role="presentation" width="100%%" cellpadding="0" cellspacing="0" border="0">'
			. '<tr><td align="center" style="padding:22px 0 6px">'
			. '<img src="%1$s" width="%2$d" alt="%3$s" style="display:block;width:%2$dpx;'
			. 'max-width:100%%;height:auto;border:0" /></td></tr></table>',
			esc_url( $logo ),
			(int) MARLMA_Reglages::get( 'logo_largeur' ),
			esc_attr( get_bloginfo( 'name' ) )
		);
	}

	public static function pied() {
		$pied = trim( (string) MARLMA_Reglages::get( 'pied' ) );
		if ( '' === $pied ) {
			return;
		}
		printf(
			'<table role="presentation" width="100%%" cellpadding="0" cellspacing="0" border="0">'
			. '<tr><td align="center" style="padding:8px 12px 20px;font-family:Helvetica,Arial,sans-serif;'
			. 'font-size:12px;line-height:1.6;color:%s">%s</td></tr></table>',
			esc_attr( MARLMA_Reglages::get( 'discret' ) ),
			nl2br( esc_html( $pied ) )
		);
	}
}
