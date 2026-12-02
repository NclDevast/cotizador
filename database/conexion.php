<?php

$db_file = __DIR__.'/cotizatech.sqlite';

try{
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

}catch(PDOException $e){
    die(json_encode(['estado' => 'error', 'mensaje' => 'Error BD: ' . $e->getMessage()]));
}

?>