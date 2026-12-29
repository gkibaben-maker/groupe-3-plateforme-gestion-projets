# MCD - Modèle Conceptuel des Données

Voir le schéma : IMG_20260709_222024_822.jpg

## Entités
- ROLE (id_role, libelle)
- UTILISATEUR (id_utilisateur, nom, prenom, email, mot_de_passe)
- EQUIPE (id_equipe, nom, description)
- PROJET (id_projet, titre, description, date_debut, date_fin, budget, statut)
- ACTIVITE (id_activite, titre, description, statut)
- TACHE (id_tache, titre, description, priorite, statut, echeance, progression)
- DOCUMENT (id_document, nom, type, taille, date_depot, chemin)
- COMMENTAIRE (id_commentaire, contenu, date_creation)

## Associations et cardinalités
- ROLE possede UTILISATEUR : 1,n - 1,1
- UTILISATEUR appartient EQUIPE : 0,n - 0,n
- UTILISATEUR participe / dirige PROJET : 0,n - 1,n
- PROJET contient ACTIVITE : 1,n - 1,1
- ACTIVITE regroupe TACHE : 1,n - 1,1
- UTILISATEUR est assigne TACHE : 0,n - 1,n
- PROJET possede DOCUMENT : 0,n - 1,1
- UTILISATEUR ecrit COMMENTAIRE : 0,n - 1,1
- TACHE recoit COMMENTAIRE : 0,n - 1,1
