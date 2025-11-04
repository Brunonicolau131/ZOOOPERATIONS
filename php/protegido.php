<?php
// protegido.php
session_start();

// Verifica se está logado
if (empty($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    // Não autorizado
    header('Location: login.html');
    exit;
}

// Usuário autorizado, pode pegar $_SESSION['user_nome'], $_SESSION['nivel_acesso'], etc.
?>
<!DOCTYPE html>
<html lang="pt-br">
<head><meta charset="utf-8"><title>Página Protegida</title></head>
<body>
  <h1>Bem-vindo, <?= htmlspecialchars($_SESSION['user_nome']) ?>!</h1>
  <p>Nível de acesso: <?= htmlspecialchars($_SESSION['nivel_acesso']) ?></p>

  <p><a href="logout.php">Sair</a></p>
</body>
</html>
