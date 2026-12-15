import { Controller } from '@hotwired/stimulus';

/*
 * Le curseur au premier champ en erreur, après un refus (identifiant `form--first-error`).
 *
 * Le thème de formulaire le monte sur chaque `<form>` : un utilisateur au clavier ou au lecteur d'écran atterrissait
 * sur `<body>` après un 422 et devait chercher quoi corriger. Sur un formulaire sans erreur, il ne fait rien — il ne
 * prend jamais le focus d'une page qui vient de s'ouvrir.
 *
 * ⚠️ La même logique que `first-error_controller` d'admin-bundle (≥ 1.53), écrite ici parce qu'un projet AssetMapper
 * ne voit pas les contrôleurs du bundle (ils ne sont servis qu'aux projets Encore) ; registre des sparadraps, n° 12.
 * Différé d'une micro-tâche, comme `autofocus`.
 */
export default class extends Controller {
    connect() {
        queueMicrotask(() => this.focusFirstError());
    }

    focusFirstError() {
        const field = this.element.querySelector('[aria-invalid="true"]');
        if (!(field instanceof HTMLElement)) {
            return;
        }

        try {
            field.focus({ preventScroll: false });
        } catch (_) {
            // Un widget qui refuse le focus : silence, un confort ne casse pas le formulaire.
        }
    }
}
