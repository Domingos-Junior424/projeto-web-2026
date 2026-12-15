<?php
// Ligação à base de dados

require_once __DIR__ . '/../../bd/requisitos.php';

// O PDO precisa do driver SQLite. Sem ele aparece "could not find driver".
if (!extension_loaded('pdo_sqlite')) {
    throw new RuntimeException(explicarExtensoes(array_values(array_intersect(extensoesEmFalta(), ['pdo_sqlite', 'sqlite3'])) ?: ['pdo_sqlite']));
}

$caminhoBd = __DIR__ . '/../../bd/sabores.sqlite';

// Sem esta verificação, o PDO criava um ficheiro vazio no lugar da base.
if (!file_exists($caminhoBd)) {
    throw new RuntimeException('A base de dados não existe. Na pasta do site, corra: php bd/criar-bd.php');
}

$bd = new PDO('sqlite:' . $caminhoBd, null, null, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$bd->exec('PRAGMA foreign_keys = ON');
