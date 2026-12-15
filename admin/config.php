<?php

const ADMIN_EMAIL = 'admin@saboresdaguine.pt';
const ADMIN_PASSE = '$2y$10$IHWDOLzFDU34nWtBC6ThLORTq8BLGYxoLYNkwGH.PyzTXDrHlj1P.';

// Tentativas de login falhadas permitidas (por IP)
const LOGIN_MAX_FALHAS = 5;
const LOGIN_JANELA     = 900;   // segundos (15 minutos)

// Tempo sem atividade até a sessão terminar
const SESSAO_INATIVIDADE = 7200; // segundos (2 horas)
