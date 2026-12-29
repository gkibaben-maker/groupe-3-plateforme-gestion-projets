-- MPD - Plateforme de gestion des projets
-- SGBD : MySQL

CREATE DATABASE IF NOT EXISTS gestion_projets;
USE gestion_projets;

CREATE TABLE utilisateur (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('admin','chef_projet','membre','client') NOT NULL DEFAULT 'membre',
    date_inscription DATE NOT NULL
);

CREATE TABLE equipe (
    id_equipe INT AUTO_INCREMENT PRIMARY KEY,
    nom_equipe VARCHAR(100) NOT NULL,
    description TEXT
);

CREATE TABLE appartenir (
    id_utilisateur INT NOT NULL,
    id_equipe INT NOT NULL,
    PRIMARY KEY (id_utilisateur, id_equipe),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_equipe) REFERENCES equipe(id_equipe)
);

CREATE TABLE projet (
    id_projet INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    date_debut DATE NOT NULL,
    date_fin_prevue DATE NOT NULL,
    date_fin_reelle DATE,
    statut ENUM('en_cours','termine','en_pause','annule') NOT NULL DEFAULT 'en_cours',
    budget DECIMAL(12,2),
    id_chef_projet INT NOT NULL,
    FOREIGN KEY (id_chef_projet) REFERENCES utilisateur(id_utilisateur),
    CHECK (date_fin_prevue >= date_debut)
);

CREATE TABLE participer (
    id_utilisateur INT NOT NULL,
    id_projet INT NOT NULL,
    role_dans_projet VARCHAR(50),
    PRIMARY KEY (id_utilisateur, id_projet),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_projet) REFERENCES projet(id_projet)
);

CREATE TABLE activite (
    id_activite INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    date_debut DATE,
    date_fin DATE,
    id_projet INT NOT NULL,
    FOREIGN KEY (id_projet) REFERENCES projet(id_projet)
);

CREATE TABLE tache (
    id_tache INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    priorite ENUM('basse','moyenne','haute','urgente') DEFAULT 'moyenne',
    statut ENUM('a_faire','en_cours','en_revue','terminee') DEFAULT 'a_faire',
    date_creation DATE NOT NULL,
    date_echeance DATE,
    progression INT DEFAULT 0 CHECK (progression BETWEEN 0 AND 100),
    id_activite INT NOT NULL,
    FOREIGN KEY (id_activite) REFERENCES activite(id_activite)
);

CREATE TABLE assigner (
    id_utilisateur INT NOT NULL,
    id_tache INT NOT NULL,
    date_assignation DATE,
    PRIMARY KEY (id_utilisateur, id_tache),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_tache) REFERENCES tache(id_tache)
);

CREATE TABLE commentaire (
    id_commentaire INT AUTO_INCREMENT PRIMARY KEY,
    contenu TEXT NOT NULL,
    date_commentaire DATETIME NOT NULL,
    id_utilisateur INT NOT NULL,
    id_tache INT,
    id_projet INT,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_tache) REFERENCES tache(id_tache),
    FOREIGN KEY (id_projet) REFERENCES projet(id_projet)
);

CREATE TABLE document (
    id_document INT AUTO_INCREMENT PRIMARY KEY,
    nom_fichier VARCHAR(255) NOT NULL,
    type_fichier VARCHAR(50),
    chemin VARCHAR(500) NOT NULL,
    taille INT,
    date_depot DATETIME NOT NULL,
    id_utilisateur INT NOT NULL,
    id_tache INT,
    id_projet INT,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_tache) REFERENCES tache(id_tache),
    FOREIGN KEY (id_projet) REFERENCES projet(id_projet)
);
