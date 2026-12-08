# Hypothèses et choix de simplification

Ce fichier liste les règles métier qui n'étaient pas précisées dans le cahier des charges.
Pour chaque point, l'option la plus simple a été retenue ; à valider avec la direction.

## Général

- Fuseau horaire de l'application : `Africa/Abidjan` (UTC+0), fixé dans `src/Kernel.php` et pour l'affichage Twig.
- Montants stockés en entiers FCFA, sans centimes.
- Rien n'est supprimé physiquement dans les référentiels (catégories, forfaits, remises) : on les désactive
  (case « actif ») pour ne pas casser l'historique des inscriptions. Exception : la suppression multiple
  (voir « Suppression multiple ») efface seulement ce qui n'est utilisé nulle part.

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
- Suppression multiple (gérant et super admin, cases à cocher sur la liste) : seuls les forfaits que
  l'utilisateur peut modifier sont proposés ; un forfait déjà utilisé par une inscription est conservé
  (message invitant à le passer « Inactif ») ; les souhaits de prospects liés au forfait sont effacés.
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
- Fiche d'inscription PDF : logo de l'agence s'il est renseigné (voir « Comptes de l'équipe et agences ») ; sinon un pictogramme avec
  l'initiale de l'agence en tient lieu.

## M2 – Prospects et préinscriptions

- Les prospects sont gérés par la secrétaire, le gérant et le super admin (pas par le moniteur ni le comptable).
- Notes : journal horodaté (date, heure, auteur) ajouté en tête d'un champ texte unique, plutôt qu'une entité
  séparée. Chaque changement de statut est aussi tracé dans ce journal.
- « Rappels à faire » : prospects non inscrits et non perdus dont la date de rappel est aujourd'hui ou passée
  (surlignés en rouge dans la liste).
- Conversion en élève : le bouton ouvre le formulaire élève pré-rempli (nom, prénoms, téléphone, e-mail,
  catégorie) car la date de naissance et le sexe, obligatoires pour un élève, ne sont pas connus du prospect.
  Le prospect passe « Inscrit » et est lié à l'élève **à l'enregistrement** de la fiche, puis la fiche élève
  s'ouvre. Si le prospect est déjà converti, le bouton mène à la fiche de l'élève.
- Préinscription publique `/preinscription` : crée un prospect source « site », statut « nouveau », dans
  l'agence par défaut AG01 (à défaut, la première agence active). Le message libre est enregistré dans les notes.
- Anti-spam : champ pot de miel « siteWeb » placé hors écran ; s'il est rempli, la demande est ignorée
  silencieusement (page de confirmation affichée, rien n'est enregistré, une ligne est journalisée).
  Protection CSRF : jeton Symfony (mode sans état déjà configuré dans le socle : double cookie + contrôle
  de l'en-tête Origin).
- Case de consentement obligatoire pour être recontacté (protection des données personnelles).
- Pas de contrôle de doublon sur le téléphone : deux demandes du même numéro créent deux prospects.
- Un prospect peut souhaiter **plusieurs permis** (cases à cocher, au moins un sur le formulaire public). Le prospect peut
  choisir **une formule par permis coché** (facultatif) : les formules de chaque permis coché s'affichent en tuiles,
  une seule par permis (contrôlé aussi côté serveur), choix automatique quand un permis n'a qu'une formule. Le
  récapitulatif détaille chaque permis (formule choisie, « dès » la formule la moins chère, ou « sur demande ») et
  calcule le total (« total estimé à partir de » tant qu'une formule manque). Le permis de chaque formule choisie
  est toujours coché, y compris côté serveur. À la conversion en élève,
  la fiche élève (qui ne porte qu'une catégorie) reçoit le permis de la formule choisie, sinon le premier permis
  souhaité par ordre de code ; les autres permis se traitent par une nouvelle fiche ou une inscription ultérieure.

## Paiements et caisse

- Encaissement : secrétaire, comptable, gérant et super admin. Le moniteur voit l'historique des paiements sur
  la fiche élève (lecture seule) mais n'a accès ni à l'encaissement ni au journal de caisse.
- Un paiement est rattaché à une inscription. Le montant ne peut pas dépasser le reste à payer (pas de trop-perçu
  ni d'avoir) ; une inscription soldée ne peut plus recevoir de paiement. Le statut de l'inscription (terminée,
  abandonnée…) n'empêche pas d'encaisser un solde dû.
- Tant qu'une remise attend la validation du gérant, elle n'est pas déduite : le reste à payer est calculé sur le
  prix plein (cohérent avec M3).
- Référence obligatoire pour Mobile Money, virement et chèque ; facultative en espèces.
- Date de paiement saisie (pas de date future) ; l'heure enregistrée est celle de l'encaissement.
- Numéro de reçu : `REC-CODEAGENCE-ANNEE-SEQUENCE` (ex. `REC-AG01-2026-00001`), séquence sur 5 chiffres par agence
  et par année, attribué à l'encaissement et jamais réutilisé.
- Un paiement n'est jamais modifié ni supprimé : en cas d'erreur, le gérant l'**annule** avec un motif obligatoire.
  Le reçu annulé reste visible (barré, mention « REÇU ANNULÉ » sur le PDF) mais ne compte plus dans le versé, le reste
  à payer ni les totaux de caisse. Il faut ensuite encaisser à nouveau le bon montant.
- Journal de caisse : période du jour par défaut, filtre par mode, totaux par mode hors annulés, affichage limité
  aux 500 paiements les plus récents de la période ; l'export CSV (séparateur `;`, UTF-8 avec BOM pour Excel)
  contient toute la période, annulés compris avec leur motif.
- Impayés : inscriptions en cours ou suspendues dont le reste à payer est supérieur à 0, plus gros soldes d'abord.
- Pas de clôture de caisse journalière ni de rapprochement Mobile Money pour l'instant.

## Site vitrine

- Site public en plusieurs pages : accueil `/` (slider, atouts, aperçu des formations), `/formations` (barème et
  paiement en plusieurs fois), `/parcours`, `/questions`, `/contact` (coordonnées et carte Google Maps intégrée).
  Un utilisateur connecté y a aussi accès ; l'espace équipe reste sur `/login` et `/admin`.
- Slider de l'accueil : 3 diapositives, défilement toutes les 5 s, pause au survol, au clavier et par bouton ;
  pas de défilement automatique si l'utilisateur a demandé à réduire les animations.
- Identité reprise de l'affiche de l'école : « Nouvelle Auto-École », slogan « Apprendre aujourd'hui… conduire
  demain ! », Université de Bondoukou, +225 07 10 26 67 64 ; couleurs bleu marine, jaune et rouge ; les trois
  engagements et les six arguments de l'affiche. Nom, slogan et WhatsApp : variables `ECOLE_NOM`, `ECOLE_SLOGAN`,
  `ECOLE_WHATSAPP` (surcharger dans `.env.local`). Sans numéro WhatsApp, le bouton n'est pas affiché.
- La photo de la voiture et de la moto (`assets/images/vehicules-nae.jpg`) est recadrée depuis une photo de
  l'affiche : à remplacer par les fichiers d'origine (logo, photos) quand ils seront disponibles.
- L'agence AG01 des données de démo porte les coordonnées réelles (Université de Bondoukou, Bondoukou).
- Tarifs affichés en direct depuis le référentiel : forfaits actifs des catégories actives. Un forfait propre à une
  agence est affiché avec la mention « Uniquement à l'agence … ». Une catégorie sans forfait propose d'être rappelé.
- « Choisir cette formule » ouvre la préinscription avec le forfait et la catégorie pré-sélectionnés
  (`/preinscription?forfait=ID`, ou `?categorie=CODE`).
- Les textes « conditions » des catégories de permis sont désormais publics : les rédiger pour les clients.

## Séances et planning

- Une séance est rattachée à une inscription **en cours** (code ou conduite). Planification et modification :
  secrétaire, gérant, super admin. Le moniteur voit son propre planning (« Mon planning ») et pointe ses séances ;
  le comptable n'a pas accès au planning.
- Durées en **heures entières** (1, 2 ou 3 h) : les heures restantes du forfait sont des nombres entiers d'heures.
  Début par pas de 30 minutes.
- Seule une séance **effectuée** est déduite des heures du forfait ; repasser une séance effectuée à un autre statut
  rend les heures. Une absence de l'élève n'est pas décomptée (règle à confirmer : certaines auto-écoles facturent
  les absences non prévenues).
- Au-delà des heures du forfait, la séance reste possible : un avertissement signale les heures à facturer en
  supplément, et la fiche élève affiche « Forfait dépassé » (heures restantes négatives).
- Conflits refusés (séances annulées ignorées) : un élève ne peut pas avoir deux séances qui se chevauchent ; en
  conduite, un moniteur ne peut pas avoir deux élèves en même temps et un véhicule (saisi en texte libre, casse
  ignorée) ne peut pas être réservé deux fois. Le code se fait en salle, en groupe : plusieurs élèves peuvent avoir
  le même créneau avec le même moniteur.
- Moniteur obligatoire pour la conduite, facultatif pour le code. Le moniteur référent de l'inscription est proposé.
- Seule une séance « planifiée » peut être modifiée ou déplacée ; une séance annulée peut être réactivée si le
  créneau est toujours libre.
- Le planning affiche la semaine du lundi au samedi ; le dimanche n'apparaît que s'il porte des séances.
- Pas encore de référentiel de véhicules ni de disponibilités des moniteurs (congés, horaires).

## Examens

- Un examen (code ou conduite) est rattaché à une inscription **en cours**. Inscription aux examens, saisie et
  correction des résultats : secrétaire, gérant, super admin. Le moniteur consulte ; le comptable n'a pas accès.
- L'examen de conduite n'est possible qu'après la réussite du code : examen de code « admis » sur l'inscription,
  ou élève déjà au statut « Code obtenu », « En formation conduite » ou « Permis obtenu » (code passé avant
  l'utilisation de l'application).
- Un seul examen « en attente » de résultat par type et par inscription ; pas de nouvel examen d'un type déjà réussi.
  Après un ajournement ou une absence, on inscrit l'élève à une nouvelle date.
- Le résultat (admis, ajourné, absent) ne se saisit qu'une fois la date et l'heure de l'examen passées.
- Code admis : l'élève passe à « Code obtenu » (s'il était « Inscrit » ou « En formation code »). Conduite admise :
  « Permis obtenu » et l'inscription passe « Terminée ». Corriger un résultat « admis » annule ces changements.
- Un examen ne peut être modifié (date, heure, centre) ou supprimé que tant que son résultat est « en attente ».
- Taux de réussite = admis / présentés, où présentés = admis + ajournés ; les absents sont comptés à part.
  Période par défaut : du 1er janvier de l'année en cours à aujourd'hui.
- Âge minimum de la catégorie non atteint à la date de l'examen : avertissement, sans blocage (à confirmer avec la
  réglementation).
- Centre d'examen en texte libre, avec suggestion des centres déjà saisis. Pas encore de convocation PDF ni de
  gestion des frais d'examen.

## Comptes de l'équipe et agences

- Gestion des comptes (menu Administration → Équipe) : le **gérant** gère les secrétaires, moniteurs et comptables
  de son agence ; le **super admin** gère tous les comptes et attribue tous les rôles. Un compte n'a qu'un rôle.
  Personne ne modifie son propre rôle ni ne se désactive : son compte se gère dans « Mon compte ».
- Pas d'envoi d'e-mail pour l'instant : à la création (ou réinitialisation), un **mot de passe provisoire** de
  10 caractères lisibles est généré et affiché une seule fois à l'administrateur, qui le transmet à la personne.
  Tant qu'il n'est pas remplacé, la personne n'a accès qu'à « Mon compte ».
- Mot de passe choisi : 8 caractères minimum, au moins une lettre et un chiffre, différent de l'actuel.
- Les comptes ne sont jamais supprimés (historique des encaissements, séances, notes) : on les désactive.
  Un compte désactivé, ou rattaché à une agence désactivée, est déconnecté à sa requête suivante.
- L'e-mail sert d'identifiant ; il est enregistré en minuscules. La date de dernière connexion est conservée.
- Agences : le super admin crée, modifie et désactive ; le gérant modifie les coordonnées et le logo de la sienne.
  Le code agence (majuscules et chiffres, 2 à 10 caractères) n'est plus modifiable après création car il figure
  dans les matricules et les numéros de reçu. La dernière agence active ne peut pas être désactivée.
- Logo d'agence : PNG, JPG ou WebP, 1 Mo maximum, stocké dans `var/uploads/agences` ; il remplace l'initiale sur
  les fiches d'inscription et les reçus PDF.

## Suppression multiple

- Cases à cocher + bouton « Supprimer » (avec confirmation) sur les listes : forfaits, catégories, remises,
  élèves, prospects, examens (historique), équipe, agences. Règle commune : **on ne supprime que ce qui
  n'est utilisé nulle part** ; le reste est conservé et un message dit pourquoi (en général : désactiver).
- Forfaits (gérant / super admin pour les globaux) : refusé si une inscription l'utilise.
- Catégories (super admin seulement, référentiel commun) : refusé si un forfait ou un élève l'utilise.
- Remises (gérant / super admin pour les globales) : refusé si appliquée à une inscription.
- Élèves (gérant) : refusé s'il a une inscription ; documents et photo effacés du disque.
- Prospects (secrétaire et plus) : toujours possible ; l'élève issu d'une conversion est conservé.
- Examens (secrétaire et plus) : seulement si le résultat n'est pas saisi (même règle qu'à l'unité).
- Équipe (gérant, selon les droits de gestion des comptes) : seulement un compte qui n'a rien enregistré
  (inscription, paiement, séance, prospect, document) ; jamais son propre compte.
- Agences (super admin) : seulement une agence vide ; il reste toujours au moins une agence active.
- Séances du planning (secrétaire et plus) : cases sur les cartes + « Supprimer la séance » dans le menu ;
  seulement les séances planifiées ou annulées (une séance effectuée a décompté des heures, une absence
  est un historique). Le moniteur seul ne peut pas supprimer.
- Paiements : **pas de suppression** ; on utilise « Annuler », qui garde la trace dans la caisse.
- Les souhaits de prospects (formules, permis) liés à un forfait ou une catégorie supprimés sont effacés.

## Mon espace (inscrits en ligne)

- Chaque personne inscrite sur le site a un espace (`/espace`) : suivi de la demande en 6 étapes, dépôt
  des pièces, formule et paiements (reçus PDF), heures restantes, prochaines séances, examens et résultats.
- **Connexion : numéro de téléphone + mot de passe** (l'e-mail est facultatif et aucun envoi d'e-mail n'est
  configuré). Le mot de passe est choisi dans le formulaire d'inscription ; l'inscrit est connecté aussitôt.
- Le numéro est enregistré normalisé : « +225 07 10 26 67 64 », « 0710266764 » et « 00225… » donnent le
  même identifiant. **Un numéro = un seul espace** : une seconde inscription avec le même numéro est
  refusée (invitation à se connecter).
- Personne inscrite en agence ou par téléphone, ou mot de passe oublié : depuis la fiche prospect,
  « Créer l'accès à Mon espace » / « Réinitialiser le mot de passe » génère un mot de passe provisoire
  affiché une seule fois ; l'inscrit doit le changer à sa première connexion.
- Pièces déposées avant l'inscription en agence : rattachées au prospect (visibles et validables sur sa
  fiche), puis à l'élève lors de la conversion. L'inscrit peut retirer une pièce qu'il a déposée tant
  qu'elle n'est pas validée ; les pièces ajoutées ou validées par l'agence ne sont modifiables que par elle.
- Paiements annulés : non affichés dans l'espace, et leur reçu n'est pas accessible.
- Supprimer un prospect supprime son accès à l'espace et les pièces en ligne non rattachées à un élève.
- Pare-feu séparé de celui de l'équipe : être connecté à « Mon espace » ne donne aucun accès à `/admin`.
- Un élève créé directement en agence (sans prospect) n'a pas d'espace : il faut passer par un prospect.
