<?php
// Login do admin

require __DIR__ . '/config.php';
require __DIR__ . '/inc/sessao.php';

// Já tem sessão iniciada? Vai diretamente para o painel.
if (!empty($_SESSION['admin'])) {
    header('Location: ' . ADMIN_URL);
    exit;
}

$email = '';
$erro  = '';

function credenciaisCertas(string $email, string $passe): bool
{
    $passeCerta = password_verify($passe, ADMIN_PASSE);
    $emailCerto = hash_equals(ADMIN_EMAIL, strtolower($email));
    return $passeCerta && $emailCerto;
}

// Aviso deixado por outra página (ex.: sessão expirada). Mostra-se uma vez e apaga-se.
$aviso = $_SESSION['aviso'] ?? '';
unset($_SESSION['aviso']);
if (isset($_GET['saiu'])) {
    $aviso = 'Sessão terminada.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $email = trim($_POST['email'] ?? '');
    $passe = $_POST['palavra_passe'] ?? ''; // a palavra-passe não leva trim

    try {
        require __DIR__ . '/inc/ligacao.php';

        if (limiteExcedido($bd, 'login', LOGIN_MAX_FALHAS, LOGIN_JANELA)) {
            $erro = 'Demasiadas tentativas falhadas. Tente de novo dentro de ' . intdiv(LOGIN_JANELA, 60) . ' minutos.';
        } elseif ($email === '' || $passe === '') {
            $erro = 'Preencha o email e a palavra-passe.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'Indique um email válido.';
        } elseif (!credenciaisCertas($email, $passe)) {
            // Mensagem igual para os dois casos: não revela se o email existe.
            registarTentativa($bd, 'login');
            $erro = 'Email ou palavra-passe incorretos.';
        } else {
            limparTentativas($bd, 'login');
            session_regenerate_id(true); // novo id de sessão ao mudar de privilégio
            $_SESSION['admin'] = true;
            $_SESSION['ultima_atividade'] = time();
            header('Location: ' . ADMIN_URL);
            exit;
        }
    } catch (RuntimeException | PDOException $e) {
        $erro = 'Não foi possível ligar à base de dados. ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Entrar · Sabores da Guiné Admin</title>
  <link rel="stylesheet" href="<?= ADMIN_URL ?>css/output.css">
</head>
<body class="bg-fundo text-texto font-texto antialiased min-h-screen flex flex-col">

  <header class="bg-escuro text-white">
    <div class="mx-auto max-w-6xl px-4 py-4 flex items-baseline gap-2">
      <span class="font-titulo text-2xl font-bold tracking-tight">Sabores da Guiné</span>
      <span class="text-xs uppercase tracking-widest text-green-200">administração</span>
    </div>
  </header>

  <main class="flex-1 px-4 py-12 flex items-start justify-center">
    <div class="w-full max-w-sm flex flex-col gap-6">

      <div class="text-center">
        <h1 class="font-titulo text-3xl font-bold tracking-tight">Administração</h1>
        <p class="text-slate-500 mt-1">Acesso reservado</p>
      </div>

      <?php if ($aviso !== ''): ?>
        <p class="rounded border border-sky-200 bg-sky-50 px-3 py-2 text-sm text-sky-800" role="status"><?= e($aviso) ?></p>
      <?php endif; ?>

      <form action="entrar.php" method="post" class="rounded-lg border border-slate-200 bg-white p-6 flex flex-col gap-4">
        <?= campoCsrf() ?>

        <div class="flex flex-col gap-1">
          <label for="email" class="text-sm font-medium">Email</label>
          <input type="email" id="email" name="email" required autocomplete="username" autofocus
                 value="<?= e($email) ?>"
                 class="rounded border border-slate-300 px-3 py-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">
        </div>

        <div class="flex flex-col gap-1">
          <label for="palavra_passe" class="text-sm font-medium">Palavra-passe</label>
          <input type="password" id="palavra_passe" name="palavra_passe" required autocomplete="current-password"
                 class="rounded border border-slate-300 px-3 py-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">
        </div>

        <?php if ($erro !== ''): ?>
          <p class="rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert"><?= e($erro) ?></p>
        <?php endif; ?>

        <button type="submit" class="rounded bg-marca px-4 py-2 font-medium text-white hover:bg-marca-escura focus:outline-none focus-visible:ring-2 focus-visible:ring-foco focus-visible:ring-offset-2">
          Entrar
        </button>
      </form>

      <p class="text-center text-sm"><a href="<?= RAIZ_URL ?>index.php" class="text-marca hover:underline">← Voltar ao site</a></p>
    </div>
  </main>

</body>
</html>
