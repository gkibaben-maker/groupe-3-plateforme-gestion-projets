# Étude du besoin - Plateforme de gestion des projets

## 1. Contexte
Une institution publique et plusieurs ONG collaborent sur une plateforme nationale de gestion de projets. Elles mènent plusieurs projets en parallèle, avec des équipes, des délais, des budgets et de nombreux documents. Sans outil centralisé, le suivi est difficile : répartition des tâches peu claire, avancement inconnu, documents dispersés.

## 2. Problématique
Comment centraliser la gestion des projets, des tâches, des équipes, des commentaires et des documents, tout en permettant un suivi clair de l'avancement ?

## 3. Objectifs
- Centraliser les projets et leurs tâches
- Découper un projet en tâches assignées à des responsables
- Suivre l'avancement et les délais
- Faciliter la collaboration par les commentaires
- Centraliser les documents liés à chaque projet
- Conserver un historique des actions
- Aider le chef de projet à prendre des décisions

## 4. Acteurs
- Administrateur : gère les utilisateurs et les rôles
- Chef de projet : crée les projets, assigne les tâches, suit l'avancement
- Membre d'équipe : réalise ses tâches, commente, dépose des documents

## 5. Diagramme de contexte
![Diagramme de contexte](../modélisation/diagramme-contexte.png)

## 6. Besoins fonctionnels
- Gérer les utilisateurs et les équipes
- Créer, modifier et clôturer un projet
- Créer des tâches avec dates, priorité et avancement
- Assigner une tâche à un ou plusieurs utilisateurs, ou la laisser dans le backlog
- Changer le statut d'une tâche : à faire, en cours, bloqué, terminé
- Commenter une tâche et consulter son historique
- Joindre des documents à un projet ou une tâche
- Notifier les utilisateurs concernés
- Suivre l'avancement et produire des statistiques

## 7. Besoins non fonctionnels
- Sécurité : accès selon le rôle
- Traçabilité : historique des actions sur chaque tâche
- Simplicité d'utilisation
- Cohérence des données

## 8. Règles de gestion
- Un projet appartient à une seule équipe ; une équipe peut gérer plusieurs projets
- Un projet est dirigé par un ou plusieurs chefs de projet
- Un projet contient plusieurs tâches
- Une tâche appartient à un seul projet
- Une tâche peut être assignée à plusieurs utilisateurs ou à personne
- Une tâche n'est assignée qu'à des participants du projet
- Une tâche à faire est à 0 %, une tâche terminée à 100 %, les autres entre 0 et 99 %
- Les dates d'une tâche restent dans les dates de son projet
- Une tâche avance seulement si son projet est « En cours » et si quelqu'un en est chargé
- Un projet se termine quand toutes ses tâches sont terminées ; un projet terminé est figé jusqu'à sa réouverture
- Un projet ne change pas d'équipe et garde au moins un chef
- Un participant est membre de l'équipe du projet ; il ne part pas s'il a des tâches ouvertes
- Un compte se désactive au lieu d'être supprimé, et la plateforme garde au moins un administrateur actif
- L'historique des actions ne se modifie pas et ne s'efface pas
- Un utilisateur peut participer à plusieurs projets et appartenir à plusieurs équipes
- Chaque tâche génère des activités : commentaires, changements de statut, documents, réassignations
- Un document est rattaché à un projet ou à une tâche, jamais aux deux
