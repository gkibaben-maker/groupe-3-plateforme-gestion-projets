# Correspondance avec le sujet

## Fonctionnalités demandées
| Demande du sujet | Base | Application |
|---|---|---|
| Utilisateur : nom, prénom, email, téléphone, rôle, date d'inscription | UTILISATEUR | Utilisateurs, Mon profil |
| Créer ou rejoindre une équipe | EQUIPE, APPARTENIR | Équipes |
| Une équipe gère plusieurs projets | PROJET.id_equipe | Détail d'une équipe |
| Projet : titre, description, budget, dates, statut, priorité | PROJET | Projets |
| Plusieurs utilisateurs par projet, chefs et membres | PARTICIPER | Projet, onglet Participants |
| Tâche : titre, description, dates, avancement, statut, priorité | TACHE | Tâche, tableau Kanban |
| Tâche assignée à une ou plusieurs personnes, ou au backlog | ASSIGNER | Formulaire d'une tâche |
| Activités : contenu, date, auteur, type | ACTIVITE, triggers | Tâche et onglet Historique |
| Documents : nom, type, taille, date, auteur, projet ou tâche | DOCUMENT | Documents, Projet, Tâche |
| Notifications (facultatif) : message, type, Lu / Non lu, utilisateur, date | NOTIFICATION, triggers | Notifications |
| Plateforme sécurisée | Contraintes, triggers | Mots de passe hachés, droits par rôle, requêtes préparées |

## Livrables demandés
| Livrable | Fichier |
|---|---|
| Document de présentation, 10 pages au plus | [PDF](../presentation/3_plateforme_gestion_projets_presentation.pdf), [Word](../presentation/3_plateforme_gestion_projets_presentation.docx) |
| Étude du besoin et règles de gestion | [etude-du-besoin.md](etude-du-besoin.md) |
| Diagramme de contexte | [diagramme-contexte.png](../modélisation/diagramme-contexte.png) |
| MCD en image | [mcd.png](../modélisation/mcd.png) |
| MLD | [mld.md](../modélisation/mld.md) |
| MPD | [mpd.sql](../sql/mpd.sql), [triggers.sql](../sql/triggers.sql) |
| Dictionnaire des données | [dictionnaire-donnees.md](dictionnaire-donnees.md) |
| Contraintes d'intégrité | [contraintes-integrite.md](contraintes-integrite.md) |
| Scénarios utilisateurs | [cas-utilisation.md](cas-utilisation.md) |
| 10 requêtes simples, 10 moyennes, 10 avancées | [requetes.sql](../sql/requetes.sql) |
| Requêtes utiles pour l'équipe de développement | [requetes_utiles_dev.sql](../sql/requetes_utiles_dev.sql) |
| Écrans | [description-ecrans.md](../maquettes/description-ecrans.md) |
| Propositions d'amélioration | [amelioration.md](amelioration.md) |
| Application | [application/README.md](../application/README.md) |

## Extensions déjà faites
| Extension | Application |
|---|---|
| Vue Kanban | Projet, onglet Tableau |
| Prévision des retards, par calcul et sans IA | Accueil, Projet, Statistiques, Rapports |
| Rapports PDF d'un projet ou de tous les projets | Rapports |
| Export Excel des projets, des tâches et des membres | Rapports |
| Bilan des tâches de chaque membre | Rapports, onglet Membres |

La validation des projets, l'évaluation des membres, la gestion des risques et l'IA restent des perspectives.
