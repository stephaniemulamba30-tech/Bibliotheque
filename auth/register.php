<?php // auth/register.php
require_once dirname(__DIR__) . '/config/db.php';
if (!empty($_SESSION['user'])) go('/dashboard/index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['nom'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $password = $_POST['mot_de_passe'] ?? '';
    if ($name === '' || !$email || strlen($password) < 8) $error = 'Nom, e-mail valide et mot de passe de 8 caractères minimum requis.';
    else {
        try {
            $lock = (int)$pdo->query("SELECT GET_LOCK('bibliotheque_first_user', 5)")->fetchColumn();
            if ($lock !== 1) throw new RuntimeException('Inscription momentanément indisponible. Réessayez.');
            $role = (int)$pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn() === 0 ? 'admin' : 'bibliothecaire';
            $insert = $pdo->prepare('INSERT INTO utilisateurs (nom,email,mot_de_passe,role) VALUES (?,?,?,?)');
            $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
            $pdo->query("SELECT RELEASE_LOCK('bibliotheque_first_user')");
            flash('Votre compte a été créé. Vous pouvez vous connecter.');
            go('/auth/login.php');
        } catch (PDOException $exception) {
            if (!empty($lock)) $pdo->query("SELECT RELEASE_LOCK('bibliotheque_first_user')");
            $error = $exception->getCode() === '23000' ? 'Cette adresse e-mail est déjà utilisée.' : 'Création du compte impossible.';
        } catch (RuntimeException $exception) { $error = $exception->getMessage(); }
    }
}
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Inscription · Bibliothèque</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet"></head><body class="auth-page">
<main class="auth-card"><a class="brand" href="<?= BASE_URL ?>"><span class="brand-icon"><i class="bi bi-book-half"></i></span><span>Bibliothèque<small>ESPACE DE GESTION</small></span></a>
<h1>Créer un compte</h1><p class="text-secondary mb-4">Rejoignez votre espace de bibliothèque.</p><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="mb-3"><label class="form-label">Nom complet</label><input class="form-control" name="nom" placeholder="Ex. Sophie Martin" required maxlength="120"></div>
<div class="mb-3"><label class="form-label">Adresse e-mail</label><input class="form-control" type="email" name="email" placeholder="nom@exemple.fr" required></div>
<div class="mb-3"><label class="form-label">Mot de passe</label><input class="form-control" type="password" name="mot_de_passe" placeholder="8 caractères minimum" minlength="8" required></div>
<button class="btn btn-success w-100 py-2 mt-2">Créer mon compte</button></form>
<p class="text-center mt-4 mb-0">Déjà inscrit ? <a href="<?= BASE_URL ?>/auth/login.php">Se connecter</a></p></main>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"></body></html>
