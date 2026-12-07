import { Controller } from '@hotwired/stimulus';

/* Menu du site vitrine sur petit écran : ouverture / fermeture (touche Échap pour fermer). */
export default class extends Controller {
    static targets = ['bouton', 'panneau'];

    basculer() {
        this.ouvert(this.boutonTarget.getAttribute('aria-expanded') !== 'true');
    }

    fermer() {
        if (this.boutonTarget.getAttribute('aria-expanded') === 'true') {
            this.ouvert(false);
            this.boutonTarget.focus();
        }
    }

    ouvert(etat) {
        this.boutonTarget.setAttribute('aria-expanded', etat ? 'true' : 'false');
        this.panneauTarget.classList.toggle('est-ouvert', etat);
        this.boutonTarget.querySelector('i').className = etat ? 'bi bi-x-lg' : 'bi bi-list';
    }
}
