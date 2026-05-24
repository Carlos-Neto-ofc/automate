
document.getElementById('data-envio').addEventListener('input', function (e) {
    let x = e.target.value.replace(/\D/g, '').match(/(\d{0,2})(\d{0,2})(\d{0,4})/);
    e.target.value = !x[2] ? x[1] : x[1] + '/' + x[2] + (x[3] ? '/' + x[3] : '');
});

document.getElementById('hora-envio').addEventListener('input', function (e) {
    let apenasNumeros = e.target.value.replace(/\D/g, '');
    let x = apenasNumeros.match(/(\d{0,2})(\d{0,2})/);
    e.target.value = !x[2] ? x[1] : x[1] + ':' + x[2];
});
function apenasNumerosNoTeclado(evento) {
    
    const teclasPermitidas = ['Backspace', 'Delete', 'Tab', 'ArrowLeft', 'ArrowRight', 'Enter'];
    
    if (teclasPermitidas.includes(evento.key)) {
        return; 
    }

    if (!/^[0-9]$/.test(evento.key)) {
        evento.preventDefault(); 
    }
}


document.getElementById('number').addEventListener('keydown', apenasNumerosNoTeclado);
