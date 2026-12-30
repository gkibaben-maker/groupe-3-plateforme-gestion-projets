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
- Une tâche terminée a un avancement de 100 %
- Un utilisateur peut participer à plusieurs projets et appartenir à plusieurs équipes
- Chaque tâche génère des activités : commentaires, changements de statut, documents, réassignations
- Un document est rattaché à un projet ou à une tâche, jamais aux deux
