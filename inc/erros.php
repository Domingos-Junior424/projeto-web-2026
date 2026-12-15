<?php
// Página de erro 500

define('MODO_DEBUG', getenv('SABORES_DEBUG') === '1');
ini_set('display_errors', MODO_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Página de erro que não depende da base de dados
function paginaErro(int $codigo, string $titulo, string $texto, string $detalhe = ''): void
{
    if (!headers_sent()) {
        http_response_code($codigo);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="pt-PT"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
       . '<title>' . htmlspecialchars($titulo) . ' · Sabores da Guiné</title>'
       . '<style>body{font:1rem/1.6 system-ui,sans-serif;background:#fff8e7;color:#2a2118;margin:0;display:grid;place-items:center;min-height:100vh;padding:1rem}'
       . 'main{max-width:30rem;text-align:center}h1{font-family:Georgia,serif;color:#1e5631}a{color:#b3261e;font-weight:700}pre{text-align:left;overflow:auto;background:#fff;padding:1rem;font-size:.8rem}</style>'
       . '</head><body><main><h1>' . htmlspecialchars($titulo) . '</h1><p>' . htmlspecialchars($texto) . '</p>'
       . '<p><a href="' . htmlspecialchars(RAIZ_PUBLICA) . '">Voltar ao início</a></p>'
       . ($detalhe !== '' && MODO_DEBUG ? '<pre>' . htmlspecialchars($detalhe) . '</pre>' : '')
       . '</main></body></html>';
}

set_exception_handler(function (Throwable $erro): void {
    error_log('[Sabores] ' . get_class($erro) . ': ' . $erro->getMessage() . ' em ' . $erro->getFile() . ':' . $erro->getLine());
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    paginaErro(500, 'Algo correu mal', 'Tivemos um problema do nosso lado. Tente de novo daqui a pouco ou ligue-nos.', (string) $erro);
});
