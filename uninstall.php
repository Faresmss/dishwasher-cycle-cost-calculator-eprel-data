<?php
/**
 * Désinstallation : supprime l'unique option créée par l'extension.
 * L'extension ne crée aucune table et ne stocke aucune autre donnée.
 *
 * @package CalculateurCoutCycleLaveVaisselleEprel
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'lvp_eprel_reglages' );
