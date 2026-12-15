<?php
// Servido como /robots.txt
require __DIR__ . '/inc/funcoes.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nDisallow: " . RAIZ_PUBLICA . "admin/\nDisallow: " . RAIZ_PUBLICA . "bd/\n\nSitemap: " . urlBase() . "sitemap.xml\n";
