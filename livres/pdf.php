<?php // livres/pdf.php
require_once dirname(__DIR__).'/includes/functions.php';
require_once dirname(__DIR__).'/includes/reading.php';
require_auth();
$idValue=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);$id=$idValue===false?0:(int)$idValue;
[$scope,$params]=book_scope();$query=$pdo->prepare("SELECT l.fichier_pdf FROM livres l WHERE l.id=? $scope");$query->execute(array_merge([$id],$params));$relative=$query->fetchColumn();
$path=readable_pdf_path(is_string($relative)?$relative:null);
if(!$path){http_response_code(404);exit('PDF introuvable ou accès refusé.');}
session_write_close();while(ob_get_level()>0)ob_end_clean();
header('Content-Type: application/pdf');header('Content-Disposition: inline; filename="livre-'.$id.'.pdf"');
header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');header('Content-Length: '.filesize($path));
readfile($path);
