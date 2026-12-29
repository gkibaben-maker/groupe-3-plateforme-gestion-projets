# Modèle Conceptuel de Données (MCD)

## Entités
- UTILISATEUR (id_utilisateur, nom, prenom, email, mot_de_passe, role, date_inscription)
- EQUIPE (id_equipe, nom_equipe, description)
- PROJET (id_projet, titre, description, date_debut, date_fin_prevue, date_fin_reelle, statut, budget)
- ACTIVITE (id_activite, titre, description, date_debut, date_fin)
- TACHE (id_tache, titre, description, priorite, statut, date_creation, date_echeance, progression)
- COMMENTAIRE (id_commentaire, contenu, date_commentaire)
- DOCUMENT (id_document, nom_fichier, type_fichier, chemin, taille, date_depot)

## Associations et cardinalités
- DIRIGER : un UTILISATEUR dirige 0 à plusieurs PROJET, un PROJET est dirigé par 1 UTILISATEUR
- PARTICIPER : un UTILISATEUR participe à 0 à plusieurs PROJET, un PROJET regroupe 1 à plusieurs UTILISATEUR
- APPARTENIR : un UTILISATEUR appartient à 0 à plusieurs EQUIPE, une EQUIPE contient 1 à plusieurs UTILISATEUR
- CONTENIR : un PROJET contient 1 à plusieurs ACTIVITE, une ACTIVITE appartient à 1 PROJET
- DECOUPER : une ACTIVITE est découpée en 1 à plusieurs TACHE, une TACHE appartient à 1 ACTIVITE
- ASSIGNER : un UTILISATEUR est assigné à 0 à plusieurs TACHE, une TACHE est assignée à 1 à plusieurs UTILISATEUR
- ECRIRE : un UTILISATEUR écrit 0 à plusieurs COMMENTAIRE, un COMMENTAIRE est écrit par 1 UTILISATEUR
- COMMENTER : un COMMENTAIRE concerne 1 TACHE ou 1 PROJET
- DEPOSER : un UTILISATEUR dépose 0 à plusieurs DOCUMENT, un DOCUMENT est déposé par 1 UTILISATEUR
- JOINDRE : un DOCUMENT est joint à 1 TACHE ou 1 PROJET
