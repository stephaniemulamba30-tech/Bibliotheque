-- database.sql
CREATE DATABASE IF NOT EXISTS bibliotheque CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bibliotheque;

CREATE TABLE IF NOT EXISTS utilisateurs (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nom VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 mot_de_passe VARCHAR(255) NOT NULL,
 role ENUM('admin','bibliothecaire') NOT NULL DEFAULT 'bibliothecaire',
 photo VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nom VARCHAR(100) NOT NULL UNIQUE,
 couleur CHAR(7) NOT NULL DEFAULT '#7c3aed',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lecteurs (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 nom VARCHAR(160) NOT NULL,
 email VARCHAR(190) NOT NULL,
 telephone VARCHAR(40) NULL,
 photo VARCHAR(255) NULL,
 numero_carte VARCHAR(40) NOT NULL,
 actif TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY lecteur_carte_par_proprietaire (user_id,numero_carte),
 UNIQUE KEY lecteur_email_par_proprietaire (user_id,email),
 CONSTRAINT lecteurs_user_fk FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS livres (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 titre VARCHAR(200) NOT NULL,
 auteur VARCHAR(160) NOT NULL,
 annee_naissance_auteur SMALLINT NULL,
 isbn VARCHAR(30) NULL,
 categorie VARCHAR(100) NOT NULL,
 annee SMALLINT UNSIGNED NULL,
 exemplaires SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 couverture VARCHAR(255) NULL,
 couverture_url VARCHAR(500) NULL,
 cover_source VARCHAR(32) NULL,
 lien_lecture VARCHAR(500) NULL,
 fichier_pdf VARCHAR(255) NULL,
 gutenberg_id INT NULL,
 source VARCHAR(20) NOT NULL DEFAULT 'manuel',
 langue VARCHAR(10) NULL,
 texte_url VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_isbn (isbn),
 UNIQUE KEY livres_gutenberg_id_unique (gutenberg_id),
 CONSTRAINT livres_user_fk FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lectures (
 utilisateur_id INT UNSIGNED NOT NULL,
 livre_id INT UNSIGNED NOT NULL,
 page INT UNSIGNED NOT NULL DEFAULT 1,
 mis_a_jour TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (utilisateur_id,livre_id),
 CONSTRAINT lectures_utilisateur_fk FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
 CONSTRAINT lectures_livre_fk FOREIGN KEY (livre_id) REFERENCES livres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS emprunts (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 livre_id INT UNSIGNED NOT NULL,
 emprunteur VARCHAR(160) NOT NULL,
 date_emprunt DATE NOT NULL,
 date_retour_prevue DATE NOT NULL,
 date_retour DATE NULL,
 statut ENUM('en_cours','rendu','en_retard') NOT NULL DEFAULT 'en_cours',
 lecteur_id INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX emprunts_statut_date (statut,date_retour_prevue),
 INDEX emprunts_lecteur_idx (lecteur_id),
 CONSTRAINT emprunts_livre_fk FOREIGN KEY (livre_id) REFERENCES livres(id) ON DELETE CASCADE,
 CONSTRAINT emprunts_lecteur_fk FOREIGN KEY (lecteur_id) REFERENCES lecteurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 livre_id INT UNSIGNED NOT NULL,
 lecteur_id INT UNSIGNED NOT NULL,
 cree_par INT UNSIGNED NOT NULL,
 statut ENUM('en_attente','servie','annulee') NOT NULL DEFAULT 'en_attente',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX reservations_file (livre_id,statut,created_at),
 CONSTRAINT reservations_livre_fk FOREIGN KEY (livre_id) REFERENCES livres(id) ON DELETE CASCADE,
 CONSTRAINT reservations_lecteur_fk FOREIGN KEY (lecteur_id) REFERENCES lecteurs(id) ON DELETE CASCADE,
 CONSTRAINT reservations_user_fk FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS amendes (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 emprunt_id INT UNSIGNED NOT NULL UNIQUE,
 jours_retard INT UNSIGNED NOT NULL,
 montant DECIMAL(8,2) NOT NULL,
 statut ENUM('non_payee','payee') NOT NULL DEFAULT 'non_payee',
 payee_le DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX amendes_statut (statut),
 CONSTRAINT amendes_emprunt_fk FOREIGN KEY (emprunt_id) REFERENCES emprunts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Comptes de démonstration : mot de passe commun « password ».
INSERT IGNORE INTO utilisateurs (id,nom,email,mot_de_passe,role) VALUES
(1,'Administrateur','admin@bibliotheque.test','$2y$10$GIVlPYKVrysbQQc4wKVAwu3WLkDTXrOUJUf3cxbzxSFG97bx8SlMq','admin'),
(2,'Sophie Martin','sophie@bibliotheque.test','$2y$10$GIVlPYKVrysbQQc4wKVAwu3WLkDTXrOUJUf3cxbzxSFG97bx8SlMq','bibliothecaire');
INSERT IGNORE INTO lecteurs (id,user_id,nom,email,numero_carte) VALUES
(1,2,'Camille Bernard','camille@exemple.fr','LECT-0001'),
(2,2,'Thomas Leroy','thomas@exemple.fr','LECT-0002'),
(3,2,'Lina Moreau','lina@exemple.fr','LECT-0003');
INSERT IGNORE INTO livres (id,user_id,titre,auteur,isbn,categorie,annee,exemplaires) VALUES
(1,2,'Le Petit Prince','Antoine de Saint-Exupéry','9782070612758','Roman',1943,4),
(2,2,'L’Étranger','Albert Camus','9782070360024','Littérature',1942,3),
(3,2,'Les Misérables','Victor Hugo','9782253096344','Classique',1862,2);
INSERT IGNORE INTO categories (nom,couleur) VALUES
('Roman','#7c3aed'),('Littérature','#ec4899'),('Classique','#06b6d4');
INSERT IGNORE INTO emprunts (id,livre_id,emprunteur,date_emprunt,date_retour_prevue,statut,lecteur_id) VALUES
(1,1,'Camille Bernard',CURRENT_DATE - INTERVAL 3 DAY,CURRENT_DATE + INTERVAL 7 DAY,'en_cours',1),
(2,2,'Thomas Leroy',CURRENT_DATE - INTERVAL 15 DAY,CURRENT_DATE - INTERVAL 2 DAY,'en_retard',2),
(3,3,'Lina Moreau',CURRENT_DATE - INTERVAL 5 DAY,CURRENT_DATE + INTERVAL 5 DAY,'en_cours',3);
