// Seleccionar todas las filas <tr>
const filas = document.querySelectorAll('tr');

// Iterar sobre las filas hacia atrás para evitar problemas al eliminar
for (let i = filas.length - 1; i >= 0; i--) {
    const fila = filas[i];
    const celdas = fila.querySelectorAll('td');
    let vacio = true;

    // Verificar si alguna celda tiene contenido
    celdas.forEach(celda => {
        if (celda.textContent.trim() !== "") {
            vacio = false;
        }
    });

    // Si todas las celdas están vacías, eliminar la fila
    if (vacio) {
        fila.remove();
    }
}
