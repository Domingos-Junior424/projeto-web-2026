<?php
// Confere se o PHP tem as extensões que o site precisa

// Devolve a lista das extensões em falta (vazia = está tudo bem).
function extensoesEmFalta(): array
{
    $emFalta = [];
    foreach (['pdo_sqlite', 'sqlite3', 'mbstring', 'gd'] as $extensao) {
        if (!extension_loaded($extensao)) {
            $emFalta[] = $extensao;
        }
    }
    return $emFalta;
}

// Texto que explica o que fazer.
function explicarExtensoes(array $emFalta): string
{
    return 'O PHP instalado neste computador não tem ativas as extensões: ' . implode(', ', $emFalta) . '. '
         . 'Abra o ficheiro php.ini (o terminal diz onde está com "php --ini"), apague o ponto e vírgula (;) '
         . 'do início das linhas "extension=' . implode('", "extension=', $emFalta) . '", guarde e volte a tentar. '
         . 'Passo a passo no README.md, na secção "Se aparecer could not find driver".';
}
