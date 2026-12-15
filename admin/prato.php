<?php
// Criar e editar prato

require __DIR__ . '/inc/so-admin.php';
require __DIR__ . '/inc/imagens.php';

$paginaAtual = 'pratos';

$campos = ['nome', 'categoria_id', 'descricao', 'ingredientes', 'preco'];
$dados  = array_fill_keys($campos, '');
$dados['pode_prato_dia'] = false;
$dados['e_sopa']         = false;
$erros      = [];
$erroBd     = '';
$prato      = null; // a editar: o prato tal como está na base
$categorias = [];

function lerPreco(string $texto): ?float
{
    $numero = filter_var(str_replace(',', '.', trim($texto)), FILTER_VALIDATE_FLOAT);
    return ($numero === false || $numero < 0 || $numero > 9999) ? null : round($numero, 2);
}

function classesCampo(bool $temErro): string
{
    $base = 'w-full rounded border px-3 py-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-foco';
    return $base . ($temErro ? ' border-red-500 bg-red-50' : ' border-slate-300 bg-white');
}

function erroCampo(array $erros, string $campo): string
{
    return isset($erros[$campo])
        ? '<p id="erro-' . $campo . '" class="mt-1 text-sm text-red-700">' . e($erros[$campo]) . '</p>'
        : '';
}

function ariaErro(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? 'aria-invalid="true" aria-describedby="erro-' . $campo . '"' : '';
}

// 1. Criar ou editar?
$aEditar = isset($_GET['id']);
$id = $aEditar ? filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

try {
    require __DIR__ . '/inc/ligacao.php';
    $categorias = $bd->query('SELECT id, nome FROM categorias ORDER BY ordem, nome')->fetchAll();

    if ($aEditar && $id !== false) {
        $consulta = $bd->prepare('SELECT * FROM pratos WHERE id = :id');
        $consulta->execute(['id' => $id]);
        $prato = $consulta->fetch() ?: null;
    }
} catch (RuntimeException | PDOException $e) {
    $erroBd = 'Não foi possível ler a base de dados. ' . $e->getMessage();
}

$naoEncontrado = ($aEditar && $erroBd === '' && $prato === null);
if ($naoEncontrado) {
    http_response_code(404);
}

// 2. Valores do formulário
if ($prato !== null) {
    foreach ($campos as $campo) {
        $dados[$campo] = (string) $prato[$campo];
    }
    $dados['preco']          = number_format((float) $prato['preco'], 2, ',', '');
    $dados['pode_prato_dia'] = (bool) $prato['pode_prato_dia'];
    $dados['e_sopa']         = (bool) $prato['e_sopa'];
}

// 3. Gravar (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erroBd === '' && !$naoEncontrado) {
    foreach ($campos as $campo) {
        $dados[$campo] = trim($_POST[$campo] ?? '');
    }
    $dados['pode_prato_dia'] = isset($_POST['pode_prato_dia']);
    $dados['e_sopa']         = isset($_POST['e_sopa']);

    // Validar
    if ($dados['nome'] === '') {
        $erros['nome'] = 'Indique o nome do prato.';
    } elseif (mb_strlen($dados['nome']) > 80) {
        $erros['nome'] = 'O nome tem no máximo 80 letras.';
    }

    $categoriaId = filter_var($dados['categoria_id'], FILTER_VALIDATE_INT);
    if ($categoriaId === false || !in_array($categoriaId, array_column($categorias, 'id'), false)) {
        $erros['categoria_id'] = 'Escolha uma categoria.';
    }

    if ($dados['descricao'] === '') {
        $erros['descricao'] = 'Escreva uma descrição.';
    } elseif (mb_strlen($dados['descricao']) > 400) {
        $erros['descricao'] = 'A descrição tem no máximo 400 letras.';
    }

    if (mb_strlen($dados['ingredientes']) > 200) {
        $erros['ingredientes'] = 'Os ingredientes têm no máximo 200 letras.';
    }

    $precoNumero = lerPreco($dados['preco']);
    if ($precoNumero === null) {
        $erros['preco'] = 'Indique um preço válido, por exemplo 12,50.';
    }

    // Imagem (opcional)
    $enviou = isset($_FILES['imagem']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE;
    if ($enviou) {
        $erroImagem = validarImagem($_FILES['imagem']);
        if ($erroImagem !== '') {
            $erros['imagem'] = $erroImagem;
        }
    }
    $removerImagem = $aEditar && isset($_POST['remover_imagem']);

    // Gravar
    if (count($erros) === 0) {
        $valores = [
            'categoria_id'   => $categoriaId,
            'nome'           => $dados['nome'],
            'descricao'      => $dados['descricao'],
            'ingredientes'   => $dados['ingredientes'],
            'preco'          => $precoNumero,
            'pode_prato_dia' => $dados['pode_prato_dia'] ? 1 : 0,
            'e_sopa'         => $dados['e_sopa'] ? 1 : 0,
        ];

        $imagemNova = null;
        try {
            $bd->beginTransaction();

            if ($aEditar) {
                $consulta = $bd->prepare('UPDATE pratos
                    SET categoria_id = :categoria_id, nome = :nome, descricao = :descricao, ingredientes = :ingredientes,
                        preco = :preco, pode_prato_dia = :pode_prato_dia, e_sopa = :e_sopa
                    WHERE id = :id');
                $consulta->execute($valores + ['id' => $id]);
                $idPrato = $id;
            } else {
                $consulta = $bd->prepare('INSERT INTO pratos (categoria_id, nome, descricao, ingredientes, preco, pode_prato_dia, e_sopa)
                    VALUES (:categoria_id, :nome, :descricao, :ingredientes, :preco, :pode_prato_dia, :e_sopa)');
                $consulta->execute($valores);
                $idPrato = (int) $bd->lastInsertId();
            }

            // Imagem: nova (grava o ficheiro) ou remover
            $imagemAntiga = $prato['imagem'] ?? null;
            if ($enviou) {
                $imagemNova = guardarImagem($_FILES['imagem']['tmp_name'], $idPrato);
                if ($imagemNova === null) {
                    throw new RuntimeException('Não foi possível guardar a imagem.');
                }
                $bd->prepare('UPDATE pratos SET imagem = :imagem WHERE id = :id')
                   ->execute(['imagem' => $imagemNova, 'id' => $idPrato]);
            } elseif ($removerImagem) {
                $bd->prepare('UPDATE pratos SET imagem = NULL WHERE id = :id')->execute(['id' => $idPrato]);
            }

            $bd->commit();

            // Só depois de tudo certo se apaga o ficheiro da imagem antiga
            if ($enviou || $removerImagem) {
                apagarImagem($imagemAntiga);
            }

            $_SESSION['flash'] = 'Prato "' . $dados['nome'] . '" ' . ($aEditar ? 'atualizado.' : 'criado.');
            header('Location: pratos.php');
            exit;
        } catch (RuntimeException | PDOException $e) {
            if ($bd->inTransaction()) {
                $bd->rollBack();
            }
            apagarImagem($imagemNova);
            $erroBd = 'Não foi possível gravar o prato. ' . $e->getMessage();
        }
    }
}

$tituloPagina = $aEditar ? 'Editar prato' : 'Novo prato';
$titulo       = $tituloPagina;
$botao        = $aEditar ? 'Guardar alterações' : 'Criar prato';
$endereco     = $aEditar ? 'prato.php?id=' . $id : 'prato.php';

require __DIR__ . '/inc/topo.php';
?>
      <div class="max-w-2xl">
        <h1 class="font-titulo text-3xl font-bold tracking-tight"><?= $tituloPagina ?></h1>
        <p class="mt-1 text-sm"><a href="pratos.php" class="text-marca hover:underline">← Voltar aos pratos</a></p>

        <?php if ($naoEncontrado): ?>
          <p class="mt-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">Prato não encontrado. Pode já ter sido apagado.</p>
        <?php else: ?>

          <?php if ($erroBd !== ''): ?>
            <p class="mt-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><?= e($erroBd) ?></p>
          <?php endif; ?>

          <?php if ($erroBd === '' || $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
          <form action="<?= $endereco ?>" method="post" enctype="multipart/form-data" novalidate
                class="mt-6 flex flex-col gap-5 rounded-lg border border-slate-200 bg-white p-6">
            <?= campoCsrf() ?>

            <div>
              <label for="nome" class="mb-1 block text-sm font-medium">Nome</label>
              <input type="text" id="nome" name="nome" required maxlength="80" value="<?= e($dados['nome']) ?>"
                     class="<?= classesCampo(isset($erros['nome'])) ?>" <?= ariaErro($erros, 'nome') ?>>
              <?= erroCampo($erros, 'nome') ?>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
              <div>
                <label for="categoria_id" class="mb-1 block text-sm font-medium">Categoria</label>
                <select id="categoria_id" name="categoria_id" required class="<?= classesCampo(isset($erros['categoria_id'])) ?>" <?= ariaErro($erros, 'categoria_id') ?>>
                  <option value="">— escolha —</option>
                  <?php foreach ($categorias as $categoria): ?>
                    <option value="<?= $categoria['id'] ?>" <?= (string) $categoria['id'] === (string) $dados['categoria_id'] ? 'selected' : '' ?>><?= e($categoria['nome']) ?></option>
                  <?php endforeach; ?>
                </select>
                <?= erroCampo($erros, 'categoria_id') ?>
              </div>
              <div>
                <label for="preco" class="mb-1 block text-sm font-medium">Preço (€)</label>
                <input type="text" id="preco" name="preco" required inputmode="decimal" placeholder="12,50" value="<?= e($dados['preco']) ?>"
                       class="<?= classesCampo(isset($erros['preco'])) ?>" <?= ariaErro($erros, 'preco') ?>>
                <?= erroCampo($erros, 'preco') ?>
              </div>
            </div>

            <div>
              <label for="descricao" class="mb-1 block text-sm font-medium">Descrição</label>
              <textarea id="descricao" name="descricao" rows="3" required maxlength="400"
                        class="<?= classesCampo(isset($erros['descricao'])) ?>" <?= ariaErro($erros, 'descricao') ?>><?= e($dados['descricao']) ?></textarea>
              <?= erroCampo($erros, 'descricao') ?>
            </div>

            <div>
              <label for="ingredientes" class="mb-1 block text-sm font-medium">Ingredientes <span class="font-normal text-slate-500">(opcional, separados por vírgulas)</span></label>
              <input type="text" id="ingredientes" name="ingredientes" maxlength="200" value="<?= e($dados['ingredientes']) ?>"
                     class="<?= classesCampo(isset($erros['ingredientes'])) ?>" <?= ariaErro($erros, 'ingredientes') ?>>
              <?= erroCampo($erros, 'ingredientes') ?>
            </div>

            <div>
              <label for="imagem" class="mb-1 block text-sm font-medium">Imagem <span class="font-normal text-slate-500">(opcional · JPEG, PNG ou WebP · até 2 MB)</span></label>
              <?php if ($prato !== null && urlImagem($prato['imagem']) !== null): ?>
                <div class="mb-3 flex items-center gap-4">
                  <img src="<?= e(urlImagem($prato['imagem'], RAIZ_URL)) ?>" alt="Imagem atual de <?= e($prato['nome']) ?>" class="h-20 w-32 rounded object-cover">
                  <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="remover_imagem" value="1"> Remover a imagem
                  </label>
                </div>
              <?php endif; ?>
              <input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png,image/webp"
                     class="<?= classesCampo(isset($erros['imagem'])) ?>" <?= ariaErro($erros, 'imagem') ?>>
              <?= erroCampo($erros, 'imagem') ?>
            </div>

            <fieldset class="flex flex-col gap-2">
              <legend class="mb-1 text-sm font-medium">Prato do dia</legend>
              <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="pode_prato_dia" value="1" class="mt-1" <?= $dados['pode_prato_dia'] ? 'checked' : '' ?>>
                <span>Pode ser escolhido automaticamente como prato do dia
                  <span class="block text-slate-500">Nos dias em que não escolher nenhum, o site roda pelos pratos marcados.</span></span>
              </label>
              <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="e_sopa" value="1" class="mt-1" <?= $dados['e_sopa'] ? 'checked' : '' ?>>
                <span>É uma sopa (pode ser a sopa do dia)</span>
              </label>
            </fieldset>

            <div class="flex items-center gap-4">
              <button type="submit" class="rounded bg-marca px-4 py-2 font-medium text-white hover:bg-marca-escura focus:outline-none focus-visible:ring-2 focus-visible:ring-foco focus-visible:ring-offset-2"><?= $botao ?></button>
              <a href="pratos.php" class="text-sm text-slate-600 hover:underline">Cancelar</a>
            </div>
          </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>
<?php require __DIR__ . '/inc/fim.php'; ?>
