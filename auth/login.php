<?php // auth/login.php
require_once dirname(__DIR__) . '/config/db.php';
if (!empty($_SESSION['user'])) go('/dashboard/index.php');
$error = '';
$notice = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $query = $pdo->prepare('SELECT id,nom,email,mot_de_passe,role,photo FROM utilisateurs WHERE email = ?');
    $query->execute([trim($_POST['email'] ?? '')]);
    $user = $query->fetch();
    if ($user && password_verify($_POST['mot_de_passe'] ?? '', $user['mot_de_passe'])) {
        session_regenerate_id(true);
        unset($user['mot_de_passe']);
        $_SESSION['user'] = $user;
        go('/dashboard/index.php');
    }
    $error = 'Adresse e-mail ou mot de passe incorrect.';
}
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Connexion · Bibliothèque</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet"></head><body class="auth-page">
<main class="auth-card"><a class="brand" href="<?= BASE_URL ?>"><span class="brand-icon"><i class="bi bi-book-half"></i></span><span>Bibliothèque<small>ESPACE DE GESTION</small></span></a>
<h1>Bon retour parmi nous</h1><p class="text-secondary mb-4">Connectez-vous à votre espace de gestion.</p>
<?php if ($notice): ?><div class="alert alert-<?= e($notice[1]) ?>"><?= e($notice[0]) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="mb-3"><label class="form-label">Adresse e-mail</label><input class="form-control" type="email" name="email" placeholder="nom@exemple.fr" required autocomplete="email"></div>
<div class="mb-3"><label class="form-label">Mot de passe</label><input class="form-control" type="password" name="mot_de_passe" placeholder="Votre mot de passe" required autocomplete="current-password"></div>
<button class="btn btn-success w-100 py-2 mt-2">Se connecter</button></form>
<p class="text-center mt-4 mb-0">Pas encore de compte ? <a href="<?= BASE_URL ?>/auth/register.php">Créer un compte</a></p></main>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"></body></html>
