<?php
session_start();
include "conexao.php";

// Verifica login
if (!isset($_SESSION['id'])) {
    echo json_encode(['success'=>false,'error'=>'Usuário não logado']);
    exit;
}

$userId = $_SESSION['id'];


$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success'=>false,'error'=>'Dados inválidos']);
    exit;
}

$nomeRota   = $data['nomeRota'] ?? '';
$animalA    = $data['animalA'] ?? '';
$alimentoA  = $data['alimentoA'] ?? '';
$animalB    = $data['animalB'] ?? '';
$alimentoB  = $data['alimentoB'] ?? '';
$distancia  = $data['distancia'] ?? 0;
$pontos     = json_encode($data['pontos'] ?? []); 
$caminhoSVG = $data['caminhoSVG'] ?? '';
$mapaId     = $data['mapaId'] ?? 0;


if (!$nomeRota || !$animalA || !$animalB || !$alimentoA || !$alimentoB || !$distancia || !$mapaId) {
    echo json_encode(['success'=>false,'error'=>'Todos os campos são obrigatórios']);
    exit;
}


$stmt = $conn->prepare(
    "INSERT INTO rotas 
    (nome_rota, animalA, alimentoA, animalB, alimentoB, distancia, pontos, caminho_svg, usuario_id, mapa_id) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
);

if (!$stmt) {
    echo json_encode(['success'=>false,'error'=>$conn->error]);
    exit;
}

$stmt->bind_param(
    "ssssssdssi",
    $nomeRota,
    $animalA,
    $alimentoA,
    $animalB,
    $alimentoB,
    $distancia,
    $pontos,
    $caminhoSVG,
    $userId,
    $mapaId
);

if ($stmt->execute()) {
    echo json_encode(['success'=>true, 'rotaId'=>$stmt->insert_id]);
} else {
    echo json_encode(['success'=>false,'error'=>$stmt->error]);
}
