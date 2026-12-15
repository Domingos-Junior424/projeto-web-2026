<?php
// Galeria de fotografias

require __DIR__ . '/inc/funcoes.php';
$restaurante = require __DIR__ . '/inc/restaurante.php';

$fotos  = [];
$erroBd = '';
try {
    require __DIR__ . '/bd/ligacao.php';
    $fotos = $bd->query('SELECT * FROM galeria ORDER BY ordem, id')->fetchAll();
} catch (RuntimeException | PDOException $erro) {
    $erroBd = 'De momento não conseguimos mostrar a galeria. Tente de novo daqui a pouco.';
}

$paginaAtual    = 'galeria';
$tituloPagina   = 'Galeria';
$descricao      = 'Fotografias do Sabores da Guiné: a sala, os pratos e as sobremesas da cozinha guineense.';
$paginaFicheiro = 'galeria.php';
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
<?php require __DIR__ . '/inc/head.php'; ?>
    <?php if (count($fotos) > 0): ?><script src="js/galeria.js" defer></script><?php endif; ?>
</head>
<body>

<?php require __DIR__ . '/inc/cabecalho.php'; ?>

    <main id="conteudo" class="contentor seccao">

        <h1>Galeria</h1>
        <p class="intro">A casa, os pratos e o que sai da cozinha.</p>

        <?php if ($erroBd !== ''): ?>
            <p class="aviso"><?= e($erroBd) ?></p>
        <?php elseif (count($fotos) === 0): ?>
            <p class="aviso">Ainda não há fotografias. Volte em breve.</p>
        <?php else: ?>
            <ul class="galeria" aria-label="Fotografias">
                <?php foreach ($fotos as $i => $foto): ?>
                    <li>
                        <button type="button" class="galeria__item" data-indice="<?= $i ?>"
                                data-grande="<?= e($foto['imagem']) ?>" data-titulo="<?= e($foto['titulo']) ?>" data-legenda="<?= e($foto['legenda']) ?>"
                                aria-label="Ampliar: <?= e($foto['titulo']) ?>">
                            <img src="<?= e(urlMiniatura($foto['imagem'])) ?>" alt="<?= e($foto['titulo']) ?>" loading="<?= $i < 4 ? 'eager' : 'lazy' ?>" decoding="async">
                            <span class="galeria__titulo"><?= e($foto['titulo']) ?></span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- Fotografia em grande -->
            <dialog id="visualizador" class="visualizador" aria-label="Fotografia ampliada">
                <figure>
                    <img id="visualizador-imagem" src="" alt="">
                    <figcaption><strong id="visualizador-titulo"></strong> <span id="visualizador-legenda"></span></figcaption>
                </figure>
                <button type="button" class="visualizador__botao visualizador__fechar" id="visualizador-fechar" aria-label="Fechar">✕</button>
                <button type="button" class="visualizador__botao visualizador__anterior" id="visualizador-anterior" aria-label="Fotografia anterior">‹</button>
                <button type="button" class="visualizador__botao visualizador__seguinte" id="visualizador-seguinte" aria-label="Fotografia seguinte">›</button>
            </dialog>
        <?php endif; ?>

        <p class="chamada"><a href="reservas.php" class="botao">Reservar mesa</a></p>
    </main>

<?php require __DIR__ . '/inc/rodape.php'; ?>

</body>
</html>
