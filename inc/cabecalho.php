<?php
// Cabeçalho e menu

$paginaAtual = $paginaAtual ?? '';
$ligacoes = [
    'inicio'   => ['index.php',    'Início'],
    'ementa'   => ['ementa.php',   'Ementa'],
    'galeria'  => ['galeria.php',  'Galeria'],
    'sobre'    => ['sobre.php',    'Sobre nós'],
    'contatos' => ['contatos.php', 'Contatos'],
    'reservas' => ['reservas.php', 'Reservar'],
];
?>
    <a href="#conteudo" class="saltar">Saltar para o conteúdo</a>

    <header class="cabecalho">
        <div class="contentor cabecalho__interior">
            <a href="index.php" class="logo">
                <img src="imagens/logo-icone.jpg" alt="" width="40" height="40" class="logo__imagem">
                <span>Sabores da Guiné</span>
            </a>

            <!-- Botão do menu (só no telemóvel) -->
            <button type="button" id="menu-botao" class="menu-botao" aria-expanded="false" aria-controls="menu-principal">
                <span id="menu-icone" aria-hidden="true">☰</span><span class="sr-only">Menu</span>
            </button>

            <nav id="menu-principal" class="menu" aria-label="Principal">
                <ul>
                    <?php foreach ($ligacoes as $chave => [$endereco, $texto]): ?>
                        <li><a href="<?= $endereco ?>"<?= $chave === 'reservas' ? ' class="menu__reservar"' : '' ?><?= $paginaAtual === $chave ? ' aria-current="page"' : '' ?>><?= $texto ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>
    </header>
