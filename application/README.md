# Application web (PHP / MySQL)

Application de démonstration reliée à la base du projet : projets, tâches, équipes, utilisateurs, commentaires, documents et notifications.

## Lancer l'application avec XAMPP
1. Copier **tout le dépôt** dans `C:\xampp\htdocs\groupe-3-plateforme-gestion-projets` (l'application lit les scripts du dossier `sql/`).
2. Démarrer Apache et MySQL dans XAMPP.
3. Ouvrir http://localhost/groupe-3-plateforme-gestion-projets/application/
4. Au premier lancement, cliquer sur **Installer la base**. La base `groupe3_gestion_projets` est créée avec les données de test.

On peut aussi importer les scripts à la main dans phpMyAdmin, dans cet ordre : `sql/mpd.sql`, `sql/donnees/test.sql`, `sql/triggers.sql`.

## Comptes d'essai (mot de passe commun : `Projet2026`)
| Rôle | Email |
|---|---|
| Admin | awa.diop@example.org |
| Chef de projet | gloria@exemple.com, joseph@exemple.com, moussa.ndiaye@example.org |
| Membre | william@exemple.com, mariama.ba@example.org |

La connexion à MySQL se règle dans `config.php`. Avant une vraie mise en service, passer `demo` à `false` et changer les mots de passe.
