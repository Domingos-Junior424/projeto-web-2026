<?php
// Funções dos formulários públicos (reservas e contacto)

session_name('sabores_site');
session_set_cookie_params([
    'path'     => RAIZ_PUBLICA,
    'httponly' => true,
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

function tokenSite(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function camposSeguranca(): string
{
    return '<input type="hidden" name="csrf" value="' . tokenSite() . '">'
         . '<div class="isco" aria-hidden="true"><label>Não preencher <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
}

// O pedido é válido? (token certo e isco vazio)
function pedidoValido(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST'
        && hash_equals(tokenSite(), (string) ($_POST['csrf'] ?? ''))
        && trim((string) ($_POST['website'] ?? '')) === '';
}

// Texto de um campo: sem espaços nas pontas, sem caracteres de controlo.
function campoTexto(string $nome): string
{
    $texto = trim((string) ($_POST[$nome] ?? ''));
    return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $texto) ?? '';
}

// Telefone: aceita +, espaços, pontos e hífenes; tem de ter 9 a 15 algarismos.
function telefoneValido(string $telefone): bool
{
    $algarismos = preg_replace('/\D/', '', $telefone);
    return preg_match('/^\+?[\d\s.\-()]+$/', $telefone) === 1 && strlen($algarismos) >= 9 && strlen($algarismos) <= 15;
}

// Classes de um campo, com ou sem erro
function ariaCampo(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? ' aria-invalid="true" aria-describedby="erro-' . $campo . '"' : '';
}

function erroDoCampo(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? '<p class="campo__erro" id="erro-' . $campo . '">' . e($erros[$campo]) . '</p>' : '';
}
