<?php
// ROUTEUR PHP : utilisé par le serveur PHP intégré et les pages privées.
// Un nouveau serveur peut remplacer cette protection par son propre middleware/session.

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$privatePages = ['/index.php','/product.php','/bag.php','/checkout.php','/orders.php','/logs.php'];
if (in_array($path, $privatePages, true)) {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (empty($_SESSION['user'])) { header('Location: /login.php'); exit; }
}
$file = __DIR__ . ($path === '/' ? '/index.php' : $path);
if ($path === '/') {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (empty($_SESSION['user'])) { header('Location: /login.php'); exit; }
}
if (is_file($file)) {
    $extension = pathinfo($file, PATHINFO_EXTENSION);
    if ($extension === 'php') { require $file; return true; }
    $types=['css'=>'text/css','js'=>'application/javascript','jpg'=>'image/jpeg','png'=>'image/png','svg'=>'image/svg+xml'];
    if(isset($types[$extension])) header('Content-Type: '.$types[$extension]);
    readfile($file); return true;
}
http_response_code(404); echo 'Not found';
