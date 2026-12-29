function mostrarAlertaFarmacia({ titulo = 'Aviso', texto = '', icono = 'info', confirmarUrl = null, onConfirm = null }) {
    if (typeof Swal === 'undefined') {
        if (confirmarUrl) {
            if (confirm(`${titulo}\n${texto}`)) window.location.href = confirmarUrl;
        } else if (typeof onConfirm === 'function') {
            if (confirm(`${titulo}\n${texto}`)) onConfirm();
        } else {
            alert(`${titulo}: ${texto}`);
        }
        return;
    }

    if (confirmarUrl || typeof onConfirm === 'function') {
        Swal.fire({
            title: titulo,
            text: texto,
            icon: icono,
            showCancelButton: true,
            confirmButtonText: 'Sí, continuar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#205278'
        }).then((result) => {
            if (result.isConfirmed) {
                if (typeof onConfirm === 'function') onConfirm();
                if (confirmarUrl) window.location.href = confirmarUrl;
            }
        });
    } else {
        Swal.fire({
            title: titulo,
            text: texto,
            icon: icono,
            confirmButtonColor: '#205278',
            timer: icono === 'success' ? 2600 : undefined,
            timerProgressBar: icono === 'success'
        });
    }
}

function mostrarToastFarmacia({ titulo = '', icono = 'warning', posicion = 'top-end', duracion = 4500 }) {
    if (typeof Swal === 'undefined') return;
    const Toast = Swal.mixin({
        toast: true,
        position: posicion,
        showConfirmButton: false,
        timer: duracion,
        timerProgressBar: true
    });
    Toast.fire({ icon: icono, title: titulo });
}