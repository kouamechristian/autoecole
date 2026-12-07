# Hypothèses et choix de simplification

Ce fichier liste les règles métier qui n'étaient pas précisées dans le cahier des charges.
Pour chaque point, l'option la plus simple a été retenue ; à valider avec la direction.

## Général

- Fuseau horaire de l'application : `Africa/Abidjan` (UTC+0), fixé dans `src/Kernel.php` et pour l'affichage Twig.
- Montants stockés en entiers FCFA, sans centimes.
- Rien n'est supprimé physiquement dans les référentiels (catégories, forfaits, remises) : on les désactive
  (case « actif ») pour ne pas casser l'historique des inscriptions.

## M4 – Forfaits et tarifs

- Âges minimaux des catégories : A 18 ans, B 18 ans, C 21 ans, D 21 ans (**hypothèse**, à vérifier
  avec la réglementation ivoirienne en vigueur).
- Tarifs de démonstration (marché abidjanais, **hypothèse**) : Permis B Essentiel 150 000 FCFA,
  Confort 200 000 FCFA, Accéléré 260 000 FCFA ; Permis A Moto 100 000 FCFA ; heure de conduite
  supplémentaire 5 000 à 8 000 FCFA.
- Les catégories de permis sont un référentiel commun à toutes les agences.
- Un forfait ou une remise est soit **global** (toutes les agences, géré uniquement par le super admin),
  soit propre à une agence (géré par le gérant de cette agence). Un gérant voit les forfaits globaux mais
  ne peut pas les modifier.
- Remise en pourcentage : arrondie au franc le plus proche ; une remise ne peut jamais dépasser le prix.
- Une remise est applicable si elle est active et que la date du jour est dans sa période
  (dates de début/fin facultatives).
