<?php
// Rodapé
$restaurante = $restaurante ?? require __DIR__ . '/restaurante.php';
?>
    <footer class="rodape">
        <div class="contentor rodape__interior">
            <div>
                <p class="rodape__titulo"><?= e($restaurante['nome']) ?></p>
                <p>Cozinha guineense.</p>
                <p><a href="reservas.php">Reservar mesa</a> · <a href="sobre.php">Sobre nós</a> · <a href="galeria.php">Galeria</a></p>
            </div>
            <div>
                <p class="rodape__titulo">Contactos</p>
                <address>
                    <?= implode('<br>', array_map('e', $restaurante['morada'])) ?><br>
                    <a href="tel:<?= e(preg_replace('/\s+/', '', $restaurante['telefone'])) ?>"><?= e($restaurante['telefone']) ?></a><br>
                    <a href="mailto:<?= e($restaurante['email']) ?>"><?= e($restaurante['email']) ?></a>
                </address>
            </div>
            <div>
                <p class="rodape__titulo">Horário</p>
                <p>
                    <?php foreach ($restaurante['horario'] as $nome => $horas): ?>
                        <?= e($nome) ?>: <?= e($horas) ?><br>
                    <?php endforeach; ?>
                </p>
                <p><a href="<?= e($restaurante['instagram']) ?>" target="_blank" rel="noopener">Instagram</a></p>
            </div>
        </div>
    </footer>
