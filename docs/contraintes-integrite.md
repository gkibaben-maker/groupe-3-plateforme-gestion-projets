# Contraintes d'intégrité

La dernière colonne indique où la règle est appliquée : **Base** (clé, CHECK, ENUM), **Trigger** ou **Application**.

## 1. Contraintes de domaine
| Règle | Appliquée par |
|---|---|
| avancement d'une tâche entre 0 et 100 | Base (CHECK) |
| budget d'un projet positif ou nul | Base (CHECK) |
| statut d'un projet : En planification, En cours, En pause, Terminé | Base (ENUM) |
| statut d'une tâche : À faire, En cours, Terminé, Bloqué | Base (ENUM) |
| priorité d'un projet ou d'une tâche : Haute, Moyenne, Basse | Base (ENUM) |
| rôle d'un utilisateur : Admin, Chef de projet, Membre | Base (ENUM) |
| rôle dans un projet : Chef, Membre | Base (ENUM) |
| type d'activité : Commentaire, Mise à jour du statut, Ajout de document, Réassignation, Autre | Base (ENUM) |
| statut d'une notification : Lu, Non lu | Base (ENUM) |
| email de la forme nom@domaine.ext | Base (CHECK) |

## 2. Contraintes d'unicité
| Règle | Appliquée par |
|---|---|
| email d'un utilisateur unique | Base (UNIQUE) |
| nom d'une équipe unique | Base (UNIQUE) |
| un utilisateur n'est assigné qu'une fois à une tâche | Base (clé primaire composée) |
| un utilisateur ne participe qu'une fois à un projet | Base (clé primaire composée) |
| un utilisateur n'appartient qu'une fois à une équipe | Base (clé primaire composée) |

## 3. Contraintes de non-nullité
- nom, prénom, email et rôle d'un utilisateur
- titre, budget, dates, statut, priorité et équipe d'un projet
- titre, dates, avancement, statut, priorité et projet d'une tâche
- type, contenu, date et tâche d'une activité
- nom, type, taille et date d'un document

Toutes sont appliquées par la base (NOT NULL). Le mot de passe est facultatif : un compte sans mot de passe existe mais ne peut pas se connecter.

## 4. Contraintes référentielles
| Règle | À la suppression du parent |
|---|---|
| un projet appartient à une équipe existante | refusée si l'équipe a des projets |
| une équipe a un créateur existant | refusée si l'utilisateur a créé une équipe |
| une tâche appartient à un projet existant | les tâches sont supprimées avec le projet |
| une activité appartient à une tâche existante | les activités sont supprimées avec la tâche |
| une activité ou un document a un auteur existant | conservés, l'auteur devient NULL |
| un document est joint à un projet ou une tâche existants | supprimé avec le projet ou la tâche |
| une notification concerne un utilisateur existant | supprimée avec l'utilisateur |

## 5. Contraintes temporelles
| Règle | Appliquée par |
|---|---|
| date_fin_prevue >= date_debut pour un projet | Base (CHECK) |
| date_fin_prevue >= date_debut_prevue pour une tâche | Base (CHECK) |

## 6. Contraintes métier
| Règle | Appliquée par |
|---|---|
| un document est joint à un projet OU une tâche, exactement un des deux | Trigger |
| une tâche n'est assignée qu'à un participant de son projet | Trigger |
| une tâche terminée a un avancement de 100 | Base (CHECK) |
| tout changement de statut d'une tâche est inscrit dans l'historique | Trigger |
| nouvelle tâche, changement de statut, commentaire et document créent une notification | Trigger |
| un projet garde au moins un chef | Application |
| seul un chef du projet ou un admin peut modifier le projet | Application |
