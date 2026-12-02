<?php // livres/importer.php
$pageTitle='Rechercher un livre';
require_once dirname(__DIR__).'/includes/header.php';
$users=is_admin()?$pdo->query("SELECT id,nom FROM utilisateurs WHERE role='bibliothecaire' ORDER BY nom")->fetchAll():[];
$ownerValue=filter_var($_POST['user_id']??null,FILTER_VALIDATE_INT);
$owner=is_admin()?($ownerValue===false?0:(int)$ownerValue):current_user_id();
$validOwner=!is_admin()||count(array_filter($users,fn($user)=>(int)$user['id']===$owner))>0;
$error='';$results=[];$term=trim(is_string($_POST['q']??null)?$_POST['q']:(is_string($_GET['q']??null)?$_GET['q']:''));
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $action=is_string($_POST['action']??null)?$_POST['action']:'';
 if(!$validOwner)$error='Choisissez un bibliothécaire valide.';
 elseif($action==='search'){
  if($term===''||text_length($term)>120)$error='Saisissez un titre ou un auteur.';
  else try{
   $response=remote_json('https://gutendex.com/books/?search='.rawurlencode($term));
   $results=array_values(array_filter($response['results']??[],fn($book)=>is_array($book)&&($book['copyright']??null)===false));
   $results=array_slice($results,0,8);
  }catch(RuntimeException $exception){$error='Recherche temporairement indisponible. Réessayez plus tard.';}
 }elseif($action==='add'){
  $bookId=filter_var($_POST['book_id']??null,FILTER_VALIDATE_INT);
  try{
   if($bookId===false||$bookId<1)throw new RuntimeException('Livre invalide.');
   $response=remote_json('https://gutendex.com/books/?ids='.(int)$bookId);
   $book=$response['results'][0]??null;
   if(!is_array($book)||($book['copyright']??null)!==false)throw new RuntimeException('Ce livre n’est pas disponible dans le domaine public.');
   $title=trim(is_string($book['title']??null)?$book['title']:'');
   $author=trim(is_string($book['authors'][0]['name']??null)?$book['authors'][0]['name']:'Auteur inconnu');
   if($title===''||text_length($title)>200||text_length($author)>160)throw new RuntimeException('Les informations du livre sont invalides.');
   $link='https://www.gutenberg.org/ebooks/'.(int)$bookId;
   foreach(is_array($book['formats']??null)?$book['formats']:[] as $format=>$url){
    $parts=is_string($url)?parse_url($url):false;$host=is_array($parts)?strtolower((string)($parts['host']??'')):'';
    if(strpos((string)$format,'text/html')===0&&filter_var($url,FILTER_VALIDATE_URL)&&($parts['scheme']??'')==='https'&&($host==='gutenberg.org'||$host==='www.gutenberg.org'||str_ends_with($host,'.gutenberg.org'))){$link=$url;break;}
   }
   ensure_category($pdo,'Domaine public');
   $insert=$pdo->prepare('INSERT INTO livres (user_id,titre,auteur,isbn,categorie,annee,exemplaires,lien_lecture) VALUES (?,?,?,NULL,?,NULL,1,?)');
   $insert->execute([$owner,$title,$author,'Domaine public',$link]);
   flash('Livre ajouté à votre bibliothèque.');
   go('/livres/index.php');
  }catch(PDOException $exception){error_log($exception->__toString());$error='Ajout impossible : ce livre est peut-être déjà présent.';}
  catch(RuntimeException $exception){$error=$exception->getMessage();}
 }else $error='Action inconnue.';
}
?>
<div class="d-flex justify-content-between align-items-center mb-3"><a class="btn btn-light" href="<?= BASE_URL ?>/livres/index.php"><i class="bi bi-arrow-left me-1"></i>Retour au catalogue</a></div>
<section class="panel mb-3"><p class="text-secondary">Recherchez des livres du domaine public par titre ou par auteur.</p><form method="post" class="row g-2 align-items-end"><?= csrf_field() ?><input type="hidden" name="action" value="search">
<div class="col-md-7"><label class="form-label" for="book-search">Titre ou auteur</label><input id="book-search" class="form-control" name="q" placeholder="Ex. Jane Austen" value="<?= e($term) ?>" required></div>
<?php if(is_admin()): ?><div class="col-md-3"><label class="form-label" for="book-owner">Bibliothécaire</label><select class="form-select" id="book-owner" name="user_id" required><option value="">Choisir</option><?php foreach($users as $user): ?><option value="<?= (int)$user['id'] ?>" <?= $owner===(int)$user['id']?'selected':'' ?>><?= e($user['nom']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="col-md-2"><button class="btn btn-success w-100"><i class="bi bi-search me-1"></i>Rechercher</button></div></form></section>
<?php if($error): ?><div class="alert alert-warning"><?= e($error) ?></div><?php endif; ?>
<?php if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='search'&&!$results&&!$error): ?><section class="panel empty-state">Aucun livre trouvé pour cette recherche.</section><?php endif; ?>
<?php foreach($results as $book): $bookId=filter_var($book['id']??null,FILTER_VALIDATE_INT);if($bookId===false||$bookId<1)continue;$authors=is_array($book['authors']??null)?$book['authors']:[];$author=is_string($authors[0]['name']??null)?$authors[0]['name']:'Auteur inconnu'; ?>
<article class="panel mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2"><div><strong><?= e((string)($book['title']??'Titre inconnu')) ?></strong><div class="small text-secondary"><?= e($author) ?></div><a href="https://www.gutenberg.org/ebooks/<?= (int)$bookId ?>" target="_blank" rel="noopener noreferrer">Lire un extrait</a></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="book_id" value="<?= (int)$bookId ?>"><?php if(is_admin()): ?><input type="hidden" name="user_id" value="<?= $owner ?>"><?php endif; ?><button class="btn btn-sm btn-success">Ajouter au catalogue</button></form></article>
<?php endforeach; ?>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
