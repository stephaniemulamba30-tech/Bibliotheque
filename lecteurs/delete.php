<?php // lecteurs/delete.php
require_once dirname(__DIR__).'/includes/functions.php';require_auth();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Méthode non autorisée.');}
verify_csrf();$id=(int)($_POST['id']??0);[$scope,$params]=reader_scope('r');
$find=$pdo->prepare("SELECT r.photo FROM lecteurs r WHERE r.id=? $scope");$find->execute(array_merge([$id],$params));$reader=$find->fetch();
if(!$reader){http_response_code(404);exit('Lecteur introuvable ou accès refusé.');}
$delete=$pdo->prepare('DELETE FROM lecteurs WHERE id=?');$delete->execute([$id]);delete_image($reader['photo']);
flash('Lecteur et réservations supprimés.');go('/lecteurs/index.php');
