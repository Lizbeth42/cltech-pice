document.addEventListener('DOMContentLoaded', function () {
    var activos = document.querySelectorAll('.tarjeta.activo').length;
    var pendientes = document.querySelectorAll('.tarjeta.pendiente').length;
    var total = activos + pendientes;
    var avance = total ? Math.round((activos / total) * 100) : 0;

    document.getElementById('total-activos').textContent = activos;
    document.getElementById('total-pendientes').textContent = pendientes;
    document.getElementById('avance').textContent = avance + '%';
    document.getElementById('barra-avance').style.width = avance + '%';

    document.querySelectorAll('.tarjeta').forEach(function (tarjeta, i) {
        tarjeta.style.animationDelay = (i * 80) + 'ms';
    });
});
