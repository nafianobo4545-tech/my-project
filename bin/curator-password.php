<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$c=require dirname(__DIR__).'/config/config.local.php';
echo "Choose a curator password (12-72 bytes). Input is hidden.\nPassword: ";
if (function_exists('shell_exec')) shell_exec('stty -echo');
$password=rtrim((string)fgets(STDIN),"\r\n");
if (function_exists('shell_exec')) shell_exec('stty echo');
echo "\n";
if (strlen($password)<12 || strlen($password)>72) exit("Password length invalid; no changes made.\n");
$pdo=new PDO('mysql:host='.$c['db_host'].';port='.($c['db_port']??3306).';dbname='.$c['db_name'].';charset=utf8mb4',$c['db_user'],$c['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$stmt=$pdo->prepare('UPDATE users SET password_hash=? WHERE email=?');
$stmt->execute([password_hash($password,PASSWORD_DEFAULT),'curator@example.invalid']);
echo $stmt->rowCount() ? "Curator password updated. Sign in as curator@example.invalid.\n" : "Seed the starter catalogue first.\n";
