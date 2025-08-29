document.addEventListener("DOMContentLoaded", async function() {
    const respon = await fetch("php/php_consulta/iniciodatos.php"); 
    const da = await respon.json();
    
    if (!da.auth || (da.rol !== "Consultor" && da.rol !== "Insertar+" && da.rol !== "Administrar" && da.rol !== "Insertar")) {
        alert(`Acceso denegado. Tu rol es: ${da.rol || "No definido"}`);
        window.location.href = "index.html";
        return;
    }    
        document.getElementById("nombre-usuario").textContent = da.username;
    document.getElementById("id-usuario").textContent = da.id;

});

document.addEventListener("DOMContentLoaded", function () {
    document.getElementById("pedidoForm").addEventListener("submit", function (event) {
        event.preventDefault();

        const idPedido = document.getElementById("id_pedido").value.trim();
        if (!idPedido) return;

        // Buscar productos del pedido y mostrar tabla
        fetch("php/php_ingdatos/cargar_incidencias.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "id_pedido=" + encodeURIComponent(idPedido)
        })
        .then(response => response.text())
        .then(html => {
            const tablaContainer = document.getElementById("tabla_resultados");
            tablaContainer.innerHTML = html;

            // Mostrar secciones
            document.getElementById("additional-data-form").style.display = "block";
            document.getElementById("texto").style.display = "block";

            // 👉 Llamar función para cargar datos de venta
            cargarDatosVenta(idPedido);
        })
        .catch(error => {
            console.error("Error al buscar el pedido:", error);
            Swal.fire("Error", "Hubo un problema al buscar el pedido.", "error");
        });
    });
});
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
        // Log the response body to inspect it
        if (error.response) {
            error.response.text().then(text => {
                console.error('Server response:', text);
            });
        } else {
            console.error('No response received:', error.message);
        }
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
document.addEventListener("DOMContentLoaded", function () {
    document.getElementById("btnActualizar").addEventListener("click", async function () {
        const pedidos = new Set();

        // 1. Obtener los pedidos únicos desde la tabla
        document.querySelectorAll("#tabla_resultados tr").forEach(row => {
            const columnas = row.querySelectorAll("td");
            if (columnas.length > 1) {
                const idPedido = columnas[1].innerText.trim(); // Segunda columna = ID Pedido
                if (idPedido) pedidos.add(idPedido);
            }
        });

        if (pedidos.size === 0) {
            Swal.fire("Aviso", "No se encontraron pedidos para actualizar.", "info");
            return;
        }

        // 2. Capturar datos del formulario
        const campos = [
            "cp", "lote", "num_tel", "tipo_vivienda", "piso", "elevador",
            "escaleras_amplias", "restriccion_horario", "horario",
            "permiso_acceso", "detalle_acceso", "permiso_descarga",
            "detalle_descarga", "pedido_liq", "autorizo", "tipo_cliente"
        ];

        const datosFormulario = {};
        for (const id of campos) {
            const el = document.getElementById(id);
            if (el) datosFormulario[id] = el.value.trim();
        }

        // 3. Procesar pedidos uno por uno
        let errores = [];

        for (const id_pedido of pedidos) {
            const formData = new URLSearchParams({ id_pedido, ...datosFormulario });

            try {
                const response = await fetch("php/php_consulta/procesar_actualizacion.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: formData.toString()
                });

                const result = await response.json();
                if (!result.success) {
                    errores.push(`❌ ${id_pedido}: ${result.message}`);
                } else {
                    console.log(`✅ ${id_pedido}: ${result.message}`);
                }
            } catch (error) {
                errores.push(`❌ ${id_pedido}: Error de conexión`);
            }
        }

        // 4. Mostrar resumen al usuario
        if (errores.length > 0) {
            Swal.fire("Atención", `Algunos pedidos fallaron:\n${errores.join('\n')}`, "warning");
        } else {
            Swal.fire("Éxito", "Todos los pedidos fueron procesados correctamente.", "success");
        }
    });
});
document.addEventListener("DOMContentLoaded", function () {
    document.getElementById("btnActualizar").addEventListener("click", async function () {
        const pedidos = [];

        // 1. Obtener SKU y ID Pedido desde la tabla
        document.querySelectorAll("#tabla_resultados tr").forEach(row => {
            const columnas = row.querySelectorAll("td");
            if (columnas.length > 1) {
                const sku = columnas[0].innerText.trim(); // Primera columna = SKU
                const idPedido = columnas[1].innerText.trim(); // Segunda columna = ID Pedido
                if (idPedido && sku) {
                    pedidos.push({ id_pedido: idPedido, sku: sku });
                }
            }
        });

        if (pedidos.length === 0) {
            Swal.fire("Aviso", "No se encontraron pedidos para actualizar.", "info");
            return;
        }

        // 2. Capturar datos del formulario
        const campos = [
            "cp", "lote", "num_tel", "tipo_vivienda", "piso", "elevador",
            "escaleras_amplias", "restriccion_horario", "horario",
            "permiso_acceso", "detalle_acceso", "permiso_descarga",
            "detalle_descarga", "pedido_liq", "autorizo", "tipo_cliente"
        ];

        const datosFormulario = {};
        for (const id of campos) {
            const el = document.getElementById(id);
            if (el) datosFormulario[id] = el.value.trim();
        }

        // 3. Procesar pedidos uno por uno
        let errores = [];

        for (const pedido of pedidos) {
            const formData = new URLSearchParams({ ...pedido, ...datosFormulario });

            try {
                const response = await fetch("php/php_consulta/actualizar_por_sku.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: formData.toString()
                });

                const result = await response.json();
                if (!result.success) {
                    errores.push(`❌ ${pedido.id_pedido} / ${pedido.sku}: ${result.message}`);
                } else {
                    console.log(`✅ ${pedido.id_pedido} / ${pedido.sku}: ${result.message}`);
                }
            } catch (error) {
                errores.push(`❌ ${pedido.id_pedido} / ${pedido.sku}: Error de conexión`);
            }
        }

        // 4. Mostrar resumen al usuario
        if (errores.length > 0) {
            Swal.fire("Atención", `Algunos pedidos fallaron:\n${errores.join('\n')}`, "warning");
        } else {
            Swal.fire("Éxito", "Todos los pedidos fueron procesados correctamente.", "success");
        }
    });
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
