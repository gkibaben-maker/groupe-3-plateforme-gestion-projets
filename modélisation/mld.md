# Modèle Logique de Données (MLD)

UTILISATEUR (id_utilisateur PK, nom, prenom, email UNIQUE, mot_de_passe, role, date_inscription)

EQUIPE (id_equipe PK, nom_equipe, description)

APPARTENIR (id_utilisateur FK, id_equipe FK)
PK : id_utilisateur + id_equipe

PROJET (id_projet PK, titre, description, date_debut, date_fin_prevue, date_fin_reelle, statut, budget, id_chef_projet FK -> UTILISATEUR)

PARTICIPER (id_utilisateur FK, id_projet FK, role_dans_projet)
PK : id_utilisateur + id_projet

ACTIVITE (id_activite PK, titre, description, date_debut, date_fin, id_projet FK -> PROJET)

TACHE (id_tache PK, titre, description, priorite, statut, date_creation, date_echeance, progression, id_activite FK -> ACTIVITE)

ASSIGNER (id_utilisateur FK, id_tache FK, date_assignation)
PK : id_utilisateur + id_tache

COMMENTAIRE (id_commentaire PK, contenu, date_commentaire, id_utilisateur FK -> UTILISATEUR, id_tache FK -> TACHE, id_projet FK -> PROJET)

DOCUMENT (id_document PK, nom_fichier, type_fichier, chemin, taille, date_depot, id_utilisateur FK -> UTILISATEUR, id_tache FK -> TACHE, id_projet FK -> PROJET)

## Règles de passage MCD vers MLD
- Chaque entité devient une table
- L'identifiant devient la clé primaire (PK)
- Une association 1-N devient une clé étrangère (FK) côté N
- Une association N-N devient une table de jonction : APPARTENIR, PARTICIPER, ASSIGNER
