document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('additionalDataForm');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const payload = {
            tipo_incidencia : document.getElementById('incidencia').value,
            pro_anticipacion: document.getElementById('programo_select').value,
            diasPermitidos: document.getElementById('diasPermitidos').value,
            permiso         : document.getElementById('permiso_select').value,
            id_empleado     : document.getElementById('id_empleado').value
        };

        // ⚠️ Verificación rápida
        if (!payload.tipo_incidencia || !payload.id_empleado) {
            Swal.fire('Campos incompletos', 'Llena todos los campos obligatorios.', 'warning');
            return;
        }

        // 👉 Pregunta de confirmación
        Swal.fire({
            title: '¿Estás seguro?',
            text : '¿Deseas registrar esta incidencia?',
            icon : 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, guardar',
            cancelButtonText : 'Cancelar'
        }).then(async (result) => {
            if (!result.isConfirmed) return;   // Canceló

            try {
                const res  = await fetch('guardar_incidencia.php', {
                    method : 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body   : JSON.stringify(payload)
                });
                const data = await res.json();

                if (data.success) {
                    Swal.fire('¡Éxito!', data.message, 'success')
                         .then(() => form.reset());
                } else {
                    Swal.fire('Atención', data.message, 'warning');
                }
            } catch (err) {
                console.error(err);
                Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
            }
        });
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const form   = document.getElementById('pedidoForm');
    const result = document.getElementById('result');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        result.innerHTML = 'Cargando…';

        const idEmpleado = document.getElementById('id_incidencias').value.trim();
        if (!idEmpleado) return;

        try {
            const response = await fetch('cargar_incidencias.php', {
                method : 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body   : `id_empleado=${encodeURIComponent(idEmpleado)}`
            });

            const html = await response.text();
            result.innerHTML = html;

        } catch (err) {
            console.error(err);
            result.innerHTML = '<p style="color:red">Error al obtener los datos.</p>';
        }
    });
});
document.getElementById('btn-todas-excel').addEventListener('click', () => {
    window.open('exportar_todas.php', '_blank');
});

document.getElementById('btn-por-empleado-excel').addEventListener('click', () => {
    const idEmpleado = document.getElementById('id_incidencias').value.trim();
    if (!idEmpleado) {
        Swal.fire('Atención', 'Por favor ingrese un ID de empleado antes de descargar.', 'warning');
        return;
    }
    window.open('exportar_por_empleado.php?id_empleado=' + encodeURIComponent(idEmpleado), '_blank');
});
document.addEventListener('DOMContentLoaded', async () => {
    const cuerpoTabla = document.querySelector('#tablaEmpleados tbody');
    const mensaje     = document.getElementById('mensaje');

    try {
        const resp = await fetch('obtener_empleados.php');
        if (!resp.ok) throw new Error('Error HTTP ' + resp.status);

        const data = await resp.json();

        if (!data.success) {
            mensaje.textContent = data.message || 'No se pudieron obtener los datos.';
            mensaje.classList.remove('oculto');
            return;
        }

        data.empleados.forEach(emp => {
            const fila = document.createElement('tr');

            fila.innerHTML = `
                <td>${emp.id}</td>
                <td>${emp.nombre}</td>
                <td>${emp.puesto}</td>
            `;

            cuerpoTabla.appendChild(fila);
        });
    } catch (err) {
        console.error(err);
        mensaje.textContent = 'Ocurrió un problema al cargar la lista.';
        mensaje.classList.remove('oculto');
    }
});
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('additionalDataEmp');

    form.addEventListener('submit', (e) => {
        e.preventDefault();

        const id = document.getElementById('id_incidencia').value.trim();
        const puesto = document.getElementById('puesto').value;
        const estatus = document.getElementById('estatus').value;

        if (!id || !puesto || !estatus) {
            Swal.fire({
                icon: 'warning',
                title: 'Campos vacíos',
                text: 'Todos los campos son obligatorios.',
            });
            return;
        }

        Swal.fire({
            title: `¿Estás seguro de actualizar al empleado con ID ${id}?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, actualizar',
            cancelButtonText: 'Cancelar',
        }).then((result) => {
            if (result.isConfirmed) {
                // Enviar datos al servidor
                fetch('actualizar_empleado.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id_incidencia: id,
                        puesto: puesto,
                        estatus: estatus
                    })
                })
                .then(res => res.json())
                .then(data => {
   if (data.success) {
    Swal.fire({
        icon: 'success',
        title: 'Actualizado',
        text: data.message
    }).then(() => {
        location.reload(); // Solo se recarga cuando el usuario cierra la alerta
    });
} else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error de conexión',
                        text: 'No se pudo conectar con el servidor.'
                    });
                    console.error(error);
                });
            }
        });
    });
});


  const incidenciaSelect = document.getElementById('incidencia');
  const campoDias = document.getElementById('campoDias');
  const inputDias = document.getElementById('diasPermitidos');

  incidenciaSelect.addEventListener('change', function () {
    const valor = this.value;
    if (valor === "Permiso con goce" || valor === "Permiso sin goce" || valor === "Vacaciones") {
      campoDias.style.display = "block";
      inputDias.required = true;
    } else {

      campoDias.style.display = "none";
      inputDias.required = false;
      inputDias.value = "";
    }
  });

  inputDias.addEventListener('input', function () {
    if (parseInt(this.value) <= 0 || isNaN(this.value)) {
      this.value = "";
    }
  });

  

document.getElementById('incidencia').addEventListener('change', function() {
    const permisoLabel = document.querySelector('label[for="permiso_select"]');
    const permisoSelect = document.getElementById('permiso_select');
    if (this.value === 'Falta') {
        permisoLabel.style.display = 'none';
        permisoSelect.style.display = 'none';
        permisoSelect.required = false;
    } else {
        permisoLabel.style.display = '';
        permisoSelect.style.display = '';
        permisoSelect.required = true;
    }
});