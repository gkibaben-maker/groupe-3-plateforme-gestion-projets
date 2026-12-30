-- Groupe 3 - Plateforme de gestion des projets, tâches et activités
-- Données de test, à importer après mpd.sql et avant triggers.sql
-- SGBD : MySQL 8.0+ ou MariaDB 10.4+ (XAMPP, phpMyAdmin)
-- Ordre d'import : 1) sql/mpd.sql  2) sql/donnees/test.sql  3) sql/triggers.sql  4) sql/requetes.sql

SET NAMES utf8mb4;
USE groupe3_gestion_projets;

-- DONNÉES D'ESSAI (personnes 1 à 8 fictives, 9 à 11 : le groupe)
-- Les dates sont calculées par rapport à la date du jour : il y a donc
-- toujours des tâches en retard et des échéances proches à montrer.

INSERT INTO utilisateur (id_utilisateur, nom, prenom, email, telephone, role, date_inscription) VALUES
(1, 'Diop',   'Awa',      'awa.diop@example.org',      '+221 77 000 00 01', 'Admin',          NOW() - INTERVAL 300 DAY),
(2, 'Ndiaye', 'Moussa',   'moussa.ndiaye@example.org', '+221 77 000 00 02', 'Chef de projet', NOW() - INTERVAL 280 DAY),
(3, 'Fall',   'Fatou',    'fatou.fall@example.org',    '+221 77 000 00 03', 'Chef de projet', NOW() - INTERVAL 260 DAY),
(4, 'Sow',    'Ibrahima', 'ibrahima.sow@example.org',  '+221 77 000 00 04', 'Membre',         NOW() - INTERVAL 220 DAY),
(5, 'Ba',     'Mariama',  'mariama.ba@example.org',    '+221 77 000 00 05', 'Membre',         NOW() - INTERVAL 200 DAY),
(6, 'Gueye',  'Cheikh',   'cheikh.gueye@example.org',  '+221 77 000 00 06', 'Membre',         NOW() - INTERVAL 150 DAY),
(7, 'Sarr',   'Aminata',  'aminata.sarr@example.org',  NULL,                'Membre',         NOW() - INTERVAL 90 DAY),
(8, 'Kane',   'Ousmane',  'ousmane.kane@example.org',  '+221 77 000 00 08', 'Membre',         NOW() - INTERVAL 15 DAY);

INSERT INTO equipe (id_equipe, nom, description, date_creation, id_createur) VALUES
(1, 'Santé numérique',        'Projets de santé publique',         NOW() - INTERVAL 270 DAY, 2),
(2, 'Éducation pour tous',    'Projets éducatifs avec les ONG',    NOW() - INTERVAL 250 DAY, 3),
(3, 'Environnement et climat','Projets environnementaux',          NOW() - INTERVAL 180 DAY, 1);

INSERT INTO appartenir (id_equipe, id_utilisateur, date_adhesion) VALUES
(1, 2, NOW() - INTERVAL 270 DAY), (1, 4, NOW() - INTERVAL 215 DAY),
(1, 5, NOW() - INTERVAL 195 DAY), (1, 6, NOW() - INTERVAL 145 DAY),
(2, 3, NOW() - INTERVAL 250 DAY), (2, 5, NOW() - INTERVAL 190 DAY),
(2, 7, NOW() - INTERVAL 85 DAY),
(3, 1, NOW() - INTERVAL 180 DAY), (3, 3, NOW() - INTERVAL 175 DAY),
(3, 4, NOW() - INTERVAL 170 DAY);

INSERT INTO projet (id_projet, titre, description, budget, date_debut, date_fin_prevue, statut, priorite, id_equipe) VALUES
(1, 'Carnet de santé électronique', 'Dossier patient partagé entre les hôpitaux', 45000000, CURDATE() - INTERVAL 120 DAY, CURDATE() + INTERVAL 60 DAY,  'En cours',         'Haute',   1),
(2, 'Campagne de vaccination',      'Suivi des campagnes par région',             18000000, CURDATE() - INTERVAL 200 DAY, CURDATE() - INTERVAL 20 DAY,  'Terminé',          'Haute',   1),
(3, 'Bibliothèques rurales',        'Équipement de 50 écoles rurales',            25000000, CURDATE() - INTERVAL 90 DAY,  CURDATE() - INTERVAL 5 DAY,   'En cours',         'Moyenne', 2),
(4, 'Formation des enseignants',    'Formation aux outils numériques',            12000000, CURDATE() + INTERVAL 15 DAY,  CURDATE() + INTERVAL 150 DAY, 'En planification', 'Moyenne', 2),
(5, 'Reboisement du littoral',      'Plantation de 100 000 arbres',               30000000, CURDATE() - INTERVAL 100 DAY, CURDATE() + INTERVAL 200 DAY, 'En pause',         'Basse',   3);

INSERT INTO participer (id_projet, id_utilisateur, role_dans_projet, date_affectation) VALUES
(1, 2, 'Chef',   NOW() - INTERVAL 120 DAY), (1, 4, 'Membre', NOW() - INTERVAL 118 DAY),
(1, 5, 'Membre', NOW() - INTERVAL 118 DAY), (1, 6, 'Membre', NOW() - INTERVAL 110 DAY),
(2, 2, 'Chef',   NOW() - INTERVAL 200 DAY), (2, 4, 'Membre', NOW() - INTERVAL 198 DAY),
(2, 5, 'Membre', NOW() - INTERVAL 190 DAY),
(3, 3, 'Chef',   NOW() - INTERVAL 90 DAY),  (3, 5, 'Membre', NOW() - INTERVAL 88 DAY),
(3, 7, 'Membre', NOW() - INTERVAL 80 DAY),
(4, 3, 'Chef',   NOW() - INTERVAL 10 DAY),  (4, 7, 'Membre', NOW() - INTERVAL 9 DAY),
(5, 1, 'Chef',   NOW() - INTERVAL 100 DAY), (5, 3, 'Chef',   NOW() - INTERVAL 100 DAY),
(5, 4, 'Membre', NOW() - INTERVAL 95 DAY);

INSERT INTO tache (id_tache, titre, description, date_debut_prevue, date_fin_prevue, avancement, statut, priorite, id_projet) VALUES
(1,  'Recueil des besoins',         'Entretiens avec les hôpitaux', CURDATE() - INTERVAL 120 DAY, CURDATE() - INTERVAL 95 DAY,  100, 'Terminé',  'Haute',   1),
(2,  'Modélisation de la base',     'MCD, MLD et MPD',              CURDATE() - INTERVAL 94 DAY,  CURDATE() - INTERVAL 60 DAY,  100, 'Terminé',  'Haute',   1),
(3,  'Développement du module patient', NULL,                       CURDATE() - INTERVAL 59 DAY,  CURDATE() - INTERVAL 8 DAY,   70,  'En cours', 'Haute',   1),
(4,  'Tests de sécurité',           'Contrôle des accès',           CURDATE() - INTERVAL 10 DAY,  CURDATE() + INTERVAL 5 DAY,   20,  'Bloqué',   'Haute',   1),
(5,  'Guide utilisateur',           NULL,                           CURDATE() + INTERVAL 10 DAY,  CURDATE() + INTERVAL 40 DAY,  0,   'À faire',  'Basse',   1),
(6,  'Planification des régions',   NULL,                           CURDATE() - INTERVAL 200 DAY, CURDATE() - INTERVAL 170 DAY, 100, 'Terminé',  'Moyenne', 2),
(7,  'Rapport final de campagne',   NULL,                           CURDATE() - INTERVAL 50 DAY,  CURDATE() - INTERVAL 20 DAY,  100, 'Terminé',  'Haute',   2),
(8,  'Choix des écoles',            NULL,                           CURDATE() - INTERVAL 90 DAY,  CURDATE() - INTERVAL 60 DAY,  100, 'Terminé',  'Haute',   3),
(9,  'Achat des livres',            'Appel d''offres et commande',  CURDATE() - INTERVAL 59 DAY,  CURDATE() - INTERVAL 15 DAY,  60,  'En cours', 'Haute',   3),
(10, 'Livraison dans les écoles',   NULL,                           CURDATE() - INTERVAL 14 DAY,  CURDATE() - INTERVAL 5 DAY,   0,   'À faire',  'Moyenne', 3),
(11, 'Programme de formation',      NULL,                           CURDATE() + INTERVAL 15 DAY,  CURDATE() + INTERVAL 45 DAY,  0,   'À faire',  'Moyenne', 4),
(12, 'Recherche de formateurs',     NULL,                           CURDATE() + INTERVAL 20 DAY,  CURDATE() + INTERVAL 60 DAY,  0,   'À faire',  'Basse',   4),
(13, 'Étude des sols',              NULL,                           CURDATE() - INTERVAL 100 DAY, CURDATE() - INTERVAL 50 DAY,  100, 'Terminé',  'Moyenne', 5),
(14, 'Commande des plants',         'En attente du financement',    CURDATE() - INTERVAL 45 DAY,  CURDATE() + INTERVAL 30 DAY,  10,  'Bloqué',   'Basse',   5);

-- Les tâches 5, 10 et 12 restent sans personne : c'est le backlog
INSERT INTO assigner (id_tache, id_utilisateur, date_assignation) VALUES
(1, 2, NOW() - INTERVAL 118 DAY), (1, 4, NOW() - INTERVAL 118 DAY),
(2, 4, NOW() - INTERVAL 94 DAY),  (3, 4, NOW() - INTERVAL 59 DAY),
(3, 5, NOW() - INTERVAL 59 DAY),  (3, 6, NOW() - INTERVAL 40 DAY),
(4, 6, NOW() - INTERVAL 10 DAY),  (6, 2, NOW() - INTERVAL 198 DAY),
(6, 5, NOW() - INTERVAL 190 DAY), (7, 4, NOW() - INTERVAL 50 DAY),
(8, 3, NOW() - INTERVAL 88 DAY),  (9, 5, NOW() - INTERVAL 59 DAY),
(9, 7, NOW() - INTERVAL 55 DAY),  (11, 7, NOW() - INTERVAL 5 DAY),
(13, 4, NOW() - INTERVAL 95 DAY), (14, 1, NOW() - INTERVAL 45 DAY);

INSERT INTO activite (type, contenu, date_heure, id_tache, id_utilisateur) VALUES
('Commentaire',           'Les entretiens sont terminés.',               NOW() - INTERVAL 97 DAY,  1, 2),
('Mise à jour du statut', 'Statut : En cours -> Terminé',                NOW() - INTERVAL 95 DAY,  1, 4),
('Ajout de document',     'Document ajouté : mcd_sante.pdf',             NOW() - INTERVAL 70 DAY,  2, 4),
('Mise à jour du statut', 'Statut : En cours -> Terminé',                NOW() - INTERVAL 58 DAY,  2, 4),
('Réassignation',         'Cheikh Gueye rejoint la tâche.',              NOW() - INTERVAL 40 DAY,  3, 2),
('Commentaire',           'Le formulaire patient fonctionne.',           NOW() - INTERVAL 12 DAY,  3, 5),
('Commentaire',           'Il reste la recherche par numéro de dossier.',NOW() - INTERVAL 3 DAY,   3, 4),
('Mise à jour du statut', 'Statut : En cours -> Bloqué',                 NOW() - INTERVAL 2 DAY,   4, 6),
('Commentaire',           'Bloqué : le serveur de test est indisponible.',NOW() - INTERVAL 2 DAY,  4, 6),
('Mise à jour du statut', 'Statut : En cours -> Terminé',                NOW() - INTERVAL 21 DAY,  7, 4),
('Commentaire',           'Liste des 50 écoles validée.',                NOW() - INTERVAL 62 DAY,  8, 3),
('Commentaire',           'Deux fournisseurs ont répondu.',              NOW() - INTERVAL 20 DAY,  9, 7),
('Commentaire',           'La commande part cette semaine.',             NOW() - INTERVAL 4 DAY,   9, 5),
('Mise à jour du statut', 'Statut : En cours -> Bloqué',                 NOW() - INTERVAL 30 DAY, 14, 1);

INSERT INTO document (nom_fichier, type, taille_ko, date_upload, id_utilisateur, id_projet, id_tache) VALUES
('cahier_des_charges.pdf',  'PDF',   850,  NOW() - INTERVAL 115 DAY, 2, 1, NULL),
('mcd_sante.pdf',           'PDF',   420,  NOW() - INTERVAL 70 DAY,  4, NULL, 2),
('rapport_vaccination.docx','Word',  1300, NOW() - INTERVAL 21 DAY,  4, NULL, 7),
('liste_ecoles.xlsx',       'Excel', 95,   NOW() - INTERVAL 62 DAY,  3, NULL, 8),
('budget_bibliotheques.xlsx','Excel',130,  NOW() - INTERVAL 85 DAY,  3, 3, NULL),
('carte_littoral.png',      'Image', 5400, NOW() - INTERVAL 96 DAY,  1, 5, NULL);

INSERT INTO notification (message, type, statut, date_heure, id_utilisateur) VALUES
('Nouvelle tâche : Tests de sécurité',                 'Nouvelle tâche',       'Lu',     NOW() - INTERVAL 10 DAY, 6),
('Nouvelle tâche : Programme de formation',            'Nouvelle tâche',       'Non lu', NOW() - INTERVAL 5 DAY,  7),
('Tests de sécurité : En cours -> Bloqué',             'Changement de statut', 'Non lu', NOW() - INTERVAL 2 DAY,  2),
('Nouveau commentaire sur : Achat des livres',         'Nouveau commentaire',  'Non lu', NOW() - INTERVAL 4 DAY,  7),
('Nouveau commentaire sur : Module patient',           'Nouveau commentaire',  'Lu',     NOW() - INTERVAL 3 DAY,  5),
('Nouveau document : rapport_vaccination.docx',        'Nouveau document',     'Lu',     NOW() - INTERVAL 21 DAY, 2);

-- Données du groupe : l'équipe « Groupe 3 », ses projets et ses tâches
INSERT INTO utilisateur (id_utilisateur, nom, prenom, email, telephone, role, date_inscription) VALUES
(9,  'Kindi BATEIN', 'Gloria', 'gloria@exemple.com',  NULL, 'Chef de projet', NOW() - INTERVAL 75 DAY),
(10, 'Ndala',  'William',       'william@exemple.com', NULL, 'Membre',         NOW() - INTERVAL 75 DAY),
(11, 'MUSENGA', 'Joseph',       'joseph@exemple.com',  NULL, 'Chef de projet', NOW() - INTERVAL 75 DAY);

INSERT INTO equipe (id_equipe, nom, description, date_creation, id_createur) VALUES
(4, 'Groupe 3', 'Équipe du projet', NOW() - INTERVAL 74 DAY, 9);

INSERT INTO appartenir (id_equipe, id_utilisateur, date_adhesion) VALUES
(4, 9, NOW() - INTERVAL 74 DAY), (4, 10, NOW() - INTERVAL 74 DAY), (4, 11, NOW() - INTERVAL 74 DAY);

INSERT INTO projet (id_projet, titre, description, budget, date_debut, date_fin_prevue, statut, priorite, id_equipe) VALUES
(6, 'Site web e-commerce', 'Boutique en ligne', 5000000, CURDATE() - INTERVAL 40 DAY, CURDATE() + INTERVAL 20 DAY, 'En cours', 'Haute',   4),
(7, 'Application mobile',  'App de gestion',    3000000, CURDATE() - INTERVAL 25 DAY, CURDATE() + INTERVAL 37 DAY, 'En cours', 'Moyenne', 4),
(8, 'Refonte intranet',    'Nouvel intranet',   2000000, CURDATE() - INTERVAL 70 DAY, CURDATE() - INTERVAL 10 DAY, 'Terminé',  'Basse',   4);

INSERT INTO participer (id_projet, id_utilisateur, role_dans_projet, date_affectation) VALUES
(6, 9, 'Chef',   NOW() - INTERVAL 40 DAY), (6, 10, 'Membre', NOW() - INTERVAL 40 DAY), (6, 11, 'Membre', NOW() - INTERVAL 40 DAY),
(7, 11, 'Chef',  NOW() - INTERVAL 25 DAY), (7, 9, 'Membre',  NOW() - INTERVAL 25 DAY), (7, 10, 'Membre', NOW() - INTERVAL 25 DAY),
(8, 9, 'Chef',   NOW() - INTERVAL 70 DAY);

INSERT INTO tache (id_tache, titre, description, date_debut_prevue, date_fin_prevue, avancement, statut, priorite, id_projet) VALUES
(15, 'Créer la page de connexion', 'Formulaire email',  CURDATE() - INTERVAL 20 DAY, CURDATE() + INTERVAL 10 DAY, 60,  'En cours', 'Haute',   6),
(16, 'Dessiner le MCD',            'Schéma conceptuel', CURDATE() - INTERVAL 38 DAY, CURDATE() - INTERVAL 21 DAY, 100, 'Terminé',  'Haute',   6),
(17, 'Écrire les requêtes SQL',    '30 requêtes',       CURDATE() + INTERVAL 2 DAY,  CURDATE() + INTERVAL 15 DAY, 0,   'À faire',  'Moyenne', 6),
(18, 'Tester la base',             'Jeux de données',   CURDATE() - INTERVAL 5 DAY,  CURDATE() + INTERVAL 18 DAY, 80,  'En cours', 'Basse',   6);

INSERT INTO assigner (id_tache, id_utilisateur, date_assignation) VALUES
(15, 9, NOW() - INTERVAL 20 DAY), (16, 9, NOW() - INTERVAL 38 DAY),
(17, 10, NOW() - INTERVAL 6 DAY), (18, 11, NOW() - INTERVAL 5 DAY);

INSERT INTO activite (type, contenu, date_heure, id_tache, id_utilisateur) VALUES
('Commentaire',           'Pense à la validation email.', NOW() - INTERVAL 6 DAY,  15, 10),
('Mise à jour du statut', 'Statut : En cours -> Terminé', NOW() - INTERVAL 22 DAY, 16, 9),
('Commentaire',           'Je teste demain.',             NOW() - INTERVAL 3 DAY,  18, 11);

INSERT INTO document (nom_fichier, type, taille_ko, date_upload, id_utilisateur, id_projet, id_tache) VALUES
('cahier-des-charges.pdf', 'PDF',   2400, NOW() - INTERVAL 36 DAY, 9, 6, NULL),
('budget.xlsx',            'Excel', 120,  NOW() - INTERVAL 34 DAY, 9, 6, NULL);

INSERT INTO notification (message, type, statut, date_heure, id_utilisateur) VALUES
('Nouvelle tâche : Écrire les requêtes SQL', 'Nouvelle tâche', 'Non lu', NOW() - INTERVAL 6 DAY, 10),
('Nouveau commentaire sur : Créer la page de connexion', 'Nouveau commentaire', 'Non lu', NOW() - INTERVAL 6 DAY, 9);

-- Autres tâches des projets 7 et 8, et historique sur plusieurs mois pour les statistiques
INSERT INTO tache (id_tache, titre, description, date_debut_prevue, date_fin_prevue, avancement, statut, priorite, id_projet) VALUES
(19, 'Maquetter les écrans mobiles', 'Parcours de connexion et liste des tâches', CURDATE() - INTERVAL 25 DAY, CURDATE() - INTERVAL 12 DAY, 100, 'Terminé', 'Haute',   7),
(20, 'Synchronisation hors ligne',   'Garder les saisies sans réseau',            CURDATE() - INTERVAL 11 DAY, CURDATE() + INTERVAL 12 DAY, 35,  'En cours', 'Haute',  7),
(21, 'Notifications sur téléphone',  NULL,                                        CURDATE() - INTERVAL 6 DAY,  CURDATE() + INTERVAL 8 DAY,  15,  'Bloqué',  'Moyenne', 7),
(22, 'Publier la version de test',   'Diffusion à dix utilisateurs',              CURDATE() + INTERVAL 14 DAY, CURDATE() + INTERVAL 32 DAY, 0,   'À faire', 'Moyenne', 7),
(23, 'Audit de l''ancien intranet',  'Pages utiles et pages à supprimer',         CURDATE() - INTERVAL 70 DAY, CURDATE() - INTERVAL 48 DAY, 100, 'Terminé', 'Moyenne', 8),
(24, 'Migration des contenus',       NULL,                                        CURDATE() - INTERVAL 47 DAY, CURDATE() - INTERVAL 10 DAY, 100, 'Terminé', 'Haute',   8);

INSERT INTO participer (id_projet, id_utilisateur, role_dans_projet, date_affectation) VALUES
(8, 10, 'Membre', NOW() - INTERVAL 69 DAY);

INSERT INTO assigner (id_tache, id_utilisateur, date_assignation) VALUES
(19, 11, NOW() - INTERVAL 25 DAY), (20, 11, NOW() - INTERVAL 11 DAY), (20, 10, NOW() - INTERVAL 10 DAY),
(21, 10, NOW() - INTERVAL 6 DAY),  (22, 9, NOW() - INTERVAL 5 DAY),
(23, 9, NOW() - INTERVAL 70 DAY),  (24, 10, NOW() - INTERVAL 47 DAY);

INSERT INTO activite (type, contenu, date_heure, id_tache, id_utilisateur) VALUES
('Mise à jour du statut', 'Statut : À faire -> En cours', NOW() - INTERVAL 117 DAY, 1, 4),
('Commentaire',           'Trois hôpitaux sur cinq ont répondu.', NOW() - INTERVAL 108 DAY, 1, 2),
('Mise à jour du statut', 'Statut : À faire -> En cours', NOW() - INTERVAL 92 DAY,  2, 4),
('Commentaire',           'La table des consultations est à revoir.', NOW() - INTERVAL 78 DAY, 2, 2),
('Mise à jour du statut', 'Statut : À faire -> En cours', NOW() - INTERVAL 57 DAY,  3, 4),
('Commentaire',           'Structure du dossier patient validée.', NOW() - INTERVAL 45 DAY, 3, 6),
('Mise à jour du statut', 'Statut : À faire -> En cours', NOW() - INTERVAL 9 DAY,   4, 6),
('Mise à jour du statut', 'Statut : En cours -> Terminé', NOW() - INTERVAL 172 DAY, 6, 2),
('Mise à jour du statut', 'Statut : À faire -> En cours', NOW() - INTERVAL 48 DAY,  7, 4),
('Mise à jour du statut', 'Statut : En cours -> Terminé', NOW() - INTERVAL 61 DAY,  8, 3),
('Mise à jour du statut', 'Statut : À faire -> En cours', NOW() - INTERVAL 57 DAY,  9, 5),
('Commentaire',           'Appel d''offres publié.', NOW() - INTERVAL 37 DAY, 9, 7),
('Mise à jour du statut', 'Statut : En cours -> Terminé', NOW() - INTERVAL 47 DAY,  13, 4),
('Mise à jour du statut', 'Statut : À faire -> En cours', NOW() - INTERVAL 19 DAY,  15, 9),
('Mise à jour du statut', 'Statut : À faire -> En cours', NOW() - INTERVAL 4 DAY,   18, 11),
('Mise à jour du statut', 'Statut : En cours -> Terminé', NOW() - INTERVAL 13 DAY,  19, 11),
('Commentaire',           'Les maquettes sont validées par le groupe.', NOW() - INTERVAL 13 DAY, 19, 9),
('Mise à jour du statut', 'Statut : À faire -> En cours', NOW() - INTERVAL 10 DAY,  20, 11),
('Commentaire',           'La file d''attente locale fonctionne, il reste les conflits.', NOW() - INTERVAL 1 DAY, 20, 10),
('Mise à jour du statut', 'Statut : À faire -> En cours', NOW() - INTERVAL 5 DAY,   21, 10),
('Mise à jour du statut', 'Statut : En cours -> Bloqué',  NOW() - INTERVAL 2 DAY,   21, 10),
('Commentaire',           'Bloqué : le compte développeur n''est pas encore validé.', NOW() - INTERVAL 2 DAY, 21, 10),
('Mise à jour du statut', 'Statut : En cours -> Terminé', NOW() - INTERVAL 50 DAY,  23, 9),
('Mise à jour du statut', 'Statut : En cours -> Terminé', NOW() - INTERVAL 11 DAY,  24, 10);

-- Mot de passe d'essai commun aux 11 comptes : Projet2026 (haché avec bcrypt)
UPDATE utilisateur SET mot_de_passe = '$2y$10$BbMQS0fiG7VVW1GTa1.ZC.gHMjq/UDmjMiKpUQRdWKUJUNxmbYzRa';

-- Contrôle final : nombre de lignes par table
SELECT 'utilisateur' AS table_creee, COUNT(*) AS lignes FROM utilisateur
UNION ALL SELECT 'equipe', COUNT(*) FROM equipe
UNION ALL SELECT 'appartenir', COUNT(*) FROM appartenir
UNION ALL SELECT 'projet', COUNT(*) FROM projet
UNION ALL SELECT 'participer', COUNT(*) FROM participer
UNION ALL SELECT 'tache', COUNT(*) FROM tache
UNION ALL SELECT 'assigner', COUNT(*) FROM assigner
UNION ALL SELECT 'activite', COUNT(*) FROM activite
UNION ALL SELECT 'document', COUNT(*) FROM document
UNION ALL SELECT 'notification', COUNT(*) FROM notification;
