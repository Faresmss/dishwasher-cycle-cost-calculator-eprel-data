<?php
/**
 * Plugin Name:       Dishwasher Cycle Cost Calculator (EPREL data)
 * Plugin URI:        https://www.lavevaissellepratique.com/p/calculateur-combien-coute-un-cycle-de.html
 * Description:       Estimates the cost of a dishwasher cycle (electricity + water) from EPREL medians by energy class and user prices. Shortcode and block, no external call or tracking. French interface.
 * Version:           1.0.0
 * Author:            Abdelkader Slimani
 * Author URI:        https://www.lavevaissellepratique.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dishwasher-cycle-cost-calculator-eprel-data
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * Provenance des données : médianes calculées à partir de l'extraction
 * publiée par JeChange des données du registre européen EPREL
 * (7 988 modèles de 13 à 14 couverts, programme éco).
 * Jeu de données : DOI 10.5281/zenodo.24608613.
 *
 * Confidentialité : l'extension ne contacte aucun serveur externe,
 * ne dépose aucun cookie et ne collecte aucune donnée. Le calcul
 * s'effectue entièrement dans le navigateur du visiteur.
 *
 * Lien de mention de source : conformément à la règle 10 du répertoire
 * WordPress.org, aucun lien n'est affiché par défaut. L'administrateur
 * du site peut l'activer explicitement dans Réglages, ou par l'attribut
 * mention_source="oui" du shortcode / du bloc. Le calculateur fonctionne
 * à l'identique avec ou sans ce lien.
 *
 * @package CalculateurCoutCycleLaveVaisselleEprel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LVP_EPREL_VERSION', '1.0.0' );
define( 'LVP_EPREL_OPTION', 'lvp_eprel_reglages' );

require_once plugin_dir_path( __FILE__ ) . 'includes/calcul.php';

/**
 * Réglages effectifs : valeurs par défaut fusionnées avec l'option stockée.
 *
 * @return array{classe: string, cycles_semaine: int, prix_electricite: float, prix_eau: float, afficher_mention_source: bool}
 */
function lvp_eprel_reglages() {
	$defauts  = lvp_eprel_valeurs_par_defaut();
	$stockes  = get_option( LVP_EPREL_OPTION, array() );
	if ( ! is_array( $stockes ) ) {
		$stockes = array();
	}
	$reglages = array_merge( $defauts, array_intersect_key( $stockes, $defauts ) );

	$reglages['classe']                  = lvp_eprel_valider_classe( $reglages['classe'] );
	$reglages['cycles_semaine']          = (int) lvp_eprel_borner_nombre( $reglages['cycles_semaine'], 1, 14, $defauts['cycles_semaine'] );
	$reglages['prix_electricite']        = lvp_eprel_borner_nombre( $reglages['prix_electricite'], 0, 5, $defauts['prix_electricite'] );
	$reglages['prix_eau']                = lvp_eprel_borner_nombre( $reglages['prix_eau'], 0, 50, $defauts['prix_eau'] );
	$reglages['afficher_mention_source'] = ! empty( $reglages['afficher_mention_source'] );

	return $reglages;
}

/**
 * Enregistre (sans les charger) les ressources du calculateur.
 * Elles ne sont mises en file que sur les pages qui affichent le
 * shortcode ou le bloc, afin de ne rien ajouter aux autres pages.
 */
function lvp_eprel_enregistrer_ressources() {
	wp_register_style(
		'lvp-eprel-calculateur',
		plugins_url( 'assets/css/calculateur.css', __FILE__ ),
		array(),
		LVP_EPREL_VERSION
	);
	wp_register_script(
		'lvp-eprel-calculateur',
		plugins_url( 'assets/js/calculateur.js', __FILE__ ),
		array(),
		LVP_EPREL_VERSION,
		true
	);
	wp_localize_script(
		'lvp-eprel-calculateur',
		'lvpEprelDonnees',
		array(
			'classes' => lvp_eprel_donnees_classes(),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'lvp_eprel_enregistrer_ressources' );

/**
 * Formate un montant en euros à la française (virgule décimale).
 *
 * @param float $montant Montant en euros.
 * @return string
 */
function lvp_eprel_formater_euros( $montant ) {
	return number_format_i18n( $montant, 2 ) . ' €';
}

/**
 * Rend le calculateur. Utilisé par le shortcode et par le bloc.
 *
 * Aucune donnée n'est envoyée au serveur : les champs ne sont pas dans
 * un formulaire et le recalcul se fait en JavaScript, dans le navigateur.
 * Les résultats initiaux sont calculés côté serveur pour que l'outil
 * reste lisible sans JavaScript.
 *
 * @param array $attributs Attributs du shortcode ou du bloc.
 * @return string HTML du calculateur.
 */
function lvp_eprel_rendre_calculateur( $attributs ) {
	$reglages = lvp_eprel_reglages();

	$attributs = shortcode_atts(
		array(
			'classe'           => $reglages['classe'],
			'cycles_semaine'   => $reglages['cycles_semaine'],
			'prix_electricite' => $reglages['prix_electricite'],
			'prix_eau'         => $reglages['prix_eau'],
			'mention_source'   => '',
		),
		is_array( $attributs ) ? $attributs : array(),
		'calculateur_cout_cycle_lave_vaisselle'
	);

	$classe_brute     = sanitize_text_field( (string) $attributs['classe'] );
	$classe           = '' === $classe_brute ? $reglages['classe'] : lvp_eprel_valider_classe( $classe_brute );
	$cycles_semaine   = (int) lvp_eprel_borner_nombre( $attributs['cycles_semaine'], 1, 14, $reglages['cycles_semaine'] );
	$prix_electricite = lvp_eprel_borner_nombre( $attributs['prix_electricite'], 0, 5, $reglages['prix_electricite'] );
	$prix_eau         = lvp_eprel_borner_nombre( $attributs['prix_eau'], 0, 50, $reglages['prix_eau'] );

	// Mention de source : désactivée par défaut (règle 10 WordPress.org).
	// Elle n'apparaît que si l'administrateur l'a activée dans les réglages
	// ou explicitement via l'attribut mention_source="oui".
	$mention = sanitize_text_field( (string) $attributs['mention_source'] );
	if ( 'oui' === $mention || 'true' === $mention || '1' === $mention ) {
		$afficher_mention = true;
	} elseif ( 'non' === $mention || 'false' === $mention || '0' === $mention ) {
		$afficher_mention = false;
	} else {
		$afficher_mention = $reglages['afficher_mention_source'];
	}

	wp_enqueue_style( 'lvp-eprel-calculateur' );
	wp_enqueue_script( 'lvp-eprel-calculateur' );

	$resultat = lvp_eprel_calculer( $classe, $cycles_semaine, $prix_electricite, $prix_eau );
	$donnees  = lvp_eprel_donnees_classes();
	$uid      = wp_unique_id( 'lvp-eprel-' );

	ob_start();
	?>
	<div class="lvp-eprel" data-lvp-eprel>
		<div class="lvp-eprel-champs">
			<fieldset class="lvp-eprel-champ">
				<legend><?php esc_html_e( 'Classe énergie de votre lave-vaisselle', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></legend>
				<div class="lvp-eprel-classes" role="group" aria-label="<?php esc_attr_e( 'Classe énergie', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?>">
					<?php foreach ( array_keys( $donnees ) as $lettre ) : ?>
						<button type="button" class="lvp-eprel-classe<?php echo esc_attr( $lettre === $classe ? ' est-active' : '' ); ?>"
							data-lvp-classe="<?php echo esc_attr( $lettre ); ?>"
							aria-pressed="<?php echo esc_attr( $lettre === $classe ? 'true' : 'false' ); ?>"><?php echo esc_html( $lettre ); ?></button>
					<?php endforeach; ?>
				</div>
				<p class="lvp-eprel-aide"><?php esc_html_e( "C'est la lettre de l'étiquette énergie (A à G depuis 2021).", 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></p>
			</fieldset>

			<div class="lvp-eprel-champ">
				<label for="<?php echo esc_attr( $uid . 'cycles' ); ?>">
					<?php esc_html_e( 'Cycles par semaine :', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?>
					<span data-lvp-cycles-valeur><?php echo esc_html( (string) $cycles_semaine ); ?></span>
				</label>
				<input type="range" id="<?php echo esc_attr( $uid . 'cycles' ); ?>" data-lvp-cycles
					min="1" max="14" step="1" value="<?php echo esc_attr( (string) $cycles_semaine ); ?>">
				<p class="lvp-eprel-aide"><?php esc_html_e( 'Repère ADEME : un foyer français lance en moyenne environ 166 cycles par an, soit environ 3 par semaine.', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></p>
			</div>

			<div class="lvp-eprel-champ">
				<label for="<?php echo esc_attr( $uid . 'electricite' ); ?>"><?php esc_html_e( "Prix de l'électricité (€/kWh TTC)", 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></label>
				<input type="number" id="<?php echo esc_attr( $uid . 'electricite' ); ?>" data-lvp-prix-electricite
					min="0" max="5" step="0.0001" inputmode="decimal"
					value="<?php echo esc_attr( (string) $prix_electricite ); ?>">
				<p class="lvp-eprel-aide"><?php esc_html_e( 'Pré-rempli au tarif réglementé (option Base, grille au 1er août 2026 : 0,2001 €/kWh). Remplacez par le prix de votre facture.', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></p>
			</div>

			<div class="lvp-eprel-champ">
				<label for="<?php echo esc_attr( $uid . 'eau' ); ?>"><?php esc_html_e( "Prix de l'eau (€/m³ TTC, assainissement compris)", 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></label>
				<input type="number" id="<?php echo esc_attr( $uid . 'eau' ); ?>" data-lvp-prix-eau
					min="0" max="50" step="0.01" inputmode="decimal"
					value="<?php echo esc_attr( (string) $prix_eau ); ?>">
				<p class="lvp-eprel-aide"><?php esc_html_e( "Pré-rempli à la moyenne nationale SISPEA (rapport 2026, données 2024 : 4,89 €/m³). Il varie du simple au double selon les communes : celui de votre facture fait foi.", 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></p>
			</div>
		</div>

		<div class="lvp-eprel-resultats" aria-live="polite">
			<div class="lvp-eprel-carte lvp-eprel-carte-principale">
				<span class="lvp-eprel-valeur" data-lvp-cout-cycle><?php echo esc_html( lvp_eprel_formater_euros( $resultat['cout_cycle'] ) ); ?></span>
				<span class="lvp-eprel-libelle"><?php esc_html_e( 'coût total par cycle (électricité + eau)', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></span>
			</div>
			<div class="lvp-eprel-carte">
				<span class="lvp-eprel-valeur" data-lvp-kwh-cycle><?php echo esc_html( number_format_i18n( $resultat['kwh_cycle'], 2 ) . ' kWh' ); ?></span>
				<span class="lvp-eprel-libelle"><?php esc_html_e( 'électricité par cycle', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></span>
			</div>
			<div class="lvp-eprel-carte">
				<span class="lvp-eprel-valeur" data-lvp-litres-cycle><?php echo esc_html( number_format_i18n( $resultat['litres_cycle'], 1 ) . ' L' ); ?></span>
				<span class="lvp-eprel-libelle"><?php esc_html_e( 'eau par cycle', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></span>
			</div>
			<div class="lvp-eprel-carte">
				<span class="lvp-eprel-valeur" data-lvp-cout-an><?php echo esc_html( lvp_eprel_formater_euros( $resultat['cout_an'] ) ); ?></span>
				<span class="lvp-eprel-libelle"><?php esc_html_e( 'coût par an', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></span>
			</div>
			<div class="lvp-eprel-carte">
				<span class="lvp-eprel-valeur" data-lvp-kwh-an><?php echo esc_html( number_format_i18n( $resultat['kwh_an'], 0 ) . ' kWh' ); ?></span>
				<span class="lvp-eprel-libelle"><?php esc_html_e( 'électricité par an', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></span>
			</div>
			<div class="lvp-eprel-carte">
				<span class="lvp-eprel-valeur" data-lvp-litres-an><?php echo esc_html( number_format_i18n( $resultat['litres_an'], 0 ) . ' L' ); ?></span>
				<span class="lvp-eprel-libelle"><?php esc_html_e( 'eau par an', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></span>
			</div>
		</div>

		<p class="lvp-eprel-comparaison" data-lvp-comparaison
			data-texte-classe-a="<?php esc_attr_e( "Votre classe est déjà la plus économe du marché actuel : à usage égal, aucune lettre ne fera mieux.", 'dishwasher-cycle-cost-calculator-eprel-data' ); ?>"
			<?php /* translators: %1$s: annual amount saved, %2$s: current energy class letter. */ ?>
			data-texte-ecart="<?php esc_attr_e( 'À usage égal, une classe A coûterait environ %1$s de moins par an que votre classe %2$s — ordre de grandeur à comparer au surcoût d’achat lors d’un remplacement, pas une promesse d’économie.', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?>">
			<?php
			if ( 'A' === $classe ) {
				esc_html_e( "Votre classe est déjà la plus économe du marché actuel : à usage égal, aucune lettre ne fera mieux.", 'dishwasher-cycle-cost-calculator-eprel-data' );
			} else {
				printf(
					/* translators: 1: écart annuel en euros, 2: lettre de classe. */
					esc_html__( 'À usage égal, une classe A coûterait environ %1$s de moins par an que votre classe %2$s — ordre de grandeur à comparer au surcoût d’achat lors d’un remplacement, pas une promesse d’économie.', 'dishwasher-cycle-cost-calculator-eprel-data' ),
					esc_html( lvp_eprel_formater_euros( $resultat['ecart_annuel_vs_classe_a'] ) ),
					esc_html( $classe )
				);
			}
			?>
		</p>

		<p class="lvp-eprel-source">
			<?php
			esc_html_e(
				"Source des consommations : médianes EPREL des modèles 13–14 couverts (programme éco), calculées à partir de l'extraction publiée par JeChange des données du registre européen EPREL — 7 988 modèles. Jeu de données : DOI 10.5281/zenodo.24608613. Médianes, pas promesses : pour votre modèle, la fiche EPREL accessible via le QR code de son étiquette donne ses valeurs exactes. Détergent, sel et entretien ne sont pas comptés.",
				'dishwasher-cycle-cost-calculator-eprel-data'
			);
			?>
		</p>

		<?php if ( $afficher_mention ) : ?>
			<p class="lvp-eprel-mention">
				<?php esc_html_e( 'Calculateur :', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?>
				<a href="<?php echo esc_url( 'https://www.lavevaissellepratique.com/p/calculateur-combien-coute-un-cycle-de.html' ); ?>">Lave-Vaisselle Pratique</a>
			</p>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'calculateur_cout_cycle_lave_vaisselle', 'lvp_eprel_rendre_calculateur' );

/**
 * Enregistre le bloc dynamique « Calculateur coût cycle lave-vaisselle ».
 * Le rendu est assuré par la même fonction que le shortcode.
 */
function lvp_eprel_enregistrer_bloc() {
	register_block_type(
		plugin_dir_path( __FILE__ ) . 'blocks/calculateur',
		array(
			'render_callback' => 'lvp_eprel_rendre_bloc',
		)
	);
}
add_action( 'init', 'lvp_eprel_enregistrer_bloc' );

/**
 * Rendu du bloc : convertit les attributs du bloc au format du shortcode.
 *
 * @param array $attributs Attributs du bloc.
 * @return string
 */
function lvp_eprel_rendre_bloc( $attributs ) {
	$attributs = is_array( $attributs ) ? $attributs : array();
	return lvp_eprel_rendre_calculateur(
		array(
			'classe'           => isset( $attributs['classe'] ) ? $attributs['classe'] : '',
			'cycles_semaine'   => isset( $attributs['cyclesSemaine'] ) ? $attributs['cyclesSemaine'] : '',
			'prix_electricite' => isset( $attributs['prixElectricite'] ) ? $attributs['prixElectricite'] : '',
			'prix_eau'         => isset( $attributs['prixEau'] ) ? $attributs['prixEau'] : '',
			'mention_source'   => ! empty( $attributs['mentionSource'] ) ? 'oui' : '',
		)
	);
}

/*
 * ---------------------------------------------------------------------
 * Réglages (Réglages → Calculateur lave-vaisselle)
 * ---------------------------------------------------------------------
 */

/**
 * Ajoute la page de réglages.
 */
function lvp_eprel_menu_reglages() {
	add_options_page(
		__( 'Calculateur coût cycle lave-vaisselle (données EPREL)', 'dishwasher-cycle-cost-calculator-eprel-data' ),
		__( 'Calculateur lave-vaisselle', 'dishwasher-cycle-cost-calculator-eprel-data' ),
		'manage_options',
		'lvp-eprel-reglages',
		'lvp_eprel_page_reglages'
	);
}
add_action( 'admin_menu', 'lvp_eprel_menu_reglages' );

/**
 * Déclare le réglage auprès de l'API Settings de WordPress.
 * Le nonce et le contrôle de capacité sont assurés par options.php.
 */
function lvp_eprel_declarer_reglage() {
	register_setting(
		'lvp_eprel_groupe',
		LVP_EPREL_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'lvp_eprel_assainir_reglages',
			'default'           => lvp_eprel_valeurs_par_defaut(),
		)
	);
}
add_action( 'admin_init', 'lvp_eprel_declarer_reglage' );

/**
 * Assainit les réglages soumis depuis la page d'administration.
 *
 * @param mixed $entree Valeurs brutes du formulaire.
 * @return array
 */
function lvp_eprel_assainir_reglages( $entree ) {
	$defauts = lvp_eprel_valeurs_par_defaut();
	if ( ! is_array( $entree ) ) {
		return $defauts;
	}

	$classe = isset( $entree['classe'] ) ? sanitize_text_field( wp_unslash( $entree['classe'] ) ) : '';

	return array(
		'classe'                  => lvp_eprel_valider_classe( $classe ),
		'cycles_semaine'          => (int) lvp_eprel_borner_nombre(
			isset( $entree['cycles_semaine'] ) ? sanitize_text_field( wp_unslash( $entree['cycles_semaine'] ) ) : '',
			1,
			14,
			$defauts['cycles_semaine']
		),
		'prix_electricite'        => lvp_eprel_borner_nombre(
			isset( $entree['prix_electricite'] ) ? sanitize_text_field( wp_unslash( $entree['prix_electricite'] ) ) : '',
			0,
			5,
			$defauts['prix_electricite']
		),
		'prix_eau'                => lvp_eprel_borner_nombre(
			isset( $entree['prix_eau'] ) ? sanitize_text_field( wp_unslash( $entree['prix_eau'] ) ) : '',
			0,
			50,
			$defauts['prix_eau']
		),
		'afficher_mention_source' => ! empty( $entree['afficher_mention_source'] ),
	);
}

/**
 * Affiche la page de réglages.
 */
function lvp_eprel_page_reglages() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$reglages = lvp_eprel_reglages();
	$donnees  = lvp_eprel_donnees_classes();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Calculateur coût cycle lave-vaisselle (données EPREL)', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></h1>
		<p>
			<?php esc_html_e( 'Insérez le calculateur avec le bloc « Calculateur coût cycle lave-vaisselle » ou le shortcode :', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?>
			<code>[calculateur_cout_cycle_lave_vaisselle]</code>
		</p>
		<p class="description">
			<?php esc_html_e( "Attributs facultatifs du shortcode : classe (A à G), cycles_semaine (1 à 14), prix_electricite (€/kWh), prix_eau (€/m³), mention_source (oui/non). Exemple : [calculateur_cout_cycle_lave_vaisselle classe=\"B\" cycles_semaine=\"4\"]", 'dishwasher-cycle-cost-calculator-eprel-data' ); ?>
		</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'lvp_eprel_groupe' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="lvp-eprel-classe"><?php esc_html_e( 'Classe énergie par défaut', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></label>
					</th>
					<td>
						<select id="lvp-eprel-classe" name="<?php echo esc_attr( LVP_EPREL_OPTION ); ?>[classe]">
							<?php foreach ( array_keys( $donnees ) as $lettre ) : ?>
								<option value="<?php echo esc_attr( $lettre ); ?>" <?php selected( $reglages['classe'], $lettre ); ?>>
									<?php echo esc_html( $lettre ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="lvp-eprel-cycles"><?php esc_html_e( 'Cycles par semaine par défaut', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></label>
					</th>
					<td>
						<input type="number" id="lvp-eprel-cycles" min="1" max="14" step="1"
							name="<?php echo esc_attr( LVP_EPREL_OPTION ); ?>[cycles_semaine]"
							value="<?php echo esc_attr( (string) $reglages['cycles_semaine'] ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="lvp-eprel-prix-electricite"><?php esc_html_e( "Prix de l'électricité par défaut (€/kWh TTC)", 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></label>
					</th>
					<td>
						<input type="text" id="lvp-eprel-prix-electricite" inputmode="decimal"
							name="<?php echo esc_attr( LVP_EPREL_OPTION ); ?>[prix_electricite]"
							value="<?php echo esc_attr( (string) $reglages['prix_electricite'] ); ?>">
						<p class="description"><?php esc_html_e( 'Repère national : tarif réglementé option Base, grille au 1er août 2026 : 0,2001 €/kWh. Le visiteur peut modifier ce prix dans le calculateur.', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="lvp-eprel-prix-eau"><?php esc_html_e( "Prix de l'eau par défaut (€/m³ TTC)", 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></label>
					</th>
					<td>
						<input type="text" id="lvp-eprel-prix-eau" inputmode="decimal"
							name="<?php echo esc_attr( LVP_EPREL_OPTION ); ?>[prix_eau]"
							value="<?php echo esc_attr( (string) $reglages['prix_eau'] ); ?>">
						<p class="description"><?php esc_html_e( "Repère national : moyenne SISPEA (rapport 2026, données 2024 : 4,89 €/m³, assainissement compris). Le visiteur peut modifier ce prix dans le calculateur.", 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Mention de source', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></th>
					<td>
						<label for="lvp-eprel-mention">
							<input type="checkbox" id="lvp-eprel-mention" value="1"
								name="<?php echo esc_attr( LVP_EPREL_OPTION ); ?>[afficher_mention_source]"
								<?php checked( $reglages['afficher_mention_source'] ); ?>>
							<?php esc_html_e( 'Afficher la mention de source sous le calculateur', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( "Case décochée par défaut : aucun lien n'est affiché. Si vous la cochez, une ligne « Calculateur : Lave-Vaisselle Pratique » avec un lien vers le calculateur de référence apparaît sous l'outil. Le calculateur fonctionne à l'identique dans les deux cas.", 'dishwasher-cycle-cost-calculator-eprel-data' ); ?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Données utilisées', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></h2>
		<p>
			<?php
			esc_html_e(
				"Médianes EPREL des modèles 13–14 couverts (programme éco), calculées à partir de l'extraction publiée par JeChange des données du registre européen EPREL — 7 988 modèles. Jeu de données : DOI 10.5281/zenodo.24608613.",
				'dishwasher-cycle-cost-calculator-eprel-data'
			);
			?>
		</p>
		<table class="widefat striped" style="max-width:560px">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Classe', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Électricité (kWh/100 cycles)', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Eau (L/cycle)', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Modèles EPREL', 'dishwasher-cycle-cost-calculator-eprel-data' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $donnees as $lettre => $ligne ) : ?>
					<tr>
						<td><?php echo esc_html( $lettre ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $ligne['kwh_100_cycles'], 0 ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $ligne['litres_cycle'], 1 ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $ligne['modeles'], 0 ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
