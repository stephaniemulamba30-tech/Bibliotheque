<?php
require_once dirname(__DIR__).'/includes/functions.php';

function classiques_catalogue(): array {
    return [
        ['titre'=>'Les Misérables — Tome I','auteur'=>'Victor Hugo','gutenberg_id'=>17489,'langue'=>'fr'],
        ['titre'=>'Notre-Dame de Paris','auteur'=>'Victor Hugo','gutenberg_id'=>19657,'langue'=>'fr'],
        ['titre'=>'Le Comte de Monte-Cristo — Tome I','auteur'=>'Alexandre Dumas','gutenberg_id'=>17989,'langue'=>'fr'],
        ['titre'=>'Les Trois Mousquetaires','auteur'=>'Alexandre Dumas','gutenberg_id'=>13951,'langue'=>'fr'],
        ['titre'=>'Tartuffe','auteur'=>'Molière','gutenberg_id'=>28488,'langue'=>'en'],
        ['titre'=>"L'Avare (The Miser)",'auteur'=>'Molière','gutenberg_id'=>6923,'langue'=>'en'],
        ['titre'=>'Vingt mille lieues sous les mers','auteur'=>'Jules Verne','gutenberg_id'=>5097,'langue'=>'fr'],
        ['titre'=>'Le Tour du monde en 80 jours','auteur'=>'Jules Verne','gutenberg_id'=>800,'langue'=>'fr'],
        ['titre'=>'De la Terre à la Lune','auteur'=>'Jules Verne','gutenberg_id'=>38674,'langue'=>'fr'],
        ['titre'=>"L'Île mystérieuse",'auteur'=>'Jules Verne','gutenberg_id'=>14287,'langue'=>'fr'],
        ['titre'=>'Germinal','auteur'=>'Émile Zola','gutenberg_id'=>5711,'langue'=>'fr'],
        ['titre'=>"L'Assommoir",'auteur'=>'Émile Zola','gutenberg_id'=>6497,'langue'=>'fr'],
        ['titre'=>'Nana','auteur'=>'Émile Zola','gutenberg_id'=>5250,'langue'=>'fr'],
        ['titre'=>'Eugénie Grandet','auteur'=>'Honoré de Balzac','gutenberg_id'=>11049,'langue'=>'fr'],
        ['titre'=>'Madame Bovary','auteur'=>'Gustave Flaubert','gutenberg_id'=>14155,'langue'=>'fr'],
        ['titre'=>'Le Rouge et le Noir','auteur'=>'Stendhal','gutenberg_id'=>798,'langue'=>'fr'],
        ['titre'=>'Les Fleurs du mal','auteur'=>'Charles Baudelaire','gutenberg_id'=>6099,'langue'=>'fr'],
        ['titre'=>'Candide','auteur'=>'Voltaire','gutenberg_id'=>4650,'langue'=>'fr'],
        ['titre'=>'Pride and Prejudice (Orgueil et Préjugés)','auteur'=>'Jane Austen','gutenberg_id'=>1342,'langue'=>'en'],
        ['titre'=>'The Great Gatsby','auteur'=>'F. Scott Fitzgerald','gutenberg_id'=>64317,'langue'=>'en'],
        ['titre'=>'Moby-Dick','auteur'=>'Herman Melville','gutenberg_id'=>2701,'langue'=>'en'],
        ['titre'=>'Frankenstein','auteur'=>'Mary Shelley','gutenberg_id'=>84,'langue'=>'en'],
        ['titre'=>'Dracula','auteur'=>'Bram Stoker','gutenberg_id'=>345,'langue'=>'en'],
        ['titre'=>"Alice's Adventures in Wonderland",'auteur'=>'Lewis Carroll','gutenberg_id'=>11,'langue'=>'en'],
        ['titre'=>'The Adventures of Sherlock Holmes','auteur'=>'Arthur Conan Doyle','gutenberg_id'=>1661,'langue'=>'en'],
        ['titre'=>'The Picture of Dorian Gray','auteur'=>'Oscar Wilde','gutenberg_id'=>174,'langue'=>'en'],
        ['titre'=>'A Tale of Two Cities','auteur'=>'Charles Dickens','gutenberg_id'=>98,'langue'=>'en'],
        ['titre'=>'Great Expectations','auteur'=>'Charles Dickens','gutenberg_id'=>1400,'langue'=>'en'],
        ['titre'=>'Oliver Twist','auteur'=>'Charles Dickens','gutenberg_id'=>730,'langue'=>'en'],
        ['titre'=>'David Copperfield','auteur'=>'Charles Dickens','gutenberg_id'=>766,'langue'=>'en'],
        ['titre'=>'Wuthering Heights','auteur'=>'Emily Brontë','gutenberg_id'=>768,'langue'=>'en'],
        ['titre'=>'Jane Eyre','auteur'=>'Charlotte Brontë','gutenberg_id'=>1260,'langue'=>'en'],
        ['titre'=>'War and Peace','auteur'=>'Leo Tolstoy','gutenberg_id'=>2600,'langue'=>'en'],
        ['titre'=>'Anna Karenina','auteur'=>'Leo Tolstoy','gutenberg_id'=>1399,'langue'=>'en'],
        ['titre'=>'Crime and Punishment','auteur'=>'Fyodor Dostoyevsky','gutenberg_id'=>2554,'langue'=>'en'],
        ['titre'=>'The Brothers Karamazov','auteur'=>'Fyodor Dostoyevsky','gutenberg_id'=>28054,'langue'=>'en'],
        ['titre'=>'Don Quixote','auteur'=>'Miguel de Cervantes','gutenberg_id'=>996,'langue'=>'en'],
        ['titre'=>'The Odyssey','auteur'=>'Homer','gutenberg_id'=>1727,'langue'=>'en'],
        ['titre'=>'The Iliad','auteur'=>'Homer','gutenberg_id'=>6130,'langue'=>'en'],
        ['titre'=>'Treasure Island','auteur'=>'Robert Louis Stevenson','gutenberg_id'=>120,'langue'=>'en'],
        ['titre'=>'The Strange Case of Dr. Jekyll and Mr. Hyde','auteur'=>'Robert Louis Stevenson','gutenberg_id'=>43,'langue'=>'en'],
        ['titre'=>'The Time Machine','auteur'=>'H. G. Wells','gutenberg_id'=>35,'langue'=>'en'],
        ['titre'=>'The War of the Worlds','auteur'=>'H. G. Wells','gutenberg_id'=>36,'langue'=>'en'],
        ['titre'=>'The Invisible Man','auteur'=>'H. G. Wells','gutenberg_id'=>5230,'langue'=>'en'],
        ['titre'=>'The Island of Doctor Moreau','auteur'=>'H. G. Wells','gutenberg_id'=>159,'langue'=>'en'],
        ['titre'=>'The Scarlet Letter','auteur'=>'Nathaniel Hawthorne','gutenberg_id'=>25344,'langue'=>'en'],
        ['titre'=>'The House of the Seven Gables','auteur'=>'Nathaniel Hawthorne','gutenberg_id'=>77,'langue'=>'en'],
        ['titre'=>'The Call of the Wild','auteur'=>'Jack London','gutenberg_id'=>215,'langue'=>'en'],
        ['titre'=>'White Fang','auteur'=>'Jack London','gutenberg_id'=>910,'langue'=>'en'],
        ['titre'=>'The Adventures of Tom Sawyer','auteur'=>'Mark Twain','gutenberg_id'=>74,'langue'=>'en'],
        ['titre'=>'Adventures of Huckleberry Finn','auteur'=>'Mark Twain','gutenberg_id'=>76,'langue'=>'en'],
        ['titre'=>"A Connecticut Yankee in King Arthur's Court",'auteur'=>'Mark Twain','gutenberg_id'=>86,'langue'=>'en'],
        ['titre'=>'The Prince and the Pauper','auteur'=>'Mark Twain','gutenberg_id'=>1837,'langue'=>'en'],
        ['titre'=>'Little Women','auteur'=>'Louisa May Alcott','gutenberg_id'=>514,'langue'=>'en'],
        ['titre'=>'The Wonderful Wizard of Oz','auteur'=>'L. Frank Baum','gutenberg_id'=>55,'langue'=>'en'],
        ['titre'=>'Peter Pan','auteur'=>'J. M. Barrie','gutenberg_id'=>16,'langue'=>'en'],
        ['titre'=>'Anne of Green Gables','auteur'=>'L. M. Montgomery','gutenberg_id'=>45,'langue'=>'en'],
        ['titre'=>'The Secret Garden','auteur'=>'Frances Hodgson Burnett','gutenberg_id'=>113,'langue'=>'en'],
        ['titre'=>'A Little Princess','auteur'=>'Frances Hodgson Burnett','gutenberg_id'=>146,'langue'=>'en'],
        ['titre'=>'Robinson Crusoe','auteur'=>'Daniel Defoe','gutenberg_id'=>521,'langue'=>'en'],
        ['titre'=>"Gulliver's Travels",'auteur'=>'Jonathan Swift','gutenberg_id'=>829,'langue'=>'en'],
        ['titre'=>'The Jungle Book','auteur'=>'Rudyard Kipling','gutenberg_id'=>236,'langue'=>'en'],
        ['titre'=>'Kim','auteur'=>'Rudyard Kipling','gutenberg_id'=>2226,'langue'=>'en'],
        ['titre'=>'Heart of Darkness','auteur'=>'Joseph Conrad','gutenberg_id'=>219,'langue'=>'en'],
        ['titre'=>'Lord Jim','auteur'=>'Joseph Conrad','gutenberg_id'=>5658,'langue'=>'en'],
        ['titre'=>'The Secret Agent','auteur'=>'Joseph Conrad','gutenberg_id'=>974,'langue'=>'en'],
        ['titre'=>'Sense and Sensibility','auteur'=>'Jane Austen','gutenberg_id'=>161,'langue'=>'en'],
        ['titre'=>'Emma','auteur'=>'Jane Austen','gutenberg_id'=>158,'langue'=>'en'],
        ['titre'=>'Mansfield Park','auteur'=>'Jane Austen','gutenberg_id'=>141,'langue'=>'en'],
        ['titre'=>'Northanger Abbey','auteur'=>'Jane Austen','gutenberg_id'=>121,'langue'=>'en'],
        ['titre'=>'Persuasion','auteur'=>'Jane Austen','gutenberg_id'=>105,'langue'=>'en'],
        ['titre'=>'The Metamorphosis','auteur'=>'Franz Kafka','gutenberg_id'=>5200,'langue'=>'en'],
        ['titre'=>'The Trial','auteur'=>'Franz Kafka','gutenberg_id'=>7849,'langue'=>'en'],
        ['titre'=>'A Christmas Carol','auteur'=>'Charles Dickens','gutenberg_id'=>46,'langue'=>'en'],
        ['titre'=>"Uncle Tom's Cabin",'auteur'=>'Harriet Beecher Stowe','gutenberg_id'=>203,'langue'=>'en'],
        ['titre'=>'The Age of Innocence','auteur'=>'Edith Wharton','gutenberg_id'=>541,'langue'=>'en'],
        ['titre'=>'Ethan Frome','auteur'=>'Edith Wharton','gutenberg_id'=>4517,'langue'=>'en'],
        ['titre'=>'The House of Mirth','auteur'=>'Edith Wharton','gutenberg_id'=>284,'langue'=>'en'],
        ['titre'=>'My Ántonia','auteur'=>'Willa Cather','gutenberg_id'=>242,'langue'=>'en'],
        ['titre'=>'O Pioneers!','auteur'=>'Willa Cather','gutenberg_id'=>24,'langue'=>'en'],
        ['titre'=>'The Song of the Lark','auteur'=>'Willa Cather','gutenberg_id'=>44,'langue'=>'en'],
        ['titre'=>'Main Street','auteur'=>'Sinclair Lewis','gutenberg_id'=>543,'langue'=>'en'],
        ['titre'=>'Babbitt','auteur'=>'Sinclair Lewis','gutenberg_id'=>1156,'langue'=>'en'],
        ['titre'=>'Sister Carrie','auteur'=>'Theodore Dreiser','gutenberg_id'=>233,'langue'=>'en'],
        ['titre'=>'Dubliners','auteur'=>'James Joyce','gutenberg_id'=>2814,'langue'=>'en'],
        ['titre'=>'A Portrait of the Artist as a Young Man','auteur'=>'James Joyce','gutenberg_id'=>4217,'langue'=>'en'],
        ['titre'=>'Sons and Lovers','auteur'=>'D. H. Lawrence','gutenberg_id'=>5465,'langue'=>'en'],
        ['titre'=>'Women in Love','auteur'=>'D. H. Lawrence','gutenberg_id'=>4240,'langue'=>'en'],
        ['titre'=>'The Rainbow','auteur'=>'D. H. Lawrence','gutenberg_id'=>28948,'langue'=>'en'],
        ['titre'=>"Tess of the d'Urbervilles",'auteur'=>'Thomas Hardy','gutenberg_id'=>110,'langue'=>'en'],
        ['titre'=>'Far from the Madding Crowd','auteur'=>'Thomas Hardy','gutenberg_id'=>107,'langue'=>'en'],
        ['titre'=>'Jude the Obscure','auteur'=>'Thomas Hardy','gutenberg_id'=>153,'langue'=>'en'],
        ['titre'=>'The Mayor of Casterbridge','auteur'=>'Thomas Hardy','gutenberg_id'=>143,'langue'=>'en'],
        ['titre'=>'The Return of the Native','auteur'=>'Thomas Hardy','gutenberg_id'=>122,'langue'=>'en'],
        ['titre'=>'Middlemarch','auteur'=>'George Eliot','gutenberg_id'=>145,'langue'=>'en'],
        ['titre'=>'Silas Marner','auteur'=>'George Eliot','gutenberg_id'=>550,'langue'=>'en'],
        ['titre'=>'The Mill on the Floss','auteur'=>'George Eliot','gutenberg_id'=>6688,'langue'=>'en'],
        ['titre'=>'Adam Bede','auteur'=>'George Eliot','gutenberg_id'=>507,'langue'=>'en'],
        ['titre'=>'North and South','auteur'=>'Elizabeth Gaskell','gutenberg_id'=>4276,'langue'=>'en'],
        ['titre'=>'The Pickwick Papers','auteur'=>'Charles Dickens','gutenberg_id'=>580,'langue'=>'en'],
    ];
}

function importer_classiques(PDO $pdo,int $owner): array {
    $classics=classiques_catalogue();
    $ids=array_map(static fn(array $book): int=>(int)$book['gutenberg_id'],$classics);
    if(count($classics)!==100||count(array_unique($ids))!==100||in_array(0,$ids,true))throw new RuntimeException('La sélection des classiques doit contenir 100 identifiants Gutenberg uniques.');
    $placeholders=implode(',',array_fill(0,count($ids),'?'));
    $pdo->beginTransaction();
    try{
        $cleanup=$pdo->prepare("DELETE FROM livres WHERE source='gutenberg' AND COALESCE(couverture,'')='' AND COALESCE(couverture_url,'')='' AND COALESCE(categorie,'')<>'Classiques' AND (gutenberg_id IS NULL OR gutenberg_id NOT IN ($placeholders))");
        $cleanup->execute($ids);$deleted=$cleanup->rowCount();
        ensure_category($pdo,'Classiques');
        $exists=$pdo->prepare('SELECT id FROM livres WHERE gutenberg_id=? LIMIT 1');
        $upsert=$pdo->prepare("INSERT INTO livres (user_id,titre,auteur,annee_naissance_auteur,isbn,categorie,annee,exemplaires,couverture,couverture_url,cover_source,gutenberg_id,source,langue,texte_url) VALUES (?,?,?,?,NULL,'Classiques',NULL,1,NULL,NULL,NULL,?,'gutenberg',?,NULL) ON DUPLICATE KEY UPDATE titre=VALUES(titre),auteur=VALUES(auteur),annee_naissance_auteur=VALUES(annee_naissance_auteur),categorie=VALUES(categorie),source='gutenberg',langue=VALUES(langue),couverture_url=NULL,cover_source=CASE WHEN COALESCE(couverture,'')<>'' THEN COALESCE(NULLIF(cover_source,''),'local') ELSE cover_source END");
        $added=0;$updated=0;
        foreach($classics as $book){
            $id=(int)$book['gutenberg_id'];
            $title=text_truncate(trim((string)$book['titre']),200);
            $author=text_truncate(trim((string)$book['auteur']),160);
            $language=in_array($book['langue']??null,['fr','en'],true)?$book['langue']:'fr';
            $exists->execute([$id]);$isExisting=(bool)$exists->fetchColumn();
            $upsert->execute([$owner,$title,$author,null,$id,$language]);
            if($isExisting)$updated++;else $added++;
        }
        $pdo->commit();
        return ['added'=>$added,'updated'=>$updated,'deleted'=>$deleted,'total'=>count($classics)];
    }catch(PDOException $exception){
        if($pdo->inTransaction())$pdo->rollBack();
        throw $exception;
    }catch(RuntimeException $exception){
        if($pdo->inTransaction())$pdo->rollBack();
        throw $exception;
    }
}

function classiques_reply(int $status,array $payload): void {
    http_response_code($status);
    echo json_encode($payload,JSON_INVALID_UTF8_SUBSTITUTE|JSON_UNESCAPED_UNICODE);
}

if(realpath($_SERVER['SCRIPT_FILENAME']??'')!==__FILE__)return;
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){
    header('Allow: POST');classiques_reply(405,['ok'=>false,'error'=>'Méthode non autorisée.']);exit;
}
if(($_POST['action']??'')!=='import'){
    classiques_reply(400,['ok'=>false,'error'=>'Action d’import invalide.']);exit;
}
$csrf=$_POST['csrf']??'';
if(!is_string($csrf)||!hash_equals(csrf_token(),$csrf)){
    classiques_reply(403,['ok'=>false,'error'=>'Jeton de sécurité invalide.']);exit;
}
try{
    $actorQuery=$pdo->prepare('SELECT id,role FROM utilisateurs WHERE id=?');
    $actorQuery->execute([current_user_id()]);$actor=$actorQuery->fetch();
    if(!$actor){classiques_reply(401,['ok'=>false,'error'=>'Authentification requise.']);exit;}
    $owner=(int)$actor['id'];
    if($actor['role']==='admin'){
        $requestedOwner=filter_var($_POST['user_id']??null,FILTER_VALIDATE_INT);
        if($requestedOwner===false||$requestedOwner<1){classiques_reply(400,['ok'=>false,'error'=>'Choisissez un bibliothécaire valide.']);exit;}
        $ownerQuery=$pdo->prepare("SELECT id FROM utilisateurs WHERE id=? AND role='bibliothecaire'");
        $ownerQuery->execute([(int)$requestedOwner]);
        $ownerValue=$ownerQuery->fetchColumn();
        if(!$ownerValue){classiques_reply(400,['ok'=>false,'error'=>'Choisissez un bibliothécaire valide.']);exit;}
        $owner=(int)$ownerValue;
    }
}catch(PDOException $exception){
    error_log($exception->__toString());
    classiques_reply(500,['ok'=>false,'error'=>'Vérification de la session impossible.']);exit;
}
try{
    classiques_reply(200,['ok'=>true]+importer_classiques($pdo,$owner));
}catch(PDOException $exception){
    error_log($exception->__toString());
    classiques_reply(500,['ok'=>false,'error'=>'Import des classiques impossible.']);
}catch(RuntimeException $exception){
    classiques_reply(500,['ok'=>false,'error'=>$exception->getMessage()]);
}
