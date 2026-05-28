<?php
require_once __DIR__ . '/../config/auth.php';
checkRole(['ADMINISTRADOR', 'SECRETARIO']);

$title  = "Control de Cuotas";
$active = "cuotas";

ob_start();
?>

<h2 class="text-3xl font-bold text-gray-800 mb-6">
    Control de Cuotas
</h2>

<p class="text-gray-600 mb-6">
    Gestión de pagos de alumnos
</p>

<!-- RESUMEN -->
<div class="grid md:grid-cols-3 gap-4 mb-6">

    <div class="bg-white p-4 rounded shadow">
        <h3 class="text-gray-600">Total Cobrado</h3>
        <p class="text-2xl font-bold text-green-600" id="totalPagadas">S/ 0</p>
    </div>

    <div class="bg-white p-4 rounded shadow">
        <h3 class="text-gray-600">Pendiente</h3>
        <p class="text-2xl font-bold text-yellow-500" id="totalPendiente">S/ 0</p>
    </div>

    <div class="bg-white p-4 rounded shadow">
        <h3 class="text-gray-600">Atrasadas</h3>
        <p class="text-2xl font-bold text-red-500" id="totalAtrasadas">S/ 0</p>
    </div>

</div>

<!-- ========================= -->
<!-- TABLA MATRÍCULAS          -->
<!-- ========================= -->

<h3 class="text-xl font-bold mb-2">
    Matrículas Pendientes
</h3>

<div class="bg-white p-4 rounded shadow mb-6 overflow-x-auto">

<table class="min-w-full text-center">
<thead class="bg-gray-100">
<tr>
<th class="p-2 text-left">Alumno</th>
<th class="p-2">Matriculas</th>
<th class="p-2">Total pendiente</th>
<th class="p-2">Vencimiento</th>
<th class="p-2">Estado</th>
<th class="p-2">Acción</th>
</tr>
</thead>
<tbody id="tablaMatriculas"></tbody>
</table>

</div>

<!-- BUSCADOR -->
<input id="buscar"
    placeholder="Buscar alumno..."
    class="w-full md:w-1/3 border px-3 py-2 mb-4 rounded"
    oninput="filtrarCuotas()">

<!-- ========================= -->
<!-- TABLA CUOTAS              -->
<!-- ========================= -->

<h3 class="text-xl font-bold mb-2">
    Control de Cuotas
</h3>

<div class="bg-white p-6 rounded shadow overflow-x-auto">

<table class="min-w-full">
<thead class="bg-gray-100">
<tr>
<th class="p-3 text-left font-semibold text-gray-700 border-b-2 border-gray-300">Alumno</th>
<th class="p-3 text-left font-semibold text-gray-700 border-b-2 border-gray-300">DNI</th>
<th class="p-3 text-left font-semibold text-gray-700 border-b-2 border-gray-300">Curso</th>
<th class="p-3 text-left font-semibold text-gray-700 border-b-2 border-gray-300">Grupo</th>
<th class="p-3 text-center font-semibold text-gray-700 border-b-2 border-gray-300">Cuota</th>
<th class="p-3 text-center font-semibold text-gray-700 border-b-2 border-gray-300">Monto</th>
<th class="p-3 text-center font-semibold text-gray-700 border-b-2 border-gray-300">Pagado</th>
<th class="p-3 text-center font-semibold text-gray-700 border-b-2 border-gray-300">Vencimiento</th>
<th class="p-3 text-center font-semibold text-gray-700 border-b-2 border-gray-300">Estado</th>
<th class="p-3 text-center font-semibold text-gray-700 border-b-2 border-gray-300">Acción</th>
</tr>
</thead>
<tbody id="tablaCuotas"></tbody>
</table>

</div>

<!-- ============================================ -->
<!-- MODAL PAGO                                   -->
<!-- ============================================ -->

<div id="modal"
     class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-40">

<div class="bg-white p-6 rounded shadow w-96">

<h3 class="text-xl font-semibold mb-4 text-center">
    Registrar Pago
</h3>

<div class="border rounded p-3 mb-4 bg-gray-50">

    <p class="text-sm text-gray-600">Alumno</p>
    <p id="modalAlumno" class="font-bold text-lg"></p>

    <p class="text-sm text-gray-600 mt-2">Concepto</p>
    <p id="modalCuota" class="font-semibold"></p>

    <p class="text-sm text-gray-600 mt-2">Monto total</p>
    <p id="modalMonto" class="text-green-600 text-2xl font-bold"></p>

    <!-- saldo pendiente solo si hay pago parcial previo -->
    <div id="modalSaldoWrap" class="hidden mt-1">
        <p class="text-sm text-gray-600">Saldo pendiente</p>
        <p id="modalSaldo" class="text-orange-500 font-semibold"></p>
    </div>

</div>

<!-- Monto a pagar -->
<label class="font-semibold">Monto a pagar (S/)</label>
<div class="flex items-center gap-2 mb-3">
    <input type="number" id="montoPagar" min="0.01" step="0.01"
        placeholder="Dejar vacío para pagar total"
        class="w-full border px-3 py-2 rounded">
    <button type="button" onclick="pagarTotal()"
        class="text-xs bg-gray-200 px-2 py-2 rounded whitespace-nowrap hover:bg-gray-300">
        Total
    </button>
</div>

<label class="font-semibold">Fecha de pago</label>
<input type="date" id="fechaPago" class="w-full border px-3 py-2 mb-3 rounded">

<div id="fechaInicioWrap" class="hidden mb-3">
    <label class="font-semibold">Fecha de inicio</label>
    <input type="date" id="fechaInicio" class="w-full border px-3 py-2 rounded">
</div>

<label class="font-semibold">Método de pago</label>
<select id="metodoPago" class="w-full border px-3 py-2 mb-4 rounded">
    <option>Efectivo</option>
    <option>Yape / Plin</option>
    <option>Transferencia</option>
</select>

<div class="flex justify-end gap-2">
    <button onclick="cerrarModal()" class="bg-gray-300 px-4 py-2 rounded">Cancelar</button>
    <button onclick="confirmarPago()" class="bg-teal-600 text-white px-4 py-2 rounded hover:bg-teal-700">Confirmar Pago</button>
</div>

</div>
</div>


<!-- ============================================ -->
<!-- MODAL PLAN DE PAGO                           -->
<!-- ============================================ -->

<div id="modalPlan"
     class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">

<div class="bg-white rounded shadow-xl w-full max-w-2xl mx-4 max-h-screen overflow-y-auto">

    <div class="bg-teal-700 text-white px-6 py-4 rounded-t flex justify-between items-center">
        <div>
            <h3 class="text-xl font-bold">Crear Plan de Pago</h3>
            <p id="planAlumnoNombre" class="text-teal-200 text-sm"></p>
        </div>
        <button onclick="cerrarModalPlan()" class="text-white text-2xl leading-none">&times;</button>
    </div>

    <div class="p-6">

        <div class="bg-gray-50 border rounded p-3 mb-5 text-sm text-gray-700 grid grid-cols-2 gap-2">
            <div><span class="font-semibold">Curso:</span> <span id="planCurso"></span></div>
            <div><span class="font-semibold">Grupo:</span> <span id="planGrupo"></span></div>
            <div><span class="font-semibold">Tipo de ciclo:</span> <span id="planTipoCiclo"></span></div>
        </div>

        <!-- PROMOCIÓN -->
        <div class="mb-5">
            <label class="font-semibold block mb-1">Promoción</label>

            <div id="promoAsignadaBadge" class="hidden mb-2">
                <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-semibold">
                    ✓ Promoción activa: <span id="promoAsignadaNombre"></span>
                </span>
            </div>

            <select id="selectPromo" class="w-full border px-3 py-2 rounded" onchange="aplicarPromo()">
                <option value="">— Sin promoción —</option>
            </select>

            <p id="promoDescripcion" class="text-xs text-gray-500 mt-1 hidden"></p>
        </div>

        <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
                <label class="font-semibold block mb-1">Tipo de ciclo</label>
                <select id="planCicloSelect" class="w-full border px-3 py-2 rounded" onchange="recalcularPlan()">
                    <option value="Normal">Normal (4 meses - S/150)</option>
                    <option value="Acelerado">Acelerado (2 meses - S/250)</option>
                    <option value="Especializacion">Especialización (1 pago - S/300)</option>
                </select>
            </div>
            <div>
                <label class="font-semibold block mb-1">Cantidad de cuotas</label>
                <input type="number" id="planCantCuotas" min="1" max="12"
                    class="w-full border px-3 py-2 rounded"
                    onchange="generarFilasCuotas()">
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
                <label class="font-semibold block mb-1">Monto mensual (S/)</label>
                <input type="number" id="planMontoBase" min="0" step="0.01"
                    class="w-full border px-3 py-2 rounded"
                    onchange="generarFilasCuotas()">
            </div>
            <div>
                <label class="font-semibold block mb-1">Fecha inicio</label>
                <input type="date" id="planFechaInicio"
                    class="w-full border px-3 py-2 rounded"
                    onchange="generarFilasCuotas()">
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
                <label class="font-semibold block mb-1">Tipo de descuento</label>
                <select id="planTipoDescuento" class="w-full border px-3 py-2 rounded" onchange="recalcularDescuento()">
                    <option value="Ninguno">Ninguno</option>
                    <option value="Porcentaje">Porcentaje (%)</option>
                    <option value="Monto fijo">Monto fijo (S/)</option>
                    <option value="Beca">Beca (100%)</option>
                </select>
            </div>
            <div>
                <label class="font-semibold block mb-1">Valor descuento</label>
                <input type="number" id="planValorDescuento" min="0" step="0.01"
                    placeholder="0"
                    class="w-full border px-3 py-2 rounded"
                    onchange="recalcularDescuento()">
            </div>
        </div>

        <div class="bg-teal-50 border border-teal-200 rounded p-3 mb-5 flex justify-between items-center">
            <div class="text-sm text-gray-600">
                Monto base: <span id="resumenBase" class="font-semibold text-gray-800">S/ 0</span>
                <span id="resumenDescuentoTexto" class="text-red-500 ml-2 hidden"></span>
            </div>
            <div class="text-xl font-bold text-teal-700">
                Total: <span id="resumenTotal">S/ 0</span>
            </div>
        </div>

        <div class="mb-5">
            <h4 class="font-semibold mb-2">Cuotas a generar</h4>
            <p class="text-xs text-gray-500 mb-2">Puedes editar monto y fecha de cada cuota antes de confirmar.</p>
            <div class="overflow-x-auto">
            <table class="min-w-full text-sm border">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-2 border">N°</th>
                        <th class="p-2 border">Monto (S/)</th>
                        <th class="p-2 border">Fecha vencimiento</th>
                    </tr>
                </thead>
                <tbody id="filassCuotas"></tbody>
            </table>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <button onclick="cerrarModalPlan()" class="bg-gray-300 px-5 py-2 rounded hover:bg-gray-400">Cancelar</button>
            <button onclick="confirmarPlan()" class="bg-teal-600 text-white px-5 py-2 rounded hover:bg-teal-700 font-semibold">Confirmar Plan</button>
        </div>

    </div>
</div>
</div>

<script>
const ROLE = <?php echo json_encode($_SESSION['rol'] ?? ''); ?>;
</script>

<script>


let cuotas           = [];
let matriculas       = [];
let seleccionado     = null;
let tipoSeleccionado = null;
let montoTotalActual = 0;

let planMatriculaActual = null;
let promosDisponibles   = [];
let highlightedAlumnoId = null;
let highlightTimer      = null;

function syncFocusAlumnoFromQuery(){
    const params = new URLSearchParams(window.location.search);
    const focusAlumno = params.get('focus_alumno');

    if(focusAlumno){
        highlightedAlumnoId = String(focusAlumno);
    }
}

// =========================
// FETCH MATRÍCULAS
// =========================

function fetchMatriculas(){
    syncFocusAlumnoFromQuery();
    fetch("../process/get_matriculas_pendientes.php")
    .then(res => res.json())
    .then(res => {
        if(res.status === "success"){
            matriculas = res.data;
            renderMatriculas();
        }
    });
}

// =========================
// FETCH CUOTAS
// =========================

function fetchCuotas(){
    syncFocusAlumnoFromQuery();

    fetch("../process/get_cuotas.php")
    .then(res => res.json())
    .then(res => {
        if(res.status === "success"){
            cuotas = res.data;
            renderCuotas();
        }
    });
}

// =========================
// RENDER MATRÍCULAS
// =========================

function renderMatriculas(){

    let tabla = document.getElementById("tablaMatriculas");
    tabla.innerHTML = "";

    const grupos = {};

    matriculas.forEach((m, i) => {
        const alumnoKey = String(m.id_alumno ?? m.alumno ?? "Sin alumno").trim().toLowerCase();

        if(!grupos[alumnoKey]){
            grupos[alumnoKey] = {
                alumnoId: m.id_alumno ?? null,
                alumno: m.alumno,
                items: []
            };
        }

        grupos[alumnoKey].items.push({
            ...m,
            index: i
        });
    });

    Object.values(grupos).forEach((grupo) => {
        const items = grupo.items;
        const totalPendiente = items.reduce((sum, item) => {
            const pendiente = (parseFloat(item.monto_matricula || 0) - parseFloat(item.monto_pagado || 0));
            return sum + (isNaN(pendiente) ? 0 : pendiente);
        }, 0);

        const isHighlighted = String(highlightedAlumnoId) === String(grupo.alumnoId ?? '');
        const tipos = [...new Set(items.map(item => item.tipo_ciclo))].join(", ");
        const safeId = `matricula_${grupo.alumno.replace(/[^a-zA-Z0-9]/g, '_').toLowerCase()}`;

        tabla.innerHTML += `
        <tr class="border-t hover:bg-gray-100 ${isHighlighted ? 'bg-amber-50 ring-2 ring-amber-400' : 'bg-gray-50'}" data-alumno-id="${grupo.alumnoId ?? ''}">
            <td class="p-2 text-left font-semibold text-gray-800">${grupo.alumno}</td>
            <td class="p-2">${items.length} matrícula${items.length !== 1 ? 's' : ''}</td>
            <td class="p-2 font-bold text-amber-700">S/ ${totalPendiente.toFixed(2)}</td>
            <td class="p-2">${items[0].fecha_vencimiento}</td>
            <td class="p-2">
                <span class="bg-yellow-200 px-2 py-1 rounded text-xs font-semibold">
                    Pendiente
                </span>
            </td>
            <td class="p-2">
                <button type="button" onclick="toggleMatriculaDetalle('${safeId}')"
                    class="bg-gray-700 text-white px-3 py-1 rounded text-xs font-medium hover:bg-gray-800">
                    Ver detalle
                </button>
            </td>
        </tr>
        `;

        const detalles = items.map((item) => {
            const esEspecializacion = item.tipo_ciclo === 'Especialización';
            const badgeTipo = esEspecializacion
                ? `<span class="bg-purple-100 text-purple-800 px-2 py-1 rounded text-xs font-semibold">Especialización</span>`
                : `<span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-semibold">Regular</span>`;

            const pendiente = (parseFloat(item.monto_matricula || 0) - parseFloat(item.monto_pagado || 0)).toFixed(2);
            const fechaInicio = item.fecha_inicio ? new Date(item.fecha_inicio + 'T00:00:00').toLocaleDateString('es-PE') : 'Sin definir';

            let botonAccion = "";

            if (ROLE === "SECRETARIO") {
                if (esEspecializacion) {
                    botonAccion = `<span class="text-gray-400 text-xs font-medium">No permitido</span>`;
                } else {
                    botonAccion = `<button onclick="abrirModalMatricula(${item.index})"
                        class="bg-blue-500 text-white px-3 py-1 rounded text-xs font-semibold hover:bg-blue-600">
                        Pagar
                    </button>`;
                }
            } else {
                botonAccion = esEspecializacion
                    ? `<button onclick="confirmarEspecializacion(${item.index})"
                        class="bg-green-500 text-white px-3 py-1 rounded text-xs font-semibold hover:bg-green-600">
                        Confirmar plan
                    </button>`
                    : `<button onclick="abrirModalMatricula(${item.index})"
                        class="bg-blue-500 text-white px-3 py-1 rounded text-xs font-semibold hover:bg-blue-600">
                        Pagar
                    </button>`;
            }

            return `
            <div class="border rounded bg-white p-3 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="space-y-1 text-left">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-gray-800">Matrícula #${item.id_matricula}</span>
                        ${badgeTipo}
                    </div>
                    <p class="text-sm text-gray-600">Pendiente: S/ ${pendiente} • Vencimiento: ${item.fecha_vencimiento}</p>
                    <p class="text-xs text-gray-500">Fecha de inicio: ${fechaInicio} • Estado: ${item.estado} • Ciclo: ${item.tipo_ciclo}</p>
                </div>
                <div class="flex justify-end md:justify-center">
                    ${botonAccion}
                </div>
            </div>
            `;
        }).join('');

        tabla.innerHTML += `
        <tr class="matricula-row-${safeId}" style="${isHighlighted ? 'display: table-row;' : 'display:none;'}">
            <td colspan="6" class="p-3 bg-gray-50 border-t ${isHighlighted ? 'ring-2 ring-amber-300' : ''}">
                <div class="space-y-2 text-left">
                    <div class="mb-2">
                        <p class="text-xs font-bold uppercase tracking-wide text-gray-500">Detalle de matrículas</p>
                        <p class="text-xs text-gray-500">Tipos: ${tipos}</p>
                    </div>
                    ${detalles}
                </div>
            </td>
        </tr>
        `;
    });

}


// =========================
// GENERAR PDF PLAN
// =========================

function generarPDF(id_plan){
    const cacheBust = Date.now();
    window.open("../process/plan_pago_pdf.php?id_plan=" + id_plan + "&cache_bust=" + cacheBust, "_blank");
}

function confirmarEspecializacion(i){
    const matricula = matriculas[i];
    if(!confirm(`¿Confirmar especialización para ${matricula.alumno}? Se creará un plan de pago con una cuota de S/ 300.`)){
        return;
    }

    fetch("../process/confirmar_especializacion.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `id_matricula=${matricula.id_matricula}`
    })
    .then(res => res.json())
    .then(res => {
        if(res.status === "success"){
            alert("Plan de pago creado exitosamente. Ahora puedes gestionar el pago en la tabla de cuotas.");
            fetchMatriculas();
            fetchCuotas();
            // Abrir PDF del plan con versión fresca
            const cacheBust = Date.now();
            window.open("../process/plan_pago_pdf.php?id_plan=" + res.id_plan + "&cache_bust=" + cacheBust, "_blank");
        } else {
            alert("Error: " + res.message);
        }
    })
    .catch(err => {
        alert("Error de conexión");
    });
}

// =========================
// RENDER CUOTAS (AGRUPADO)
// =========================

function renderCuotas(){
    let tabla = document.getElementById("tablaCuotas");
    tabla.innerHTML = "";

    const busqueda = document.getElementById("buscar").value.toLowerCase();

    let alumnosMap = {};
    cuotas.forEach((c, idx) => {
        if(busqueda && !(
            (c.alumno || '').toLowerCase().includes(busqueda) ||
            (c.dni || '').toLowerCase().includes(busqueda) ||
            (c.nombre_curso || '').toLowerCase().includes(busqueda) ||
            (c.nombre_grupo || '').toLowerCase().includes(busqueda)
        )) return;

        const alumnoKey = `${c.id_alumno ?? c.alumno ?? 'Sin alumno'}|${c.dni || 'N/A'}`;

        if(!alumnosMap[alumnoKey]){
            alumnosMap[alumnoKey] = {
                id_alumno: c.id_alumno ?? null,
                nombre: c.alumno || 'Sin alumno',
                dni: c.dni || 'N/A',
                matriculas: {}
            };
        }

        const matriculaKey = String(c.id_matricula || `temp_${idx}`);

        if(!alumnosMap[alumnoKey].matriculas[matriculaKey]){
            alumnosMap[alumnoKey].matriculas[matriculaKey] = {
                id_matricula: c.id_matricula,
                curso: c.nombre_curso || 'N/A',
                grupo: c.nombre_grupo || 'N/A',
                rows: [],
                planId: null,
                tiene_plan: false
            };
        }

        const matricula = alumnosMap[alumnoKey].matriculas[matriculaKey];
        matricula.rows.push({ ...c, idx: idx });

        if(c.numero_cuota > 0 && c.id_plan){
            matricula.planId = c.id_plan;
        }

        if(c.tiene_plan == 1 || c.numero_cuota > 0){
            matricula.tiene_plan = true;
        }
    });

    let alumnoIndex = 0;
    Object.values(alumnosMap).forEach((alumno) => {
        const matriculas = Object.values(alumno.matriculas);
        const alumnoRows = matriculas.flatMap((matricula) => matricula.rows);
        const totalCuotas = alumnoRows.length;
        const cuotasPagadas = alumnoRows.filter(c => c.estado === "Pagada").length;
        const cuotasParciales = alumnoRows.filter(c => c.estado === "Parcial").length;
        const estadoGeneral = totalCuotas > 0 && cuotasPagadas === totalCuotas ? "Pagado" : cuotasParciales > 0 ? "Parcial" : "Pendiente";
        const colorGeneral = estadoGeneral === "Pagado"
            ? "bg-green-100 text-green-800 border-green-300"
            : estadoGeneral === "Parcial"
                ? "bg-orange-100 text-orange-800 border-orange-300"
                : "bg-yellow-100 text-yellow-800 border-yellow-300";
        const alumnoDomId = String(alumno.id_alumno ?? alumnoIndex);
        const safeId = "alumno_" + String(alumnoDomId).replace(/[^a-zA-Z0-9]/g, '_');
        const totalMonto = alumnoRows.reduce((sum, c) => sum + parseFloat(c.monto_cuota || 0), 0);
        const isHighlighted = String(highlightedAlumnoId) === String(alumno.id_alumno ?? '');

        tabla.innerHTML += `
        <tr class="border-b border-gray-200 ${isHighlighted ? 'bg-amber-50' : 'bg-gray-50'}" data-alumno-id="${alumno.id_alumno ?? ''}" data-detalle-id="detalleAlumno_${safeId}" data-safe-id="${safeId}">
            <td colspan="10" class="p-0">
                <div class="${isHighlighted ? 'ring-2 ring-amber-400 border-l-4 border-amber-500 bg-amber-50 transition-all duration-300' : 'bg-gray-50'}">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 p-3 cursor-pointer hover:bg-gray-100 transition-colors"
                        onclick="toggleAlumnoDetalle('${safeId}')">
                        <div class="grid md:grid-cols-12 gap-3 items-center w-full">
                            <div class="md:col-span-3">
                                <p class="font-bold text-gray-900 text-left">${alumno.nombre}</p>
                                <p class="text-xs text-gray-500">DNI: ${alumno.dni}</p>
                            </div>
                            <div class="md:col-span-2">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    ${matriculas.length} curso${matriculas.length !== 1 ? 's' : ''}
                                </span>
                            </div>
                            <div class="md:col-span-2">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                    ${totalCuotas} línea${totalCuotas !== 1 ? 's' : ''}
                                </span>
                            </div>
                            <div class="md:col-span-2 font-mono text-sm text-gray-700">
                                Total: S/ ${totalMonto.toFixed(2)}
                            </div>
                            <div class="md:col-span-1">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    ${cuotasPagadas}/${totalCuotas}
                                </span>
                            </div>
                            <div class="md:col-span-1 text-center">
                                <span class="px-2 py-1 rounded text-xs font-medium border ${colorGeneral}">${estadoGeneral}</span>
                            </div>
                            <div class="md:col-span-1 flex items-center justify-end gap-2">
                                <span id="expandIcon_${safeId}" class="text-lg cursor-pointer transition-transform">▼</span>
                            </div>
                        </div>
                    </div>

                    <div id="detalleAlumno_${safeId}" class="hidden border-t bg-white p-4 space-y-3">
                        ${matriculas.map((matricula) => {
                            const matriculaRows = matricula.rows;
                            const matriculaBase = matriculaRows.find((row) => row.numero_cuota === 0) || matriculaRows[0];
                            const planRows = matriculaRows.filter((row) => row.numero_cuota > 0 && row.id_plan);
                            const hasPlan = Boolean(matricula.planId || matricula.tiene_plan || planRows.length);
                            const matriculaSafeId = `matricula_${matricula.id_matricula || 'sinid'}_${safeId}`;
                            const pendienteMatricula = matriculaBase ? (parseFloat(matriculaBase.monto_cuota || 0) - parseFloat(matriculaBase.monto_pagado || 0)) : 0;
                            const fechaInicioMatricula = matriculaBase && matriculaBase.fecha_inicio ? new Date(matriculaBase.fecha_inicio + 'T00:00:00').toLocaleDateString('es-PE') : 'Sin definir';
                            const matriculaPagada = matriculaBase ? parseFloat(matriculaBase.monto_pagado || 0) >= parseFloat(matriculaBase.monto_matricula || 0) : false;
                            const requierePlan = !hasPlan && matriculaPagada;
                            const estadoPlan = hasPlan ? 'Plan creado' : 'Sin plan';
                            const colorPlan = hasPlan ? 'bg-green-100 text-green-800 border-green-300' : 'bg-yellow-100 text-yellow-800 border-yellow-300';

                            let accionPlan = '';

                            if (ROLE === "SECRETARIO") {
                                accionPlan = `<span class="text-gray-400 text-xs font-medium">Solo lectura</span>`;
                            } else if (!hasPlan) {
                                accionPlan = `<button onclick="abrirPlanGeneral(${matricula.id_matricula})"
                                    class="${requierePlan ? 'bg-amber-600 hover:bg-amber-700' : 'bg-teal-600 hover:bg-teal-700'} text-white px-3 py-1 rounded text-xs font-semibold">
                                    ${requierePlan ? 'Ahora crea el plan de pago' : 'Crear Plan'}
                                </button>`;
                            } else {
                                accionPlan = `<span class="px-2 py-1 rounded text-xs font-semibold border ${colorPlan}">${estadoPlan}</span>`;
                            }

                            let botonPdf = '';
                            if (ROLE === "ADMINISTRADOR" && matricula.planId) {
                                botonPdf = `<button onclick="generarPDF(${matricula.planId})"
                                    class="bg-red-500 text-white px-3 py-1 rounded text-xs font-semibold hover:bg-red-600">
                                    PDF
                                </button>`;
                            }

                            let botonVerCuotas = '';
                            if (hasPlan && planRows.length > 0) {
                                botonVerCuotas = `<button type="button" id="toggleCuotas_${matriculaSafeId}" onclick="toggleMatriculaCuotas('${matriculaSafeId}')"
                                    class="bg-gray-700 text-white px-3 py-1 rounded text-xs font-semibold hover:bg-gray-800">
                                    Ver cuotas
                                </button>`;
                            }

                            return `
                            <div class="border rounded-lg bg-gray-50 p-4">
                                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                                    <div class="space-y-1 text-left">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-gray-800">Matrícula #${matricula.id_matricula}</span>
                                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-semibold">${matricula.curso}</span>
                                            <span class="bg-purple-100 text-purple-800 px-2 py-1 rounded text-xs font-semibold">${matricula.grupo}</span>
                                        </div>
                                        <p class="text-sm text-gray-600">
                                            Pendiente de matrícula: S/ ${pendienteMatricula.toFixed(2)}
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            Fecha de inicio: ${fechaInicioMatricula}
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            Monto total del curso: S/ ${matriculaRows.reduce((sum, row) => sum + parseFloat(row.monto_cuota || 0), 0).toFixed(2)}
                                        </p>
                                        ${requierePlan ? `<p class="mt-2 inline-flex items-center rounded bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800">Ahora crea el plan de pago</p>` : ''}
                                    </div>

                                    <div class="flex items-center gap-2 flex-wrap justify-end">
                                        ${accionPlan}
                                        ${botonPdf}
                                        ${botonVerCuotas}
                                    </div>
                                </div>

                                ${hasPlan && planRows.length > 0 ? `
                                <div id="cuotas_${matriculaSafeId}" class="hidden mt-3 border-t pt-3">
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full text-sm border">
                                            <thead class="bg-gray-100">
                                                <tr>
                                                    <th class="p-2 border text-left">Cuota</th>
                                                    <th class="p-2 border text-right">Monto</th>
                                                    <th class="p-2 border text-right">Pagado</th>
                                                    <th class="p-2 border text-center">Vencimiento</th>
                                                    <th class="p-2 border text-center">Estado</th>
                                                    <th class="p-2 border text-center">Acción</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            ${planRows.map((cuota) => {
                                                let color = "bg-yellow-100 text-yellow-800 border-yellow-300";
                                                if(cuota.estado === "Pagada")   color = "bg-green-100 text-green-800 border-green-300";
                                                if(cuota.estado === "Atrasada") color = "bg-red-100 text-red-800 border-red-300";
                                                if(cuota.estado === "Parcial")  color = "bg-orange-100 text-orange-800 border-orange-300";

                                                let btnAccion = "";
                                                if (ROLE === "SECRETARIO") {
                                                    btnAccion = `<span class="text-gray-400 text-xs">Solo lectura</span>`;
                                                } else if (cuota.estado === "Pagada") {
                                                    btnAccion = `<span class="text-green-600 text-xs font-semibold">✓ Pagado</span>`;
                                                } else {
                                                    btnAccion = `<button onclick="abrirModalCuota(${cuota.idx})"
                                                        class="bg-blue-500 text-white px-3 py-1 rounded text-xs font-semibold hover:bg-blue-700">
                                                        Pagar
                                                    </button>`;
                                                }

                                                return `
                                                <tr class="border-t">
                                                    <td class="p-2 border">Cuota ${cuota.numero_cuota}</td>
                                                    <td class="p-2 border text-right font-semibold text-gray-900">S/ ${parseFloat(cuota.monto_cuota || 0).toFixed(2)}</td>
                                                    <td class="p-2 border text-right text-gray-700">S/ ${parseFloat(cuota.monto_pagado || 0).toFixed(2)}</td>
                                                    <td class="p-2 border text-center text-sm text-gray-700">${cuota.fecha_vencimiento ? new Date(cuota.fecha_vencimiento).toLocaleDateString('es-ES') : 'N/A'}</td>
                                                    <td class="p-2 border text-center">
                                                        <span class="px-2 py-1 rounded text-xs font-medium border ${color}">${cuota.estado}</span>
                                                    </td>
                                                    <td class="p-2 border text-center">${btnAccion}</td>
                                                </tr>
                                                `;
                                            }).join('')}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                ` : `<p class="mt-3 text-xs text-gray-500">Este curso aún no tiene cuotas generadas.</p>`}
                            </div>
                            `;
                        }).join('')}
                    </div>
                </div>
            </td>
        </tr>
        `;

        alumnoIndex++;
    });

    enfocarAlumnoDesdeQuery();
    calcularTotales();
}

function enfocarAlumnoDesdeQuery(){
    const params = new URLSearchParams(window.location.search);
    const alumnoId = params.get('focus_alumno');

    if(!alumnoId){
        return;
    }

    const filaAlumno = document.querySelector(`[data-alumno-id="${alumnoId}"]`);
    if(!filaAlumno){
        return;
    }

    const safeId = filaAlumno.dataset.safeId;
    if(!safeId){
        return;
    }

    const panel = document.getElementById('detalleAlumno_' + safeId);
    const icon = document.getElementById('expandIcon_' + safeId);

    if(panel && panel.classList.contains('hidden')){
        panel.classList.remove('hidden');
    }

    if(icon){
        icon.innerText = '▶';
    }

    if(panel){
        panel.scrollIntoView({behavior: 'smooth', block: 'center'});
    }
}

// =========================
// TOGGLE EXPANDIR
// =========================

function toggleMatriculaDetalle(safeId){
    const rows = document.querySelectorAll('.matricula-row-' + safeId);

    rows.forEach(row => {
        row.style.display = row.style.display === "none" ? "table-row" : "none";
    });
}

function toggleAlumnoDetalle(safeId){
    const panel = document.getElementById('detalleAlumno_' + safeId);
    const icon = document.getElementById('expandIcon_' + safeId);

    if(!panel){ return; }

    const isHidden = panel.classList.toggle('hidden');

    if(icon){
        icon.innerText = isHidden ? '▼' : '▶';
    }
}

function toggleMatriculaCuotas(matriculaSafeId){
    const panel = document.getElementById('cuotas_' + matriculaSafeId);
    const button = document.getElementById('toggleCuotas_' + matriculaSafeId);

    if(!panel || !button){ return; }

    const isHidden = panel.classList.toggle('hidden');
    button.innerText = isHidden ? 'Ver cuotas' : 'Ocultar cuotas';
}

function destacarAlumno(alumnoId, timeoutMs = 8000){
    highlightedAlumnoId = String(alumnoId);

    clearTimeout(highlightTimer);
    highlightTimer = setTimeout(() => {
        highlightedAlumnoId = null;
        renderMatriculas();
        renderCuotas();
    }, timeoutMs);

    renderMatriculas();
    renderCuotas();
}

// =========================
// BUSCADOR
// =========================

function filtrarCuotas(){ renderCuotas(); }

// =========================
// ABRIR MODAL MATRÍCULA
// =========================

function abrirModalMatricula(i){
    tipoSeleccionado = "matricula";
    seleccionado     = i;
    montoTotalActual = parseFloat(matriculas[i].monto_matricula);

    const saldoPendiente = montoTotalActual - parseFloat(matriculas[i].monto_pagado || 0);

    document.getElementById("modalAlumno").innerText = matriculas[i].alumno;
    document.getElementById("modalCuota").innerText  = "Matrícula";
    document.getElementById("modalMonto").innerText  = "S/ " + montoTotalActual.toFixed(2);

    const saldoWrap = document.getElementById("modalSaldoWrap");
    if(saldoPendiente < montoTotalActual){
        document.getElementById("modalSaldo").innerText = "S/ " + saldoPendiente.toFixed(2);
        saldoWrap.classList.remove("hidden");
    } else {
        saldoWrap.classList.add("hidden");
    }

    const fechaInicioInput = document.getElementById("fechaInicio");
    const fechaInicioWrap  = document.getElementById("fechaInicioWrap");
    fechaInicioInput.value = matriculas[i].fecha_inicio || new Date().toISOString().split("T")[0];
    fechaInicioWrap.classList.remove("hidden");

    document.getElementById("montoPagar").value = "";
    document.getElementById("fechaPago").value  = new Date().toISOString().split("T")[0];
    document.getElementById("modal").classList.remove("hidden");
    document.getElementById("modal").classList.add("flex");
}

// =========================
// ABRIR MODAL CUOTA
// =========================

function abrirModalCuota(i){
    tipoSeleccionado = "cuota";
    seleccionado     = i;
    montoTotalActual = parseFloat(cuotas[i].monto_cuota);

    const montoPagado    = parseFloat(cuotas[i].monto_pagado || 0);
    const saldoPendiente = montoTotalActual - montoPagado;

    document.getElementById("modalAlumno").innerText = cuotas[i].alumno;
    document.getElementById("modalCuota").innerText  = "Cuota " + cuotas[i].numero_cuota;
    document.getElementById("modalMonto").innerText  = "S/ " + montoTotalActual.toFixed(2);

    const saldoWrap = document.getElementById("modalSaldoWrap");
    if(montoPagado > 0){
        document.getElementById("modalSaldo").innerText = "S/ " + saldoPendiente.toFixed(2);
        saldoWrap.classList.remove("hidden");
    } else {
        saldoWrap.classList.add("hidden");
    }

    document.getElementById("fechaInicioWrap").classList.add("hidden");
    document.getElementById("montoPagar").value = "";
    document.getElementById("fechaPago").value  = new Date().toISOString().split("T")[0];
    document.getElementById("modal").classList.remove("hidden");
    document.getElementById("modal").classList.add("flex");
}

// Botón "Total" rellena el saldo pendiente
function pagarTotal(){
    if(tipoSeleccionado === "matricula"){
        const saldo = montoTotalActual - parseFloat(matriculas[seleccionado].monto_pagado || 0);
        document.getElementById("montoPagar").value = saldo.toFixed(2);
    } else {
        const saldo = parseFloat(cuotas[seleccionado].monto_cuota) - parseFloat(cuotas[seleccionado].monto_pagado || 0);
        document.getElementById("montoPagar").value = saldo.toFixed(2);
    }
}

// =========================
// CONFIRMAR PAGO
// =========================

function confirmarPago(){
    let fecha      = document.getElementById("fechaPago").value;
    let metodo     = document.getElementById("metodoPago").value;
    let montoPagar = document.getElementById("montoPagar").value;

    if(!fecha){ alert("Seleccione una fecha"); return; }

    let id;
    if(tipoSeleccionado === "matricula"){
        id = matriculas[seleccionado].id_matricula;
    } else {
        id = cuotas[seleccionado].id_cuota;
    }

    let body =
        "id_cuota="      + id +
        "&numero_cuota=" + (tipoSeleccionado === "matricula" ? 0 : cuotas[seleccionado].numero_cuota) +
        "&fecha_pago="   + fecha +
        "&metodo_pago="  + encodeURIComponent(metodo);

    if(tipoSeleccionado === "matricula"){
        const fechaInicio = document.getElementById("fechaInicio").value;
        if(fechaInicio){
            body += "&fecha_inicio=" + encodeURIComponent(fechaInicio);
        }
    }

    if(montoPagar && parseFloat(montoPagar) > 0){
        body += "&monto_pagar=" + parseFloat(montoPagar);
    }

    fetch("../process/registrar_pago.php", {
        method:  "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body:    body
    })
    .then(res => res.json())
    .then(res => {
        if(res.status === "success"){
            cerrarModal();
            fetchMatriculas();
            fetchCuotas();

            if(tipoSeleccionado === "matricula"){
                const alumnoId = matriculas[seleccionado] && matriculas[seleccionado].id_alumno ? matriculas[seleccionado].id_alumno : null;

                if(res.estado === "Pagada" && alumnoId){
                    destacarAlumno(alumnoId, 10000);
                }

                if(res.estado === "Pagada"){
                    if(confirm("Matrícula pagada correctamente.\nAhora crea el plan de pago.\n\n¿Deseas generar el voucher de pago?")){
                        generarVoucher(id, 'matricula');
                    }
                }
            } else if(tipoSeleccionado === "cuota"){
                if(res.estado === "Pagada"){
                    if(confirm("Cuota pagada completamente.\n\n¿Deseas generar el voucher de pago?")){
                        generarVoucher(id, 'cuota');
                    }
                } else if(res.estado === "Parcial"){
                    if(confirm("Pago parcial registrado.\nSaldo pendiente: S/ " + parseFloat(res.restante).toFixed(2) + "\n\n¿Deseas generar el voucher de pago?")){
                        generarVoucher(id, 'cuota');
                    }
                }
            } else {
                alert("Pago registrado correctamente.");
            }
        } else {
            alert("Error: " + res.message);
        }
    });
}

function generarVoucher(id, tipo = 'matricula'){
    if(tipo === 'cuota'){
        window.open("../process/voucher_cuota.php?id=" + id, "_blank");
    } else {
        window.open("../process/voucher_pago.php?id=" + id, "_blank");
    }
}

function cerrarModal(){
    let modal = document.getElementById("modal");
    document.getElementById("fechaInicioWrap").classList.add("hidden");
    modal.classList.add("hidden");
    modal.classList.remove("flex");
}

// =========================
// TOTALES
// =========================

function calcularTotales(){
    const hoy = new Date();
    hoy.setHours(0, 0, 0, 0);

    let pagado = 0;
    let pendiente = 0;
    let atrasado = 0;

    const items = [...matriculas, ...cuotas];

    items.forEach(item => {
        const montoBase = Number(item.monto_cuota ?? item.monto_matricula ?? 0);
        const montoPagado = Number(item.monto_pagado ?? 0);
        const restante = Math.max(montoBase - montoPagado, 0);

        pagado += montoPagado;

        if(restante <= 0){
            return;
        }

        const fechaVencimiento = item.fecha_vencimiento ? new Date(item.fecha_vencimiento + 'T00:00:00') : null;
        if(fechaVencimiento && fechaVencimiento < hoy){
            atrasado += restante;
        } else {
            pendiente += restante;
        }
    });

    document.getElementById("totalPagadas").innerText   = "S/ " + pagado.toFixed(2);
    document.getElementById("totalPendiente").innerText = "S/ " + pendiente.toFixed(2);
    document.getElementById("totalAtrasadas").innerText = "S/ " + atrasado.toFixed(2);
}

// ===================================
// MODAL PLAN
// ===================================

function abrirPlanGeneral(id_matricula){
    fetch("../process/get_plan_pago.php?id_matricula=" + id_matricula)
    .then(res => res.json())
    .then(res => {
        if(res.status !== "success"){ alert(res.message); return; }
        if(res.tiene_plan){ alert("Este alumno ya tiene un plan de pago creado."); return; }

        planMatriculaActual = res.matricula;
        promosDisponibles   = res.promos_disponibles || [];

        document.getElementById("planAlumnoNombre").innerText = res.matricula.alumno;
        document.getElementById("planCurso").innerText        = res.matricula.nombre_curso;
        document.getElementById("planGrupo").innerText        = res.matricula.nombre_grupo;
        document.getElementById("planTipoCiclo").innerText    = res.matricula.tipo_ciclo || "No definido";

        const badge = document.getElementById("promoAsignadaBadge");
        if(res.promo_asignada){
            document.getElementById("promoAsignadaNombre").innerText = res.promo_asignada.nombre_promocion;
            badge.classList.remove("hidden");
        } else {
            badge.classList.add("hidden");
        }

        const selectPromo = document.getElementById("selectPromo");
        selectPromo.innerHTML = '<option value="">— Sin promoción —</option>';
        promosDisponibles.forEach(p => {
            const opt        = document.createElement("option");
            opt.value        = p.id_promocion;
            opt.textContent  = p.nombre_promocion;
            opt.dataset.desc = p.descripcion || "";
            if(res.promo_asignada && res.promo_asignada.id_promocion == p.id_promocion){
                opt.selected = true;
            }
            selectPromo.appendChild(opt);
        });

        const cicloAlumno = res.matricula.tipo_ciclo || "Normal";
        const selectCiclo = document.getElementById("planCicloSelect");
        for(let opt of selectCiclo.options){
            if(opt.value === cicloAlumno){ opt.selected = true; break; }
        }

        document.getElementById("planFechaInicio").value    = res.matricula.fecha_inicio || new Date().toISOString().split("T")[0];
        document.getElementById("planTipoDescuento").value  = "Ninguno";
        document.getElementById("planValorDescuento").value = "";

        recalcularPlan();

        document.getElementById("modalPlan").classList.remove("hidden");
        document.getElementById("modalPlan").classList.add("flex");
    });
}

function cerrarModalPlan(){
    document.getElementById("modalPlan").classList.add("hidden");
    document.getElementById("modalPlan").classList.remove("flex");
    planMatriculaActual = null;
}

const TARIFARIO = {
    Normal:          { monto: 150, cuotas: 4 },
    Acelerado:       { monto: 250, cuotas: 2 },
    Especializacion: { monto: 300, cuotas: 1 }
};

const TARIFARIO_PROMO = {
    Normal:    100,
    Acelerado: 200
};

function recalcularPlan(){
    const ciclo     = document.getElementById("planCicloSelect").value;
    const tarifario = TARIFARIO[ciclo] || TARIFARIO["Normal"];
    const idPromo   = document.getElementById("selectPromo").value;

    let montoBase = tarifario.monto;
    if(idPromo && TARIFARIO_PROMO[ciclo]) montoBase = TARIFARIO_PROMO[ciclo];

    document.getElementById("planMontoBase").value  = montoBase;
    document.getElementById("planCantCuotas").value = tarifario.cuotas;
    recalcularDescuento();
}

function aplicarPromo(){
    const select = document.getElementById("selectPromo");
    const opt    = select.options[select.selectedIndex];
    const desc   = opt ? opt.dataset.desc : "";
    const pDesc  = document.getElementById("promoDescripcion");
    if(desc){ pDesc.innerText = desc; pDesc.classList.remove("hidden"); }
    else     { pDesc.classList.add("hidden"); }
    recalcularPlan();
}

function recalcularDescuento(){
    const montoBase  = parseFloat(document.getElementById("planMontoBase").value)      || 0;
    const cantCuotas = parseInt(document.getElementById("planCantCuotas").value)       || 1;
    const tipoDesc   = document.getElementById("planTipoDescuento").value;
    const valorDesc  = parseFloat(document.getElementById("planValorDescuento").value) || 0;

    let montoFinal = montoBase;
    let textoDesc  = "";

    if(tipoDesc === "Porcentaje"){ montoFinal = montoBase - (montoBase * valorDesc / 100); textoDesc = `- ${valorDesc}%`; }
    if(tipoDesc === "Monto fijo"){ montoFinal = montoBase - valorDesc; textoDesc = `- S/ ${valorDesc}`; }
    if(tipoDesc === "Beca")      { montoFinal = 0; textoDesc = "Beca 100%"; }
    if(montoFinal < 0) montoFinal = 0;

    document.getElementById("resumenBase").innerText  = "S/ " + montoBase.toFixed(2);
    document.getElementById("resumenTotal").innerText = "S/ " + (montoFinal * cantCuotas).toFixed(2);

    const spanDesc = document.getElementById("resumenDescuentoTexto");
    if(textoDesc){ spanDesc.innerText = textoDesc; spanDesc.classList.remove("hidden"); }
    else          { spanDesc.classList.add("hidden"); }

    generarFilasCuotas();
}

function generarFilasCuotas(){
    const montoBase   = parseFloat(document.getElementById("planMontoBase").value)      || 0;
    const cantCuotas  = parseInt(document.getElementById("planCantCuotas").value)       || 1;
    const tipoDesc    = document.getElementById("planTipoDescuento").value;
    const valorDesc   = parseFloat(document.getElementById("planValorDescuento").value) || 0;
    const fechaInicio = document.getElementById("planFechaInicio").value;

    let montoCuota = montoBase;
    if(tipoDesc === "Porcentaje")  montoCuota = montoBase - (montoBase * valorDesc / 100);
    if(tipoDesc === "Monto fijo")  montoCuota = montoBase - valorDesc;
    if(tipoDesc === "Beca")        montoCuota = 0;
    if(montoCuota < 0) montoCuota = 0;

    const tbody = document.getElementById("filassCuotas");
    tbody.innerHTML = "";

    for(let i = 1; i <= cantCuotas; i++){
        let fechaVenc = "";
        if(fechaInicio){
            const d = new Date(fechaInicio);
            d.setMonth(d.getMonth() + i);
            fechaVenc = d.toISOString().split("T")[0];
        }
        tbody.innerHTML += `
        <tr>
            <td class="p-2 border text-center">${i}</td>
            <td class="p-2 border">
                <input type="number" min="0" step="0.01"
                    id="cuota_monto_${i}" value="${montoCuota.toFixed(2)}"
                    class="w-full border px-2 py-1 rounded text-sm">
            </td>
            <td class="p-2 border">
                <input type="date" id="cuota_fecha_${i}" value="${fechaVenc}"
                    class="w-full border px-2 py-1 rounded text-sm">
            </td>
        </tr>
        `;
    }
}

function confirmarPlan(){
    if(!planMatriculaActual){ alert("Error: no hay matrícula seleccionada"); return; }

    const cantCuotas  = parseInt(document.getElementById("planCantCuotas").value)       || 0;
    const montoBase   = parseFloat(document.getElementById("planMontoBase").value)      || 0;
    const fechaInicio = document.getElementById("planFechaInicio").value;
    const tipoDesc    = document.getElementById("planTipoDescuento").value;
    const valorDesc   = parseFloat(document.getElementById("planValorDescuento").value) || 0;
    const idPromo     = document.getElementById("selectPromo").value;

    if(!fechaInicio){ alert("Selecciona una fecha de inicio"); return; }
    if(cantCuotas < 1){ alert("La cantidad de cuotas debe ser al menos 1"); return; }

    let cuotasData = [];
    for(let i = 1; i <= cantCuotas; i++){
        const monto = parseFloat(document.getElementById("cuota_monto_" + i).value);
        const fecha = document.getElementById("cuota_fecha_" + i).value;
        if(!monto || monto <= 0){ alert("El monto de la cuota " + i + " es inválido"); return; }
        if(!fecha){ alert("Falta la fecha de vencimiento de la cuota " + i); return; }
        cuotasData.push({ monto_cuota: monto, fecha_vencimiento: fecha });
    }

    let montoCuota = montoBase;
    if(tipoDesc === "Porcentaje")  montoCuota = montoBase - (montoBase * valorDesc / 100);
    if(tipoDesc === "Monto fijo")  montoCuota = montoBase - valorDesc;
    if(tipoDesc === "Beca")        montoCuota = 0;

    let porcDesc = 0;
    if(tipoDesc === "Porcentaje") porcDesc = valorDesc;
    if(tipoDesc === "Beca")       porcDesc = 100;

    const body =
        "id_matricula="          + planMatriculaActual.id_matricula +
        "&monto_base="           + montoBase +
        "&tipo_descuento="       + encodeURIComponent(tipoDesc) +
        "&porcentaje_descuento=" + porcDesc +
        "&monto_final="          + (montoCuota * cantCuotas) +
        "&cantidad_cuotas="      + cantCuotas +
        "&es_becado="            + (tipoDesc === "Beca" ? 1 : 0) +
        "&fecha_inicio="         + fechaInicio +
        "&id_promocion="         + idPromo +
        "&cuotas="               + encodeURIComponent(JSON.stringify(cuotasData));

    fetch("../process/crear_plan_pago.php", {
        method:  "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body:    body
    })
    .then(res => res.json())
    .then(res => {
        if(res.status === "success"){
            cerrarModalPlan();
            fetchCuotas();
            alert("Plan de pago creado correctamente.");
            // Abrir PDF del plan con versión fresca
            const cacheBust = Date.now();
            window.open("../process/plan_pago_pdf.php?id_plan=" + res.id_plan + "&cache_bust=" + cacheBust, "_blank");
        } else {
            alert("Error: " + res.message);
        }
    });
}

document.addEventListener("DOMContentLoaded", () => {
    fetchMatriculas();
    fetchCuotas();
});

</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
?>

