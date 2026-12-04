<?php
declare(strict_types=1);
// For split-root school deployment replace dirname(__DIR__) with your private absolute project path.
$projectRoot = getenv('FOLIO_ROOT') ?: dirname(__DIR__);
require $projectRoot . '/app/bootstrap.php';

try {
    $page = input($_GET,'page','catalogue');
    $active = in_array($page,['about','create','edit','book'],true) ? $page : 'catalogue';
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method,['GET','POST'],true)) fail(405,'Method not allowed','Only GET and POST requests are supported.');
    if (in_array($page,['catalogue','book','autocomplete','about'],true) && $method !== 'GET') fail(405,'Method not allowed','This page is read-only.');
    if ($page === 'catalogue') {
        $filters=[];
        foreach (['q','genre','year','status'] as $key) $filters[$key]=mb_substr(input($_GET,$key),0,180);
        $filters['sort']=input($_GET,'sort','newest');
        if (!in_array($filters['sort'],['newest','title','year','rating'],true)) fail(400,'Invalid sort','Choose a listed sort order.');
        if ($filters['genre']!=='' && !in_array($filters['genre'],$genres,true)) fail(400,'Invalid genre','Choose a listed genre.');
        if ($filters['status']!=='' && !in_array($filters['status'],['To read','Reading','Read'],true)) fail(400,'Invalid status','Choose a listed reading status.');
        if ($filters['year']!=='' && (!ctype_digit($filters['year']) || (int)$filters['year']<1000 || (int)$filters['year']>2100)) fail(400,'Invalid year','Enter a year from 1000 to 2100.');
        $number = input($_GET,'p','1');
        $number=ctype_digit($number) ? max(1,min(100000,(int)$number)) : 1;
        $results=$repository->search($filters,$number);
        $pagination=[];
        for($i=max(1,$results['page_number']-2);$i<=min($results['pages'],$results['page_number']+2);$i++) $pagination[]=['number'=>$i,'url'=>url('catalogue',$filters+['p'=>$i])];
        render('catalogue.twig',$results+['stats'=>$repository->stats(),'filters'=>$filters,'genres'=>$genres,'pagination'=>$pagination,'query_suffix'=>http_build_query($filters)]);
    }
    if ($page === 'autocomplete') {
        $q=mb_substr(input($_GET,'q'),0,180);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['suggestions'=>mb_strlen($q)>=2 ? $repository->autocomplete($q) : []],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);
        exit;
    }
    if ($page === 'book') {
        $book=$repository->find(positiveId());
        if (!$book) fail(404,'Book not found','This book does not exist.');
        render('book.twig',['book'=>$book,'can_edit'=>$user && (int)$book['user_id']===(int)$user['id']]);
    }
    if ($page === 'create' || $page === 'edit') {
        $owner=requireUser(); $editing=$page==='edit';
        $book=['title'=>'','author'=>'','genre'=>'Fiction','publication_year'=>'','isbn'=>'','description'=>'','status'=>'To read','rating'=>'','cover_style'=>'forest'];
        if ($editing) {
            $book=$repository->find(positiveId());
            if (!$book) fail(404,'Book not found','This book does not exist.');
            if ((int)$book['user_id']!==(int)$owner['id']) fail(403,'Not your record','You can only edit books that you added.');
        }
        $errors=[];
        if ($method === 'POST') {
            checkCsrf(); rateLimit('book-write',60,3600);
            [$values,$errors]=validateBook($_POST);
            $book=array_merge($book,$values);
            if (!$errors) {
                if ($editing) { $repository->update((int)$book['id'],$values,(int)$owner['id']); $id=(int)$book['id']; }
                else $id=$repository->create($values,(int)$owner['id']);
                flash($editing ? 'Your changes have been saved.' : 'Book added to the collection.');
                redirect('book',['id'=>$id]);
            }
        }
        render('form.twig',['book'=>$book,'errors'=>$errors,'genres'=>$genres,'editing'=>$editing],$errors ? 422 : 200);
    }
    if ($page === 'delete') {
        $owner=requireUser(); $book=$repository->find(positiveId());
        if (!$book) fail(404,'Book not found','This book does not exist.');
        if ((int)$book['user_id']!==(int)$owner['id']) fail(403,'Not your record','You can only delete books that you added.');
        if ($method === 'POST') {
            checkCsrf();
            if (input($_POST,'confirmed') !== '1') fail(400,'Confirmation required','Confirm deletion using the form.');
            $repository->delete((int)$book['id'],(int)$owner['id']);
            flash('Book deleted from the collection.'); redirect('catalogue');
        }
        render('delete.twig',['book'=>$book]);
    }
    if ($page === 'login') {
        if ($user) redirect('catalogue');
        $errors=[]; $email=input($_POST,'email');
        if ($method === 'POST') {
            checkCsrf(); rateLimit('login',10,900);
            if (!verifyHumanCheck($_POST)) {
                $errors['captcha']='Please solve the arithmetic check and leave the hidden field empty.';
            } else {
                $password=passwordInput('password');
                $stmt=$pdo->prepare('SELECT id,password_hash FROM users WHERE email=?');
                $stmt->execute([mb_substr(strtolower($email),0,190)]); $account=$stmt->fetch();
                // Same costly password verification even for an unknown email.
                $hash=$account['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
                $verified=strlen($password)<=72 && !str_contains($password,"\0") && password_verify($password,$hash);
                if (!$account || !$verified) $errors['general']='Email or password is incorrect.';
                else {
                    session_regenerate_id(true); $_SESSION['user_id']=(int)$account['id'];
                    $_SESSION['csrf']=bin2hex(random_bytes(32));
                    if (password_needs_rehash($hash,PASSWORD_DEFAULT)) {
                        $stmt=$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');
                        $stmt->execute([password_hash($password,PASSWORD_DEFAULT),$account['id']]);
                    }
                    flash('Signed in. You can now manage your books.'); redirect('catalogue');
                }
            }
        }
        render('login.twig',['errors'=>$errors,'email'=>$email,'human_check_question'=>issueHumanCheck()],$errors ? 422 : 200);
    }
    if ($page === 'register') {
        if ($user) redirect('catalogue');
        $errors=[]; $name=input($_POST,'name'); $email=strtolower(input($_POST,'email'));
        if ($method === 'POST') {
            checkCsrf(); rateLimit('register',5,3600);
            if (!verifyHumanCheck($_POST)) $errors['captcha']='Please solve the arithmetic check and leave the hidden field empty.';
            $password=passwordInput('password');
            if (mb_strlen($name)<2 || mb_strlen($name)>80) $errors['name']='Use 2 to 80 characters.';
            if (strlen($email)>190 || !filter_var($email,FILTER_VALIDATE_EMAIL)) $errors['email']='Enter a valid email address.';
            if (strlen($password)<12 || strlen($password)>72 || str_contains($password,"\0")) $errors['password']='Use 12 to 72 bytes with no NUL characters. Spaces are significant.';
            if ($password!==passwordInput('confirm_password')) $errors['confirm_password']='Passwords must match.';
            if (!$errors) {
                try {
                    $stmt=$pdo->prepare('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)');
                    $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
                    session_regenerate_id(true); $_SESSION['user_id']=(int)$pdo->lastInsertId();
                    $_SESSION['csrf']=bin2hex(random_bytes(32));
                    flash('Your account is ready. Add your first book.'); redirect('create');
                } catch (PDOException $e) {
                    if ($e->getCode()==='23000') $errors['email']='That email is already registered. Try signing in.';
                    else throw $e;
                }
            }
        }
        render('register.twig',['errors'=>$errors,'name'=>$name,'email'=>$email,'human_check_question'=>issueHumanCheck()],$errors ? 422 : 200);
    }
    if ($page === 'logout') {
        checkCsrf();
        $_SESSION=[]; session_regenerate_id(true);
        $_SESSION['csrf']=bin2hex(random_bytes(32));
        flash('You have been signed out.'); redirect('catalogue');
    }
    if ($page === 'about') render('about.twig');
    fail(404,'Page not found','The page you requested does not exist.');
} catch (Throwable $e) {
    error_log('Folio request failed: ' . $e->getMessage());
    fail(500,'Something went wrong','Please try again later. No private error details are shown here.');
}
