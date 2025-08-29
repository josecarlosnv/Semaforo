document.addEventListener("DOMContentLoaded", async function() {
    const respon = await fetch("php/php_consulta/inicioc.php"); 
    const da = await respon.json();
    
    if (!da.auth || (da.rol !== "Consultor" && da.rol !== "Insertar+" && da.rol !== "Administrar")) {
        alert(`Acceso denegado. Tu rol es: ${da.rol || "No definido"}`);
        window.location.href = "index.html";
        return;
    }    
});


document.addEventListener("DOMContentLoaded", function () {
    const selectedOrdersContainer = document.querySelector('#selected_orders'); // Asegúrate de que el elemento exista

    if (!selectedOrdersContainer) {
        console.error("El contenedor #selected_orders no existe. Asegúrate de que el HTML lo incluya correctamente.");
        return;
    }
    function handleCheckboxChange(checkbox) {
        const row = checkbox.closest('tr'); // Encuentra la fila correspondiente
    
        if (!row) {
            console.error("No se pudo encontrar la fila asociada al checkbox.");
            return;
        }
    
        const additionalDataForm = document.getElementById('additional-data-form1');
    
        if (checkbox.checked) {
            // Si el checkbox está seleccionado, clona la fila y la agrega al contenedor
            const clonedRow = row.cloneNode(true);
            selectedOrdersContainer.appendChild(clonedRow);
    
            // Posiciona el formulario adicional junto al checkbox seleccionado
            const checkboxRect = checkbox.getBoundingClientRect();
            additionalDataForm.style.left = `${checkboxRect.right + 10}px`; // Posiciona a la derecha del checkbox
            additionalDataForm.style.top = `${checkboxRect.top + window.scrollY}px`; // Ajusta con el desplazamiento de la ventana
            additionalDataForm.style.display = 'block';
    
            // Aquí puedes cargar datos adicionales si es necesario
            additionalDataForm.innerHTML = '<p>Cargando datos adicionales...</p>';
    
            // Llamada al servidor para obtener datos adicionales
            fetch('php/php_consulta/traerdatos.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id_pedido: row.querySelector('td:nth-child(1)')?.innerText || "" }),
            })
                .then(response => response.text())
                .then(data => {
                    additionalDataForm.innerHTML = data; // Mostrar datos obtenidos
                })
                .catch(error => {
                    console.error('Error al cargar los datos adicionales:', error);
                    additionalDataForm.innerHTML = 'Error al cargar los datos.';
                });
        } else {
            // Si el checkbox está desmarcado, oculta el formulario y elimina la fila del contenedor
            additionalDataForm.style.display = 'none';
    
            const idPedido = row.querySelector('td:first-child')?.innerText;
            if (!idPedido) {
                console.error("No se encontró un ID de pedido en la fila.");
                return;
            }
            selectedOrdersContainer.querySelectorAll('tr').forEach(selectedRow => {
                if (selectedRow.querySelector('td:first-child')?.innerText === idPedido) {
                    selectedRow.remove();
                }
            });
        }
    
        // Actualizar datos de pedidos seleccionados (opcional)
        updateSelectedOrders();
    }
    

    // Función para actualizar la lista de pedidos seleccionados (si es necesario procesarlos)
// Función para actualizar la lista de pedidos seleccionados y enviarlos al servidor
function updateSelectedOrders() {
    const selectedPedidos = Array.from(selectedOrdersContainer.querySelectorAll('tr')).map(row => ({
        id_pedido: row.querySelector('td:nth-child(1)')?.innerText || "",
        id: row.querySelector('td:nth-child(4)')?.innerText || "",
    }));

    // Si no hay pedidos seleccionados, oculta el formulario y no hagas fetch
    const additionalDataForm = document.getElementById('additional-data-form1');
    if (selectedPedidos.length === 0) {
        additionalDataForm.style.display = 'none';
        additionalDataForm.innerHTML = '';
        return;
    }

    // Enviar los pedidos seleccionados al servidor mediante fetch
    fetch('php/php_consulta/traerdatos.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ pedidos: selectedPedidos }),
    })
        .then(response => response.text())
        .then(data => {
            additionalDataForm.style.display = 'block';
            additionalDataForm.innerHTML = data;
        })
        .catch(error => {
            console.error('Error al enviar los datos al servidor:', error);
        });
}

// Asignar eventos a los checkboxes iniciales
document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
    checkbox.addEventListener('change', function () {
        handleCheckboxChange(checkbox);
    });
});


    // Observador para manejar nuevos checkboxes dinámicamente
    const observer = new MutationObserver(() => {
        document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
            if (!checkbox.dataset.initialized) {
                checkbox.addEventListener('change', function () {
                    handleCheckboxChange(checkbox);
                });
                checkbox.dataset.initialized = true; // Marca como inicializado
            }
        });
    });

    // Observa cambios en el DOM (útil si las filas son agregadas dinámicamente)
    observer.observe(document.body, { childList: true, subtree: true });


    function handleSubmit(event, formId, resultId, url) {
        event.preventDefault();
        let selec_dia = document.getElementById(formId).querySelector("input[type='text']").value;

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `id_pedido=${selec_dia}`
        })
        .then(response => response.text())
        .then(data => {
            document.getElementById(resultId).innerHTML = data;

            document.querySelectorAll('input[type="checkbox"]' ).forEach(function(checkbox) {
                checkbox.addEventListener('change', function() {
                    handleCheckboxChange(checkbox, document.querySelector('#selected-orders'));
                });
            });
        })
        .catch(error => console.error('Error:', error));
    }

document.getElementById("pedidoForm").addEventListener("submit", function(event) {
    // Antes de cargar los nuevos resultados
    document.querySelectorAll('input[type="checkbox"]:checked').forEach(checkbox => {
        checkbox.checked = false;
    });

    // Limpiar el contenedor de pedidos seleccionados
    const selectedOrdersContainer = document.querySelector('#selected_orders');
    if (selectedOrdersContainer) {
        selectedOrdersContainer.innerHTML = '';
    }

    // Ocultar el formulario adicional
    const additionalDataForm = document.getElementById('additional-data-form1');
    if (additionalDataForm) {
        additionalDataForm.style.display = 'none';
        additionalDataForm.innerHTML = '';
    }

    event.preventDefault(); // Prevenir el envío predeterminado del formulario
    
    // Ejecutar tu función original
    handleSubmit(event, "pedidoForm", "result",'php/php_consulta/cargar_consulta.php');

    // Mostrar botones
    document.getElementById('exportExcel').style.display = 'block';
    document.getElementById('exportdia').style.display = 'block';

    // Esperar un poco y luego calcular pedidos únicos
setTimeout(() => {
    const resultTable = document.querySelector("#result table");
    if (resultTable) {
        // Encontrar la columna "ID Pedido"
        const rows = resultTable.querySelectorAll("tr");
        let pedidoIndex = -1;

        // Buscar índice de la columna
        rows[0].querySelectorAll("th").forEach((th, index) => {
            if (th.innerText.trim().toLowerCase() === "id pedido") {
                pedidoIndex = index;
            }
        });

        if (pedidoIndex !== -1) {
            let pedidosSet = new Set();

            // Recorrer filas y extraer pedidos únicos
            rows.forEach((row, i) => {
                if (i === 0) return; // saltar encabezado
                const cells = row.querySelectorAll("td");
                if (cells[pedidoIndex]) {
                    let pedido = cells[pedidoIndex].innerText.trim().toLowerCase();
                    pedidosSet.add(pedido);
                }
            });

            // Mostrar total de pedidos
            const totalPedidos = pedidosSet.size;
            let infoBox = document.getElementById("totalPedidosInfo");
            if (!infoBox) {
                infoBox = document.createElement("div");
                infoBox.id = "totalPedidosInfo";
                infoBox.style.margin = "20px auto";
                infoBox.style.padding = "15px 25px";
                infoBox.style.borderRadius = "15px";
                infoBox.style.textAlign = "center";
                infoBox.style.fontWeight = "bold";
                infoBox.style.fontSize = "1.3rem";
                infoBox.style.color = "#ffffff";
                infoBox.style.background = "linear-gradient(135deg, #4CAF50, #2E7D32)";
                infoBox.style.boxShadow = "0px 4px 12px rgba(0,0,0,0.3)";
                infoBox.style.width = "fit-content";
            }

            infoBox.innerText = `✅ Total de pedidos programados = ${totalPedidos}`;

            // Insertarlo arriba de la tabla
            resultTable.parentElement.insertBefore(infoBox, resultTable);
        }
    }
}, 600);

});



function handleSubmit(event, formId, resultId, url) {
    const form = document.getElementById(formId);
    const result = document.getElementById(resultId);
    const formData = new FormData(form);

    // 🔄 Deseleccionar checkboxes y limpiar selección previa
    document.querySelectorAll('input[type="checkbox"]:checked').forEach(checkbox => {
        checkbox.checked = false;
    });

    const selectedOrdersContainer = document.querySelector('#selected_orders');
    if (selectedOrdersContainer) {
        selectedOrdersContainer.innerHTML = '';
    }

    const additionalDataForm = document.getElementById('additional-data-form1');
    if (additionalDataForm) {
        additionalDataForm.style.display = 'none';
        additionalDataForm.innerHTML = '';
    }

    fetch(url, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        result.innerHTML = data;
    })
    .catch(error => {
        console.error("Error al enviar el formulario:", error);
        result.innerHTML = "Error al cargar los datos.";
    });
}

    document.getElementById("pedidoFormU").addEventListener("submit", function(event) {
        // Antes de cargar los nuevos resultados
document.querySelectorAll('input[type="checkbox"]:checked').forEach(checkbox => {
    checkbox.checked = false;
});

// Limpiar el contenedor de pedidos seleccionados
const selectedOrdersContainer = document.querySelector('#selected_orders');
if (selectedOrdersContainer) {
    selectedOrdersContainer.innerHTML = '';
}

// Ocultar el formulario adicional
const additionalDataForm = document.getElementById('additional-data-form1');
if (additionalDataForm) {
    additionalDataForm.style.display = 'none';
    additionalDataForm.innerHTML = '';
}

        event.preventDefault(); // Prevenir el envío predeterminado del formulario
        handleSubmit(event, "pedidoFormU", "result", 'php/php_consulta/cargar_dcon.php');
                        document.getElementById('exportExcel').style.display = 'block';

    });
    
document.getElementById("exportdia").addEventListener("click", function () {
    const selectedDate = document.getElementById("selected-date").value;

    Swal.fire({
        title: 'Generando archivo...',
        html: 'Por favor espera <b></b> segundos.',
        timerProgressBar: true,
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch("php/php_administrador/export_dia.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify({ fecha_insercion: selectedDate }),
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


    const fechaPedidos = [
        { fecha: '2024-01-01', pedidos: 90 },
        { fecha: '2024-02-05', pedidos: 75 },
        // Agrega más fechas aquí
    ];

    let currentMonth = new Date().getMonth();
    let currentYear = new Date().getFullYear();
// Obtener fecha local en formato YYYY-MM-DD ajustada a la zona horaria de México
let today = new Date();
let offset = today.getTimezoneOffset(); // diferencia en minutos con UTC
today.setMinutes(today.getMinutes() - offset); // ajustar a hora local
let currentDate = today.toISOString().split('T')[0];

    function generateCalendar(month, year) {
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        let date = new Date(year, month, 1);
        let monthContainer = document.getElementById('month-container');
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

            let pedidoInfo = fechaPedidos.find(pedido => pedido.fecha === buttonDate);
            if (pedidoInfo && pedidoInfo.pedidos > 70) {
                cell.classList.add('red');
            }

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

let updateTimeout = null;

function handleCheckboxChange(checkbox) {
    const row = checkbox.closest('tr'); // Encuentra la fila correspondiente

    if (!row) {
        console.error("No se pudo encontrar la fila asociada al checkbox.");
        return;
    }

    const additionalDataForm = document.getElementById('additional-data-form1');

    if (checkbox.checked) {
        // Si el checkbox está seleccionado, clona la fila y la agrega al contenedor
        const clonedRow = row.cloneNode(true);
        selectedOrdersContainer.appendChild(clonedRow);

        // Posiciona el formulario adicional junto al checkbox seleccionado
        const checkboxRect = checkbox.getBoundingClientRect();
        additionalDataForm.style.left = `${checkboxRect.right + 10}px`; // Posiciona a la derecha del checkbox
        additionalDataForm.style.top = `${checkboxRect.top + window.scrollY}px`; // Ajusta con el desplazamiento de la ventana
        additionalDataForm.style.display = 'block';

        // Aquí puedes cargar datos adicionales si es necesario
        additionalDataForm.innerHTML = '<p>Cargando datos adicionales...</p>';

        // Llamada al servidor para obtener datos adicionales
        fetch('php/php_consulta/traerdatos.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id_pedido: row.querySelector('td:nth-child(1)')?.innerText || "" }),
        })
            .then(response => response.text())
            .then(data => {
                additionalDataForm.innerHTML = data; // Mostrar datos obtenidos
            })
            .catch(error => {
                console.error('Error al cargar los datos adicionales:', error);
                additionalDataForm.innerHTML = 'Error al cargar los datos.';
            });
    } else {
        // Si el checkbox está desmarcado, oculta el formulario y elimina la fila del contenedor
        additionalDataForm.style.display = 'none';

        const idPedido = row.querySelector('td:first-child')?.innerText;
        if (!idPedido) {
            console.error("No se encontró un ID de pedido en la fila.");
            return;
        }
        selectedOrdersContainer.querySelectorAll('tr').forEach(selectedRow => {
            if (selectedRow.querySelector('td:first-child')?.innerText === idPedido) {
                selectedRow.remove();
            }
        });
    }

    // Actualizar datos de pedidos seleccionados (opcional)
    updateSelectedOrders();

    // Al final de la función:
    if (updateTimeout) clearTimeout(updateTimeout);
    updateTimeout = setTimeout(updateSelectedOrders, 1200);
}
