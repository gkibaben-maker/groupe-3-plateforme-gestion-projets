# Groupe 3 - Plateforme de gestion des projets

## Projet BDD - M1 IA / Gestion de projet

Conception et modélisation d'une base de données complète permettant de gérer les projets, les tâches, les activités, les équipes et utilisateurs, l'avancement, les commentaires et les documents associés.

## Membres du groupe
1. **Kindi BATEIN Gloria**
2. **Ndala William**
3. **Joseph MUSENGA**

## Contenu du dépôt
| Livrable | Fichier |
|---|---|
| Document de présentation | [Word](presentation/3_plateforme_gestion_projets_presentation.docx), [PDF](presentation/3_plateforme_gestion_projets_presentation.pdf) |
| Étude du besoin | [docs/etude-du-besoin.md](docs/etude-du-besoin.md) |
| Diagramme de contexte | [modélisation/diagramme-contexte.png](modélisation/diagramme-contexte.png) |
| MCD | [image](modélisation/mcd.png), [description](modélisation/mcd.md) |
| MLD | [modélisation/mld.md](modélisation/mld.md) |
| MPD | [sql/mpd.sql](sql/mpd.sql), [sql/triggers.sql](sql/triggers.sql) |
| Dictionnaire des données | [docs/dictionnaire-donnees.md](docs/dictionnaire-donnees.md) |
| Contraintes d'intégrité | [docs/contraintes-integrite.md](docs/contraintes-integrite.md) |
| Cas d'utilisation | [docs/cas-utilisation.md](docs/cas-utilisation.md) |
| 30 requêtes SQL (10 simples, 10 moyennes, 10 avancées) | [sql/requetes.sql](sql/requetes.sql) |
| Requêtes utiles pour l'équipe de développement | [sql/requetes_utiles_dev.sql](sql/requetes_utiles_dev.sql) |
| Écrans | [maquettes/description-ecrans.md](maquettes/description-ecrans.md) |
| Propositions d'amélioration | [docs/amelioration.md](docs/amelioration.md) |
| Application | [application/README.md](application/README.md) |

## Vérifier la correspondance avec le sujet
Chaque demande du sujet est reliée à sa table, à son écran et à son fichier dans [docs/conformite-sujet.md](docs/conformite-sujet.md).

## Créer la base
Dans phpMyAdmin, importer dans cet ordre :
1. `sql/mpd.sql` : la base `groupe3_gestion_projets` et ses 10 tables
2. `sql/donnees/test.sql` : les données de test
3. `sql/triggers.sql` : les règles de gestion, l'historique et les notifications (19 triggers)
4. `sql/requetes.sql` : les 30 requêtes

L'application crée aussi la base toute seule au premier lancement.

Le dossier `archives/` garde la première version du MCD et des maquettes.
