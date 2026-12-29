-- Données de test - Groupe 3
INSERT INTO role VALUES (1,'Administrateur'),(2,'Chef de projet'),(3,'Membre');
INSERT INTO utilisateur VALUES
(1,'Kindi','BATEIN Gloria','gloria@exemple.com','motdepasse',2),
(2,'Ndala','William','william@exemple.com','motdepasse',3),
(3,'Joseph','MUSENGA','joseph@exemple.com','motdepasse',3);
INSERT INTO equipe VALUES (1,'Groupe 3','Equipe du projet');
INSERT INTO appartient VALUES (1,1),(2,1),(3,1);
INSERT INTO projet VALUES
(1,'Site web e-commerce','Boutique en ligne','2026-07-01','2026-08-30',5000000,'En cours',1),
(2,'Application mobile','App de gestion','2026-07-15','2026-09-15',3000000,'En cours',3),
(3,'Refonte intranet','Nouvel intranet','2026-05-01','2026-06-30',2000000,'Termine',1);
INSERT INTO participe VALUES (1,1,'Chef'),(2,1,'Developpeur'),(3,1,'Designer'),(1,2,'Membre'),(2,2,'Developpeur'),(3,2,'Chef');
INSERT INTO activite VALUES (1,'Analyse','Etude du besoin','Terminee',1),(2,'Conception','MCD et maquettes','En cours',1),(3,'Developpement','Codage','A faire',1);
INSERT INTO tache VALUES
(1,'Creer la page de connexion','Formulaire email','Haute','En cours','2026-08-20',60,2),
(2,'Dessiner le MCD','Schema conceptuel','Haute','Terminee','2026-07-20',100,2),
(3,'Ecrire les requetes SQL','30 requetes','Moyenne','A faire','2026-08-25',0,3),
(4,'Tester la base','Jeux de donnees','Basse','En revue','2026-08-28',80,3);
INSERT INTO assigne VALUES (1,1),(1,2),(2,3),(3,4);
INSERT INTO document VALUES (1,'cahier-des-charges.pdf','PDF',2400,'2026-07-10','documents/cahier.pdf',1),(2,'budget.xlsx','Excel',120,'2026-07-12','documents/budget.xlsx',1);
INSERT INTO commentaire VALUES (1,'Pense a la validation email','2026-07-15',2,1),(2,'Je teste demain','2026-07-16',3,1);
