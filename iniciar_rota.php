<?php
session_start();
include "conexao.php";

// Verifica login
if (!isset($_SESSION['id'])) {
    header("Location: login.html");
    exit;
}

$userId = $_SESSION['id'];

// Pega mapas do usuário
$res = mysqli_query($conn, "SELECT * FROM mapas WHERE usuario_id = $userId");
$maps = [];
while ($r = mysqli_fetch_assoc($res)) $maps[] = $r;

// Se não houver mapas, redireciona para cadastrar mapa
if (count($maps) === 0) {
    header("Location: cadastrar_mapa.php");
    exit;
}

// Pega todos os alimentos únicos das rotas do usuário
$alimentosRes = mysqli_query($conn, "SELECT DISTINCT alimento_a AS alimento FROM rotas WHERE usuario_id = $userId
                                     UNION
                                     SELECT DISTINCT alimento_b AS alimento FROM rotas WHERE usuario_id = $userId");
$alimentos = [];
while($row = mysqli_fetch_assoc($alimentosRes)) $alimentos[] = $row['alimento'];

// Pega todos os animais do usuário (para ponto de partida)
$animaisRes = mysqli_query($conn, "SELECT DISTINCT animal_a AS animal FROM rotas WHERE usuario_id = $userId
                                   UNION
                                   SELECT DISTINCT animal_b AS animal FROM rotas WHERE usuario_id = $userId");
$animais = [];
while($row = mysqli_fetch_assoc($animaisRes)) $animais[] = $row['animal'];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Iniciar Rota - ZOO Operations</title>
<link rel="stylesheet" href="style.css">
<style>
body { font-family: Arial,sans-serif; background:#f4f4f4; margin:0; padding:0; }
.painel-header { background:#2c3e50; color:#fff; padding:15px; display:flex; justify-content:space-between; align-items:center;}
.painel-header a { color:#fff; text-decoration:none; padding:5px 10px; background:#e74c3c; border-radius:4px;}
.mapa-container { margin:20px; }
#coordenadas { background:#fff; padding:10px; border-radius:6px; margin-top:15px; }
select, button { padding:5px; margin:5px 0; }
.linha { stroke:red; stroke-width:4; fill:none; stroke-dasharray:15 10; }
</style>
</head>
<body>

<header class="painel-header">
<h1>ZOO <span>Operations</span></h1>
<a href="logout.php">Sair</a>
</header>

<main class="painel-main">

<section class="mapa-container">
<h2>Mapa do Zoológico</h2>
<svg id="mapa" viewBox="0 0 1000 600" preserveAspectRatio="xMidYMid meet" style="width:100%; height:auto; cursor:crosshair; background:#ddd; border-radius:8px; box-shadow:0 0 10px rgba(0,0,0,0.2);">
  <image href="<?= htmlspecialchars($maps[0]['imagem_mapa']) ?>" width="1000" height="600" />
  <path id="rotaDesenhada" class="linha"/>
</svg>

<div id="controles">
<label for="alimentoSelect">Selecione o alimento:</label>
<select id="alimentoSelect">
  <option value="">-- Escolha --</option>
  <?php foreach($alimentos as $a): ?>
  <option value="<?= htmlspecialchars($a) ?>"><?= htmlspecialchars($a) ?></option>
  <?php endforeach; ?>
</select>

<label for="pontoPartidaSelect">Selecione o ponto de partida:</label>
<select id="pontoPartidaSelect">
  <option value="">-- Escolha --</option>
  <?php foreach($animais as $a): ?>
  <option value="<?= htmlspecialchars($a) ?>"><?= htmlspecialchars($a) ?></option>
  <?php endforeach; ?>
</select>

<button id="btnGerarRota">Gerar Rota</button>
</div>

<div id="coordenadas">
<h3>Coordenadas da Rota</h3>
<div id="listaCoordenadas">Nenhum ponto adicionado ainda.</div>
<h3 style="margin-top:10px;">Código do Caminho SVG:</h3>
<div id="codigoPath">d=""</div>
</div>
</section>

</main>

<script>
const svg = document.getElementById('mapa');
const path = document.getElementById('rotaDesenhada');
const lista = document.getElementById('listaCoordenadas');
const codigoPath = document.getElementById('codigoPath');
const btnGerarRota = document.getElementById('btnGerarRota');
const alimentoSelect = document.getElementById('alimentoSelect');
const pontoPartidaSelect = document.getElementById('pontoPartidaSelect');

function desenharRota(pontos) {
    // Limpa SVG
    path.setAttribute('d', '');
    document.querySelectorAll('.rotaPonto').forEach(c => c.remove());

    if(pontos.length === 0) return;

    // Desenha path
    let d = `M ${pontos[0][0]} ${pontos[0][1]}`;
    for(let i = 1; i < pontos.length; i++) {
        d += ` L ${pontos[i][0]} ${pontos[i][1]}`;
    }
    path.setAttribute('d', d);

    // Desenha círculos
    pontos.forEach(p => {
        const circle = document.createElementNS("http://www.w3.org/2000/svg","circle");
        circle.setAttribute("cx", p[0]);
        circle.setAttribute("cy", p[1]);
        circle.setAttribute("r", 6);
        circle.setAttribute("fill", "blue");
        circle.classList.add('rotaPonto');
        svg.appendChild(circle);
    });

    // Atualiza lista de coordenadas e código path
    lista.innerHTML = pontos.map((p,i)=>`Ponto ${i+1}: X=${p[0]}, Y=${p[1]}`).join('<br>');
    codigoPath.textContent = `d="${d}"`;
}

// Evento gerar rota
btnGerarRota.addEventListener('click', () => {
    const alimento = alimentoSelect.value;
    const pontoPartida = pontoPartidaSelect.value;
    if(!alimento || !pontoPartida) {
        alert("Escolha alimento e ponto de partida!");
        return;
    }

    fetch('gerar_rota.php', {
        method:'POST',
        headers: { 'Content-Type':'application/json' },
        body: JSON.stringify({ alimento, pontoPartida })
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            desenharRota(data.pontos);
        } else {
            alert("Erro: "+data.error);
        }
    });
});
</script>

</body>
</html>
