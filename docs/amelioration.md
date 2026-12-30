# Propositions d'amélioration et d'extension

Les notifications et l'historique des actions, proposés dans la première version, font maintenant partie du modèle (tables NOTIFICATION et ACTIVITE).

## 1. Intégration de l'IA
Proposer un planning et affiner la prévision des retards à partir de l'historique des tâches. L'application prévoit déjà la fin d'un projet par un calcul simple : jours écoulés divisés par l'avancement.

## 2. Gestion des risques et validation des projets
Enregistrer les risques d'un projet et faire valider sa création par un administrateur.
Nouvelles tables : RISQUE (id, description, probabilite, impact, id_projet), VALIDATION (id, decision, date, id_projet, id_utilisateur)

## 3. Sous-tâches et dépendances
Découper une tâche en sous-tâches et indiquer qu'une tâche dépend d'une autre et l'afficher sur le planning, qui montre déjà les tâches en diagramme de Gantt.
Ajout : id_tache_parent dans TACHE, table DEPENDANCE

## 4. Gestion du temps passé
Permettre de saisir le temps réel passé sur une tâche et le comparer au temps estimé.
Nouvelle table : TEMPS_PASSE (id, duree, date, id_utilisateur, id_tache)

## 5. Étiquettes et recherche avancée
Ajouter des tags aux projets et tâches, et chercher dans le contenu des documents. La recherche actuelle porte sur les titres et les noms.

## 6. Droits plus fins
Passer d'un rôle global à des permissions par projet : lecture, écriture, admin du projet.

## 7. Exports
Envoi automatique des rapports par email. Le tableau de bord, les graphiques, la vue Kanban, le calendrier, les rapports PDF et l'export Excel sont déjà dans l'application.

## 8. Sécurité
Double authentification et journal de connexion. Les mots de passe sont déjà hachés.
