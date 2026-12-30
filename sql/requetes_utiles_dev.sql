-- Groupe 3 - Plateforme de gestion des projets, tâches et activités
-- 10 requêtes complémentaires, les plus utiles à l'équipe de développement (lecture seule)
-- SGBD : MySQL 8.0+ ou MariaDB 10.4+ (XAMPP, phpMyAdmin)
-- Ordre d'import : 1) sql/mpd.sql  2) sql/donnees/test.sql  3) sql/triggers.sql  4) sql/requetes.sql

SET NAMES utf8mb4;
USE groupe3_gestion_projets;

-- D1. Tâches en retard, avec le nombre de jours de retard
SELECT p.titre AS projet, t.titre AS tache, t.statut,
       DATEDIFF(CURDATE(), t.date_fin_prevue) AS jours_retard
FROM tache t JOIN projet p ON p.id_projet = t.id_projet
WHERE t.date_fin_prevue < CURDATE() AND t.statut <> 'Terminé'
ORDER BY jours_retard DESC;

-- D2. Top 3 des utilisateurs les plus actifs sur les 60 derniers jours
SELECT u.prenom, u.nom, COUNT(*) AS nb_activites
FROM activite a JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur
WHERE a.date_heure >= NOW() - INTERVAL 60 DAY
GROUP BY u.id_utilisateur, u.prenom, u.nom
ORDER BY nb_activites DESC, u.nom LIMIT 3;

-- D3. Tableau de bord : répartition des tâches et taux de réussite par projet
SELECT p.titre, COUNT(t.id_tache) AS total,
       COALESCE(SUM(t.statut = 'Terminé'), 0)  AS terminees,
       COALESCE(SUM(t.statut = 'En cours'), 0) AS en_cours,
       COALESCE(SUM(t.statut = 'Bloqué'), 0)   AS bloquees,
       COALESCE(SUM(t.statut = 'À faire'), 0)  AS a_faire,
       ROUND(100 * SUM(t.statut = 'Terminé') / NULLIF(COUNT(t.id_tache), 0), 1) AS taux_reussite
FROM projet p LEFT JOIN tache t ON t.id_projet = p.id_projet
GROUP BY p.id_projet, p.titre;

-- D4. Projets dont l'avancement est inférieur au temps écoulé (risque de retard)
SELECT x.titre, x.avancement, x.temps_ecoule
FROM (
  SELECT p.titre, ROUND(AVG(t.avancement), 1) AS avancement,
         ROUND(LEAST(100, GREATEST(0, 100 * DATEDIFF(CURDATE(), p.date_debut)
               / GREATEST(1, DATEDIFF(p.date_fin_prevue, p.date_debut)))), 1) AS temps_ecoule
  FROM projet p JOIN tache t ON t.id_projet = p.id_projet
  WHERE p.statut <> 'Terminé'
  GROUP BY p.id_projet, p.titre, p.date_debut, p.date_fin_prevue
) x
WHERE x.avancement < x.temps_ecoule
ORDER BY x.temps_ecoule - x.avancement DESC;

-- D5. Classement des utilisateurs par charge de travail (fonction de fenêtrage)
SELECT c.prenom, c.nom, c.nb_taches,
       RANK() OVER (ORDER BY c.nb_taches DESC) AS rang
FROM (
  SELECT u.id_utilisateur, u.prenom, u.nom, COUNT(t.id_tache) AS nb_taches
  FROM utilisateur u
  LEFT JOIN assigner ta ON ta.id_utilisateur = u.id_utilisateur
  LEFT JOIN tache t ON t.id_tache = ta.id_tache AND t.statut <> 'Terminé'
  GROUP BY u.id_utilisateur, u.prenom, u.nom
) c;

-- D6. Dernière activité de chaque projet
WITH dernieres AS (
  SELECT t.id_projet, a.type, a.contenu, a.date_heure,
         ROW_NUMBER() OVER (PARTITION BY t.id_projet
                            ORDER BY a.date_heure DESC, a.id_activite DESC) AS n
  FROM activite a JOIN tache t ON t.id_tache = a.id_tache
)
SELECT p.titre, d.type, d.contenu, d.date_heure
FROM projet p LEFT JOIN dernieres d ON d.id_projet = p.id_projet AND d.n = 1;

-- D7. Utilisateurs qui participent à des projets de plusieurs équipes
SELECT u.prenom, u.nom, COUNT(DISTINCT p.id_equipe) AS nb_equipes
FROM utilisateur u
JOIN participer pu ON pu.id_utilisateur = u.id_utilisateur
JOIN projet p ON p.id_projet = pu.id_projet
GROUP BY u.id_utilisateur, u.prenom, u.nom HAVING COUNT(DISTINCT p.id_equipe) > 1;

-- D8. Tâches non terminées sans activité depuis 14 jours (tâches oubliées)
SELECT t.titre, p.titre AS projet, MAX(a.date_heure) AS derniere_activite
FROM tache t
JOIN projet p ON p.id_projet = t.id_projet
LEFT JOIN activite a ON a.id_tache = t.id_tache
WHERE t.statut <> 'Terminé' AND t.date_debut_prevue <= CURDATE()
GROUP BY t.id_tache, t.titre, p.titre
HAVING MAX(a.date_heure) IS NULL OR MAX(a.date_heure) < NOW() - INTERVAL 14 DAY;

-- D9. Tous les documents d'un projet, y compris ceux de ses tâches
SELECT p.titre AS projet, d.nom_fichier, d.taille_ko,
       IF(d.id_tache IS NULL, 'Projet', CONCAT('Tâche : ', t.titre)) AS rattachement
FROM document d
LEFT JOIN tache t ON t.id_tache = d.id_tache
JOIN projet p ON p.id_projet = COALESCE(d.id_projet, t.id_projet)
ORDER BY p.titre, d.nom_fichier;

-- D10. Projets dont le budget dépasse la moyenne des budgets, avec leur(s) chef(s)
SELECT p.titre, p.budget,
       GROUP_CONCAT(CONCAT(u.prenom, ' ', u.nom) ORDER BY u.nom SEPARATOR ', ') AS chefs
FROM projet p
LEFT JOIN participer pu ON pu.id_projet = p.id_projet AND pu.role_dans_projet = 'Chef'
LEFT JOIN utilisateur u ON u.id_utilisateur = pu.id_utilisateur
WHERE p.budget > (SELECT AVG(budget) FROM projet)
GROUP BY p.id_projet, p.titre, p.budget;
