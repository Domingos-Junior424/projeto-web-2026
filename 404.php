<?php
// Página não encontrada

require __DIR__ . '/inc/funcoes.php';
$restaurante = require __DIR__ . '/inc/restaurante.php';

http_response_code(404);
$paginaAtual    = '';
$tituloPagina   = 'Página não encontrada';
$descricao      = 'Esta página não existe.';
$paginaFicheiro = '';
$semIndexar     = true;
$baseHref       = RAIZ_PUBLICA;
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
<?php require __DIR__ . '/inc/head.php'; ?>
</head>
<body>

<?php require __DIR__ . '/inc/cabecalho.php'; ?>

    <main id="conteudo" class="contentor seccao erro-pagina">
        <p class="etiqueta">Erro 404</p>
        <h1>Esta página não existe</h1>
        <p class="intro">Pode ter sido apagada ou o endereço estar errado. Mas a mesa continua posta.</p>
        <p class="chamada">
            <a href="index.php" class="botao">Voltar ao início</a>
            <a href="ementa.php" class="botao botao--contorno">Ver ementa</a>
        </p>
    </main>

<?php require __DIR__ . '/inc/rodape.php'; ?>

</body>
</html>
