-- migration4.sql — migration additive du catalogue Project Gutenberg
USE bibliotheque;

ALTER TABLE livres
 ADD COLUMN annee_naissance_auteur SMALLINT NULL AFTER auteur,
 ADD COLUMN gutenberg_id INT NULL,
 ADD COLUMN source VARCHAR(20) NOT NULL DEFAULT 'manuel',
 ADD COLUMN langue VARCHAR(10) NULL,
 ADD COLUMN texte_url VARCHAR(255) NULL,
 ADD UNIQUE KEY livres_gutenberg_id_unique (gutenberg_id);

CREATE TABLE IF NOT EXISTS lectures (
 utilisateur_id INT UNSIGNED NOT NULL,
 livre_id INT UNSIGNED NOT NULL,
 page INT UNSIGNED NOT NULL DEFAULT 1,
 mis_a_jour TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (utilisateur_id,livre_id),
 CONSTRAINT lectures_utilisateur_fk FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
 CONSTRAINT lectures_livre_fk FOREIGN KEY (livre_id) REFERENCES livres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET @migration4_add_mis_a_jour = (
 SELECT COUNT(*) = 0 FROM information_schema.columns
 WHERE table_schema = DATABASE() AND table_name = 'lectures' AND column_name = 'mis_a_jour'
);
SET @migration4_sql = IF(
 @migration4_add_mis_a_jour,
 'ALTER TABLE lectures ADD COLUMN mis_a_jour TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
 'SELECT 1'
);
PREPARE migration4_statement FROM @migration4_sql;
EXECUTE migration4_statement;
DEALLOCATE PREPARE migration4_statement;
