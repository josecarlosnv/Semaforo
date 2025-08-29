document.addEventListener("DOMContentLoaded", async function() {
    const respon = await fetch("php/php_ingdatos/inicioplus.php"); 
    const da = await respon.json();
    
    if (!da.auth || da.rol !== "Insertar+") {
        alert(`Acceso denegado. Tu rol es: ${da.rol || "No definido"}`);
        window.location.href = "index.html";
        return;
    }

    document.getElementById("nombre-usuario").textContent = da.username;
    document.getElementById("id-usuario").textContent = da.id;

});


document.addEventListener('DOMContentLoaded', function () {
    document.getElementById("pedidoForm").addEventListener("submit", function (event) {
        event.preventDefault();
        let id_pedido = document.getElementById("id_pedido").value;

        fetch('php/php_recolectar/cargar_recolectados.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `id_pedido=${id_pedido}`
        })
            .then(response => response.text())
            .then(data => {
                document.getElementById("result").innerHTML = data;

                document.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
                    checkbox.checked = false;
                    checkbox.disabled = false;
                });
                document.getElementById('selected-orders').innerHTML = "";
                document.getElementById('clear-cloned').style.display = 'none';
                document.getElementById('additional-data-repro').style.display = 'none';
                
                
                if (data.includes("No se encontraron resultados para el ID de pedido:")) {
                    alert("Es posible que tu pedido aun no este particionado por sku en breve se subira.");
                }

                document.getElementById('texto').style.display = 'block'; // Mostrar el campo de autorización
                document.getElementById('select-all-checkboxes').style.display = 'block';

                // Agregar evento a los checkboxes
                document.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
                    checkbox.addEventListener('change', function () {
                        const selectedOrders = document.querySelector('#selected-orders');
                        const clearCloned = document.getElementById('clear-cloned');
                        const status = this.closest('tr').querySelector('td:nth-child(4)').innerText;
                        const allCheckboxes = document.querySelectorAll('input[type="checkbox"]');

                        if (this.checked) {
                            clearCloned.style.display = 'block';
                            let row = this.closest('tr').cloneNode(true);
                            row.querySelectorAll('input[type="checkbox"]').forEach(checkbox => checkbox.remove());
                            selectedOrders.appendChild(row);

                            if (status === 'ENTREGADO' || status.includes('Recoleccion') || status === 'NO ENTREGADO') {
                                document.getElementById('additional-data-repro').style.display = 'block';
                                actualizarFechasRestringidas();
                            } 

                            allCheckboxes.forEach(function (cb) {
                                const cbStatus = cb.closest('tr').querySelector('td:nth-child(4)').innerText;
                                if ((status === 'Programado' && !cbStatus.includes('Programado') && !cbStatus.includes('Reprogramado')) ||
                                    (status !== 'Programado' && !status.includes('Reprogramado') && (cbStatus === 'Programado' || cbStatus.includes('Reprogramado'))) ||
                                    (status.includes('Reprogramado') && !cbStatus.includes('Reprogramado') && !cbStatus.includes('Programado'))) {
                                    cb.disabled = true;
                                }
                            });

                        } else {
                            let rows = selectedOrders.querySelectorAll('tr');
                            rows.forEach(function (row) {
                                if (row.querySelector('td:first-child').innerText === checkbox.closest('tr').querySelector('td:first-child').innerText) {
                                    row.remove();
                                }
                            });

                            if (selectedOrders.children.length === 0) {
                                clearCloned.style.display = 'none';
                                document.getElementById('additional-data-repro').style.display = 'none';
                                allCheckboxes.forEach(function (cb) {
                                    cb.disabled = false;
                                });
                            }
                        }
                    });
                });



                // Evento para el botón de limpiar selección
                document.getElementById("clear-cloned").addEventListener("click", function () {
                    // Desmarcar todos los checkboxes
                    document.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
                        checkbox.checked = false;
                        checkbox.disabled = false;
                    });

                    // Limpiar la tabla de pedidos seleccionados
                    document.getElementById('selected-orders').innerHTML = "";

                    // Ocultar el botón de limpiar y el formulario de datos adicionales
                    document.getElementById('clear-cloned').style.display = 'none';
                    document.getElementById('additional-data-repro').style.display = 'none';
                });

                // Evento para el botón de seleccionar todos los checkboxes
                document.getElementById("select-all-checkboxes").addEventListener("click", function () {
                    const checkboxes = document.querySelectorAll('input[type="checkbox"]');
                    let allChecked = true;
                    let hasProgramado = false;

                    // Verifica si todas las casillas relevantes están marcadas y si hay un "Programado" o "Reprogramado" seleccionado
                    checkboxes.forEach(function (checkbox) {
                        const cbStatus = checkbox.closest('tr').querySelector('td:nth-child(4)').innerText;
                        if (checkbox.checked && (cbStatus === 'Programado' || cbStatus.includes('Reprogramado'))) {
                            hasProgramado = true;
                        }
                        if (!checkbox.checked && (cbStatus === 'No entregado' || cbStatus === 'No cerrado')) {
                            allChecked = false;
                        }
                    });

                    // Si no hay ningún "Programado" o "Reprogramado" seleccionado, continúe seleccionando o deseleccionando las casillas relevantes
                    if (!hasProgramado) {
                        checkboxes.forEach(function (checkbox) {
                            const cbStatus = checkbox.closest('tr').querySelector('td:nth-child(4)').innerText;
                            if (cbStatus === 'No entregado' || cbStatus === 'No cerrado') {
                                // Seleccionar solo si aún no está seleccionado
                                if (!checkbox.checked) {
                                    checkbox.checked = !allChecked; // Invertir el estado
                                    checkbox.dispatchEvent(new Event('change')); // Fuerza el evento 'cambio' para cada casilla de verificación
                                }
                            }
                        });
                    }
                });

            })
            .catch(error => console.error('Error:', error));
    });


    function actualizarFechasRestringidas() {
        $.ajax({
            url: 'php/php_ingdatos/check_date.php',
            method: 'GET',
            dataType: 'json',
            success: function (data) {
                if (data.error) {
                    console.error('Error desde el servidor:', data.error);
                } else {
                    fechasRestringidas = data;
                    $("#fecha").datepicker("refresh"); // Actualiza el calendario con las fechas restringidas
                }
            },
            error: function (xhr, status, error) {
                console.error('Error en la solicitud AJAX:', error);
            }
        });
    }

    const diasFeriados = [
        '2024-01-01', // Año Nuevo
        '2024-02-05', // Día de la Constitución
        '2024-03-18', // Natalicio de Benito Juárez
        '2024-05-01', // Día del Trabajo
        '2024-09-16', // Día de la Independencia
        '2024-11-20', // Día de la Revolución Mexicana
        '2024-12-25', // Navidad
        // Agrega más días feriados según corresponda
    ];

    let fechasRestringidas = [];

    // Función para comprobar si una fecha está restringida
    function isDateDisabled(date) {
        const dateString = $.datepicker.formatDate('yy-mm-dd', date);
        const hoy = new Date();

        // Normalizamos la fecha actual para eliminar las horas, minutos y segundos
        hoy.setHours(0, 0, 0, 0);

        const diffInMs = date - hoy;
        let diffInHours = diffInMs / (1000 * 60 * 72);

        const isSunday = date.getDay() === 0;
        const isRestricted = fechasRestringidas.includes(dateString);

        // Verificamos si dentro de las próximas 72 horas hay un domingo
        let tempDate = new Date(hoy);
        let sundayWithin72Hours = false;

        for (let i = 0; i <= 3; i++) { // Revisamos los próximos 3 días (72 horas)
            tempDate.setDate(tempDate.getDate() + 1);
            if (tempDate.getDay() === 0) { // Si es domingo
                sundayWithin72Hours = true;
                break;
            }
        }

        // Si hay un domingo dentro de las 72 horas, agregamos 24 horas adicionales al cálculo
        if (sundayWithin72Hours) {
            diffInHours -= 24; // Descontamos 24 horas para ignorar el domingo
        }

        if (diasFeriados.includes(dateString) || diffInHours < 72 || date < hoy || isSunday || isRestricted) {
            return [false, "date-disabled", "Día no disponible"];
        } else {
            return [true, "date-enabled", "Día disponible"];
        }
    }

    // Configuración en español para el calendario
    $.datepicker.setDefaults($.datepicker.regional['es']);
    $.datepicker.regional['es'] = {
        closeText: 'Cerrar',
        prevText: '< Ant',
        nextText: 'Sig >',
        currentText: 'Hoy',
        monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
            'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'],
        monthNamesShort: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun',
            'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
        dayNames: ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'],
        dayNamesShort: ['Dom', 'Lun', 'Mar', 'Mié', 'Juv', 'Vie', 'Sáb'],
        dayNamesMin: ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa'],
        weekHeader: 'Sm',
        firstDay: 1,
        isRTL: false,
        showMonthAfterYear: false,
        yearSuffix: ''
    };
    $.datepicker.setDefaults($.datepicker.regional['es']);

    // Inicializa ambos campos de fecha
    $("#fecha, #fecha_nueva").datepicker({
        beforeShowDay: isDateDisabled,
        dateFormat: 'yy-mm-dd'
    });

    // Obtener fechas restringidas desde el servidor al cargar la página
    $.ajax({
        url: 'php/php_ingdatos/check_date.php',
        method: 'GET',
        dataType: 'json',
        success: function (data) {
            if (data.error) {
                console.error('Error desde el servidor:', data.error);
            } else {
                fechasRestringidas = data;
                // Actualiza los calendarios de ambos inputs con las fechas restringidas
                $("#fecha").datepicker("refresh");
                $("#fecha_nueva").datepicker("refresh");
            }
        },
        error: function (xhr, status, error) {
            console.error('Error en la solicitud AJAX:', error);
        }
    });

});

document.getElementById("reprogram-form").addEventListener("submit", function (event) {
    event.preventDefault();
    // Desactivar el botón de enviar para evitar múltiples envíos
    let submitButton = this.querySelector('button[type="submit"]');
    submitButton.disabled = true;

    // Obtener motivo, restricciones y la nueva fecha de entrega
    let motivo = document.getElementById("motivo").value;
    let restriction = document.getElementById("restriction").value;
    let fecha_nueva = document.getElementById("fecha_nueva").value;
    let username = document.getElementById("nombre-usuario").textContent;
    let iduser = document.getElementById("id-usuario").textContent;
    
    

    // Obtener los pedidos seleccionados de la tabla
    let selectedPedidos = [];

    // Recorremos todas las filas de la tabla de pedidos seleccionados
    document.querySelectorAll('#selected-orders tr').forEach(function (row) {
        let id_pedido = row.querySelector('td:nth-child(1)').innerText; // ID del pedido en la primera columna
        let fecha = row.querySelector('td:nth-child(2)').innerText; // Clave del producto en la segunda columna
        let id = row.querySelector('td:nth-child(3)').innerText; // Clave del producto en la segunda columna

        // Agregar los datos al arreglo selectedPedidos
        selectedPedidos.push({ id_pedido: id_pedido, fecha: fecha, id: id });
    });

    // Verificar que haya al menos un pedido seleccionado
    if (selectedPedidos.length === 0) {
        alert("Por favor, selecciona al menos un pedido.");
        return;
    }

    // Confirmación antes de enviar
    let pedidoList = selectedPedidos.map(item => `ID Pedido: ${item.id}, Fecha: ${item.fecha}`).join('<br>');

    Swal.fire({
        title: '¿Estás seguro de Recolectar los siguientes pedidos?',
        html: pedidoList,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, recolectar',
        cancelButtonText: 'No, cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            // Enviar datos al backend para reprogramar los pedidos
            fetch('php/php_recolectar/recolectar_pedidos.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `username=${username}&iduser=${iduser}&motivo=${motivo}&restriction=${restriction}&fecha_nueva=${fecha_nueva}&pedidos=${JSON.stringify(selectedPedidos)}`
            })
                .then(response => response.text())
                .then(data => {
                    Swal.fire({
                        title: 'Programación Exitosa',
                        text: 'Los pedidos han sido programados correctamente.',
                        icon: 'success'
                    }).then(() => {
                        location.reload(); // Recargar la página para limpiar el formulario
                    });
                })
                .catch(error => console.error('Error:', error));
        } else {
            console.log('Operación cancelada');
        }
    });
});
document.getElementById('btnAbrir').addEventListener('click', function () {
    document.getElementById('modal').style.display = 'block';
});

document.querySelector('.close').addEventListener('click', function () {
    document.getElementById('modal').style.display = 'none';
});
document.getElementById('btnBuscar').addEventListener('click', function () {
    const idpedid = document.getElementById('id_pedid').value;

    fetch('php/php_ingdatos/consolidados.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=buscar&id_pedid=${encodeURIComponent(idpedid)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('id_pedid').value = data.row.id_pedido || '';
            document.getElementById('id_consolidado1').value = data.row.id_pedido || '';
            document.getElementById('id_consolidado2').value = data.row.id_consolidado1 || '';
            document.getElementById('id_consolidado3').value = data.row.id_consolidado2 || '';
            document.getElementById('id_consolidado4').value = data.row.id_consolidado3 || '';
            document.getElementById('id_consolidado5').value = data.row.id_consolidado4 || '';
            document.getElementById('id_consolidado6').value = data.row.id_consolidado5 || '';
        } else {
            Swal.fire({
                icon: 'warning',
                title: 'Oops...',
                text: 'No se encontró ningúna consolidación previa, puedes crear una en el botón de "Crear Nuevos Consolidados".',
                confirmButtonText: 'Entendido'
            });
        }
        
    })
    .catch(error => console.error('Error:', error));
});
document.getElementById('btnGuardar').addEventListener('click', () => {
    let formData = new FormData();
    formData.append('action', 'guardar');
    ['id_pedid', 'id_consolidado1', 'id_consolidado2', 'id_consolidado3', 'id_consolidado4', 'id_consolidado5', 'id_consolidado6']
        .forEach(id => formData.append(id, document.getElementById(id).value));

    fetch('php/php_ingdatos/consolidados.php', { method: 'POST', body: formData })
        .then(res => res.text())
        .then(response => {
            try {
                const json = JSON.parse(response);

                if (json.success === false) {
                    let msg = "";

                    if (json.detalles) {
                        msg += "Los siguientes pedidos ya están consolidados:<br><br>";
                        msg += `<br><b>Si vas a modificar la consolidación, usa el boton "Modificar Consolidados"</b><br><br><br>`;

                        json.detalles.forEach(item => {
                            msg += `Pedido <b>${item.pedido}</b> ya está consolidado con <b>${item.consolidado_con}</b><br>`;

                        });
                    }

                    if (json.no_encontrados) {
                        msg += "<br>Los siguientes pedidos no existen en el sistema:<br><br>";
                        json.no_encontrados.forEach(pedido => {
                            msg += `<b>${pedido}</b><br>`;
                        });
                    }

                    Swal.fire({
                        icon: 'warning',
                        title: 'Problemas con el registro',
                        html: msg
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Ocurrió un error al guardar el registro.'
                    });
                }
            } catch {
                if (response.trim() === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Guardado exitoso',
                        text: 'El registro fue guardado correctamente.'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error inesperado',
                        text: 'No se pudo guardar el registro.'
                    });
                }
            }
        })
        .catch(error => {
            Swal.fire({
                icon: 'error',
                title: 'Error de conexión',
                text: 'No se pudo comunicar con el servidor.'
            });
            console.error("Error en fetch:", error);
        });
});


document.getElementById('btnActualizar').addEventListener('click', () => {
    let formData = new FormData();
    formData.append('action', 'actualizar');
    ['id_pedid', 'id_consolidado1', 'id_consolidado2', 'id_consolidado3', 'id_consolidado4', 'id_consolidado5', 'id_consolidado6']
        .forEach(id => formData.append(id, document.getElementById(id).value));

    fetch('php/php_ingdatos/consolidados.php', { method: 'POST', body: formData })
        .then(res => res.text())
        .then(response => {
            try {
                const json = JSON.parse(response);
                if (json.success === false && json.detalles) {
                    let msg = "";

                    if (json.error.includes("no existen")) {
                        msg += "Los siguientes pedidos <b>no existen</b> en 'pedidos' ni en 'productos':<br><br>";
                        json.detalles.forEach(pedido => {
                            msg += `<b>${pedido}</b><br>`;
                        });
                    } else if (json.error.includes("consolidados")) {
                        msg += "Los siguientes pedidos ya están <b>consolidados en otro grupo</b>:<br><br>";
                        json.detalles.forEach(item => {
                            msg += `Pedido <b>${item.pedido}</b> ya está consolidado con <b>${item.consolidado_con}</b><br>`;
                        });
                    }

                    Swal.fire({
                        icon: 'warning',
                        title: 'Validación fallida',
                        html: msg
                    });
                } else if (response.trim() === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Actualización exitosa',
                        text: 'El registro fue actualizado correctamente.'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo actualizar el registro.'
                    });
                }
            } catch {
                if (response.trim() === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Guardado exitoso',
                        text: 'El registro fue actualizado correctamente.'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error inesperado',
                        text: 'No se pudo actualizar el registro.'
                    });
                }
            }
        })
        .catch(error => {
            Swal.fire({
                icon: 'error',
                title: 'Error de conexión',
                text: 'No se pudo comunicar con el servidor.'
            });
            console.error("Error en fetch:", error);
        });
});


document.getElementById('btnEliminar').addEventListener('click', () => {
    let id_pedid = document.getElementById('id_pedid').value.trim();

    if (!id_pedid) {
        Swal.fire({
            icon: 'warning',
            title: 'Campo vacío',
            text: 'Por favor, ingrese un ID de pedido.',
            confirmButtonText: 'Entendido'
        });
        return;
    }

    fetch('php/php_ingdatos/consolidados.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=eliminar&id_pedid=${encodeURIComponent(id_pedid)}`
    })
    .then(res => res.text())
    .then(response => {
        if (response === 'success') {
            Swal.fire({
                icon: 'success',
                title: '¡Eliminado!',
                text: 'Registro eliminado con éxito.',
                confirmButtonText: 'Perfecto'
            });
        } else if (response === 'not_found') {
            Swal.fire({
                icon: 'info',
                title: 'Sin resultados',
                text: 'No se encontró ningún registro con ese ID.',
                confirmButtonText: 'Entiendo'
            });
        } else {
            Swal.fire({
                icon: 'info',
                title: 'Sin resultados',
                text: 'No se encontró ningún registro con ese ID.',
                confirmButtonText: 'Entiendo'
            });
        }
    })
    .catch(err => {
        Swal.fire({
            icon: 'error',
            title: 'Error de red',
            text: 'No se pudo conectar con el servidor.',
            confirmButtonText: 'Cerrar'
        });
        console.error(err);
    });
});

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('modal');
        const closeBtn = document.querySelector('.close');
        const inputs = modal.querySelectorAll('input[type="text"]');

        closeBtn.addEventListener('click', () => {
            modal.style.display = 'none';
            
            // Limpiar todos los inputs de texto dentro del modal
            inputs.forEach(input => input.value = '');
        });

        // Opcional: cerrar al hacer clic fuera del modal
        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.style.display = 'none';
                inputs.forEach(input => input.value = '');
            }
        });
    });
    document.getElementById('btnAbrir').addEventListener('click', function () {
        document.getElementById('modal').style.display = 'block';
        activarModo('inicio'); // Cambiado a 'inicio'
      });
      
      document.querySelector('.close').addEventListener('click', function () {
        document.getElementById('modal').style.display = 'none';
      });
      
      document.getElementById('modoBuscar').addEventListener('click', () => activarModo('buscar'));
      document.getElementById('modoEliminar').addEventListener('click', () => activarModo('eliminar'));
      document.getElementById('modoGuardar').addEventListener('click', () => activarModo('guardar'));
      document.getElementById('modoActualizar').addEventListener('click', () => activarModo('actualizar'));
      
      function activarModo(modo) {
        const idPedido = document.getElementById('campoIdPedido');
        const consolidados = document.getElementById('camposConsolidados');
      
        // Ocultar todo por defecto
        idPedido.style.display = 'none';
        consolidados.style.display = 'none';
        document.getElementById('btnBuscar').style.display = 'none';
        document.getElementById('btnEliminar').style.display = 'none';
        document.getElementById('btnGuardar').style.display = 'none';
        document.getElementById('btnActualizar').style.display = 'none';
      
        document.getElementById('Buscarh').style.display = 'none';
        document.getElementById('Eliminarh').style.display = 'none';
        document.getElementById('Guardarh').style.display = 'none';
        document.getElementById('Actualizah').style.display = 'none';
      
        // Solo mostrar accionesExternas siempre
        document.getElementById('accionesExternas').style.display = 'block';
      
        if (modo === 'buscar') {
          idPedido.style.display = 'block';
          consolidados.style.display = 'block';
          document.getElementById('btnBuscar').style.display = 'inline-block';
          document.getElementById('Buscarh').style.display = 'inline-block';
        } else if (modo === 'eliminar') {
          idPedido.style.display = 'block';
          document.getElementById('btnEliminar').style.display = 'inline-block';
          document.getElementById('Eliminarh').style.display = 'inline-block';
        } else if (modo === 'guardar') {
          consolidados.style.display = 'block';
          document.getElementById('btnGuardar').style.display = 'inline-block';
          document.getElementById('Guardarh').style.display = 'inline-block';
        } else if (modo === 'actualizar') {
          idPedido.style.display = 'block';
          consolidados.style.display = 'block';
          document.getElementById('btnActualizar').style.display = 'inline-block';
          document.getElementById('btnBuscar').style.display = 'inline-block';
          document.getElementById('Actualizah').style.display = 'inline-block';
        }
        // Si el modo es 'inicio', no se muestra nada adicional (solo accionesExternas)
      }
      