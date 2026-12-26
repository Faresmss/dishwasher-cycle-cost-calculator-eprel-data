<?php
/**
 * Données EPREL et logique de calcul du coût d'un cycle de lave-vaisselle.
 *
 * Ce fichier ne dépend d'aucune fonction WordPress : il peut être testé
 * tel quel en ligne de commande PHP.
 *
 * Provenance des données (à déclarer partout où les chiffres sont repris) :
 * médianes calculées à partir de l'extraction publiée par JeChange des
 * données du registre européen EPREL, pour 7 988 modèles de lave-vaisselle
 * de 13 à 14 couverts, programme éco. Jeu de données déposé sous le
 * DOI 10.5281/zenodo.24608613. Il ne s'agit pas d'une extraction propre
 * à l'auteur de l'extension.
 *
 * @package CalculateurCoutCycleLaveVaisselleEprel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Médianes EPREL par classe énergie (modèles 13–14 couverts, programme éco).
 *
 * - kwh_100_cycles : électricité médiane, en kWh pour 100 cycles.
 * - litres_cycle   : eau médiane, en litres par cycle.
 * - modeles        : nombre de modèles EPREL dans la classe.
 *
 * L'eau ne suit pas la lettre : la classe énergie ne juge que l'électricité
 * du programme éco. La classe F affiche ainsi la médiane d'eau la plus
 * élevée (11,7 L) et la classe G (24 modèles seulement) 10,0 L.
 *
 * @return array<string, array{kwh_100_cycles: float, litres_cycle: float, modeles: int}>
 */
function lvp_eprel_donnees_classes() {
	return array(
		'A' => array(
			'kwh_100_cycles' => 54.0,
			'litres_cycle'   => 9.0,
			'modeles'        => 1343,
		),
		'B' => array(
			'kwh_100_cycles' => 64.0,
			'litres_cycle'   => 9.0,
			'modeles'        => 1034,
		),
		'C' => array(
			'kwh_100_cycles' => 75.0,
			'litres_cycle'   => 9.8,
			'modeles'        => 1556,
		),
		'D' => array(
			'kwh_100_cycles' => 85.0,
			'litres_cycle'   => 10.5,
			'modeles'        => 2063,
		),
		'E' => array(
			'kwh_100_cycles' => 94.0,
			'litres_cycle'   => 11.0,
			'modeles'        => 1847,
		),
		'F' => array(
			'kwh_100_cycles' => 104.0,
			'litres_cycle'   => 11.7,
			'modeles'        => 121,
		),
		'G' => array(
			'kwh_100_cycles' => 108.0,
			'litres_cycle'   => 10.0,
			'modeles'        => 24,
		),
	);
}

/**
 * Valeurs par défaut proposées à l'installation.
 *
 * Prix repères nationaux datés, modifiables par l'administrateur du site
 * puis par chaque visiteur dans le calculateur :
 * - électricité : 0,2001 €/kWh TTC, tarif réglementé option Base,
 *   grille au 1er août 2026 ;
 * - eau : 4,89 €/m³ TTC assainissement compris, moyenne nationale SISPEA
 *   (rapport 2026, données 2024).
 *
 * @return array{classe: string, cycles_semaine: int, prix_electricite: float, prix_eau: float, afficher_mention_source: bool}
 */
function lvp_eprel_valeurs_par_defaut() {
	return array(
		'classe'                  => 'C',
		'cycles_semaine'          => 3,
		'prix_electricite'        => 0.2001,
		'prix_eau'                => 4.89,
		'afficher_mention_source' => false,
	);
}

/**
 * Valide une lettre de classe énergie.
 *
 * @param mixed $classe Valeur brute (attribut, réglage ou saisie).
 * @return string Lettre A–G, ou 'C' si la valeur est invalide.
 */
function lvp_eprel_valider_classe( $classe ) {
	if ( ! is_string( $classe ) ) {
		return 'C';
	}
	$classe = strtoupper( trim( $classe ) );
	$donnees = lvp_eprel_donnees_classes();
	return isset( $donnees[ $classe ] ) ? $classe : 'C';
}

/**
 * Borne un nombre décimal saisi par l'utilisateur.
 *
 * Accepte la virgule comme séparateur décimal (« 0,2001 »).
 *
 * @param mixed $valeur Valeur brute.
 * @param float $min    Minimum accepté.
 * @param float $max    Maximum accepté.
 * @param float $defaut Valeur utilisée si la saisie est inexploitable.
 * @return float
 */
function lvp_eprel_borner_nombre( $valeur, $min, $max, $defaut ) {
	if ( is_string( $valeur ) ) {
		$valeur = str_replace( ',', '.', trim( $valeur ) );
	}
	if ( ! is_numeric( $valeur ) ) {
		return $defaut;
	}
	$nombre = (float) $valeur;
	if ( $nombre < $min ) {
		return $min;
	}
	if ( $nombre > $max ) {
		return $max;
	}
	return $nombre;
}

/**
 * Calcule le coût d'un cycle et les projections annuelles.
 *
 * Formules (identiques à celles du calculateur de référence) :
 * - kWh par cycle   = médiane kWh/100 cycles ÷ 100
 * - coût par cycle  = kWh/cycle × prix électricité (€/kWh)
 *                     + litres/cycle × prix eau (€/m³) ÷ 1000
 * - cycles par an   = cycles par semaine × 52
 *
 * @param string $classe           Lettre de classe énergie (A–G).
 * @param int    $cycles_semaine   Nombre de cycles par semaine (1–14).
 * @param float  $prix_electricite Prix de l'électricité en €/kWh TTC.
 * @param float  $prix_eau         Prix de l'eau en €/m³ TTC.
 * @return array{
 *     classe: string,
 *     kwh_cycle: float,
 *     litres_cycle: float,
 *     cout_cycle: float,
 *     cycles_an: int,
 *     cout_an: float,
 *     kwh_an: float,
 *     litres_an: float,
 *     ecart_annuel_vs_classe_a: float
 * }
 */
function lvp_eprel_calculer( $classe, $cycles_semaine, $prix_electricite, $prix_eau ) {
	$classe           = lvp_eprel_valider_classe( $classe );
	$cycles_semaine   = (int) lvp_eprel_borner_nombre( $cycles_semaine, 1, 14, 3 );
	$prix_electricite = lvp_eprel_borner_nombre( $prix_electricite, 0, 5, 0.2001 );
	$prix_eau         = lvp_eprel_borner_nombre( $prix_eau, 0, 50, 4.89 );

	$donnees = lvp_eprel_donnees_classes();
	$ligne   = $donnees[ $classe ];

	$kwh_cycle    = $ligne['kwh_100_cycles'] / 100;
	$litres_cycle = $ligne['litres_cycle'];
	$cout_cycle   = ( $kwh_cycle * $prix_electricite ) + ( $litres_cycle * $prix_eau / 1000 );
	$cycles_an    = $cycles_semaine * 52;

	// Comparaison à usage égal avec la classe A, pour situer l'écart annuel.
	$ligne_a      = $donnees['A'];
	$cout_cycle_a = ( ( $ligne_a['kwh_100_cycles'] / 100 ) * $prix_electricite )
		+ ( $ligne_a['litres_cycle'] * $prix_eau / 1000 );

	return array(
		'classe'                    => $classe,
		'kwh_cycle'                 => $kwh_cycle,
		'litres_cycle'              => $litres_cycle,
		'cout_cycle'                => $cout_cycle,
		'cycles_an'                 => $cycles_an,
		'cout_an'                   => $cout_cycle * $cycles_an,
		'kwh_an'                    => $kwh_cycle * $cycles_an,
		'litres_an'                 => $litres_cycle * $cycles_an,
		'ecart_annuel_vs_classe_a'  => ( $cout_cycle - $cout_cycle_a ) * $cycles_an,
	);
}
