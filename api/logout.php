<?php
session_start();


//destruccion de las variables de sesion

$_SESSION = array();

session_destroy();

// redirigir al login

header("Location: ../index.html");
exit;


?>