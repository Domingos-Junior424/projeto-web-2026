<?php
// Lista de pratos

require __DIR__ . '/inc/so-admin.php';
require __DIR__ . '/inc/imagens.php';

$paginaAtual = 'pratos';
$titulo      = 'Pratos';
$erroBd      = '';
$pratos      = [];

try {
    require __DIR__ . '/inc/ligacao.php';
} catch (RuntimeException | PDOException $e) {
    $erroBd = $e->getMessage();
}

// Apagar (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erroBd === '') {
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if (($_POST['acao'] ?? '') === 'apagar' && $id !== false) {
        $consulta = $bd->prepare('SELECT nome, imagem FROM pratos WHERE id = :id');
        $consulta->execute(['id' => $id]);
        $prato = $consulta->fetch();

        if ($prato === false) {
            $_SESSION['flash_erro'] = 'Prato não encontrado. Pode já ter sido apagado.';
        } else {
            $bd->prepare('DELETE FROM pratos WHERE id = :id')->execute(['id' => $id]);
            apagarImagem($prato['imagem']); // só depois de o DELETE correr bem
            $_SESSION['flash'] = 'Prato "' . $prato['nome'] . '" apagado.';
        }
    }
    header('Location: pratos.php');
    exit;
}

// Mostrar (GET)
if ($erroBd === '') {
    $pratos = $bd->query('SELECT p.*, c.nome AS categoria
                          FROM pratos p JOIN categorias c ON c.id = p.categoria_id
                          ORDER BY c.ordem, c.nome, p.nome')->fetchAll();
}

require __DIR__ . '/inc/topo.php';
?>
      <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="font-titulo text-3xl font-bold tracking-tight">Pratos</h1>
        <a href="prato.php" class="rounded bg-marca px-4 py-2 text-sm font-medium text-white hover:bg-marca-escura focus:outline-none focus-visible:ring-2 focus-visible:ring-foco focus-visible:ring-offset-2">
          + Novo prato
        </a>
      </div>

      <?php if ($erroBd !== ''): ?>
        <p class="mt-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><?= e($erroBd) ?></p>
      <?php elseif (count($pratos) === 0): ?>
        <p class="mt-6 text-slate-600">Ainda não há pratos. Crie o primeiro com “+ Novo prato”.</p>
      <?php else: ?>
        <div class="relative mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
          <table class="w-full text-sm">
            <thead class="whitespace-nowrap bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
              <tr>
                <th scope="col" class="px-3 py-3 font-medium"><span class="sr-only">Imagem</span></th>
                <th scope="col" class="px-3 py-3 font-medium">Nome</th>
                <th scope="col" class="px-3 py-3 font-medium">Categoria</th>
                <th scope="col" class="px-3 py-3 font-medium text-right">Preço</th>
                <th scope="col" class="px-3 py-3 font-medium">Marcas</th>
                <th scope="col" class="px-3 py-3 font-medium"><span class="sr-only">Ações</span></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <?php foreach ($pratos as $prato): ?>
                <tr class="hover:bg-slate-50">
                  <td class="py-2 pl-3">
                    <?php if (urlImagem($prato['imagem']) !== null): ?>
                      <img src="<?= e(urlImagem($prato['imagem'], RAIZ_URL)) ?>" alt="" class="h-10 w-14 max-w-none rounded object-cover">
                    <?php else: ?>
                      <div class="h-10 w-14 rounded bg-slate-100" title="Sem imagem"></div>
                    <?php endif; ?>
                  </td>
                  <td class="px-3 py-3 font-medium"><?= e($prato['nome']) ?></td>
                  <td class="px-3 py-3 text-slate-600"><?= e($prato['categoria']) ?></td>
                  <td class="whitespace-nowrap px-3 py-3 text-right"><?= preco((float) $prato['preco']) ?></td>
                  <td class="px-3 py-3 text-xs text-slate-500">
                    <?= $prato['e_sopa'] ? 'Sopa' : '' ?>
                    <?= $prato['pode_prato_dia'] ? 'Prato do dia' : '' ?>
                  </td>
                  <td class="whitespace-nowrap px-3 py-3">
                    <div class="flex items-center justify-end gap-4">
                      <a href="prato.php?id=<?= $prato['id'] ?>" class="text-marca hover:underline">
                        Editar<span class="sr-only"> <?= e($prato['nome']) ?></span>
                      </a>
                      <form action="pratos.php" method="post" data-apagar="<?= e($prato['nome']) ?>"
                            data-aviso="Também sai das datas em que estava escolhido como prato do dia ou sopa do dia. Não se pode desfazer.">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="acao" value="apagar">
                        <input type="hidden" name="id" value="<?= $prato['id'] ?>">
                        <button type="submit" class="text-red-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">
                          Apagar<span class="sr-only"> <?= e($prato['nome']) ?></span>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
<?php require __DIR__ . '/inc/fim.php'; ?>
