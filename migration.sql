-- migration.sql — évolution additive, à exécuter une seule fois sur une base existante
USE bibliotheque;

CREATE TABLE IF NOT EXISTS categories (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nom VARCHAR(100) NOT NULL UNIQUE,
 couleur CHAR(7) NOT NULL DEFAULT '#7c3aed',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Reprendre les catégories existantes sans modifier les lignes de livres.
INSERT IGNORE INTO categories (nom)
SELECT DISTINCT categorie FROM livres WHERE categorie IS NOT NULL AND categorie <> '';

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

ALTER TABLE livres ADD COLUMN lien_lecture VARCHAR(500) NULL;
ALTER TABLE emprunts
 ADD COLUMN lecteur_id INT UNSIGNED NULL,
 ADD INDEX emprunts_lecteur_idx (lecteur_id),
 ADD CONSTRAINT emprunts_lecteur_fk FOREIGN KEY (lecteur_id) REFERENCES lecteurs(id) ON DELETE SET NULL;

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
