<?php
// Pedido de reserva

require __DIR__ . '/inc/funcoes.php';
$restaurante = require __DIR__ . '/inc/restaurante.php';
require __DIR__ . '/inc/formularios.php';

$regras = $restaurante['reservas'];
$horas  = horasDeReserva($restaurante);

$dados = ['nome' => '', 'email' => '', 'telefone' => '', 'data' => '', 'hora' => '', 'pessoas' => '2', 'notas' => ''];
$erros = [];
$erroGeral = '';
$sucesso = $_SESSION['reserva_ok'] ?? null;
unset($_SESSION['reserva_ok']);

$hoje   = new DateTimeImmutable('today');
$maxima = $hoje->modify('+' . $regras['dias_maximo'] . ' days');

try {
    require __DIR__ . '/bd/ligacao.php';
} catch (RuntimeException | PDOException $erro) {
    $erroGeral = 'De momento não conseguimos receber reservas online. Ligue-nos para ' . $restaurante['telefone'] . '.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erroGeral === '') {
    foreach (array_keys($dados) as $campo) {
        $dados[$campo] = campoTexto($campo);
    }

    if (!pedidoValido()) {
        $erroGeral = 'O formulário expirou ou é inválido. Atualize a página e tente de novo.';
    } else {
        // Validar
        if (mb_strlen($dados['nome']) < 2 || mb_strlen($dados['nome']) > 80) {
            $erros['nome'] = 'Indique o seu nome (2 a 80 letras).';
        }
        if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($dados['email']) > 120) {
            $erros['email'] = 'Indique um email válido.';
        }
        if (!telefoneValido($dados['telefone'])) {
            $erros['telefone'] = 'Indique um telefone válido, com 9 a 15 algarismos.';
        }

        $data = lerData($dados['data']);
        if ($data === null) {
            $erros['data'] = 'Escolha uma data.';
        } elseif ((int) $data->format('N') === $restaurante['dia_fechado']) {
            $erros['data'] = 'Estamos fechados às segundas-feiras. Escolha outro dia.';
        } elseif ($data < $hoje) {
            $erros['data'] = 'Essa data já passou.';
        } elseif ($data > $maxima) {
            $erros['data'] = 'Só aceitamos reservas até ' . $maxima->format('d/m/Y') . '.';
        }

        // A que serviço pertence a hora escolhida?
        $servico = null;
        foreach ($horas as $chave => $lista) {
            if (in_array($dados['hora'], $lista, true)) {
                $servico = $chave;
            }
        }
        if ($servico === null) {
            $erros['hora'] = 'Escolha uma hora da lista.';
        } elseif ($data !== null && !isset($erros['data']) && $data == $hoje
                  && strtotime($dados['hora']) < time() + $regras['antecedencia'] * 60) {
            $erros['hora'] = 'Para hoje precisamos de ' . $regras['antecedencia'] . ' minutos de antecedência. Escolha outra hora ou ligue-nos.';
        }

        $pessoas = filter_var($dados['pessoas'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $regras['max_pessoas']]]);
        if ($pessoas === false) {
            $erros['pessoas'] = 'Para 1 a ' . $regras['max_pessoas'] . ' pessoas. Para grupos maiores, ligue-nos.';
        }
        if (mb_strlen($dados['notas']) > 300) {
            $erros['notas'] = 'As notas têm no máximo 300 letras.';
        }

        // Gravar
        if (count($erros) === 0) {
            try {
                if (limiteExcedido($bd, 'reserva', 5, 3600)) {
                    $erroGeral = 'Fez demasiados pedidos seguidos. Tente de novo daqui a uma hora ou ligue-nos.';
                } else {
                    // Bloqueia a base enquanto conta os lugares
                    $bd->exec('BEGIN IMMEDIATE');
                    try {
                        $dia = $data->format('Y-m-d');

                        $consulta = $bd->prepare("SELECT COALESCE(SUM(pessoas), 0) FROM reservas
                                                  WHERE data = :data AND servico = :servico AND estado <> 'cancelada'");
                        $consulta->execute(['data' => $dia, 'servico' => $servico]);
                        $ocupados = (int) $consulta->fetchColumn();

                        $consulta = $bd->prepare("SELECT COUNT(*) FROM reservas
                                                  WHERE lower(email) = lower(:email) AND data = :data AND servico = :servico AND estado <> 'cancelada'");
                        $consulta->execute(['email' => $dados['email'], 'data' => $dia, 'servico' => $servico]);
                        $repetida = (int) $consulta->fetchColumn() > 0;

                        if ($ocupados + $pessoas > $regras['capacidade']) {
                            $erros['hora'] = 'Já não temos lugares para ' . $pessoas . ' pessoas nesse serviço. Experimente outro horário ou outro dia.';
                            $bd->exec('ROLLBACK');
                        } elseif ($repetida) {
                            $erros['data'] = 'Já recebemos um pedido seu para esse ' . mb_strtolower($restaurante['servicos'][$servico]['nome']) . '. Para o alterar, ligue-nos.';
                            $bd->exec('ROLLBACK');
                        } else {
                            $bd->prepare('INSERT INTO reservas (nome, email, telefone, data, hora, servico, pessoas, notas)
                                          VALUES (:nome, :email, :telefone, :data, :hora, :servico, :pessoas, :notas)')
                               ->execute([
                                   'nome' => $dados['nome'], 'email' => $dados['email'], 'telefone' => $dados['telefone'],
                                   'data' => $dia, 'hora' => $dados['hora'], 'servico' => $servico,
                                   'pessoas' => $pessoas, 'notas' => $dados['notas'],
                               ]);
                            $numero = (int) $bd->lastInsertId();
                            $bd->exec('COMMIT');

                            registarTentativa($bd, 'reserva');
                            $_SESSION['reserva_ok'] = [
                                'numero' => $numero, 'nome' => $dados['nome'], 'email' => $dados['email'],
                                'data' => $data->format('d/m/Y'), 'dia' => DIAS_SEMANA[(int) $data->format('w')],
                                'hora' => $dados['hora'], 'pessoas' => $pessoas,
                            ];
                            session_regenerate_id(true);
                            header('Location: reservas.php#confirmacao');
                            exit;
                        }
                    } catch (Throwable $erro) {
                        $bd->exec('ROLLBACK');
                        throw $erro;
                    }
                }
            } catch (PDOException $erro) {
                error_log('[Sabores] reserva: ' . $erro->getMessage());
                $erroGeral = 'Não foi possível guardar o pedido. Tente de novo ou ligue-nos para ' . $restaurante['telefone'] . '.';
            }
        }
    }
}

$paginaAtual   = 'reservas';
$tituloPagina  = 'Reservas';
$descricao     = 'Reserve mesa no Sabores da Guiné, em Coimbra: escolha o dia, a hora e o número de pessoas.';
$paginaFicheiro = 'reservas.php';
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
<?php require __DIR__ . '/inc/head.php'; ?>
    <script src="js/reservas.js" defer></script>
</head>
<body>

<?php require __DIR__ . '/inc/cabecalho.php'; ?>

    <main id="conteudo" class="contentor seccao">

        <h1>Reservas</h1>
        <p class="intro">Reserve a sua mesa em menos de um minuto. Confirmamos o pedido por telefone ou e-mail.</p>

        <?php if ($sucesso !== null): ?>
            <section class="aviso aviso--ok" id="confirmacao" role="status" tabindex="-1">
                <h2>Pedido recebido, <?= e(explode(' ', $sucesso['nome'])[0]) ?>!</h2>
                <p>
                    Mesa para <strong><?= (int) $sucesso['pessoas'] ?> <?= $sucesso['pessoas'] === 1 ? 'pessoa' : 'pessoas' ?></strong>
                    na <?= e($sucesso['dia']) ?>, <strong><?= e($sucesso['data']) ?> às <?= e($sucesso['hora']) ?></strong>
                    (pedido n.º <?= (int) $sucesso['numero'] ?>).
                </p>
                <p>
                    O pedido fica <strong>pendente</strong> até o confirmarmos. Vamos contactá-lo para
                    <?= e($sucesso['email']) ?> ou por telefone. Para alterar ou cancelar, ligue
                    <a href="tel:<?= e(preg_replace('/\s+/', '', $restaurante['telefone'])) ?>"><?= e($restaurante['telefone']) ?></a>.
                </p>
                <p><a href="ementa.php" class="botao botao--pequeno">Ver a ementa</a></p>
            </section>
        <?php else: ?>

        <div class="duas-colunas duas-colunas--form">

            <form method="post" action="reservas.php" class="formulario painel" data-reservas
                  data-fechado="<?= (int) $restaurante['dia_fechado'] ?>" data-antecedencia="<?= (int) $regras['antecedencia'] ?>">
                <?= camposSeguranca() ?>

                <?php if ($erroGeral !== ''): ?>
                    <p class="aviso aviso--erro" role="alert"><?= e($erroGeral) ?></p>
                <?php endif; ?>

                <div class="campo">
                    <label for="nome">Nome</label>
                    <input type="text" id="nome" name="nome" required minlength="2" maxlength="80" autocomplete="name" value="<?= e($dados['nome']) ?>"<?= ariaCampo($erros, 'nome') ?>>
                    <?= erroDoCampo($erros, 'nome') ?>
                </div>

                <div class="grelha-campos">
                    <div class="campo">
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email" required maxlength="120" autocomplete="email" value="<?= e($dados['email']) ?>"<?= ariaCampo($erros, 'email') ?>>
                        <?= erroDoCampo($erros, 'email') ?>
                    </div>
                    <div class="campo">
                        <label for="telefone">Telefone</label>
                        <input type="tel" id="telefone" name="telefone" required maxlength="20" autocomplete="tel" placeholder="+351 9xx xxx xxx" value="<?= e($dados['telefone']) ?>"<?= ariaCampo($erros, 'telefone') ?>>
                        <?= erroDoCampo($erros, 'telefone') ?>
                    </div>
                </div>

                <div class="grelha-campos grelha-campos--3">
                    <div class="campo">
                        <label for="data">Data</label>
                        <input type="date" id="data" name="data" required min="<?= $hoje->format('Y-m-d') ?>" max="<?= $maxima->format('Y-m-d') ?>" value="<?= e($dados['data']) ?>"<?= ariaCampo($erros, 'data') ?>>
                        <?= erroDoCampo($erros, 'data') ?>
                    </div>
                    <div class="campo">
                        <label for="hora">Hora</label>
                        <select id="hora" name="hora" required<?= ariaCampo($erros, 'hora') ?>>
                            <option value="">— escolha —</option>
                            <?php foreach ($horas as $chave => $lista): ?>
                                <optgroup label="<?= e($restaurante['servicos'][$chave]['nome']) ?>">
                                    <?php foreach ($lista as $hora): ?>
                                        <option value="<?= $hora ?>" <?= $dados['hora'] === $hora ? 'selected' : '' ?>><?= $hora ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <?= erroDoCampo($erros, 'hora') ?>
                    </div>
                    <div class="campo">
                        <label for="pessoas">Pessoas</label>
                        <select id="pessoas" name="pessoas" required<?= ariaCampo($erros, 'pessoas') ?>>
                            <?php for ($n = 1; $n <= $regras['max_pessoas']; $n++): ?>
                                <option value="<?= $n ?>" <?= (string) $n === $dados['pessoas'] ? 'selected' : '' ?>><?= $n ?></option>
                            <?php endfor; ?>
                        </select>
                        <?= erroDoCampo($erros, 'pessoas') ?>
                    </div>
                </div>

                <div class="campo">
                    <label for="notas">Notas <span class="campo__opcional">(opcional: alergias, cadeira de criança…)</span></label>
                    <textarea id="notas" name="notas" rows="3" maxlength="300"<?= ariaCampo($erros, 'notas') ?>><?= e($dados['notas']) ?></textarea>
                    <?= erroDoCampo($erros, 'notas') ?>
                </div>

                <button type="submit" class="botao">Pedir reserva</button>
            </form>

            <aside class="painel" aria-label="Informação sobre as reservas">
                <h2 class="etiqueta">Bom saber</h2>
                <dl class="horario">
                    <?php foreach ($restaurante['horario'] as $nome => $horario): ?>
                        <div><dt><?= e($nome) ?></dt><dd><?= e($horario) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
                <ul class="lista-simples">
                    <li>Última reserva: almoço às <?= e($restaurante['servicos']['almoco']['ultima']) ?>, jantar às <?= e($restaurante['servicos']['jantar']['ultima']) ?>.</li>
                    <li>Reservas até <?= (int) $regras['dias_maximo'] ?> dias à frente.</li>
                    <li>Grupos com mais de <?= (int) $regras['max_pessoas'] ?> pessoas: ligue
                        <a href="tel:<?= e(preg_replace('/\s+/', '', $restaurante['telefone'])) ?>"><?= e($restaurante['telefone']) ?></a>.</li>
                    <li>O pedido só fica garantido depois de o confirmarmos.</li>
                </ul>
            </aside>
        </div>
        <?php endif; ?>

    </main>

<?php require __DIR__ . '/inc/rodape.php'; ?>

</body>
</html>
