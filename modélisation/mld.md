# Modèle Logique de Données (MLD)

Clé primaire : PK. Clé étrangère : FK. Les attributs notés `?` sont facultatifs.

UTILISATEUR (id_utilisateur PK, nom, prenom, email UNIQUE, telephone?, mot_de_passe?, actif, role, date_inscription)

EQUIPE (id_equipe PK, nom UNIQUE, description?, date_creation, id_createur FK -> UTILISATEUR)

APPARTENIR (id_equipe FK -> EQUIPE, id_utilisateur FK -> UTILISATEUR, date_adhesion)
PK : id_equipe + id_utilisateur

PROJET (id_projet PK, titre, description?, budget, date_debut, date_fin_prevue, statut, priorite, id_equipe FK -> EQUIPE)

PARTICIPER (id_projet FK -> PROJET, id_utilisateur FK -> UTILISATEUR, role_dans_projet, date_affectation)
PK : id_projet + id_utilisateur

TACHE (id_tache PK, titre, description?, date_debut_prevue, date_fin_prevue, avancement, statut, priorite, id_projet FK -> PROJET)

ASSIGNER (id_tache FK -> TACHE, id_utilisateur FK -> UTILISATEUR, date_assignation)
PK : id_tache + id_utilisateur

ACTIVITE (id_activite PK, type, contenu, date_heure, id_tache FK -> TACHE, id_utilisateur? FK -> UTILISATEUR)

DOCUMENT (id_document PK, nom_fichier, type, taille_ko, date_upload, id_utilisateur? FK -> UTILISATEUR, id_projet? FK -> PROJET, id_tache? FK -> TACHE)

NOTIFICATION (id_notification PK, message, type, statut, date_heure, id_utilisateur FK -> UTILISATEUR)

## Règles de passage MCD vers MLD
- Chaque entité devient une table et son identifiant devient la clé primaire (PK).
- Une association 1-N devient une clé étrangère (FK) du côté où la cardinalité maximale est 1. Si la cardinalité minimale est 0, cette clé est facultative.
- Une association N-N devient une table de jonction qui porte ses propriétés : APPARTENIR, PARTICIPER, ASSIGNER.

## MPD
Le modèle physique est dans [sql/mpd.sql](../sql/mpd.sql) : types SQL, contraintes CHECK, clés étrangères et index sur les colonnes de recherche. Les règles que CHECK ne peut pas exprimer sont dans [sql/triggers.sql](../sql/triggers.sql).
