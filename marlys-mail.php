<?php
/**
 * Plugin Name:       Marly's Mail
 * Plugin URI:        https://www.marlys-concept.be/produit/marlys-mail/
 * Description:       Tous les courriels de votre site, habillés à vos couleurs : logo, en-tête, pied de page. WordPress et WooCommerce compris.
 * Version:           1.0.1
 * Author:            Marly's Concept
 * Author URI:        https://www.marlys-concept.be/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Text Domain:       marlys-mail
 * Domain Path:       /languages
 *
 * ── Pourquoi ce plugin existe ──────────────────────────────────────────────
 *
 * Un site envoie des courriels de partout : WordPress pour les mots de passe,
 * WooCommerce pour les commandes, les extensions pour le reste. Chacun compose
 * le sien. Le client reçoit donc trois qualités de courrier du même service, et
 * la seule chose qui décide laquelle, c'est l'extension qui a écrit le message.
 *
 * Le défaut n'est pas esthétique, il est structurel : tant que chaque fonction
 * compose son courriel, chaque nouveauté recommence à zéro et le logo est
 * oublié une fois sur deux. On ferme donc la porte de derrière : tout ce qui
 * sort passe par le même gabarit.
 *
 * @package Marlys_Mail
 */

defined( 'ABSPATH' ) || exit;

define( 'MARLMA_VERSION', '1.0.1' );
define( 'MARLMA_FILE', __FILE__ );
define( 'MARLMA_DIR', plugin_dir_path( __FILE__ ) );
define( 'MARLMA_URL', plugin_dir_url( __FILE__ ) );

require_once MARLMA_DIR . 'includes/class-mm-reglages.php';
require_once MARLMA_DIR . 'includes/class-mm-gabarit.php';
require_once MARLMA_DIR . 'includes/class-mm-envoi.php';
require_once MARLMA_DIR . 'includes/class-mm-woo.php';
if ( is_admin() ) {
	require_once MARLMA_DIR . 'includes/class-mm-admin.php';
}

// L'edition professionnelle ajoute ses classes dans includes/pro/. Le paquet
// gratuit ne contient pas ce dossier : rien a desactiver, rien a contourner.
define( 'MARLMA_IS_PRO', is_dir( MARLMA_DIR . 'includes/pro' ) );
if ( MARLMA_IS_PRO ) {
	require_once MARLMA_DIR . 'includes/pro/class-mm-journal.php';
}

add_action(
	'plugins_loaded',
	function () {
		MARLMA_Envoi::init();
		MARLMA_Woo::init();
		if ( is_admin() ) {
			MARLMA_Admin::init();
		}
		if ( MARLMA_IS_PRO ) {
			MARLMA_Journal::init();
		}
	}
);

register_activation_hook(
	MARLMA_FILE,
	function () {
		MARLMA_Reglages::poser_les_defauts();
		if ( defined( 'MARLMA_IS_PRO' ) && MARLMA_IS_PRO ) {
			MARLMA_Journal::creer_table();
		}
	}
);
