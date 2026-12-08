# Comptes de démonstration (environnement local uniquement)

Créés par `php bin/console app:donnees-demo` dans l'agence AG01.
Mot de passe commun : `Demo@2026` (constante `DonneesDemoCommand::MOT_DE_PASSE_DEMO`).
**À ne jamais utiliser en production.**

| E-mail | Rôle |
|---|---|
| gerant@autoecole.local | Gérant |
| secretaire@autoecole.local | Secrétaire |
| moniteur@autoecole.local | Moniteur |
| comptable@autoecole.local | Comptable |

Le super administrateur `admin@autoecole.local` est créé séparément avec
`php bin/console app:creer-super-admin` (mot de passe choisi à la création).

Mot de passe oublié (n'importe quel compte, super-admin compris) :
`php bin/console app:changer-mot-de-passe <email>` — saisie masquée ;
ajouter `--provisoire` pour forcer un changement à la prochaine connexion.
