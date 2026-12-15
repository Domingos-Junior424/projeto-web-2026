<?php
// Sobre nós

require __DIR__ . '/inc/funcoes.php';
$restaurante = require __DIR__ . '/inc/restaurante.php';

$paginaAtual    = 'sobre';
$tituloPagina   = 'Sobre nós';
$descricao      = 'Conheça o Sabores da Guiné: receitas das cozinhas de família, feitas devagar, em Coimbra.';
$paginaFicheiro = 'sobre.php';
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
<?php require __DIR__ . '/inc/head.php'; ?>
</head>
<body>

<?php require __DIR__ . '/inc/cabecalho.php'; ?>

    <main id="conteudo" class="contentor seccao">

        <h1>Sobre nós</h1>

        <section class="duas-colunas" aria-labelledby="t-casa">
            <div>
                <h2 id="t-casa">A nossa casa</h2>
                <p>Abrimos para quem tem saudades da Guiné e para quem quer descobri-la. As receitas vêm das cozinhas das nossas famílias e fazem-se como sempre se fizeram: devagar.</p>
                <p>Venha com fome e com tempo. Nós tratamos do resto.</p>
                <p class="chamada chamada--esquerda">
                    <a href="reservas.php" class="botao">Reservar mesa</a>
                    <a href="ementa.php" class="botao botao--contorno">Ver ementa</a>
                </p>
            </div>
            <div class="foto">
                <img src="imagens/sala.jpg" alt="A sala do restaurante, com mesas postas e o nome Sabores da Guiné na parede" width="1024" height="1536" loading="eager">
            </div>
        </section>

        <section class="seccao" aria-labelledby="t-valores">
            <h2 id="t-valores">O que nos guia</h2>
            <div class="grelha-pratos">
                <article class="cartao"><div class="cartao__corpo">
                    <h3>Receitas de família</h3>
                    <p>Cada prato vem de uma cozinha da família e fazemo-lo como nos ensinaram.</p>
                </div></article>
                <article class="cartao"><div class="cartao__corpo">
                    <h3>Feito com calma</h3>
                    <p>Os caldos apuram-se ao lume, sem pressas. É por isso que sabem a casa.</p>
                </div></article>
                <article class="cartao"><div class="cartao__corpo">
                    <h3>Sempre à mesa</h3>
                    <p>Uma sala para partilhar, para quem conhece a Guiné e para quem vem descobrir.</p>
                </div></article>
            </div>
        </section>

        <section class="seccao" aria-labelledby="t-equipa">
            <h2 id="t-equipa">A equipa</h2>
            <div class="duas-colunas">
                <div class="painel">
                    <p class="etiqueta">Na cozinha</p>
                    <h3>Carlita Da Silva</h3>
                    <p>Cuida dos caldos, das grelhas e das receitas que vieram de família.</p>
                </div>
                <div class="painel">
                    <p class="etiqueta">Na sala</p>
                    <h3>Domingos Júnior</h3>
                    <p>Recebe quem chega, trata das mesas e garante que ninguém sai sem querer voltar.</p>
                </div>
            </div>
        </section>

        <section class="seccao duas-colunas" aria-labelledby="t-visita">
            <div class="painel">
                <h2 id="t-visita" class="etiqueta">Visite-nos</h2>
                <address class="info-lista">
                    <p><?= implode('<br>', array_map('e', $restaurante['morada'])) ?></p>
                    <p><a href="tel:<?= e(preg_replace('/\s+/', '', $restaurante['telefone'])) ?>"><?= e($restaurante['telefone']) ?></a></p>
                </address>
                <a href="contatos.php" class="botao botao--pequeno">Como chegar</a>
            </div>
            <div class="painel">
                <h2 class="etiqueta">Horário</h2>
                <dl class="horario">
                    <?php foreach ($restaurante['horario'] as $nome => $horas): ?>
                        <div><dt><?= e($nome) ?></dt><dd><?= e($horas) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </div>
        </section>

    </main>

<?php require __DIR__ . '/inc/rodape.php'; ?>

</body>
</html>
