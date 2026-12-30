/*
 * Le curseur au premier champ en erreur, après un refus (identifiant `form--first-error`) : le contrôleur de
 * core-bundle (≥ 3.18), que le thème de formulaire monte sur chaque `<form>`. Un utilisateur au clavier ou au lecteur
 * d'écran atterrissait sur `<body>` après un 422 et devait chercher quoi corriger.
 *
 * ⚠️ Importé par son chemin dans `vendor/` : core-bundle déclare son dossier `assets/` à AssetMapper, qui suit un import
 * relatif et l'ajoute seul à l'importmap. Un import nu (`@jul6art/core-bundle/…`) demanderait une entrée d'importmap.php.
 */
export { default } from '../../../vendor/jul6art/core-bundle/assets/controllers/first-error_controller.js';
