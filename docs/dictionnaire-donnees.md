# Dictionnaire des données

| Entité | Attribut | Type | Description |
|---|---|---|---|
| Utilisateur | id_utilisateur | Entier | Identifiant unique |
| Utilisateur | nom | Texte | Nom de l'utilisateur |
| Utilisateur | prenom | Texte | Prénom |
| Utilisateur | email | Texte | Adresse e-mail, unique |
| Utilisateur | mot_de_passe | Texte | Mot de passe chiffré |
| Utilisateur | role | Texte | Admin, chef de projet, membre, client |
| Utilisateur | date_inscription | Date | Date de création du compte |
| Equipe | id_equipe | Entier | Identifiant unique |
| Equipe | nom_equipe | Texte | Nom de l'équipe |
| Equipe | description | Texte | Description de l'équipe |
| Projet | id_projet | Entier | Identifiant unique |
| Projet | titre | Texte | Titre du projet |
| Projet | description | Texte | Description du projet |
| Projet | date_debut | Date | Date de début prévue |
| Projet | date_fin_prevue | Date | Date de fin prévue |
| Projet | date_fin_reelle | Date | Date de fin réelle |
| Projet | statut | Texte | En cours, terminé, en pause, annulé |
| Projet | budget | Décimal | Budget alloué |
| Activite | id_activite | Entier | Identifiant unique |
| Activite | titre | Texte | Titre de l'activité |
| Activite | description | Texte | Description |
| Activite | date_debut | Date | Début de l'activité |
| Activite | date_fin | Date | Fin de l'activité |
| Tache | id_tache | Entier | Identifiant unique |
| Tache | titre | Texte | Titre de la tâche |
| Tache | description | Texte | Description détaillée |
| Tache | priorite | Texte | Basse, moyenne, haute, urgente |
| Tache | statut | Texte | À faire, en cours, en revue, terminée |
| Tache | date_creation | Date | Date de création |
| Tache | date_echeance | Date | Date limite |
| Tache | progression | Entier | Avancement de 0 à 100 % |
| Commentaire | id_commentaire | Entier | Identifiant unique |
| Commentaire | contenu | Texte | Texte du commentaire |
| Commentaire | date_commentaire | DateHeure | Date et heure d'envoi |
| Document | id_document | Entier | Identifiant unique |
| Document | nom_fichier | Texte | Nom du fichier |
| Document | type_fichier | Texte | PDF, image, Word... |
| Document | chemin | Texte | Lien / chemin de stockage |
| Document | taille | Entier | Taille en Ko |
| Document | date_depot | DateHeure | Date de dépôt |
