-- migration3.sql — à exécuter une seule fois après les migrations précédentes
USE bibliotheque;

ALTER TABLE livres ADD COLUMN fichier_pdf VARCHAR(255) NULL AFTER lien_lecture;

CREATE TABLE IF NOT EXISTS lectures (
 utilisateur_id INT UNSIGNED NOT NULL,
 livre_id INT UNSIGNED NOT NULL,
 page INT UNSIGNED NOT NULL DEFAULT 1,
 PRIMARY KEY (utilisateur_id,livre_id),
 CONSTRAINT lectures_utilisateur_fk FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
 CONSTRAINT lectures_livre_fk FOREIGN KEY (livre_id) REFERENCES livres(id) ON DELETE CASCADE
) ENGINE=InnoDB;
