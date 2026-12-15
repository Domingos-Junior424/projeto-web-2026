<?php
// Só deixa entrar quem tem login

require __DIR__ . '/../config.php';
require __DIR__ . '/sessao.php';

if (empty($_SESSION['admin'])) {
    header('Location: ' . ADMIN_URL . 'entrar.php');
    exit;
}

if (time() - ($_SESSION['ultima_atividade'] ?? 0) > SESSAO_INATIVIDADE) {
    $_SESSION = [];
    session_destroy();
    session_start();
    $_SESSION['aviso'] = 'A sessão expirou por inatividade. Entre de novo.';
    header('Location: ' . ADMIN_URL . 'entrar.php');
    exit;
}
$_SESSION['ultima_atividade'] = time();

verificarCsrf();
