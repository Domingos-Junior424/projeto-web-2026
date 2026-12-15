// Pede confirmação antes de apagar

const caixa     = document.querySelector('#confirmar-apagar');
const nomeAlvo  = document.querySelector('#confirmar-nome');
const avisoAlvo = document.querySelector('#confirmar-aviso');
let formularioPendente = null;

document.querySelectorAll('form[data-apagar]').forEach((formulario) => {
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        formularioPendente = formulario;
        nomeAlvo.textContent = formulario.dataset.apagar;
        avisoAlvo.textContent = formulario.dataset.aviso || 'Não se pode desfazer.';
        caixa.showModal();
    });
});

document.querySelector('#confirmar-cancelar').addEventListener('click', () => caixa.close());

document.querySelector('#confirmar-ok').addEventListener('click', () => {
    caixa.close();
    if (formularioPendente) {
        formularioPendente.submit();
    }
});
