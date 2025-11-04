<?php
session_start();
require 'db.php';

// Verifica se o método é POST (para evitar acessos diretos)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

$usuario = $_POST['usuario'] ?? '';
$senha = $_POST['senha'] ?? '';

$stmt = $pdo->prepare("SELECT id, nome, email, senha, nivel_acesso FROM usuarios WHERE email = ? OR nome = ? LIMIT 1");
$stmt->execute([$usuario, $usuario]);
$user = $stmt->fetch();

if ($user && password_verify($senha, $user['senha'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_nome'] = $user['nome'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['nivel_acesso'] = $user['nivel_acesso'];
    $_SESSION['logado'] = true;
    header('Location: paineluser.html');
    exit;
} else {
    header('Location: login.html?erro=1');
    exit;
}
