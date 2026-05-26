<?php

require_once __DIR__ . '/../config/auth.php';
checkRole(['ADMINISTRADOR', 'ASESOR', 'SECRETARIO']);

$pdo = require __DIR__ . '/../config/db.php';

try {

    $pdo->beginTransaction();

    // =========================
    // 1. DATOS DEL FORM
    // =========================
    $id_alumno_existente = $_POST['id_alumno_existente'] ?? null;
    $id_grupo = $_POST['id_grupo'] ?? null;
    $tipo_ciclo = $_POST['tipo_ciclo'] ?? null;
    $fecha_matricula = trim($_POST['fecha_matricula'] ?? '') ?: date('Y-m-d');
    $fecha_inicio = trim($_POST['fecha_inicio'] ?? '') ?: $fecha_matricula;

    $segundo_id_grupo = $_POST['segundo_id_grupo'] ?? null;
    $segundo_tipo_ciclo = $_POST['segundo_tipo_ciclo'] ?? null;
    $segundo_fecha_matricula = trim($_POST['segundo_fecha_matricula'] ?? '') ?: date('Y-m-d');
    $segundo_fecha_inicio = trim($_POST['segundo_fecha_inicio'] ?? '') ?: $segundo_fecha_matricula;

    if ($id_alumno_existente) {
        // =========================
        // NUEVA MATRÍCULA PARA ALUMNO EXISTENTE
        // =========================
        if (!$id_grupo) {
            throw new Exception("Faltan datos obligatorios (Grupo)");
        }

        $stmt = $pdo->prepare("SELECT id_alumno FROM alumnos WHERE id_alumno = ? AND fecha_baja IS NULL");
        $stmt->execute([$id_alumno_existente]);

        if (!$stmt->fetch()) {
            throw new Exception("El alumno seleccionado no existe o está dado de baja");
        }

        $stmt = $pdo->prepare("SELECT id_grupo FROM grupos WHERE id_grupo = ?");
        $stmt->execute([$id_grupo]);

        if (!$stmt->fetch()) {
            throw new Exception("El grupo seleccionado no existe");
        }

        $stmt = $pdo->prepare("SELECT id_matricula FROM matriculas WHERE id_alumno = ? AND id_grupo = ?");
        $stmt->execute([$id_alumno_existente, $id_grupo]);

        if ($stmt->fetch()) {
            throw new Exception("Este alumno ya está matriculado en el grupo seleccionado");
        }

        if ($tipo_ciclo) {
            $stmt = $pdo->prepare("UPDATE alumnos SET tipo_ciclo = ? WHERE id_alumno = ?");
            $stmt->execute([$tipo_ciclo, $id_alumno_existente]);
        }

        $monto_matricula = 50.00;
        $stmt = $pdo->prepare(" 
            INSERT INTO matriculas (
                id_alumno,
                id_grupo,
                tipo,
                monto_matricula,
                estado,
                fecha_matricula,
                fecha_inicio
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?
            )
        ");

        $stmt->execute([
            $id_alumno_existente,
            $id_grupo,
            'MATRICULA',
            $monto_matricula,
            'Activo',
            $fecha_matricula,
            $fecha_inicio
        ]);

        $pdo->commit();

        header("Location: ../public/registro_alumnos.php?success=Matrícula agregada correctamente");
        exit;
    }

    $nombre = trim($_POST['nombre'] ?? '');
    $dni = trim($_POST['dni'] ?? '');

    $telefono = trim($_POST['telefono'] ?? null) ?: null;
    $telefonopadres = trim($_POST['telefonopadres'] ?? null) ?: null;
    $telefonoapoderado = trim($_POST['telefonoapoderado'] ?? null) ?: null;

    $contacto_pago = $_POST['contacto_pago'] ?? 'Alumno';

    $edad = trim($_POST['edad'] ?? null) ?: null;
    $email = trim($_POST['email'] ?? null) ?: null;
    $direccion = trim($_POST['direccion'] ?? null) ?: null;

    $nombre_apoderado = trim($_POST['nombre_apoderado'] ?? null) ?: null;
    $dni_apoderado = trim($_POST['dni_apoderado'] ?? null) ?: null;
    $correo_apoderado = trim($_POST['correo_apoderado'] ?? null) ?: null;

    $notificar_emergencia = $_POST['notificar_emergencia'] ?? null;
    $medio_captacion = $_POST['medio_captacion'] ?? null;

    // =========================
    // VALIDACIÓN BÁSICA
    // =========================
    if (!$nombre || !$dni || !$id_grupo || !$tipo_ciclo) {
        throw new Exception("Faltan datos obligatorios (Nombre, DNI, Tipo de Ciclo y Grupo)");
    }

    $stmt = $pdo->prepare("SELECT id_grupo FROM grupos WHERE id_grupo = ?");
    $stmt->execute([$id_grupo]);

    if (!$stmt->fetch()) {
        throw new Exception("El grupo seleccionado no existe");
    }

    $stmt = $pdo->prepare("SELECT id_alumno FROM alumnos WHERE dni = ? AND fecha_baja IS NULL");
    $stmt->execute([$dni]);

    if ($stmt->fetch()) {
        throw new Exception("Ya existe un alumno registrado con este DNI");
    }

    $stmt = $pdo->prepare(" 
        INSERT INTO alumnos (
            nombre,
            dni,
            telefono,
            telefonopadres,
            telefonoapoderado,
            contacto_pago,
            edad,
            email,
            direccion,
            nombre_apoderado,
            dni_apoderado,
            correo_apoderado,
            notificar_emergencia,
            tipo_ciclo,
            medio_captacion
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )
    ");

    $stmt->execute([
        $nombre,
        $dni,
        $telefono,
        $telefonopadres,
        $telefonoapoderado,
        $contacto_pago,
        $edad,
        $email,
        $direccion,
        $nombre_apoderado,
        $dni_apoderado,
        $correo_apoderado,
        $notificar_emergencia,
        $tipo_ciclo,
        $medio_captacion
    ]);

    $id_alumno = $pdo->lastInsertId();

    $monto_matricula = 50.00;

    $stmt = $pdo->prepare(" 
        INSERT INTO matriculas (
            id_alumno,
            id_grupo,
            tipo,
            monto_matricula,
            estado,
            fecha_matricula,
            fecha_inicio
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?
        )
    ");

    $stmt->execute([
        $id_alumno,
        $id_grupo,
        'MATRICULA',
        $monto_matricula,
        'Activo',
        $fecha_matricula,
        $fecha_inicio
    ]);

    if ($segundo_id_grupo) {
        if ($segundo_id_grupo == $id_grupo) {
            throw new Exception("No se puede registrar el mismo grupo dos veces");
        }

        $stmt = $pdo->prepare("SELECT id_grupo FROM grupos WHERE id_grupo = ?");
        $stmt->execute([$segundo_id_grupo]);

        if (!$stmt->fetch()) {
            throw new Exception("El segundo grupo seleccionado no existe");
        }

        $stmt = $pdo->prepare(" 
            INSERT INTO matriculas (
                id_alumno,
                id_grupo,
                tipo,
                monto_matricula,
                estado,
                fecha_matricula,
                fecha_inicio
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?
            )
        ");

        $stmt->execute([
            $id_alumno,
            $segundo_id_grupo,
            'MATRICULA',
            $monto_matricula,
            'Activo',
            $segundo_fecha_matricula,
            $segundo_fecha_inicio
        ]);

        if ($segundo_tipo_ciclo) {
            $stmt = $pdo->prepare("UPDATE alumnos SET tipo_ciclo = ? WHERE id_alumno = ?");
            $stmt->execute([$segundo_tipo_ciclo, $id_alumno]);
        }
    }

    $pdo->commit();

    header("Location: ../public/registro_alumnos.php?success=Alumno registrado correctamente");
    exit;

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header("Location: ../public/registro_alumnos.php?error=" . urlencode($e->getMessage()));
    exit;
}

