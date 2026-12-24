<?php
/**
 * Pages locales SEO & landing pages départementales (France & Belgique).
 *
 * Hub : /livraison-bois-de-chauffage/
 * Pages : /livraison-bois-de-chauffage/<slug>/
 *
 * Tous les tarifs et délais sont calculés en direct via BB_Livraison_Calcul / data/livraison.json
 * (aucun tarif codé en dur). Intègre title, meta description, canonical, JSON-LD Service + FAQPage
 * et un provider WP_Sitemaps natif.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Préfixe d'URL du hub des zones locales. */
const BB_ZONES_PREFIXE = 'livraison-bois-de-chauffage';

/**
 * Référentiel des 26 territoires prioritaires (France métropolitaine & Belgique).
 *
 * @return array<string,array<string,mixed>>
 */
function bb_zones_locales_liste(): array {
	static $zones = null;
	if ( null !== $zones ) {
		return $zones;
	}
	$zones = array(
		'saone-et-loire-71' => array(
			'slug'         => 'saone-et-loire-71',
			'nom'          => 'Saône-et-Loire',
			'code'         => '71',
			'dans'         => 'en Saône-et-Loire',
			'region'       => 'Bourgogne-Franche-Comté',
			'cp_exemple'   => '71700',
			'belgique'     => false,
			'villes'       => array( 'Tournus', 'Chalon-sur-Saône', 'Mâcon', 'Louhans', 'Cuisery', 'Sennecey-le-Grand', 'Pont-de-Vaux' ),
			'voisins'      => array( 'ain-01', 'jura-39', 'cote-dor-21', 'rhone-69' ),
			'intro_locale' => 'Livraison directe depuis notre base régionale de Bourgogne : bois fendu sec et extra sec, bûches compressées et granulés ENplus A1 livrés sur palette au plus près de votre stockage.',
		),
		'ain-01' => array(
			'slug'         => 'ain-01',
			'nom'          => 'Ain',
			'code'         => '01',
			'dans'         => 'dans l’Ain',
			'region'       => 'Auvergne-Rhône-Alpes',
			'cp_exemple'   => '01190',
			'belgique'     => false,
			'villes'       => array( 'Bourg-en-Bresse', 'Pont-de-Vaux', 'Saint-Laurent-sur-Saône', 'Replonges', 'Oyonnax', 'Ambérieu-en-Bugey' ),
			'voisins'      => array( 'saone-et-loire-71', 'jura-39', 'rhone-69', 'haute-savoie-74' ),
			'intro_locale' => 'De la Bresse au Bugey, nos tournées desservent l’Ain toute la saison de chauffe avec prise de rendez-vous 48 h avant la livraison.',
		),
		'cote-dor-21' => array(
			'slug'         => 'cote-dor-21',
			'nom'          => 'Côte-d’Or',
			'code'         => '21',
			'dans'         => 'en Côte-d’Or',
			'region'       => 'Bourgogne-Franche-Comté',
			'cp_exemple'   => '21000',
			'belgique'     => false,
			'villes'       => array( 'Dijon', 'Beaune', 'Chenôve', 'Talant', 'Chevigny-Saint-Sauveur', 'Auxonne' ),
			'voisins'      => array( 'saone-et-loire-71', 'jura-39', 'marne-51', 'rhone-69' ),
			'intro_locale' => 'Pour les hivers secs et froids de Côte-d’Or, profitez de palettes de chêne/hêtre prêtes à brûler et de granulés de bois livrés en tournée groupée.',
		),
		'jura-39' => array(
			'slug'         => 'jura-39',
			'nom'          => 'Jura',
			'code'         => '39',
			'dans'         => 'dans le Jura',
			'region'       => 'Bourgogne-Franche-Comté',
			'cp_exemple'   => '39000',
			'belgique'     => false,
			'villes'       => array( 'Lons-le-Saunier', 'Dole', 'Saint-Claude', 'Champagnole', 'Poligny', 'Arbois' ),
			'voisins'      => array( 'saone-et-loire-71', 'ain-01', 'cote-dor-21', 'haute-savoie-74' ),
			'intro_locale' => 'Chauffage au bois régulier ou appoint en montagne : nous livrons dans tout le Jura des combustibles à faible humidité (< 23 % ou < 15 %).',
		),
		'aisne-02' => array(
			'slug'         => 'aisne-02',
			'nom'          => 'Aisne',
			'code'         => '02',
			'dans'         => 'dans l’Aisne',
			'region'       => 'Hauts-de-France',
			'cp_exemple'   => '02870',
			'belgique'     => false,
			'villes'       => array( 'Crépy', 'Laon', 'Saint-Quentin', 'Soissons', 'Château-Thierry', 'Chauny', 'Tergnier' ),
			'voisins'      => array( 'oise-60', 'somme-80', 'marne-51', 'ardennes-08' ),
			'intro_locale' => 'Au cœur de l’Aisne où est implanté notre siège social à Crépy, commandez votre bois de chauffage, vos bûches densifiées et vos granulés en quelques clics.',
		),
		'oise-60' => array(
			'slug'         => 'oise-60',
			'nom'          => 'Oise',
			'code'         => '60',
			'dans'         => 'dans l’Oise',
			'region'       => 'Hauts-de-France',
			'cp_exemple'   => '60200',
			'belgique'     => false,
			'villes'       => array( 'Compiègne', 'Beauvais', 'Creil', 'Senlis', 'Noyon', 'Chantilly', 'Clermont' ),
			'voisins'      => array( 'aisne-02', 'somme-80', 'val-doise-95', 'seine-et-marne-77' ),
			'intro_locale' => 'Partout dans l’Oise, recevez vos palettes de bois sec, extra sec ou granulés certifiés avec un tarif clair et la livraison offerte dès 3 palettes.',
		),
		'nord-59' => array(
			'slug'         => 'nord-59',
			'nom'          => 'Nord',
			'code'         => '59',
			'dans'         => 'dans le Nord',
			'region'       => 'Hauts-de-France',
			'cp_exemple'   => '59000',
			'belgique'     => false,
			'villes'       => array( 'Lille', 'Dunkerque', 'Valenciennes', 'Douai', 'Cambrai', 'Maubeuge', 'Villeneuve-d’Ascq' ),
			'voisins'      => array( 'pas-de-calais-62', 'aisne-02', 'somme-80', 'belgique' ),
			'intro_locale' => 'De la métropole lilloise à l’Avesnois, nos livraisons groupées couvrent tout le Nord avec un prix plafonné et une boîte d’allume-feux offerte dès 3 palettes.',
		),
		'pas-de-calais-62' => array(
			'slug'         => 'pas-de-calais-62',
			'nom'          => 'Pas-de-Calais',
			'code'         => '62',
			'dans'         => 'dans le Pas-de-Calais',
			'region'       => 'Hauts-de-France',
			'cp_exemple'   => '62000',
			'belgique'     => false,
			'villes'       => array( 'Arras', 'Calais', 'Boulogne-sur-Mer', 'Lens', 'Béthune', 'Saint-Omer' ),
			'voisins'      => array( 'nord-59', 'somme-80', 'seine-maritime-76', 'belgique' ),
			'intro_locale' => 'Sur le littoral comme dans l’Artois, sécurisez votre stock d’hiver en bois fendu, bûches compressées ou granulés livrés sur palette filmée.',
		),
		'somme-80' => array(
			'slug'         => 'somme-80',
			'nom'          => 'Somme',
			'code'         => '80',
			'dans'         => 'dans la Somme',
			'region'       => 'Hauts-de-France',
			'cp_exemple'   => '80000',
			'belgique'     => false,
			'villes'       => array( 'Amiens', 'Abbeville', 'Péronne', 'Albert', 'Montdidier', 'Corbie' ),
			'voisins'      => array( 'aisne-02', 'oise-60', 'pas-de-calais-62', 'seine-maritime-76' ),
			'intro_locale' => 'En Picardie maritime comme autour d’Amiens, nous assurons la livraison de bois prêt à brûler et de granulés en sacs ou en vrac soufflé.',
		),
		'seine-et-marne-77' => array(
			'slug'         => 'seine-et-marne-77',
			'nom'          => 'Seine-et-Marne',
			'code'         => '77',
			'dans'         => 'en Seine-et-Marne',
			'region'       => 'Île-de-France',
			'cp_exemple'   => '77000',
			'belgique'     => false,
			'villes'       => array( 'Meaux', 'Melun', 'Fontainebleau', 'Chelles', 'Pontault-Combault', 'Coulommiers', 'Provins' ),
			'voisins'      => array( 'aisne-02', 'oise-60', 'essonne-91', 'marne-51' ),
			'intro_locale' => 'Maisons de la Brie ou de Seine-et-Marne : faites livrer votre bois de chauffage ou vos bûches compressées directement devant votre garage.',
		),
		'yvelines-78' => array(
			'slug'         => 'yvelines-78',
			'nom'          => 'Yvelines',
			'code'         => '78',
			'dans'         => 'dans les Yvelines',
			'region'       => 'Île-de-France',
			'cp_exemple'   => '78000',
			'belgique'     => false,
			'villes'       => array( 'Versailles', 'Rambouillet', 'Saint-Germain-en-Laye', 'Mantes-la-Jolie', 'Poissy', 'Houdan' ),
			'voisins'      => array( 'val-doise-95', 'essonne-91', 'oise-60', 'seine-maritime-76' ),
			'intro_locale' => 'Pour les cheminées, poêles et inserts des Yvelines, nous livrons des essences nobles séchées et des bûches densifiées propres et faciles à stocker.',
		),
		'essonne-91' => array(
			'slug'         => 'essonne-91',
			'nom'          => 'Essonne',
			'code'         => '91',
			'dans'         => 'en Essonne',
			'region'       => 'Île-de-France',
			'cp_exemple'   => '91000',
			'belgique'     => false,
			'villes'       => array( 'Évry-Courcouronnes', 'Étampes', 'Palaiseau', 'Corbeil-Essonnes', 'Massy', 'Dourdan' ),
			'voisins'      => array( 'seine-et-marne-77', 'yvelines-78', 'val-doise-95', 'oise-60' ),
			'intro_locale' => 'Du sud rural de l’Essonne aux secteurs pavillonnaires, commandez vos palettes en ligne avec un créneau confirmé par téléphone avant passage.',
		),
		'val-doise-95' => array(
			'slug'         => 'val-doise-95',
			'nom'          => 'Val-d’Oise',
			'code'         => '95',
			'dans'         => 'dans le Val-d’Oise',
			'region'       => 'Île-de-France',
			'cp_exemple'   => '95000',
			'belgique'     => false,
			'villes'       => array( 'Cergy', 'Pontoise', 'Argenteuil', 'L’Isle-Adam', 'Sarcelles', 'Magny-en-Vexin' ),
			'voisins'      => array( 'oise-60', 'yvelines-78', 'seine-et-marne-77', 'aisne-02' ),
			'intro_locale' => 'Du Vexin français aux portes de Paris, nous livrons le Val-d’Oise en bois sec, extra sec, granulés ENplus A1 et poêles livrés sur palette.',
		),
		'marne-51' => array(
			'slug'         => 'marne-51',
			'nom'          => 'Marne',
			'code'         => '51',
			'dans'         => 'dans la Marne',
			'region'       => 'Grand Est',
			'cp_exemple'   => '51100',
			'belgique'     => false,
			'villes'       => array( 'Reims', 'Châlons-en-Champagne', 'Épernay', 'Vitry-le-François', 'Sézanne' ),
			'voisins'      => array( 'aisne-02', 'ardennes-08', 'seine-et-marne-77', 'cote-dor-21' ),
			'intro_locale' => 'Autour de Reims, Épernay et Châlons, profitez de nos livraisons groupées à tarif fixe jusqu’à 35 € maximum, gratuites dès 3 palettes.',
		),
		'ardennes-08' => array(
			'slug'         => 'ardennes-08',
			'nom'          => 'Ardennes',
			'code'         => '08',
			'dans'         => 'dans les Ardennes',
			'region'       => 'Grand Est',
			'cp_exemple'   => '08000',
			'belgique'     => false,
			'villes'       => array( 'Charleville-Mézières', 'Sedan', 'Rethel', 'Givet', 'Vouziers' ),
			'voisins'      => array( 'aisne-02', 'marne-51', 'moselle-57', 'belgique' ),
			'intro_locale' => 'Terre de grands hivers, les Ardennes méritent un bois à haut pouvoir calorifique : livraison soignée de vos palettes de chêne/hêtre et granulés.',
		),
		'moselle-57' => array(
			'slug'         => 'moselle-57',
			'nom'          => 'Moselle',
			'code'         => '57',
			'dans'         => 'en Moselle',
			'region'       => 'Grand Est',
			'cp_exemple'   => '57000',
			'belgique'     => false,
			'villes'       => array( 'Metz', 'Thionville', 'Forbach', 'Sarreguemines', 'Saint-Avold', 'Sarrebourg' ),
			'voisins'      => array( 'bas-rhin-67', 'ardennes-08', 'marne-51', 'belgique' ),
			'intro_locale' => 'Dans toute la Moselle, nous livrons des palettes de bois extra sec (< 15 %) et des granulés certifiés pour des flambées propres tout l’hiver.',
		),
		'bas-rhin-67' => array(
			'slug'         => 'bas-rhin-67',
			'nom'          => 'Bas-Rhin',
			'code'         => '67',
			'dans'         => 'dans le Bas-Rhin',
			'region'       => 'Grand Est',
			'cp_exemple'   => '67000',
			'belgique'     => false,
			'villes'       => array( 'Strasbourg', 'Haguenau', 'Schiltigheim', 'Sélestat', 'Saverne', 'Obernai' ),
			'voisins'      => array( 'moselle-57', 'cote-dor-21', 'jura-39', 'marne-51' ),
			'intro_locale' => 'En Alsace du Nord comme à Strasbourg, équipez votre foyer avec nos palettes de bois sec, bûches de jour/nuit et granulés à haut rendement.',
		),
		'rhone-69' => array(
			'slug'         => 'rhone-69',
			'nom'          => 'Rhône',
			'code'         => '69',
			'dans'         => 'dans le Rhône',
			'region'       => 'Auvergne-Rhône-Alpes',
			'cp_exemple'   => '69001',
			'belgique'     => false,
			'villes'       => array( 'Lyon', 'Villefranche-sur-Saône', 'Villeurbanne', 'Tarare', 'Givors', 'Belleville-en-Beaujolais' ),
			'voisins'      => array( 'ain-01', 'saone-et-loire-71', 'isere-38', 'haute-savoie-74' ),
			'intro_locale' => 'Du Beaujolais aux monts du Lyonnais, commandez votre bois de chauffage ou vos granulés avec un prix de livraison transparent plafonné.',
		),
		'isere-38' => array(
			'slug'         => 'isere-38',
			'nom'          => 'Isère',
			'code'         => '38',
			'dans'         => 'en Isère',
			'region'       => 'Auvergne-Rhône-Alpes',
			'cp_exemple'   => '38000',
			'belgique'     => false,
			'villes'       => array( 'Grenoble', 'Vienne', 'Bourgoin-Jallieu', 'Voiron', 'Échirolles', 'La Tour-du-Pin' ),
			'voisins'      => array( 'rhone-69', 'ain-01', 'haute-savoie-74', 'jura-39' ),
			'intro_locale' => 'En plaine comme en vallée alpine, nos livraisons en Isère vous garantissent un bois fendu prêt à brûler et des granulés certifiés.',
		),
		'haute-savoie-74' => array(
			'slug'         => 'haute-savoie-74',
			'nom'          => 'Haute-Savoie',
			'code'         => '74',
			'dans'         => 'en Haute-Savoie',
			'region'       => 'Auvergne-Rhône-Alpes',
			'cp_exemple'   => '74000',
			'belgique'     => false,
			'villes'       => array( 'Annecy', 'Thonon-les-Bains', 'Annemasse', 'Cluses', 'Sallanches', 'Bonneville' ),
			'voisins'      => array( 'ain-01', 'jura-39', 'isere-38', 'rhone-69' ),
			'intro_locale' => 'Préparez sereinement les longues périodes de froid en Haute-Savoie avec notre bois extra sec, nos bûches de nuit et nos palettes de granulés.',
		),
		'seine-maritime-76' => array(
			'slug'         => 'seine-maritime-76',
			'nom'          => 'Seine-Maritime',
			'code'         => '76',
			'dans'         => 'en Seine-Maritime',
			'region'       => 'Normandie',
			'cp_exemple'   => '76000',
			'belgique'     => false,
			'villes'       => array( 'Rouen', 'Le Havre', 'Dieppe', 'Fécamp', 'Yvetot', 'Elbeuf' ),
			'voisins'      => array( 'somme-80', 'oise-60', 'yvelines-78', 'pas-de-calais-62' ),
			'intro_locale' => 'En Normandie, où l’humidité demande un combustible irréprochable, nos palettes filmées gardent votre bois bien sec jusqu’au déchargement.',
		),
		'loire-atlantique-44' => array(
			'slug'         => 'loire-atlantique-44',
			'nom'          => 'Loire-Atlantique',
			'code'         => '44',
			'dans'         => 'en Loire-Atlantique',
			'region'       => 'Pays de la Loire',
			'cp_exemple'   => '44000',
			'belgique'     => false,
			'villes'       => array( 'Nantes', 'Saint-Nazaire', 'Châteaubriant', 'Ancenis', 'Guérande', 'Pornic' ),
			'voisins'      => array( 'ille-et-vilaine-35', 'gironde-33', 'seine-maritime-76', 'yvelines-78' ),
			'intro_locale' => 'De Nantes à la presqu’île guérandaise, commandez votre bois de chauffage ou vos granulés livrés sur palette avec rendez-vous préalable.',
		),
		'ille-et-vilaine-35' => array(
			'slug'         => 'ille-et-vilaine-35',
			'nom'          => 'Ille-et-Vilaine',
			'code'         => '35',
			'dans'         => 'en Ille-et-Vilaine',
			'region'       => 'Bretagne',
			'cp_exemple'   => '35000',
			'belgique'     => false,
			'villes'       => array( 'Rennes', 'Saint-Malo', 'Fougères', 'Vitré', 'Redon', 'Bruz' ),
			'voisins'      => array( 'loire-atlantique-44', 'seine-maritime-76', 'somme-80', 'gironde-33' ),
			'intro_locale' => 'En Ille-et-Vilaine, nous livrons vos palettes de bois de chauffage sec, bûches compressées et sacs de granulés au tarif unique zone 4.',
		),
		'gironde-33' => array(
			'slug'         => 'gironde-33',
			'nom'          => 'Gironde',
			'code'         => '33',
			'dans'         => 'en Gironde',
			'region'       => 'Nouvelle-Aquitaine',
			'cp_exemple'   => '33000',
			'belgique'     => false,
			'villes'       => array( 'Bordeaux', 'Mérignac', 'Libourne', 'Arcachon', 'Langon', 'Pessac' ),
			'voisins'      => array( 'haute-garonne-31', 'loire-atlantique-44', 'rhone-69', 'ille-et-vilaine-35' ),
			'intro_locale' => 'En Gironde et autour de Bordeaux, profitez de nos livraisons groupées de bois sec, bûches compressées propres et poêles livrés sur palette.',
		),
		'haute-garonne-31' => array(
			'slug'         => 'haute-garonne-31',
			'nom'          => 'Haute-Garonne',
			'code'         => '31',
			'dans'         => 'en Haute-Garonne',
			'region'       => 'Occitanie',
			'cp_exemple'   => '31000',
			'belgique'     => false,
			'villes'       => array( 'Toulouse', 'Muret', 'Colomiers', 'Saint-Gaudens', 'Blagnac', 'Villefranche-de-Lauragais' ),
			'voisins'      => array( 'gironde-33', 'rhone-69', 'isere-38', 'loire-atlantique-44' ),
			'intro_locale' => 'Autour de Toulouse et jusqu’au Comminges, nos tournées desservent la Haute-Garonne à tarif fixe plafonné et gratuit dès 3 palettes.',
		),
		'belgique' => array(
			'slug'         => 'belgique',
			'nom'          => 'Belgique',
			'code'         => 'BE',
			'dans'         => 'en Belgique',
			'region'       => 'Wallonie, Bruxelles & Flandre',
			'cp_exemple'   => '1000',
			'belgique'     => true,
			'villes'       => array( 'Bruxelles', 'Liège', 'Charleroi', 'Namur', 'Mons', 'Tournai', 'Arlon' ),
			'voisins'      => array( 'nord-59', 'aisne-02', 'ardennes-08', 'moselle-57' ),
			'intro_locale' => 'Livraison dans toute la Belgique (Wallonie, Bruxelles et Flandre) : bois de chauffage, bûches compressées et granulés ENplus A1 au tarif fixe transparent.',
		),
	);
	return $zones;
}

/**
 * Calcule les tarifs et délais réels d'un territoire via BB_Livraison_Calcul.
 *
 * @param array<string,mixed> $t Territoire.
 * @return array{zone:int,nom:string,delai:string,p1:float,p2:float,colis:float,proche:bool}
 */
function bb_zone_locale_tarifs( array $t ): array {
	$res = bb_livraison()->calculer(
		array(
			'codePostal' => (string) $t['cp_exemple'],
			'belgique'   => ! empty( $t['belgique'] ),
			'lignes'     => array( array( 'prix' => 0, 'quantite' => 1, 'type' => 'bois' ) ),
		)
	);
	return array(
		'zone'   => (int) ( $res['zone'] ?? 4 ),
		'nom'    => (string) ( $res['nom'] ?? '' ),
		'delai'  => (string) ( $res['delai'] ?? '' ),
		'p1'     => (float) ( $res['p1'] ?? 35 ),
		'p2'     => (float) ( $res['p2'] ?? 35 ),
		'colis'  => (float) ( $res['colis'] ?? 35 ),
		'proche' => ! empty( $res['proche'] ),
	);
}

/**
 * Détecte si la requête correspond au hub ou à une fiche locale SEO.
 *
 * @return array{type:string,slug:string,territoire:?array<string,mixed>}|null
 */
function bb_zone_locale_route(): ?array {
	static $route = false;
	if ( false !== $route ) {
		return $route;
	}
	$chemin = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
	$base   = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $base && 0 === strpos( $chemin, $base . '/' ) ) {
		$chemin = substr( $chemin, strlen( $base ) + 1 );
	}
	if ( BB_ZONES_PREFIXE === $chemin ) {
		$route = array(
			'type'       => 'hub',
			'slug'       => '',
			'territoire' => null,
		);
		return $route;
	}
	$pref = BB_ZONES_PREFIXE . '/';
	if ( 0 === strpos( $chemin, $pref ) ) {
		$slug  = trim( substr( $chemin, strlen( $pref ) ), '/' );
		$liste = bb_zones_locales_liste();
		if ( isset( $liste[ $slug ] ) ) {
			$route = array(
				'type'       => 'zone',
				'slug'       => $slug,
				'territoire' => $liste[ $slug ],
			);
			return $route;
		}
	}
	$route = null;
	return null;
}

/* URL canonique stable (sans redirection WP intempestive). */
add_filter(
	'redirect_canonical',
	static function ( $redirect_url ) {
		return null !== bb_zone_locale_route() ? false : $redirect_url;
	}
);

/* Sitemap XML autonome (/sitemap-zones.xml) compatible All in One SEO + déclaration robots.txt. */
add_action(
	'template_redirect',
	static function () {
		$chemin = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
		if ( 'sitemap-zones.xml' !== $chemin ) {
			return;
		}
		global $wp_query;
		if ( isset( $wp_query ) && $wp_query instanceof WP_Query ) {
			$wp_query->is_404 = false;
		}
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8', true );
		header( 'Cache-Control: public, max-age=3600', true );
		header( 'X-LiteSpeed-Cache-Control: public,max-age=3600', true );

		$maj = gmdate( 'Y-m-d' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		$urls = array( home_url( '/' . BB_ZONES_PREFIXE . '/' ) );
		foreach ( bb_zones_locales_liste() as $slug => $t ) {
			$urls[] = home_url( '/' . BB_ZONES_PREFIXE . '/' . $slug . '/' );
		}
		foreach ( $urls as $u ) {
			echo "\t<url><loc>" . htmlspecialchars( $u, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . "</loc><lastmod>{$maj}</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url>\n";
		}
		echo "</urlset>\n";
		exit;
	},
	1
);

add_filter(
	'robots_txt',
	static function ( string $output ): string {
		$ligne = 'Sitemap: ' . home_url( '/sitemap-zones.xml' );
		if ( false !== stripos( $output, 'sitemap-zones.xml' ) ) {
			return $output;
		}
		return rtrim( $output ) . "\n" . $ligne . "\n";
	},
	100
);

/* Statut HTTP 200 et neutralisation de la 404. */
add_action(
	'template_redirect',
	static function () {
		if ( null === bb_zone_locale_route() ) {
			return;
		}
		global $wp_query;
		if ( isset( $wp_query ) && $wp_query instanceof WP_Query ) {
			$wp_query->is_404     = false;
			$wp_query->is_page    = true;
			$wp_query->is_home    = false;
			$wp_query->is_archive = false;
		}
		status_header( 200 );
	},
	1
);

/* Feuille de style dédiée sur les pages locales et la page /livraison/. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( null !== bb_zone_locale_route() || is_page( 'livraison' ) ) {
			bb_style( 'zones-locales', 'zones-locales.css', array( 'bb-base' ) );
		}
	}
);

/* Gabarit de rendu. */
add_filter(
	'template_include',
	static function ( string $gabarit ): string {
		if ( null === bb_zone_locale_route() ) {
			return $gabarit;
		}
		return BB_DIR . '/template-parts/livraison/zone-locale.php';
	},
	99
);

/* Balise <title> unique. */
add_filter(
	'document_title_parts',
	static function ( array $parts ): array {
		$r = bb_zone_locale_route();
		if ( null === $r ) {
			return $parts;
		}
		if ( 'hub' === $r['type'] ) {
			$parts['title'] = 'Livraison bois de chauffage par département & Belgique';
		} elseif ( ! empty( $r['territoire'] ) ) {
			$t              = $r['territoire'];
			$parts['title'] = sprintf( 'Livraison bois de chauffage & granulés %s (%s)', $t['dans'], $t['code'] );
		}
		return $parts;
	},
	25
);

/* Meta description, canonical et Open Graph via le filtre bb_seo_meta. */
add_filter(
	'bb_seo_meta',
	static function ( array $meta ): array {
		$r = bb_zone_locale_route();
		if ( null === $r ) {
			return $meta;
		}
		if ( 'hub' === $r['type'] ) {
			return array(
				'title'       => wp_get_document_title(),
				'description' => 'Zones, délais et tarifs réels de livraison de bois de chauffage, bûches compressées et granulés ENplus A1 par département en France et en Belgique.',
				'url'         => home_url( '/' . BB_ZONES_PREFIXE . '/' ),
				'type'        => 'website',
			);
		}
		$t      = $r['territoire'];
		$tarifs = bb_zone_locale_tarifs( $t );
		return array(
			'title'       => wp_get_document_title(),
			'description' => bb_seo_texte(
				sprintf(
					'Livraison de bois de chauffage, bûches compressées et granulés %s (%s) : %s, dès %s la palette, offerte dès 3 palettes. %s…',
					$t['dans'],
					$t['code'],
					$tarifs['delai'],
					bb_eur( $tarifs['p1'] ),
					implode( ', ', array_slice( $t['villes'], 0, 4 ) )
				)
			),
			'url'         => home_url( '/' . BB_ZONES_PREFIXE . '/' . $r['slug'] . '/' ),
			'type'        => 'website',
		);
	}
);

/* JSON-LD dédié : BreadcrumbList + Service local + FAQPage. */
add_action(
	'wp_head',
	static function () {
		$r = bb_zone_locale_route();
		if ( null === $r ) {
			return;
		}
		$accueil = bb_url( 'accueil' );
		$hub_url = home_url( '/' . BB_ZONES_PREFIXE . '/' );
		$graphe  = array();

		if ( 'hub' === $r['type'] ) {
			$graphe[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => $accueil ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Livraison par département', 'item' => $hub_url ),
				),
			);
		} else {
			$t        = $r['territoire'];
			$url      = home_url( '/' . BB_ZONES_PREFIXE . '/' . $r['slug'] . '/' );
			$tarifs   = bb_zone_locale_tarifs( $t );
			$graphe[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => $accueil ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Livraison', 'item' => bb_url( 'livraison' ) ),
					array( '@type' => 'ListItem', 'position' => 3, 'name' => $t['nom'], 'item' => $url ),
				),
			);
			$graphe[] = array(
				'@type'       => 'Service',
				'name'        => sprintf( 'Livraison de bois de chauffage et granulés %s (%s)', $t['dans'], $t['code'] ),
				'serviceType' => 'Livraison de bois de chauffage, bûches compressées et granulés de bois',
				'provider'    => array( '@id' => $accueil . '#organization' ),
				'areaServed'  => array(
					'@type' => ! empty( $t['belgique'] ) ? 'Country' : 'AdministrativeArea',
					'name'  => $t['nom'],
				),
				'offers'      => array(
					'@type'         => 'Offer',
					'price'         => number_format( $tarifs['p1'], 2, '.', '' ),
					'priceCurrency' => 'EUR',
					'description'   => sprintf( '1 palette livrée %s (%s). Offerte dès 3 palettes.', $t['dans'], $tarifs['delai'] ),
				),
			);
			$graphe[] = array(
				'@type'      => 'FAQPage',
				'mainEntity' => array(
					array(
						'@type'          => 'Question',
						'name'           => sprintf( 'Quel est le prix de livraison d’une palette %s ?', $t['dans'] ),
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => sprintf(
								'Le tarif est de %s pour 1 palette et %s pour 2 palettes (%s). Dès 3 palettes commandées, la livraison est offerte avec 1 boîte d’allume-feux.',
								bb_eur( $tarifs['p1'] ),
								bb_eur( $tarifs['p2'] ),
								$tarifs['nom']
							),
						),
					),
					array(
						'@type'          => 'Question',
						'name'           => sprintf( 'Quel est le délai de livraison %s ?', $t['dans'] ),
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => sprintf(
								'Pour %s (%s), le délai estimé est : %s. Nous vous appelons 48 h avant la livraison pour confirmer votre créneau.',
								$t['nom'],
								$t['code'],
								$tarifs['delai']
							),
						),
					),
					array(
						'@type'          => 'Question',
						'name'           => sprintf( 'Quelles villes livrez-vous %s ?', $t['dans'] ),
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => sprintf(
								'Nous livrons toutes les communes %s, notamment %s.',
								$t['dans'],
								implode( ', ', $t['villes'] )
							),
						),
					),
				),
			);
		}

		printf(
			'<script type="application/ld+json">%s</script>' . "\n",
			wp_json_encode(
				array(
					'@context' => 'https://schema.org',
					'@graph'   => $graphe,
				),
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
			)
		);
	},
	26
);

/* Provider Sitemap natif WordPress (/wp-sitemap-zones-1.xml). */
add_action(
	'init',
	static function () {
		if ( ! class_exists( 'WP_Sitemaps_Provider' ) || ! function_exists( 'wp_register_sitemap_provider' ) ) {
			return;
		}
		if ( ! class_exists( 'BB_Zones_Locales_Sitemap_Provider' ) ) {
			class BB_Zones_Locales_Sitemap_Provider extends WP_Sitemaps_Provider {
				public function __construct() {
					$this->name        = 'zones';
					$this->object_type = 'zone';
				}
				public function get_url_list( $page_num, $object_subtype = '' ) {
					if ( 1 !== (int) $page_num ) {
						return array();
					}
					$urls = array(
						array( 'loc' => home_url( '/' . BB_ZONES_PREFIXE . '/' ) ),
					);
					foreach ( bb_zones_locales_liste() as $slug => $t ) {
						$urls[] = array( 'loc' => home_url( '/' . BB_ZONES_PREFIXE . '/' . $slug . '/' ) );
					}
					return $urls;
				}
				public function get_max_num_pages( $object_subtype = '' ) {
					return 1;
				}
			}
		}
		wp_register_sitemap_provider( 'zones', new BB_Zones_Locales_Sitemap_Provider() );
	},
	20
);

/**
 * Bloc de maillage interne vers les 26 territoires (affiché en bas de /livraison/).
 */
function bb_zones_locales_bloc_maillage(): void {
	$liste   = bb_zones_locales_liste();
	$hub_url = home_url( '/' . BB_ZONES_PREFIXE . '/' );
	?>
	<section class="zl-maillage" aria-labelledby="zl-maillage-titre">
		<div class="zl-in">
			<div class="zl-maillage__tete">
				<div>
					<span class="zl-mono zl-surtitre">France &amp; Belgique</span>
					<h2 id="zl-maillage-titre" class="zl-h2">Livraison par département</h2>
				</div>
				<a class="zl-lien" href="<?php echo esc_url( $hub_url ); ?>">Voir toutes les zones →</a>
			</div>
			<ul class="zl-tags">
				<?php foreach ( $liste as $slug => $t ) : ?>
					<li><a href="<?php echo esc_url( home_url( '/' . BB_ZONES_PREFIXE . '/' . $slug . '/' ) ); ?>"><?php echo esc_html( $t['nom'] . ' (' . $t['code'] . ')' ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php
}
