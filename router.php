<?php
// Só para o servidor do PHP: php -S localhost:8000 router.php
// Faz o mesmo que o .htaccess faz no Apache

$caminho = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

if (preg_match('#^/(bd|inc)(/|$)|^/admin/(inc/|config\.php|css/(input|tema)\.css|tailwind)|\.(sqlite|sql|md|log)$|/\.#i', $caminho)) {
    http_response_code(403);
    exit('Acesso negado.');
}

if ($caminho === '/robots.txt')  { require __DIR__ . '/robots.php';  return true; }
if ($caminho === '/sitemap.xml') { require __DIR__ . '/sitemap.php'; return true; }

$ficheiro = __DIR__ . $caminho;
if ($caminho === '/' || is_file($ficheiro) || is_dir($ficheiro)) {
    return false;
}

require __DIR__ . '/404.php';
return true;
