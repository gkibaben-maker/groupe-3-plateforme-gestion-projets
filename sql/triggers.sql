-- Groupe 3 - Plateforme de gestion des projets, tâches et activités
-- Triggers : règles de gestion, historique et notifications automatiques
-- SGBD : MySQL 8.0+ ou MariaDB 10.4+ (XAMPP, phpMyAdmin)
-- Ordre d'import : 1) sql/mpd.sql  2) sql/donnees/test.sql  3) sql/triggers.sql  4) sql/requetes.sql

SET NAMES utf8mb4;
USE groupe3_gestion_projets;

-- TRIGGERS : règles de gestion, historique et notifications
-- L'application indique qui agit avec : SET @id_utilisateur_courant = 2;

DELIMITER $$

-- ===== A. RÈGLES DE GESTION : la base refuse ce qui est interdit =====

-- Un compte ne perd pas un rôle ou un accès dont dépendent des projets ou la plateforme
CREATE TRIGGER trg_utilisateur_avant_modif BEFORE UPDATE ON utilisateur
FOR EACH ROW
BEGIN
  IF OLD.role = 'Admin' AND OLD.actif = 1 AND (NEW.role <> 'Admin' OR NEW.actif = 0)
     AND (SELECT COUNT(*) FROM utilisateur WHERE role = 'Admin' AND actif = 1) < 2 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La plateforme doit garder au moins un administrateur actif.';
  END IF;
  IF (NEW.role = 'Membre' AND OLD.role <> 'Membre' OR NEW.actif = 0 AND OLD.actif = 1) AND EXISTS (
    SELECT 1 FROM participer pa JOIN projet p ON p.id_projet = pa.id_projet
    WHERE pa.id_utilisateur = NEW.id_utilisateur AND pa.role_dans_projet = 'Chef' AND p.statut <> 'Terminé'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Cette personne est chef d''un projet non terminé. Nommez d''abord un autre chef.';
  END IF;
  IF NEW.actif = 0 AND OLD.actif = 1 AND EXISTS (
    SELECT 1 FROM assigner a JOIN tache t ON t.id_tache = a.id_tache
    WHERE a.id_utilisateur = NEW.id_utilisateur AND t.statut IN ('En cours', 'Bloqué')
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Cette personne a des tâches en cours. Réassignez-les avant de désactiver le compte.';
  END IF;
END$$

-- On ne quitte pas une équipe tant qu'on participe à un de ses projets non terminés
CREATE TRIGGER trg_appartenir_avant_retrait BEFORE DELETE ON appartenir
FOR EACH ROW
BEGIN
  IF EXISTS (
    SELECT 1 FROM participer pa JOIN projet p ON p.id_projet = pa.id_projet
    WHERE pa.id_utilisateur = OLD.id_utilisateur AND p.id_equipe = OLD.id_equipe AND p.statut <> 'Terminé'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Cette personne participe encore à un projet non terminé de l''équipe.';
  END IF;
END$$

-- Cycle de vie du projet, dates compatibles avec les tâches, clôture contrôlée
CREATE TRIGGER trg_projet_avant_modif BEFORE UPDATE ON projet
FOR EACH ROW
BEGIN
  IF NEW.statut <> OLD.statut AND NOT (
       (OLD.statut = 'En planification' AND NEW.statut = 'En cours')
    OR (OLD.statut = 'En cours' AND NEW.statut IN ('En pause', 'Terminé'))
    OR (OLD.statut IN ('En pause', 'Terminé') AND NEW.statut = 'En cours')) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Ce changement de statut n''est pas permis pour un projet.';
  END IF;
  IF NEW.statut = 'Terminé' AND OLD.statut <> 'Terminé' AND (
    SELECT COUNT(*) = 0 OR SUM(statut <> 'Terminé') > 0 FROM tache WHERE id_projet = NEW.id_projet
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Un projet se termine quand il a au moins une tâche et que toutes ses tâches sont terminées.';
  END IF;
  IF (NEW.date_debut <> OLD.date_debut OR NEW.date_fin_prevue <> OLD.date_fin_prevue) AND EXISTS (
    SELECT 1 FROM tache WHERE id_projet = NEW.id_projet
      AND (date_debut_prevue < NEW.date_debut OR date_fin_prevue > NEW.date_fin_prevue)
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Des tâches sortiraient des nouvelles dates du projet. Modifiez d''abord leurs dates.';
  END IF;
  IF NEW.id_equipe <> OLD.id_equipe THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Un projet ne change pas d''équipe.';
  END IF;
END$$

-- Un participant vient de l'équipe du projet, un chef a le rôle qui convient
CREATE TRIGGER trg_participer_avant_ajout BEFORE INSERT ON participer
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM projet p JOIN appartenir ap ON ap.id_equipe = p.id_equipe
    WHERE p.id_projet = NEW.id_projet AND ap.id_utilisateur = NEW.id_utilisateur
  ) AND (SELECT role FROM utilisateur WHERE id_utilisateur = NEW.id_utilisateur) <> 'Admin' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Un participant doit être membre de l''équipe du projet.';
  END IF;
  IF (SELECT actif FROM utilisateur WHERE id_utilisateur = NEW.id_utilisateur) = 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Ce compte est désactivé.';
  END IF;
  IF NEW.role_dans_projet = 'Chef'
     AND (SELECT role FROM utilisateur WHERE id_utilisateur = NEW.id_utilisateur) = 'Membre' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Un chef de projet doit avoir le rôle Chef de projet ou Admin.';
  END IF;
END$$

-- Un projet garde toujours au moins un chef
CREATE TRIGGER trg_participer_avant_modif BEFORE UPDATE ON participer
FOR EACH ROW
BEGIN
  IF NEW.role_dans_projet = 'Chef'
     AND (SELECT role FROM utilisateur WHERE id_utilisateur = NEW.id_utilisateur) = 'Membre' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Un chef de projet doit avoir le rôle Chef de projet ou Admin.';
  END IF;
  IF OLD.role_dans_projet = 'Chef' AND NEW.role_dans_projet <> 'Chef' AND (
    SELECT COUNT(*) FROM participer WHERE id_projet = OLD.id_projet AND role_dans_projet = 'Chef'
  ) < 2 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Un projet doit garder au moins un chef.';
  END IF;
END$$

-- Un projet garde au moins un chef, et un participant qui a encore des tâches ne part pas
CREATE TRIGGER trg_participer_avant_retrait BEFORE DELETE ON participer
FOR EACH ROW
BEGIN
  IF OLD.role_dans_projet = 'Chef' AND (
    SELECT COUNT(*) FROM participer WHERE id_projet = OLD.id_projet AND role_dans_projet = 'Chef'
  ) < 2 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Un projet doit garder au moins un chef.';
  END IF;
  IF EXISTS (
    SELECT 1 FROM assigner a JOIN tache t ON t.id_tache = a.id_tache
    WHERE t.id_projet = OLD.id_projet AND a.id_utilisateur = OLD.id_utilisateur AND t.statut <> 'Terminé'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Cette personne a encore des tâches ouvertes dans le projet. Réassignez-les d''abord.';
  END IF;
END$$

-- Une tâche naît « À faire », dans les dates d'un projet ouvert
CREATE TRIGGER trg_tache_avant_ajout BEFORE INSERT ON tache
FOR EACH ROW
BEGIN
  IF (SELECT statut FROM projet WHERE id_projet = NEW.id_projet) = 'Terminé' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Le projet est terminé. Rouvrez-le pour ajouter une tâche.';
  END IF;
  IF NEW.statut <> 'À faire' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Une nouvelle tâche commence au statut À faire.';
  END IF;
  IF NOT EXISTS (
    SELECT 1 FROM projet WHERE id_projet = NEW.id_projet
      AND NEW.date_debut_prevue >= date_debut AND NEW.date_fin_prevue <= date_fin_prevue
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Les dates de la tâche doivent rester dans les dates du projet.';
  END IF;
END$$

-- Une tâche avance seulement si son projet est en cours et si quelqu'un en est chargé
CREATE TRIGGER trg_tache_avant_modif BEFORE UPDATE ON tache
FOR EACH ROW
BEGIN
  IF NEW.id_projet <> OLD.id_projet THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Une tâche ne change pas de projet.';
  END IF;
  IF (SELECT statut FROM projet WHERE id_projet = NEW.id_projet) = 'Terminé' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Le projet est terminé. Rouvrez-le pour modifier ses tâches.';
  END IF;
  IF (NEW.statut <> OLD.statut OR NEW.avancement <> OLD.avancement)
     AND (SELECT statut FROM projet WHERE id_projet = NEW.id_projet) <> 'En cours' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Les tâches avancent seulement quand le projet est En cours.';
  END IF;
  IF NEW.statut <> 'À faire' AND NEW.statut <> OLD.statut
     AND NOT EXISTS (SELECT 1 FROM assigner WHERE id_tache = NEW.id_tache) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Assignez la tâche à quelqu''un avant de la démarrer.';
  END IF;
  IF NEW.date_debut_prevue <> OLD.date_debut_prevue OR NEW.date_fin_prevue <> OLD.date_fin_prevue THEN
    IF NOT EXISTS (
      SELECT 1 FROM projet WHERE id_projet = NEW.id_projet
        AND NEW.date_debut_prevue >= date_debut AND NEW.date_fin_prevue <= date_fin_prevue
    ) THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Les dates de la tâche doivent rester dans les dates du projet.';
    END IF;
  END IF;
END$$

-- On n'assigne une tâche qu'à un participant actif d'un projet ouvert
CREATE TRIGGER trg_assigner_avant_ajout BEFORE INSERT ON assigner
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM tache t
    JOIN participer pa ON pa.id_projet = t.id_projet
    JOIN utilisateur u ON u.id_utilisateur = pa.id_utilisateur AND u.actif = 1
    WHERE t.id_tache = NEW.id_tache AND pa.id_utilisateur = NEW.id_utilisateur
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Cette personne ne participe pas au projet de la tâche.';
  END IF;
  IF (SELECT p.statut FROM tache t JOIN projet p ON p.id_projet = t.id_projet WHERE t.id_tache = NEW.id_tache) = 'Terminé' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Le projet est terminé. Rouvrez-le pour changer les assignations.';
  END IF;
END$$

-- Une tâche commencée garde au moins une personne
CREATE TRIGGER trg_assigner_avant_retrait BEFORE DELETE ON assigner
FOR EACH ROW
BEGIN
  IF (SELECT p.statut FROM tache t JOIN projet p ON p.id_projet = t.id_projet WHERE t.id_tache = OLD.id_tache) = 'Terminé' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Le projet est terminé. Rouvrez-le pour changer les assignations.';
  END IF;
  IF (SELECT statut FROM tache WHERE id_tache = OLD.id_tache) <> 'À faire'
     AND (SELECT COUNT(*) FROM assigner WHERE id_tache = OLD.id_tache) < 2 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Une tâche commencée doit garder au moins une personne assignée.';
  END IF;
END$$

-- L'auteur d'une activité participe au projet (ou est administrateur)
CREATE TRIGGER trg_activite_avant_ajout BEFORE INSERT ON activite
FOR EACH ROW
BEGIN
  IF NEW.id_utilisateur IS NOT NULL AND NOT EXISTS (
    SELECT 1 FROM tache t JOIN participer pa ON pa.id_projet = t.id_projet
    WHERE t.id_tache = NEW.id_tache AND pa.id_utilisateur = NEW.id_utilisateur
  ) AND (SELECT role FROM utilisateur WHERE id_utilisateur = NEW.id_utilisateur) <> 'Admin' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'L''auteur doit participer au projet de la tâche.';
  END IF;
  IF NEW.date_heure > NOW() + INTERVAL 1 MINUTE THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Une activité ne peut pas être datée dans le futur.';
  END IF;
END$$

-- L'historique ne se modifie pas
CREATE TRIGGER trg_activite_avant_modif BEFORE UPDATE ON activite
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'L''historique des actions ne peut pas être modifié.';
END$$

-- L'historique ne s'efface pas ligne par ligne (il disparaît seulement avec sa tâche)
CREATE TRIGGER trg_activite_avant_retrait BEFORE DELETE ON activite
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'L''historique des actions ne peut pas être effacé.';
END$$

-- Règle : un document est lié à un projet OU à une tâche, jamais aux deux
CREATE TRIGGER trg_document_avant_ajout BEFORE INSERT ON document
FOR EACH ROW
BEGIN
  IF (NEW.id_projet IS NULL) = (NEW.id_tache IS NULL) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Un document est joint à un projet ou à une tâche, un seul des deux.';
  END IF;
END$$

CREATE TRIGGER trg_document_avant_modif BEFORE UPDATE ON document
FOR EACH ROW
BEGIN
  IF (NEW.id_projet IS NULL) = (NEW.id_tache IS NULL) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Un document est joint à un projet ou à une tâche, un seul des deux.';
  END IF;
END$$

-- ===== B. AUTOMATISMES : historique et notifications =====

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

-- Nouvelle assignation : notification à la personne
CREATE TRIGGER trg_assigner_apres_ajout AFTER INSERT ON assigner
FOR EACH ROW
BEGIN
  INSERT INTO notification (message, type, id_utilisateur)
  SELECT LEFT(CONCAT('Nouvelle tâche : ', t.titre), 255), 'Nouvelle tâche', NEW.id_utilisateur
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
