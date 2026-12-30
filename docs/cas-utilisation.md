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
Scénario : créer un compte, modifier ses informations, attribuer ou changer un rôle, désactiver un compte. Le système refuse si la personne a des tâches ouvertes, dirige un projet non terminé ou est le dernier administrateur actif.

## CU3 - Créer un projet
Acteur : Chef de projet
Scénario : saisir titre, description, dates, budget, priorité et équipe, valider. Le projet est créé en statut « En planification » par défaut et son créateur en devient chef. Il ajoute ensuite les participants parmi les membres de l'équipe.

## CU4 - Découper un projet
Acteur : Chef de projet
Scénario : créer les tâches du projet, avec description, dates prévues et priorité. Les dates doivent rester dans celles du projet.

## CU5 - Assigner une tâche
Acteur : Chef de projet
Scénario : choisir une tâche, sélectionner un ou plusieurs participants, valider. Chacun reçoit une notification et voit la tâche dans sa liste. Sans personne assignée, la tâche reste dans le backlog.

## CU6 - Mettre à jour une tâche
Acteur : Membre d'équipe
Scénario : ouvrir sa tâche, changer le statut ou glisser la carte dans une autre colonne du tableau, mettre à jour l'avancement, enregistrer. Pour « Bloqué », un motif est demandé. Si le projet n'est pas « En cours » ou si personne n'est assigné, la tâche ne démarre pas. Le changement de statut est ajouté à l'historique et les autres personnes assignées sont notifiées.

## CU7 - Commenter
Acteur : Chef de projet, Membre
Scénario : ouvrir une tâche, écrire un commentaire, publier. Il apparaît dans l'historique et les autres personnes assignées sont notifiées.

## CU8 - Déposer un document
Acteur : Chef de projet, Membre
Scénario : choisir un projet ou une tâche, téléverser un fichier, le système vérifie le type et la taille (10 Mo au plus), puis enregistre nom, type, taille et date.

## CU9 - Suivre l'avancement
Acteur : tous
Scénario : consulter le tableau de bord, voir le pourcentage d'avancement, les tâches en retard et les tâches terminées. Ouvrir le planning (diagramme de Gantt) ou les statistiques, filtrées par période et par équipe.

## CU10 - Clôturer un projet
Acteur : Chef de projet
Scénario : demander la clôture. Le système refuse s'il reste des tâches ouvertes et indique combien. Sinon le projet passe en « Terminé » et ses tâches ne changent plus, sauf s'il est rouvert.

## CU11 - Créer ou rejoindre une équipe
Acteur : tous
Scénario : créer une équipe (nom, description) et en devenir membre, ou rejoindre une équipe existante. Le créateur de l'équipe et les administrateurs peuvent aussi la modifier, ajouter ou retirer des membres.

## CU12 - Consulter ses notifications
Acteur : tous
Scénario : ouvrir la liste des notifications, voir celles qui ne sont pas lues, les marquer comme lues. Ouvrir une notification mène à la tâche ou au document et la marque comme lue.

## CU13 - Produire un rapport
Acteur : tous, pour les projets auxquels la personne participe (tous les projets pour un administrateur)
Scénario : ouvrir la page Rapports, choisir un projet ou un statut, vérifier la synthèse, puis la télécharger en PDF ou en Excel. Sans filtre, le rapport couvre tous les projets visibles.

## CU14 - Retrouver un document
Acteur : tous
Scénario : ouvrir la page Documents, filtrer par type, nom, projet ou auteur, télécharger le fichier. L'auteur ou un chef du projet peut aussi le supprimer dans le projet ou la tâche, tant que le projet n'est pas terminé.

## CU15 - Repérer un projet qui risque d'être en retard
Acteur : tous, pour leurs projets
Scénario : le système calcule la fin estimée d'un projet actif : jours écoulés divisés par l'avancement. L'accueil signale les projets dont l'échéance est passée ou dont le retard estimé dépasse 14 jours. La page du projet donne la fin estimée.

## CU16 - Suivre les tâches de chaque membre
Acteur : tous, dans leurs projets
Scénario : ouvrir la page Rapports, onglet Membres, et choisir un projet si besoin. Le système affiche les tâches terminées, en cours, bloquées, à faire et en retard de chaque personne.
