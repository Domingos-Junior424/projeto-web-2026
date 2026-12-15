<?php
// Categorias da ementa

require __DIR__ . '/inc/so-admin.php';

$paginaAtual = 'categorias';
$titulo      = 'Categorias';
$erroBd      = '';
$categorias  = [];

try {
    require __DIR__ . '/inc/ligacao.php';
} catch (RuntimeException | PDOException $e) {
    $erroBd = $e->getMessage();
}

// Ações (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erroBd === '') {
    $acao  = $_POST['acao'] ?? '';
    $id    = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $nome  = trim($_POST['nome'] ?? '');
    $ordem = filter_var($_POST['ordem'] ?? '0', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]);

    try {
        if ($acao === 'criar' || $acao === 'guardar') {
            if ($nome === '' || mb_strlen($nome) > 60) {
                $_SESSION['flash_erro'] = 'O nome da categoria é obrigatório (até 60 letras).';
            } elseif ($ordem === false) {
                $_SESSION['flash_erro'] = 'A ordem tem de ser um número entre 0 e 999.';
            } elseif ($acao === 'criar') {
                // Nova categoria no fim da lista
                $fim = (int) $bd->query('SELECT COALESCE(MAX(ordem), 0) + 1 FROM categorias')->fetchColumn();
                $bd->prepare('INSERT INTO categorias (nome, ordem) VALUES (:nome, :ordem)')
                   ->execute(['nome' => $nome, 'ordem' => $fim]);
                $_SESSION['flash'] = 'Categoria "' . $nome . '" criada.';
            } elseif ($id === false) {
                $_SESSION['flash_erro'] = 'Categoria não encontrada.';
            } else {
                $consulta = $bd->prepare('UPDATE categorias SET nome = :nome, ordem = :ordem WHERE id = :id');
                $consulta->execute(['nome' => $nome, 'ordem' => $ordem, 'id' => $id]);
                $_SESSION['flash'] = $consulta->rowCount() === 1
                    ? 'Categoria "' . $nome . '" guardada.'
                    : 'Categoria não encontrada.';
            }
        } elseif ($acao === 'apagar' && $id !== false) {
            $consulta = $bd->prepare('SELECT COUNT(*) FROM pratos WHERE categoria_id = :id');
            $consulta->execute(['id' => $id]);
            if ((int) $consulta->fetchColumn() > 0) {
                $_SESSION['flash_erro'] = 'Esta categoria ainda tem pratos. Mude-os para outra categoria ou apague-os primeiro.';
            } else {
                $bd->prepare('DELETE FROM categorias WHERE id = :id')->execute(['id' => $id]);
                $_SESSION['flash'] = 'Categoria apagada.';
            }
        }
    } catch (PDOException $e) {
        $_SESSION['flash_erro'] = $e->getCode() === '23000'
            ? 'Já existe uma categoria com o nome "' . $nome . '".'
            : 'Não foi possível guardar. ' . $e->getMessage();
    }

    header('Location: categorias.php');
    exit;
}

// Mostrar (GET)
if ($erroBd === '') {
    $categorias = $bd->query('SELECT c.*, (SELECT COUNT(*) FROM pratos p WHERE p.categoria_id = c.id) AS total_pratos
                              FROM categorias c ORDER BY c.ordem, c.nome')->fetchAll();
}

$campo = 'rounded border border-slate-300 bg-white px-3 py-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-foco';
$botao = 'rounded bg-marca px-4 py-2 text-sm font-medium text-white hover:bg-marca-escura focus:outline-none focus-visible:ring-2 focus-visible:ring-foco focus-visible:ring-offset-2';

require __DIR__ . '/inc/topo.php';
?>
      <h1 class="font-titulo text-3xl font-bold tracking-tight">Categorias</h1>
      <p class="mt-1 text-slate-600">Os nomes que aparecem na ementa. A ordem diz qual vem primeiro.</p>

      <?php if ($erroBd !== ''): ?>
        <p class="mt-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><?= e($erroBd) ?></p>
      <?php else: ?>

        <form action="categorias.php" method="post" class="mt-6 flex flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-white p-4">
          <?= campoCsrf() ?>
          <input type="hidden" name="acao" value="criar">
          <div class="flex flex-col gap-1 grow sm:grow-0">
            <label for="nova-categoria" class="text-sm font-medium">Nova categoria</label>
            <input type="text" id="nova-categoria" name="nome" required maxlength="60" placeholder="ex.: Sopas" class="<?= $campo ?> sm:w-72">
          </div>
          <button type="submit" class="<?= $botao ?>">Criar categoria</button>
        </form>

        <div class="relative mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
          <table class="w-full text-sm">
            <thead class="whitespace-nowrap bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
              <tr>
                <th scope="col" class="px-3 py-3 font-medium">Nome</th>
                <th scope="col" class="px-3 py-3 font-medium">Ordem</th>
                <th scope="col" class="px-3 py-3 font-medium text-right">Pratos</th>
                <th scope="col" class="px-3 py-3 font-medium"><span class="sr-only">Ações</span></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <?php foreach ($categorias as $categoria): ?>
                <tr>
                  <td class="px-3 py-2" colspan="2">
                    <form action="categorias.php" method="post" class="flex flex-wrap items-center gap-2">
                      <?= campoCsrf() ?>
                      <input type="hidden" name="acao" value="guardar">
                      <input type="hidden" name="id" value="<?= $categoria['id'] ?>">
                      <label class="sr-only" for="nome-<?= $categoria['id'] ?>">Nome</label>
                      <input type="text" id="nome-<?= $categoria['id'] ?>" name="nome" required maxlength="60"
                             value="<?= e($categoria['nome']) ?>" class="<?= $campo ?> w-52">
                      <label class="sr-only" for="ordem-<?= $categoria['id'] ?>">Ordem</label>
                      <input type="number" id="ordem-<?= $categoria['id'] ?>" name="ordem" min="0" max="999"
                             value="<?= (int) $categoria['ordem'] ?>" class="<?= $campo ?> w-20">
                      <button type="submit" class="text-marca hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">Guardar</button>
                    </form>
                  </td>
                  <td class="px-3 py-3 text-right"><?= (int) $categoria['total_pratos'] ?></td>
                  <td class="whitespace-nowrap px-3 py-3 text-right">
                    <?php if ((int) $categoria['total_pratos'] === 0): ?>
                      <form action="categorias.php" method="post" data-apagar="<?= e($categoria['nome']) ?>">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="acao" value="apagar">
                        <input type="hidden" name="id" value="<?= $categoria['id'] ?>">
                        <button type="submit" class="text-red-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">
                          Apagar<span class="sr-only"> <?= e($categoria['nome']) ?></span>
                        </button>
                      </form>
                    <?php else: ?>
                      <span class="text-slate-300" title="Tem pratos: não se pode apagar">—</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
<?php require __DIR__ . '/inc/fim.php'; ?>
