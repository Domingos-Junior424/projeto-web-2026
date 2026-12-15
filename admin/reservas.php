<?php
// Reservas

require __DIR__ . '/inc/so-admin.php';

$paginaAtual = 'reservas';
$titulo      = 'Reservas';
$erroBd      = '';
$reservas    = [];

// Filtro SQL de cada separador
$separadores = [
    'pendentes'  => ['Pendentes',   "estado = 'pendente' AND data >= :hoje",                'ORDER BY data, hora'],
    'confirmadas' => ['Confirmadas', "estado = 'confirmada' AND data >= :hoje",              'ORDER BY data, hora'],
    'proximas'   => ['Todas as próximas', "estado <> 'cancelada' AND data >= :hoje",        'ORDER BY data, hora'],
    'passadas'   => ['Passadas',    "data < :hoje AND estado <> 'cancelada'",               'ORDER BY data DESC, hora DESC'],
    'canceladas' => ['Canceladas',  "estado = 'cancelada' AND :hoje IS NOT NULL",           'ORDER BY data DESC, hora DESC'],
];
$ver = $_GET['ver'] ?? $_POST['ver'] ?? 'pendentes';
if (!isset($separadores[$ver])) {
    $ver = 'pendentes';
}

try {
    require __DIR__ . '/inc/ligacao.php';
} catch (RuntimeException | PDOException $e) {
    $erroBd = $e->getMessage();
}

// Ações (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erroBd === '') {
    $acao = $_POST['acao'] ?? '';
    $id   = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $novoEstado = ['confirmar' => 'confirmada', 'cancelar' => 'cancelada', 'reabrir' => 'pendente'][$acao] ?? null;

    if ($id === false) {
        $_SESSION['flash_erro'] = 'Reserva não encontrada.';
    } elseif ($novoEstado !== null) {
        $consulta = $bd->prepare('UPDATE reservas SET estado = :estado WHERE id = :id');
        $consulta->execute(['estado' => $novoEstado, 'id' => $id]);
        $_SESSION['flash'] = $consulta->rowCount() === 1
            ? 'Reserva n.º ' . $id . ' ' . ['confirmada' => 'confirmada', 'cancelada' => 'cancelada', 'pendente' => 'reaberta (pendente)'][$novoEstado] . '.'
            : 'Reserva não encontrada.';
    } elseif ($acao === 'apagar') {
        $consulta = $bd->prepare('DELETE FROM reservas WHERE id = :id');
        $consulta->execute(['id' => $id]);
        $_SESSION['flash'] = $consulta->rowCount() === 1 ? 'Reserva n.º ' . $id . ' apagada.' : 'Reserva não encontrada.';
    }
    header('Location: reservas.php?ver=' . $ver);
    exit;
}

// Mostrar (GET)
$contagens = [];
if ($erroBd === '') {
    foreach ($separadores as $chave => [$rotulo, $filtro, $ordem]) {
        $consulta = $bd->prepare("SELECT COUNT(*) FROM reservas WHERE $filtro");
        $consulta->execute(['hoje' => hoje()]);
        $contagens[$chave] = (int) $consulta->fetchColumn();
    }
    $consulta = $bd->prepare('SELECT * FROM reservas WHERE ' . $separadores[$ver][1] . ' ' . $separadores[$ver][2]);
    $consulta->execute(['hoje' => hoje()]);
    $reservas = $consulta->fetchAll();
}

$estados = [
    'pendente'   => ['Pendente',   'bg-amber-100 text-amber-800'],
    'confirmada' => ['Confirmada', 'bg-emerald-100 text-emerald-800'],
    'cancelada'  => ['Cancelada',  'bg-slate-200 text-slate-600'],
];
$linkAcao = 'text-marca hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-foco';

// Botão de uma ação sobre uma reserva
function botaoReserva(array $r, string $acao, string $texto, string $ver, string $classe, string $apagar = ''): string
{
    return '<form action="reservas.php" method="post"' . ($apagar !== '' ? ' data-apagar="' . e($apagar) . '"' : '') . '>'
         . campoCsrf()
         . '<input type="hidden" name="acao" value="' . $acao . '"><input type="hidden" name="id" value="' . $r['id'] . '">'
         . '<input type="hidden" name="ver" value="' . e($ver) . '">'
         . '<button type="submit" class="' . $classe . '">' . $texto . '<span class="sr-only"> reserva ' . $r['id'] . '</span></button></form>';
}

require __DIR__ . '/inc/topo.php';
?>
      <h1 class="font-titulo text-3xl font-bold tracking-tight">Reservas</h1>
      <p class="mt-1 text-slate-600">Os pedidos feitos no site. Um pedido só fica garantido depois de o confirmar.</p>

      <?php if ($erroBd !== ''): ?>
        <p class="mt-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><?= e($erroBd) ?></p>
      <?php else: ?>

        <nav class="mt-6 flex flex-wrap gap-2 text-sm" aria-label="Filtrar reservas">
          <?php foreach ($separadores as $chave => [$rotulo]): ?>
            <a href="reservas.php?ver=<?= $chave ?>"
               class="rounded-full border px-4 py-1.5 <?= $ver === $chave ? 'border-escuro bg-escuro text-white' : 'border-slate-300 bg-white hover:bg-slate-100' ?>"
               <?= $ver === $chave ? 'aria-current="page"' : '' ?>><?= $rotulo ?> <span class="<?= $ver === $chave ? 'text-green-200' : 'text-slate-500' ?>">(<?= $contagens[$chave] ?>)</span></a>
          <?php endforeach; ?>
        </nav>

        <?php if (count($reservas) === 0): ?>
          <p class="mt-6 text-slate-600">Não há reservas neste separador.</p>
        <?php else: ?>
          <div class="relative mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
              <thead class="whitespace-nowrap bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                <tr>
                  <th scope="col" class="px-3 py-3 font-medium">Quando</th>
                  <th scope="col" class="px-3 py-3 font-medium text-right">Pessoas</th>
                  <th scope="col" class="px-3 py-3 font-medium">Cliente</th>
                  <th scope="col" class="px-3 py-3 font-medium">Notas</th>
                  <th scope="col" class="px-3 py-3 font-medium">Estado</th>
                  <th scope="col" class="px-3 py-3 font-medium"><span class="sr-only">Ações</span></th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200">
                <?php foreach ($reservas as $r): ?>
                  <?php $dia = lerData($r['data']); ?>
                  <tr class="align-top hover:bg-slate-50">
                    <td class="whitespace-nowrap px-3 py-3">
                      <span class="font-medium"><?= $dia ? $dia->format('d/m/Y') : e($r['data']) ?> · <?= e($r['hora']) ?></span>
                      <span class="block text-xs text-slate-500"><?= $dia ? DIAS_SEMANA[(int) $dia->format('w')] : '' ?> · <?= $r['servico'] === 'almoco' ? 'almoço' : 'jantar' ?></span>
                    </td>
                    <td class="px-3 py-3 text-right font-medium"><?= (int) $r['pessoas'] ?></td>
                    <td class="px-3 py-3">
                      <span class="font-medium"><?= e($r['nome']) ?></span>
                      <span class="block text-xs"><a class="text-marca hover:underline" href="tel:<?= e(preg_replace('/[^\d+]/', '', $r['telefone'])) ?>"><?= e($r['telefone']) ?></a></span>
                      <span class="block text-xs"><a class="text-marca hover:underline" href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></span>
                    </td>
                    <td class="max-w-xs px-3 py-3 text-slate-600"><?= $r['notas'] !== '' ? e($r['notas']) : '—' ?></td>
                    <td class="px-3 py-3">
                      <span class="rounded-full px-2 py-0.5 text-xs font-medium <?= $estados[$r['estado']][1] ?>"><?= $estados[$r['estado']][0] ?></span>
                      <span class="block text-xs text-slate-400">n.º <?= (int) $r['id'] ?></span>
                    </td>
                    <td class="whitespace-nowrap px-3 py-3">
                      <div class="flex items-center justify-end gap-4">
                        <?php if ($r['estado'] !== 'confirmada'): ?><?= botaoReserva($r, 'confirmar', 'Confirmar', $ver, $linkAcao) ?><?php endif; ?>
                        <?php if ($r['estado'] === 'cancelada'): ?><?= botaoReserva($r, 'reabrir', 'Reabrir', $ver, $linkAcao) ?>
                        <?php else: ?><?= botaoReserva($r, 'cancelar', 'Cancelar', $ver, $linkAcao) ?><?php endif; ?>
                        <?= botaoReserva($r, 'apagar', 'Apagar', $ver, 'text-red-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-foco', 'a reserva de ' . $r['nome']) ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      <?php endif; ?>
<?php require __DIR__ . '/inc/fim.php'; ?>
