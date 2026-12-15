<?php
// Dados do restaurante (morada, contactos, horário, regras das reservas)

$restaurante = [
    'nome'      => 'Sabores da Guiné',
    'morada'    => ['Rua República, n.º 100', '3045-116 Coimbra'],
    'telefone'  => '+351 930 633 000',
    'email'     => 'frakitojr08@gmail.com',
    'instagram' => 'https://www.instagram.com/sabores.245?exln=MTloM2hldDN6dGhxZQ%3D%3D&utm_source=qr',

    // Serviços: abre, fecha, e a hora da última reserva
    'servicos'  => [
        'almoco' => ['nome' => 'Almoço', 'abre' => '12:00', 'fecha' => '15:00', 'ultima' => '14:00'],
        'jantar' => ['nome' => 'Jantar', 'abre' => '19:00', 'fecha' => '23:00', 'ultima' => '22:00'],
    ],
    'dia_fechado' => 1,   // 1 = segunda-feira (como date('N'))

    // Regras das reservas
    'reservas' => [
        'passo_minutos'  => 30,   // de meia em meia hora
        'max_pessoas'    => 12,   // acima disto, pede-se que telefonem
        'capacidade'     => 40,   // lugares por serviço e por dia
        'antecedencia'   => 60,
        'dias_maximo'    => 60,
    ],
];

// O horário que se mostra ao público, calculado a partir dos serviços (uma só fonte de verdade)
$restaurante['horario'] = [];
foreach ($restaurante['servicos'] as $servico) {
    $restaurante['horario'][$servico['nome']] = $servico['abre'] . ' – ' . $servico['fecha'];
}
$restaurante['horario']['Encerrado'] = 'Segundas-feiras';

return $restaurante;
