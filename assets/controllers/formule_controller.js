import { Controller } from '@hotwired/stimulus';

/*
 * Formulaire d'inscription en ligne : la liste « Formule qui vous intéresse » suit les permis cochés.
 * - seules les formules des permis cochés sont proposées (toutes si aucun permis n'est coché) ;
 * - s'il n'en reste qu'une, elle est choisie automatiquement ;
 * - choisir une formule coche son permis ;
 * - le résumé affiche le prix et les heures de la formule, ou une estimation pour les permis cochés.
 */
export default class extends Controller {
    static targets = ['formule', 'resume'];

    connect() {
        // Copie de toutes les formules (groupées par permis) pour pouvoir reconstruire la liste.
        this.groupes = [...this.formuleTarget.querySelectorAll('optgroup')].map((g) => g.cloneNode(true));
        this.vide = this.formuleTarget.querySelector('option[value=""]')?.cloneNode(true);
        this.miseAJour(false);
    }

    /** Une case de permis a changé. */
    permis(event) {
        if (event.target.matches('input[type=checkbox]')) {
            this.miseAJour(true);
        }
    }

    /** La formule a changé : son permis est coché. */
    formule() {
        const option = this.formuleTarget.selectedOptions[0];
        const case_ = option?.dataset.categorie && this.caseDuPermis(option.dataset.categorie);
        if (case_ && !case_.checked) {
            case_.checked = true;
        }
        this.afficherResume();
    }

    miseAJour(choixAuto) {
        const coches = this.cases().filter((c) => c.checked).map((c) => c.value);
        const choisie = this.formuleTarget.value;

        this.formuleTarget.replaceChildren();
        if (this.vide) {
            this.formuleTarget.append(this.vide.cloneNode(true));
        }
        const proposees = [];
        for (const groupe of this.groupes) {
            const options = [...groupe.querySelectorAll('option')].filter((o) => coches.length === 0 || coches.includes(o.dataset.categorie));
            if (options.length) {
                const g = groupe.cloneNode(false);
                options.forEach((o) => g.append(o.cloneNode(true)));
                this.formuleTarget.append(g);
                proposees.push(...options);
            }
        }

        // On garde la formule choisie si elle est toujours proposée ; sinon, choix automatique s'il n'en reste qu'une.
        if (proposees.some((o) => o.value === choisie)) {
            this.formuleTarget.value = choisie;
        } else if (choixAuto && coches.length > 0 && proposees.length === 1) {
            this.formuleTarget.value = proposees[0].value;
        } else {
            this.formuleTarget.value = '';
        }
        this.afficherResume();
    }

    afficherResume() {
        if (!this.hasResumeTarget) {
            return;
        }
        const option = this.formuleTarget.selectedOptions[0];
        if (option?.value) {
            const d = option.dataset;
            this.resumeTarget.innerHTML = `<strong>${this.fcfa(d.prix)}</strong> pour la formule ${this.echapper(d.libelle)} : `
                + `${d.code} h de code et ${d.conduite} h de conduite.`;
            this.resumeTarget.hidden = false;

            return;
        }

        // Pas de formule choisie : estimation à partir de la formule la moins chère de chaque permis coché.
        const coches = this.cases().filter((c) => c.checked);
        if (coches.length === 0) {
            this.resumeTarget.hidden = true;

            return;
        }
        let total = 0;
        const surDemande = [];
        for (const c of coches) {
            const prix = this.groupes.flatMap((g) => [...g.querySelectorAll(`option[data-categorie="${c.value}"]`)]).map((o) => Number(o.dataset.prix));
            if (prix.length) {
                total += Math.min(...prix);
            } else {
                surDemande.push(c.dataset.code);
            }
        }
        const avecPrix = coches.filter((c) => !surDemande.includes(c.dataset.code)).map((c) => c.dataset.code);
        const pluriel = (liste) => (liste.length > 1 ? 's' : '');
        let texte;
        if (total > 0) {
            texte = `Estimation pour le${pluriel(avecPrix)} permis ${avecPrix.join(', ')} : <strong>à partir de ${this.fcfa(total)}</strong>`;
            if (surDemande.length) {
                texte += `, plus le${pluriel(surDemande)} permis ${surDemande.join(', ')} (tarif sur demande)`;
            }
            texte += '. Choisissez une formule pour voir son détail.';
        } else {
            texte = `Permis ${surDemande.join(', ')} : tarif sur demande, l'agence vous le communiquera lors de son appel.`;
        }
        this.resumeTarget.innerHTML = texte;
        this.resumeTarget.hidden = false;
    }

    cases() {
        return [...this.element.querySelectorAll('input[type=checkbox][name$="[categoriesPermis][]"]')];
    }

    caseDuPermis(id) {
        return this.cases().find((c) => c.value === id);
    }

    fcfa(montant) {
        return `${new Intl.NumberFormat('fr-FR').format(Number(montant))} FCFA`;
    }

    echapper(texte) {
        const div = document.createElement('div');
        div.textContent = texte ?? '';

        return div.innerHTML;
    }
}
