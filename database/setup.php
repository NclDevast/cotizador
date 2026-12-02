<?php
require_once __DIR__ . '/conexion.php';

try {
    // Crear tablas en Oracle (idempotente)
    $ddl = [
        "BEGIN EXECUTE IMMEDIATE 'DROP TABLE DETALLES_COTIZACION PURGE'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;",
        "BEGIN EXECUTE IMMEDIATE 'DROP TABLE COTIZACIONES PURGE'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;",
        "BEGIN EXECUTE IMMEDIATE 'DROP TABLE EQUIPOS PURGE'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;",
        "BEGIN EXECUTE IMMEDIATE 'DROP TABLE USUARIOS PURGE'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;",
        "BEGIN EXECUTE IMMEDIATE 'DROP SEQUENCE DETALLES_COTIZACION_SEQ'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -2289 THEN RAISE; END IF; END;",
        "BEGIN EXECUTE IMMEDIATE 'DROP SEQUENCE COTIZACIONES_SEQ'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -2289 THEN RAISE; END IF; END;",
        "BEGIN EXECUTE IMMEDIATE 'DROP SEQUENCE EQUIPOS_SEQ'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -2289 THEN RAISE; END IF; END;",
        "BEGIN EXECUTE IMMEDIATE 'DROP SEQUENCE USUARIOS_SEQ'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -2289 THEN RAISE; END IF; END;",

        "CREATE TABLE USUARIOS (
            ID NUMBER PRIMARY KEY,
            EMAIL VARCHAR2(255) NOT NULL UNIQUE,
            PASSWORD VARCHAR2(255) NOT NULL
        )",
        "CREATE SEQUENCE USUARIOS_SEQ START WITH 1 INCREMENT BY 1 NOCACHE",
        "CREATE OR REPLACE TRIGGER USUARIOS_BI BEFORE INSERT ON USUARIOS
         FOR EACH ROW WHEN (NEW.ID IS NULL)
         BEGIN SELECT USUARIOS_SEQ.NEXTVAL INTO :NEW.ID FROM DUAL; END;",

        "CREATE TABLE EQUIPOS (
            ID NUMBER PRIMARY KEY,
            SKU VARCHAR2(50) NOT NULL UNIQUE,
            CATEGORIA VARCHAR2(100) NOT NULL,
            MARCA VARCHAR2(100) NOT NULL,
            MODELO VARCHAR2(200) NOT NULL,
            PRECIO_UNITARIO NUMBER(10,2) NOT NULL,
            STOCK NUMBER(10) NOT NULL
        )",
        "CREATE SEQUENCE EQUIPOS_SEQ START WITH 1 INCREMENT BY 1 NOCACHE",
        "CREATE OR REPLACE TRIGGER EQUIPOS_BI BEFORE INSERT ON EQUIPOS
         FOR EACH ROW WHEN (NEW.ID IS NULL)
         BEGIN SELECT EQUIPOS_SEQ.NEXTVAL INTO :NEW.ID FROM DUAL; END;",

        "CREATE TABLE COTIZACIONES (
            ID NUMBER PRIMARY KEY,
            NOMBRE_CLIENTE VARCHAR2(255) DEFAULT 'Consumidor Final',
            FECHA TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            TOTAL NUMBER(12,2) DEFAULT 0 NOT NULL
        )",
        "CREATE SEQUENCE COTIZACIONES_SEQ START WITH 1 INCREMENT BY 1 NOCACHE",
        "CREATE OR REPLACE TRIGGER COTIZACIONES_BI BEFORE INSERT ON COTIZACIONES
         FOR EACH ROW WHEN (NEW.ID IS NULL)
         BEGIN SELECT COTIZACIONES_SEQ.NEXTVAL INTO :NEW.ID FROM DUAL; END;",

        "CREATE TABLE DETALLES_COTIZACION (
            ID NUMBER PRIMARY KEY,
            COTIZACION_ID NUMBER NOT NULL,
            EQUIPO_ID NUMBER,
            CANTIDAD NUMBER(10) NOT NULL,
            PRECIO_LINEA NUMBER(12,2) NOT NULL,
            CONSTRAINT FK_DET_COT FOREIGN KEY (COTIZACION_ID) REFERENCES COTIZACIONES(ID),
            CONSTRAINT FK_DET_EQ FOREIGN KEY (EQUIPO_ID) REFERENCES EQUIPOS(ID)
        )",
        "CREATE SEQUENCE DETALLES_COTIZACION_SEQ START WITH 1 INCREMENT BY 1 NOCACHE",
        "CREATE OR REPLACE TRIGGER DETALLES_COTIZACION_BI BEFORE INSERT ON DETALLES_COTIZACION
         FOR EACH ROW WHEN (NEW.ID IS NULL)
         BEGIN SELECT DETALLES_COTIZACION_SEQ.NEXTVAL INTO :NEW.ID FROM DUAL; END;",
    ];

    foreach ($ddl as $sql) {
        $pdo->exec($sql);
    }

    // Datos coherentes
    $passHash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO usuarios (email, password) VALUES (?, ?)");
    $stmt->execute(['admin@administrador.com', $passHash]);

    $equipos = [
        ['LAP-001','Laptop','Dell','Latitude 5440 i5 16GB 512GB', 950.00, 12],
        ['LAP-002','Laptop','HP','ProBook 450 G10 i7 16GB 1TB', 1150.00, 8],
        ['LAP-003','Laptop','Lenovo','ThinkPad E14 Ryzen 7 16GB 512GB', 980.00, 10],
        ['MON-001','Monitor','Samsung','27" IPS Full HD', 220.00, 20],
        ['MON-002','Monitor','LG','24" IPS 75Hz', 180.00, 15],
        ['RAM-001','Memoria RAM','Kingston','Fury 16GB DDR4 3200MHz', 55.00, 30],
        ['RAM-002','Memoria RAM','Corsair','Vengeance 32GB DDR5 5600MHz', 120.00, 18],
        ['ALM-001','Almacenamiento','Kingston','NV2 1TB NVMe SSD', 75.00, 25],
        ['ALM-002','Almacenamiento','Samsung','980 Pro 1TB NVMe SSD', 110.00, 14],
        ['RED-001','Redes','TP-Link','Archer AX23 WiFi 6 Router', 89.00, 16],
    ];
    $stmt = $pdo->prepare("INSERT INTO equipos (sku, categoria, marca, modelo, precio_unitario, stock) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($equipos as $e) {
        $stmt->execute($e);
    }

    $stmt = $pdo->prepare("INSERT INTO cotizaciones (nombre_cliente, total) VALUES (?, ?)");
    $stmt->execute(['Universidad ESPE - Dpto. Sistemas', 1375.00]);
    $cotId = (int)$pdo->query("SELECT cotizaciones_seq.CURRVAL FROM dual")->fetchColumn();
    $det = $pdo->prepare("INSERT INTO detalles_cotizacion (cotizacion_id, equipo_id, cantidad, precio_linea) VALUES (?, ?, ?, ?)");
    $det->execute([$cotId, 1, 1, 950.00]);
    $det->execute([$cotId, 4, 1, 220.00]);
    $det->execute([$cotId, 6, 1, 55.00]);
    $det->execute([$cotId, 8, 2, 150.00]);

    echo "Base de datos Oracle inicializada correctamente.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
