<?php
//api/auth.php
session_start();
require_once '../database/conexion.php';
header('Content-Type: application/json; charset=utf-8');

$datos = json_decode(file_get_contents('php://input'),true);

$email = $datos['email'];
$password = $datos['password'];

$stmt = $pdo->prepare("SELECT id, password FROM usuarios WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if($user && password_verify($password, $user['password'])){
    $_SESSION['admin_id'] = $user['id'];
    echo json_encode(['estado' => 'exitoso']);
}
else{
    http_response_code(401);
    echo json_encode(['estado' => 'error', 'mensaje' => 'Credenciales Invalidas']);
}


?>