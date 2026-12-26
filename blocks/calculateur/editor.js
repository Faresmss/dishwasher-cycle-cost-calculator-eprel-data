/**
 * Éditeur du bloc « Calculateur coût cycle lave-vaisselle ».
 * JavaScript lisible, sans étape de compilation : il utilise les
 * bibliothèques fournies par WordPress (wp.blocks, wp.element, etc.).
 * Le rendu public est assuré côté serveur par le PHP de l'extension.
 */
(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var RangeControl = wp.components.RangeControl;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType('lvp-eprel/calculateur-cout-cycle', {
		edit: function (props) {
			var attributs = props.attributes;

			function definir(nom) {
				return function (valeur) {
					var maj = {};
					maj[nom] = valeur;
					props.setAttributes(maj);
				};
			}

			function nombreOuVide(valeur) {
				if (valeur === '' || valeur === null || valeur === undefined) {
					return undefined;
				}
				var nombre = parseFloat(String(valeur).replace(',', '.'));
				return isNaN(nombre) ? undefined : nombre;
			}

			var reglages = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: 'Paramètres du calculateur', initialOpen: true },
					el(SelectControl, {
						label: 'Classe énergie par défaut',
						value: attributs.classe || '',
						options: [
							{ label: 'Réglage général du site', value: '' },
							{ label: 'A', value: 'A' },
							{ label: 'B', value: 'B' },
							{ label: 'C', value: 'C' },
							{ label: 'D', value: 'D' },
							{ label: 'E', value: 'E' },
							{ label: 'F', value: 'F' },
							{ label: 'G', value: 'G' }
						],
						onChange: definir('classe')
					}),
					el(RangeControl, {
						label: 'Cycles par semaine par défaut',
						value: attributs.cyclesSemaine,
						min: 1,
						max: 14,
						allowReset: true,
						onChange: definir('cyclesSemaine')
					}),
					el(TextControl, {
						label: "Prix de l'électricité par défaut (€/kWh TTC)",
						value:
							attributs.prixElectricite === undefined
								? ''
								: String(attributs.prixElectricite),
						help: 'Laisser vide pour utiliser le réglage général du site.',
						onChange: function (valeur) {
							props.setAttributes({
								prixElectricite: nombreOuVide(valeur)
							});
						}
					}),
					el(TextControl, {
						label: "Prix de l'eau par défaut (€/m³ TTC)",
						value:
							attributs.prixEau === undefined
								? ''
								: String(attributs.prixEau),
						help: 'Laisser vide pour utiliser le réglage général du site.',
						onChange: function (valeur) {
							props.setAttributes({ prixEau: nombreOuVide(valeur) });
						}
					}),
					el(ToggleControl, {
						label: 'Afficher la mention de source sous le calculateur',
						help: "Désactivé par défaut : aucun lien n'est affiché. Si vous l'activez, une ligne avec un lien vers le calculateur de référence apparaît sous l'outil.",
						checked: !!attributs.mentionSource,
						onChange: definir('mentionSource')
					})
				)
			);

			return el(
				Fragment,
				null,
				reglages,
				el(ServerSideRender, {
					block: 'lvp-eprel/calculateur-cout-cycle',
					attributes: attributs
				})
			);
		},
		save: function () {
			// Bloc dynamique : le rendu est produit par le PHP.
			return null;
		}
	});
})(window.wp);
