import { Controller } from '@hotwired/stimulus';

/*
 * Mini-test du code de la route (accueil).
 * Une question à la fois ; à chaque réponse, la bonne est signalée, l'explication s'affiche,
 * puis « Question suivante ». À la fin : le score et une invitation à s'inscrire.
 * Sans JavaScript, toutes les questions et leurs explications restent lisibles.
 */
export default class extends Controller {
    static targets = ['question', 'explication', 'progression', 'fin', 'score', 'message'];
    static values = { total: Number };

    connect() {
        this.element.classList.add('est-interactif');
        this.recommencer();
    }

    recommencer() {
        this.index = 0;
        this.points = 0;
        this.questionTargets.forEach((q) => {
            q.classList.remove('est-repondue');
            q.querySelectorAll('.v-choix').forEach((b) => { b.disabled = false; b.classList.remove('est-juste', 'est-faux'); b.removeAttribute('aria-pressed'); });
            q.querySelector('.v-question-code__suivante').hidden = true;
        });
        this.finTarget.hidden = true;
        this.afficher(0);
    }

    repondre({ currentTarget: bouton, params: { juste, question } }) {
        const q = this.questionTargets[question];
        if (q.classList.contains('est-repondue')) return;
        q.classList.add('est-repondue');
        const boutons = [...q.querySelectorAll('.v-choix')];
        boutons.forEach((b) => { b.disabled = true; });
        bouton.setAttribute('aria-pressed', 'true');
        if (juste) {
            this.points += 1;
            bouton.classList.add('est-juste');
        } else {
            bouton.classList.add('est-faux');
            boutons.find((b) => b.dataset.quizJusteParam === '1')?.classList.add('est-juste');
        }
        const suivante = q.querySelector('.v-question-code__suivante');
        suivante.hidden = false;
        suivante.focus({ preventScroll: true });
    }

    suivante() {
        if (this.index + 1 < this.questionTargets.length) {
            this.afficher(this.index + 1);
            return;
        }
        this.questionTargets.forEach((q) => { q.hidden = true; });
        this.progressionTarget.textContent = 'Résultat';
        this.scoreTarget.textContent = `${this.points} sur ${this.totalValue}`;
        this.messageTarget.textContent = this.points === this.totalValue
            ? 'Sans faute ! Vous avez déjà de bons réflexes : le code ne vous fera pas peur.'
            : this.points > 0
                ? 'Bon début. Avec nos cours de code, ces panneaux deviendront des réflexes.'
                : 'Ce n\'est que le début : c\'est exactement ce que l\'on apprend en cours de code.';
        this.finTarget.hidden = false;
        this.finTarget.classList.remove('est-entree');
        void this.finTarget.offsetWidth; // relance l'animation d'entrée
        this.finTarget.classList.add('est-entree');
    }

    afficher(index) {
        this.index = index;
        this.questionTargets.forEach((q, i) => {
            q.hidden = i !== index;
            q.classList.toggle('est-entree', i === index);
        });
        this.progressionTarget.textContent = `Question ${index + 1} sur ${this.totalValue}`;
    }
}
