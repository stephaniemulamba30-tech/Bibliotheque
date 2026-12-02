<?php // includes/header.php
require_once __DIR__ . '/functions.php';
require_auth();
$pageTitle = $pageTitle ?? 'Bibliothèque';
$user = $_SESSION['user'];
$lateSql = "SELECT COUNT(*) FROM emprunts e JOIN livres l ON l.id=e.livre_id LEFT JOIN lecteurs r ON r.id=e.lecteur_id WHERE (e.statut='en_retard' OR (e.statut='en_cours' AND e.date_retour_prevue<CURRENT_DATE))";
if (is_admin()) $lateCount=(int)$pdo->query($lateSql)->fetchColumn();
else{$lateSql.=" AND ((l.source<>'gutenberg' AND l.user_id=?) OR (l.source='gutenberg' AND r.user_id=?))";$lateQuery=$pdo->prepare($lateSql);$lateQuery->execute([current_user_id(),current_user_id()]);$lateCount=(int)$lateQuery->fetchColumn();}
$reservationSql="SELECT COUNT(*) FROM reservations q JOIN livres l ON l.id=q.livre_id WHERE q.statut='en_attente'";
$fineSql="SELECT COUNT(*) FROM amendes a JOIN emprunts e ON e.id=a.emprunt_id JOIN livres l ON l.id=e.livre_id LEFT JOIN lecteurs r ON r.id=e.lecteur_id WHERE a.statut='non_payee'";
if (!is_admin()) {
    $reservationSql.=" AND ((l.source<>'gutenberg' AND l.user_id=?) OR (l.source='gutenberg' AND q.cree_par=?))";
    $fineSql.=" AND ((l.source<>'gutenberg' AND l.user_id=?) OR (l.source='gutenberg' AND r.user_id=?))";
    $reservationQuery=$pdo->prepare($reservationSql);$reservationQuery->execute([current_user_id(),current_user_id()]);
    $fineQuery=$pdo->prepare($fineSql);$fineQuery->execute([current_user_id(),current_user_id()]);
    $reservationCount=(int)$reservationQuery->fetchColumn();$fineCount=(int)$fineQuery->fetchColumn();
} else {
    $reservationCount=(int)$pdo->query($reservationSql)->fetchColumn();
    $fineCount=(int)$pdo->query($fineSql)->fetchColumn();
}
$requestPath=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH)?:'';
$booksActive=str_contains($requestPath,'/livres/');
$catalogueActive=str_ends_with($requestPath,'/livres/index.php');
$freeLibraryActive=str_ends_with($requestPath,'/livres/catalogue-libre.php');
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?><!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> · Bibliothèque</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Sora:wght@500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" media="print" onload="this.media='all'">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" media="print" onload="this.media='all'">
<link href="<?= BASE_URL ?>/assets/css/style.css?v=<?= time() ?>" rel="stylesheet">
<?php if (!empty($loadCharts)): ?><script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><?php endif; ?>
</head><body>
<script>
(function(){
 if(!location.pathname.endsWith('/livres/lire.php'))return;
 const themes=['clair','sombre','sepia'];
 let theme=new URLSearchParams(location.search).get('theme')||'clair';
 try{const saved=localStorage.getItem('bibliotheque-reader-theme');if(themes.includes(saved))theme=saved;}catch(error){}
 function applyReaderTheme(value){if(!themes.includes(value))return;themes.forEach(item=>document.body.classList.remove('reader-theme-'+item));document.body.classList.add('reader-theme-'+value);}
 applyReaderTheme(theme);
 document.addEventListener('click',function(event){const button=event.target.closest('[data-reader-theme]');if(button)applyReaderTheme(button.dataset.readerTheme);});
})();
</script>
<aside class="sidebar"><a class="brand" href="<?= BASE_URL ?>/dashboard/index.php"><span class="brand-icon"><i class="bi bi-book-half"></i></span><span>Bibliothèque<small>ESPACE DE GESTION</small></span></a>
<nav class="side-nav"><span class="nav-caption">MENU PRINCIPAL</span>
<a class="<?= str_contains($requestPath,'/dashboard/')?'active':'' ?>" href="<?= BASE_URL ?>/dashboard/index.php"><i class="bi bi-grid-1x2"></i><span>Vue d’ensemble</span></a>
<div class="nav-group <?= $booksActive?'nav-group-active':'' ?>"><a class="<?= $booksActive?'active':'' ?>" href="<?= BASE_URL ?>/livres/index.php"><i class="bi bi-journals"></i><span>Livres</span><i class="bi bi-chevron-down nav-chevron"></i></a><div class="nav-submenu"><a class="<?= $catalogueActive?'active':'' ?>" href="<?= BASE_URL ?>/livres/index.php"><i class="bi bi-book"></i><span>Catalogue</span></a><a class="<?= $freeLibraryActive?'active':'' ?>" href="<?= BASE_URL ?>/livres/catalogue-libre.php"><i class="bi bi-globe-europe-africa"></i><span>Bibliothèque libre</span></a></div></div>
<a class="<?= str_contains($requestPath,'/categories/')?'active':'' ?>" href="<?= BASE_URL ?>/categories/index.php"><i class="bi bi-tags"></i><span>Catégories</span></a>
<a class="<?= str_contains($requestPath,'/lecteurs/')?'active':'' ?>" href="<?= BASE_URL ?>/lecteurs/index.php"><i class="bi bi-person-vcard"></i><span>Lecteurs</span></a>
<a class="<?= str_contains($requestPath,'/emprunts/')?'active':'' ?>" href="<?= BASE_URL ?>/emprunts/index.php"><i class="bi bi-arrow-left-right"></i><span>Emprunts</span><?php if ($lateCount): ?><b class="nav-badge"><?= $lateCount ?></b><?php endif; ?></a>
<?php if($reservationCount): ?><a class="<?= str_contains($requestPath,'/reservations/')?'active':'' ?>" href="<?= BASE_URL ?>/reservations/index.php"><i class="bi bi-bookmark-star"></i><span>Réservations</span><b class="nav-badge"><?= $reservationCount ?></b></a><?php endif; ?>
<?php if($fineCount): ?><a class="<?= str_contains($requestPath,'/amendes/')?'active':'' ?>" href="<?= BASE_URL ?>/amendes/index.php"><i class="bi bi-cash-coin"></i><span>Amendes</span><b class="nav-badge"><?= $fineCount ?></b></a><?php endif; ?>
<?php if (is_admin()): ?><a class="<?= str_contains($requestPath,'/utilisateurs/')?'active':'' ?>" href="<?= BASE_URL ?>/utilisateurs/index.php"><i class="bi bi-people"></i><span>Utilisateurs</span></a><?php endif; ?>
<a class="<?= str_contains($requestPath,'/profil/')?'active':'' ?>" href="<?= BASE_URL ?>/profil/index.php"><i class="bi bi-person-gear"></i><span>Mon profil</span></a></nav>
<div class="sidebar-user"><?php if (!empty($user['photo'])): ?><img src="<?= BASE_URL . '/' . e($user['photo']) ?>" alt=""><?php else: ?><span class="avatar"><?= e(strtoupper(substr($user['nom'], 0, 1))) ?></span><?php endif; ?>
<div class="user-meta"><strong><?= e($user['nom']) ?></strong><small><?= is_admin() ? 'Administrateur' : 'Bibliothécaire' ?></small></div>
<form class="m-0" method="post" action="<?= BASE_URL ?>/auth/logout.php"><?= csrf_field() ?><button class="logout btn p-0 border-0" title="Déconnexion"><i class="bi bi-box-arrow-right"></i></button></form></div></aside>
<main class="main-content"><header class="topbar"><div><span class="eyebrow">ESPACE DE TRAVAIL</span><h1><?= e($pageTitle) ?></h1></div><div class="topbar-date"><i class="bi bi-calendar3"></i> <?= date('d/m/Y') ?></div></header>
<?php if ($flashMessage): ?><div class="alert alert-<?= e($flashMessage[1]) ?> alert-dismissible fade show"><?= e($flashMessage[0]) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
