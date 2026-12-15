<?php
// Mensagens de contacto

require __DIR__ . '/inc/so-admin.php';

$paginaAtual = 'mensagens';
$titulo      = 'Mensagens';
$erroBd      = '';
$mensagens   = [];

try {
    require __DIR__ . '/inc/ligacao.php';
} catch (RuntimeException | PDOException $e) {
    $erroBd = $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erroBd === '') {
    $acao = $_POST['acao'] ?? '';
    $id   = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($id === false) {
        $_SESSION['flash_erro'] = 'Mensagem não encontrada.';
    } elseif ($acao === 'lida' || $acao === 'nao_lida') {
        $bd->prepare('UPDATE mensagens SET lida = :lida WHERE id = :id')->execute(['lida' => $acao === 'lida' ? 1 : 0, 'id' => $id]);
        $_SESSION['flash'] = $acao === 'lida' ? 'Marcada como lida.' : 'Marcada como não lida.';
    } elseif ($acao === 'apagar') {
        $consulta = $bd->prepare('DELETE FROM mensagens WHERE id = :id');
        $consulta->execute(['id' => $id]);
        $_SESSION['flash'] = $consulta->rowCount() === 1 ? 'Mensagem apagada.' : 'Mensagem não encontrada.';
    }
    header('Location: mensagens.php');
    exit;
}

$naoLidas = 0;
if ($erroBd === '') {
    $mensagens = $bd->query('SELECT * FROM mensagens ORDER BY lida, criado_em DESC, id DESC')->fetchAll();
    $naoLidas  = (int) $bd->query('SELECT COUNT(*) FROM mensagens WHERE lida = 0')->fetchColumn();
}

$linkAcao = 'text-marca hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-foco';

require __DIR__ . '/inc/topo.php';
?>
      <h1 class="font-titulo text-3xl font-bold tracking-tight">Mensagens</h1>
      <?php if ($erroBd === ''): ?>
        <p class="mt-1 text-slate-600"><?= $naoLidas ?> por ler · <?= count($mensagens) ?> no total. As não lidas aparecem primeiro.</p>
      <?php endif; ?>

      <?php if ($erroBd !== ''): ?>
        <p class="mt-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><?= e($erroBd) ?></p>
      <?php elseif (count($mensagens) === 0): ?>
        <p class="mt-6 text-slate-600">Ainda não há mensagens.</p>
      <?php else: ?>
        <ul class="mt-6 flex flex-col gap-3">
          <?php foreach ($mensagens as $m): ?>
            <li class="rounded-lg border bg-white p-4 <?= $m['lida'] ? 'border-slate-200' : 'border-marca' ?>">
              <details>
                <summary class="flex cursor-pointer flex-wrap items-baseline justify-between gap-x-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">
                  <span class="<?= $m['lida'] ? '' : 'font-bold' ?>"><?= e($m['assunto']) ?> <span class="font-normal text-slate-500">· <?= e($m['nome']) ?></span></span>
                  <span class="text-xs text-slate-500"><?= e(date('d/m/Y H:i', strtotime($m['criado_em']))) ?><?= $m['lida'] ? '' : ' · nova' ?></span>
                </summary>
                <p class="mt-3 whitespace-pre-line text-sm"><?= e($m['texto']) ?></p>
                <p class="mt-3 text-sm text-slate-600">De <a class="text-marca hover:underline" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . $m['assunto']) ?>"><?= e($m['email']) ?></a> (clique para responder)</p>
                <div class="mt-3 flex gap-4 text-sm">
                  <form action="mensagens.php" method="post">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="acao" value="<?= $m['lida'] ? 'nao_lida' : 'lida' ?>"><input type="hidden" name="id" value="<?= $m['id'] ?>">
                    <button type="submit" class="<?= $linkAcao ?>"><?= $m['lida'] ? 'Marcar como não lida' : 'Marcar como lida' ?></button>
                  </form>
                  <form action="mensagens.php" method="post" data-apagar="a mensagem de <?= e($m['nome']) ?>">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="acao" value="apagar"><input type="hidden" name="id" value="<?= $m['id'] ?>">
                    <button type="submit" class="text-red-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">Apagar</button>
                  </form>
                </div>
              </details>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
<?php require __DIR__ . '/inc/fim.php'; ?>
