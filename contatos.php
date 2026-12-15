<?php
// Contatos e formulário de mensagem

require __DIR__ . '/inc/funcoes.php';
$restaurante = require __DIR__ . '/inc/restaurante.php';
require __DIR__ . '/inc/formularios.php';

$dados     = ['nome' => '', 'email' => '', 'assunto' => '', 'texto' => ''];
$erros     = [];
$erroGeral = '';
$enviado   = !empty($_SESSION['contacto_ok']);
unset($_SESSION['contacto_ok']);

try {
    require __DIR__ . '/bd/ligacao.php';
} catch (RuntimeException | PDOException $erro) {
    $erroGeral = 'De momento não conseguimos receber mensagens. Ligue-nos para ' . $restaurante['telefone'] . '.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erroGeral === '') {
    foreach (array_keys($dados) as $campo) {
        $dados[$campo] = campoTexto($campo);
    }

    if (!pedidoValido()) {
        $erroGeral = 'O formulário expirou ou é inválido. Atualize a página e tente de novo.';
    } else {
        if (mb_strlen($dados['nome']) < 2 || mb_strlen($dados['nome']) > 80) {
            $erros['nome'] = 'Indique o seu nome (2 a 80 letras).';
        }
        if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($dados['email']) > 120) {
            $erros['email'] = 'Indique um email válido.';
        }
        if (mb_strlen($dados['assunto']) < 3 || mb_strlen($dados['assunto']) > 100) {
            $erros['assunto'] = 'Indique o assunto (3 a 100 letras).';
        }
        if (mb_strlen($dados['texto']) < 10 || mb_strlen($dados['texto']) > 1000) {
            $erros['texto'] = 'Escreva a mensagem (10 a 1000 letras).';
        }

        if (count($erros) === 0) {
            try {
                if (limiteExcedido($bd, 'mensagem', 5, 3600)) {
                    $erroGeral = 'Enviou demasiadas mensagens seguidas. Tente de novo daqui a uma hora.';
                } else {
                    $bd->prepare('INSERT INTO mensagens (nome, email, assunto, texto) VALUES (:nome, :email, :assunto, :texto)')
                       ->execute($dados);
                    registarTentativa($bd, 'mensagem');
                    $_SESSION['contacto_ok'] = true;
                    header('Location: contatos.php#mensagem');
                    exit;
                }
            } catch (PDOException $erro) {
                error_log('[Sabores] mensagem: ' . $erro->getMessage());
                $erroGeral = 'Não foi possível enviar a mensagem. Tente de novo ou ligue-nos.';
            }
        }
    }
}

$paginaAtual    = 'contatos';
$tituloPagina   = 'Contatos';
$descricao      = 'Morada, telefone, horário e mapa do Sabores da Guiné, em Coimbra. Envie-nos uma mensagem.';
$paginaFicheiro = 'contatos.php';
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
<?php require __DIR__ . '/inc/head.php'; ?>
</head>
<body>

<?php require __DIR__ . '/inc/cabecalho.php'; ?>

    <main id="conteudo" class="contentor seccao">

        <h1>Venha ter connosco!</h1>

        <!-- Morada, horário e mapa -->
        <section class="seccao duas-colunas" aria-labelledby="t-onde">
            <div class="painel">
                <h2 id="t-onde">Onde estamos</h2>
                <address class="info-lista">
                    <p><strong>Morada</strong><br><?= implode('<br>', array_map('e', $restaurante['morada'])) ?></p>
                    <p><strong>Telefone</strong><br><a href="tel:<?= e(preg_replace('/\s+/', '', $restaurante['telefone'])) ?>"><?= e($restaurante['telefone']) ?></a></p>
                    <p><strong>E-mail</strong><br><a href="mailto:<?= e($restaurante['email']) ?>"><?= e($restaurante['email']) ?></a></p>
                </address>

                <h3>Horário</h3>
                <dl class="horario">
                    <?php foreach ($restaurante['horario'] as $nome => $horas): ?>
                        <div><dt><?= e($nome) ?></dt><dd><?= e($horas) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
                <p><a href="reservas.php" class="botao botao--pequeno">Reservar mesa</a></p>
            </div>

            <iframe title="Mapa com a localização do restaurante" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3047.3564717811973!2d-8.4638317!3d40.201132799999996!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xd22f8605d20313f%3A0xcb9ccd5aecef4019!2sR.%20Rep%C3%BAblica%20100%2C%203045-117%20Coimbra!5e0!3m2!1spt-PT!2spt!4v1794437323017!5m2!1spt-PT!2spt" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
        </section>

        <!-- Formulário de contacto -->
        <section class="seccao" aria-labelledby="t-mensagem" id="mensagem">
            <h2 id="t-mensagem">Envie-nos uma mensagem</h2>

            <?php if ($enviado): ?>
                <p class="aviso aviso--ok" role="status" tabindex="-1">Mensagem enviada. Obrigado! Respondemos assim que possível.</p>
            <?php else: ?>
                <form method="post" action="contatos.php#mensagem" class="formulario painel formulario--estreito">
                    <?= camposSeguranca() ?>

                    <?php if ($erroGeral !== ''): ?>
                        <p class="aviso aviso--erro" role="alert"><?= e($erroGeral) ?></p>
                    <?php endif; ?>

                    <div class="grelha-campos">
                        <div class="campo">
                            <label for="c-nome">Nome</label>
                            <input type="text" id="c-nome" name="nome" required minlength="2" maxlength="80" autocomplete="name" value="<?= e($dados['nome']) ?>"<?= ariaCampo($erros, 'nome') ?>>
                            <?= erroDoCampo($erros, 'nome') ?>
                        </div>
                        <div class="campo">
                            <label for="c-email">E-mail</label>
                            <input type="email" id="c-email" name="email" required maxlength="120" autocomplete="email" value="<?= e($dados['email']) ?>"<?= ariaCampo($erros, 'email') ?>>
                            <?= erroDoCampo($erros, 'email') ?>
                        </div>
                    </div>
                    <div class="campo">
                        <label for="c-assunto">Assunto</label>
                        <input type="text" id="c-assunto" name="assunto" required minlength="3" maxlength="100" value="<?= e($dados['assunto']) ?>"<?= ariaCampo($erros, 'assunto') ?>>
                        <?= erroDoCampo($erros, 'assunto') ?>
                    </div>
                    <div class="campo">
                        <label for="c-texto">Mensagem</label>
                        <textarea id="c-texto" name="texto" rows="5" required minlength="10" maxlength="1000"<?= ariaCampo($erros, 'texto') ?>><?= e($dados['texto']) ?></textarea>
                        <?= erroDoCampo($erros, 'texto') ?>
                    </div>
                    <button type="submit" class="botao">Enviar mensagem</button>
                </form>
            <?php endif; ?>
        </section>

    </main>

<?php require __DIR__ . '/inc/rodape.php'; ?>

</body>
</html>
