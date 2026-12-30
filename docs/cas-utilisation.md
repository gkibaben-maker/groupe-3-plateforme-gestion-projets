# Cas d'utilisation

## Acteurs
- Administrateur
- Chef de projet
- Membre d'équipe

## CU1 - Se connecter
Acteur : tous
Scénario : l'utilisateur saisit son email et son mot de passe, le système vérifie et ouvre son tableau de bord selon son rôle.

## CU2 - Gérer les utilisateurs
Acteur : Administrateur
Scénario : créer un compte, attribuer ou changer un rôle.

## CU3 - Créer un projet
Acteur : Chef de projet
Scénario : saisir titre, description, dates, budget, priorité et équipe, valider. Le projet est créé en statut « En planification » par défaut et son créateur en devient chef. Il ajoute ensuite les participants parmi les membres de l'équipe.

## CU4 - Découper un projet
Acteur : Chef de projet
Scénario : créer les tâches du projet, avec description, dates prévues et priorité.

## CU5 - Assigner une tâche
Acteur : Chef de projet
Scénario : choisir une tâche, sélectionner un ou plusieurs participants, valider. Chacun reçoit une notification et voit la tâche dans sa liste. Sans personne assignée, la tâche reste dans le backlog.

## CU6 - Mettre à jour une tâche
Acteur : Membre d'équipe
Scénario : ouvrir sa tâche, changer le statut (par exemple « Bloqué »), mettre à jour l'avancement, enregistrer. Le changement de statut est ajouté à l'historique et les autres personnes assignées sont notifiées.

## CU7 - Commenter
Acteur : Chef de projet, Membre
Scénario : ouvrir une tâche, écrire un commentaire, publier. Il apparaît dans l'historique et les autres personnes assignées sont notifiées.

## CU8 - Déposer un document
Acteur : Chef de projet, Membre
Scénario : choisir un projet ou une tâche, téléverser un fichier, le système enregistre nom, type, taille et date.

## CU9 - Suivre l'avancement
Acteur : tous
Scénario : consulter le tableau de bord, voir le pourcentage d'avancement, les tâches en retard et les tâches terminées.

## CU10 - Clôturer un projet
Acteur : Chef de projet
Scénario : vérifier que toutes les tâches sont terminées, passer le projet en statut « Terminé ».

## CU11 - Créer ou rejoindre une équipe
Acteur : tous
Scénario : créer une équipe (nom, description) et en devenir membre, ou rejoindre une équipe existante.

## CU12 - Consulter ses notifications
Acteur : tous
Scénario : ouvrir la liste des notifications, voir celles qui ne sont pas lues, les marquer comme lues.
