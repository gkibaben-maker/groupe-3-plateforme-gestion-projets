# Dictionnaire des données

PK : clé primaire. FK : clé étrangère. Les tables correspondent à [sql/mpd.sql](../sql/mpd.sql).

## UTILISATEUR
Personne qui a un compte sur la plateforme.

| Attribut | Type | Clé et contraintes | Domaine | Description |
|---|---|---|---|---|
| id_utilisateur | INT UNSIGNED | PK, auto-incrément | Entier > 0 | Identifiant unique |
| nom | VARCHAR(80) | NOT NULL | Texte | Nom |
| prenom | VARCHAR(80) | NOT NULL | Texte | Prénom |
| email | VARCHAR(150) | NOT NULL, UNIQUE, CHECK | nom@domaine.ext | Adresse e-mail, sert à la connexion |
| telephone | VARCHAR(20) | NULL | Texte | Numéro de téléphone |
| mot_de_passe | VARCHAR(255) | NULL | Empreinte bcrypt | Mot de passe haché |
| actif | TINYINT(1) | NOT NULL, défaut 1 | 0, 1 | 0 = compte désactivé, historique conservé |
| role | ENUM | NOT NULL, défaut Membre | Admin, Chef de projet, Membre | Rôle sur la plateforme |
| date_inscription | DATETIME | NOT NULL, défaut maintenant | Date et heure | Date de création du compte |

## EQUIPE
Groupe d'utilisateurs qui gère un ou plusieurs projets.

| Attribut | Type | Clé et contraintes | Domaine | Description |
|---|---|---|---|---|
| id_equipe | INT UNSIGNED | PK, auto-incrément | Entier > 0 | Identifiant unique |
| nom | VARCHAR(100) | NOT NULL, UNIQUE | Texte | Nom de l'équipe |
| description | TEXT | NULL | Texte | Description de l'équipe |
| date_creation | DATETIME | NOT NULL, défaut maintenant | Date et heure | Date de création |
| id_createur | INT UNSIGNED | FK, NOT NULL | UTILISATEUR | Utilisateur qui a créé l'équipe |

## APPARTENIR
Appartenance d'un utilisateur à une équipe.

| Attribut | Type | Clé et contraintes | Domaine | Description |
|---|---|---|---|---|
| id_equipe | INT UNSIGNED | PK, FK | EQUIPE | Équipe |
| id_utilisateur | INT UNSIGNED | PK, FK | UTILISATEUR | Membre |
| date_adhesion | DATETIME | NOT NULL, défaut maintenant | Date et heure | Date d'arrivée dans l'équipe |

## PROJET
Projet géré par une seule équipe.

| Attribut | Type | Clé et contraintes | Domaine | Description |
|---|---|---|---|---|
| id_projet | INT UNSIGNED | PK, auto-incrément | Entier > 0 | Identifiant unique |
| titre | VARCHAR(150) | NOT NULL | Texte | Titre du projet |
| description | TEXT | NULL | Texte | Objectifs du projet |
| budget | DECIMAL(15,2) | NOT NULL, défaut 0, CHECK | >= 0 | Budget alloué en FCFA |
| date_debut | DATE | NOT NULL | Date | Date de début |
| date_fin_prevue | DATE | NOT NULL, CHECK | >= date_debut | Date de fin prévue |
| statut | ENUM | NOT NULL, défaut En planification | En planification, En cours, En pause, Terminé | État du projet |
| priorite | ENUM | NOT NULL, défaut Moyenne | Haute, Moyenne, Basse | Priorité du projet |
| id_equipe | INT UNSIGNED | FK, NOT NULL | EQUIPE | Équipe qui gère le projet |

## PARTICIPER
Participation d'un utilisateur à un projet.

| Attribut | Type | Clé et contraintes | Domaine | Description |
|---|---|---|---|---|
| id_projet | INT UNSIGNED | PK, FK | PROJET | Projet |
| id_utilisateur | INT UNSIGNED | PK, FK | UTILISATEUR | Participant |
| role_dans_projet | ENUM | NOT NULL, défaut Membre | Chef, Membre | Rôle dans ce projet |
| date_affectation | DATETIME | NOT NULL, défaut maintenant | Date et heure | Date d'arrivée dans le projet |

## TACHE
Travail à réaliser dans un projet.

| Attribut | Type | Clé et contraintes | Domaine | Description |
|---|---|---|---|---|
| id_tache | INT UNSIGNED | PK, auto-incrément | Entier > 0 | Identifiant unique |
| titre | VARCHAR(150) | NOT NULL | Texte | Titre de la tâche |
| description | TEXT | NULL | Texte | Description détaillée |
| date_debut_prevue | DATE | NOT NULL | Date | Date de début prévue |
| date_fin_prevue | DATE | NOT NULL, CHECK | >= date_debut_prevue | Date limite |
| avancement | TINYINT UNSIGNED | NOT NULL, défaut 0, CHECK | 0 à 100, 100 si Terminé | Pourcentage d'avancement |
| statut | ENUM | NOT NULL, défaut À faire | À faire, En cours, Terminé, Bloqué | État de la tâche |
| priorite | ENUM | NOT NULL, défaut Moyenne | Haute, Moyenne, Basse | Priorité de la tâche |
| id_projet | INT UNSIGNED | FK, NOT NULL | PROJET | Projet auquel appartient la tâche |

## ASSIGNER
Assignation d'une tâche à un utilisateur. Aucune ligne : la tâche est dans le backlog.

| Attribut | Type | Clé et contraintes | Domaine | Description |
|---|---|---|---|---|
| id_tache | INT UNSIGNED | PK, FK | TACHE | Tâche |
| id_utilisateur | INT UNSIGNED | PK, FK | UTILISATEUR | Personne assignée |
| date_assignation | DATETIME | NOT NULL, défaut maintenant | Date et heure | Date de l'assignation |

## ACTIVITE
Journal des actions et des commentaires sur une tâche.

| Attribut | Type | Clé et contraintes | Domaine | Description |
|---|---|---|---|---|
| id_activite | INT UNSIGNED | PK, auto-incrément | Entier > 0 | Identifiant unique |
| type | ENUM | NOT NULL, défaut Commentaire | Commentaire, Mise à jour du statut, Ajout de document, Réassignation, Autre | Type d'action |
| contenu | TEXT | NOT NULL | Texte | Texte du commentaire ou de l'action |
| date_heure | DATETIME | NOT NULL, défaut maintenant | Date et heure | Moment de l'action |
| id_tache | INT UNSIGNED | FK, NOT NULL | TACHE | Tâche concernée |
| id_utilisateur | INT UNSIGNED | FK, NULL | UTILISATEUR | Auteur, NULL si son compte est supprimé |

## DOCUMENT
Fichier joint à un projet ou à une tâche.

| Attribut | Type | Clé et contraintes | Domaine | Description |
|---|---|---|---|---|
| id_document | INT UNSIGNED | PK, auto-incrément | Entier > 0 | Identifiant unique |
| nom_fichier | VARCHAR(255) | NOT NULL | Texte | Nom du fichier |
| type | VARCHAR(50) | NOT NULL | PDF, Word, Excel, Image... | Type du fichier |
| taille_ko | INT UNSIGNED | NOT NULL | Entier >= 0 | Taille en Ko |
| date_upload | DATETIME | NOT NULL, défaut maintenant | Date et heure | Date du dépôt |
| id_utilisateur | INT UNSIGNED | FK, NULL | UTILISATEUR | Personne qui a déposé le fichier, NULL si son compte est supprimé |
| id_projet | INT UNSIGNED | FK, NULL, trigger | PROJET | Projet lié, si id_tache est NULL |
| id_tache | INT UNSIGNED | FK, NULL, trigger | TACHE | Tâche liée, si id_projet est NULL |

## NOTIFICATION
Message envoyé à un utilisateur après un événement.

| Attribut | Type | Clé et contraintes | Domaine | Description |
|---|---|---|---|---|
| id_notification | INT UNSIGNED | PK, auto-incrément | Entier > 0 | Identifiant unique |
| message | VARCHAR(255) | NOT NULL | Texte | Texte de la notification |
| type | ENUM | NOT NULL | Nouvelle tâche, Changement de statut, Nouveau commentaire, Nouveau document | Type d'événement |
| statut | ENUM | NOT NULL, défaut Non lu | Lu, Non lu | État de lecture |
| date_heure | DATETIME | NOT NULL, défaut maintenant | Date et heure | Moment de l'envoi |
| id_utilisateur | INT UNSIGNED | FK, NOT NULL | UTILISATEUR | Destinataire |
