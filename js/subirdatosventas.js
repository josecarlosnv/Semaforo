
document.getElementById('piso').addEventListener('change', function () {
    let piso = this.value; // Obtenemos el valor seleccionado

    if (piso >= 1 && piso <= 10) {
        document.getElementById('elevador_container').style.display = 'block';
        document.getElementById('escaleras_container').style.display = 'block';
    } else {
        document.getElementById('elevador_container').style.display = 'none';
        document.getElementById('escaleras_container').style.display = 'none';

        // Asignar el valor "No" a los selects de elevador y escaleras amplias
        document.getElementById('elevador').value = 'No';
        document.getElementById('escaleras_amplias').value = 'No';
    }
});

document.getElementById('restriccion_horario').addEventListener('change', function () {
    let restriccionHorario = this.value; // Obtenemos el valor seleccionado

    if (restriccionHorario === "si") {
        document.getElementById('horario-section').style.display = 'block';
    } else {
        document.getElementById('horario-section').style.display = 'none';
        // Resetear el valor del campo de horario
        document.getElementById('horario').value = 'no';
    }
});

document.getElementById('permiso_acceso').addEventListener('change', function () {
    let permisoAcceso = this.value; // Obtener el valor seleccionado

    if (permisoAcceso === "si") {
        document.getElementById('acceso-section').style.display = 'block'; // Mostrar la sección de detalle de acceso
    } else {
        document.getElementById('acceso-section').style.display = 'none';  // Ocultar la sección
        document.getElementById('detalle_acceso').value = ''; // Restablecer el valor del detalle de acceso
    }
});

document.getElementById('permiso_descarga').addEventListener('change', function () {
    let permisoDescarga = this.value; // Obtener el valor seleccionado

    if (permisoDescarga === "si") {
        document.getElementById('descarga-section').style.display = 'block'; // Mostrar la sección de detalle de descarga
    } else {
        document.getElementById('descarga-section').style.display = 'none';  // Ocultar la sección
        document.getElementById('detalle_descarga').value = ''; // Restablecer el valor del detalle de descarga
    }
});

document.getElementById('pedido_liq').addEventListener('change', function () {
    let pedidoLiq = this.value; // Obtener el valor seleccionado

    if (pedidoLiq === "No") {
        document.getElementById('autorizo-container').style.display = 'block'; // Mostrar el campo de autorización
    } else {
        document.getElementById('autorizo-container').style.display = 'none';  // Ocultar el campo de autorización
        document.getElementById('autorizo').value = ''; // Restablecer el valor del campo de autorización
    }
});


document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('additionalDataForm');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    /* ───── 1. Confirmar que realmente quiere subir datos ───── */
    const { isConfirmed } = await Swal.fire({
      title: '¿Estás seguro?',
      text: '¿Deseas subir los datos para este pedido?',
      icon: 'question',
      confirmButtonText: 'Sí, subir',
      cancelButtonText: 'Cancelar',
      showCancelButton: true
    });

    if (!isConfirmed) return;

    /* ───── 2. Intentar guardar (sin sobrescribir) ───── */
    await enviarFormulario(0);
  });

  async function enviarFormulario(overwrite = 0) {
    const formData = new FormData(document.getElementById('additionalDataForm'));
    formData.append('overwrite', overwrite);

    try {
      const res = await fetch('./php/guardar_datos_venta.php', {
        method: 'POST',
        body: formData
      });
      const data = await res.json();

      /* ── Ya existe registro y todavía no hubo autorización para reemplazar ── */
      if (data.exists) {
        const { isConfirmed } = await Swal.fire({
          title: 'Pedido ya registrado',
          text: 'Ya hay datos para este pedido. ¿Deseas reemplazarlos?',
          icon: 'warning',
          confirmButtonText: 'Sí, reemplazar',
          cancelButtonText: 'Cancelar',
          showCancelButton: true
        });
        if (isConfirmed) {
          await enviarFormulario(1); // Vuelve a enviar, ahora autorizando overwrite
        }
        return;
      }

      /* ── Éxito ── */
      if (data.success) {
        Swal.fire({
          title: 'Éxito',
          text: 'Datos guardados correctamente.',
          icon: 'success'
        });
        document.getElementById('additionalDataForm').reset();
      } else {
        /* ── Error devuelto por el servidor ── */
        Swal.fire({
          title: 'Error',
          text: data.message || 'No se pudieron guardar los datos.',
          icon: 'error'
        });
      }
    } catch (err) {
      /* ── Error de red / fetch ── */
      console.error(err);
      Swal.fire({
        title: 'Error',
        text: 'Error al enviar los datos.',
        icon: 'error'
      });
    }
  }
});
