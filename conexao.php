<?php
$servidor = "localhost";
$usuario = "root";
$senha = "";
$database = "sql_zoooperations"; // seu banco de dados

$conn = mysqli_connect($servidor, $usuario, $senha, $database);

if (!$conn) {
    die("Erro na conexão: " . mysqli_connect_error());
}
?>
