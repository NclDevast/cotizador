<?php 

    require_once '../database/conexion.php';
    

    //2. Cabecera Http: le indicamos al cliente el tipo de formato que vamos a trabajar

    header('content-Type: application/json');

    //capturamos el verbo http y detectamos el método de  petición GEGT,POST,PUT,DELETE

    $method = $_SERVER['REQUEST_METHOD'];

    // vamos a enrutar las operaciones CRUD basdas en en los verbos http 

    if($method === 'GET'){
        // lógica para obtener equipos
        $stmt= $pdo->query("SELECT * FROM equipos ORDER BY id DESC");
        // convertimos el reultado en un array asociativo en un string en json y lo devolvemos 
        echo json_encode($stmt->fetchAll());
        
    }elseif($method === 'POST'){
        // lógica para crear un nuevo equipo
        $d = json_decode(file_get_contents('php://input'),true);

        $stmt= $pdo->prepare("INSERT INTO equipos(sku,categoria,marca,modelo,precio_unitario,stock)VALUES(?,?,?,?,?,?)");  
        //ejecutamos los valores exactos en el mismo orden
        $stmt->execute([$d['sku'],$d['categoria'],$d['marca'],$d['modelo'],$d['precio_unitario'],$d['stock']]);

        echo json_encode(['estado' => 'exito']);


    }elseif($method === 'PUT'){
        // lógica para actualizar un equipo
        $d = json_decode(file_get_contents('php://input'),true);
        $stmt= $pdo->prepare("UPDATE equipos SET sku=?,categoria=?,marca=?,modelo=?,precio_unitario=?,stock=? WHERE id=?");
        
        $stmt->execute([$d['sku'],$d['categoria'],$d['marca'],$d['modelo'],$d['precio_unitario'],$d['stock'],$d['id']]);
        echo json_encode(['estado' => 'exito']);

    }elseif($method === 'DELETE'){
        // lógica para eliminar un equipo
        $id = $_GET['id'] ?? null;
        if (!$id) {
            $d = json_decode(file_get_contents('php://input'), true);
            $id = $d['id'] ?? null;
        }
        if (!$id) {
            http_response_code(400);
            echo json_encode(['estado' => 'error', 'mensaje' => 'ID requerido']);
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM equipos WHERE id=?");
        $stmt->execute([$id]);
        echo json_encode(['estado' => 'exito']);
    }


?>