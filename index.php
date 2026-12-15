<?php
// Página inicial

require __DIR__ . '/inc/funcoes.php';
$restaurante = require __DIR__ . '/inc/restaurante.php';

$tituloPagina   = '';
$descricao      = 'Restaurante de cozinha guineense em Coimbra. Veja o prato do dia, a sopa do dia, a ementa, o horário e reserve mesa.';
$paginaFicheiro = '';
$paginaAtual = 'inicio';

// Dados para o Google (JSON-LD)
$aberto = [];
foreach ($restaurante['servicos'] as $servico) {
    $aberto[] = [
        '@type' => 'OpeningHoursSpecification',
        'dayOfWeek' => ['Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
        'opens' => $servico['abre'], 'closes' => $servico['fecha'],
    ];
}
$dadosEstruturados = [
    '@context' => 'https://schema.org',
    '@type' => 'Restaurant',
    'name' => $restaurante['nome'],
    'servesCuisine' => 'Guineense',
    'url' => urlBase(),
    'image' => urlBase() . 'imagens/sala.jpg',
    'telephone' => $restaurante['telefone'],
    'email' => $restaurante['email'],
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $restaurante['morada'][0], 'postalCode' => '3045-116', 'addressLocality' => 'Coimbra', 'addressCountry' => 'PT'],
    'openingHoursSpecification' => $aberto,
    'acceptsReservations' => true,
    'hasMenu' => urlBase() . 'ementa.php',
];
$pratoDoDia  = null;
$sopaDoDia   = null;
$erroBd      = '';

try {
    require __DIR__ . '/bd/ligacao.php';
    $pratoDoDia = destaqueDoDia($bd, 'prato', hoje());
    $sopaDoDia  = destaqueDoDia($bd, 'sopa', hoje());
} catch (RuntimeException | PDOException $erro) {
    $erroBd = 'De momento não conseguimos mostrar o prato do dia. Veja a ementa ou contacte-nos.';
}

// Cartão do prato do dia ou da sopa do dia
function cartaoDoDia(?array $prato, string $rotulo): void
{
    if ($prato === null) {
        return;
    }
    $imagem = urlImagem($prato['imagem']);
    ?>
                <article class="cartao cartao--dia">
                    <?php if ($imagem !== null): ?>
                        <img src="<?= e($imagem) ?>" alt="<?= e($prato['nome']) ?>">
                    <?php endif; ?>
                    <div class="cartao__corpo">
                        <p class="etiqueta"><?= e($rotulo) ?></p>
                        <h3><?= e($prato['nome']) ?></h3>
                        <p><?= e($prato['descricao']) ?></p>
                        <div class="cartao__rodape">
                            <span class="preco"><?= preco((float) $prato['preco']) ?></span>
                            <a href="ementa.php" class="botao botao--pequeno">Ver ementa</a>
                        </div>
                    </div>
                </article>
    <?php
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
<?php require __DIR__ . '/inc/head.php'; ?>
</head>
<body>

<?php require __DIR__ . '/inc/cabecalho.php'; ?>

    <main id="conteudo">

        <!-- Logótipo -->
        <section class="abertura" aria-labelledby="t-abertura">
            <img src="imagens/logo.jpg" alt="Logótipo do Sabores da Guiné: panela de barro a fumegar, com o mapa e as cores da Guiné-Bissau" class="abertura__logo">
            <h1 id="t-abertura" class="abertura__titulo">Sabores da Guiné</h1>
        </section>

        <section class="contentor hero">
            <div class="hero__texto">
                <h2>Cheira a Guiné. Entre e sente-se.</h2>
                <p>Cheiro de caldo ao lume, frango a chiar na grelha e uma sala onde se come devagar e se fica mais um bocadinho.</p>
                <div class="hero__botoes">
                    <a href="reservas.php" class="botao">Reservar mesa</a>
                    <a href="ementa.php" class="botao botao--contorno">Ver ementa</a>
                </div>
            </div>
            <img src="imagens/sala.jpg" alt="Sala do restaurante, com mesas postas" width="1024" height="1536" fetchpriority="high">
        </section>

        <!-- Prato do dia e sopa do dia -->
        <section class="contentor seccao" aria-labelledby="t-hoje">
            <div class="seccao__cabecalho">
                <h2 id="t-hoje">Hoje na cozinha</h2>
                <a href="ementa.php">Ver ementa completa</a>
            </div>

            <?php if ($erroBd !== ''): ?>
                <p class="aviso"><?= e($erroBd) ?></p>
            <?php elseif ($pratoDoDia === null && $sopaDoDia === null): ?>
                <p class="aviso">Ainda não definimos o prato do dia. Veja a ementa completa.</p>
            <?php else: ?>
                <div class="grelha-dia">
                    <?php cartaoDoDia($pratoDoDia, 'Prato do dia'); ?>
                    <?php cartaoDoDia($sopaDoDia, 'Sopa do dia'); ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="contentor seccao duas-colunas" aria-labelledby="t-horario">
            <div class="painel">
                <h2 id="t-horario" class="etiqueta">Horário</h2>
                <dl class="horario">
                    <?php foreach ($restaurante['horario'] as $nome => $horas): ?>
                        <div><dt><?= e($nome) ?></dt><dd><?= e($horas) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </div>

            <div class="painel">
                <h2 class="etiqueta">Onde estamos</h2>
                <address class="info-lista">
                    <p><?= implode('<br>', array_map('e', $restaurante['morada'])) ?></p>
                    <p><a href="tel:<?= e(preg_replace('/\s+/', '', $restaurante['telefone'])) ?>"><?= e($restaurante['telefone']) ?></a></p>
                </address>
                <a href="contatos.php" class="botao botao--pequeno">Como chegar</a>
            </div>
        </section>

    </main>

<?php require __DIR__ . '/inc/rodape.php'; ?>

</body>
</html>
