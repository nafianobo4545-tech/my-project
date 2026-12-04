<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/vendor/autoload.php';
require dirname(__DIR__).'/app/BookRepository.php';
$file=dirname(__DIR__).'/config/config.local.php';
if (!is_file($file)) exit("Copy config/config.example.php to config/config.local.php first.\n");
$c=require $file;
$pdo=new PDO('mysql:host='.$c['db_host'].';port='.($c['db_port']??3306).';dbname='.$c['db_name'].';charset=utf8mb4',$c['db_user'],$c['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$pdo->exec(file_get_contents(dirname(__DIR__).'/database/schema.sql'));
echo "Schema installed without deleting existing data.\n";
if (!in_array('--seed',$argv,true)) exit;
if ((int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn()>0) exit("Catalogue already contains records; no seed data added.\n");
$stmt=$pdo->prepare('SELECT id FROM users WHERE email=?');$stmt->execute(['curator@example.invalid']);$id=$stmt->fetchColumn();
if (!$id) {
 $stmt=$pdo->prepare('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)');
 $stmt->execute(['Folio curator','curator@example.invalid',password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT)]);
 $id=(int)$pdo->lastInsertId();
}
$items=[
 ['The Terraformers','Annalee Newitz','Sci-Fi',2023,'A team of environmental engineers confronts the question of who gets to shape a planet.','forest'],
 ['Translation State','Ann Leckie','Sci-Fi',2023,'Three lives converge in a story about identity, belonging and interstellar diplomacy.','rust'],
 ['Some Desperate Glory','Emily Tesh','Sci-Fi',2023,'A young soldier begins to question the world she has been taught to defend.','blue'],
 ['Dune','Frank Herbert','Sci-Fi',1965,'Politics, ecology and destiny meet on the desert world of Arrakis.','gold'],
 ['The Left Hand of Darkness','Ursula K. Le Guin','Sci-Fi',1969,'An envoy travels to a cold world and discovers the limits of his own assumptions.','plum'],
 ['Piranesi','Susanna Clarke','Fantasy',2020,'A solitary explorer records the tides and statues of an extraordinary house.','forest'],
 ['A Wizard of Earthsea','Ursula K. Le Guin','Fantasy',1968,'A gifted young magician learns the cost of power and the importance of balance.','blue'],
 ['The Hobbit','J. R. R. Tolkien','Fantasy',1937,'An unexpected journey leads a quiet homebody toward dragons, friendship and courage.','rust'],
 ['The Thursday Murder Club','Richard Osman','Mystery',2020,'Four friends in a retirement village put their curiosity to work on a real investigation.','gold'],
 ['The Murder of Roger Ackroyd','Agatha Christie','Mystery',1926,'A village murder draws Hercule Poirot into a web of carefully kept secrets.','plum'],
 ['Pride and Prejudice','Jane Austen','Fiction',1813,'First impressions and family expectations complicate an enduring story of courtship.','forest'],
 ['Tomorrow, and Tomorrow, and Tomorrow','Gabrielle Zevin','Fiction',2022,'Two friends build video games while navigating ambition, creativity and connection.','rust'],
 ['The Midnight Library','Matt Haig','Fiction',2020,'A woman considers the different lives that might have followed her choices.','blue'],
 ['The Creative Act','Rick Rubin','Non-fiction',2023,'Reflections on attention, practice and the everyday conditions that support creativity.','gold'],
 ['A Brief History of Time','Stephen Hawking','Science',1988,'An introduction to questions about space, time and the origins of the universe.','plum'],
 ['Educated','Tara Westover','Biography',2018,'A memoir about education, family and finding an independent perspective.','forest'],
 ['A Short History of Nearly Everything','Bill Bryson','Science',2003,'A curious tour through the discoveries that help explain the natural world.','blue'],
 ['Devotions','Mary Oliver','Poetry',2017,'Selected poems that attend closely to nature and the possibilities of ordinary life.','rust'],
];
$repo=new BookRepository($pdo);
foreach($items as $i=>$b) $repo->create(['title'=>$b[0],'author'=>$b[1],'genre'=>$b[2],'publication_year'=>$b[3],'isbn'=>'','description'=>$b[4],'status'=>['To read','Reading','Read'][$i%3],'rating'=>$i%3===2 ? (string)(4+$i%2) : '','cover_style'=>$b[5]],(int)$id);
echo "18 sample books added. Curator login is locked with an unknown random password.\n";
echo "Run php bin/curator-password.php to choose your own curator password if you want to edit sample books.\n";
