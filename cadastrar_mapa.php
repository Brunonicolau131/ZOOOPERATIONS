<?php
session_start();
if (!isset($_SESSION['id'])) {
    header("Location: login.html");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Cadastrar Novo Mapa</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<h1>Cadastrar Novo Mapa</h1>

<form action="salvar_mapa.php" method="post" enctype="multipart/form-data">
    <label for="nome_mapa">Nome do Mapa:</label>
    <input type="text" id="nome_mapa" name="nome_mapa" required>

    <label for="imagem_mapa">Imagem do Mapa:</label>
    <input type="file" id="imagem_mapa" name="imagem_mapa" accept="image/*" required>

    <button type="submit">Cadastrar Mapa</button>
</form>
</body>
</html>
