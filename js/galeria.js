// Abre as fotografias da galeria em grande

const botoes = [...document.querySelectorAll('.galeria__item')];
const caixa = document.querySelector('#visualizador');
const imagem = document.querySelector('#visualizador-imagem');
const titulo = document.querySelector('#visualizador-titulo');
const legenda = document.querySelector('#visualizador-legenda');
let atual = 0;
let botaoOrigem = null;

function mostrar(indice) {
    atual = (indice + botoes.length) % botoes.length; // dá a volta no fim e no princípio
    const dados = botoes[atual].dataset;
    imagem.src = dados.grande;
    imagem.alt = dados.titulo;
    titulo.textContent = dados.titulo;
    legenda.textContent = dados.legenda;
}

botoes.forEach((botao, indice) => {
    botao.addEventListener('click', () => {
        botaoOrigem = botao;
        mostrar(indice);
        caixa.showModal();
    });
});

document.querySelector('#visualizador-fechar').addEventListener('click', () => caixa.close());
document.querySelector('#visualizador-anterior').addEventListener('click', () => mostrar(atual - 1));
document.querySelector('#visualizador-seguinte').addEventListener('click', () => mostrar(atual + 1));

caixa.addEventListener('keydown', (evento) => {
    if (evento.key === 'ArrowLeft') mostrar(atual - 1);
    if (evento.key === 'ArrowRight') mostrar(atual + 1);
});

// Clicar fora da fotografia (no fundo escuro) também fecha
caixa.addEventListener('click', (evento) => {
    if (evento.target === caixa) caixa.close();
});

// Ao fechar, o foco volta à fotografia que se tinha aberto
caixa.addEventListener('close', () => {
    if (botaoOrigem) botaoOrigem.focus();
});
