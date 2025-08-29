document.querySelector('form').addEventListener('submit', function (e) {
    e.preventDefault();

    const formData = {
        fecha_ingreso: document.getElementById('fecha_ingreso').value,
        nombre_completo: document.getElementById('nombre_completo').value,
        puesto: document.getElementById('puesto').value,
        estatus: document.getElementById('estatus').value
    };

    // Alerta de confirmación antes de enviar
    Swal.fire({
        title: '¿Estás seguro?',
        text: '¿Deseas guardar los datos de este empleado?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, guardar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            // Si acepta, enviar al servidor
            fetch('guardar_empleado.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('¡Éxito!', 'Empleado guardado correctamente.', 'success')
                        .then(() => {
                            location.reload();
                        });
                } else {
                    Swal.fire('Error', 'Hubo un problema al guardar.', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
            });
        }
    });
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
                <td>${emp.estatus}</td>
            `;

            cuerpoTabla.appendChild(fila);
        });
    } catch (err) {
        console.error(err);
        mensaje.textContent = 'Ocurrió un problema al cargar la lista.';
        mensaje.classList.remove('oculto');
    }
});
document.addEventListener('DOMContentLoaded', async () => {
    try {
        const res = await fetch('check_probation.php');
        const data = await res.json();

        if (data.notify && data.notify.length > 0) {
            const barra = document.getElementById('notificaciones');
            barra.innerHTML = '';

            data.notify.forEach(e => {
                const idEmpleado = e.id_incidencia;
                const nombre     = e.nombre_completo;
                const dias       = e.dias;

                if (dias == 90) {
                    barra.innerHTML += `✅ <strong>ID ${idEmpleado} - ${nombre}</strong> ha sido actualizado a <strong>base</strong><br>`;
                } else if (dias >= 85 && dias < 90) {
                    const restantes = 90 - dias;
                    barra.innerHTML += `⚠️ <strong>ID ${idEmpleado} - ${nombre}</strong> cumple ${dias} días. Faltan <strong>${restantes}</strong> día(s) para cambiar a base.<br>`;
                }
            });

            barra.style.display = 'block';
        }
    } catch (err) {
        console.error('Error al cargar notificaciones:', err);
    }
});