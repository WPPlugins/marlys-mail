<?php
/**
 * Nettoyage a la suppression de Marlys Mail.
 *
 * Efface les reglages et, pour l'edition professionnelle, le journal des
 * envois. Les courriels deja partis ne sont evidemment pas concernes.
 *
 * @package Marlys_Mail
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;


delete_option( 'marlys_mail_reglages' );
wp_clear_scheduled_hook( 'marlma_purge_journal' );
