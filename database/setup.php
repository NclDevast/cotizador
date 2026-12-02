<?php
require_once 'conexion.php';

try {
    // 1. Crear tablas
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INTEGER PRIMARY KEY AUTOINCREMENT, 
        email TEXT UNIQUE, 
        password TEXT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS equipos (
        id INTEGER PRIMARY KEY AUTOINCREMENT, 
        sku TEXT UNIQUE, 
        categoria TEXT, 
        marca TEXT, 
        modelo TEXT, 
        precio_unitario REAL, 
        stock INTEGER
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS cotizacion (
        id INTEGER PRIMARY KEY AUTOINCREMENT, 
        nombre_cliente TEXT, 
        fecha DATETIME DEFAULT CURRENT_TIMESTAMP, 
        total REAL
    )");

    // Corregido: cotizacion_id y referencia a la tabla cotizacion (singular)
    $pdo->exec("CREATE TABLE IF NOT EXISTS detalles_cotizacion (
        id INTEGER PRIMARY KEY AUTOINCREMENT, 
        cotizacion_id INTEGER, 
        equipo_id INTEGER, 
        cantidad INTEGER, 
        precio_linea REAL,
        FOREIGN KEY(cotizacion_id) REFERENCES cotizacion(id)
    )");

    // 2. Insertar usuario administrador por defecto
    $pass_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->exec("INSERT OR IGNORE INTO usuarios(email, password) VALUES('admin@administrador.com', '$pass_hash')");

    // 3. SKUs únicos para evitar conflictos con la restricción UNIQUE
    $equipos = [
        ['COMP-001', 'Laptop', 'Dell', 'Latitude 3420 Core i5', 850.00, 15],
        ['COMP-002', 'Laptop', 'Dell', 'Latitude 3420 Core i5', 850.00, 15],
        ['COMP-003', 'Laptop', 'Dell', 'Latitude 3420 Core i5', 850.00, 15],
        ['COMP-004', 'Laptop', 'Dell', 'Latitude 3420 Core i5', 850.00, 15],
        ['COMP-005', 'Laptop', 'Dell', 'Latitude 3420 Core i5', 850.00, 15],
        ['COMP-006', 'Laptop', 'Dell', 'Latitude 3420 Core i5', 850.00, 15],
        ['COMP-007', 'Laptop', 'Dell', 'Latitude 3420 Core i5', 850.00, 15],
    ];

    // Corregido: INSERT OR IGNORE (eliminada la 'n' extra)
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO equipos(sku, categoria, marca, modelo, precio_unitario, stock) VALUES(?,?,?,?,?,?)");
    
    foreach ($equipos as $eq) {
        $stmt->execute($eq);
    }

    echo "Base de datos inicializada correctamente.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>