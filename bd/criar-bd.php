<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script só corre no terminal: php bd/criar-bd.php');
}

date_default_timezone_set('Europe/Lisbon');

// Antes de começar, confirma que o PHP tem o que é preciso
require __DIR__ . '/requisitos.php';
$emFalta = extensoesEmFalta();
if ($emFalta !== []) {
    fwrite(STDERR, 'ERRO: ' . explicarExtensoes($emFalta) . PHP_EOL);
    exit(1);
}

try {
    $bd = new PDO('sqlite:' . __DIR__ . '/sabores.sqlite');
    $bd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $bd->exec('PRAGMA foreign_keys = ON');

    // exec() aceita vários comandos SQL separados por ponto e vírgula
    $bd->exec(file_get_contents(__DIR__ . '/esquema.sql'));
    $bd->exec(file_get_contents(__DIR__ . '/dados.sql'));

    // Prato do dia e sopa do dia de hoje, para a página inicial já mostrar algo
    $hoje = date('Y-m-d');
    $consulta = $bd->prepare('INSERT INTO destaques_dia (data, tipo, prato_id) VALUES (:data, :tipo, :prato)');
    $consulta->execute(['data' => $hoje, 'tipo' => 'prato', 'prato' => 5]); // Caldo de mancarra
    $consulta->execute(['data' => $hoje, 'tipo' => 'sopa',  'prato' => 1]); // Sopa de legumes

    $categorias = $bd->query('SELECT COUNT(*) FROM categorias')->fetchColumn();
    $pratos     = $bd->query('SELECT COUNT(*) FROM pratos')->fetchColumn();
    echo "Base de dados criada: $categorias categorias e $pratos pratos." . PHP_EOL;
} catch (PDOException $erro) {
    fwrite(STDERR, 'Erro ao criar a base de dados: ' . $erro->getMessage() . PHP_EOL);
    exit(1);
}
