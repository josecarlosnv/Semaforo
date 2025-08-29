document.addEventListener("DOMContentLoaded",async function() {
    const respon = await fetch("php/php_administrador/inicio.php"); 
    const da = await respon.json();
    
    if (!da.auth || da.rol !== "Administrar") {
        alert(`Acceso denegado. Tu rol es: ${da.rol || "No definido"}`);
        window.location.href = "index.html"; // Redirigir si no está autenticado o no es "administrar"
        return;
    }    

    document.getElementById("nombre-usuario").textContent = da.username;
    document.getElementById("id-usuario").textContent = da.id;

});
function verificarVisibilidadCampoParcial() {
    const selectedRows = document.querySelectorAll('#selected-orders tr');

    const targets = [
        { contenedor: document.getElementById('parcial-container-repro'), label: document.getElementById('label-parcial-repro') },
        { contenedor: document.getElementById('parcial-container-form'), label: document.getElementById('label-parcial-form') }
    ];

    // Limpiar contenedores anteriores
    targets.forEach(t => t.contenedor.innerHTML = '');

    let hayParciales = false;

    selectedRows.forEach(row => {
        const id = row.querySelector('td:nth-child(1)').innerText.trim();
        const idPedido = row.querySelector('td:nth-child(3)').innerText.trim();
        const sku = row.querySelector('td:nth-child(6)').innerText.trim();
        const cantidad = parseInt(row.querySelector('td:nth-child(5)').innerText.trim());

        if (cantidad >= 2) {
            hayParciales = true;

            targets.forEach(t => {
                const wrapper = document.createElement('div');
                wrapper.className = 'parcial-item';

                // ID único para cada contenedor
                const inputId = `parcial_${id}_${idPedido}_${sku}_${t.contenedor.id}`;

                wrapper.innerHTML = `
                    <strong>SKU:</strong> ${sku} | <strong>Cantidad total:</strong> ${cantidad}
                    <span style="display: none;"> | ID: ${id} | Pedido: ${idPedido}</span>
                    <div>
                        <button type="button" onclick="ajustarCantidad('${inputId}', -1, ${cantidad})">-</button>
                        <input type="number" id="${inputId}" name="parcial[${idPedido}_${sku}]" value="${cantidad}" min="1" max="${cantidad}" readonly style="width: 40px; text-align: center;">
                        <button type="button" onclick="ajustarCantidad('${inputId}', 1, ${cantidad})">+</button>
                    </div>
                    <hr>
                `;
                t.contenedor.appendChild(wrapper);
            });
        }
    });

    // Mostrar u ocultar contenedores según haya parciales o no
    targets.forEach(t => {
        t.contenedor.style.display = hayParciales ? 'block' : 'none';
        t.label.style.display = hayParciales ? 'block' : 'none';
    });
}
function obtenerCantidadesParciales() {
    const inputs = document.querySelectorAll('input[id^="parcial_"]');
    const parciales = [];

    inputs.forEach(input => {
        const idCompleto = input.id.replace(/^parcial_/, '').replace(/_parcial-container-(form|repro)$/, '');
        const cantidad = parseInt(input.value);
        parciales.push({ id: idCompleto, cantidad: cantidad });
    });

    return parciales;
}

function obtenerCantidadesParcialesDesde(contenedorId) {
    const inputs = document.querySelectorAll(`#${contenedorId} input[id^="parcial_"]`);
    const parciales = [];

    inputs.forEach(input => {
        const idCompleto = input.id
            .replace(/^parcial_/, '')
            .replace(`_${contenedorId}`, '');
        const cantidad = parseInt(input.value);
        parciales.push({ id: idCompleto, cantidad: cantidad });
    });

    return parciales;
}


function ajustarCantidad(id, cambio, maximo) {
    const input = document.getElementById(id);
    if (!input) return;

    let valorActual = parseInt(input.value);
    valorActual += cambio;

    if (valorActual < 1) valorActual = 1;
    if (valorActual > maximo) valorActual = maximo;

    input.value = valorActual;
}


document.addEventListener('DOMContentLoaded', function () {
    document.getElementById("pedidoForm").addEventListener("submit", function (event) {
        event.preventDefault();
        let id_pedido = document.getElementById("id_pedido").value;

        fetch('php/php_ingdatos/cargar_pedido_plus.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `id_pedido=${id_pedido}`
        })
            .then(response => response.text())
            .then(data => {
                document.getElementById("result").innerHTML = data;
                // Limpiar selección anterior antes de cargar los nuevos datos
document.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
    checkbox.checked = false;
    checkbox.disabled = false;
});
document.getElementById('selected-orders').innerHTML = "";
document.getElementById('clear-cloned').style.display = 'none';
document.getElementById('additional-data-form').style.display = 'none';
document.getElementById('additional-data-repro').style.display = 'none';
verificarVisibilidadCampoParcial();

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

                            if (status === 'Programado' || status.includes('Reprogramado')) {
                                document.getElementById('additional-data-repro').style.display = 'block';
                                actualizarFechasRestringidas();
                            } else {
                                cargarDatosVenta(id_pedido); // Usa el id_pedido correspondiente
                                document.getElementById('additional-data-form').style.display = 'block';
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
                                document.getElementById('additional-data-form').style.display = 'none';
                                document.getElementById('additional-data-repro').style.display = 'none';
                                allCheckboxes.forEach(function (cb) {
                                    cb.disabled = false;
                                });
                            }
                        }
                        verificarVisibilidadCampoParcial(); // Llama aquí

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
                    document.getElementById('additional-data-form').style.display = 'none';
                    document.getElementById('additional-data-repro').style.display = 'none';
                    verificarVisibilidadCampoParcial(); // Llama aquí también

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


    document.getElementById("additionalDataForm").addEventListener("submit", function (event) {
        event.preventDefault();


        // Desactivar el botón de enviar para evitar múltiples envíos
        let submitButton = this.querySelector('button[type="submit"]');
        submitButton.disabled = true;

        // Confirmación antes de enviar
       
        let cp = document.getElementById("cp").value;
        let lote = document.getElementById("lote").value;
        let num_tel = document.getElementById("num_tel").value;
        let tipo_vivienda = document.getElementById("tipo_vivienda").value;
        let piso = document.getElementById("piso").value;
        let elevador = document.getElementById("elevador").value;
        let escaleras_amplias = document.getElementById("escaleras_amplias").value;
        let restriccion_horario = document.getElementById("restriccion_horario").value;
        let horario = document.getElementById("horario").value;
        let permiso_acceso = document.getElementById("permiso_acceso").value;
        let detalle_acceso = document.getElementById("detalle_acceso").value;
        let permiso_descarga = document.getElementById("permiso_descarga").value;
        let detalle_descarga = document.getElementById("detalle_descarga").value;
        let fecha = document.getElementById("fecha").value;
        let pedido_liq = document.getElementById("pedido_liq").value;
        let autorizo = document.getElementById("autorizo").value;
        let tipo_cliente = document.getElementById("tipo_cliente").value;
        let username = document.getElementById("nombre-usuario").textContent;
        let iduser = document.getElementById("id-usuario").textContent;
        
        

        // Obtener el id_pedido y sku de los checkboxes seleccionados
        let selectedPedidos = [];

        // Recorremos todas las filas de la tabla de pedidos seleccionados
        document.querySelectorAll('#selected-orders tr').forEach(function (row) {
            let id = row.querySelector('td:nth-child(1)').innerText; // ID en la primera columna
            let id_pedido = row.querySelector('td:nth-child(3)').innerText; // ID Pedido en la tercera columna
            let clave_producto = row.querySelector('td:nth-child(6)').innerText; // Clave Producto en la cuarta columna
            let producto = row.querySelector('td:nth-child(7)').innerText;
            // Reemplazar caracteres peligrosos para evitar romper el body del fetch
            producto = producto.replace(/&/g, 'y'); // o 'y comercial', según tu preferencia

            // Agregamos los datos al arreglo selectedPedidos
            selectedPedidos.push({ id: id, id_pedido: id_pedido, clave_producto: clave_producto, producto: producto });
        });

        if (selectedPedidos.length === 0) {
            alert("No se han seleccionado pedidos.");
            return;
        }
        // Preparar el mensaje de SweetAlert
        let skuList = selectedPedidos.map(item => `ID Pedido: ${item.id_pedido}, Clave Producto: ${item.clave_producto} ,Producto: ${item.producto}`).join('<br>');

        Swal.fire({
            title: '¿Estás seguro de subir los siguientes SKUs?',
            html: skuList,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, subir',
            cancelButtonText: 'No, cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                // Enviar la fecha para manejar la tabla 'fecha'
                fetch('php/php_ingdatos/ing_fecha.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `fecha=${fecha}&pedidos_count=${selectedPedidos.length}`
                });

const parciales = obtenerCantidadesParcialesDesde('parcial-container-form');

fetch('php/php_ingdatos/insertar_datos.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
    },
    body: `username=${username}&iduser=${iduser}&cp=${cp}&lote=${lote}&num_tel=${num_tel}&parcial=${encodeURIComponent(JSON.stringify(parciales))}&tipo_vivienda=${tipo_vivienda}&piso=${piso}&elevador=${elevador}&escaleras_amplias=${escaleras_amplias}&restriccion_horario=${restriccion_horario}&horario=${horario}&permiso_acceso=${permiso_acceso}&detalle_acceso=${detalle_acceso}&permiso_descarga=${permiso_descarga}&detalle_descarga=${detalle_descarga}&pedidos=${JSON.stringify(selectedPedidos)}`
})


                    .then(response => response.text())
                    .then(data => {
                        // Insertar en la tabla semáforo
                        let semaphorePromises = selectedPedidos.map(pedido => {
                            return fetch('php/php_ingdatos/insertar_semaforo.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded'
                                },
                                body: `username=${username}&iduser=${iduser}&id_pedido=${pedido.id}&clave_producto=${pedido.sku}&fecha=${fecha}&pedido_liq=${pedido_liq}&autorizo=${autorizo}&tipo_cliente=${tipo_cliente}&pedidos=${JSON.stringify(selectedPedidos)}`
                            });
                        });

                        Promise.all(semaphorePromises)
                            .then(responses => Promise.all(responses.map(r => r.text())))
                            .then(results => {
                                let success = results.every(result => result === "Datos insertados correctamente en la tabla semaforo.");
                                if (success) {
                                    Swal.fire({
                                        title: "Muy bien !",
                                        text: "Tu pedido se ingreso correctamente",
                                        icon: "success"
                                    }).then(() => {
                                        // Actualizar el calendario con las fechas restringidas
                                        actualizarFechasRestringidas();

                                        // Realizar la solicitud para actualizar la tabla
                                        fetch('php/php_ingdatos/cargar_pedido.php', {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/x-www-form-urlencoded'
                                            },
                                            body: `id_pedido=${id_pedido}`
                                        })
                                            .then(response => response.text())
                                            .then(data => {
                                                document.getElementById("result").innerHTML = data;
                                            })
                                            .catch(error => console.error('Error:', error));

                                        // Ocultar formulario y limpiar selección
                                        location.reload();

                                    });
                                }
                            })
                            .catch(error => console.error('Error:', error));
                    })
                    .catch(error => console.error('Error:', error));                console.log('Subiendo los pedidos:', selectedPedidos);
                // ... (tu código para subir los pedidos)
            } else {
                console.log('Operación cancelada');
                submitButton.disabled = false; // Habilitar el botón si se cancela la operación

            }
        });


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

        if (diasFeriados.includes(dateString)) {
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

function crearDatepickerPersonalizado(selector) {
    $(selector).datepicker({
        beforeShowDay: function (date) {
            return isDateDisabled(date);
        },
        dateFormat: 'yy-mm-dd'
    });
}

// Aplica individualmente a cada campo
crearDatepickerPersonalizado("#fecha");
crearDatepickerPersonalizado("#fecha_nueva");



setInterval(function () {
    actualizarFechasRestringidas();

    // Detecta cuál está visible y tiene el foco, y refresca ese primero
    const fechaVisible = $("#fecha").datepicker("widget").is(":visible");
    const fechaNuevaVisible = $("#fecha_nueva").datepicker("widget").is(":visible");

    if (fechaVisible && fechaNuevaVisible) {
        // Si ambos están abiertos (raro, pero posible), refresca el activo
        if (document.activeElement.id === "fecha") {
            $("#fecha_nueva").datepicker("refresh");
            $("#fecha").datepicker("refresh");
        } else {
            $("#fecha").datepicker("refresh");
            $("#fecha_nueva").datepicker("refresh");
        }
    } 

}, 20000);


});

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

document.getElementById("reprogram-form").addEventListener("submit", function (event) {
    event.preventDefault();
    let submitButton = this.querySelector('button[type="submit"]');
    submitButton.disabled = true;

    let motivo = document.getElementById("motivo").value;
    let restriction = document.getElementById("restriction").value;
    let fecha_nueva = document.getElementById("fecha_nueva").value;
    let username = document.getElementById("nombre-usuario").textContent;
    let iduser = document.getElementById("id-usuario").textContent;

    let selectedPedidos = [];

    document.querySelectorAll('#selected-orders tr').forEach(function (row) {
        let id_pedido = row.querySelector('td:nth-child(1)').innerText;
        let fecha = row.querySelector('td:nth-child(2)').innerText;
        let id = row.querySelector('td:nth-child(3)').innerText;
        selectedPedidos.push({ id_pedido: id_pedido, fecha: fecha, id: id });
    });

    if (selectedPedidos.length === 0) {
        alert("Por favor, selecciona al menos un pedido.");
        return;
    }

    let parciales = obtenerCantidadesParciales(); // <<< NUEVO

    let pedidoList = selectedPedidos.map(item => `ID Pedido: ${item.id}, Fecha: ${item.fecha}`).join('<br>');

    Swal.fire({
        title: '¿Estás seguro de reprogramar los siguientes pedidos?',
        html: pedidoList,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, reprogramar',
        cancelButtonText: 'No, cancelar'
    }).then((result) => {
if (result.isConfirmed) {
    const parciales = obtenerCantidadesParcialesDesde('parcial-container-repro');

    fetch('php/php_ingdatos/reprogramar_pedidos.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `username=${encodeURIComponent(username)}&iduser=${encodeURIComponent(iduser)}&motivo=${encodeURIComponent(motivo)}&restriction=${encodeURIComponent(restriction)}&fecha_nueva=${encodeURIComponent(fecha_nueva)}&pedidos=${encodeURIComponent(JSON.stringify(selectedPedidos))}&parcial=${encodeURIComponent(JSON.stringify(parciales))}`
    })

            .then(response => response.text())
            .then(data => {
                Swal.fire({
                    title: 'Reprogramación Exitosa',
                    text: 'Los pedidos han sido reprogramados correctamente.',
                    icon: 'success'
                }).then(() => {
                    location.reload();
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
      function cargarDatosVenta(id_pedido) {
    fetch('php/php_consulta/get_datos_venta.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id_pedido=' + encodeURIComponent(id_pedido)
    })
    .then(response => response.json())
    .then(result => {
        limpiarFormularioDatosVenta(); // Limpia antes de mostrar nuevos datos

        if (result.success) {
            llenarFormularioDatosVenta(result.data);
        } else {
            document.getElementById('mensaje-error').innerText = 'No se encontraron datos para este pedido, pide al vendedor o la tienda que ingrese la información cuanto antes.';
        }
    })
    .catch(error => {
        console.error('Error al cargar los datos de la venta:', error);
        document.getElementById('mensaje-error').innerText = 'Error al cargar los datos de la venta.';
        limpiarFormularioDatosVenta(); // También limpia en caso de error
    });
}

function llenarFormularioDatosVenta(data) {
    const campos = [
        "cp", "lote", "num_tel", "tipo_vivienda", "piso", "elevador",
        "escaleras_amplias", "restriccion_horario", "horario",
        "permiso_acceso", "detalle_acceso", "permiso_descarga",
        "detalle_descarga", "pedido_liq", "autorizo", "tipo_cliente"
    ];

    campos.forEach(id => {
        const elemento = document.getElementById(id);
        if (elemento && data.hasOwnProperty(id)) {
            if (elemento.tagName === "SELECT" || elemento.tagName === "INPUT") {
                elemento.value = data[id] || "";
                elemento.dispatchEvent(new Event('change'));
            }
        }
    });
}

// 🔄 Función para limpiar el formulario antes de llenarlo
function limpiarFormularioDatosVenta() {
    const campos = [
        "cp", "lote", "num_tel", "tipo_vivienda", "piso", "elevador",
        "escaleras_amplias", "restriccion_horario", "horario",
        "permiso_acceso", "detalle_acceso", "permiso_descarga",
        "detalle_descarga", "pedido_liq", "autorizo", "tipo_cliente"
    ];

    campos.forEach(id => {
        const elemento = document.getElementById(id);
        if (elemento) {
            if (elemento.tagName === "SELECT" || elemento.tagName === "INPUT") {
                elemento.value = "";
                elemento.dispatchEvent(new Event('change'));
            }
        }
    });

    // Borra mensaje de error también si lo había
    const msgError = document.getElementById('mensaje-error');
    if (msgError) {
        msgError.innerText = '';
    }
}

      