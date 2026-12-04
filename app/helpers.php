<?php
declare(strict_types=1);

// Reject array-shaped parameters instead of letting them reach SQL or templates.
function input(array $source, string $key, string $default = ''): string {
    $value = $source[$key] ?? $default;
    if (!is_scalar($value)) return $default;
    return trim((string)$value);
}
// Passwords are opaque secrets: spaces are significant and must not be trimmed.
function passwordInput(string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}
function url(string $page, array $params = []): string {
    global $base;
    return $base . '/index.php?' . http_build_query(['page'=>$page] + $params);
}
function redirect(string $page, array $params = []): never {
    header('Location: ' . url($page, $params), true, 303);
    exit;
}
function render(string $template, array $data = [], int $code = 200): never {
    global $twig, $base, $user, $active;
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    http_response_code($code);
    echo $twig->render($template, $data + ['base'=>$base, 'user'=>$user, 'csrf'=>$_SESSION['csrf'], 'flash'=>$flash, 'active'=>$active ?? 'catalogue']);
    exit;
}
function fail(int $code, string $title, string $message): never {
    render('error.twig', compact('code','title','message'), $code);
}
function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'][] = compact('type','message');
}
function requireUser(): array {
    global $user;
    if (!$user) {
        flash('Please sign in to manage your books.', 'info');
        redirect('login');
    }
    return $user;
}
function checkCsrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'Method not allowed', 'This action requires a form submission.');
    if (!hash_equals($_SESSION['csrf'], input($_POST, 'csrf'))) {
        fail(403, 'Form expired', 'The security token is missing or invalid. Reload the form and try again.');
    }
}
function issueHumanCheck(): string {
    $left = random_int(1, 9);
    $right = random_int(1, 9);
    $_SESSION['human_check'] = ['answer' => $left + $right, 'expires_at' => time() + 600];
    return "What is {$left} + {$right}?";
}
function verifyHumanCheck(array $source): bool {
    $challenge = $_SESSION['human_check'] ?? null;
    unset($_SESSION['human_check']);
    if (!is_array($challenge) || !isset($challenge['answer'], $challenge['expires_at'])
        || !is_int($challenge['answer']) || !is_int($challenge['expires_at'])
        || $challenge['expires_at'] < time()) return false;
    $answer = $source['human_check'] ?? null;
    $honeypot = $source['contact_note'] ?? '';
    if (!is_string($answer) || !preg_match('/^\d{1,2}$/D', $answer)
        || !is_string($honeypot) || $honeypot !== '') return false;
    return (int)$answer === $challenge['answer'];
}
function positiveId(): int {
    $raw = input($_GET, 'id');
    if (!ctype_digit($raw) || strlen($raw) > 10 || (int)$raw < 1 || (int)$raw > 2147483647) fail(404, 'Book not found', 'This book does not exist.');
    return (int)$raw;
}
// Atomic MySQL upsert makes the counter work across separate PHP sessions.
function rateLimit(string $action, int $limit, int $window): void {
    global $pdo;
    $key = hash('sha256', $action . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $now = time();
    $cutoff = $now - $window;
    $stmt = $pdo->prepare('INSERT INTO rate_limits (bucket_key, attempts, window_start) VALUES (?,1,?) ON DUPLICATE KEY UPDATE attempts=IF(window_start < ?,1,attempts+1), window_start=IF(window_start < ?,?,window_start)');
    $stmt->execute([$key,$now,$cutoff,$cutoff,$now]);
    $stmt = $pdo->prepare('SELECT attempts FROM rate_limits WHERE bucket_key=?');
    $stmt->execute([$key]);
    if ((int)$stmt->fetchColumn() > $limit) {
        header('Retry-After: ' . $window);
        fail(429, 'Please slow down', 'Too many attempts. Please wait before trying again.');
    }
}
function validateBook(array $source): array {
    global $genres;
    $defaults = ['title'=>'','author'=>'','genre'=>'Fiction','publication_year'=>'','isbn'=>'','description'=>'','status'=>'To read','rating'=>'','cover_style'=>'forest'];
    $book = [];
    foreach ($defaults as $key=>$default) $book[$key] = input($source, $key, $default);
    $errors = [];
    foreach (['title'=>180,'author'=>120,'description'=>4000] as $key=>$max) {
        $length = mb_strlen($book[$key]);
        if ($length < 1 || $length > $max) $errors[$key] = 'Enter between 1 and ' . $max . ' characters.';
    }
    if (!in_array($book['genre'],$genres,true)) $errors['genre']='Choose a listed genre.';
    if (!ctype_digit($book['publication_year']) || (int)$book['publication_year']<1000 || (int)$book['publication_year']>2100) $errors['publication_year']='Enter a year from 1000 to 2100.';
    if (!in_array($book['status'],['To read','Reading','Read'],true)) $errors['status']='Choose a listed reading status.';
    if ($book['rating'] !== '' && !in_array($book['rating'],['1','2','3','4','5'],true)) $errors['rating']='Choose a rating from 1 to 5, or leave it blank.';
    if (!in_array($book['cover_style'],['forest','rust','blue','gold','plum'],true)) $errors['cover_style']='Choose a listed cover colour.';
    $isbn = str_replace(['-',' '], '', strtoupper($book['isbn']));
    $book['isbn'] = $isbn;
    if ($isbn !== '') {
        $valid = false;
        if (preg_match('/^\d{13}$/D',$isbn)) {
            $sum=0;
            for($i=0;$i<12;$i++) $sum += (int)$isbn[$i]*($i%2 ? 3 : 1);
            $valid = ((10-$sum%10)%10) === (int)$isbn[12];
        } elseif (preg_match('/^\d{9}[\dX]$/D',$isbn)) {
            $sum=0;
            for($i=0;$i<10;$i++) $sum += ($isbn[$i]==='X' ? 10 : (int)$isbn[$i])*(10-$i);
            $valid = $sum%11 === 0;
        }
        if (!$valid) $errors['isbn']='Enter a valid ISBN-10 or ISBN-13, or leave it blank.';
    }
    return [$book,$errors];
}
