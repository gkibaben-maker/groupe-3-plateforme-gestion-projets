-- 30 requêtes SQL - Plateforme de gestion des projets

-- ===== 10 REQUÊTES SIMPLES =====
-- 1. Liste de tous les utilisateurs
SELECT * FROM utilisateur;
-- 2. Liste des projets en cours
SELECT titre, date_debut, date_fin_prevue FROM projet WHERE statut = 'en_cours';
-- 3. Tâches urgentes
SELECT * FROM tache WHERE priorite = 'urgente';
-- 4. Utilisateurs par rôle
SELECT nom, prenom FROM utilisateur WHERE role = 'chef_projet';
-- 5. Projets triés par budget décroissant
SELECT titre, budget FROM projet ORDER BY budget DESC;
-- 6. Tâches à faire
SELECT titre, date_echeance FROM tache WHERE statut = 'a_faire';
-- 7. Documents PDF
SELECT nom_fichier, date_depot FROM document WHERE type_fichier = 'PDF';
-- 8. Nombre total de projets
SELECT COUNT(*) AS nb_projets FROM projet;
-- 9. Équipes existantes
SELECT nom_equipe FROM equipe;
-- 10. Commentaires récents
SELECT contenu, date_commentaire FROM commentaire ORDER BY date_commentaire DESC LIMIT 10;

-- ===== 10 REQUÊTES MOYENNES =====
-- 11. Projets avec leur chef de projet
SELECT p.titre, u.nom, u.prenom FROM projet p JOIN utilisateur u ON p.id_chef_projet = u.id_utilisateur;
-- 12. Tâches avec leur activité
SELECT t.titre, a.titre AS activite FROM tache t JOIN activite a ON t.id_activite = a.id_activite;
-- 13. Nombre de tâches par statut
SELECT statut, COUNT(*) AS nb FROM tache GROUP BY statut;
-- 14. Nombre de projets par statut
SELECT statut, COUNT(*) AS nb FROM projet GROUP BY statut;
-- 15. Participants d'un projet
SELECT u.nom, u.prenom FROM participer pa JOIN utilisateur u ON pa.id_utilisateur = u.id_utilisateur WHERE pa.id_projet = 1;
-- 16. Tâches assignées à un utilisateur
SELECT t.titre, t.statut FROM assigner a JOIN tache t ON a.id_tache = t.id_tache WHERE a.id_utilisateur = 1;
-- 17. Budget moyen des projets
SELECT AVG(budget) AS budget_moyen FROM projet;
-- 18. Tâches en retard
SELECT titre, date_echeance FROM tache WHERE date_echeance < CURDATE() AND statut <> 'terminee';
-- 19. Nombre de commentaires par tâche
SELECT id_tache, COUNT(*) AS nb FROM commentaire WHERE id_tache IS NOT NULL GROUP BY id_tache;
-- 20. Membres d'une équipe
SELECT u.nom, u.prenom FROM appartenir ap JOIN utilisateur u ON ap.id_utilisateur = u.id_utilisateur WHERE ap.id_equipe = 1;

-- ===== 10 REQUÊTES AVANCÉES =====
-- 21. Avancement moyen par projet
SELECT p.titre, AVG(t.progression) AS avancement FROM projet p JOIN activite a ON a.id_projet = p.id_projet JOIN tache t ON t.id_activite = a.id_activite GROUP BY p.id_projet, p.titre;
-- 22. Utilisateur avec le plus de tâches assignées
SELECT u.nom, u.prenom, COUNT(*) AS nb_taches FROM assigner a JOIN utilisateur u ON a.id_utilisateur = u.id_utilisateur GROUP BY u.id_utilisateur, u.nom, u.prenom ORDER BY nb_taches DESC LIMIT 1;
-- 23. Projets sans aucune tâche terminée
SELECT p.titre FROM projet p WHERE p.id_projet NOT IN (SELECT a.id_projet FROM activite a JOIN tache t ON t.id_activite = a.id_activite WHERE t.statut = 'terminee');
-- 24. Nombre de tâches terminées par utilisateur
SELECT u.nom, COUNT(*) AS terminees FROM assigner a JOIN utilisateur u ON a.id_utilisateur = u.id_utilisateur JOIN tache t ON a.id_tache = t.id_tache WHERE t.statut = 'terminee' GROUP BY u.id_utilisateur, u.nom;
-- 25. Projets avec plus de 5 participants
SELECT p.titre, COUNT(*) AS nb FROM participer pa JOIN projet p ON pa.id_projet = p.id_projet GROUP BY p.id_projet, p.titre HAVING COUNT(*) > 5;
-- 26. Tâches urgentes non assignées
SELECT t.titre FROM tache t LEFT JOIN assigner a ON a.id_tache = t.id_tache WHERE t.priorite = 'urgente' AND a.id_utilisateur IS NULL;
-- 27. Chef de projet gérant le plus gros budget total
SELECT u.nom, SUM(p.budget) AS total FROM projet p JOIN utilisateur u ON p.id_chef_projet = u.id_utilisateur GROUP BY u.id_utilisateur, u.nom ORDER BY total DESC LIMIT 1;
-- 28. Documents déposés par projet
SELECT p.titre, COUNT(d.id_document) AS nb_docs FROM projet p LEFT JOIN document d ON d.id_projet = p.id_projet GROUP BY p.id_projet, p.titre;
-- 29. Utilisateurs n'ayant jamais commenté
SELECT u.nom, u.prenom FROM utilisateur u LEFT JOIN commentaire c ON c.id_utilisateur = u.id_utilisateur WHERE c.id_commentaire IS NULL;
-- 30. Taux de tâches terminées par projet
SELECT p.titre, COUNT(t.id_tache) AS total, SUM(t.statut
