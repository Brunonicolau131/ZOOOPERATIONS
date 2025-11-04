<?php
require 'db.php';

$nome = 'Bruno Teste';
$email = 'bruno@exemplo.com';
$senha_plain = 'SenhaSegura123'; 

$senha_hash = password_hash($senha_plain, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, nivel_acesso) VALUES (?, ?, ?, ?)");
$stmt->execute([$nome, $email, $senha_hash, 'operador']);

echo "Usuário criado com sucesso.";
