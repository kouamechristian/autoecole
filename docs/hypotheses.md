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

## M3 – Gestion des élèves

- Matricule : `CODEAGENCE-ANNEE-SEQUENCE` (ex. `AG01-2026-0001`), séquence sur 4 chiffres remise à 1 chaque
  année et propre à chaque agence. Il est attribué à la création et n'est jamais modifié.
- Le super admin choisit l'agence de l'élève à la création ; les autres utilisateurs créent dans leur agence.
  L'agence d'un élève n'est pas modifiable ensuite (transfert d'agence hors périmètre).
- Âge minimum : un élève plus jeune que l'âge minimum de sa catégorie peut être inscrit (il peut commencer
  le code avant), mais un avertissement s'affiche sur sa fiche.
- Pièces obligatoires du dossier : CNI, photo d'identité, certificat médical, extrait de naissance.
  Une pièce est « manquante » si aucun fichier de ce type n'a été déposé, « à valider » si elle a été
  déposée mais pas encore validée. La secrétaire (et au-dessus) peut valider une pièce.
- Fichiers (photos et pièces) : stockés dans `var/uploads/eleves/{id}/`, jamais dans `public/` ;
  servis par `/admin/documents/{id}` et `/admin/eleves/{id}/photo` après contrôle de l'agence.
  Formats acceptés : PDF, JPG, PNG, WebP ; 5 Mo par pièce, 2 Mo pour la photo.
- Inscription : le prix est celui du forfait au jour de l'inscription ; une seule remise (du référentiel)
  par inscription ; les heures restantes sont initialisées à partir du forfait.
- Remise saisie par une secrétaire : enregistrée « à valider » et **non déduite** du prix final (ni sur la
  fiche PDF) tant que le gérant ne l'a pas validée. Refusée, elle est remise à 0. Une remise saisie par un
  gérant ou le super admin est validée d'office.
- Les forfaits proposés à l'inscription sont ceux de la catégorie de permis de l'élève (globaux + agence).
- Droits : secrétaire, gérant et super admin créent et modifient ; moniteur et comptable consultent la liste
  et les fiches (lecture seule, documents compris).
- Fiche d'inscription PDF : pas encore de logo image par agence (le champ n'existe pas) ; un pictogramme avec
  l'initiale de l'agence en tient lieu.
