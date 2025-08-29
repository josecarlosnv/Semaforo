document.addEventListener("DOMContentLoaded",async function() {
    const respon = await fetch("php/php_administrador/inicio.php"); 
    const da = await respon.json();
    
    if (!da.auth || da.rol !== "Administrar") {
        alert(`Acceso denegado. Tu rol es: ${da.rol || "No definido"}`);
        window.location.href = "index.html"; // Redirigir si no está autenticado o no es "administrar"
        return;
    }    
})
let formularioActivo = ""; // Puede ser 'fecha' o 'pedido'

document.addEventListener("DOMContentLoaded",  function () {
    const actEstatus = document.getElementById("act_estatus");
if (actEstatus) {
    actEstatus.addEventListener("change", function () {
        const partialProgress = document.getElementById("partial-progress");
        partialProgress.style.display = this.value === "PARCIAL" ? "block" : "none";
    });
}
    document.getElementById("pedidoForm").addEventListener("submit", function (event) {
        event.preventDefault();
            formularioActivo = "fecha"; // Guardamos que se usó el formulario por fecha

        let selec_dia = document.getElementById("selected-date").value;

        fetch('php/php_administrador/cargar_fechas.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `id_pedido=${selec_dia}`
        })
            .then(response => response.text())
            .then(data => {
                document.getElementById("result").innerHTML = data;
                // Limpiar área de seleccionados y ocultar formulario adicional
document.getElementById("selected-order").innerHTML = "";
document.getElementById("additional-data-form").style.display = "none";

                document.getElementById('exportExcel').style.display = 'block';
                document.getElementById('exportruta').style.display = 'block';

                // Agregar evento a los checkboxes
                document.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
                    checkbox.addEventListener('change', function () {
                        let selectedOrders = [];

                        // Restablecer act_estatus a "ENTREGADO" y ocultar partial-progress cada vez que se selecciona o deselecciona un checkbox
                        const actEstatus = document.getElementById("act_estatus");
                        actEstatus.value = "";
                        document.getElementById("partial-progress").style.display = 'none';
                        document.getElementById("cancelado-progress").style.display = 'none';
                        document.getElementById("cancel-progress").style.display = 'none';
                        document.getElementById("entregado-progress").style.display = 'none';
                        document.getElementById("parcial-progress").style.display = 'none';

                        if (this.checked) {
                            // Clonar la fila seleccionada y mostrarla en el área de pedidos seleccionados
                            let row = this.closest('tr').cloneNode(true);
                            row.querySelector('input[type="checkbox"]').remove(); // Remover el checkbox de la fila clonada
                            document.querySelector('#selected-order').appendChild(row);



                            // Mostrar el formulario de datos adicionales
                            document.getElementById('additional-data-form').style.display = 'block';

                            // Almacenar datos del pedido seleccionado
                            let fechas = row.querySelector('td:nth-child(2)').innerText;
                            let id_pedido = row.querySelector('td:nth-child(1)').innerText;
                            let cantidad = parseInt(row.querySelector('td:nth-child(5)').innerText); // Cantidad en la columna 9
                            selectedOrders.push({ id_pedido: id_pedido, fechas: fechas, cantidad: cantidad });
                        } else {
                            // Eliminar la fila correspondiente si se desmarca el checkbox
                            let rows = document.querySelectorAll('#selected-order tr');
                            rows.forEach(function (row) {
                                if (row.querySelector('td:first-child').innerText === checkbox.closest('tr').querySelector('td:first-child').innerText) {
                                    row.remove();
                                }
                            });

                            // Ocultar el formulario si no hay más pedidos seleccionados
                            if (document.querySelector('#selected-order tr') === null) {
                                document.getElementById('additional-data-form').style.display = 'none';
                            }
                        }

                        // Verificar la cantidad de pedidos seleccionados
                        const selectedCheckboxes = document.querySelectorAll('#result input[type="checkbox"]:checked');

                        if (selectedCheckboxes.length === 1) {
                            // Solo un pedido está seleccionado
                            let cantidad = parseInt(selectedCheckboxes[0].closest('tr').querySelector('td:nth-child(5)').innerText);
                            actEstatus.querySelector('option[value="PARCIAL"]').disabled = cantidad < 2;
                            document.getElementById("progressValue").value = cantidad; // Actualizar el valor de progressValue
                        } else {
                            // Más de un pedido está seleccionado, deshabilitar "PARCIAL"
                            actEstatus.querySelector('option[value="PARCIAL"]').disabled = true;
                        }
                    });
                });

                // Mostrar barra de incremento/decremento solo si "PARCIAL" está seleccionado
                const actEstatus = document.getElementById("act_estatus");
                actEstatus.addEventListener("change", function () {
                    var partialProgress = document.getElementById("partial-progress");
                    partialProgress.style.display = this.value === "PARCIAL" ? "block" : "none";
                });

            })
            .catch(error => console.error('Error:', error));
    });

    document.getElementById("pedidoFormU").addEventListener("submit", function (event) {
        event.preventDefault();
            formularioActivo = "pedido"; // Guardamos que se usó el formulario por pedido
        let select_pedido = document.getElementById("selected-pedido").value;

        fetch('php/php_administrador/pedidos_cal.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `id_pedido=${select_pedido}`
        })
            .then(response => response.text())
            .then(data => {
                document.getElementById("result").innerHTML = data;
// Limpiar área de seleccionados y ocultar formulario adicional
document.getElementById("selected-order").innerHTML = "";
document.getElementById("additional-data-form").style.display = "none";

                // Agregar evento a los checkboxes
                document.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
                    checkbox.addEventListener('change', function () {
                        const actEstatus = document.getElementById("act_estatus");
                        let selectedOrders = [];

                        // Restablecer act_estatus a "ENTREGADO" y ocultar partial-progress cuando cambia el checkbox
                        actEstatus.value = "";
                        document.getElementById("partial-progress").style.display = 'none';
                        document.getElementById("cancelado-progress").style.display = 'none';
                        document.getElementById("cancel-progress").style.display = 'none';
                        document.getElementById("entregado-progress").style.display = 'none';
                        document.getElementById("parcial-progress").style.display = 'none';

                        if (this.checked) {
                            // Clonar la fila seleccionada y mostrarla en el área de pedidos seleccionados
                            let row = this.closest('tr').cloneNode(true);
                            row.querySelector('input[type="checkbox"]').remove(); // Remover el checkbox de la fila clonada
                            document.querySelector('#selected-order').appendChild(row);

                            // Mostrar el formulario de datos adicionales
                            document.getElementById('additional-data-form').style.display = 'block';

                            // Almacenar datos del pedido seleccionado
                            let fechas = row.querySelector('td:nth-child(2)').innerText;
                            let id_pedido = row.querySelector('td:nth-child(1)').innerText;
                            let cantidad = parseInt(row.querySelector('td:nth-child(5)').innerText); // Cantidad en la columna 9
                            selectedOrders.push({ id_pedido: id_pedido, fechas: fechas, cantidad: cantidad });
                        } else {
                            // Eliminar la fila correspondiente si se desmarca el checkbox
                            let rows = document.querySelectorAll('#selected-order tr');
                            rows.forEach(function (row) {
                                if (row.querySelector('td:first-child').innerText === checkbox.closest('tr').querySelector('td:first-child').innerText) {
                                    row.remove();
                                }
                            });

                            // Ocultar el formulario si no hay más pedidos seleccionados
                            if (document.querySelector('#selected-order tr') === null) {
                                document.getElementById('additional-data-form').style.display = 'none';
                            }
                        }

  
                        // Verificar la cantidad de pedidos seleccionados
                        const selectedCheckboxes = document.querySelectorAll('#result input[type="checkbox"]:checked');

                        if (selectedCheckboxes.length === 1) {
                            // Solo un pedido está seleccionado
                            let cantidad = parseInt(selectedCheckboxes[0].closest('tr').querySelector('td:nth-child(5)').innerText);
                            actEstatus.querySelector('option[value="PARCIAL"]').disabled = cantidad < 2;
                            document.getElementById("progressValue").value = cantidad; // Actualizar el valor de progressValue
                        } else {
                            // Más de un pedido está seleccionado, deshabilitar "PARCIAL"
                            actEstatus.querySelector('option[value="PARCIAL"]').disabled = true;
                        }
                    });
                });

                // Mostrar barra de incremento/decremento solo si "PARCIAL" está seleccionado
                const actEstatus = document.getElementById("act_estatus");
                actEstatus.addEventListener("change", function () {
                    var partialProgress = document.getElementById("partial-progress");
                    partialProgress.style.display = this.value === "PARCIAL" ? "block" : "none";
                });

            })
            .catch(error => console.error('Error:', error));
    });





    const fechaPedidos = [
        { fecha: '2024-01-01', pedidos: 90 },
        { fecha: '2024-02-05', pedidos: 75 },
        // Agrega más fechas aquí
    ];

    let currentMonth = new Date().getMonth();
    let currentYear = new Date().getFullYear();
    let currentDate = new Date().toISOString().split('T')[0]; // Formato YYYY-MM-DD

    function generateCalendar(month, year) {
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        let date = new Date(year, month, 1);
        let monthContainer = document.getElementById('month-container');
        
        // Limpia el contenido anterior
        monthContainer.innerHTML = '';
    
        // Crear el título con el mes y el año en un h1
        let title = document.createElement('h1');
        title.innerText = `${getMonthName(month)} ${year}`;
        monthContainer.appendChild(title);
    
        let table = document.createElement('table');
        
        let thead = document.createElement('thead');
        let theadRow = document.createElement('tr');
        ['D', 'L', 'M', 'M', 'J', 'V', 'S'].forEach(day => {
            let th = document.createElement('th');
            th.innerText = day;
            theadRow.appendChild(th);
        });
        thead.appendChild(theadRow);
        table.appendChild(thead);
    
        let tbody = document.createElement('tbody');
        let week = document.createElement('tr');
    
        // Añadir celdas vacías al principio si el mes no empieza en domingo
        for (let i = 0; i < date.getDay(); i++) {
            let emptyCell = document.createElement('td');
            week.appendChild(emptyCell);
        }
    
        for (let day = 1; day <= daysInMonth; day++) {
            date.setDate(day);
            let cell = document.createElement('td');
            let button = document.createElement('button');
            button.innerText = day;
            let buttonDate = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            button.dataset.date = buttonDate;
    
            button.addEventListener('click', function() {
                document.getElementById('selected-date').value = button.dataset.date;
            });
    
            // Bloquear fechas
            const blockedDates = getBlockedDates();
            if (blockedDates.has(buttonDate) || date.getDay() === 0) {
                cell.classList.add('ui-state-default');
                button.disabled = true;
            } else {
                button.disabled = false;
            }
    
            // Marca el día actual
// Obtener fecha local en formato YYYY-MM-DD ajustada a la zona horaria de México
let today = new Date();
let offset = today.getTimezoneOffset(); // diferencia en minutos con UTC
today.setMinutes(today.getMinutes() - offset); // ajustar a hora local
let currentDate = today.toISOString().split('T')[0];
            if (buttonDate === currentDate) {
                button.classList.add('selected');
                document.getElementById('selected-date').value = buttonDate;
            }
    
            cell.appendChild(button);
            week.appendChild(cell);
    
            if (date.getDay() === 6) {
                tbody.appendChild(week);
                week = document.createElement('tr');
            }
        }
    
        // Si la semana tiene días restantes, agrégala al calendario
        if (week.children.length > 0) {
            tbody.appendChild(week);
        }
    
        table.appendChild(tbody);
        monthContainer.appendChild(table);
    }
    

    function getMonthName(monthIndex) {
        const months = [
            "enero", "febrero", "marzo", "abril",
            "mayo", "junio", "julio", "agosto",
            "septiembre", "octubre", "noviembre", "diciembre"
        ];
        return months[monthIndex];
    }

    function showNextMonth() {
        if (currentMonth === 11) {
            currentMonth = 0;
            currentYear++;
        } else {
            currentMonth++;
        }
        generateCalendar(currentMonth, currentYear);
    }

    function showPrevMonth() {
        if (currentMonth === 0) {
            currentMonth = 11;
            currentYear--;
        } else {
            currentMonth--;
        }
        generateCalendar(currentMonth, currentYear);
    }

    document.getElementById('nextMonth').addEventListener('click', showNextMonth);
    document.getElementById('prevMonth').addEventListener('click', showPrevMonth);

    generateCalendar(currentMonth, currentYear);
});
document.getElementById("seleccionarTodos").addEventListener("click", function () {
    const checkboxes = document.querySelectorAll('#result input[type="checkbox"]:not(:checked)');
    checkboxes.forEach(checkbox => checkbox.click());
});

document.getElementById("limpiarTodos").addEventListener("click", function () {
    const checkboxes = document.querySelectorAll('#result input[type="checkbox"]:checked');
    checkboxes.forEach(checkbox => checkbox.click());
});

document.getElementById('additionalDataForm').addEventListener('submit', function(event) {
    event.preventDefault(); // Evita la recarga de la página

    let estatus = document.getElementById('act_estatus').value;
    let num_parcial = document.getElementById("progressValue").value || '';

    // Motivos
    let motivoEntregado = document.getElementById("progressVal1")?.value || '';
    let motivoParcial = document.getElementById("progressVal2")?.value || '';
    let motivoCancelado = document.getElementById("progressVal3")?.value || '';
    let motivoNoEntregado = document.getElementById("progressVal")?.value || '';

    // Recolecta pedidos seleccionados
    let selectedOrders = [];
    document.querySelectorAll('#selected-order tr').forEach(function (row) {
        let fechas = row.querySelector('td:nth-child(2)').innerText.trim(); // Puede estar vacío
        let id_pedido = row.querySelector('td:nth-child(1)').innerText.trim();
        let sku = row.querySelector('td:nth-child(10)').innerText.trim();

        selectedOrders.push({ id_pedido: id_pedido, sku: sku, fechas: fechas });
    });

    if (selectedOrders.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Atención',
            text: 'No hay pedidos seleccionados.'
        });
        return;
    }

    // Convertir el array a JSON
    let selectedOrdersJson = encodeURIComponent(JSON.stringify(selectedOrders));

    fetch('php/php_administrador/actualizar_estatus.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `act_estatus=${estatus}&selected_pedidos=${selectedOrdersJson}&num_parcial=${num_parcial}` +
              `&motivo_entregado=${encodeURIComponent(motivoEntregado)}` +
              `&motivo_parcial=${encodeURIComponent(motivoParcial)}` +
              `&motivo_cancelado=${encodeURIComponent(motivoCancelado)}` +
              `&motivo_noentregado=${encodeURIComponent(motivoNoEntregado)}`
    })
    .then(response => response.text())
    .then(data => {
        if (data.includes("Actualización correcta")) {
            Swal.fire({
                title: "Muy bien!",
                text: "Se actualizaron los pedidos seleccionados",
                icon: "success",
                timer: 1500,
                showConfirmButton: false
            });

            // Recargar datos después de un breve retraso
            setTimeout(() => {
                if (formularioActivo === "fecha") {
                    document.getElementById("pedidoForm").requestSubmit();
                } else if (formularioActivo === "pedido") {
                    document.getElementById("pedidoFormU").requestSubmit();
                }
            }, 1000);

            // Eliminar pedidos de la tabla de seleccionados
            document.querySelectorAll('#selected-order tr').forEach(row => row.remove());

            // Ocultar formulario si no hay más pedidos
            document.getElementById('additional-data-form').style.display = 'none';
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error de conexión',
            text: 'No se pudo actualizar los pedidos.'
        });
    });
});

document.getElementById("exportExcel").addEventListener("click", function () {
    let selectedOrders = [];
    document.querySelectorAll('#result tr').forEach(function (row) {
        let cells = row.querySelectorAll('td');
        if (cells.length > 0) {
            let orderData = {
                fecha_entrega: cells[1].innerText,
                id: cells[0].innerText,
            };
            selectedOrders.push(orderData);
        }
    });

    Swal.fire({
        title: 'Generando archivo...',
        html: 'Por favor espera <b></b> segundos.',
        timerProgressBar: true,
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch("php/php_administrador/export_excel.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify({ orders: selectedOrders }),
    })
    .then(response => response.blob())
    .then(blob => {
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.download = "exported_data.csv";
        document.body.appendChild(a);
        a.click();
        a.remove();

        Swal.fire({
            icon: 'success',
            title: '¡Éxito!',
            text: 'El archivo se descargó correctamente.',
            timer: 2000,
            showConfirmButton: false
        });
    })
    .catch(error => {
        console.error("Error:", error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Hubo un problema al generar el archivo.',
        });
    });
});


document.getElementById("exportruta").addEventListener("click", function () {
    let selectedOrders = [];
    document.querySelectorAll('#result tr').forEach(function (row) {
        let cells = row.querySelectorAll('td');
        if (cells.length > 0) {
            let orderData = {
                fecha_entrega: cells[1].innerText,
                id: cells[0].innerText,
            };
            selectedOrders.push(orderData);
        }
    });

    Swal.fire({
        title: 'Generando archivo...',
        html: 'Por favor espera mientras se prepara la descarga.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch("php/php_administrador/ruta.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify({ orders: selectedOrders }),
    })
    .then(response => {
        if (!response.ok) {
            throw new Error("Error en la respuesta del servidor");
        }
        return response.blob();
    })
    .then(blob => {
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.download = "exported_data.csv";
        document.body.appendChild(a);
        a.click();
        a.remove();

        Swal.fire({
            icon: 'success',
            title: '¡Éxito!',
            text: 'El archivo se descargó correctamente.',
            timer: 2000,
            showConfirmButton: false
        });
    })
    .catch(error => {
        console.error("Error:", error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Hubo un problema al generar el archivo.',
        });
    });
});


const holidays = [
    '2024-01-01', // Año Nuevo
    '2024-02-05', // Ejemplo de otro día festivo
    // Agrega más días festivos aquí
];

function getBlockedDates() {
    const today = new Date();
    const blockedDates = new Set();

    // Día actual + 72 horas
    const limitDate = new Date(today.getTime() + 10 * 60 * 60 * 1000);
    const limitDateStr = limitDate.toISOString().split('T')[0]; // Formato YYYY-MM-DD

    // Añadir domingos
    while (today.getDay() !== 0) {
        today.setDate(today.getDate() + 1);
    }
    while (today.getTime() <= limitDate.getTime()) {
        blockedDates.add(today.toISOString().split('T')[0]);
        today.setDate(today.getDate() + 1);
    }

    // Añadir días después de las 72 horas
    let futureDate = new Date(limitDate.getTime());
    while (futureDate.getMonth() === limitDate.getMonth() && futureDate.getFullYear() === limitDate.getFullYear()) {
        blockedDates.add(futureDate.toISOString().split('T')[0]);
        futureDate.setDate(futureDate.getDate() + 1);
    }

    // Añadir días festivos
    holidays.forEach(date => blockedDates.add(date));

    return blockedDates;
}
document.addEventListener("DOMContentLoaded", function() {
    const diasFestivos = [
        '2024-09-16', '2025-01-01', // Agregar los días festivos aquí
    ];

    const fechaActual = new Date();
    const diaAnterior = new Date(fechaActual);
    diaAnterior.setDate(fechaActual.getDate() - 3); // Día anterior al actual

    // Si el día anterior es domingo, desbloquear el sábado
    if (diaAnterior.getDay() === 0) { 
        diaAnterior.setDate(diaAnterior.getDate() - 1); // Ajusta al sábado
    }

    let currentMonth = fechaActual.getMonth();
    let currentYear = fechaActual.getFullYear();

    function generateCalendar(month, year) {
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        let date = new Date(year, month, 1);
        let monthContainer = document.getElementById('month-container');
        
        // Limpia el contenido anterior
        monthContainer.innerHTML = '';

        let table = document.createElement('table');
        let caption = document.createElement('caption');
        caption.innerText = `${getMonthName(month)} ${year}`;
        table.appendChild(caption);

        let thead = document.createElement('thead');
        let theadRow = document.createElement('tr');
        ['D', 'L', 'M', 'M', 'J', 'V', 'S'].forEach(day => {
            let th = document.createElement('th');
            th.innerText = day;
            theadRow.appendChild(th);
        });
        thead.appendChild(theadRow);
        table.appendChild(thead);

        let tbody = document.createElement('tbody');
        let week = document.createElement('tr');

        // Añadir celdas vacías al principio si el mes no empieza en domingo
        for (let i = 0; i < date.getDay(); i++) {
            let emptyCell = document.createElement('td');
            week.appendChild(emptyCell);
        }

        for (let day = 1; day <= daysInMonth; day++) {
            date.setDate(day);
            let cell = document.createElement('td');
            let button = document.createElement('button');
            button.innerText = day;
            let buttonDate = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            button.dataset.date = buttonDate;

            // Verifica si el día debe ser bloqueado
            let isSunday = date.getDay() === 0; // Domingo
            let isHoliday = diasFestivos.includes(buttonDate);
            
            // Crear versiones truncadas de las fechas en formato YYYY-MM-DD para comparar
            let todayString = fechaActual.toISOString().split('T')[0];
            let yesterdayString = diaAnterior.toISOString().split('T')[0];

            let isBeforeYesterday = buttonDate < yesterdayString;

            if (isSunday || isHoliday || isBeforeYesterday) {
                cell.classList.add('blocked');
            } else {
                cell.classList.add('free');
            }

            // Marca el día actual
            if (buttonDate === todayString || buttonDate === yesterdayString) {
                button.classList.add('selected');
            }

            button.addEventListener('click', function() {
                if (!cell.classList.contains('blocked')) {
                    document.getElementById('selected-date').value = button.dataset.date;
                }
            });

            cell.appendChild(button);
            week.appendChild(cell);

            if (date.getDay() === 6) {
                tbody.appendChild(week);
                week = document.createElement('tr');
            }
        }

        // Si la semana tiene días restantes, agrégala al calendario
        if (week.children.length > 0) {
            tbody.appendChild(week);
        }

        table.appendChild(tbody);
        monthContainer.appendChild(table);
    }

    function getMonthName(monthIndex) {
        const months = [
            "enero", "febrero", "marzo", "abril",
            "mayo", "junio", "julio", "agosto",
            "septiembre", "octubre", "noviembre", "diciembre"
        ];
        return months[monthIndex];
    }

    function showNextMonth() {
        if (currentMonth === 11) {
            currentMonth = 0;
            currentYear++;
        } else {
            currentMonth++;
        }
        generateCalendar(currentMonth, currentYear);
    }

    function showPrevMonth() {
        if (currentMonth === 0) {
            currentMonth = 11;
            currentYear--;
        } else {
            currentMonth--;
        }
        generateCalendar(currentMonth, currentYear);
    }

    document.getElementById('nextMonth').addEventListener('click', showNextMonth);
    document.getElementById('prevMonth').addEventListener('click', showPrevMonth);

    generateCalendar(currentMonth, currentYear);
});