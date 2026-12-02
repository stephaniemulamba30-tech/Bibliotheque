-- migration5.sql — URL distante de couverture pour le catalogue libre
USE bibliotheque;

ALTER TABLE livres
 ADD COLUMN couverture_url VARCHAR(500) NULL AFTER couverture;
