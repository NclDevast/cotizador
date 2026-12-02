<?php
require_once '../database/conexion.php';
header('Content-Type: application/json; charset=utf-8');

$d = json_decode(file_get_contents('php://input'), true);
$cliente = trim($d['cliente'] ?? 'Consumidor Final');
if ($cliente === '') $cliente = 'Consumidor Final';
$carrito = $d['carrito'] ?? [];

if (empty($carrito) || !is_array($carrito)) {
    http_response_code(400);
    echo json_encode(['estado' => 'error', 'mensaje' => 'Carrito vacío']);
    exit;
}

try {
    // Detectar tabla de cabecera
    $tablas = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name IN ('cotizaciones','cotizacion')")->fetchAll(PDO::FETCH_COLUMN);
    $tablaCab = in_array('cotizaciones', $tablas, true) ? 'cotizaciones' : (in_array('cotizacion', $tablas, true) ? 'cotizacion' : null);
    if (!$tablaCab) {
        throw new Exception('No existe la tabla de cotizaciones.');
    }

    $pdo->beginTransaction();

    // Validar stock y calcular total real
    $stmtEq = $pdo->prepare("SELECT id, precio_unitario, stock, marca, modelo FROM equipos WHERE id = ?");
    $total = 0;
    $itemsValidados = [];

    foreach ($carrito as $item) {
        $id = (int)($item['id'] ?? 0);
        $cantidad = (int)($item['cantidad'] ?? 0);
        if ($id <= 0 || $cantidad <= 0) {
            throw new Exception('Item de carrito inválido.');
        }
        $stmtEq->execute([$id]);
        $eq = $stmtEq->fetch();
        if (!$eq) {
            throw new Exception("Equipo ID $id no encontrado.");
        }
        if ((int)$eq['stock'] < $cantidad) {
            throw new Exception("Stock insuficiente para {$eq['marca']} {$eq['modelo']}.");
        }
        $precio = (float)$eq['precio_unitario'];
        $subtotal = $precio * $cantidad;
        $total += $subtotal;
        $itemsValidados[] = [
            'id' => $id,
            'cantidad' => $cantidad,
            'subtotal' => $subtotal
        ];
    }

    $stmt = $pdo->prepare("INSERT INTO $tablaCab (nombre_cliente, total) VALUES (?, ?)");
    $stmt->execute([$cliente, $total]);
    $cot_id = $pdo->lastInsertId();

    $stmtDetalle = $pdo->prepare("INSERT INTO detalles_cotizacion (cotizacion_id, equipo_id, cantidad, precio_linea) VALUES (?, ?, ?, ?)");
    $stmtStock = $pdo->prepare("UPDATE equipos SET stock = stock - ? WHERE id = ? AND stock >= ?");

    foreach ($itemsValidados as $item) {
        $stmtDetalle->execute([$cot_id, $item['id'], $item['cantidad'], $item['subtotal']]);
        $stmtStock->execute([$item['cantidad'], $item['id'], $item['cantidad']]);
        if ($stmtStock->rowCount() === 0) {
            throw new Exception('El stock cambió durante la operación. Intente de nuevo.');
        }
    }

    $pdo->commit();
    echo json_encode(['estado' => 'exito', 'id' => $cot_id, 'total' => $total]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['estado' => 'error', 'mensaje' => $e->getMessage()]);
}
