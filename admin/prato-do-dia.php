<?php
// Prato do dia e sopa do dia

require __DIR__ . '/inc/so-admin.php';

$paginaAtual = 'dia';
$titulo      = 'Prato do dia';
$erroBd      = '';
$dias        = [];
const DIAS_NA_JANELA = 14;

// Primeiro dia da janela
$de = lerData((string) ($_GET['de'] ?? $_POST['de'] ?? '')) ?? new DateTimeImmutable('today');

try {
    require __DIR__ . '/inc/ligacao.php';
} catch (RuntimeException | PDOException $e) {
    $erroBd = $e->getMessage();
}

// Guardar um dia (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erroBd === '') {
    $data = lerData((string) ($_POST['data'] ?? ''));

    try {
        if ($data === null) {
            $_SESSION['flash_erro'] = 'Data inválida.';
        } else {
            $bd->beginTransaction();
            foreach (['prato' => 'prato_id', 'sopa' => 'sopa_id'] as $tipo => $campo) {
                $escolha = $_POST[$campo] ?? '';

                if ($escolha === '') {
                    // Automático: apaga a escolha desse dia
                    $bd->prepare('DELETE FROM destaques_dia WHERE data = :data AND tipo = :tipo')
                       ->execute(['data' => $data->format('Y-m-d'), 'tipo' => $tipo]);
                    continue;
                }

                // O prato tem de existir e ser do tipo certo (sopa para a sopa; não-sopa para o prato)
                $idPrato = filter_var($escolha, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $consulta = $bd->prepare('SELECT COUNT(*) FROM pratos WHERE id = :id AND e_sopa = :sopa');
                $consulta->execute(['id' => $idPrato, 'sopa' => $tipo === 'sopa' ? 1 : 0]);
                if ($idPrato === false || (int) $consulta->fetchColumn() !== 1) {
                    throw new RuntimeException('O prato escolhido não existe ou não serve para ' . ($tipo === 'sopa' ? 'a sopa do dia.' : 'o prato do dia.'));
                }

                // Uma linha por (data, tipo): se já existe, muda o prato
                $bd->prepare('INSERT INTO destaques_dia (data, tipo, prato_id) VALUES (:data, :tipo, :prato)
                              ON CONFLICT (data, tipo) DO UPDATE SET prato_id = excluded.prato_id')
                   ->execute(['data' => $data->format('Y-m-d'), 'tipo' => $tipo, 'prato' => $idPrato]);
            }
            $bd->commit();
            $_SESSION['flash'] = 'Guardado para ' . $data->format('d/m/Y') . '.';
        }
    } catch (RuntimeException | PDOException $e) {
        if ($bd->inTransaction()) {
            $bd->rollBack();
        }
        $_SESSION['flash_erro'] = $e instanceof RuntimeException && !($e instanceof PDOException)
            ? $e->getMessage()
            : 'Não foi possível guardar. ' . $e->getMessage();
    }

    header('Location: prato-do-dia.php?de=' . $de->format('Y-m-d'));
    exit;
}

// Mostrar (GET)
$pratosPossiveis = $sopasPossiveis = [];
if ($erroBd === '') {
    $todos = $bd->query('SELECT id, nome, e_sopa FROM pratos ORDER BY nome')->fetchAll();
    $pratosPossiveis = array_filter($todos, fn($p) => !$p['e_sopa']);
    $sopasPossiveis  = array_filter($todos, fn($p) => $p['e_sopa']);

    // O que está escolhido em cada dia da janela
    $fim      = $de->modify('+' . (DIAS_NA_JANELA - 1) . ' days');
    $consulta = $bd->prepare('SELECT data, tipo, prato_id FROM destaques_dia WHERE data BETWEEN :de AND :fim');
    $consulta->execute(['de' => $de->format('Y-m-d'), 'fim' => $fim->format('Y-m-d')]);
    $escolhidos = [];
    foreach ($consulta->fetchAll() as $linha) {
        $escolhidos[$linha['data']][$linha['tipo']] = (int) $linha['prato_id'];
    }

    for ($i = 0; $i < DIAS_NA_JANELA; $i++) {
        $dia  = $de->modify("+$i days");
        $data = $dia->format('Y-m-d');
        $dias[] = [
            'data'      => $data,
            'dia'       => $dia,
            'prato'     => $escolhidos[$data]['prato'] ?? null,
            'sopa'      => $escolhidos[$data]['sopa'] ?? null,
            // O que o site mostra sozinho nesse dia
            'auto_prato' => destaqueDoDia($bd, 'prato', $data),
            'auto_sopa'  => destaqueDoDia($bd, 'sopa', $data),
        ];
    }
}

$campo = 'w-full rounded border border-slate-300 bg-white px-2 py-2 text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-foco';

// Escreve as <option> de uma lista de pratos, com a escolhida marcada
function opcoes(array $lista, ?int $escolhido): string
{
    $html = '<option value=""' . ($escolhido === null ? ' selected' : '') . '>Automático</option>';
    foreach ($lista as $prato) {
        $html .= '<option value="' . $prato['id'] . '"' . ((int) $prato['id'] === $escolhido ? ' selected' : '') . '>' . e($prato['nome']) . '</option>';
    }
    return $html;
}

require __DIR__ . '/inc/topo.php';
?>
      <h1 class="font-titulo text-3xl font-bold tracking-tight">Prato do dia</h1>
      <p class="mt-1 text-slate-600">
        Escolha o prato do dia e a sopa do dia para cada data. Em “Automático” o site escolhe sozinho,
        a rodar pelos pratos marcados, por isso muda todos os dias.
      </p>

      <?php if ($erroBd !== ''): ?>
        <p class="mt-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><?= e($erroBd) ?></p>
      <?php else: ?>

        <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
          <nav class="flex items-center gap-4 text-sm" aria-label="Janela de datas">
            <a href="?de=<?= $de->modify('-' . DIAS_NA_JANELA . ' days')->format('Y-m-d') ?>" class="text-marca hover:underline">← <?= DIAS_NA_JANELA ?> dias antes</a>
            <a href="prato-do-dia.php" class="text-marca hover:underline">Hoje</a>
            <a href="?de=<?= $de->modify('+' . DIAS_NA_JANELA . ' days')->format('Y-m-d') ?>" class="text-marca hover:underline"><?= DIAS_NA_JANELA ?> dias depois →</a>
          </nav>
          <form action="prato-do-dia.php" method="get" class="flex items-end gap-2">
            <div>
              <label for="de" class="block text-sm font-medium">Ir para a data</label>
              <input type="date" id="de" name="de" value="<?= $de->format('Y-m-d') ?>" class="rounded border border-slate-300 bg-white px-2 py-1.5 text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">
            </div>
            <button type="submit" class="rounded border border-slate-300 bg-white px-3 py-1.5 text-sm hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">Ir</button>
          </form>
        </div>

        <ul class="mt-4 flex flex-col gap-3">
          <?php foreach ($dias as $linha): ?>
            <?php $ehHoje = $linha['data'] === hoje(); ?>
            <li>
              <form action="prato-do-dia.php" method="post"
                    class="grid gap-3 rounded-lg border bg-white p-4 md:grid-cols-[11rem_1fr_1fr_auto] md:items-start <?= $ehHoje ? 'border-marca' : 'border-slate-200' ?>">
                <?= campoCsrf() ?>
                <input type="hidden" name="data" value="<?= $linha['data'] ?>">
                <input type="hidden" name="de" value="<?= $de->format('Y-m-d') ?>">

                <div>
                  <p class="font-medium"><?= $linha['dia']->format('d/m/Y') ?><?= $ehHoje ? ' <span class="text-marca">· hoje</span>' : '' ?></p>
                  <p class="text-sm text-slate-500"><?= DIAS_SEMANA[(int) $linha['dia']->format('w')] ?></p>
                </div>

                <div>
                  <label for="prato-<?= $linha['data'] ?>" class="mb-1 block text-xs font-medium uppercase tracking-wider text-slate-500">Prato do dia</label>
                  <select id="prato-<?= $linha['data'] ?>" name="prato_id" class="<?= $campo ?>"><?= opcoes($pratosPossiveis, $linha['prato']) ?></select>
                  <?php if ($linha['prato'] === null): ?>
                    <p class="mt-1 text-xs text-slate-500">Nesse dia seria: <?= $linha['auto_prato'] ? e($linha['auto_prato']['nome']) : 'nenhum' ?></p>
                  <?php endif; ?>
                </div>

                <div>
                  <label for="sopa-<?= $linha['data'] ?>" class="mb-1 block text-xs font-medium uppercase tracking-wider text-slate-500">Sopa do dia</label>
                  <select id="sopa-<?= $linha['data'] ?>" name="sopa_id" class="<?= $campo ?>"><?= opcoes($sopasPossiveis, $linha['sopa']) ?></select>
                  <?php if ($linha['sopa'] === null): ?>
                    <p class="mt-1 text-xs text-slate-500">Seria: <?= $linha['auto_sopa'] ? e($linha['auto_sopa']['nome']) : 'nenhuma' ?></p>
                  <?php endif; ?>
                </div>

                <button type="submit" class="rounded bg-marca px-4 py-2 text-sm font-medium text-white hover:bg-marca-escura focus:outline-none focus-visible:ring-2 focus-visible:ring-foco focus-visible:ring-offset-2 md:mt-5">
                  Guardar<span class="sr-only"> <?= $linha['dia']->format('d/m/Y') ?></span>
                </button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
<?php require __DIR__ . '/inc/fim.php'; ?>
