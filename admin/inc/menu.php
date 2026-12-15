<?php
// Menu lateral

$paginaAtual = $paginaAtual ?? '';

$classeAtiva  = 'bg-escuro-realce text-white font-medium';
$classeNormal = 'text-green-100 hover:bg-escuro-realce hover:text-white';

$opcoes = [
    'painel'     => ['',                 'Painel'],
    'reservas'   => ['reservas.php',     'Reservas'],
    'mensagens'  => ['mensagens.php',    'Mensagens'],
    'pratos'     => ['pratos.php',       'Pratos'],
    'categorias' => ['categorias.php',   'Categorias'],
    'dia'        => ['prato-do-dia.php', 'Prato do dia'],
    'galeria'    => ['galeria.php',      'Galeria'],
];
?>
<aside class="bg-escuro text-white flex flex-col md:sticky md:top-0 md:h-screen">

  <div class="px-5 py-4 md:py-5 border-b border-escuro-realce">
    <span class="block font-titulo text-2xl font-bold tracking-tight">Sabores da Guiné</span>
    <span class="block text-xs uppercase tracking-widest text-green-200">administração</span>
  </div>

  <nav aria-label="Administração" class="md:flex-1 md:overflow-y-auto px-3 py-3 md:py-4">
    <ul class="flex flex-wrap md:flex-col gap-1 text-sm">
      <?php foreach ($opcoes as $chave => [$ficheiro, $texto]): ?>
        <li>
          <a href="<?= ADMIN_URL . $ficheiro ?>"
             class="block rounded px-3 py-2 <?= $paginaAtual === $chave ? $classeAtiva : $classeNormal ?>"
             <?= $paginaAtual === $chave ? 'aria-current="page"' : '' ?>><?= $texto ?></a>
        </li>
      <?php endforeach; ?>
      <li class="md:mt-3 md:border-t md:border-escuro-realce md:pt-3">
        <a href="<?= RAIZ_URL ?>index.php" target="_blank" rel="noopener"
           class="block rounded px-3 py-2 <?= $classeNormal ?>">Ver o site ↗</a>
      </li>
    </ul>
  </nav>

  <form action="<?= ADMIN_URL ?>sair.php" method="post" class="px-3 py-3 md:py-4 border-t border-escuro-realce">
    <?= campoCsrf() ?>
    <button type="submit" class="w-full rounded px-3 py-2 text-left text-sm text-green-100 hover:bg-escuro-realce hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">
      Terminar sessão
    </button>
  </form>

</aside>
