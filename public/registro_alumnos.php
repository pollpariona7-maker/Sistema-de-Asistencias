<?php
require_once __DIR__ . '/../config/auth.php';


$ROLE = strtoupper($_SESSION['rol'] ?? '');

checkRole([
    'ADMINISTRADOR',
    'SECRETARIO',
    'ASISTENTE'
]);

$config = require __DIR__ . '/../config/config.php';
$base = rtrim($config['base_url'], '/');

$pdo = require __DIR__ . '/../config/db.php';

// =========================
// OBTENER CURSOS
// =========================
$stmt = $pdo->query("SELECT * FROM cursos ORDER BY nombre_curso ASC");
$cursos = $stmt->fetchAll();

// =========================
// OBTENER ALUMNOS Y SUS MATRÍCULAS
// =========================
$stmt = $pdo->query("
SELECT
    a.*,
    CASE WHEN a.fecha_baja IS NULL THEN 'Activo' ELSE 'Baja' END AS estado,
    m.id_matricula,
    m.tipo_ciclo,
    DATE_FORMAT(m.fecha_matricula, '%d/%m/%Y') AS fecha_matricula,
    DATE_FORMAT(m.fecha_inicio, '%d/%m/%Y') AS fecha_inicio,
    g.id_curso,
    g.nombre_grupo,
    c.nombre_curso
FROM alumnos a
LEFT JOIN matriculas m ON m.id_alumno = a.id_alumno
LEFT JOIN grupos g ON g.id_grupo = m.id_grupo
LEFT JOIN cursos c ON c.id_curso = g.id_curso
ORDER BY a.id_alumno DESC, m.id_matricula ASC
");

$rawAlumnos = $stmt->fetchAll();

$alumnos = [];

foreach ($rawAlumnos as $row) {
    $idAlumno = $row['id_alumno'];

    if (!isset($alumnos[$idAlumno])) {
        $alumnos[$idAlumno] = $row;
        $alumnos[$idAlumno]['matriculas'] = [];
        $alumnos[$idAlumno]['curso_list'] = [];
        $alumnos[$idAlumno]['grupo_list'] = [];
        $alumnos[$idAlumno]['matricula_fecha_list'] = [];
        $alumnos[$idAlumno]['inicio_fecha_list'] = [];
        $alumnos[$idAlumno]['ciclo_list'] = [];
    }

    if ($row['id_matricula']) {
        $alumnos[$idAlumno]['matriculas'][] = [
            'id_matricula'    => $row['id_matricula'],
            'id_curso'        => $row['id_curso'],
            'nombre_curso'    => $row['nombre_curso'],
            'nombre_grupo'    => $row['nombre_grupo'],
            'tipo_ciclo'      => $row['tipo_ciclo'],
            'fecha_matricula' => $row['fecha_matricula'],
            'fecha_inicio'    => $row['fecha_inicio'],
        ];

        if ($row['nombre_curso']) {
            $alumnos[$idAlumno]['curso_list'][] = $row['nombre_curso'];
        }

        if ($row['nombre_grupo']) {
            $alumnos[$idAlumno]['grupo_list'][] = $row['nombre_grupo'];
        }

        if ($row['fecha_matricula']) {
            $alumnos[$idAlumno]['matricula_fecha_list'][] = $row['fecha_matricula'];
        }

        if ($row['fecha_inicio']) {
            $alumnos[$idAlumno]['inicio_fecha_list'][] = $row['fecha_inicio'];
        }

        if ($row['tipo_ciclo']) {
            $alumnos[$idAlumno]['ciclo_list'][] = $row['tipo_ciclo'];
        }
    }
}

foreach ($alumnos as &$alumno) {
    $alumno['nombre_curso'] = implode(', ', array_unique($alumno['curso_list']));
    $alumno['nombre_grupo'] = implode(', ', array_unique($alumno['grupo_list']));
    $alumno['fecha_matricula'] = implode(', ', array_unique($alumno['matricula_fecha_list']));
    $alumno['fecha_inicio'] = implode(', ', array_unique($alumno['inicio_fecha_list']));
    $alumno['tipo_ciclo'] = implode(', ', array_unique($alumno['ciclo_list']));

    unset(
        $alumno['curso_list'],
        $alumno['grupo_list'],
        $alumno['matricula_fecha_list'],
        $alumno['inicio_fecha_list'],
        $alumno['ciclo_list']
    );
}

unset($alumno);

$alumnos = array_values($alumnos);


$title  = "Registro de Alumno";
$active = "registro";

ob_start();
?>

<?php
    $idAlumnoContinuar = isset($_GET['id_alumno']) ? (int)$_GET['id_alumno'] : null;
?>

<!-- MENSAJES -->
<?php if(isset($_GET['success'])): ?>
<div id="alerta" class="fixed top-5 right-5 bg-green-500 text-white px-5 py-3 rounded shadow-lg z-50">
    ✓ <?= htmlspecialchars($_GET['success']) ?>
</div>
<?php endif; ?>

<?php if(isset($_GET['error'])): ?>
<div id="alerta" class="fixed top-5 right-5 bg-red-500 text-white px-5 py-3 rounded shadow-lg z-50">
    ✗ <?= htmlspecialchars($_GET['error']) ?>
</div>
<?php endif; ?>

<h2 class="text-3xl font-bold text-gray-800 mb-6">
    Gestión de Alumnos
</h2>

<?php if($idAlumnoContinuar): ?>
<div class="mb-6 rounded-xl border border-teal-200 bg-teal-50 p-4 flex items-center justify-between gap-4">
    <div>
        <p class="text-sm font-semibold text-teal-800">Registro completado</p>
        <p class="text-sm text-teal-700">Puedes continuar con la gestión de cuotas del alumno recién registrado.</p>
    </div>
    <a href="control_cuotas.php?focus_alumno=<?= $idAlumnoContinuar ?>"
       class="inline-flex items-center justify-center rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">
        Continuar a cuotas
    </a>
</div>
<?php endif; ?>

<!-- ========================= -->
<!-- TABS -->
<!-- ========================= -->
<div class="flex border-b mb-6">

<?php if(in_array($ROLE, ['ADMINISTRADOR','SECRETARIO'])): ?>

    <button id="tab-registro"
        class="tab-btn px-4 py-2 font-semibold bg-teal-600 text-white"
        onclick="mostrarTab('registro')">
        Registrar Alumno
    </button>

<?php endif; ?>

    <button id="tab-info"
        class="tab-btn px-4 py-2 font-semibold text-gray-600 hover:bg-gray-100"
        onclick="mostrarTab('info')">
        Información de Alumnos
    </button>

</div>


<!-- ========================= -->
<!-- TAB REGISTRO -->
<!-- ========================= -->
<?php if(in_array($ROLE, ['ADMINISTRADOR','SECRETARIO'])): ?>

<div id="contenido-registro" class="tab-content">

<div class="mb-6">
    <button type="button"
            onclick="mostrarPanelMatricularExistente()"
            class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded shadow">
        Matricular alumno existente en otro curso
    </button>

    <div id="panelMatricularExistente" class="hidden mt-4 bg-white rounded-2xl shadow-md border border-gray-200 p-6">
        <div class="grid md:grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block font-semibold mb-1">Buscar Alumno existente</label>
                <input id="buscarExistente" type="text"
                       placeholder="Nombre o DNI"
                       oninput="buscarAlumnosExistentes(this.value)"
                       class="w-full border rounded-lg px-3 py-2">
            </div>

            <div>
                <label class="block font-semibold mb-1">Resultados</label>
                <div id="resultadosAlumnosExistentes"
                     class="max-h-40 overflow-auto border border-gray-200 rounded p-2 bg-gray-50 text-sm text-gray-700">
                    Ingresa DNI o nombre para buscar.
                </div>
            </div>
        </div>

        <form id="formMatricularExistente"
              action="../process/process_alumno.php"
              method="POST"
              class="space-y-6 hidden">

            <input type="hidden" name="id_alumno_existente" id="id_alumno_existente">

            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                <p class="font-semibold text-gray-800">Alumno seleccionado:</p>
                <p id="alumnoExistenteNombre" class="text-sm text-gray-700"></p>
                <p id="alumnoExistenteDni" class="text-sm text-gray-700"></p>
            </div>

            <div class="grid md:grid-cols-3 gap-5">
                <div>
                    <label class="block font-semibold mb-1">Tipo de Ciclo</label>
                    <select name="tipo_ciclo" class="w-full border rounded-lg px-3 py-2">
                        <option value="">Mantener ciclo actual</option>
                        <option value="Normal">Normal (4 meses)</option>
                        <option value="Acelerado">Acelerado (2 meses)</option>
                        <option value="Especialización">Especialización (1 semana / 1 mes)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold mb-1">Curso *</label>
                    <select id="curso_existente" name="id_curso" required onchange="cargarGrupos(this.value, 'grupo_existente', 'horario_existente')"
                            class="w-full border rounded-lg px-3 py-2">
                        <option value="">-- Seleccione Curso --</option>
                        <?php foreach($cursos as $c): ?>
                            <option value="<?= $c['id_curso'] ?>"><?= htmlspecialchars($c['nombre_curso']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold mb-1">Grupo *</label>
                    <select id="grupo_existente" name="id_grupo" required onchange="cargarHorario(this.value, 'horario_existente')"
                            class="w-full border rounded-lg px-3 py-2">
                        <option value="">-- Primero seleccione curso --</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold mb-1">Horario</label>
                    <input id="horario_existente" readonly class="w-full border rounded-lg px-3 py-2 bg-gray-100">
                </div>

                <div>
                    <label class="block font-semibold mb-1">Fecha de Matrícula</label>
                    <input name="fecha_matricula" type="date" class="w-full border rounded-lg px-3 py-2">
                </div>

                <div>
                    <label class="block font-semibold mb-1">Fecha de Inicio</label>
                    <input name="fecha_inicio" type="date" class="w-full border rounded-lg px-3 py-2">
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <button type="button"
                        onclick="cancelarMatricularExistente()"
                        class="px-4 py-2 border rounded">Cancelar</button>
                <button type="submit" class="px-5 py-2 bg-teal-600 text-white rounded">Guardar matrícula</button>
            </div>
        </form>
    </div>
</div>

<form action="../process/process_alumno.php" method="POST" class="space-y-8" id="formAlumno">

<!-- ===================================================== -->
<!-- 1. DATOS DEL ALUMNO -->
<!-- ===================================================== -->
<section class="bg-white rounded-2xl shadow-md p-8 border border-gray-100">

    <h3 class="text-xl font-semibold mb-6 text-gray-800 flex items-center gap-2">
        <i class="fas fa-user-graduate text-teal-600"></i>
        Datos del Alumno
    </h3>

    <div class="grid md:grid-cols-3 gap-5">

        <div class="md:col-span-2">
            <label class="block font-semibold mb-1">Nombre Completo *</label>
            <input name="nombre" required placeholder="Ej: Juan Pérez Gómez" class="w-full border rounded-lg px-3 py-2">
        </div>

        <div>
            <label class="block font-semibold mb-1">DNI *</label>
            <input name="dni" type="text" maxlength="8" pattern="[0-9]{8}" required
                placeholder="Ej: 12345678"
                class="w-full border rounded-lg px-3 py-2"
                oninput="this.value = this.value.replace(/[^0-9]/g, '')">
        </div>

        <div>
            <label class="block font-semibold mb-1">Edad</label>
            <input name="edad" type="number" min="1" max="100"
                placeholder="Ej: 15"
                class="w-full border rounded-lg px-3 py-2">
        </div>

        <div>
            <label class="block font-semibold mb-1">Correo Electrónico</label>
            <input name="email" type="email"
                placeholder="Ej: alumno@gmail.com"
                class="w-full border rounded-lg px-3 py-2">
        </div>

        <div class="md:col-span-2">
            <label class="block font-semibold mb-1">Dirección</label>
            <input name="direccion"
                placeholder="Ej: Av. Perú 123 - Comas"
                class="w-full border rounded-lg px-3 py-2">
        </div>

        <div>
            <label class="block font-semibold mb-1">Teléfono del Alumno</label>
            <input name="telefono" maxlength="9"
                placeholder="Ej: 987654321"
                class="w-full border rounded-lg px-3 py-2"
                oninput="this.value = this.value.replace(/[^0-9]/g, '')">
        </div>

        <div>
            <label class="block font-semibold mb-1">Teléfono del Padre / Madre</label>
            <input name="telefonopadres" maxlength="9"
                placeholder="Ej: 912345678"
                class="w-full border rounded-lg px-3 py-2"
                oninput="this.value = this.value.replace(/[^0-9]/g, '')">
        </div>

        

        <div>
            <label class="block font-semibold mb-1">Contacto de Pago</label>
            <select name="contacto_pago" class="w-full border rounded-lg px-3 py-2" required>
                <option value="Alumno">Alumno</option>
                <option value="Padre">Padre</option>
                <option value="Apoderado">Apoderado</option>
            </select>
        </div>

        <div>
            <label class="block font-semibold mb-1">Tipo de Ciclo</label>
            <select name="tipo_ciclo" class="w-full border rounded-lg px-3 py-2" required>
                <option value="">Seleccione tipo de ciclo</option>

                <option value="Normal">
                    Normal (4 meses)
                </option>

                <option value="Acelerado">
                    Acelerado (2 meses)
                </option>

                <option value="Especialización">
                    Especialización (1 semana / 1 mes)
                </option>

            </select>
        </div>

        <div>
            <label class="block font-semibold mb-1">Medio de Captación</label>
            <select name="medio_captacion" class="w-full border rounded-lg px-3 py-2">
                <option value="">¿Cómo conoció la academia?</option>
                <option value="Facebook">Facebook</option>
                <option value="Instagram">Instagram</option>
                <option value="TikTok">TikTok</option>
                <option value="Recomendación">Recomendación</option>
                <option value="Otro">Otro</option>
            </select>
        </div>

        <div>
            <label class="block font-semibold mb-1">Notificar en Emergencia</label>
            <select name="notificar_emergencia" class="w-full border rounded-lg px-3 py-2">
                <option value="">Seleccione responsable</option>
                <option value="Padre">Padre</option>
                <option value="Madre">Madre</option>
                <option value="Apoderado">Apoderado</option>
            </select>
        </div>

    </div>

</section>

<!-- ===================================================== -->
<!-- 2. DATOS DEL REPRESENTANTE / APODERADO -->
<!-- ===================================================== -->
<section class="bg-blue-50 rounded-2xl shadow-md p-8 border border-blue-100">

    <h3 class="text-xl font-semibold mb-6 flex items-center gap-2">
        <i class="fas fa-user-shield text-blue-600"></i>
        Datos del Representante / Apoderado
    </h3>

    <div class="grid md:grid-cols-3 gap-5">

        <div>
            <label class="block font-semibold mb-1">Nombre del Apoderado</label>
            <input name="nombre_apoderado"
                placeholder="Ej: María López Torres"
                class="w-full border rounded-lg px-3 py-2">
        </div>

        <div>
            <label class="block font-semibold mb-1">DNI del Apoderado</label>
            <input name="dni_apoderado" maxlength="8"
                placeholder="Ej: 87654321"
                class="w-full border rounded-lg px-3 py-2"
                oninput="this.value = this.value.replace(/[^0-9]/g, '')">
        </div>

        <div>
            <label class="block font-semibold mb-1">Correo del Apoderado</label>
            <input name="correo_apoderado" type="email"
                placeholder="Ej: apoderado@gmail.com"
                class="w-full border rounded-lg px-3 py-2">
        </div>

        <!-- IMPORTANTE: usamos telefonoapoderado existente -->
        <div>
            <label class="block font-semibold mb-1">Teléfono del Apoderado</label>
            <input name="telefonoapoderado" maxlength="9"
                placeholder="Ej: 998877665"
                class="w-full border rounded-lg px-3 py-2"
                oninput="this.value = this.value.replace(/[^0-9]/g, '')">
        </div>

    </div>

</section>

<!-- ===================================================== -->
<!-- 3. ASIGNACIÓN ACADÉMICA -->
<!-- ===================================================== -->
<section class="bg-purple-50 rounded-2xl shadow-md p-8 border border-purple-100">

    <h3 class="text-xl font-semibold mb-6 flex items-center gap-2">
        <i class="fas fa-book text-purple-600"></i>
        Asignación Académica
    </h3>

    <div class="grid md:grid-cols-3 gap-5">

        <div>
            <label>Curso *</label>
            <select id="id_curso" name="id_curso" required onchange="cargarGrupos(this.value)"
                class="w-full border rounded-lg px-3 py-2">

                <option value="">-- Seleccione Curso --</option>
                <?php foreach($cursos as $c): ?>
                    <option value="<?= $c['id_curso'] ?>">
                        <?= htmlspecialchars($c['nombre_curso']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div>
            <label>Grupo *</label>
            <select id="id_grupo" name="id_grupo" required onchange="cargarHorario(this.value, 'horario')"
                class="w-full border rounded-lg px-3 py-2">
                <option value="">-- Primero seleccione curso --</option>
            </select>
        </div>

        <div>
            <label>Horario</label>
            <input id="horario" readonly class="w-full border rounded-lg px-3 py-2 bg-gray-100">
        </div>

        <div>
            <label class="block font-semibold mb-1">Fecha de Matrícula</label>
            <input name="fecha_matricula" type="date" class="w-full border rounded-lg px-3 py-2">
        </div>

        <div>
            <label class="block font-semibold mb-1">Fecha de Inicio</label>
            <input name="fecha_inicio" type="date" class="w-full border rounded-lg px-3 py-2">
        </div>

    </div>

    <p class="text-sm text-gray-500 mt-4">
        Nota: Un alumno puede matricularse en 2 o más cursos. Este formulario registra la primera matrícula.
    </p>

    <div class="mt-4">
        <button type="button" onclick="mostrarSegundaMatricula()"
                id="botonSegundaMatricula"
                class="px-4 py-2 border border-purple-500 text-purple-700 rounded hover:bg-purple-50">
            Añadir otra matrícula al mismo alumno
        </button>
    </div>

    <div id="segundaMatricula" class="hidden mt-5 p-5 bg-purple-50 border border-purple-200 rounded-2xl">
        <h4 class="font-semibold text-purple-700 mb-4">Segunda matrícula (opcional)</h4>

        <div class="grid md:grid-cols-3 gap-5">
            <div>
                <label class="block font-semibold mb-1">Tipo de Ciclo</label>
                <select name="segundo_tipo_ciclo" class="w-full border rounded-lg px-3 py-2">
                    <option value="">Usar ciclo anterior</option>
                    <option value="Normal">Normal (4 meses)</option>
                    <option value="Acelerado">Acelerado (2 meses)</option>
                    <option value="Especialización">Especialización (1 semana / 1 mes)</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold mb-1">Curso</label>
                <select id="segundo_id_curso" name="segundo_id_curso" onchange="cargarGrupos(this.value, 'segundo_id_grupo', 'segundo_horario')"
                        class="w-full border rounded-lg px-3 py-2">
                    <option value="">-- Seleccione Curso --</option>
                    <?php foreach($cursos as $c): ?>
                        <option value="<?= $c['id_curso'] ?>"><?= htmlspecialchars($c['nombre_curso']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-semibold mb-1">Grupo</label>
                <select id="segundo_id_grupo" name="segundo_id_grupo" onchange="cargarHorario(this.value, 'segundo_horario')"
                        class="w-full border rounded-lg px-3 py-2">
                    <option value="">-- Primero seleccione curso --</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold mb-1">Horario</label>
                <input id="segundo_horario" readonly class="w-full border rounded-lg px-3 py-2 bg-gray-100">
            </div>

            <div>
                <label class="block font-semibold mb-1">Fecha de Matrícula</label>
                <input name="segundo_fecha_matricula" type="date" class="w-full border rounded-lg px-3 py-2">
            </div>

            <div>
                <label class="block font-semibold mb-1">Fecha de Inicio</label>
                <input name="segundo_fecha_inicio" type="date" class="w-full border rounded-lg px-3 py-2">
            </div>
        </div>
    </div>

</section>

<div class="flex justify-end gap-3">
    <button type="reset" class="px-4 py-2 border rounded">Cancelar</button>
    <button type="submit" class="px-5 py-2 bg-teal-600 text-white rounded">Guardar</button>
</div>

</form>

</div>

<?php endif; ?>



<!-- ========================= -->
<!-- TAB INFO ACTUALIZADO -->
<!-- ========================= -->
<div id="contenido-info" class="tab-content hidden">

    <!-- HEADER -->
    <div class="flex justify-between items-center mb-4">

        <div>
            <h3 class="text-xl font-semibold">
                Listado de Alumnos
            </h3>
            <p class="text-sm text-gray-200 mt-1">
                Haz clic en una fila para ver cada matrícula con curso, grupo y acciones específicas.
            </p>
        </div>

        <div class="flex gap-2">

            <!-- BOTÓN FILTRO -->
            <button onclick="toggleFiltro()"
                class="bg-gray-600 text-white px-3 py-2 rounded hover:bg-gray-700 flex items-center gap-2">
                <i class="fas fa-filter"></i>
                Filtro
            </button>

            <!-- EXPORT EXCEL -->
            <button onclick="exportarExcel()"
                class="bg-green-600 text-white px-3 py-2 rounded hover:bg-green-700 flex items-center gap-2">
                <i class="fas fa-file-excel"></i>
                Excel
            </button>

            <!-- EXPORT PDF -->
            <button onclick="exportarPDF()"
                class="bg-red-600 text-white px-3 py-2 rounded hover:bg-red-700 flex items-center gap-2">
                <i class="fas fa-file-pdf"></i>
                PDF
            </button>

        </div>

    </div>

    <!-- ========================= -->
    <!-- PANEL FILTRO -->
    <!-- ========================= -->
    <div id="panelFiltro"
         class="hidden absolute right-6 mt-2 bg-white border border-gray-200 rounded-lg shadow-lg p-4 w-80 z-50">

        <h4 class="font-semibold mb-3 text-gray-700">
            Filtros
        </h4>

        <!-- BUSCAR -->
        <input type="text"
               id="buscar"
               placeholder="Nombre o DNI"
               class="w-full border rounded px-3 py-2 mb-2">

        <!-- ESTADO -->
        <select id="filtroEstado"
                class="w-full border rounded px-3 py-2 mb-2">

            <option value="">Todos</option>
            <option value="Activo">Activo</option>
            <option value="Baja">Baja</option>

        </select>

        <!-- CURSO -->
        <select id="filtroCurso"
                onchange="cargarGruposFiltro(this.value)"
                class="w-full border rounded px-3 py-2 mb-2">

            <option value="">Todos</option>

            <?php foreach($cursos as $c): ?>
                <option>
                    <?= htmlspecialchars($c['nombre_curso']) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <!-- GRUPO -->
        <select id="filtroGrupo"
                class="w-full border rounded px-3 py-2 mb-3">

            <option value="">Todos</option>

        </select>

        <!-- BOTONES -->
        <div class="flex gap-2">

            <button onclick="aplicarFiltro()"
                class="bg-teal-600 text-white px-3 py-2 rounded w-full">
                Aplicar
            </button>

            <button onclick="limpiarFiltro()"
                class="bg-gray-400 text-white px-3 py-2 rounded w-full">
                Limpiar
            </button>

        </div>

    </div>

    <!-- ========================= -->
    <!-- TABLA -->
    <!-- ========================= -->
    <div class="overflow-auto max-h-[500px] border border-gray-200 rounded">

        <table class="min-w-[1800px] w-full border border-gray-200">

            <thead class="bg-teal-600 text-white sticky top-0 z-10">
                <tr>
                    <th class="p-3"></th>
                    <th class="p-3">ID</th>
                    <th class="p-3">Nombre</th>
                    <th class="p-3">DNI</th>
                    <th class="p-3">Edad</th>
                    <th class="p-3">Teléfono</th>
                    <th class="p-3">Padres</th>
                    <th class="p-3">Apoderado</th>
                    <th class="p-3">Email</th>
                    <th class="p-3">Dirección</th>
                    <th class="p-3">Nombre Apoderado</th>
                    <th class="p-3">DNI Apoderado</th>
                    <th class="p-3">Correo Apoderado</th>
                    <th class="p-3">Contacto Pago</th>
                    <th class="p-3">Emergencia</th>
                    <th class="p-3">Ciclo</th>
                    <th class="p-3">Captación</th>
                    <th class="p-3">Curso</th>
                    <th class="p-3">Grupo</th>
                    <th class="p-3">Fecha Matrícula</th>
                    <th class="p-3">Fecha Inicio</th>
                    <th class="p-3">Fecha Baja</th>
                    <th class="p-3">Estado</th>
                    <th class="p-3">Acciones</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach($alumnos as $a): ?>
                <tr class="border-t hover:bg-gray-50 alumno-row" data-id-alumno="<?= $a['id_alumno'] ?>" onclick="toggleMatriculas(<?= $a['id_alumno'] ?>)">
                    <td class="p-2 text-center">
                        <button type="button"
                                class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200"
                                onclick="event.stopPropagation(); toggleMatriculas(<?= $a['id_alumno'] ?>)">
                            <span id="toggle-icon-<?= $a['id_alumno'] ?>">+</span>
                        </button>
                    </td>
                    <td class="p-2"><?= $a['id_alumno'] ?></td>
                    <td class="p-2 font-semibold col-nombre">
                        <?= htmlspecialchars($a['nombre']) ?>
                    </td>
                    <td class="p-2 col-dni"><?= $a['dni'] ?></td>
                    <td class="p-2"><?= $a['edad'] ?? '-' ?></td>
                    <td class="p-2"><?= $a['telefono'] ?? '-' ?></td>
                    <td class="p-2"><?= $a['telefonopadres'] ?? '-' ?></td>
                    <td class="p-2"><?= $a['telefonoapoderado'] ?? '-' ?></td>
                    <td class="p-2"><?= $a['email'] ?? '-' ?></td>
                    <td class="p-2"><?= $a['direccion'] ?? '-' ?></td>
                    <td class="p-2"><?= $a['nombre_apoderado'] ?? '-' ?></td>
                    <td class="p-2"><?= $a['dni_apoderado'] ?? '-' ?></td>
                    <td class="p-2"><?= $a['correo_apoderado'] ?? '-' ?></td>

                    <td class="p-2"><?= $a['contacto_pago'] ?></td>
                    <td class="p-2"><?= $a['notificar_emergencia'] ?? '-' ?></td>
                    <td class="p-2"><?= $a['tipo_ciclo'] ?? '-' ?></td>
                    <td class="p-2"><?= $a['medio_captacion'] ?? '-' ?></td>
                    <td class="p-2 col-curso"><?= $a['nombre_curso'] ?? '-' ?></td>
                    <td class="p-2 col-grupo"><?= $a['nombre_grupo'] ?? '-' ?></td>
                    <td class="p-2"><?= $a['fecha_matricula'] ?? '—' ?></td>
                    <td class="p-2"><?= $a['fecha_inicio'] ?? '—' ?></td>

                    <td class="p-2">
                        <?= $a['fecha_baja'] ?? '—' ?>
                    </td>

                    <td class="p-2 col-estado">
                        <?= $a['estado'] ?>
                    </td>

                    <td class="p-2 flex gap-2 items-center">

                        <button
                            onclick="event.stopPropagation(); exportarPDFAlumno(<?= $a['id_alumno'] ?>)"
                            class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded flex items-center gap-2 text-sm">
                            <i class="fas fa-file-pdf"></i>
                            PDF
                        </button>

                        <!-- EDITAR: ADMIN y SECRETARIO -->
                        <?php if(in_array($ROLE, ['ADMINISTRADOR','SECRETARIO'])): ?>

                            <button
                                onclick="event.stopPropagation(); abrirEditarAlumno(<?= $a['id_alumno'] ?>)"
                                class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm">
                                Editar Matrícula
                            </button>

                        <?php endif; ?>


                        <!-- BAJA / REACTIVAR: SOLO ADMINISTRADOR -->
                        <?php if($ROLE === 'ADMINISTRADOR'): ?>

                            <?php if($a['estado'] == 'Activo'): ?>

                                <a href="../process/process_baja_alumno.php?id=<?= $a['id_alumno'] ?>"
                                class="bg-red-500 text-white px-3 py-1 rounded text-sm">
                                Baja
                                </a>

                            <?php else: ?>

                                <a href="../process/process_reactivar_alumno.php?id=<?= $a['id_alumno'] ?>"
                                class="bg-green-500 text-white px-3 py-1 rounded text-sm">
                                    Reactivar
                                </a>

                                <a href="../process/process_eliminar_alumno.php?id=<?= $a['id_alumno'] ?>"
                                onclick="return confirm('⚠️ ¿Estás completamente seguro de eliminar este alumno?\n\nSe eliminarán sus matrículas y esta acción NO se puede deshacer.')"
                                class="bg-black text-white px-3 py-1 rounded text-sm">
                                    Eliminar
                                </a>

                            <?php endif; ?>

                        <?php endif; ?>

                    </td>
                </tr>
                <tr class="matricula-row hidden bg-gray-50" data-parent-id="<?= $a['id_alumno'] ?>">
                    <td colspan="24" class="p-3">
                        <div class="bg-white border border-gray-200 rounded-xl p-4">
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="font-semibold text-gray-700">Matrículas</h4>
                                <span class="text-sm text-gray-500"><?= count($a['matriculas']) ?> registro(s)</span>
                            </div>
                            <?php if(count($a['matriculas']) > 0): ?>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full text-sm">
                                        <thead class="bg-gray-100 text-left text-gray-700">
                                            <tr>
                                                <th class="p-2">Curso</th>
                                                <th class="p-2">Grupo</th>
                                                <th class="p-2">Ciclo</th>
                                                <th class="p-2">Fecha Matrícula</th>
                                                <th class="p-2">Fecha Inicio</th>
                                                <th class="p-2">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($a['matriculas'] as $mat): ?>
                                                <tr class="border-t">
                                                    <td class="p-2"><?= htmlspecialchars($mat['nombre_curso'] ?? '-') ?></td>
                                                    <td class="p-2"><?= htmlspecialchars($mat['nombre_grupo'] ?? '-') ?></td>
                                                    <td class="p-2"><?= htmlspecialchars($mat['tipo_ciclo'] ?? '-') ?></td>
                                                    <td class="p-2"><?= $mat['fecha_matricula'] ?: '—' ?></td>
                                                    <td class="p-2"><?= $mat['fecha_inicio'] ?: '—' ?></td>
                                                    <td class="p-2 flex gap-2 flex-wrap">
                                                        <?php if(in_array($ROLE, ['ADMINISTRADOR','SECRETARIO'])): ?>
                                                            <button type="button"
                                                                    onclick="event.stopPropagation(); abrirEditarAlumno(<?= $a['id_alumno'] ?>)"
                                                                    class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm">
                                                                Editar Matrícula
                                                            </button>
                                                        <?php endif; ?>
                                                        <?php if(in_array($ROLE, ['ADMINISTRADOR','SECRETARIO'])): ?>
                                                            <a href="../process/process_retirar_matricula.php?id_matricula=<?= $mat['id_matricula'] ?>"
                                                               onclick="event.stopPropagation(); return confirm('⚠️ ¿Retirar este curso para <?= htmlspecialchars(addslashes($a['nombre'])) ?>?')"
                                                               class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm">
                                                                Retirar Curso
                                                            </a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-sm text-gray-600">El alumno no tiene matrículas registradas.</p>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>




</div>

</div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>

// Función para cargar grupos según el curso seleccionado
function cargarGrupos(idCurso, groupSelectId = 'id_grupo', horarioInputId = 'horario') {
    const selectGrupo = document.getElementById(groupSelectId);
    const inputHorario = document.getElementById(horarioInputId);

    if (!selectGrupo) {
        return;
    }

    // Limpiar selects
    selectGrupo.innerHTML = '<option value="">-- Cargando... --</option>';
    if (inputHorario) {
        inputHorario.value = '';
    }

    if (!idCurso) {
        selectGrupo.innerHTML = '<option value="">-- Primero seleccione curso --</option>';
        return;
    }

    // Hacer petición AJAX
    fetch(`../process/get_grupos.php?id_curso=${idCurso}`)
        .then(response => response.json())
        .then(data => {
            selectGrupo.innerHTML = '<option value="">-- Seleccione Grupo --</option>';

            if (data.success && data.grupos.length > 0) {
                data.grupos.forEach(grupo => {
                    const option = document.createElement('option');
                    option.value = grupo.id_grupo;
                    option.textContent = grupo.nombre_grupo;
                    selectGrupo.appendChild(option);
                });
            } else {
                selectGrupo.innerHTML = '<option value="">No hay grupos en este curso</option>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            selectGrupo.innerHTML = '<option value="">Error al cargar grupos</option>';
        });
}

// Función para cargar horario del grupo seleccionado
function cargarHorario(idGrupo, horarioInputId = 'horario') {

    const inputHorario = document.getElementById(horarioInputId);

    if (!inputHorario) {
        return;
    }

    if (!idGrupo) {
        inputHorario.value = '';
        return;
    }

    fetch(`../process/get_horario_grupo.php?id_grupo=${idGrupo}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                inputHorario.value = data.horario;
            } else {
                inputHorario.value = 'Horario no encontrado';
            }
        })
        .catch(error => {
            console.error(error);
            inputHorario.value = 'Error al cargar horario';
        });
}

function mostrarPanelMatricularExistente(){
    const panel = document.getElementById('panelMatricularExistente');
    if(!panel) return;
    panel.classList.toggle('hidden');
}

function cancelarMatricularExistente(){
    const panel = document.getElementById('panelMatricularExistente');
    const form = document.getElementById('formMatricularExistente');
    const resultados = document.getElementById('resultadosAlumnosExistentes');
    document.getElementById('buscarExistente').value = '';
    if (form) form.classList.add('hidden');
    if (resultados) resultados.innerHTML = 'Ingresa DNI o nombre para buscar.';
    if (panel && !panel.classList.contains('hidden')) {
        panel.classList.add('hidden');
    }
}

function buscarAlumnosExistentes(query){
    const container = document.getElementById('resultadosAlumnosExistentes');
    if (!container) return;

    const term = (query ?? '').toLowerCase().trim();
    if (!term) {
        container.innerHTML = 'Ingresa DNI o nombre para buscar.';
        return;
    }

    const alumnosUnicos = {};
    alumnosData.forEach(alumno => {
        if (!alumno.id_alumno) return;
        if (alumnosUnicos[alumno.id_alumno]) return;
        alumnosUnicos[alumno.id_alumno] = alumno;
    });

    const resultados = Object.values(alumnosUnicos).filter(alumno => {
        const nombre = (alumno.nombre ?? '').toLowerCase();
        const dni = (alumno.dni ?? '').toLowerCase();
        return nombre.includes(term) || dni.includes(term);
    });

    if (resultados.length === 0) {
        container.innerHTML = '<p class="text-sm text-gray-600">No se encontraron alumnos.</p>';
        return;
    }

    container.innerHTML = resultados.map(alumno => `
        <div class="flex items-center justify-between gap-2 p-2 border-b border-gray-200">
            <div>
                <p class="font-semibold text-gray-800">${alumno.nombre}</p>
                <p class="text-sm text-gray-600">DNI: ${alumno.dni}</p>
            </div>
            <button type="button" class="px-3 py-1 bg-teal-600 text-white rounded text-sm"
                    onclick="seleccionarAlumnoExistente(${alumno.id_alumno})">
                Seleccionar
            </button>
        </div>
    `).join('');
}

function seleccionarAlumnoExistente(idAlumno){
    const alumno = alumnosData.find(a => parseInt(a.id_alumno, 10) === parseInt(idAlumno, 10));
    if (!alumno) return;

    document.getElementById('id_alumno_existente').value = alumno.id_alumno;
    document.getElementById('alumnoExistenteNombre').textContent = alumno.nombre;
    document.getElementById('alumnoExistenteDni').textContent = `DNI: ${alumno.dni}`;

    const form = document.getElementById('formMatricularExistente');
    if (form) form.classList.remove('hidden');
}

function mostrarSegundaMatricula(){
    const section = document.getElementById('segundaMatricula');
    const boton = document.getElementById('botonSegundaMatricula');
    if (!section || !boton) return;
    section.classList.toggle('hidden');
    boton.textContent = section.classList.contains('hidden')
        ? 'Añadir otra matrícula al mismo alumno'
        : 'Ocultar segunda matrícula';
}

// Función para mostrar/ocultar tabs
function mostrarTab(tab) {
    document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
    document.querySelectorAll('.tab-btn').forEach(b => {
        b.classList.remove('bg-teal-600', 'text-white');
        b.classList.add('text-gray-600');
    });

    document.getElementById(`contenido-${tab}`).classList.remove('hidden');
    document.getElementById(`tab-${tab}`).classList.add('bg-teal-600', 'text-white');
    document.getElementById(`tab-${tab}`).classList.remove('text-gray-600');
}

function toggleMatriculas(idAlumno) {
    const rows = document.querySelectorAll(`tr[data-parent-id="${idAlumno}"]`);
    if (!rows.length) {
        return;
    }

    rows.forEach(row => {
        const isHidden = row.classList.toggle('hidden');
        row.style.display = isHidden ? 'none' : '';
    });

    const icon = document.getElementById(`toggle-icon-${idAlumno}`);
    if (icon) {
        icon.textContent = rows[0].style.display === 'none' ? '+' : '−';
    }
}

const alumnosData = <?= json_encode($alumnos, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;

function getVisibleAlumnos() {
    const texto = document.getElementById('buscar').value.toLowerCase();
    const estado = document.getElementById('filtroEstado').value;
    const curso = document.getElementById('filtroCurso').value.toLowerCase();
    const grupo = document.getElementById('filtroGrupo').value.toLowerCase();

    return alumnosData.filter(a => {
        const nombre = (a.nombre ?? '').toLowerCase();
        const dni = (a.dni ?? '').toLowerCase();
        const cursoFila = (a.nombre_curso ?? '').toLowerCase();
        const grupoFila = (a.nombre_grupo ?? '').toLowerCase();
        const estadoFila = (a.estado ?? '').trim();

        const matchTexto = !texto || nombre.includes(texto) || dni.includes(texto);
        const matchEstado = !estado || estado === '' || estadoFila === estado;
        const matchCurso = !curso || cursoFila.includes(curso);
        const matchGrupo = !grupo || grupoFila.includes(grupo);

        return matchTexto && matchEstado && matchCurso && matchGrupo;
    });
}

// Auto ocultar alertas
setTimeout(() => {
    let alerta = document.getElementById("alerta");
    if (alerta) {
        alerta.style.transition = "opacity 0.5s";
        alerta.style.opacity = "0";
        setTimeout(() => alerta.remove(), 500);
    }
}, 3000);

//funcion para filtros
function toggleFiltro(){

    let panel = document.getElementById('panelFiltro');

    if(panel){
        panel.classList.toggle('hidden');
    }

}


function aplicarFiltro(){

    let texto = document.getElementById('buscar').value.toLowerCase();
    let estado = document.getElementById('filtroEstado').value;
    let curso = document.getElementById('filtroCurso').value.toLowerCase();
    let grupo = document.getElementById('filtroGrupo').value.toLowerCase();

    let filas = document.querySelectorAll("#contenido-info tbody tr.alumno-row");

    filas.forEach(fila => {

        let nombre = fila.querySelector('.col-nombre')?.innerText.toLowerCase() || '';
        let dni = fila.querySelector('.col-dni')?.innerText.toLowerCase() || '';
        let email = fila.children[8]?.innerText.toLowerCase() || '';
        let direccion = fila.children[9]?.innerText.toLowerCase() || '';
        let cursoFila = fila.querySelector('.col-curso')?.innerText.toLowerCase() || '';
        let grupoFila = fila.querySelector('.col-grupo')?.innerText.toLowerCase() || '';
        let estadoFila = fila.querySelector('.col-estado')?.innerText.trim() || '';

        let matchTexto =
            nombre.includes(texto) ||
            dni.includes(texto) ||
            email.includes(texto) ||
            direccion.includes(texto);

        let matchEstado =
            estado === "" || estadoFila === estado;

        let matchCurso =
            curso === "" || cursoFila.includes(curso);

        let matchGrupo =
            grupo === "" || grupoFila.includes(grupo);

        let display = (matchTexto && matchEstado && matchCurso && matchGrupo) ? "" : "none";

        fila.style.display = display;

        document.querySelectorAll(`tr[data-parent-id="${fila.dataset.idAlumno}"]`).forEach(child => {
            child.style.display = display;
        });

    });

}



function limpiarFiltro(){

    document.getElementById('buscar').value = "";
    document.getElementById('filtroEstado').value = "";
    document.getElementById('filtroCurso').value = "";
    document.getElementById('filtroGrupo').value = "";

    aplicarFiltro();
}

document.addEventListener('click', function(e){

    let panel = document.getElementById('panelFiltro');
    let botonFiltro = e.target.closest('[onclick="toggleFiltro()"]');

    if (!panel.contains(e.target) && !botonFiltro) {
        panel.classList.add('hidden');
    }

});

function cargarGruposFiltro(nombreCurso){

    let selectGrupo = document.getElementById('filtroGrupo');

    selectGrupo.innerHTML = '<option value="">Cargando...</option>';

    if(!nombreCurso){
        selectGrupo.innerHTML = '<option value="">Todos</option>';
        return;
    }

    // buscamos el ID del curso desde el select original
    let selectCurso = document.getElementById('id_curso');

    let idCurso = null;

    for(let opt of selectCurso.options){
        if(opt.text === nombreCurso){
            idCurso = opt.value;
            break;
        }
    }

    if(!idCurso){
        selectGrupo.innerHTML = '<option value="">Error</option>';
        return;
    }

    fetch(`../process/get_grupos.php?id_curso=${idCurso}`)
    .then(res => res.json())
    .then(data => {

        if(data.success){
            selectGrupo.innerHTML = '<option value="">Todos</option>';

            data.grupos.forEach(g => {
                let op = document.createElement('option');
                op.value = g.nombre_grupo;
                op.textContent = g.nombre_grupo;
                selectGrupo.appendChild(op);
            });
        }

    })
    .catch(() => {
        selectGrupo.innerHTML = '<option value="">Error</option>';
    });
}

function exportarExcel(){

    const visibleAlumnos = getVisibleAlumnos();

    let contenido = `
    <meta charset="UTF-8">
    <table border="1">
    <tr style="background:#9b00ff; color:white;">
        <th>ID</th>
        <th>Nombre</th>
        <th>DNI</th>
        <th>Edad</th>
        <th>Teléfono</th>
        <th>Padres</th>
        <th>Apoderado Tel</th>
        <th>Email</th>
        <th>Dirección</th>
        <th>Apoderado Nombre</th>
        <th>DNI Apoderado</th>
        <th>Correo Apoderado</th>
        <th>Contacto Pago</th>
        <th>Emergencia</th>
        <th>Captación</th>
        <th>Curso</th>
        <th>Grupo</th>
        <th>Ciclo por Curso</th>
        <th>Fecha Matrícula</th>
        <th>Fecha Inicio</th>
        <th>Fecha Baja</th>
        <th>Estado</th>
    </tr>
    `;

    visibleAlumnos.forEach(a => {
        if (a.matriculas && a.matriculas.length > 0) {
            a.matriculas.forEach(mat => {
                contenido += `
                <tr>
                    <td>${a.id_alumno ?? ''}</td>
                    <td>${a.nombre ?? ''}</td>
                    <td>${a.dni ?? ''}</td>
                    <td>${a.edad ?? ''}</td>
                    <td>${a.telefono ?? ''}</td>
                    <td>${a.telefonopadres ?? ''}</td>
                    <td>${a.telefonoapoderado ?? ''}</td>
                    <td>${a.email ?? ''}</td>
                    <td>${a.direccion ?? ''}</td>
                    <td>${a.nombre_apoderado ?? ''}</td>
                    <td>${a.dni_apoderado ?? ''}</td>
                    <td>${a.correo_apoderado ?? ''}</td>
                    <td>${a.contacto_pago ?? ''}</td>
                    <td>${a.notificar_emergencia ?? ''}</td>
                    <td>${a.medio_captacion ?? ''}</td>
                    <td>${mat.nombre_curso ?? ''}</td>
                    <td>${mat.nombre_grupo ?? ''}</td>
                    <td>${mat.tipo_ciclo ?? ''}</td>
                    <td>${mat.fecha_matricula ?? ''}</td>
                    <td>${mat.fecha_inicio ?? ''}</td>
                    <td>${a.fecha_baja ?? ''}</td>
                    <td>${a.estado ?? ''}</td>
                </tr>`;
            });
        } else {
            contenido += `
            <tr>
                <td>${a.id_alumno ?? ''}</td>
                <td>${a.nombre ?? ''}</td>
                <td>${a.dni ?? ''}</td>
                <td>${a.edad ?? ''}</td>
                <td>${a.telefono ?? ''}</td>
                <td>${a.telefonopadres ?? ''}</td>
                <td>${a.telefonoapoderado ?? ''}</td>
                <td>${a.email ?? ''}</td>
                <td>${a.direccion ?? ''}</td>
                <td>${a.nombre_apoderado ?? ''}</td>
                <td>${a.dni_apoderado ?? ''}</td>
                <td>${a.correo_apoderado ?? ''}</td>
                <td>${a.contacto_pago ?? ''}</td>
                <td>${a.notificar_emergencia ?? ''}</td>
                <td>${a.medio_captacion ?? ''}</td>
                <td>—</td>
                <td>—</td>
                <td>—</td>
                <td>—</td>
                <td>—</td>
                <td>${a.fecha_baja ?? ''}</td>
                <td>${a.estado ?? ''}</td>
            </tr>`;
        }
    });

    contenido += "</table>";

    const blob = new Blob(["\ufeff", contenido], {
        type: "application/vnd.ms-excel;charset=utf-8;"
    });

    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = "reporte_alumnos.xls";
    a.click();
}




function exportarPDFAlumno(id){

    const alumno = alumnosData.find(a => a.id_alumno == id);

    if(!alumno){
        alert('Alumno no encontrado');
        return;
    }

    const fecha = new Date().toLocaleDateString();

    const matriculasHtml = alumno.matriculas && alumno.matriculas.length > 0
        ? alumno.matriculas.map(mat => `
            <tr>
                <td style="padding:8px; border:1px solid #ddd;">${mat.nombre_curso ?? '—'}</td>
                <td style="padding:8px; border:1px solid #ddd;">${mat.nombre_grupo ?? '—'}</td>
                <td style="padding:8px; border:1px solid #ddd;">${mat.tipo_ciclo ?? '—'}</td>
                <td style="padding:8px; border:1px solid #ddd;">${mat.fecha_matricula ?? '—'}</td>
                <td style="padding:8px; border:1px solid #ddd;">${mat.fecha_inicio ?? '—'}</td>
            </tr>
        `).join('')
        : `<tr><td colspan="5" style="padding:8px; text-align:center; border:1px solid #ddd;">Sin matrículas registradas.</td></tr>`;

    // Lista comprimida de cursos y fechas para el encabezado (mostrar todas las matrículas)
    const cursosList = alumno.matriculas && alumno.matriculas.length > 0
        ? alumno.matriculas.map(m => m.nombre_curso ?? '-').filter((v, i, a) => v && a.indexOf(v) === i).join(', ')
        : (alumno.nombre_curso ?? '-');

    const fechasMatriculaList = alumno.matriculas && alumno.matriculas.length > 0
        ? alumno.matriculas.map(m => m.fecha_matricula ?? '-').filter((v, i, a) => v && a.indexOf(v) === i).join(', ')
        : (alumno.fecha_matricula ?? '-');

    const html = `
    <div style="
        font-family: Arial, sans-serif;
        padding:20px;
        color:#111;
    ">

        <!-- HEADER -->
        <div style="
            display:flex;
            align-items:center;
            gap:15px;
            border-bottom:3px solid #9b00ff;
            padding-bottom:10px;
            margin-bottom:15px;
        ">

            <img src="../img/logo-beatcell.png"
                 width="70"
                 alt="Beatcell">

            <div>
                <h1 style="
                    margin:0;
                    color:#9b00ff;
                    font-size:26px;
                ">
                    Academia Smartcell
                </h1>

                <p style="
                    margin:4px 0 0;
                    font-size:14px;
                    color:#555;
                ">
                    Plantilla De Inscripción
                </p>
            </div>

        </div>

        <p style="
            margin:0 0 15px;
            font-size:12px;
            color:#555;
        ">
            <strong>Fecha de generación:</strong> ${fecha}
        </p>

        <!-- DATOS ALUMNO -->
        <h2 style="
            font-size:16px;
            margin-bottom:8px;
            color:#111;
        ">
            Datos Del Alumno
        </h2>

        <table style="
            width:100%;
            font-size:12px;
            border-collapse: collapse;
            margin-bottom:18px;
        ">

            <tr>
                <td style="width:25%; padding:8px 6px; font-weight:700;">
                    Nombres y Apellidos:
                </td>

                <td colspan="3" style="padding:8px 6px;">
                    ${alumno.nombre ?? ''}
                </td>
            </tr>

            <tr>
                <td style="padding:8px 6px; font-weight:700;">
                    Número de DNI:
                </td>

                <td style="padding:8px 6px;">
                    ${alumno.dni ?? ''}
                </td>

                <td style="padding:8px 6px; font-weight:700;">
                    e-mail:
                </td>

                <td style="padding:8px 6px;">
                    ${alumno.email ?? ''}
                </td>
            </tr>

            <tr>
                <td style="padding:8px 6px; font-weight:700;">
                    Dirección:
                </td>

                <td colspan="3" style="padding:8px 6px;">
                    ${alumno.direccion ?? ''}
                </td>
            </tr>

            <tr>
                <td style="padding:8px 6px; font-weight:700;">
                    Nº Celular (1):
                </td>

                <td style="padding:8px 6px;">
                    ${alumno.telefono ?? ''}
                </td>

                <td style="padding:8px 6px; font-weight:700;">
                    Nº Celular (2):
                </td>

                <td style="padding:8px 6px;">
                    ${alumno.telefonopadres ?? ''}
                </td>
            </tr>

            <tr>
                <td style="padding:8px 6px; font-weight:700;">
                    Curso:
                </td>

                <td style="padding:8px 6px;">
                    ${cursosList}
                </td>

                <td style="padding:8px 6px; font-weight:700;">
                    Fecha Matrícula(s):
                </td>

                <td style="padding:8px 6px;">
                    ${fechasMatriculaList}
                </td>
            </tr>

            <tr>
                <td style="padding:8px 6px; font-weight:700;">
                    Captación:
                </td>

                <td style="padding:8px 6px;">
                    ${alumno.medio_captacion ?? ''}
                </td>

                <td style="padding:8px 6px; font-weight:700;">
                </td>

                <td style="padding:8px 6px;">
                </td>
            </tr>

        </table>

        <h2 style="
            font-size:16px;
            margin-bottom:8px;
            color:#111;
        ">
            Matrículas
        </h2>

        <table style="
            width:100%;
            font-size:12px;
            border-collapse: collapse;
            margin-bottom:18px;
        ">
            <thead>
                <tr style="background:#f4f4f4;">
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Curso</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Grupo</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Ciclo</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Fecha Matrícula</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Fecha Inicio</th>
                </tr>
            </thead>
            <tbody>
                ${matriculasHtml}
            </tbody>
        </table>

        <!-- DATOS APODERADO -->
        <h2 style="
            font-size:16px;
            margin-bottom:8px;
            color:#111;
        ">
            Datos del representante
        </h2>

        <table style="
            width:100%;
            font-size:12px;
            border-collapse: collapse;
            margin-bottom:18px;
        ">

            <tr>
                <td style="
                    width:25%;
                    padding:8px 6px;
                    font-weight:700;
                ">
                    Nombre:
                </td>

                <td style="padding:8px 6px;">
                    ${alumno.nombre_apoderado ?? ''}
                </td>
            </tr>

            <tr>
                <td style="
                    padding:8px 6px;
                    font-weight:700;
                ">
                    DNI:
                </td>

                <td style="padding:8px 6px;">
                    ${alumno.dni_apoderado ?? ''}
                </td>
            </tr>

            <tr>
                <td style="
                    padding:8px 6px;
                    font-weight:700;
                ">
                    Correo:
                </td>

                <td style="padding:8px 6px;">
                    ${alumno.correo_apoderado ?? ''}
                </td>
            </tr>

            <tr>
                <td style="
                    padding:8px 6px;
                    font-weight:700;
                ">
                    Teléfono:
                </td>

                <td style="padding:8px 6px;">
                    ${alumno.telefonoapoderado ?? ''}
                </td>
            </tr>

            <tr>
                <td style="
                    padding:8px 6px;
                    font-weight:700;
                ">
                    Emergencia:
                </td>

                <td style="padding:8px 6px;">
                    ${alumno.notificar_emergencia ?? ''}
                </td>
            </tr>

        </table>

        <!-- INFO -->
        <div style="
            border:1px solid #ccc;
            border-radius:10px;
            background:#f8f8f8;
            padding:12px;
            margin-bottom:18px;
            font-size:12px;
        ">

            <p style="
                margin:0 0 8px;
                font-weight:700;
            ">
                IMPORTANTE:
            </p>

            <ul style="
                margin:0;
                padding-left:18px;
            ">
                <li>
                    Mensualidad: Pago puntual según fecha.
                </li>

                <li>
                    Materiales: Puede traer sus propios insumos.
                </li>

                <li>
                    Certificación: Requiere trámite final.
                </li>
            </ul>

        </div>

        <!-- ESTADO -->
        <table style="
            width:100%;
            border-collapse:separate;
            border-spacing:10px;
            margin-top:10px;
            font-size:11px;
        ">

            <tr>

                <td style="
                    width:50%;
                    border:1px solid #ddd;
                    border-radius:8px;
                    padding:10px;
                    background:#f9f9f9;
                    vertical-align:top;
                ">
                    <strong>Estado:</strong><br><br>

                    ${alumno.estado ?? 'Sin estado'}
                </td>

                <td style="
                    width:50%;
                    border:1px solid #ddd;
                    border-radius:8px;
                    padding:10px;
                    background:#f9f9f9;
                    vertical-align:top;
                ">
                    <strong>Fecha de Baja:</strong><br><br>

                    ${
                        alumno.fecha_baja &&
                        alumno.fecha_baja.trim() !== ''
                        ? alumno.fecha_baja
                        : 'No registra'
                    }
                </td>

            </tr>

        </table>

        <!-- FOOTER -->
        <p style="
            margin-top:18px;
            text-align:center;
            font-size:11px;
            color:#9b00ff;
            border-top:1px solid #ddd;
            padding-top:10px;
        ">
            Reporte generado automáticamente por BEATCELL
        </p>

    </div>
    `;

    html2pdf().set({
        margin: 0.4,
        filename: `ficha_alumno_${id}.pdf`,
        html2canvas: {
            scale: 2
        },
        jsPDF: {
            orientation: 'portrait'
        }
    }).from(html).save();

}

function exportarPDF(){

    const visibleAlumnos = getVisibleAlumnos();

    const fecha = new Date().toLocaleDateString();

    let rowsHtml = visibleAlumnos.map(a => {
        if (a.matriculas && a.matriculas.length > 0) {
            return a.matriculas.map(mat => `
                <tr>
                    <td>${a.id_alumno ?? ''}</td>
                    <td>${a.nombre ?? ''}</td>
                    <td>${a.dni ?? ''}</td>
                    <td>${a.telefono ?? ''}</td>
                    <td>${a.telefonopadres ?? ''}</td>
                    <td>${a.telefonoapoderado ?? ''}</td>
                    <td>${a.contacto_pago ?? ''}</td>
                    <td>${mat.nombre_curso ?? ''}</td>
                    <td>${mat.nombre_grupo ?? ''}</td>
                    <td>${mat.tipo_ciclo ?? ''}</td>
                    <td>${mat.fecha_matricula ?? ''}</td>
                    <td>${mat.fecha_inicio ?? ''}</td>
                    <td>${a.fecha_baja && a.fecha_baja.trim() !== '' ? a.fecha_baja : '—'}</td>
                    <td>${a.estado ?? ''}</td>
                </tr>
            `).join('');
        }

        return `
            <tr>
                <td>${a.id_alumno ?? ''}</td>
                <td>${a.nombre ?? ''}</td>
                <td>${a.dni ?? ''}</td>
                <td>${a.telefono ?? ''}</td>
                <td>${a.telefonopadres ?? ''}</td>
                <td>${a.telefonoapoderado ?? ''}</td>
                <td>${a.contacto_pago ?? ''}</td>
                <td>—</td>
                <td>—</td>
                <td>—</td>
                <td>—</td>
                <td>—</td>
                <td>${a.fecha_baja && a.fecha_baja.trim() !== '' ? a.fecha_baja : '—'}</td>
                <td>${a.estado ?? ''}</td>
            </tr>
        `;
    }).join('');

    const html = `

    <div style="
        font-family: Arial;
        padding:15px;
    ">

        <!-- HEADER -->
        <div style="
            display:flex;
            align-items:center;
            gap:15px;
            border-bottom:3px solid #9b00ff;
            padding-bottom:10px;
        ">

            <img src="../img/logo-beatcell.png"
                 width="70">

            <div>

                <h2 style="
                    margin:0;
                    color:#9b00ff;
                ">
                    BEATCELL
                </h2>

                <small style="color:#555;">
                    Sistema de Gestión de Alumnos
                </small>

            </div>

        </div>

        <p style="margin-top:10px;">
            <strong>Fecha:</strong> ${fecha}
        </p>

        <!-- TABLA -->
        <table border="1"
               style="
                    width:100%;
                    border-collapse:collapse;
                    font-size:9px;
                    margin-top:10px;
               ">

            <thead>

                <tr style="
                    background:#0d1b2a;
                    color:white;
                ">

                    <th style="padding:5px;">ID</th>
                    <th style="padding:5px;">Nombre</th>
                    <th style="padding:5px;">DNI</th>
                    <th style="padding:5px;">Teléfono</th>
                    <th style="padding:5px;">Padres</th>
                    <th style="padding:5px;">Apoderado</th>
                    <th style="padding:5px;">Pago</th>
                    <th style="padding:5px;">Curso</th>
                    <th style="padding:5px;">Grupo</th>
                    <th style="padding:5px;">Ciclo</th>
                    <th style="padding:5px;">Fecha Matrícula</th>
                    <th style="padding:5px;">Fecha Inicio</th>
                    <th style="padding:5px;">Baja</th>
                    <th style="padding:5px;">Estado</th>

                </tr>

            </thead>

            <tbody>

                ${rowsHtml}

            </tbody>

        </table>

        <!-- FOOTER -->
        <p style="
            margin-top:15px;
            font-size:11px;
            color:#9b00ff;
            text-align:center;
        ">
            Reporte generado automáticamente por BEATCELL
        </p>

    </div>

    `;

    html2pdf().set({

        margin: 0.2,

        filename: 'reporte_alumnos.pdf',

        html2canvas: {
            scale: 2
        },

        jsPDF: {
            orientation: 'landscape'
        }

    }).from(html).save();

}


window.abrirEditarAlumno = function(id){

    let modal =
        document.getElementById(
            'modalEditarAlumno'
        );

    let contenedor =
        document.getElementById(
            'contenidoEditarAlumno'
        );

    if(!modal || !contenedor){

        alert("Modal no encontrado");
        return;

    }

    modal.classList.remove('hidden');

    contenedor.innerHTML =
        '<div class="text-center py-10">Cargando...</div>';

    fetch(`editar_alumno.php?id=${id}`)

    .then(res => res.text())

    .then(html => {

        contenedor.innerHTML = html;

        contenedor.querySelectorAll('script').forEach(oldScript => {
            const newScript = document.createElement('script');

            Array.from(oldScript.attributes).forEach(attr => {
                newScript.setAttribute(attr.name, attr.value);
            });

            newScript.text = oldScript.textContent;
            oldScript.parentNode.replaceChild(newScript, oldScript);
        });

    })

    .catch(() => {

        contenedor.innerHTML =
            '<div>Error al cargar</div>';

    });

}

window.cerrarModalEditar = function(){

    let modal =
        document.getElementById(
            'modalEditarAlumno'
        );

    if(modal){

        modal.classList.add('hidden');

    }

}


window.addEventListener("click", function(e){

    let modal =
        document.getElementById(
            "modalEditarAlumno"
        );

    if(
        modal &&
        e.target === modal
    ){

        window.cerrarModalEditar();

    }

});


// ===============================
// CARGAR TAB INICIAL SEGÚN ROL
// ===============================

document.addEventListener("DOMContentLoaded", function () {

    const role = "<?= $ROLE ?>";

    if (role === "ASISTENTE") {

        // Cargar directamente Información
        mostrarTab("info");

    } else {

        // ADMIN o SECRETARIO
        mostrarTab("registro");

    }

});


</script>

<!-- MODAL EDITAR ALUMNO -->

<div id="modalEditarAlumno"
     class="fixed inset-0
            bg-black bg-opacity-70
            flex items-center justify-center
            hidden
            z-50">

    <div class="
        bg-gray-900
        text-white
        rounded-xl
        shadow-2xl
        w-full
        max-w-4xl
        p-6
        relative
        border border-blue-500
        max-h-[90vh]
        overflow-y-auto
    ">

        <!-- BOTON CERRAR -->

        <button
            onclick="window.cerrarModalEditar()"
            class="
                absolute
                top-3
                right-3
                text-gray-400
                hover:text-white
                text-xl
            ">
            ✕
        </button>

        <!-- TITULO -->

        <h2 class="
            text-2xl
            font-bold
            mb-4
            text-blue-400
        ">
            Editar Alumno
        </h2>

        <!-- CONTENIDO DINAMICO -->

        <div id="contenidoEditarAlumno">

            <div class="text-center py-10">
                Cargando...
            </div>

        </div>

    </div>

</div>


<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
?>