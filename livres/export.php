<?php // livres/export.php
require_once dirname(__DIR__).'/includes/functions.php';require_auth();
refresh_overdue($pdo);refresh_fines($pdo);
[$scope,$params]=book_scope();
$stmt=$pdo->prepare("SELECT l.titre,l.auteur,l.isbn,l.categorie,l.annee,l.exemplaires,u.nom bibliothecaire FROM livres l JOIN utilisateurs u ON u.id=l.user_id WHERE 1=1 $scope ORDER BY l.titre");
$stmt->execute($params);header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="livres.csv"');
echo "\xEF\xBB\xBF";$out=fopen('php://output','w');fputcsv($out,['Titre','Auteur','ISBN','Catégorie','Année','Exemplaires','Bibliothécaire'],';');
while($row=$stmt->fetch(PDO::FETCH_NUM))fputcsv($out,array_map('csv_cell',$row),';');fclose($out);
