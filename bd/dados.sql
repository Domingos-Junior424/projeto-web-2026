-- Dados iniciais (o prato do dia de hoje é acrescentado pelo criar-bd.php)

INSERT INTO categorias (id, nome, ordem) VALUES
  (1, 'Entradas',          1),
  (2, 'Pratos principais', 2),
  (3, 'Sobremesas',        3),
  (4, 'Bebidas',           4);

INSERT INTO pratos (id, categoria_id, nome, descricao, ingredientes, preco, imagem, pode_prato_dia, e_sopa) VALUES
  (1, 1, 'Sopa de legumes',
     'Legumes da época cozidos devagar, com um fio de óleo e um toque de piri-piri. Quentinha e leve, para começar bem.',
     'batata, cenoura, abóbora, cebola, piri-piri', 6.50, 'imagens/sopa-legumes.jpeg', 0, 1),
  (2, 1, 'Pastéis de peixe',
     'Pastéis estaladiços, com molho à parte.',
     'peixe, batata, salsa, piri-piri', 5.00, 'imagens/pasteis-peixe.jpeg', 0, 0),
  (3, 2, 'Cafriela',
     'Frango grelhado com limão, alho, cebola, especiarias e piri-piri. Chega com arroz e batata frita.',
     'frango, limão, alho, cebola, piri-piri, arroz', 12.50, 'imagens/cafriela-de-frango.webp', 1, 0),
  (4, 2, 'Chabéu de galinha',
     'Galinha estufada em óleo de palma, com cebola e tomate. Come-se com arroz branco.',
     'galinha, óleo de palma, cebola, tomate, arroz', 13.00, 'imagens/caldo-chabeu.webp', 1, 0),
  (5, 2, 'Caldo de mancarra',
     'Amendoim moído devagar, com carne e um fio de piri-piri. É o prato que mais saudades mata.',
     'amendoim, carne, cebola, piri-piri, arroz', 11.50, 'imagens/caldo-de-mancarra.webp', 1, 0),
  (6, 3, 'Doce de caju',
     'Caju cozido com açúcar até ficar macio e brilhante. Serve-se frio.',
     'caju, açúcar', 4.00, 'imagens/doce-caju.jpeg', 0, 0),
  (7, 3, 'Bolo de coco',
     'Fatia generosa, húmida, com coco ralado por cima.',
     'coco, ovos, farinha, açúcar', 4.00, 'imagens/bolo-coco.jpeg', 0, 0),
  (8, 4, 'Sumo de gengibre',
     'Feito na casa, com gengibre fresco e limão. Pica um bocadinho.',
     'gengibre, limão, açúcar', 3.00, 'imagens/sumo-gengibre.jpeg', 0, 0),
  (9, 4, 'Sumo de caju',
     'Doce e fresco, servido bem frio.',
     'caju, água, açúcar', 3.00, 'imagens/sumo-caju.jpeg', 0, 0);

-- Galeria
INSERT INTO galeria (titulo, legenda, imagem, ordem) VALUES
  ('A nossa sala',        'Mesas postas e luz baixa, para ficar mais um bocadinho.', 'imagens/sala.jpg',                 1),
  ('Caldo de mancarra',   'Amendoim moído devagar, com carne e piri-piri.',          'imagens/caldo-de-mancarra.webp',   2),
  ('Cafriela',            'Frango grelhado com limão, alho e piri-piri.',            'imagens/cafriela-de-frango.webp',  3),
  ('Chabéu de galinha',   'Galinha estufada em óleo de palma, com arroz branco.',    'imagens/caldo-chabeu.webp',        4),
  ('Sopa de legumes',     'Quentinha e leve, para começar bem.',                     'imagens/sopa-legumes.jpeg',        5),
  ('Pastéis de peixe',    'Estaladiços, com molho à parte.',                         'imagens/pasteis-peixe.jpeg',       6),
  ('Doce de caju',        'Caju cozido com açúcar, servido frio.',                   'imagens/doce-caju.jpeg',           7),
  ('Bolo de coco',        'Fatia generosa, húmida, com coco ralado.',                'imagens/bolo-coco.jpeg',           8),
  ('Sumo de caju',        'Doce e fresco, servido bem frio.',                        'imagens/sumo-caju.jpeg',           9);

