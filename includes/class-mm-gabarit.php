<?php
/**
 * Le gabarit : ce qui entoure le message.
 *
 * ── Les contraintes du HTML de courriel ────────────────────────────────────
 *
 * Ce n'est pas du HTML de page. Chaque règle suivie ici est imposée par les
 * messageries, aucune n'est un choix de goût :
 *
 *   · mise en page en TABLEAUX — Outlook (moteur Word) ignore flex et grid ;
 *   · styles EN LIGNE — Gmail supprime la balise <style> sur mobile, donc tout
 *     ce qui compte doit survivre à sa disparition ;
 *   · largeur 600 px, la seule qui passe partout sans zoom ;
 *   · le bouton est une CELLULE colorée contenant un <a> : un <button> n'est
 *     pas cliquable dans un courriel, et un <a> seul ne remplit pas la case ;
 *   · le logo porte un `alt` : Outlook et Gmail bloquent les images par
 *     défaut, ce texte est donc la vraie première ligne pour une partie des
 *     lecteurs ;
 *   · l'image porte sa LARGEUR en attribut ET en style — Outlook lit
 *     l'attribut, Apple Mail le style ;
 *   · PNG et non WebP : Outlook 2016-2021 ne lit pas le WebP et n'affiche
 *     qu'une croix à la place du logo.
 *
 * @package Marlys_Mail
 */

defined( 'ABSPATH' ) || exit;

final class MARLMA_Gabarit {

	const LARGEUR = 600;

	/**
	 * Habille un contenu.
	 *
	 * @param string $contenu HTML déjà composé (celui de WordPress ou de WooCommerce).
	 * @param array  $opts    titre, bouton, pied.
	 */
	public static function habiller( $contenu, $opts = array() ) {
		$r = MARLMA_Reglages::tout();
		$o = wp_parse_args(
			$opts,
			array(
				'titre'  => '',
				'bouton' => array(),   // array( 'texte' => …, 'url' => … )
				'note'   => '',
			)
		);

		$fond    = $r['fond'];
		$carte   = $r['carte'];
		$texte   = $r['texte'];
		$discret = $r['discret'];
		$accent  = $r['accent'];
		$l       = self::LARGEUR;

		$entete = self::entete( $r );
		$pied   = self::pied( $r );

		$titre_html = '';
		if ( '' !== $o['titre'] ) {
			$titre_html = sprintf(
				'<h1 style="margin:0 0 18px;font-family:Helvetica,Arial,sans-serif;'
				. 'font-size:21px;line-height:1.3;font-weight:700;color:%s">%s</h1>',
				esc_attr( $texte ),
				esc_html( $o['titre'] )
			);
		}

		$bouton_html = '';
		if ( ! empty( $o['bouton']['url'] ) && ! empty( $o['bouton']['texte'] ) ) {
			$bouton_html = sprintf(
				'<table role="presentation" cellpadding="0" cellspacing="0" border="0"'
				. ' style="margin:26px 0"><tr><td align="center" bgcolor="%1$s"'
				. ' style="border-radius:6px"><a href="%2$s"'
				. ' style="display:inline-block;padding:13px 28px;font-family:Helvetica,Arial,sans-serif;'
				. 'font-size:15px;font-weight:700;color:#ffffff;text-decoration:none">%3$s</a>'
				. '</td></tr></table>'
				// L'adresse répétée en clair : un bouton dont l'image ou le style
				// n'arrive pas laisse le lecteur sans rien à cliquer.
				. '<p style="margin:0 0 18px;font-family:Helvetica,Arial,sans-serif;'
				. 'font-size:12px;line-height:1.6;color:%4$s">%5$s<br>%2$s</p>',
				esc_attr( $accent ),
				esc_url( $o['bouton']['url'] ),
				esc_html( $o['bouton']['texte'] ),
				esc_attr( $discret ),
				esc_html__( 'Si le bouton ne fonctionne pas, copiez cette adresse :', 'marlys-mail' )
			);
		}

		$note_html = '';
		if ( '' !== $o['note'] ) {
			$note_html = sprintf(
				'<p style="margin:22px 0 0;padding-top:16px;border-top:1px solid #E6E8EB;'
				. 'font-family:Helvetica,Arial,sans-serif;font-size:12.5px;line-height:1.6;'
				. 'color:%s">%s</p>',
				esc_attr( $discret ),
				wp_kses_post( $o['note'] )
			);
		}

		return '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"'
			. ' "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">'
			. '<html xmlns="http://www.w3.org/1999/xhtml"><head>'
			. '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />'
			. '<meta name="viewport" content="width=device-width, initial-scale=1" />'
			. '<title>' . esc_html( $o['titre'] ? $o['titre'] : get_bloginfo( 'name' ) ) . '</title>'
			. '</head><body style="margin:0;padding:0;background-color:' . esc_attr( $fond ) . '">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"'
			. ' style="background-color:' . esc_attr( $fond ) . '"><tr><td align="center"'
			. ' style="padding:28px 12px">'
			. '<table role="presentation" width="' . $l . '" cellpadding="0" cellspacing="0" border="0"'
			. ' style="width:' . $l . 'px;max-width:100%">'
			. $entete
			. '<tr><td style="background-color:' . esc_attr( $carte ) . ';border-radius:10px;'
			. 'padding:30px 32px;font-family:Helvetica,Arial,sans-serif;font-size:15px;'
			. 'line-height:1.65;color:' . esc_attr( $texte ) . '">'
			. $titre_html
			. $contenu
			. $bouton_html
			. $note_html
			. '</td></tr>'
			. $pied
			. '</table></td></tr></table></body></html>';
	}

	private static function entete( $r ) {
		if ( '' === $r['logo'] ) {
			return '<tr><td align="center" style="padding-bottom:18px;'
				. 'font-family:Helvetica,Arial,sans-serif;font-size:17px;font-weight:700;'
				. 'color:' . esc_attr( $r['texte'] ) . '">'
				. esc_html( get_bloginfo( 'name' ) ) . '</td></tr>';
		}
		$w = (int) $r['logo_largeur'];
		return sprintf(
			'<tr><td align="center" style="padding-bottom:20px">'
			. '<img src="%1$s" width="%2$d" alt="%3$s" style="display:block;width:%2$dpx;'
			. 'max-width:100%%;height:auto;border:0;outline:none;text-decoration:none" />'
			. '</td></tr>',
			esc_url( $r['logo'] ),
			$w,
			esc_attr( get_bloginfo( 'name' ) )
		);
	}

	private static function pied( $r ) {
		$pied = trim( (string) $r['pied'] );
		if ( '' === $pied ) {
			$pied = get_bloginfo( 'name' ) . ' — ' . wp_parse_url( home_url(), PHP_URL_HOST );
		}
		return '<tr><td align="center" style="padding:20px 12px 0;'
			. 'font-family:Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;'
			. 'color:' . esc_attr( $r['discret'] ) . '">'
			. nl2br( esc_html( $pied ) )
			. '</td></tr>';
	}

	/**
	 * La version texte, pour les lecteurs qui refusent le HTML — et pour que
	 * le message ne parte pas en « multipart » boiteux.
	 */
	public static function version_texte( $html ) {
		$t = preg_replace( '~<br\s*/?>~i', "\n", $html );
		$t = preg_replace( '~</(p|div|tr|h[1-6])>~i', "\n\n", $t );
		$t = wp_strip_all_tags( $t );
		$t = html_entity_decode( $t, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$t = preg_replace( "~[ \t]+~", ' ', $t );
		$t = preg_replace( "~\n{3,}~", "\n\n", $t );
		return trim( $t );
	}
}
