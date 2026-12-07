import { Controller } from '@hotwired/stimulus';

/*
 * Formulaire d'inscription en ligne : une formule par permis coché.
 * - chaque permis coché affiche le bloc de ses formules (les autres blocs sont masqués et décochés) ;
 * - une seule formule par permis : en choisir une décoche les autres du même permis ;
 * - un permis qui n'a qu'une formule la voit choisie automatiquement quand on le coche ;
 * - le résumé détaille chaque permis (formule choisie, « à partir de » ou « sur demande ») et calcule le total.
 */
export default class extends Controller {
    static targets = ['groupe', 'resume', 'aide'];

    connect() {
        this.miseAJour(new Set());
    }

    changement(event) {
        const cible = event.target;
        if (!cible.matches('input[type=checkbox]')) {
            return;
        }
        if (this.estUnPermis(cible)) {
            this.miseAJour(cible.checked ? new Set([cible.value]) : new Set());
        } else {
            // Une seule formule par permis.
            if (cible.checked) {
                this.formules(cible.dataset.categorie).forEach((f) => { if (f !== cible) { f.checked = false; } });
            }
            this.afficherResume();
        }
    }

    /** @param {Set<string>} nouveaux permis qui viennent d'être cochés (choix automatique de leur formule unique) */
    miseAJour(nouveaux) {
        const coches = this.permisCoches().map((c) => c.value);
        for (const groupe of this.groupeTargets) {
            const categorie = groupe.dataset.categorie;
            const visible = coches.includes(categorie);
            groupe.hidden = !visible;
            const formules = this.formules(categorie);
            if (!visible) {
                formules.forEach((f) => { f.checked = false; });
            } else if (nouveaux.has(categorie) && formules.length === 1) {
                formules[0].checked = true;
            }
        }
        if (this.hasAideTarget) {
            this.aideTarget.textContent = coches.length
                ? 'Une formule par permis coché. Vous pouvez aussi laisser l\'agence vous conseiller.'
                : 'Cochez d\'abord le ou les permis souhaités : leurs formules s\'afficheront ici.';
        }
        this.afficherResume();
    }

    afficherResume() {
        if (!this.hasResumeTarget) {
            return;
        }
        const permis = this.permisCoches();
        if (permis.length === 0) {
            this.resumeTarget.hidden = true;

            return;
        }

        let total = 0;
        let complet = true; // toutes les formules sont choisies et ont un prix
        const lignes = permis.map((p) => {
            const formules = this.formules(p.value);
            const choisie = formules.find((f) => f.checked);
            const nom = `Permis ${p.dataset.code}`;
            if (choisie) {
                total += Number(choisie.dataset.prix);

                // Le nom de la formule contient en général déjà le permis (« Permis A – Moto ») : pas de répétition.
                const libelle = choisie.dataset.libelle ?? '';
                const titre = libelle.toLowerCase().startsWith(nom.toLowerCase()) ? libelle : `${nom} – ${libelle}`;

                return `<li><span>${this.echapper(titre)} <small>(${choisie.dataset.code} h de code, ${choisie.dataset.conduite} h de conduite)</small></span><strong>${this.fcfa(choisie.dataset.prix)}</strong></li>`;
            }
            complet = false;
            if (formules.length) {
                const min = Math.min(...formules.map((f) => Number(f.dataset.prix)));
                total += min;

                return `<li><span>${nom} – formule à choisir</span><strong>dès ${this.fcfa(min)}</strong></li>`;
            }

            return `<li><span>${nom}</span><strong>sur demande</strong></li>`;
        });

        const libelleTotal = complet ? 'Total' : 'Total estimé';
        const montant = total > 0 ? `${complet ? '' : 'à partir de '}${this.fcfa(total)}` : 'sur demande';
        const pied = permis.length > 1 || !complet
            ? `<p class="v-formule-resume__total"><span>${libelleTotal}</span><strong>${montant}</strong></p>`
            : '';
        this.resumeTarget.innerHTML = `<ul>${lignes.join('')}</ul>${pied}`;
        this.resumeTarget.hidden = false;
    }

    permisCoches() {
        return [...this.element.querySelectorAll('input[type=checkbox][name$="[categoriesPermis][]"]')].filter((c) => c.checked);
    }

    estUnPermis(input) {
        return input.name.endsWith('[categoriesPermis][]');
    }

    formules(categorie) {
        return [...this.element.querySelectorAll(`input[type=checkbox][name$="[forfaits][]"][data-categorie="${categorie}"]`)];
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
