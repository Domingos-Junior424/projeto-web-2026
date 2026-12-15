<?php
// Painel do admin

require __DIR__ . '/inc/so-admin.php';

$paginaAtual = 'painel';
$titulo      = 'Painel';
$erroBd      = '';
$pratoDia    = $sopaDia = null;
$totais      = ['pratos' => 0, 'categorias' => 0, 'pendentes' => 0, 'hoje' => 0, 'mensagens' => 0];

try {
    require __DIR__ . '/inc/ligacao.php';
    $pratoDia = destaqueDoDia($bd, 'prato', hoje());
    $sopaDia  = destaqueDoDia($bd, 'sopa', hoje());
    $totais['pratos']     = (int) $bd->query('SELECT COUNT(*) FROM pratos')->fetchColumn();
    $totais['categorias'] = (int) $bd->query('SELECT COUNT(*) FROM categorias')->fetchColumn();

    $consulta = $bd->prepare("SELECT COUNT(*) FROM reservas WHERE estado = 'pendente' AND data >= :hoje");
    $consulta->execute(['hoje' => hoje()]);
    $totais['pendentes'] = (int) $consulta->fetchColumn();
    $consulta = $bd->prepare("SELECT COALESCE(SUM(pessoas), 0) FROM reservas WHERE data = :hoje AND estado <> 'cancelada'");
    $consulta->execute(['hoje' => hoje()]);
    $totais['hoje'] = (int) $consulta->fetchColumn();
    $totais['mensagens'] = (int) $bd->query('SELECT COUNT(*) FROM mensagens WHERE lida = 0')->fetchColumn();
} catch (RuntimeException | PDOException $e) {
    $erroBd = 'Não foi possível ler a base de dados. ' . $e->getMessage();
}

require __DIR__ . '/inc/topo.php';
?>
      <h1 class="font-titulo text-3xl font-bold tracking-tight">Painel</h1>
      <p class="mt-1 text-slate-600">Hoje é <?= date('d/m/Y') ?>.</p>

      <?php if ($erroBd !== ''): ?>
        <p class="mt-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><?= e($erroBd) ?></p>
      <?php else: ?>
        <div class="mt-6 grid gap-4 sm:grid-cols-3">
          <a href="reservas.php?ver=pendentes" class="rounded-lg border bg-white p-5 hover:bg-slate-50 <?= $totais['pendentes'] > 0 ? 'border-marca' : 'border-slate-200' ?>">
            <span class="block text-xs font-medium uppercase tracking-wider text-slate-500">Reservas por confirmar</span>
            <span class="mt-2 block font-titulo text-3xl font-bold"><?= $totais['pendentes'] ?></span>
          </a>
          <a href="reservas.php?ver=proximas" class="rounded-lg border border-slate-200 bg-white p-5 hover:bg-slate-50">
            <span class="block text-xs font-medium uppercase tracking-wider text-slate-500">Pessoas reservadas hoje</span>
            <span class="mt-2 block font-titulo text-3xl font-bold"><?= $totais['hoje'] ?></span>
          </a>
          <a href="mensagens.php" class="rounded-lg border bg-white p-5 hover:bg-slate-50 <?= $totais['mensagens'] > 0 ? 'border-marca' : 'border-slate-200' ?>">
            <span class="block text-xs font-medium uppercase tracking-wider text-slate-500">Mensagens por ler</span>
            <span class="mt-2 block font-titulo text-3xl font-bold"><?= $totais['mensagens'] ?></span>
          </a>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
          <?php foreach (['Prato do dia' => $pratoDia, 'Sopa do dia' => $sopaDia] as $rotulo => $prato): ?>
            <section class="rounded-lg border border-slate-200 bg-white p-5">
              <h2 class="text-xs font-medium uppercase tracking-wider text-slate-500"><?= $rotulo ?> · hoje</h2>
              <?php if ($prato === null): ?>
                <p class="mt-2 text-slate-600">Nenhum definido.</p>
              <?php else: ?>
                <p class="mt-2 font-titulo text-xl font-bold"><?= e($prato['nome']) ?></p>
                <p class="text-sm text-slate-500">
                  <?= preco((float) $prato['preco']) ?> ·
                  <?= $prato['automatico'] ? 'escolhido automaticamente' : 'escolhido por si' ?>
                </p>
              <?php endif; ?>
            </section>
          <?php endforeach; ?>
        </div>

        <div class="mt-6 flex flex-wrap gap-3 text-sm">
          <a href="prato-do-dia.php" class="rounded bg-marca px-4 py-2 font-medium text-white hover:bg-marca-escura focus:outline-none focus-visible:ring-2 focus-visible:ring-foco focus-visible:ring-offset-2">Definir prato do dia</a>
          <a href="prato.php" class="rounded border border-slate-300 bg-white px-4 py-2 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">+ Novo prato</a>
        </div>

        <p class="mt-6 text-sm text-slate-500"><?= $totais['pratos'] ?> pratos em <?= $totais['categorias'] ?> categorias.</p>
      <?php endif; ?>
<?php require __DIR__ . '/inc/fim.php'; ?>
