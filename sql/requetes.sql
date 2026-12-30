-- Groupe 3 - 30 requêtes SQL - Plateforme de gestion des projets
-- À lancer après mpd.sql, donnees/test.sql et triggers.sql. Lecture seule : rien n'est modifié.

SET NAMES utf8mb4;
USE groupe3_gestion_projets;

-- ===== 10 REQUÊTES SIMPLES =====
-- 1. Liste de tous les utilisateurs
SELECT id_utilisateur, nom, prenom, email, telephone, role, date_inscription FROM utilisateur;
-- 2. Liste des projets en cours
SELECT titre, date_debut, date_fin_prevue FROM projet WHERE statut = 'En cours';
-- 3. Tâches de priorité haute
SELECT titre, statut, date_fin_prevue FROM tache WHERE priorite = 'Haute';
-- 4. Utilisateurs ayant le rôle de chef de projet
SELECT nom, prenom FROM utilisateur WHERE role = 'Chef de projet';
-- 5. Projets triés par budget décroissant
SELECT titre, budget FROM projet ORDER BY budget DESC;
-- 6. Tâches à faire
SELECT titre, date_fin_prevue FROM tache WHERE statut = 'À faire';
-- 7. Documents PDF
SELECT nom_fichier, date_upload FROM document WHERE type = 'PDF';
-- 8. Nombre total de projets
SELECT COUNT(*) AS nb_projets FROM projet;
-- 9. Équipes existantes
SELECT nom, description FROM equipe;
-- 10. Les 10 commentaires les plus récents
SELECT contenu, date_heure FROM activite WHERE type = 'Commentaire' ORDER BY date_heure DESC LIMIT 10;

-- ===== 10 REQUÊTES MOYENNES =====
-- 11. Projets avec leur(s) chef(s) de projet
SELECT p.titre, u.nom, u.prenom
FROM projet p
JOIN participer pa ON pa.id_projet = p.id_projet AND pa.role_dans_projet = 'Chef'
JOIN utilisateur u ON u.id_utilisateur = pa.id_utilisateur
ORDER BY p.titre;
-- 12. Projets avec l'équipe qui les gère
SELECT p.titre, e.nom AS equipe FROM projet p JOIN equipe e ON e.id_equipe = p.id_equipe;
-- 13. Nombre de tâches par statut
SELECT statut, COUNT(*) AS nb FROM tache GROUP BY statut;
-- 14. Nombre de projets par statut
SELECT statut, COUNT(*) AS nb FROM projet GROUP BY statut;
-- 15. Participants du projet n° 6
SELECT u.nom, u.prenom, pa.role_dans_projet
FROM participer pa JOIN utilisateur u ON u.id_utilisateur = pa.id_utilisateur
WHERE pa.id_projet = 6;
-- 16. Tâches assignées à l'utilisateur n° 9
SELECT t.titre, t.statut FROM assigner a JOIN tache t ON t.id_tache = a.id_tache WHERE a.id_utilisateur = 9;
-- 17. Budget moyen des projets de chaque équipe
SELECT e.nom, AVG(p.budget) AS budget_moyen
FROM equipe e JOIN projet p ON p.id_equipe = e.id_equipe
GROUP BY e.id_equipe, e.nom;
-- 18. Tâches en retard, avec leur projet
SELECT p.titre AS projet, t.titre AS tache, t.date_fin_prevue
FROM tache t JOIN projet p ON p.id_projet = t.id_projet
WHERE t.date_fin_prevue < CURDATE() AND t.statut <> 'Terminé';
-- 19. Nombre de commentaires par tâche
SELECT t.titre, COUNT(a.id_activite) AS nb_commentaires
FROM tache t LEFT JOIN activite a ON a.id_tache = t.id_tache AND a.type = 'Commentaire'
GROUP BY t.id_tache, t.titre;
-- 20. Membres de l'équipe n° 4
SELECT u.nom, u.prenom
FROM appartenir ap JOIN utilisateur u ON u.id_utilisateur = ap.id_utilisateur
WHERE ap.id_equipe = 4;

-- ===== 10 REQUÊTES AVANCÉES =====
-- 21. Avancement moyen par projet (les projets sans tâche sont à 0)
SELECT p.titre, ROUND(COALESCE(AVG(t.avancement), 0), 1) AS avancement
FROM projet p LEFT JOIN tache t ON t.id_projet = p.id_projet
GROUP BY p.id_projet, p.titre
ORDER BY avancement DESC;
-- 22. Utilisateur(s) ayant le plus de tâches assignées, ex aequo compris
SELECT nom, prenom, nb_taches
FROM (
  SELECT u.nom, u.prenom, COUNT(*) AS nb_taches, RANK() OVER (ORDER BY COUNT(*) DESC) AS rang
  FROM assigner a JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur
  GROUP BY u.id_utilisateur, u.nom, u.prenom
) classement
WHERE rang = 1;
-- 23. Projets sans aucune tâche terminée
SELECT p.titre FROM projet p
WHERE NOT EXISTS (SELECT 1 FROM tache t WHERE t.id_projet = p.id_projet AND t.statut = 'Terminé');
-- 24. Nombre de tâches terminées par utilisateur
SELECT u.nom, u.prenom, COUNT(*) AS terminees
FROM assigner a
JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur
JOIN tache t ON t.id_tache = a.id_tache
WHERE t.statut = 'Terminé'
GROUP BY u.id_utilisateur, u.nom, u.prenom;
-- 25. Projets avec au moins 3 participants
SELECT p.titre, COUNT(*) AS nb_participants
FROM participer pa JOIN projet p ON p.id_projet = pa.id_projet
GROUP BY p.id_projet, p.titre
HAVING COUNT(*) >= 3;
-- 26. Tâches non terminées et assignées à personne (backlog)
SELECT t.titre, p.titre AS projet, t.priorite
FROM tache t
JOIN projet p ON p.id_projet = t.id_projet
LEFT JOIN assigner a ON a.id_tache = t.id_tache
WHERE a.id_utilisateur IS NULL AND t.statut <> 'Terminé';
-- 27. Chef de projet gérant le plus gros budget total
SELECT u.nom, u.prenom, SUM(p.budget) AS budget_total
FROM participer pa
JOIN projet p ON p.id_projet = pa.id_projet
JOIN utilisateur u ON u.id_utilisateur = pa.id_utilisateur
WHERE pa.role_dans_projet = 'Chef'
GROUP BY u.id_utilisateur, u.nom, u.prenom
ORDER BY budget_total DESC LIMIT 1;
-- 28. Nombre de documents par projet, y compris ceux de ses tâches
SELECT p.titre, COUNT(d.id_document) AS nb_documents
FROM projet p
LEFT JOIN document d ON d.id_projet = p.id_projet
   OR d.id_tache IN (SELECT t.id_tache FROM tache t WHERE t.id_projet = p.id_projet)
GROUP BY p.id_projet, p.titre;
-- 29. Utilisateurs n'ayant jamais commenté
SELECT u.nom, u.prenom
FROM utilisateur u
LEFT JOIN activite a ON a.id_utilisateur = u.id_utilisateur AND a.type = 'Commentaire'
WHERE a.id_activite IS NULL;
-- 30. Taux de tâches terminées par projet
SELECT p.titre, COUNT(t.id_tache) AS total,
       COALESCE(SUM(t.statut = 'Terminé'), 0) AS terminees,
       ROUND(100 * SUM(t.statut = 'Terminé') / NULLIF(COUNT(t.id_tache), 0), 1) AS taux_pourcent
FROM projet p LEFT JOIN tache t ON t.id_projet = p.id_projet
GROUP BY p.id_projet, p.titre
ORDER BY taux_pourcent DESC;
