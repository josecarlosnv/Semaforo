document.addEventListener("DOMContentLoaded", function() {
    document.getElementById("pedidoForm").addEventListener("submit", function(event) {
        event.preventDefault();
        let selec_dia = document.getElementById("selected-date").value;

        fetch('php/cargar_fechas.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `id_pedido=${selec_dia}`
        })
        .then(response => response.text())
        .then(data => {
            document.getElementById("result").innerHTML = data;

            // Agregar evento a los checkboxes
            document.querySelectorAll('input[type="checkbox"]').forEach(function(checkbox) {
                checkbox.addEventListener('change', function() {
                    if (this.checked) {
                        // Clonar la fila seleccionada y mostrarla en el área de pedidos seleccionados
                        let row = this.closest('tr').cloneNode(true);
                        row.querySelector('input[type="checkbox"]').remove(); // Remover el checkbox de la fila clonada
                        document.querySelector('#selected-order').appendChild(row);

                        // Mostrar el formulario de datos adicionales
                        document.getElementById('additional-data-form').style.display = 'block';
                    } else {
                        // Eliminar la fila correspondiente si se desmarca el checkbox
                        let rows = document.querySelectorAll('#selected-order tr');
                        rows.forEach(function(row) {
                            // Compara el contenido de la primera celda para eliminar la fila correcta
                            if (row.querySelector('td:first-child').innerText === checkbox.closest('tr').querySelector('td:first-child').innerText) {
                                row.remove();
                            }
                        });

                        // Si no hay más filas seleccionadas, ocultar el formulario
                        if (document.querySelector('#selected-order tr') === null) {
                            document.getElementById('additional-data-form').style.display = 'none';
                        }
                    }
                });
            });
        })
        .catch(error => console.error('Error:', error));
    });
    document.getElementById("pedidoFormU").addEventListener("submit", function (event) {
        event.preventDefault();
        let select_pedido = document.getElementById("selected-pedido").value;

        fetch('php/pedidos_cal.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `id_pedido=${select_pedido}`
        })
            .then(response => response.text())
            .then(data => {
                document.getElementById("result").innerHTML = data;

                // Agregar evento a los checkboxes
                document.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
                    checkbox.addEventListener('change', function () {
                        if (this.checked) {
                            // Clonar la fila seleccionada y mostrarla en el área de pedidos seleccionados
                            let row = this.closest('tr').cloneNode(true);
                            row.querySelector('input[type="checkbox"]').remove(); // Remover el checkbox de la fila clonada
                            document.querySelector('#selected-order').appendChild(row);

                            // Mostrar el formulario de datos adicionales
                            document.getElementById('additional-data-form').style.display = 'block';
                        } else {
                            // Eliminar la fila correspondiente si se desmarca el checkbox
                            let rows = document.querySelectorAll('#selected-order tr');
                            rows.forEach(function (row) {
                                // Compara el contenido de la primera celda para eliminar la fila correcta
                                if (row.querySelector('td:first-child').innerText === checkbox.closest('tr').querySelector('td:first-child').innerText) {
                                    row.remove();
                                }
                            });

                            // Si no hay más filas seleccionadas, ocultar el formulario
                            if (document.querySelector('#selected-order tr') === null) {
                                document.getElementById('additional-data-form').style.display = 'none';
                            }
                        }
                    });
                });
            })
            .catch(error => console.error('Error:', error));
    });



    document.getElementById('nextMonth').addEventListener('click', showNextMonth);
    document.getElementById('prevMonth').addEventListener('click', showPrevMonth);

    generateCalendar(currentMonth, currentYear);
});

document.getElementById('additionalDataForm').addEventListener('submit', function(event) {
    event.preventDefault(); // Evita la recarga de la página

    // Captura el valor de la fecha seleccionada
    let fecha = document.getElementById('selected-date').value;
    // Captura el estatus seleccionado
    let estatus = document.getElementById('act_estatus').value;

    // Recolecta los pedidos seleccionados
    let selectedOrders = [];
    document.querySelectorAll('#selected-order tr').forEach(function (row) {
        let fechas = row.querySelector('td:nth-child(2)').innerText;
        let id_pedido = row.querySelector('td:nth-child(6)').innerText;
        let sku = row.querySelector('td:nth-child(8)').innerText;

        selectedOrders.push({ id_pedido: id_pedido, sku: sku, fechas: fechas });
    });

    // Verifica si hay pedidos seleccionados
    if (selectedOrders.length === 0) {
        alert('No hay pedidos seleccionados.');
        return;
    }

    // Verifica si la fecha está seleccionada
    if (!fecha) {
        alert('No hay fecha seleccionada.');
        return;
    }

    // Convertir el array de objetos a JSON y luego codificarlo
    let selectedOrdersJson = encodeURIComponent(JSON.stringify(selectedOrders));

    fetch('php/actualizar_estatus.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `act_estatus=${estatus}&selected_pedidos=${selectedOrdersJson}`
    })
    .then(response => response.text())
    .then(data => {
        
        if (data === "Actualización correcta de los datos") {
            Swal.fire({
                title: "Muy bien !",
                text: "Se actualizaron los pedidos seleccionados",
                icon: "success"
            });
            document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
                if (checkbox.checked) {
                    // Compara el contenido de la primera celda para eliminar la fila correcta
                    let rows = document.querySelectorAll('#selected-order tr');
                    rows.forEach(function(row) {
                        if (row.querySelector('td:first-child').innerText === checkbox.closest('tr').querySelector('td:first-child').innerText) {
                            row.remove(); // Eliminar la fila de la tabla de pedidos seleccionados
                        }
                    });
    
                    checkbox.checked = false; // Desmarcar el checkbox
                }
            });
    
            // Ocultar el formulario de datos adicionales si no quedan filas
            if (document.querySelector('#selected-order tr') === null) {
                document.getElementById('additional-data-form').style.display = 'none';
            }
        }
    })
    .catch(error => console.error('Error:', error));
});

document.getElementById("exportExcel").addEventListener("click", function() {
    let table = document.getElementById("result").querySelector("table");
    if (table) {
        // Convierte la tabla a una hoja de cálculo
        let wb = XLSX.utils.table_to_book(table, { sheet: "Sheet1" });

        // Genera un archivo Excel y lo descarga
        XLSX.writeFile(wb, "pedidos.xlsx");
    } else {
        alert("No hay tabla para exportar.");
    }
});
const holidays = [
    '2024-01-01', // Año Nuevo
    '2024-02-05', // Ejemplo de otro día festivo
    // Agrega más días festivos aquí
];

document.addEventListener("DOMContentLoaded", function() {
    const diasFestivos = [
        '2024-09-16', '2025-01-01', // Agregar los días festivos aquí
    ];

    const fechaActual = new Date();
    const diaAnterior = new Date(fechaActual);
    diaAnterior.setDate(fechaActual.getDate() - 1); // Día anterior al actual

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
