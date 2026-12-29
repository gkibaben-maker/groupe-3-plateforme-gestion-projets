# Cas d'utilisation

## Acteurs
- Administrateur
- Chef de projet
- Membre d'équipe
- Client / Observateur

## CU1 - Se connecter
Acteur : tous
Scénario : l'utilisateur saisit son email et son mot de passe, le système vérifie et ouvre son tableau de bord selon son rôle.

## CU2 - Gérer les utilisateurs
Acteur : Administrateur
Scénario : créer, modifier, désactiver un compte, attribuer un rôle.

## CU3 - Créer un projet
Acteur : Chef de projet
Scénario : saisir titre, description, dates et budget, ajouter les participants, valider. Le projet apparaît en statut en_cours.

## CU4 - Découper un projet
Acteur : Chef de projet
Scénario : créer des activités dans le projet, puis des tâches dans chaque activité, avec priorité et date d'échéance.

## CU5 - Assigner une tâche
Acteur : Chef de projet
Scénario : choisir une tâche, sélectionner un ou plusieurs membres, valider. Les membres voient la tâche dans leur liste.

## CU6 - Mettre à jour une tâche
Acteur : Membre d'équipe
Scénario : ouvrir sa tâche, changer le statut, mettre à jour la progression, enregistrer.

## CU7 - Commenter
Acteur : Chef de projet, Membre
Scénario : ouvrir un projet ou une tâche, écrire un commentaire, publier. Les autres participants peuvent le lire.

## CU8 - Déposer un document
Acteur : Chef de projet, Membre
Scénario : choisir un projet ou une tâche, téléverser un fichier, le système enregistre nom, type, taille et date.

## CU9 - Suivre l'avancement
Acteur : Chef de projet, Client
Scénario : consulter le tableau de bord, voir le pourcentage d'avancement, les tâches en retard et les tâches terminées.

## CU10 - Clôturer un projet
Acteur : Chef de projet
Scénario : vérifier que toutes les tâches sont terminées, passer le projet en statut termine, enregistrer la date de fin réelle.
