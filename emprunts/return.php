<?php // emprunts/return.php
require_once dirname(__DIR__).'/includes/functions.php';require_auth();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Méthode non autorisée.');}
verify_csrf();$id=(int)($_POST['id']??0);
$scope=is_admin()?'':" AND ((l.source<>'gutenberg' AND l.user_id=?) OR (l.source='gutenberg' AND r.user_id=?))";
$params=is_admin()?[]:[current_user_id(),current_user_id()];
try{
 $pdo->beginTransaction();$find=$pdo->prepare("SELECT e.date_retour_prevue FROM emprunts e JOIN livres l ON l.id=e.livre_id LEFT JOIN lecteurs r ON r.id=e.lecteur_id WHERE e.id=? AND e.statut<>'rendu' $scope FOR UPDATE");
 $find->execute(array_merge([$id],$params));$due=$find->fetchColumn();
 if(!$due)throw new RuntimeException('Emprunt introuvable, déjà rendu ou accès refusé.');
 $update=$pdo->prepare("UPDATE emprunts SET statut='rendu',date_retour=CURRENT_DATE WHERE id=?");$update->execute([$id]);
 $delay=$pdo->prepare('SELECT GREATEST(DATEDIFF(CURRENT_DATE,?),0)');$delay->execute([$due]);$days=(int)$delay->fetchColumn();
 if($days>0){$fine=$pdo->prepare("INSERT INTO amendes (emprunt_id,jours_retard,montant,statut) VALUES (?,?,?,'non_payee') ON DUPLICATE KEY UPDATE jours_retard=VALUES(jours_retard),montant=VALUES(montant)");$fine->execute([$id,$days,$days*0.50]);}
 $pdo->commit();flash($days?'Retour enregistré. Amende calculée : '.number_format($days*0.50,2,',',' ').' € ('.$days.' jour(s)).':'Le retour du livre a été enregistré.');
}catch(RuntimeException $exception){if($pdo->inTransaction())$pdo->rollBack();http_response_code(404);exit(e($exception->getMessage()));}
catch(PDOException $exception){if($pdo->inTransaction())$pdo->rollBack();http_response_code(500);exit('Calcul ou enregistrement de l’amende impossible.');}
go('/emprunts/index.php');
