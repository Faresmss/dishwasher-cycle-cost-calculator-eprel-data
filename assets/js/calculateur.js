/**
 * Calculateur coût cycle lave-vaisselle (données EPREL).
 *
 * Recalcul entièrement local, dans le navigateur du visiteur :
 * aucune requête réseau, aucun cookie, aucun suivi.
 * Les médianes par classe sont fournies par PHP via wp_localize_script
 * (objet lvpEprelDonnees) — source unique, identique au calcul serveur.
 */
(function () {
	'use strict';

	var donnees = (window.lvpEprelDonnees && window.lvpEprelDonnees.classes) || {};

	function formater(nombre, decimales) {
		return nombre.toFixed(decimales).replace('.', ',');
	}

	function euros(nombre) {
		return formater(nombre, 2) + ' €';
	}

	function lireNombre(champ, defaut) {
		if (!champ) {
			return defaut;
		}
		var valeur = parseFloat(String(champ.value).replace(',', '.'));
		return isNaN(valeur) || valeur < 0 ? 0 : valeur;
	}

	function initialiser(racine) {
		var boutons = racine.querySelectorAll('[data-lvp-classe]');
		var champCycles = racine.querySelector('[data-lvp-cycles]');
		var affichageCycles = racine.querySelector('[data-lvp-cycles-valeur]');
		var champElectricite = racine.querySelector('[data-lvp-prix-electricite]');
		var champEau = racine.querySelector('[data-lvp-prix-eau]');
		var comparaison = racine.querySelector('[data-lvp-comparaison]');

		var classe = 'C';
		var i;
		for (i = 0; i < boutons.length; i++) {
			if (boutons[i].classList.contains('est-active')) {
				classe = boutons[i].getAttribute('data-lvp-classe');
			}
		}

		function texte(selecteur, valeur) {
			var element = racine.querySelector(selecteur);
			if (element) {
				element.textContent = valeur;
			}
		}

		function calculer() {
			var ligne = donnees[classe];
			if (!ligne) {
				return;
			}
			var cyclesSemaine = parseInt(champCycles ? champCycles.value : '3', 10);
			if (isNaN(cyclesSemaine) || cyclesSemaine < 1) {
				cyclesSemaine = 1;
			}
			if (cyclesSemaine > 14) {
				cyclesSemaine = 14;
			}
			if (affichageCycles) {
				affichageCycles.textContent = String(cyclesSemaine);
			}

			var prixElectricite = lireNombre(champElectricite, 0);
			var prixEau = lireNombre(champEau, 0);

			var kwhCycle = ligne.kwh_100_cycles / 100;
			var litresCycle = ligne.litres_cycle;
			var coutCycle = kwhCycle * prixElectricite + (litresCycle * prixEau) / 1000;
			var cyclesAn = cyclesSemaine * 52;

			texte('[data-lvp-cout-cycle]', euros(coutCycle));
			texte('[data-lvp-kwh-cycle]', formater(kwhCycle, 2) + ' kWh');
			texte('[data-lvp-litres-cycle]', formater(litresCycle, 1) + ' L');
			texte('[data-lvp-cout-an]', euros(coutCycle * cyclesAn));
			texte('[data-lvp-kwh-an]', formater(kwhCycle * cyclesAn, 0) + ' kWh');
			texte('[data-lvp-litres-an]', formater(litresCycle * cyclesAn, 0) + ' L');

			if (comparaison) {
				if (classe === 'A' || !donnees.A) {
					comparaison.textContent = comparaison.getAttribute('data-texte-classe-a') || '';
				} else {
					var coutCycleA =
						(donnees.A.kwh_100_cycles / 100) * prixElectricite +
						(donnees.A.litres_cycle * prixEau) / 1000;
					var ecartAnnuel = (coutCycle - coutCycleA) * cyclesAn;
					var modele = comparaison.getAttribute('data-texte-ecart') || '';
					comparaison.textContent = modele
						.replace('%1$s', euros(ecartAnnuel))
						.replace('%2$s', classe);
				}
			}
		}

		for (i = 0; i < boutons.length; i++) {
			boutons[i].addEventListener('click', function () {
				var j;
				for (j = 0; j < boutons.length; j++) {
					boutons[j].classList.remove('est-active');
					boutons[j].setAttribute('aria-pressed', 'false');
				}
				this.classList.add('est-active');
				this.setAttribute('aria-pressed', 'true');
				classe = this.getAttribute('data-lvp-classe');
				calculer();
			});
		}

		[champCycles, champElectricite, champEau].forEach(function (champ) {
			if (champ) {
				champ.addEventListener('input', calculer);
			}
		});

		calculer();
	}

	function demarrer() {
		var racines = document.querySelectorAll('[data-lvp-eprel]');
		for (var i = 0; i < racines.length; i++) {
			initialiser(racines[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', demarrer);
	} else {
		demarrer();
	}
})();
