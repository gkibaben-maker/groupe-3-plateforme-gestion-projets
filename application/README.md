# Application web (PHP / MySQL)

Application reliée à la base du projet : projets, tâches en vue Kanban, planning, statistiques, équipes, utilisateurs, commentaires, documents et notifications. Elle fonctionne sans connexion Internet, sur ordinateur et sur téléphone.

## Lancer l'application avec XAMPP
1. Copier **tout le dépôt** dans `C:\xampp\htdocs\groupe-3-plateforme-gestion-projets` (l'application lit les scripts du dossier `sql/`).
2. Démarrer Apache et MySQL dans XAMPP.
3. Ouvrir http://localhost/groupe-3-plateforme-gestion-projets/application/

La base `groupe3_gestion_projets` se crée toute seule à la première visite, avec les données de test. Si elle vient d'une version précédente, elle est mise à niveau et les données saisies restent.

Pour revenir aux données de test avant une démonstration : se connecter en Admin, ouvrir **Mon profil**, puis **Réinitialiser**. Tout ce qui a été saisi est alors effacé.

On peut aussi importer les scripts à la main dans phpMyAdmin, dans cet ordre : `sql/mpd.sql`, `sql/donnees/test.sql`, `sql/triggers.sql`.

## Documents
Un fichier s'ajoute depuis le bouton **Créer**, la page **Documents**, un projet ou une tâche (10 Mo au plus). Le bouton **Télécharger** l'enregistre. Un clic sur le nom ouvre les PDF et les images dans un nouvel onglet.

## Rapports et prévision des retards
La page **Rapports** se filtre par projet et par statut, et se télécharge en PDF ou en Excel. L'onglet **Membres** donne les tâches de chaque personne. Chacun n'y voit que ses projets, l'administrateur les voit tous.

La fin estimée d'un projet actif prolonge le rythme actuel : jours écoulés divisés par l'avancement. L'accueil signale les projets dont l'échéance est passée ou dont le retard estimé dépasse 14 jours.

## Comptes d'essai (mot de passe commun : `Projet2026`)
| Rôle | Email |
|---|---|
| Admin | joseph@exemple.com |
| Chef de projet | william@exemple.com, awa.diop@example.org, moussa.ndiaye@example.org |
| Membre | gloria@exemple.com, mariama.ba@example.org |

La connexion à MySQL se règle dans `config.php`. Avant une vraie mise en service, passer `demo` à `false` et changer les mots de passe.

## Organisation du code
| Fichier | Rôle |
|---|---|
| `index.php` | Point d'entrée : session, connexion, choix de la page |
| `inc/actions.php` | Traitement des formulaires, droits et vérification des saisies |
| `inc/pages.php` | Affichage des pages |
| `inc/statistiques.php` | Page Statistiques et graphiques |
| `inc/rapports.php` | Page Rapports, bilan par membre et prévision des retards |
| `inc/export_excel.php` | Export Excel (.xlsx), sans bibliothèque |
| `inc/rapport_pdf.php` | Contenu des rapports PDF : données, tableaux et graphiques de la plateforme |
| `inc/pdf.php` | Mise en page des rapports PDF, 3 pages au plus, avec la bibliothèque FPDF (`bibliotheque/fpdf`, licence libre) |
| `inc/fonctions.php` | Accès à la base et composants communs |
| `inc/icones.php` | Icônes Lucide (licence ISC) |
| `inc/installation.php` | Création et mise à niveau automatiques de la base |
| `uploads/` | Fichiers déposés par les utilisateurs (non envoyés sur GitHub) |
| `exemples/` | Fichiers des documents de test, au contenu fictif |
| `assets/` | Style, script et police Hanken Grotesk (licence OFL) |

Les règles de gestion sont dans la base (`sql/mpd.sql` et `sql/triggers.sql`). L'application les vérifie avant l'envoi et affiche les refus de la base en clair.
