<?php
require_once __DIR__ . '/../database/conexion.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo 'ID de factura inválido.';
    exit;
}

try {
    $tablas = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name IN ('cotizaciones','cotizacion')")->fetchAll(PDO::FETCH_COLUMN);
    $tablaCab = in_array('cotizaciones', $tablas, true) ? 'cotizaciones' : (in_array('cotizacion', $tablas, true) ? 'cotizacion' : null);
    if (!$tablaCab) throw new Exception('No existe tabla de cotizaciones.');

    $stmt = $pdo->prepare("SELECT id, nombre_cliente, fecha, total FROM $tablaCab WHERE id = ?");
    $stmt->execute([$id]);
    $cot = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$cot) {
        http_response_code(404);
        echo 'Factura no encontrada.';
        exit;
    }

    $stmtDet = $pdo->prepare("SELECT d.cantidad, d.precio_linea, e.sku, e.marca, e.modelo, e.categoria, e.precio_unitario
                              FROM detalles_cotizacion d
                              LEFT JOIN equipos e ON e.id = d.equipo_id
                              WHERE d.cotizacion_id = ?");
    $stmtDet->execute([$id]);
    $detalles = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

    $cliente = htmlspecialchars($cot['nombre_cliente'] ?: 'Consumidor Final', ENT_QUOTES, 'UTF-8');
    $fecha = htmlspecialchars($cot['fecha'] ?: '', ENT_QUOTES, 'UTF-8');
    $total = (float)$cot['total'];

    $filas = '';
    $subtotalCalc = 0;
    foreach ($detalles as $d) {
        $nombre = htmlspecialchars(trim(($d['marca'] ?? '') . ' ' . ($d['modelo'] ?? '')), ENT_QUOTES, 'UTF-8');
        $sku = htmlspecialchars($d['sku'] ?? '-', ENT_QUOTES, 'UTF-8');
        $cat = htmlspecialchars($d['categoria'] ?? '-', ENT_QUOTES, 'UTF-8');
        $cant = (int)$d['cantidad'];
        $precio = (float)($d['precio_unitario'] ?? ($cant ? $d['precio_linea'] / $cant : 0));
        $linea = (float)$d['precio_linea'];
        $subtotalCalc += $linea;
        $filas .= "<tr>
            <td>{$sku}</td>
            <td>{$cat}</td>
            <td>{$nombre}</td>
            <td class='num'>{$cant}</td>
            <td class='num'>$" . number_format($precio, 2) . "</td>
            <td class='num'>$" . number_format($linea, 2) . "</td>
        </tr>";
    }
    if ($filas === '') {
        $filas = "<tr><td colspan='6' style='text-align:center;color:#777'>Sin detalles</td></tr>";
    }

    $facturaN = str_pad((string)$cot['id'], 6, '0', STR_PAD_LEFT);
    $subtotalCalcFmt = number_format($subtotalCalc, 2);
    $totalFmt = number_format($total, 2);

    $html = "<!DOCTYPE html>
<html lang='es'>
<head>
<meta charset='UTF-8'>
<style>
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #222; margin: 24px; }
  .header { border-bottom: 3px solid #005a2b; padding-bottom: 12px; margin-bottom: 18px; }
  .brand { font-size: 24px; font-weight: bold; color: #005a2b; }
  .sub { color: #666; font-size: 11px; }
  .factura-box { float: right; text-align: right; }
  .factura-box .title { font-size: 20px; font-weight: bold; color: #005a2b; }
  .meta { margin: 18px 0; width: 100%; }
  .meta td { padding: 4px 6px; vertical-align: top; }
  .meta .label { color: #666; width: 120px; }
  table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
  table.items th { background: #005a2b; color: #fff; padding: 8px 6px; text-align: left; font-size: 11px; }
  table.items td { border-bottom: 1px solid #ddd; padding: 7px 6px; }
  table.items tr:nth-child(even) td { background: #f7faf7; }
  .num { text-align: right; }
  .totals { width: 280px; margin-left: auto; margin-top: 16px; border-collapse: collapse; }
  .totals td { padding: 6px 8px; }
  .totals .label { text-align: right; color: #555; }
  .totals .value { text-align: right; font-weight: bold; }
  .totals .grand { background: #005a2b; color: #fff; font-size: 14px; }
  .footer { margin-top: 40px; padding-top: 10px; border-top: 1px solid #ccc; color: #777; font-size: 10px; text-align: center; }
</style>
</head>
<body>
  <div class='header'>
    <div class='factura-box'>
      <div class='title'>FACTURA</div>
      <div><strong>No.</strong> {$facturaN}</div>
      <div><strong>Fecha:</strong> {$fecha}</div>
    </div>
    <div class='brand'>CotizaTech ESPE</div>
    <div class='sub'>Sistema de Cotizaciones y Facturación</div>
    <div class='sub'>Universidad de las Fuerzas Armadas ESPE</div>
  </div>

  <table class='meta'>
    <tr>
      <td class='label'><strong>Cliente:</strong></td>
      <td>{$cliente}</td>
    </tr>
    <tr>
      <td class='label'><strong>Estado:</strong></td>
      <td>Emitida</td>
    </tr>
  </table>

  <table class='items'>
    <thead>
      <tr>
        <th>SKU</th>
        <th>Categoría</th>
        <th>Equipo</th>
        <th class='num'>Cant.</th>
        <th class='num'>P. Unit.</th>
        <th class='num'>Subtotal</th>
      </tr>
    </thead>
    <tbody>
      {$filas}
    </tbody>
  </table>

  <table class='totals'>
    <tr>
      <td class='label'>Subtotal:</td>
      <td class='value'>$ {$subtotalCalcFmt}</td>
    </tr>
    <tr class='grand'>
      <td class='label' style='color:#fff;'>TOTAL:</td>
      <td class='value'>$ {$totalFmt}</td>
    </tr>
  </table>

  <div class='footer'>
    Documento generado por CotizaTech ESPE &middot; Factura #{$facturaN}
  </div>
</body>
</html>";

    $options = new Options();
    $options->set('isRemoteEnabled', false);
    $options->set('defaultFont', 'DejaVu Sans');
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream("factura_{$facturaN}.pdf", ['Attachment' => false]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Error al generar factura PDF: ' . $e->getMessage();
}
