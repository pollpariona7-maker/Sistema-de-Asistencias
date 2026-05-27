<?php
require_once __DIR__ . '/../config/auth.php';

checkRole([
    'ADMINISTRADOR',
    'ASESOR',
    'SECRETARIO'
]);

$pdo = require __DIR__ . '/../config/db.php';

try {

    if(!isset($_POST['id_alumno'])){
        throw new Exception("ID inválido");
    }

    $id = $_POST['id_alumno'];

    /* =========================
       DATOS PERSONALES
    ========================= */

    $nombre = $_POST['nombre'] ?? '';
    $dni = $_POST['dni'] ?? '';
    $edad = $_POST['edad'] ?? null;

    $telefono = $_POST['telefono'] ?? '';
    $telefonopadres = $_POST['telefonopadres'] ?? '';
    $telefonoapoderado = $_POST['telefonoapoderado'] ?? '';

    $email = $_POST['email'] ?? '';
    $direccion = $_POST['direccion'] ?? '';

    $nombre_apoderado = $_POST['nombre_apoderado'] ?? '';
    $dni_apoderado = $_POST['dni_apoderado'] ?? '';
    $correo_apoderado = $_POST['correo_apoderado'] ?? '';

    $notificar_emergencia = $_POST['notificar_emergencia'] ?? '';

    $contacto_pago = $_POST['contacto_pago'] ?? '';

    $medio_captacion = $_POST['medio_captacion'] ?? '';

    /* =========================
       ARRAYS MATRÍCULAS
    ========================= */

    $id_matricula = $_POST['id_matricula'] ?? [];
    $id_grupo = $_POST['id_grupo'] ?? [];

    $fecha_matricula = $_POST['fecha_matricula'] ?? [];
    $fecha_inicio = $_POST['fecha_inicio'] ?? [];
    $tipo_ciclo_matricula = $_POST['tipo_ciclo'] ?? [];

    /* =========================
       TRANSACCIÓN
    ========================= */

    $pdo->beginTransaction();

    /* =========================
       UPDATE ALUMNO
    ========================= */

    $stmt = $pdo->prepare("
    UPDATE alumnos SET

        nombre = ?,
        dni = ?,
        edad = ?,

        telefono = ?,
        telefonopadres = ?,
        telefonoapoderado = ?,

        email = ?,
        direccion = ?,

        nombre_apoderado = ?,
        dni_apoderado = ?,
        correo_apoderado = ?,

        notificar_emergencia = ?,

        contacto_pago = ?,

        medio_captacion = ?

    WHERE id_alumno = ?
    ");

    $stmt->execute([

        $nombre,
        $dni,
        $edad,

        $telefono,
        $telefonopadres,
        $telefonoapoderado,

        $email,
        $direccion,

        $nombre_apoderado,
        $dni_apoderado,
        $correo_apoderado,

        $notificar_emergencia,

        $contacto_pago,

        $medio_captacion,

        $id

    ]);

    /* =========================
       UPDATE MATRÍCULAS
    ========================= */

    foreach($id_matricula as $index => $matricula){

        $grupo = $id_grupo[$index] ?? null;

        $fechaMatricula =
            $fecha_matricula[$index] ?? null;

        $fechaInicio =
            $fecha_inicio[$index] ?? null;

        $tipoCiclo =
            $tipo_ciclo_matricula[$index] ?? null;

        if(!$grupo){
            continue;
        }

        $stmt = $pdo->prepare("
        UPDATE matriculas
        SET

            id_grupo = ?,
            fecha_matricula = ?,
            fecha_inicio = ?,
            tipo_ciclo = ?

        WHERE id_matricula = ?
        ");

        $stmt->execute([

            $grupo,
            $fechaMatricula,
            $fechaInicio,
            $tipoCiclo,
            $matricula

        ]);

    }

    /* =========================
       COMMIT
    ========================= */

    $pdo->commit();

    header("Location: ../public/registro_alumnos.php?success=Alumno actualizado correctamente");
    exit;

} catch(Exception $e){

    if($pdo->inTransaction()){
        $pdo->rollBack();
    }

    header("Location: ../public/registro_alumnos.php?error=" . urlencode($e->getMessage()));
    exit;

}