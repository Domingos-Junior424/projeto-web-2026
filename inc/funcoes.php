<?php
// Funções usadas em todo o site

date_default_timezone_set('Europe/Lisbon');

// Endereço da raiz do site (ex.: "/")
$_raiz = realpath(__DIR__ . '/..');
$_servidor = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
define('RAIZ_PUBLICA', ($_servidor !== false && $_raiz !== false)
    ? rtrim(str_replace('\\', '/', substr($_raiz, strlen($_servidor))), '/') . '/'
    : '/');
unset($_raiz, $_servidor);

require __DIR__ . '/erros.php';

// Versões simples, para quando o PHP não tem mbstring
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $texto): int { return (int) preg_match_all('/./us', $texto); }
}
if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $texto): string { return strtolower($texto); }
}

// Cabeçalhos de segurança
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function preco(float $valor): string
{
    return number_format($valor, 2, ',', ' ') . ' €';
}

function urlImagem(?string $imagem, string $prefixo = ''): ?string
{
    return ($imagem === null || $imagem === '') ? null : $prefixo . $imagem;
}

function hoje(): string
{
    return date('Y-m-d');
}

function destaqueDoDia(PDO $bd, string $tipo, string $data): ?array
{
    $consulta = $bd->prepare('SELECT p.*, c.nome AS categoria
                              FROM destaques_dia d
                              JOIN pratos p ON p.id = d.prato_id
                              JOIN categorias c ON c.id = p.categoria_id
                              WHERE d.data = :data AND d.tipo = :tipo');
    $consulta->execute(['data' => $data, 'tipo' => $tipo]);
    $prato = $consulta->fetch();
    if ($prato !== false) {
        $prato['automatico'] = false;
        return $prato;
    }

    $coluna = $tipo === 'sopa' ? 'e_sopa' : 'pode_prato_dia';
    $candidatos = $bd->query("SELECT p.*, c.nome AS categoria
                              FROM pratos p JOIN categorias c ON c.id = p.categoria_id
                              WHERE p.$coluna = 1 ORDER BY p.id")->fetchAll();
    if (count($candidatos) === 0) {
        return null;
    }

    $dias   = intdiv((int) strtotime($data . ' 12:00:00 UTC'), 86400);
    $prato  = $candidatos[$dias % count($candidatos)];
    $prato['automatico'] = true;
    return $prato;
}


// Endereço completo do site, para o SEO (canonical, sitemap, Open Graph): "https://exemplo.pt/"
function urlBase(): string
{
    $https  = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $anfitriao = preg_replace('/[^a-zA-Z0-9.:\-\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return ($https ? 'https' : 'http') . '://' . $anfitriao . RAIZ_PUBLICA;
}

function urlMiniatura(string $imagem): string
{
    return str_starts_with($imagem, 'uploads/galeria/') ? preg_replace('/\.jpg$/', '-mini.jpg', $imagem) : $imagem;
}

function ipCliente(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '?';
}

// Já passou o limite de pedidos deste tipo?
function limiteExcedido(PDO $bd, string $tipo, int $max, int $janela): bool
{
    $bd->prepare('DELETE FROM tentativas WHERE criado_em < :limite')->execute(['limite' => time() - $janela - 86400]);
    $consulta = $bd->prepare('SELECT COUNT(*) FROM tentativas WHERE tipo = :tipo AND ip = :ip AND criado_em >= :desde');
    $consulta->execute(['tipo' => $tipo, 'ip' => ipCliente(), 'desde' => time() - $janela]);
    return (int) $consulta->fetchColumn() >= $max;
}

function registarTentativa(PDO $bd, string $tipo): void
{
    $bd->prepare('INSERT INTO tentativas (tipo, ip, criado_em) VALUES (:tipo, :ip, :agora)')
       ->execute(['tipo' => $tipo, 'ip' => ipCliente(), 'agora' => time()]);
}

function limparTentativas(PDO $bd, string $tipo): void
{
    $bd->prepare('DELETE FROM tentativas WHERE tipo = :tipo AND ip = :ip')->execute(['tipo' => $tipo, 'ip' => ipCliente()]);
}

function horasDeReserva(array $restaurante): array
{
    $passo = $restaurante['reservas']['passo_minutos'] * 60;
    $horas = [];
    foreach ($restaurante['servicos'] as $chave => $servico) {
        $horas[$chave] = [];
        for ($t = strtotime('1970-01-01 ' . $servico['abre'] . ' UTC'); $t <= strtotime('1970-01-01 ' . $servico['ultima'] . ' UTC'); $t += $passo) {
            $horas[$chave][] = gmdate('H:i', $t);
        }
    }
    return $horas;
}

function lerData(string $texto): ?DateTimeImmutable
{
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
    return ($data !== false && $data->format('Y-m-d') === $texto) ? $data : null;
}

const DIAS_SEMANA = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
