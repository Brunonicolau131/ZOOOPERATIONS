<?php
include "conexao.php";

// Receber dados do formulário
$nome = mysqli_real_escape_string($conn, $_POST['nome']);
$endereco = mysqli_real_escape_string($conn, $_POST['endereco']);
$senha = $_POST['senha'];
$confirmar = $_POST['confirmar_senha'];


// Verificar se as senhas conferem
if ($senha != $confirmar) {
    echo "<script>alert('Senhas não conferem!'); window.history.back();</script>";
    exit;
}

// Criptografar senha
$senha_hash = password_hash($senha, PASSWORD_DEFAULT);

// Inserir no banco
$sql = "INSERT INTO usuarios (nome, endereco, senha) VALUES ('$nome', '$endereco', '$senha_hash')";

if (mysqli_query($conn, $sql)) {
    echo "<script>alert('Usuário cadastrado com sucesso!'); window.location='login.html';</script>";
} else {
    echo "<script>alert('Erro ao cadastrar: ".mysqli_error($conn)."'); window.history.back();</script>";
}
?>
