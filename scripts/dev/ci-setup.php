<?php
declare(strict_types=1);

if (PHP_SAPI!=='cli' || getenv('GITHUB_ACTIONS')!=='true') exit(1);
$root=dirname(__DIR__,2);
if (file_exists($root.'/.env.php') || file_exists($root.'/.local/environment.json')) exit(2);
umask(0077);
if (!is_dir($root.'/.local')) mkdir($root.'/.local',0700);
if (!is_dir($root.'/storage/logs')) mkdir($root.'/storage/logs',0700);
$secret=bin2hex(random_bytes(25));
$password=getenv('MYSQL_TEST_PASSWORD');
if (!$password) exit(3);
$config=[
    'app'=>['key'=>bin2hex(random_bytes(32)),'env'=>'local','timezone'=>'Europe/Rome','url'=>'http://127.0.0.1:18090','name'=>'Bisped'],
    'database'=>['host'=>'127.0.0.1','port'=>3307,'username'=>'root','password'=>$password,'database'=>'bisped_refactor'],
    'whatsapp'=>['phone_number'=>'390000000000'],
    'auth_users'=>[['name'=>'Test','email'=>'test@example.invalid','role'=>'admin','password'=>$secret]]
];
file_put_contents($root.'/.local/environment.json',json_encode(['mysql_root_password'=>$password,'test_admin'=>$secret]));
file_put_contents($root.'/.local/php.ini',"allow_url_fopen=Off\ndisable_functions=mail,curl_exec\nmemory_limit=512M\n");
file_put_contents($root.'/.env.php',"<?php\nreturn ".var_export($config,true).";\n");
$db=new PDO('mysql:host=127.0.0.1;port=3307;dbname=bisped_refactor;charset=utf8mb4','root',$password);
if ($db->query('SHOW TABLES')->fetch()) exit(4);
$db->exec(file_get_contents($root.'/database/schema.sql'));
