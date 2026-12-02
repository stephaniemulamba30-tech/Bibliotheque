-- migration6.sql — provenance des couvertures de livres
USE bibliotheque;

ALTER TABLE livres
 ADD COLUMN cover_source VARCHAR(32) NULL AFTER couverture_url;
