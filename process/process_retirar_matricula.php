<?php
require_once __DIR__ . '/../config/auth.php';

checkRole([
    'ADMINISTRADOR',
    'SECRETARIO'
]);

$pdo = require __DIR__ . '/../config/db.php';

try {
    $id_matricula = $_GET['id_matricula'] ?? null;

    if (!$id_matricula) {
        throw new Exception('ID de matrícula no válido');
    }

    $id_matricula = (int) $id_matricula;

    $stmt = $pdo->prepare("SELECT id_matricula FROM matriculas WHERE id_matricula = ?");
    $stmt->execute([$id_matricula]);

    if (!$stmt->fetch()) {
        throw new Exception('Matrícula no encontrada');
    }

    $pdo->beginTransaction();

    // Eliminar promociones asociadas a la matrícula
    $stmt = $pdo->prepare("DELETE FROM matriculas_promociones WHERE id_matricula = ?");
    $stmt->execute([$id_matricula]);

    // Eliminar movimientos financieros vinculados a la matrícula
    $stmt = $pdo->prepare("DELETE FROM movimientos_financieros WHERE id_matricula = ?");
    $stmt->execute([$id_matricula]);

    // Eliminar cuotas de planes de pago asociados
    $stmt = $pdo->prepare(
        "DELETE c
         FROM cuotas c
         INNER JOIN planes_pago pp ON c.id_plan = pp.id_plan
         WHERE pp.id_matricula = ?"
    );
    $stmt->execute([$id_matricula]);

    // Eliminar planes de pago asociados a la matrícula
    $stmt = $pdo->prepare("DELETE FROM planes_pago WHERE id_matricula = ?");
    $stmt->execute([$id_matricula]);

    // Eliminar la matrícula
    $stmt = $pdo->prepare("DELETE FROM matriculas WHERE id_matricula = ?");
    $stmt->execute([$id_matricula]);

    $pdo->commit();

    header('Location: ../public/registro_alumnos.php?success=Curso retirado correctamente.');
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header('Location: ../public/registro_alumnos.php?error=' . urlencode($e->getMessage()));
    exit;
}
