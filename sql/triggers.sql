-- Groupe 3 - Plateforme de gestion des projets, tâches et activités
-- Triggers : règles de gestion, historique et notifications automatiques
-- SGBD : MySQL 8.0+ ou MariaDB 10.4+ (XAMPP, phpMyAdmin)
-- Ordre d'import : 1) sql/mpd.sql  2) sql/donnees/test.sql  3) sql/triggers.sql  4) sql/requetes.sql

SET NAMES utf8mb4;
USE groupe3_gestion_projets;

-- TRIGGERS : règles de gestion, historique et notifications
-- L'application indique qui agit avec : SET @id_utilisateur_courant = 2;

DELIMITER $$

-- Règle : un document est lié à un projet OU à une tâche, jamais aux deux
CREATE TRIGGER trg_document_avant_ajout BEFORE INSERT ON document
FOR EACH ROW
BEGIN
  IF (NEW.id_projet IS NULL) = (NEW.id_tache IS NULL) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Un document doit être lié à un projet ou à une tâche (un seul des deux).';
  END IF;
END$$

CREATE TRIGGER trg_document_avant_modif BEFORE UPDATE ON document
FOR EACH ROW
BEGIN
  IF (NEW.id_projet IS NULL) = (NEW.id_tache IS NULL) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Un document doit être lié à un projet ou à une tâche (un seul des deux).';
  END IF;
END$$

-- Ajout d'un document : historique (si tâche) et notification aux participants
CREATE TRIGGER trg_document_apres_ajout AFTER INSERT ON document
FOR EACH ROW
BEGIN
  IF NEW.id_tache IS NOT NULL THEN
    INSERT INTO activite (type, contenu, id_tache, id_utilisateur)
    VALUES ('Ajout de document', CONCAT('Document ajouté : ', NEW.nom_fichier),
            NEW.id_tache, NEW.id_utilisateur);
  END IF;
  INSERT INTO notification (message, type, id_utilisateur)
  SELECT LEFT(CONCAT('Nouveau document : ', NEW.nom_fichier), 255), 'Nouveau document', pu.id_utilisateur
  FROM participer pu
  WHERE pu.id_projet = COALESCE(NEW.id_projet,
          (SELECT t.id_projet FROM tache t WHERE t.id_tache = NEW.id_tache))
    AND NOT (pu.id_utilisateur <=> NEW.id_utilisateur);
END$$

-- Règle : on n'assigne une tâche qu'à un participant du projet
CREATE TRIGGER trg_assignation_avant_ajout BEFORE INSERT ON assigner
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM tache t
    JOIN participer pu ON pu.id_projet = t.id_projet
    WHERE t.id_tache = NEW.id_tache AND pu.id_utilisateur = NEW.id_utilisateur
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Cet utilisateur ne participe pas au projet de la tâche.';
  END IF;
END$$

CREATE TRIGGER trg_assignation_apres_ajout AFTER INSERT ON assigner
FOR EACH ROW
BEGIN
  INSERT INTO notification (message, type, id_utilisateur)
  SELECT CONCAT('Nouvelle tâche : ', t.titre), 'Nouvelle tâche', NEW.id_utilisateur
  FROM tache t WHERE t.id_tache = NEW.id_tache;
END$$

-- Changement de statut : historique et notification aux personnes assignées
CREATE TRIGGER trg_tache_apres_modif AFTER UPDATE ON tache
FOR EACH ROW
BEGIN
  IF NEW.statut <> OLD.statut THEN
    INSERT INTO activite (type, contenu, id_tache, id_utilisateur)
    VALUES ('Mise à jour du statut', CONCAT('Statut : ', OLD.statut, ' -> ', NEW.statut),
            NEW.id_tache, @id_utilisateur_courant);
    INSERT INTO notification (message, type, id_utilisateur)
    SELECT CONCAT(NEW.titre, ' : ', OLD.statut, ' -> ', NEW.statut),
           'Changement de statut', ta.id_utilisateur
    FROM assigner ta
    WHERE ta.id_tache = NEW.id_tache
      AND NOT (ta.id_utilisateur <=> @id_utilisateur_courant);
  END IF;
END$$

-- Nouveau commentaire : notification aux autres personnes assignées
CREATE TRIGGER trg_activite_apres_ajout AFTER INSERT ON activite
FOR EACH ROW
BEGIN
  IF NEW.type = 'Commentaire' THEN
    INSERT INTO notification (message, type, id_utilisateur)
    SELECT CONCAT('Nouveau commentaire sur : ', t.titre), 'Nouveau commentaire', ta.id_utilisateur
    FROM assigner ta
    JOIN tache t ON t.id_tache = ta.id_tache
    WHERE ta.id_tache = NEW.id_tache
      AND NOT (ta.id_utilisateur <=> NEW.id_utilisateur);
  END IF;
END$$

DELIMITER ;
