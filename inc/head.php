<?php
// <head> igual em todas as páginas

$tituloCompleto = ($tituloPagina ?? '') === '' ? 'Sabores da Guiné · Cozinha guineense em Coimbra' : $tituloPagina . ' · Sabores da Guiné';
$canonico = urlBase() . ($paginaFicheiro ?? '');
$imagemSocial = urlBase() . 'imagens/sala.jpg';
?>
    <meta charset="UTF-8">
<?php if (!empty($baseHref)): ?>    <base href="<?= e($baseHref) ?>">
<?php endif; ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($tituloCompleto) ?></title>
    <meta name="description" content="<?= e($descricao ?? '') ?>">
    <?php if (!empty($semIndexar)): ?><meta name="robots" content="noindex, follow"><?php endif; ?>
    <link rel="canonical" href="<?= e($canonico) ?>">
    <link rel="icon" href="<?= RAIZ_PUBLICA ?>imagens/logo-icone.jpg" type="image/jpeg">
    <meta name="theme-color" content="#1e5631">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_PT">
    <meta property="og:site_name" content="Sabores da Guiné">
    <meta property="og:title" content="<?= e($tituloCompleto) ?>">
    <meta property="og:description" content="<?= e($descricao ?? '') ?>">
    <meta property="og:url" content="<?= e($canonico) ?>">
    <meta property="og:image" content="<?= e($imagemSocial) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="css/styles.css">
    <script src="js/menu.js" defer></script>
<?php if (!empty($dadosEstruturados)): ?>
    <script type="application/ld+json"><?= json_encode($dadosEstruturados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif; ?>
