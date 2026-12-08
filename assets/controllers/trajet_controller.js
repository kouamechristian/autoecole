import { Controller } from '@hotwired/stimulus';

/*
 * Page « Le parcours » : la voiture de l'école avance sur la route au fil du défilement,
 * et chaque borne s'allume quand la voiture l'atteint.
 * Si l'utilisateur demande à réduire les animations, la voiture est garée au bout et toutes les bornes sont allumées.
 */
export default class extends Controller {
    static targets = ['voiture', 'borne'];

    connect() {
        this.reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.element.classList.add('est-anime');
        if (this.reduit) {
            this.appliquer(1);
            return;
        }
        this.surDefilement = () => {
            cancelAnimationFrame(this.image);
            this.image = requestAnimationFrame(() => this.calculer());
        };
        window.addEventListener('scroll', this.surDefilement, { passive: true });
        window.addEventListener('resize', this.surDefilement);
        this.calculer();
    }

    disconnect() {
        window.removeEventListener('scroll', this.surDefilement);
        window.removeEventListener('resize', this.surDefilement);
        cancelAnimationFrame(this.image);
    }

    calculer() {
        const zone = this.element.getBoundingClientRect();
        const hauteur = window.innerHeight;
        // 0 quand le haut de la route arrive aux trois quarts de l'écran, 1 quand son bas atteint le milieu.
        const debut = hauteur * 0.75;
        const course = zone.height + debut - hauteur * 0.5;
        this.appliquer(Math.min(1, Math.max(0, (debut - zone.top) / course)));
    }

    appliquer(avance) {
        this.element.style.setProperty('--avance', avance.toFixed(4));
        const n = this.borneTargets.length;
        this.borneTargets.forEach((b, i) => b.classList.toggle('est-atteinte', avance >= (n > 1 ? i / (n - 1) : 0) - 0.02));
    }
}
