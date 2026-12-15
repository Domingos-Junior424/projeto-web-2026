<?php
// Ligação à base de dados (fica a variável $bd)

require_once __DIR__ . '/requisitos.php';

// O PDO precisa do driver SQLite. Sem ele aparece "could not find driver".
if (!extension_loaded('pdo_sqlite')) {
    $mensagem = explicarExtensoes(array_values(array_intersect(extensoesEmFalta(), ['pdo_sqlite', 'sqlite3'])) ?: ['pdo_sqlite']);
    error_log('[Sabores] ' . $mensagem);
    throw new RuntimeException($mensagem);
}

$ficheiro = __DIR__ . '/sabores.sqlite';

// Sem esta verificação, o PDO criava um ficheiro vazio no lugar da base.
if (!file_exists($ficheiro)) {
    throw new RuntimeException('A base de dados ainda não foi criada. Corra: php bd/criar-bd.php');
}

$bd = new PDO('sqlite:' . $ficheiro, null, null, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$bd->exec('PRAGMA foreign_keys = ON');
