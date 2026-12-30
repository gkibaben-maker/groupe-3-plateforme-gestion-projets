-- Groupe 3 - Plateforme de gestion des projets, tâches et activités
-- MPD : création de la base et des 10 tables
-- SGBD : MySQL 8.0+ ou MariaDB 10.4+ (XAMPP, phpMyAdmin)
-- Ordre d'import : 1) sql/mpd.sql  2) sql/donnees/test.sql  3) sql/triggers.sql  4) sql/requetes.sql

SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS groupe3_gestion_projets
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE groupe3_gestion_projets;

-- TABLES

CREATE TABLE utilisateur (
  id_utilisateur   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom              VARCHAR(80)  NOT NULL,
  prenom           VARCHAR(80)  NOT NULL,
  email            VARCHAR(150) NOT NULL,
  telephone        VARCHAR(20)  NULL,
  mot_de_passe     VARCHAR(255) NULL COMMENT 'Haché par l''application, NULL = compte sans accès',
  role             ENUM('Admin','Chef de projet','Membre') NOT NULL DEFAULT 'Membre',
  date_inscription DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actif            TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '0 = compte désactivé, l''historique est conservé',
  PRIMARY KEY (id_utilisateur),
  UNIQUE KEY uq_utilisateur_email (email),
  CONSTRAINT ck_utilisateur_email CHECK (email REGEXP '^[^@ ]+@[^@ ]+[.][^@ .]+$'),
  CONSTRAINT ck_utilisateur_telephone CHECK (telephone IS NULL OR telephone REGEXP '^[+]?[0-9][0-9 ]{6,18}[0-9]$'),
  CONSTRAINT ck_utilisateur_nom CHECK (CHAR_LENGTH(TRIM(nom)) >= 2 AND CHAR_LENGTH(TRIM(prenom)) >= 2),
  CONSTRAINT ck_utilisateur_actif CHECK (actif IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='version 2';

CREATE TABLE equipe (
  id_equipe     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom           VARCHAR(100) NOT NULL,
  description   TEXT         NULL,
  date_creation DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_createur   INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_equipe),
  UNIQUE KEY uq_equipe_nom (nom),
  KEY ix_equipe_createur (id_createur),
  CONSTRAINT fk_equipe_createur FOREIGN KEY (id_createur)
    REFERENCES utilisateur (id_utilisateur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Association « rejoindre » : utilisateur (0,n) - (1,n) équipe
CREATE TABLE appartenir (
  id_equipe      INT UNSIGNED NOT NULL,
  id_utilisateur INT UNSIGNED NOT NULL,
  date_adhesion  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_equipe, id_utilisateur),
  KEY ix_em_utilisateur (id_utilisateur),
  CONSTRAINT fk_em_equipe FOREIGN KEY (id_equipe)
    REFERENCES equipe (id_equipe) ON DELETE CASCADE,
  CONSTRAINT fk_em_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un projet appartient à une seule équipe
CREATE TABLE projet (
  id_projet       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  titre           VARCHAR(150)  NOT NULL,
  description     TEXT          NULL,
  budget          DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'Budget alloué en FCFA',
  date_debut      DATE          NOT NULL,
  date_fin_prevue DATE          NOT NULL,
  statut          ENUM('En planification','En cours','En pause','Terminé')
                                NOT NULL DEFAULT 'En planification',
  priorite        ENUM('Haute','Moyenne','Basse') NOT NULL DEFAULT 'Moyenne',
  id_equipe       INT UNSIGNED  NOT NULL,
  PRIMARY KEY (id_projet),
  KEY ix_projet_equipe (id_equipe),
  KEY ix_projet_statut (statut),
  CONSTRAINT fk_projet_equipe FOREIGN KEY (id_equipe)
    REFERENCES equipe (id_equipe),
  CONSTRAINT ck_projet_titre  CHECK (CHAR_LENGTH(TRIM(titre)) >= 3),
  CONSTRAINT ck_projet_budget CHECK (budget >= 0),
  CONSTRAINT ck_projet_dates  CHECK (date_fin_prevue >= date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Association « participer » : chef(s) et membres du projet
CREATE TABLE participer (
  id_projet      INT UNSIGNED NOT NULL,
  id_utilisateur INT UNSIGNED NOT NULL,
  role_dans_projet    ENUM('Chef','Membre') NOT NULL DEFAULT 'Membre',
  date_affectation DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_projet, id_utilisateur),
  KEY ix_pu_utilisateur (id_utilisateur),
  CONSTRAINT fk_pu_projet FOREIGN KEY (id_projet)
    REFERENCES projet (id_projet) ON DELETE CASCADE,
  CONSTRAINT fk_pu_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tache (
  id_tache          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titre             VARCHAR(150) NOT NULL,
  description       TEXT         NULL,
  date_debut_prevue DATE         NOT NULL,
  date_fin_prevue   DATE         NOT NULL,
  avancement        TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Pourcentage de 0 à 100',
  statut            ENUM('À faire','En cours','Terminé','Bloqué') NOT NULL DEFAULT 'À faire',
  priorite          ENUM('Haute','Moyenne','Basse') NOT NULL DEFAULT 'Moyenne',
  id_projet         INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_tache),
  KEY ix_tache_projet_statut (id_projet, statut),
  KEY ix_tache_fin (date_fin_prevue),
  CONSTRAINT fk_tache_projet FOREIGN KEY (id_projet)
    REFERENCES projet (id_projet) ON DELETE CASCADE,
  CONSTRAINT ck_tache_avancement CHECK (avancement BETWEEN 0 AND 100),
  CONSTRAINT ck_tache_dates      CHECK (date_fin_prevue >= date_debut_prevue),
  CONSTRAINT ck_tache_titre      CHECK (CHAR_LENGTH(TRIM(titre)) >= 3),
  -- Statut et avancement restent cohérents : À faire = 0, Terminé = 100, sinon entre 0 et 99
  CONSTRAINT ck_tache_coherence  CHECK (
       (statut = 'À faire' AND avancement = 0)
    OR (statut = 'Terminé' AND avancement = 100)
    OR (statut IN ('En cours','Bloqué') AND avancement < 100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Association « assigner » : aucune ligne = tâche dans le backlog
CREATE TABLE assigner (
  id_tache         INT UNSIGNED NOT NULL,
  id_utilisateur   INT UNSIGNED NOT NULL,
  date_assignation DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_tache, id_utilisateur),
  KEY ix_ta_utilisateur (id_utilisateur),
  CONSTRAINT fk_ta_tache FOREIGN KEY (id_tache)
    REFERENCES tache (id_tache) ON DELETE CASCADE,
  CONSTRAINT fk_ta_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Historique des actions (l'activité est conservée si l'auteur est supprimé)
CREATE TABLE activite (
  id_activite    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type           ENUM('Commentaire','Mise à jour du statut','Ajout de document',
                      'Réassignation','Autre') NOT NULL DEFAULT 'Commentaire',
  contenu        TEXT         NOT NULL,
  date_heure     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_tache       INT UNSIGNED NOT NULL,
  id_utilisateur INT UNSIGNED NULL,
  PRIMARY KEY (id_activite),
  KEY ix_activite_tache_date (id_tache, date_heure),
  KEY ix_activite_utilisateur (id_utilisateur),
  CONSTRAINT ck_activite_contenu CHECK (CHAR_LENGTH(TRIM(contenu)) >= 1),
  CONSTRAINT fk_activite_tache FOREIGN KEY (id_tache)
    REFERENCES tache (id_tache) ON DELETE CASCADE,
  CONSTRAINT fk_activite_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateur (id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un document est lié à un projet OU à une tâche (vérifié par trigger)
CREATE TABLE document (
  id_document    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_fichier    VARCHAR(255) NOT NULL,
  type           VARCHAR(50)  NOT NULL,
  taille_ko      INT UNSIGNED NOT NULL,
  date_upload    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_utilisateur INT UNSIGNED NULL,
  id_projet      INT UNSIGNED NULL,
  id_tache       INT UNSIGNED NULL,
  PRIMARY KEY (id_document),
  KEY ix_document_utilisateur (id_utilisateur),
  KEY ix_document_projet (id_projet),
  KEY ix_document_tache (id_tache),
  CONSTRAINT ck_document_taille CHECK (taille_ko BETWEEN 1 AND 10240),
  CONSTRAINT fk_document_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateur (id_utilisateur) ON DELETE SET NULL,
  CONSTRAINT fk_document_projet FOREIGN KEY (id_projet)
    REFERENCES projet (id_projet) ON DELETE CASCADE,
  CONSTRAINT fk_document_tache FOREIGN KEY (id_tache)
    REFERENCES tache (id_tache) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification (
  id_notification INT UNSIGNED NOT NULL AUTO_INCREMENT,
  message         VARCHAR(255) NOT NULL,
  type            ENUM('Nouvelle tâche','Changement de statut',
                       'Nouveau commentaire','Nouveau document') NOT NULL,
  statut          ENUM('Non lu','Lu') NOT NULL DEFAULT 'Non lu',
  date_heure      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_utilisateur  INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_notification),
  KEY ix_notif_utilisateur_statut (id_utilisateur, statut),
  CONSTRAINT fk_notif_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
