<?php
require_once __DIR__ . '/../database/conexion.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

try {
    $spreadsheet = new Spreadsheet();
    $spreadsheet->getProperties()
        ->setCreator('CotizaTech ESPE')
        ->setTitle('Reporte de Cotizaciones');

    // Hoja 1: Cotizaciones
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Cotizaciones');

    $headers = ['ID', 'Cliente', 'Fecha', 'Total ($)'];
    $col = 'A';
    foreach ($headers as $h) {
        $sheet->setCellValue($col . '1', $h);
        $col++;
    }
    $sheet->getStyle('A1:D1')->applyFromArray([
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '005A2B']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ]);

    $rows = $pdo->query("SELECT id, nombre_cliente, TO_CHAR(fecha, 'YYYY-MM-DD HH24:MI:SS') AS fecha, total FROM cotizaciones ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $rowNum = 2;
    $totalGeneral = 0;
    foreach ($rows as $r) {
        $sheet->setCellValue('A' . $rowNum, $r['id']);
        $sheet->setCellValue('B' . $rowNum, $r['nombre_cliente']);
        $sheet->setCellValue('C' . $rowNum, $r['fecha']);
        $sheet->setCellValue('D' . $rowNum, (float)$r['total']);
        $sheet->getStyle('D' . $rowNum)->getNumberFormat()->setFormatCode('#,##0.00');
        $totalGeneral += (float)$r['total'];
        $rowNum++;
    }

    if ($rowNum > 2) {
        $sheet->setCellValue('C' . $rowNum, 'TOTAL GENERAL');
        $sheet->setCellValue('D' . $rowNum, $totalGeneral);
        $sheet->getStyle("C{$rowNum}:D{$rowNum}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8F5E9']],
        ]);
        $sheet->getStyle('D' . $rowNum)->getNumberFormat()->setFormatCode('#,##0.00');
    }

    foreach (['A' => 10, 'B' => 35, 'C' => 22, 'D' => 15] as $c => $w) {
        $sheet->getColumnDimension($c)->setWidth($w);
    }
    $sheet->getStyle('A1:D' . max(1, $rowNum))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

    // Hoja 2: Detalle
    $sheet2 = $spreadsheet->createSheet();
    $sheet2->setTitle('Detalle');
    $headers2 = ['Cotización', 'Cliente', 'Fecha', 'SKU', 'Equipo', 'Cantidad', 'Precio Línea ($)'];
    $col = 'A';
    foreach ($headers2 as $h) {
        $sheet2->setCellValue($col . '1', $h);
        $col++;
    }
    $sheet2->getStyle('A1:G1')->applyFromArray([
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '005A2B']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ]);

    $sql = "SELECT c.id AS cotizacion_id, c.nombre_cliente, TO_CHAR(c.fecha, 'YYYY-MM-DD HH24:MI:SS') AS fecha,
                   e.sku, e.marca, e.modelo, d.cantidad, d.precio_linea
            FROM detalles_cotizacion d
            INNER JOIN cotizaciones c ON c.id = d.cotizacion_id
            LEFT JOIN equipos e ON e.id = d.equipo_id
            ORDER BY c.id DESC, d.id ASC";
    $det = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $r2 = 2;
    foreach ($det as $drow) {
        $sheet2->setCellValue('A' . $r2, $drow['cotizacion_id']);
        $sheet2->setCellValue('B' . $r2, $drow['nombre_cliente']);
        $sheet2->setCellValue('C' . $r2, $drow['fecha']);
        $sheet2->setCellValue('D' . $r2, $drow['sku'] ?? '');
        $sheet2->setCellValue('E' . $r2, trim(($drow['marca'] ?? '') . ' ' . ($drow['modelo'] ?? '')));
        $sheet2->setCellValue('F' . $r2, (int)$drow['cantidad']);
        $sheet2->setCellValue('G' . $r2, (float)$drow['precio_linea']);
        $sheet2->getStyle('G' . $r2)->getNumberFormat()->setFormatCode('#,##0.00');
        $r2++;
    }
    foreach (['A' => 12, 'B' => 30, 'C' => 20, 'D' => 16, 'E' => 35, 'F' => 10, 'G' => 15] as $c => $w) {
        $sheet2->getColumnDimension($c)->setWidth($w);
    }
    $sheet2->getStyle('A1:G' . max(1, $r2))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

    $spreadsheet->setActiveSheetIndex(0);

    $filename = 'reporte_cotizaciones_' . date('Ymd_His') . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Error al generar Excel: ' . $e->getMessage();
}
