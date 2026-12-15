// Ajudas no formulário de reservas

const formulario = document.querySelector('[data-reservas]');

if (formulario) {
    const campoData = formulario.querySelector('#data');
    const campoHora = formulario.querySelector('#hora');
    const diaFechado = Number(formulario.dataset.fechado);          // 1 = segunda-feira
    const antecedencia = Number(formulario.dataset.antecedencia);   // minutos

    function dataLocal(data) {
        const mes = String(data.getMonth() + 1).padStart(2, '0');
        const dia = String(data.getDate()).padStart(2, '0');
        return data.getFullYear() + '-' + mes + '-' + dia;
    }

    function atualizar() {
        const valor = campoData.value;
        campoData.setCustomValidity('');

        if (valor) {
            const escolhida = new Date(valor + 'T12:00');
            const diaSemana = escolhida.getDay() === 0 ? 7 : escolhida.getDay(); // 1 a 7, como no PHP
            if (diaSemana === diaFechado) {
                campoData.setCustomValidity('Estamos fechados às segundas-feiras. Escolha outro dia.');
                campoData.reportValidity();
            }
        }

        const agora = new Date();
        const limite = new Date(agora.getTime() + antecedencia * 60000);
        const ehHoje = valor === dataLocal(agora);

        campoHora.querySelectorAll('option[value]:not([value=""])').forEach((opcao) => {
            const [h, m] = opcao.value.split(':').map(Number);
            const instante = new Date(agora.getFullYear(), agora.getMonth(), agora.getDate(), h, m);
            opcao.disabled = ehHoje && instante < limite;
        });
        if (campoHora.selectedOptions[0] && campoHora.selectedOptions[0].disabled) {
            campoHora.value = '';
        }
    }

    campoData.addEventListener('change', atualizar);
    atualizar();
}
