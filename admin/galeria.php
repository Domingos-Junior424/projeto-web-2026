<?php
// Galeria de fotografias

require __DIR__ . '/inc/so-admin.php';
require __DIR__ . '/inc/imagens.php';

$paginaAtual = 'galeria';
$titulo      = 'Galeria';
$erroBd      = '';
$fotos       = [];
$erros       = [];
$novo        = ['titulo' => '', 'legenda' => ''];

try {
    require __DIR__ . '/inc/ligacao.php';
} catch (RuntimeException | PDOException $e) {
    $erroBd = $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erroBd === '') {
    $acao    = $_POST['acao'] ?? '';
    $id      = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $tituloF = trim($_POST['titulo'] ?? '');
    $legenda = trim($_POST['legenda'] ?? '');

    // Validação do título e da legenda
    $erroTexto = '';
    if (in_array($acao, ['criar', 'guardar'], true)) {
        if ($tituloF === '' || mb_strlen($tituloF) > 80) {
            $erroTexto = 'O título é obrigatório (até 80 letras).';
        } elseif (mb_strlen($legenda) > 200) {
            $erroTexto = 'A legenda tem no máximo 200 letras.';
        }
    }

    try {
        if ($acao === 'criar') {
            $erroImagem = isset($_FILES['imagem']) ? validarImagem($_FILES['imagem']) : 'Escolha uma imagem.';
            if ($erroTexto === '' && $erroImagem === '') {
                $imagemNova = null;
                try {
                    $bd->beginTransaction();
                    $ordem = (int) $bd->query('SELECT COALESCE(MAX(ordem), 0) + 1 FROM galeria')->fetchColumn();
                    $bd->prepare("INSERT INTO galeria (titulo, legenda, imagem, ordem) VALUES (:titulo, :legenda, '', :ordem)")
                       ->execute(['titulo' => $tituloF, 'legenda' => $legenda, 'ordem' => $ordem]);
                    $idNovo = (int) $bd->lastInsertId();

                    $imagemNova = guardarImagem($_FILES['imagem']['tmp_name'], $idNovo, 'galeria', 1600, true);
                    if ($imagemNova === null) {
                        throw new RuntimeException('Não foi possível guardar a imagem.');
                    }
                    $bd->prepare('UPDATE galeria SET imagem = :imagem WHERE id = :id')->execute(['imagem' => $imagemNova, 'id' => $idNovo]);
                    $bd->commit();
                    $_SESSION['flash'] = 'Fotografia "' . $tituloF . '" acrescentada.';
                    header('Location: galeria.php');
                    exit;
                } catch (RuntimeException | PDOException $e) {
                    if ($bd->inTransaction()) {
                        $bd->rollBack();
                    }
                    apagarImagem($imagemNova);
                    $erroBd = $e->getMessage();
                }
            }
            // Com erros: volta a mostrar a página (sem redirecionar) com o que foi escrito
            $erros = ['titulo' => $erroTexto, 'imagem' => $erroImagem];
            $novo  = ['titulo' => $tituloF, 'legenda' => $legenda];

        } elseif ($acao === 'guardar' && $id !== false) {
            $ordem = filter_var($_POST['ordem'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]);
            if ($erroTexto !== '') {
                $_SESSION['flash_erro'] = $erroTexto;
            } elseif ($ordem === false) {
                $_SESSION['flash_erro'] = 'A ordem tem de ser um número entre 0 e 999.';
            } else {
                $consulta = $bd->prepare('UPDATE galeria SET titulo = :titulo, legenda = :legenda, ordem = :ordem WHERE id = :id');
                $consulta->execute(['titulo' => $tituloF, 'legenda' => $legenda, 'ordem' => $ordem, 'id' => $id]);
                $_SESSION['flash'] = $consulta->rowCount() === 1 ? 'Fotografia "' . $tituloF . '" guardada.' : 'Fotografia não encontrada.';
            }
            header('Location: galeria.php');
            exit;

        } elseif ($acao === 'apagar' && $id !== false) {
            $consulta = $bd->prepare('SELECT titulo, imagem FROM galeria WHERE id = :id');
            $consulta->execute(['id' => $id]);
            $foto = $consulta->fetch();
            if ($foto === false) {
                $_SESSION['flash_erro'] = 'Fotografia não encontrada.';
            } else {
                $bd->prepare('DELETE FROM galeria WHERE id = :id')->execute(['id' => $id]);
                apagarImagem($foto['imagem']);
                $_SESSION['flash'] = 'Fotografia "' . $foto['titulo'] . '" apagada.';
            }
            header('Location: galeria.php');
            exit;
        }
    } catch (PDOException $e) {
        $erroBd = 'Não foi possível guardar. ' . $e->getMessage();
    }
}

if ($erroBd === '' || isset($bd)) {
    $fotos = $bd->query('SELECT * FROM galeria ORDER BY ordem, id')->fetchAll();
}

$campo = 'w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-foco';
$botao = 'rounded bg-marca px-4 py-2 text-sm font-medium text-white hover:bg-marca-escura focus:outline-none focus-visible:ring-2 focus-visible:ring-foco focus-visible:ring-offset-2';

require __DIR__ . '/inc/topo.php';
?>
      <h1 class="font-titulo text-3xl font-bold tracking-tight">Galeria</h1>
      <p class="mt-1 text-slate-600">As fotografias da página Galeria do site, pela ordem indicada (o número mais baixo aparece primeiro).</p>

      <?php if ($erroBd !== ''): ?>
        <p class="mt-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><?= e($erroBd) ?></p>
      <?php endif; ?>

      <?php if (isset($bd)): ?>
        <form action="galeria.php" method="post" enctype="multipart/form-data" class="mt-6 grid gap-4 rounded-lg border border-slate-200 bg-white p-4 md:grid-cols-[1fr_1fr_1fr_auto] md:items-start">
          <?= campoCsrf() ?>
          <input type="hidden" name="acao" value="criar">
          <div>
            <label for="novo-titulo" class="mb-1 block text-sm font-medium">Título</label>
            <input type="text" id="novo-titulo" name="titulo" required maxlength="80" value="<?= e($novo['titulo']) ?>" class="<?= $campo ?>">
            <?php if (!empty($erros['titulo'])): ?><p class="mt-1 text-sm text-red-700"><?= e($erros['titulo']) ?></p><?php endif; ?>
          </div>
          <div>
            <label for="nova-legenda" class="mb-1 block text-sm font-medium">Legenda <span class="font-normal text-slate-500">(opcional)</span></label>
            <input type="text" id="nova-legenda" name="legenda" maxlength="200" value="<?= e($novo['legenda']) ?>" class="<?= $campo ?>">
          </div>
          <div>
            <label for="nova-imagem" class="mb-1 block text-sm font-medium">Imagem <span class="font-normal text-slate-500">(JPEG, PNG ou WebP, até 2 MB)</span></label>
            <input type="file" id="nova-imagem" name="imagem" required accept="image/jpeg,image/png,image/webp" class="<?= $campo ?>">
            <?php if (!empty($erros['imagem'])): ?><p class="mt-1 text-sm text-red-700"><?= e($erros['imagem']) ?></p><?php endif; ?>
          </div>
          <button type="submit" class="<?= $botao ?> md:mt-6">Acrescentar</button>
        </form>

        <?php if (count($fotos) === 0): ?>
          <p class="mt-6 text-slate-600">A galeria está vazia.</p>
        <?php else: ?>
          <ul class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <?php foreach ($fotos as $foto): ?>
              <li class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <img src="<?= e(RAIZ_URL . urlMiniatura($foto['imagem'])) ?>" alt="<?= e($foto['titulo']) ?>" class="aspect-[4/3] w-full object-cover" loading="lazy">
                <div class="p-4">
                  <form action="galeria.php" method="post" class="flex flex-col gap-3">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="acao" value="guardar"><input type="hidden" name="id" value="<?= $foto['id'] ?>">
                    <div>
                      <label for="t-<?= $foto['id'] ?>" class="sr-only">Título</label>
                      <input type="text" id="t-<?= $foto['id'] ?>" name="titulo" required maxlength="80" value="<?= e($foto['titulo']) ?>" class="<?= $campo ?>" placeholder="Título">
                    </div>
                    <div>
                      <label for="l-<?= $foto['id'] ?>" class="sr-only">Legenda</label>
                      <input type="text" id="l-<?= $foto['id'] ?>" name="legenda" maxlength="200" value="<?= e($foto['legenda']) ?>" class="<?= $campo ?>" placeholder="Legenda">
                    </div>
                    <div class="flex items-center gap-3">
                      <label for="o-<?= $foto['id'] ?>" class="text-sm text-slate-600">Ordem</label>
                      <input type="number" id="o-<?= $foto['id'] ?>" name="ordem" min="0" max="999" value="<?= (int) $foto['ordem'] ?>" class="<?= $campo ?> w-20">
                      <button type="submit" class="ml-auto text-sm text-marca hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">Guardar</button>
                    </div>
                  </form>
                  <form action="galeria.php" method="post" data-apagar="<?= e($foto['titulo']) ?>" class="mt-2">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="acao" value="apagar"><input type="hidden" name="id" value="<?= $foto['id'] ?>">
                    <button type="submit" class="text-sm text-red-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">Apagar<span class="sr-only"> <?= e($foto['titulo']) ?></span></button>
                  </form>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      <?php endif; ?>
<?php require __DIR__ . '/inc/fim.php'; ?>
