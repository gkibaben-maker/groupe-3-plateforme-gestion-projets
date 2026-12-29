# Propositions d'amélioration et d'extension

## 1. Notifications
Notifier un utilisateur quand une tâche lui est assignée, quand une échéance approche ou quand un commentaire le mentionne.
Nouvelle table : NOTIFICATION (id, message, lu, date, id_utilisateur)

## 2. Historique des modifications
Tracer qui a modifié quoi et quand, pour l'audit.
Nouvelle table : HISTORIQUE (id, action, ancienne_valeur, nouvelle_valeur, date, id_utilisateur)

## 3. Sous-tâches et dépendances
Découper une tâche en sous-tâches et indiquer qu'une tâche dépend d'une autre, pour faire un diagramme de Gantt.
Ajout : id_tache_parent dans TACHE, table DEPENDANCE

## 4. Gestion du temps passé
Permettre de saisir le temps réel passé sur une tâche et le comparer au temps estimé.
Nouvelle table : TEMPS_PASSE (id, duree, date, id_utilisateur, id_tache)

## 5. Étiquettes et recherche avancée
Ajouter des tags aux projets et tâches, recherche plein texte.

## 6. Droits plus fins
Passer d'un rôle global à des permissions par projet : lecture, écriture, admin du projet.

## 7. Tableau de bord et exports
Graphiques d'avancement, export PDF / Excel des rapports, vue calendrier et vue Kanban.

## 8. Sécurité
Hachage des mots de passe, double authentification, journal de connexion.
