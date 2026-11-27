<?php
session_start();
function esc($s){return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');}
$msg=''; $rows=[];
try {
$root=dirname(__DIR__);
$db=new PDO('sqlite:'.$root.'/databaze/slayworld.db',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec('PRAGMA busy_timeout = 5000');
$db->exec(file_get_contents($root.'/databaze/schema.sql'));
if ($_SERVER['REQUEST_METHOD']==='POST') {
 $action=$_POST['action']??''; $name=trim($_POST['name']??''); $pass=$_POST['password']??'';
 if ($action==='logout') {session_unset();}
 elseif ($action==='register' && strlen($name)>=1 && strlen($name)<=32 && strlen($pass)>=8){$q=$db->prepare('INSERT INTO hraci(prezdivka,heslo_hash) VALUES(?,?)');$q->execute([$name,password_hash($pass,PASSWORD_DEFAULT)]);$msg='Registrace hotová.';}
 elseif ($action==='login') {$q=$db->prepare('SELECT * FROM hraci WHERE prezdivka=?');$q->execute([$name]);$u=$q->fetch();if($u && password_verify($pass,$u['heslo_hash'])){session_regenerate_id(true);$_SESSION['name']=$u['prezdivka'];}else{$msg='Neplatné přihlašovací údaje.';}}
 else {$msg='Zadej přezdívku a heslo alespoň 8 znaků.';}
}
$rows=$db->query('SELECT h.prezdivka,v.skore,v.cas_hry FROM vysledky v JOIN hraci h ON h.id=v.hrac_id ORDER BY v.skore DESC LIMIT 20')->fetchAll();
} catch (PDOException $e){$msg='Databáze nedostupná nebo přezdívka již existuje.';}
?>
<!doctype html><html lang="cs"><head><meta charset="utf-8"><title>SLAYWORLD</title><link rel="stylesheet" href="style.css"></head><body><header><h1>SLAYWORLD</h1><nav><a href="#hra">Hra</a> <a href="#ucet">Účet</a> <a href="#rank">Žebříček</a></nav></header><main><section id="hra"><h2>Arkádové bludiště</h2><p>Vyhýbej se soupeřům, sbírej předměty a překonej rekord. Ovládání WASD nebo šipkami.</p></section><section id="ucet"><h2>Účet</h2><p><?=esc($msg)?></p><?php if(isset($_SESSION['name'])): ?><p>Přihlášen: <?=esc($_SESSION['name'])?></p><form method="post"><button name="action" value="logout">Odhlásit</button></form><?php else: ?><form method="post"><input name="name" placeholder="Přezdívka" maxlength="32" required><input name="password" type="password" placeholder="Heslo" required><button name="action" value="login">Přihlásit</button><button name="action" value="register">Registrovat</button></form><?php endif; ?></section><section id="rank"><h2>Žebříček</h2><table><tr><th>Hráč</th><th>Skóre</th><th>Čas (s)</th></tr><?php foreach($rows as $r): ?><tr><td><?=esc($r['prezdivka'])?></td><td><?=esc($r['skore'])?></td><td><?=esc($r['cas_hry'])?></td></tr><?php endforeach; ?></table></section></main></body></html>
