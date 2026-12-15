<?php
// Servido como /sitemap.xml
require __DIR__ . '/inc/funcoes.php';
header('Content-Type: application/xml; charset=utf-8');

$paginas = ['' => '1.0', 'ementa.php' => '0.9', 'reservas.php' => '0.9', 'galeria.php' => '0.6', 'sobre.php' => '0.6', 'contatos.php' => '0.7'];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($paginas as $ficheiro => $prioridade) {
    echo '  <url><loc>' . htmlspecialchars(urlBase() . $ficheiro, ENT_XML1) . '</loc><priority>' . $prioridade . '</priority></url>' . "\n";
}
echo '</urlset>' . "\n";
