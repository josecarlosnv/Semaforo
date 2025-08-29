let mapa;
let marcadores = [];

const iconos = {
  green: new L.Icon({
    iconUrl: 'https://maps.gstatic.com/mapfiles/ms2/micons/green-dot.png',
    iconSize: [32, 32],
    iconAnchor: [16, 32],
    popupAnchor: [0, -32]
  }),
  red: new L.Icon({
    iconUrl: 'https://maps.gstatic.com/mapfiles/ms2/micons/red-dot.png',
    iconSize: [32, 32],
    iconAnchor: [16, 32],
    popupAnchor: [0, -32]
  })
};

document.addEventListener("DOMContentLoaded", function () {
    mapa = L.map('map').setView([19.54, -99.20], 12);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(mapa);

    cargarDatos();
});

function cargarDatos(filtros = {}) {
    fetch('data.php?' + new URLSearchParams(filtros))
        .then(response => response.json())
        .then(data => {
            limpiarMarcadores();

            // LIMPIAR TABLAS ANTES DE CARGAR NUEVOS DATOS
            const tbodyPresentes = document.querySelector('#tabla-presentes tbody');
            const tbodyFaltantes = document.querySelector('#tabla-faltantes tbody');
            tbodyPresentes.innerHTML = '';
            tbodyFaltantes.innerHTML = '';

            const empresas = new Set();

            data.forEach(punto => {
                const cumple = parseInt(punto.Guardias_Asignados) >= parseInt(punto.Guardias_Necesarios);
                const color = cumple ? 'green' : 'red';

                empresas.add(punto.Empresa);

                const marker = L.marker([punto.Lat, punto.Lng], {
                    icon: iconos[color]
                }).addTo(mapa);

                marker.bindPopup(`
                    <strong>Empresa:</strong> ${punto.Empresa}<br>
                    <strong>Zona:</strong> ${punto.Zona}<br>
                    <strong>Fecha:</strong> ${punto.Fecha}<br>
                    <strong>Turno:</strong> ${punto.Turno}<br>
                    <strong>Guardias Asignados:</strong> ${punto.Guardias_Asignados}<br>
                    <strong>Guardias Necesarios:</strong> ${punto.Guardias_Necesarios}
                `);

                marcadores.push(marker);

                const filaHTML = `
                    <tr>
                        <td>${punto.Fecha}</td>
                        <td>${punto.Zona}</td>
                        <td>${punto.Empresa}</td>
                        <td>${punto.Turno}</td>
                        <td>${punto.Guardias_Asignados}</td>
                        <td>${punto.Guardias_Necesarios}</td>
                    </tr>
                `;

                if (cumple) {
                    tbodyPresentes.innerHTML += filaHTML;
                } else {
                    tbodyFaltantes.innerHTML += filaHTML;
                }
            });

            actualizarEmpresas(Array.from(empresas));
        });
}

function limpiarMarcadores() {
    marcadores.forEach(m => mapa.removeLayer(m));
    marcadores = [];
}


function actualizarEmpresas(empresas) {
    const select = document.getElementById("empresaFilter");

    // Limpiar solo si aún no hay opciones personalizadas
    if (select.options.length <= 1) {
        empresas.forEach(e => {
            const option = document.createElement("option");
            option.value = e;
            option.textContent = e;
            select.appendChild(option);
        });
    }
}

function filtrar() {
    const empresa = document.getElementById("empresaFilter").value;
    const fecha = document.getElementById("fechaFilter").value;
    const turno = document.getElementById("turnoFilter").value;

    cargarDatos({ empresa, fecha, turno });
}
