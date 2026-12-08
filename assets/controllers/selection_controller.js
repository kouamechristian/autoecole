import { Controller } from '@hotwired/stimulus';

/*
 * Suppression multiple dans les listes du back-office.
 * - « tout cocher » coche / décoche toutes les lignes de la page ;
 * - le bouton « Supprimer » reste grisé tant que rien n'est coché et affiche le nombre sélectionné ;
 * - une confirmation est demandée avant l'envoi.
 */
export default class extends Controller {
    static targets = ['case', 'tout', 'bouton', 'compteur', 'formulaire'];
    static values = { nom: { type: String, default: 'élément(s)' } };

    connect() {
        this.miseAJour();
    }

    toutCocher() {
        this.caseTargets.forEach((c) => { c.checked = this.toutTarget.checked; });
        this.miseAJour();
    }

    miseAJour() {
        const n = this.cochees().length;
        if (this.hasBoutonTarget) this.boutonTarget.disabled = n === 0;
        if (this.hasCompteurTarget) {
            this.compteurTarget.textContent = n;
            this.compteurTarget.classList.toggle('d-none', n === 0);
        }
        if (this.hasToutTarget) {
            this.toutTarget.disabled = this.caseTargets.length === 0;
            this.toutTarget.checked = n > 0 && n === this.caseTargets.length;
            this.toutTarget.indeterminate = n > 0 && n < this.caseTargets.length;
        }
    }

    confirmer(event) {
        const n = this.cochees().length;
        if (n === 0 || !confirm(`Supprimer définitivement ${n} ${this.nomValue} sélectionné(s) ?`)) {
            event.preventDefault();
        }
    }

    cochees() {
        return this.caseTargets.filter((c) => c.checked);
    }
}
