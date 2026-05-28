<?php

require_once __DIR__ . '/../config/auth.php';
checkRole(['ADMINISTRADOR', 'SECRETARIO']);

header('Content-Type: application/json');

$pdo = require __DIR__ . '/../config/db.php';

try {

    $id_grupo = $_GET['id_grupo'] ?? null;
    $fecha = $_GET['fecha'] ?? date('Y-m-d');

    // VALIDAR PRIMERO

    if (!$id_grupo) {
        throw new Exception("ID de grupo requerido");
    }

    $fechaValida = strtotime($fecha);

    if ($fechaValida === false) {
        throw new Exception("Fecha inválida");
    }

    $fechaSeleccionada = date('Y-m-d', $fechaValida);

    // ======================================
    // CREAR ASISTENCIAS DEL DÍA SI NO EXISTEN
    // ======================================

    $stmtCrear = $pdo->prepare("
        INSERT INTO asistencias (
            id_alumno,
            id_matricula,
            fecha,
            estado
        )
        SELECT
            m.id_alumno,
            m.id_matricula,
            ?,
            'Pendiente'
        FROM matriculas m
        WHERE m.id_grupo = ?
          AND m.estado = 'Activo'
          AND (
              m.fecha_inicio IS NULL
              OR m.fecha_inicio <= ?
          )
          AND NOT EXISTS (
              SELECT 1
              FROM asistencias s
              WHERE s.id_matricula = m.id_matricula
                AND s.fecha = ?
          )
    ");

    $stmtCrear->execute([$fechaSeleccionada, $id_grupo, $fechaSeleccionada, $fechaSeleccionada]);

    // ======================================
    // OBTENER ALUMNOS
    // ======================================

    $stmt = $pdo->prepare("
        SELECT 
            a.id_alumno,
            a.nombre,
            a.dni,
            a.telefono,
            a.telefonopadres,
            a.telefonoapoderado,
            a.contacto_pago,
            m.id_matricula,

            asl.id_asistencia,
            asl.hora_entrada,
            asl.hora_salida,

            COALESCE(asl.estado, 'Pendiente') AS estado

        FROM alumnos a

        INNER JOIN matriculas m 
            ON m.id_alumno = a.id_alumno

        LEFT JOIN asistencias asl 
            ON asl.id_matricula = m.id_matricula
            AND asl.fecha = ?

        WHERE m.id_grupo = ? 
          AND m.estado = 'Activo'
          AND (
              m.fecha_inicio IS NULL
              OR m.fecha_inicio <= ?
          )
          AND a.fecha_baja IS NULL

        ORDER BY a.nombre ASC
    ");

    $stmt->execute([$fechaSeleccionada, $id_grupo, $fechaSeleccionada]);

    $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'alumnos' => $alumnos
    ]);

} catch (Exception $e) {

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);

}

