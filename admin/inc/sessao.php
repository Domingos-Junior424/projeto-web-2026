<?php
// Sessão do admin e token CSRF

require __DIR__ . '/../../inc/funcoes.php';

$pastaAdmin    = realpath(__DIR__ . '/..');
$pastaServidor = realpath($_SERVER['DOCUMENT_ROOT']);
$caminhoAdmin  = str_replace('\\', '/', substr($pastaAdmin, strlen($pastaServidor)));

define('ADMIN_URL', rtrim($caminhoAdmin, '/') . '/');
define('RAIZ_URL', rtrim(str_replace('\\', '/', dirname(ADMIN_URL)), '/') . '/');

header('Cache-Control: no-store');

ini_set('session.use_strict_mode', '1');
session_name('sabores_admin');
session_set_cookie_params([
    'path'     => ADMIN_URL,
    'httponly' => true,
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();


function tokenCsrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . tokenCsrf() . '">';
}

function verificarCsrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST'
        && !hash_equals(tokenCsrf(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Pedido inválido ou expirado. Volte atrás, atualize a página e tente de novo.');
    }
}
