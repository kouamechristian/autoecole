import { Controller } from '@hotwired/stimulus';

/*
 * Animations du site vitrine.
 * - Apparition des blocs au défilement (en cascade pour les éléments d'une même liste).
 * - En-tête qui se resserre et prend une ombre dès qu'on a défilé.
 * Sans JavaScript ou si l'utilisateur demande à réduire les animations, tout reste affiché normalement :
 * les états masqués ne s'appliquent que sous la classe « v-anime », posée ici.
 */
const SELECTEURS = [
    '.v-titre', '.v-intro', '.v-titre-ligne',
    '.v-atout', '.v-apercu > li', '.v-categorie', '.v-bareme tbody tr',
    '.v-borne', '.v-question', '.v-contact', '.v-agence', '.v-modes > li',
    '.v-appel__ligne', '.v-pied__grille > div',
    '.v-vignette', '.v-test__texte', '.v-quiz', '.v-espace-promo__liste > li', '.v-telephone',
].join(', ');

export default class extends Controller {
    connect() {
        this.surDefilement = () => this.element.classList.toggle('est-defile', window.scrollY > 8);
        window.addEventListener('scroll', this.surDefilement, { passive: true });
        this.surDefilement();

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;

        const elements = [...this.element.querySelectorAll(SELECTEURS)];
        elements.forEach((el) => {
            // Rang parmi les frères animés : sert au décalage de la cascade (plafonné pour les longues listes)
            const freres = [...el.parentElement.children].filter((f) => f.matches(SELECTEURS));
            el.style.setProperty('--rang', Math.min(freres.indexOf(el), 6));
            el.classList.add('v-apparition');
        });

        this.observateur = new IntersectionObserver((entrees) => {
            entrees.forEach((e) => {
                if (!e.isIntersecting) return;
                e.target.classList.add('est-visible');
                this.observateur.unobserve(e.target);
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });

        this.element.classList.add('v-anime');
        elements.forEach((el) => this.observateur.observe(el));
    }

    disconnect() {
        window.removeEventListener('scroll', this.surDefilement);
        this.observateur?.disconnect();
    }
}
