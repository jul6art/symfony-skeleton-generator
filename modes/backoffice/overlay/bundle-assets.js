const fs = require('fs');
const path = require('path');

/**
 * Racine d'un bundle maison — `vendor/jul6art/<paquet>`.
 *
 * Le repli sur `../BUNDLES/<paquet>` sert à une boucle de développement locale, où
 * `vendor/jul6art/<paquet>` est un lien symbolique vers un chemin qui n'existe que dans le
 * conteneur PHP : `fs.existsSync()` suit les liens, donc il répond `false` sur un lien cassé.
 */
function bundleRoot(pkg) {
    const vendor = path.resolve(__dirname, 'vendor/jul6art', pkg);

    return fs.existsSync(vendor) ? vendor : path.resolve(__dirname, '../BUNDLES', pkg);
}

/**
 * Chemin des assets front livrés par un bundle maison — `<racine>/assets`.
 *
 * ⚠️ La résolution se fait sur la RACINE et non sur `assets` : un bundle qui n'expose que des
 * gabarits n'a pas de répertoire `assets/`, et tester son existence faisait retomber TOUS ses
 * chemins sur `../BUNDLES/` — présent sur la machine du développeur, absent partout ailleurs.
 * Le build passait ici et purgeait les classes en CI, ce qui est le pire des deux mondes.
 *
 * Utilisé par `webpack.config.mjs` (alias) ET par `postcss.config.js` (`@import` des feuilles). Les fichiers
 * que Tailwind lit sont les `@source` d'`assets/styles/app.css` : un bundle ajouté ici s'y ajoute aussi, sinon
 * les classes que seul son JS ou ses gabarits écrivent sont purgées — en production seulement.
 */
function bundleAssets(pkg) {
    return path.join(bundleRoot(pkg), 'assets');
}

/** Les bundles qui livrent du JS et du CSS : alias webpack, imports postcss. */
/**
 * ⚠️ `core-bundle` n'y est pas pour du style : il porte le REGISTRE de traduction
 * (`@jul6art/core-bundle/i18n/registry`) que `app.js` alimente et que le mixin du
 * `datatable-bundle` ré-exporte. Sans cet alias, le build échoue à la résolution — bruyamment,
 * ce qui est le bon échec pour un alias manquant.
 */
const FRONT_BUNDLES = ['core-bundle', 'datatable-bundle', 'admin-bundle'];

function bundleAliases() {
    return Object.fromEntries(FRONT_BUNDLES.map((pkg) => [`@jul6art/${pkg}`, bundleAssets(pkg)]));
}

module.exports = { FRONT_BUNDLES, bundleRoot, bundleAssets, bundleAliases };
