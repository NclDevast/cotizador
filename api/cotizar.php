<?php

require_once '../database/conexion.php';
header('Content-Type: application/json');

$d = json_decode(file_get_contents('php://input'),true);
$cliente = $d['cliente'] ?? 'Consumidor Final';
$total = $d['total'] ?? 0;
$carrito = $d['carrito'] ?? [];

if(empty($carrito)) die(json_encode(['estado' => 'error', 'mensaje' => 'Carrito vacio']));

try{
    $pdo->beginTransaction();
    //cabecera
    $stmt = $pdo->prepare("INSERT INTO cotizaciones (nombre_cliente, total) VALUES(?,?)");
    $stmt -> execute([$cliente, $total]);
    $cot_id = $pdo->lastInsertId();

    //detalle y resta del stock

    $stmtDetalle = $pdo->prepare("INSERT INTO detalles_cotizacion (cotizacion_id, equipo_id, cantidad, precio_linea) VALUES(?,?,?,?)");
    $stmtStock = $pdo->prepare("UPDATE equipos SET stock = stock - ? WHERE id = ?");

    foreach($carrito as $item){
        $stmtDetalle->execute([$cot_id, $item['id'], $item['cantidad'], $item['subtotal']]);
        $stmtStock ->execute([$item['cantidad'], $item['id']]);
    }

    $pdo->commit();
    echo json_encode(['estado' => 'exito','id' => $cot_id]);


}catch(Exception $e){
    $pdo->rollBack();
    echo json_encode(['estado' => 'error',  'mensaje' => $e->getMessage()]);
}

?>