import { Controller } from '@hotwired/stimulus';

/*
 * Slider du bandeau d'accueil (site vitrine).
 * Défilement automatique, mis en pause au survol, au focus clavier, quand l'onglet est masqué,
 * par le bouton pause, et désactivé si l'utilisateur a demandé à réduire les animations.
 */
export default class extends Controller {
    static targets = ['diapo', 'point', 'pause'];
    static values = { intervalle: { type: Number, default: 5000 } };

    connect() {
        this.index = Math.max(0, this.diapoTargets.findIndex((d) => d.classList.contains('est-active')));
        this.enPause = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.survol = false;
        this.afficher(this.index, false);
        this.majBoutonPause();
        this.surVisibilite = () => this.planifier();
        document.addEventListener('visibilitychange', this.surVisibilite);
        this.planifier();
    }

    disconnect() {
        clearTimeout(this.minuteur);
        document.removeEventListener('visibilitychange', this.surVisibilite);
    }

    suivante() { this.afficher(this.index + 1); }
    precedente() { this.afficher(this.index - 1); }
    aller(event) { this.afficher(Number(event.currentTarget.dataset.index)); }

    basculerPause() {
        this.enPause = !this.enPause;
        this.majBoutonPause();
        this.planifier();
    }

    suspendre() { this.survol = true; this.planifier(); }
    reprendre(event) {
        // Le focus reste dans le slider : on ne reprend pas.
        if (event?.type === 'focusout' && this.element.contains(event.relatedTarget)) return;
        this.survol = false;
        this.planifier();
    }

    clavier(event) {
        if (event.key === 'ArrowRight') { this.suivante(); event.preventDefault(); }
        if (event.key === 'ArrowLeft') { this.precedente(); event.preventDefault(); }
    }

    afficher(index, annoncer = true) {
        const n = this.diapoTargets.length;
        this.index = ((index % n) + n) % n;
        this.diapoTargets.forEach((d, i) => {
            const active = i === this.index;
            d.classList.toggle('est-active', active);
            d.setAttribute('aria-hidden', active ? 'false' : 'true');
            d.inert = !active; // liens des diapos masquées hors de la tabulation
        });
        this.pointTargets.forEach((p, i) => p.setAttribute('aria-current', i === this.index ? 'true' : 'false'));
        // Annonce aux lecteurs d'écran uniquement quand l'utilisateur change lui-même de diapo
        this.element.querySelector('.v-slider__piste')?.setAttribute('aria-live', annoncer && this.enPause ? 'polite' : 'off');
        this.planifier();
    }

    planifier() {
        clearTimeout(this.minuteur);
        if (this.enPause || this.survol || document.hidden || this.diapoTargets.length < 2) return;
        this.minuteur = setTimeout(() => this.afficher(this.index + 1, false), this.intervalleValue);
    }

    majBoutonPause() {
        if (!this.hasPauseTarget) return;
        this.pauseTarget.setAttribute('aria-label', this.enPause ? 'Lancer le défilement' : 'Mettre le défilement en pause');
        this.pauseTarget.innerHTML = this.enPause
            ? '<i class="bi bi-play-fill" aria-hidden="true"></i>'
            : '<i class="bi bi-pause-fill" aria-hidden="true"></i>';
    }
}
