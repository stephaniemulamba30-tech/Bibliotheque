<?php // emprunts/export.php
require_once dirname(__DIR__).'/includes/functions.php';require_auth();
refresh_overdue($pdo);refresh_fines($pdo);
$where=is_admin()?'':" AND ((l.source<>'gutenberg' AND l.user_id=?) OR (l.source='gutenberg' AND r.user_id=?))";$params=is_admin()?[]:[current_user_id(),current_user_id()];
$stmt=$pdo->prepare("SELECT l.titre,COALESCE(r.nom,e.emprunteur),e.date_emprunt,e.date_retour_prevue,e.date_retour,e.statut,a.jours_retard,a.montant,a.statut FROM emprunts e JOIN livres l ON l.id=e.livre_id LEFT JOIN lecteurs r ON r.id=e.lecteur_id LEFT JOIN amendes a ON a.emprunt_id=e.id WHERE 1=1 $where ORDER BY e.date_emprunt DESC");
$stmt->execute($params);header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="emprunts.csv"');
echo "\xEF\xBB\xBF";$out=fopen('php://output','w');fputcsv($out,['Livre','Lecteur','Date emprunt','Retour prévu','Retour effectué','Statut','Jours de retard','Montant amende','Statut amende'],';');
while($row=$stmt->fetch(PDO::FETCH_NUM))fputcsv($out,array_map('csv_cell',$row),';');fclose($out);
