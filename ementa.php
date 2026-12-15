<?php
// Ementa

require __DIR__ . '/inc/funcoes.php';
$restaurante = require __DIR__ . '/inc/restaurante.php';

$tituloPagina   = 'Ementa';
$descricao      = 'A ementa do Sabores da Guiné: sopas, entradas, pratos principais, sobremesas e bebidas da cozinha guineense.';
$paginaFicheiro = 'ementa.php';
$paginaAtual = 'ementa';
$categorias  = [];
$pratos      = [];
$idPratoDia  = null;
$idSopaDia   = null;
$erroBd      = '';

try {
    require __DIR__ . '/bd/ligacao.php';

    $categorias = $bd->query('SELECT id, nome FROM categorias ORDER BY ordem, nome')->fetchAll();
    $pratos = $bd->query('SELECT p.*, c.nome AS categoria
                          FROM pratos p JOIN categorias c ON c.id = p.categoria_id
                          ORDER BY c.ordem, c.nome, p.nome')->fetchAll();

    // Para marcar o prato e a sopa de hoje
    $idPratoDia = destaqueDoDia($bd, 'prato', hoje())['id'] ?? null;
    $idSopaDia  = destaqueDoDia($bd, 'sopa', hoje())['id'] ?? null;
} catch (RuntimeException | PDOException $erro) {
    $erroBd = 'De momento não conseguimos mostrar a ementa. Tente de novo daqui a pouco.';
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
<?php require __DIR__ . '/inc/head.php'; ?>
    <?php if ($erroBd === ''): ?><script src="js/ementa.js" defer></script><?php endif; ?>
</head>
<body>

<?php require __DIR__ . '/inc/cabecalho.php'; ?>

    <main id="conteudo" class="contentor seccao">

        <h1>Ementa</h1>
        <p class="intro">Pratos tradicionais da cozinha guineense, feitos com calma.</p>

        <?php if ($erroBd !== ''): ?>
            <p class="aviso"><?= e($erroBd) ?></p>
        <?php else: ?>
        <div class="ementa-layout">

            <!-- Pesquisa e categorias -->
            <aside class="filtros painel" aria-label="Pesquisar e filtrar">
                <label for="pesquisa" class="filtros__titulo">Pesquisar prato</label>
                <input type="search" id="pesquisa" placeholder="ex.: frango, amendoim…">

                <p class="filtros__titulo">Categorias</p>
                <div class="filtros__categorias">
                    <button type="button" class="chip" data-filtro="todos" aria-pressed="true">Todos</button>
                    <?php foreach ($categorias as $categoria): ?>
                        <button type="button" class="chip" data-filtro="<?= (int) $categoria['id'] ?>" aria-pressed="false"><?= e($categoria['nome']) ?></button>
                    <?php endforeach; ?>
                </div>
            </aside>

            <!-- Lista de pratos -->
            <section aria-labelledby="t-lista">
                <h2 id="t-lista" class="sr-only">Lista de pratos</h2>

                <?php if (count($pratos) === 0): ?>
                    <p class="aviso">A ementa está a ser atualizada. Volte daqui a pouco.</p>
                <?php endif; ?>

                <div class="grelha-pratos">
                    <?php foreach ($pratos as $prato): ?>
                        <?php $imagem = urlImagem($prato['imagem']); ?>
                        <article class="cartao prato" data-categoria="<?= (int) $prato['categoria_id'] ?>">
                            <?php if ($imagem !== null): ?>
                                <img src="<?= e($imagem) ?>" alt="<?= e($prato['nome']) ?>" loading="lazy">
                            <?php endif; ?>
                            <div class="cartao__corpo">
                                <p class="etiqueta"><?= e($prato['categoria']) ?></p>
                                <h3><?= e($prato['nome']) ?></h3>
                                <?php if ((int) $prato['id'] === $idPratoDia): ?>
                                    <p class="selo">Prato do dia</p>
                                <?php elseif ((int) $prato['id'] === $idSopaDia): ?>
                                    <p class="selo">Sopa do dia</p>
                                <?php endif; ?>
                                <p><?= e($prato['descricao']) ?></p>
                                <?php if ($prato['ingredientes'] !== ''): ?>
                                    <p class="ingredientes"><strong>Leva:</strong> <?= e($prato['ingredientes']) ?></p>
                                <?php endif; ?>
                                <div class="cartao__rodape"><span class="preco"><?= preco((float) $prato['preco']) ?></span></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <!-- Aparece só quando não há resultados -->
                <p id="sem-resultados" class="aviso" hidden>
                    Não encontrámos nenhum prato com essa pesquisa. Experimente outra palavra ou escolha “Todos”.
                </p>
            </section>
        </div>
        <?php endif; ?>

    </main>

<?php require __DIR__ . '/inc/rodape.php'; ?>

</body>
</html>
