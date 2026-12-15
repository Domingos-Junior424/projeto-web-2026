# Sabores da Guiné

Site do restaurante em PHP + SQLite com reservas, galeria, página "Sobre nós", formulário de contacto e uma área de administração protegida por login.

## Como pôr a funcionar

Precisa do PHP 8.1 ou superior, com as extensões `pdo_sqlite`, `sqlite3`, `mbstring` e `gd` ligadas no Windows.

1. Abrir um terminal na pasta do site (a que tem o `index.php`).
2. A base de dados já está criada. Só precisa deste comando para a recriar, o que apaga tudo e volta aos dados iniciais:
   ```
   php bd/criar-bd.php
   ```
3. Arrancar o servidor na raiz do site, com o router (bloqueia `bd/` e `inc/`, serve a página 404, o `robots.txt` e o `sitemap.xml`):
   ```
   php -S localhost:8000
   ```
4. Abrir <http://localhost:8000/> (site) e <http://localhost:8000/admin/> (administração).

Em Apache basta pôr a pasta no servidor: o `.htaccess` faz o mesmo que o router (precisa de `mod_rewrite`; `mod_deflate` e `mod_expires` melhoram o desempenho).

Se o comando `php bd/criar-bd.php` correr sem erros e escrever "Base de dados criada...", está tudo certo. (O zip já traz a base criada, por isso só precisa deste comando se quiser voltar aos dados iniciais.)

## Entrar na administração

| | |
|---|---|
| Endereço | `/admin/` |
| Email | `admin@saboresdaguine.pt` |
| Palavra-passe | `-------` |

## O que o site tem

| Página | Ficheiro | Notas |
|---|---|---|
| Início | `index.php` | prato do dia e sopa do dia (da base de dados), horário, morada |
| Ementa | `ementa.php` | pesquisa e filtro por categoria (`js/ementa.js`) |
| Galeria | `galeria.php` | grelha com miniaturas e visualizador (setas, Esc) |
| Sobre nós | `sobre.php` | a casa, valores, equipa |
| Reservas | `reservas.php` | formulário validado; fica "pendente" até confirmar no admin |
| Contatos | `contatos.php` | morada, horário, mapa e formulário de mensagem |
| 404 / erros | `404.php`, `inc/erros.php` | página 404 e página 500 sem expor detalhes |
| SEO | `inc/head.php`, `robots.php`, `sitemap.php` | título, descrição, canonical, Open Graph, JSON-LD (Restaurant) |

## O que se faz no admin

| Página | Para quê |
|---|---|
| Painel | pedidos por confirmar, pessoas reservadas hoje, mensagens por ler, prato do dia |
| Reservas | filtrar (pendentes, confirmadas, próximas, passadas, canceladas); confirmar, cancelar, reabrir, apagar |
| Mensagens | ler, marcar lida/não lida, responder por email, apagar |
| Pratos / Categorias | criar, editar e apagar pratos (com imagem) e categorias da ementa |
| Prato do dia | escolher prato e sopa para cada data; em "Automático" o site roda sozinho pelos pratos marcados |
| Galeria | acrescentar (com miniatura automática), editar título/legenda/ordem, apagar |

## Organização das pastas

```
index.php ementa.php galeria.php sobre.php reservas.php contatos.php 404.php   páginas públicas
robots.php sitemap.php router.php .htaccess
inc/        head.php, cabecalho.php, rodape.php, funcoes.php, formularios.php (CSRF + anti-spam),
            erros.php, restaurante.php (dados e regras: mude aqui)
bd/         esquema.sql, dados.sql, criar-bd.php, ligacao.php, requisitos.php, sabores.sqlite
admin/      entrar.php, sair.php, index.php, reservas.php, mensagens.php, pratos.php, prato.php,
            categorias.php, prato-do-dia.php, galeria.php, config.php
admin/inc/  sessao.php, so-admin.php, ligacao.php, menu.php, topo.php/fim.php, imagens.php
admin/css/  output.css (gerado pelo Tailwind), tema.css, input.css
css/ js/ imagens/   estilo, scripts e imagens do site
uploads/    pratos/ e galeria/ (imagens enviadas pelo admin)
```

Para alterar classes Tailwind nas páginas do admin, gerar de novo o CSS (dentro de `admin/`):
`npx tailwindcss@3.4.17 -i css/input.css -o css/output.css --minify`

## Segurança

Palavra-passe só como hash; sessões com cookie `httponly`/`samesite`, novo id ao entrar, expiram após 2 h; limite de tentativas de login, reservas e mensagens por IP; token CSRF em todos os formulários (públicos e admin) e campo-isco anti-spam; SQL só com *prepared statements*; todo o texto escrito passa por `e()` (XSS); imagens validadas pelo conteúdo, máx. 2 MB e reencodadas; `.htaccess`/router bloqueiam a base de dados, `inc/` e a configuração; erros inesperados registados no log e mostrados como página genérica.

## Limitações conhecidas

- Não envia emails: nem confirmações de reserva nem avisos de mensagens novas. O restaurante vê tudo no admin e contacta o cliente por telefone/email.
- Um único administrador, definido em `admin/config.php`.
- O limite de 2 MB por imagem depende também do `upload_max_filesize` do PHP (por defeito 2 MB).
- O mapa da página Contatos é do Google Maps e precisa de internet.