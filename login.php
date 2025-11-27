<?php
session_start();
include "conexao.php";

// Recebe dados do formulário
$usuario = $_POST['usuario'];
$senha = $_POST['senha'];

// Consulta pelo nome do usuário
$sql = "SELECT * FROM usuarios WHERE nome='$usuario'";
$result = mysqli_query($conn, $sql);

// Verifica se encontrou usuário
if ($result && mysqli_num_rows($result) > 0) {
    $dados = mysqli_fetch_assoc($result);

    // Verifica senha
    if (password_verify($senha, $dados['senha'])) {
        // SALVA O ID do usuário na sessão (isso estava faltando)
        $_SESSION['id'] = $dados['id'];
        $_SESSION['usuario'] = $dados['nome'];
        header("Location: paineluser.php");
        exit;
    } else {
        echo "<script>alert('Senha incorreta!'); window.history.back();</script>";
    }
} else {
    echo "<script>alert('Usuário não encontrado!'); window.history.back();</script>";
}
?>
