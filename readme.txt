=== Dishwasher Cycle Cost Calculator (EPREL data) ===
Contributors: lavevaissellepratique
Tags: dishwasher, consumption, energy, calculator, eprel
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Estimated cost of a dishwasher cycle (electricity + water) by energy class, from EPREL medians covering 7,988 models.

== Description ==

How much does a dishwasher cycle really cost your readers, with their energy class and their tariffs? This plugin displays a simple, instant calculator (in French): the visitor picks an energy class (A to G), a number of cycles per week, and electricity and water prices, and gets the cost per cycle, the cost per year, and the kWh and litres used.

= Online calculator and full study =

The same calculator is available online in French: [calculateur du coût d'un cycle de lave-vaisselle](https://www.lavevaissellepratique.com/p/calculateur-combien-coute-un-cycle-de.html). The complete EPREL study behind the figures (7,988 models, medians by energy class, method and limits) is published here: [étude de consommation des lave-vaisselle, données EPREL](https://www.lavevaissellepratique.com/2026/11/etude-consommation-lave-vaisselle-eprel.html).

= Sourced figures, not estimates =

The consumption values are the **EPREL medians by energy class** for 13 to 14 place-setting dishwashers (eco programme), calculated from **JeChange's published extraction of the European EPREL registry data** — 7,988 models. The dataset is deposited under DOI [10.5281/zenodo.24608613](https://doi.org/10.5281/zenodo.24608613). Provenance is shown under the calculator in plain text.

| Class | Electricity (kWh/100 cycles) | Water (L/cycle) | EPREL models |
| --- | --- | --- | --- |
| A | 54 | 9.0 | 1,343 |
| B | 64 | 9.0 | 1,034 |
| C | 75 | 9.8 | 1,556 |
| D | 85 | 10.5 | 2,063 |
| E | 94 | 11.0 | 1,847 |
| F | 104 | 11.7 | 121 |
| G | 108 | 10.0 | 24 |

Two things the table makes obvious: electricity doubles from A to G, while water varies little — and does not follow the letter, because the energy class only judges eco-programme electricity.

= Formulas =

* kWh per cycle = median kWh/100 cycles / 100
* Cost per cycle = kWh/cycle x electricity price (EUR/kWh) + litres/cycle x water price (EUR/m3) / 1000
* Annual projections = per-cycle values x cycles per week x 52

= Default prices, always editable =

* Electricity: 0.2001 EUR/kWh incl. tax — French regulated Base tariff, price grid of 1 August 2026.
* Water: 4.89 EUR/m3 incl. tax and sanitation — SISPEA national average (2026 report, 2024 data).

These are dated national benchmarks: the administrator can change the defaults in Settings, and every visitor can enter the prices from their own bill directly in the tool.

= Privacy =

* No external server call, no third-party resource loaded.
* No cookie, no tracking, no data collection.
* Calculation happens entirely in the visitor's browser; nothing is sent to your site.
* CSS and JavaScript files load only on pages displaying the calculator.

= No forced link =

In line with WordPress.org directory guideline 10, **no link is displayed by default**. If you wish, you can enable a source credit under the calculator in the plugin settings, via the shortcode attribute `mention_source="oui"` or the block toggle. The calculator works identically with or without this credit.

= Insertion =

* "Calculateur coût cycle lave-vaisselle" block in the editor, with settings in the sidebar.
* Or shortcode: `[calculateur_cout_cycle_lave_vaisselle]`
* Optional shortcode attributes: `classe` (A to G), `cycles_semaine` (1 to 14), `prix_electricite` (EUR/kWh), `prix_eau` (EUR/m3), `mention_source` (oui/non). Example: `[calculateur_cout_cycle_lave_vaisselle classe="B" cycles_semaine="4"]`
* Several calculators can coexist on the same page; each is independent.

= Limits to know =

* Scope: 13-14 place-setting models, eco programme — the one on the energy label. An intensive programme uses more; a 9-10 place-setting appliance uses less in absolute terms.
* Medians, not promises: within a class, models differ from the median. For a specific model, the EPREL sheet reached via the QR code on its label gives exact values.
* Detergent, salt, rinse aid and maintenance are not counted: an all-in cycle costs more than the electricity + water pair calculated here.

== Screenshots ==

1. The calculator as visitors see it: energy class A to G, cycles per week, editable electricity and water prices, instant cost per cycle and per year from EPREL medians.

== Installation ==

1. In WordPress admin, go to Plugins > Add New, search for the plugin, then click Install and Activate. (Or upload the ZIP via Plugins > Add New > Upload Plugin.)
2. Insert the calculator block in a page or post, or paste the shortcode `[calculateur_cout_cycle_lave_vaisselle]`.
3. Optional: adjust default values (class, cycles, prices) in the plugin settings.

No configuration is required for a first display.

== Frequently Asked Questions ==

= Where do the consumption values come from? =

They are the EPREL medians by energy class for 13 to 14 place-setting models (eco programme), calculated from JeChange's published extraction of the European EPREL registry data, covering 7,988 models. The dataset is deposited under DOI 10.5281/zenodo.24608613. This is not an extraction performed by the plugin author, and provenance is declared under the calculator as in this file.

= Why does class F use more water than class G? =

Because the energy label letter only judges eco-programme electricity; water is separate information, outside the class calculation. The medians show it: F is 11.7 L/cycle and G 10.0 L/cycle, the latter based on only 24 models, so a less robust median.

= Are the default prices up to date? =

They are dated national benchmarks, shown with their source under each field: electricity at the French regulated Base tariff (grid of 1 August 2026, 0.2001 EUR/kWh) and water at the SISPEA national average (2026 report, 2024 data, 4.89 EUR/m3). The administrator can change these defaults, and every visitor can enter their own prices.

= Does the plugin contact an external server? =

No. No outgoing request, no third-party resource, no cookie, no tracking. The medians are embedded in the plugin and calculation happens in the visitor's browser.

= Is a link to the author's site displayed? =

No, not by default. A source credit with a link can be explicitly enabled by the administrator (site setting, shortcode attribute or block toggle), in line with WordPress.org directory guideline 10. The calculator works identically without it.

= Can I display several calculators on the same page? =

Yes. Each block or shortcode is independent, with its own default values.

= What happens on uninstall? =

The single settings option created by the plugin is deleted. No table is created and no other data is stored.

== Changelog ==

= 1.0.1 =
* Added links to the online calculator and the full EPREL study in the plugin description. No functional change.

= 1.0.0 =
* First public release.
* Cost per cycle and per year calculator (electricity + water) from EPREL medians by energy class (7,988 models, 13-14 place settings, JeChange's published extraction, DOI 10.5281/zenodo.24608613).
* Dynamic block and shortcode `[calculateur_cout_cycle_lave_vaisselle]`, default settings in admin.
* Optional source credit, disabled by default (WordPress.org guideline 10).
* No external call, no cookie, no tracking.

== Upgrade Notice ==

= 1.0.1 =
Documentation links only; no functional change.

= 1.0.0 =
First public release.

== Licence and data provenance ==

Code under GPLv2 or later. The EPREL medians embedded in the plugin were calculated from JeChange's published extraction of the European EPREL registry data (7,988 dishwasher models, 13 to 14 place settings, eco programme); dataset deposited under DOI 10.5281/zenodo.24608613. Default prices are dated public benchmarks: French regulated electricity Base tariff (grid of 1 August 2026) and SISPEA national average water price (2026 report, 2024 data).
