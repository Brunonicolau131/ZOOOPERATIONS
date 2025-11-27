<?php
include "conexao.php";
session_start(); // se quiser associar ao usuário atual: $_SESSION['id']

$nome = mysqli_real_escape_string($conn, $_POST['nome']);
$coords = $_POST['coordenadas'] ?? '[]';

// tratar upload
if (!isset($_FILES['imagem'])) { die("Arquivo não enviado"); }

$folder = "uploads/";
if (!is_dir($folder)) mkdir($folder, 0777, true);

$arquivo = basename($_FILES['imagem']['name']);
$ext = pathinfo($arquivo, PATHINFO_EXTENSION);
$novoNome = uniqid('map_') . "." . $ext;
$destino = $folder . $novoNome;

if (move_uploaded_file($_FILES['imagem']['tmp_name'], $destino)) {
    // opcional: obter dimensões originais
    $size = getimagesize($destino);
    $larg = $size[0] ?? 1000;
    $alt = $size[1] ?? 600;

    // user_id se você usa sessão
    $userId = $_SESSION['id'] ?? NULL;

    $sql = "INSERT INTO mapas (user_id, nome, arquivo, largura, altura) VALUES ('$userId', '$nome', '$destino', '$larg', '$alt')";
    if (mysqli_query($conn, $sql)) {
        $mapa_id = mysqli_insert_id($conn);
        // salvar pontos como animais OPICIONAL: podemos salvar pontos em animais ou deixar apenas em rotas
        // Neste passo apenas salvamos o mapa; coordenadas podem ser salvas em rotas/animais depois.
        // Se você quiser salvar os pontos como animais já aqui, descomente:
        $coordsArr = json_decode($coords, true);
        if (is_array($coordsArr)) {
            foreach ($coordsArr as $c) {
                $x = $c['x']; $y = $c['y'];
                $ins = "INSERT INTO animais (mapa_id, nome, alimento, x_percent, y_percent) VALUES ('$mapa_id','','','$x','$y')";
                mysqli_query($conn, $ins);
            }
        }

        echo "<script>alert('Mapa salvo!');window.location='paineluser.php';</script>";
        exit;
    } else {
        echo "Erro DB: " . mysqli_error($conn);
    }
} else {
    echo "Erro ao mover arquivo.";
}
?>
