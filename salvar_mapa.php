<?php
session_start();
include "conexao.php";

if (!isset($_SESSION['id'])) {
    header("Location: login.html");
    exit;
}

$userId = $_SESSION['id'];
$nome_mapa = $_POST['nome_mapa'];

$arquivo = $_FILES['imagem_mapa'];
$pasta = 'uploads/';
$nomeArquivo = time() . '_' . basename($arquivo['name']);
$destino = $pasta . $nomeArquivo;

if (move_uploaded_file($arquivo['tmp_name'], $destino)) {
    $sql = "INSERT INTO mapas (usuario_id, nome_mapa, imagem_mapa) VALUES ($userId, '$nome_mapa', '$destino')";
    if (mysqli_query($conn, $sql)) {
        header("Location: paineluser.php");
        exit;
    } else {
        echo "Erro ao cadastrar mapa: " . mysqli_error($conn);
    }
} else {
    echo "Erro ao enviar arquivo!";
}
?>
