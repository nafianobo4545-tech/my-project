<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/BookRepository.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
$configFile = dirname(__DIR__) . '/config/config.local.php';
if (!is_file($configFile)) {
    http_response_code(503);
    exit('Folio is not configured. Follow README.md to create the private configuration.');
}
$config = require $configFile;
$base = rtrim((string)($config['base_path'] ?? ''), '/');
if ($base !== '' && !preg_match('#^/[a-zA-Z0-9_./~%-]+$#D', $base)) {
    throw new RuntimeException('Invalid base path.');
}
$preview = getenv('FOLIO_PREVIEW') === '1';
$secure = $preview || (bool)($config['secure_cookies'] ?? true);
session_name('folio_session');
session_set_cookie_params([
    'lifetime' => 0, 'path' => ($base ?: '') . '/',
    'secure' => $secure, 'httponly' => true,
    'samesite' => $preview ? 'None' : 'Lax',
]);
session_start();
if (isset($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_activity'] = time();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: no-store');
$frame = $preview ? '' : "; frame-ancestors 'self'";
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; font-src 'self'; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'" . $frame);
if (!$preview) header('X-Frame-Options: SAMEORIGIN');
// HSTS is intentionally left to the school server, which owns HTTPS for shared hosting.
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates'), [
    'autoescape' => 'html', 'strict_variables' => false, 'cache' => false,
]);
try {
    $pdo = new PDO('mysql:host=' . $config['db_host'] . ';port=' . (int)($config['db_port'] ?? 3306) . ';dbname=' . $config['db_name'] . ';charset=utf8mb4', $config['db_user'], $config['db_password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (Throwable $e) {
    error_log('Folio database connection failed: ' . $e->getMessage());
    http_response_code(503);
    echo $twig->render('error.twig', ['base'=>$base, 'code'=>503, 'title'=>'Temporarily unavailable', 'message'=>'The catalogue cannot connect right now. Please try again later.', 'csrf'=>$_SESSION['csrf']]);
    exit;
}
$user = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare('SELECT id,name,email FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;
    if (!$user) unset($_SESSION['user_id']);
}
$genres = ['Sci-Fi','Fantasy','Fiction','Mystery','Biography','History','Science','Poetry','Non-fiction'];
$repository = new BookRepository($pdo);
