<?php
require_once __DIR__ . '/../config/auth.php';
checkRole(['ADMINISTRADOR', 'ASESOR']);

$pdo = require __DIR__ . '/../config/db.php';

$id = $_GET['id'] ?? null;

if(!$id){
    die("ID inválido");
}

/* =========================
   OBTENER ALUMNO
========================= */

$stmt = $pdo->prepare("
SELECT *
FROM alumnos
WHERE id_alumno = ?
");

$stmt->execute([$id]);
$alumno = $stmt->fetch();

if(!$alumno){
    die("Alumno no encontrado");
}

/* =========================
   CURSOS
========================= */

$cursos = $pdo->query("
SELECT *
FROM cursos
ORDER BY nombre_curso
")->fetchAll();

/* =========================
   MATRÍCULAS DEL ALUMNO
========================= */

$stmt = $pdo->prepare("
SELECT
    m.id_matricula,
    m.id_grupo,
    m.fecha_matricula,
    m.fecha_inicio,
    m.tipo_ciclo,

    g.nombre_grupo,
    g.id_curso,

    c.nombre_curso

FROM matriculas m

INNER JOIN grupos g
    ON g.id_grupo = m.id_grupo

INNER JOIN cursos c
    ON c.id_curso = g.id_curso

WHERE m.id_alumno = ?
");

$stmt->execute([$id]);

$matriculas = $stmt->fetchAll();
?>

<form action="../process/process_editar_alumno.php"
      method="POST"
      class="space-y-6 text-white">

<input type="hidden"
       name="id_alumno"
       value="<?= $alumno['id_alumno'] ?>">

<!-- ========================= -->
<!-- DATOS PERSONALES -->
<!-- ========================= -->

<div class="bg-gray-800 p-6 rounded-xl shadow border border-gray-700 space-y-4">

<h3 class="font-semibold text-lg text-blue-400">
Datos del Alumno
</h3>

<label>Nombre</label>
<input name="nombre"
value="<?= htmlspecialchars($alumno['nombre']) ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>DNI</label>
<input name="dni"
value="<?= $alumno['dni'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>Edad</label>
<input name="edad"
value="<?= $alumno['edad'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>Teléfono</label>
<input name="telefono"
value="<?= $alumno['telefono'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>Teléfono Padres</label>
<input name="telefonopadres"
value="<?= $alumno['telefonopadres'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>Teléfono Apoderado</label>
<input name="telefonoapoderado"
value="<?= $alumno['telefonoapoderado'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>Email</label>
<input name="email"
value="<?= $alumno['email'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>Dirección</label>
<input name="direccion"
value="<?= $alumno['direccion'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

</div>

<!-- ========================= -->
<!-- APODERADO -->
<!-- ========================= -->

<div class="bg-gray-800 p-6 rounded-xl shadow border border-gray-700 space-y-4">

<h3 class="font-semibold text-lg text-blue-400">
Datos del Apoderado
</h3>

<label>Nombre Apoderado</label>
<input name="nombre_apoderado"
value="<?= $alumno['nombre_apoderado'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>DNI Apoderado</label>
<input name="dni_apoderado"
value="<?= $alumno['dni_apoderado'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>Correo Apoderado</label>
<input name="correo_apoderado"
value="<?= $alumno['correo_apoderado'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>Notificar en Emergencia</label>
<input name="notificar_emergencia"
value="<?= $alumno['notificar_emergencia'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>Contacto Pago</label>

<select name="contacto_pago"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<option value="Alumno"
<?= $alumno['contacto_pago']=='Alumno'?'selected':'' ?>>
Alumno
</option>

<option value="Padre"
<?= $alumno['contacto_pago']=='Padre'?'selected':'' ?>>
Padre
</option>

<option value="Apoderado"
<?= $alumno['contacto_pago']=='Apoderado'?'selected':'' ?>>
Apoderado
</option>

</select>

</div>

<!-- ========================= -->
<!-- DATOS ACADÉMICOS -->
<!-- ========================= -->

<div class="bg-gray-800 p-6 rounded-xl shadow border border-gray-700 space-y-4">

<h3 class="font-semibold text-lg text-blue-400">
Datos Académicos
</h3>

<label>Medio Captación</label>

<input name="medio_captacion"
value="<?= $alumno['medio_captacion'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

</div>

<!-- ========================= -->
<!-- MATRÍCULAS -->
<!-- ========================= -->

<?php foreach($matriculas as $index => $m): ?>

<div class="bg-gray-800 p-6 rounded-xl shadow border border-gray-700 space-y-4">

<h3 class="font-semibold text-lg text-green-400">
Matrícula <?= $index + 1 ?>
</h3>

<input type="hidden"
       name="id_matricula[]"
       value="<?= $m['id_matricula'] ?>">

<label>Curso</label>

<select
name="id_curso[]"
onchange="cargarGrupos(this.value, 'grupo_<?= $index ?>')"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<option value="">
Seleccione curso
</option>

<?php foreach($cursos as $c): ?>

<option value="<?= $c['id_curso'] ?>"
<?= $c['id_curso'] == $m['id_curso'] ? 'selected' : '' ?>>

<?= $c['nombre_curso'] ?>

</option>

<?php endforeach; ?>

</select>

<label>Grupo</label>

<select
name="id_grupo[]"
id="grupo_<?= $index ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<option value="<?= $m['id_grupo'] ?>">
<?= $m['nombre_grupo'] ?>
</option>

</select>

<label>Fecha Matrícula</label>

<input
type="date"
name="fecha_matricula[]"
value="<?= $m['fecha_matricula'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>Fecha Inicio</label>

<input
type="date"
name="fecha_inicio[]"
value="<?= $m['fecha_inicio'] ?>"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<label>Tipo Ciclo</label>

<select
name="tipo_ciclo[]"
class="w-full bg-gray-900 border border-gray-600 px-3 py-2 rounded">

<option value="Normal"
<?= $m['tipo_ciclo']=='Normal'?'selected':'' ?>>
Normal
</option>

<option value="Acelerado"
<?= $m['tipo_ciclo']=='Acelerado'?'selected':'' ?>>
Acelerado
</option>

<option value="Especialización"
<?= $m['tipo_ciclo']=='Especialización'?'selected':'' ?>>
Especialización
</option>

</select>

</div>

<?php endforeach; ?>

<div class="flex justify-end gap-3">

<button
type="button"
onclick="window.cerrarModalEditar()"
class="bg-gray-600 hover:bg-gray-700 px-5 py-2 rounded">

Cancelar

</button>

<button
class="bg-blue-600 hover:bg-blue-700 px-5 py-2 rounded font-semibold">

Guardar cambios

</button>

</div>

</form>

<script>

function cargarGrupos(idCurso, selectId){

    const selectGrupo =
        document.getElementById(selectId);

    if(!selectGrupo) return;

    selectGrupo.innerHTML = '';

    const optionInicial =
        document.createElement('option');

    optionInicial.value = '';
    optionInicial.textContent =
        'Cargando...';

    selectGrupo.appendChild(optionInicial);

    fetch(
        `../process/get_grupos.php?id_curso=${idCurso}`
    )

    .then(response => response.json())

    .then(data => {

        selectGrupo.innerHTML = '';

        const defaultOption =
            document.createElement('option');

        defaultOption.value = '';
        defaultOption.textContent =
            'Seleccione grupo';

        selectGrupo.appendChild(defaultOption);

        if(data.success){

            data.grupos.forEach(grupo => {

                const option =
                    document.createElement('option');

                option.value =
                    grupo.id_grupo;

                option.textContent =
                    grupo.nombre_grupo;

                selectGrupo.appendChild(option);

            });

        }

    })

    .catch(error => {

        console.error(error);

    });

}

</script>
