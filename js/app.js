document.addEventListener('DOMContentLoaded', function () {
    var activos = document.querySelectorAll('.tarjeta.activo').length;
    var pendientes = document.querySelectorAll('.tarjeta.pendiente').length;
    var total = activos + pendientes;

    document.getElementById('total-activos').textContent = activos;
    document.getElementById('total-pendientes').textContent = pendientes;
    document.getElementById('dona-texto').textContent = activos + '/' + total;

    var circunferencia = 2 * Math.PI * 54;
    var arco = document.getElementById('dona-activo');
    arco.style.strokeDasharray = '0 ' + circunferencia;
    setTimeout(function () {
        var largo = total ? (activos / total) * circunferencia : 0;
        arco.style.strokeDasharray = largo + ' ' + (circunferencia - largo);
    }, 150);

    document.querySelectorAll('.tarjeta').forEach(function (tarjeta, i) {
        tarjeta.style.animationDelay = (i * 80) + 'ms';
    });
});
