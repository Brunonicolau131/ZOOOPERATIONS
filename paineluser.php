<?php
// paineluser.php (arquivo único: painel + endpoints salvar_rota & gerar_rota)
// Salve em: C:\xampp\htdocs\zoo_operations\paineluser.php

session_start();
include "conexao.php";
header('X-Content-Type-Options: nosniff');

// ----------------- ENDPOINT: list_values (GET) -----------------
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'list_values') {
    header('Content-Type: application/json; charset=utf-8');
    if (!isset($_SESSION['id'])) {
        echo json_encode(['success'=>false,'error'=>'Usuário não logado']);
        exit;
    }
    $userId = (int) $_SESSION['id'];

    // alimentos (distinct)
    $alimentosRes = mysqli_query($conn, "
        SELECT DISTINCT alimentoA AS alimento FROM rotas WHERE usuario_id = $userId
        UNION
        SELECT DISTINCT alimentoB AS alimento FROM rotas WHERE usuario_id = $userId
    ");
    $alimentos = [];
    if ($alimentosRes) {
        while ($row = mysqli_fetch_assoc($alimentosRes)) {
            if (!empty($row['alimento'])) $alimentos[] = $row['alimento'];
        }
    }

    // animais (distinct)
    $animaisRes = mysqli_query($conn, "
        SELECT DISTINCT animalA AS animal FROM rotas WHERE usuario_id = $userId
        UNION
        SELECT DISTINCT animalB AS animal FROM rotas WHERE usuario_id = $userId
    ");
    $animais = [];
    if ($animaisRes) {
        while ($row = mysqli_fetch_assoc($animaisRes)) {
            if (!empty($row['animal'])) $animais[] = $row['animal'];
        }
    }

    echo json_encode(['success'=>true,'alimentos'=>$alimentos,'animais'=>$animais]);
    exit;
}

// ----------------- ENDPOINT: salvar_rota (POST JSON) -----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'salvar_rota') {
    header('Content-Type: application/json; charset=utf-8');
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        echo json_encode(['success' => false, 'error' => 'JSON inválido']);
        exit;
    }

    if (!isset($_SESSION['id'])) {
        echo json_encode(['success' => false, 'error' => 'Usuário não logado']);
        exit;
    }
    $userId = (int) $_SESSION['id'];

    $nomeRota   = $conn->real_escape_string(trim($data['nomeRota'] ?? ''));
    $animalA    = $conn->real_escape_string(trim($data['animalA'] ?? ''));
    $alimentoA  = $conn->real_escape_string(trim($data['alimentoA'] ?? ''));
    $animalB    = $conn->real_escape_string(trim($data['animalB'] ?? ''));
    $alimentoB  = $conn->real_escape_string(trim($data['alimentoB'] ?? ''));
    $distancia  = floatval($data['distancia'] ?? 0);
    $pontosArr  = $data['pontos'] ?? [];
    $pontos     = $conn->real_escape_string(json_encode($pontosArr));
    $caminhoSVG = $conn->real_escape_string($data['caminhoSVG'] ?? '');
    $mapaId     = intval($data['mapaId'] ?? 0);

    if (!$nomeRota || !$animalA || !$animalB || !$alimentoA || !$alimentoB || $distancia <= 0 || $mapaId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Todos os campos são obrigatórios e distância/mapa devem ser válidos']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO rotas (nome_rota, animalA, alimentoA, animalB, alimentoB, distancia, pontos, caminho_svg, usuario_id, mapa_id, data_criacao) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    if (!$stmt) {
        echo json_encode(['success' => false, 'error' => 'Erro prepare: '.$conn->error]);
        exit;
    }

    $bind = $stmt->bind_param("sssssdssii", $nomeRota, $animalA, $alimentoA, $animalB, $alimentoB, $distancia, $pontos, $caminhoSVG, $userId, $mapaId);
    if ($bind === false) {
        echo json_encode(['success' => false, 'error' => 'Erro bind_param: '.$stmt->error]);
        exit;
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'rotaId' => $stmt->insert_id]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Execute error: '.$stmt->error]);
    }
    $stmt->close();
    exit;
}

// ----------------- ENDPOINT: gerar_rota (POST JSON) -----------------
// Versão avançada: Dijkstra + TSP simplificado + concatenação de pontos existentes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'gerar_rota') {
    header('Content-Type: application/json; charset=utf-8');
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) { echo json_encode(['success'=>false,'error'=>'JSON inválido']); exit; }
    if (!isset($_SESSION['id'])) { echo json_encode(['success'=>false,'error'=>'Usuário não logado']); exit; }

    $userId = (int) $_SESSION['id'];
    $alimento = $conn->real_escape_string(trim($data['alimento'] ?? ''));
    $partida  = $conn->real_escape_string(trim($data['partida'] ?? ''));

    if (!$alimento || !$partida) {
        echo json_encode(['success'=>false,'error'=>'alimento e partida obrigatórios']); exit;
    }

    // --- carregar todas as rotas do usuário (para construir grafo ponderado)
    $q = "SELECT * FROM rotas WHERE usuario_id = $userId";
    $res = mysqli_query($conn, $q);
    if (!$res) { echo json_encode(['success'=>false,'error'=>'Erro consulta rotas: '.$conn->error]); exit; }

    $routes = []; // id => row
    $adj = []; // node => [ ['to'=>x,'dist'=>y,'route_id'=>id], ... ]
    while ($r = mysqli_fetch_assoc($res)) {
        $id = (int)$r['id'];
        $a = $r['animalA'];
        $b = $r['animalB'];
        $dist = floatval($r['distancia']);
        $routes[$id] = $r;
        if (!isset($adj[$a])) $adj[$a] = [];
        if (!isset($adj[$b])) $adj[$b] = [];
        $adj[$a][] = ['to'=>$b, 'dist'=>$dist, 'route_id'=>$id];
        $adj[$b][] = ['to'=>$a, 'dist'=>$dist, 'route_id'=>$id];
    }

    if (count($routes) === 0) {
        echo json_encode(['success'=>true,'pontos'=>[]]); exit;
    }

    // --- destinos: animais que possuem o alimento selecionado
    $destinos = [];
    foreach ($routes as $r) {
        if (strcasecmp($r['alimentoA'],$alimento) === 0) $destinos[$r['animalA']] = true;
        if (strcasecmp($r['alimentoB'],$alimento) === 0) $destinos[$r['animalB']] = true;
    }
    $dest_list = array_keys($destinos);
    if (count($dest_list) === 0) {
        echo json_encode(['success'=>true,'pontos'=>[],'message'=>'Nenhum animal com esse alimento.']); exit;
    }

    // --- nós de interesse
    $nodes_of_interest = array_unique(array_merge([$partida], $dest_list));

    // --- Dijkstra (closure)
    function dijkstra_from($start, $adj) {
        $dist = [];
        $prev = [];
        $pq = new SplPriorityQueue();
        $pq->setExtractFlags(SplPriorityQueue::EXTR_DATA);
        foreach ($adj as $n => $_) $dist[$n] = INF;
        if (!isset($dist[$start])) $dist[$start] = 0; else $dist[$start] = 0;
        $pq->insert($start, 0);
        while (!$pq->isEmpty()) {
            $u = $pq->extract();
            if (!isset($adj[$u])) continue;
            foreach ($adj[$u] as $edge) {
                $v = $edge['to'];
                $w = $edge['dist'];
                $rid = $edge['route_id'];
                if (!isset($dist[$v]) || $dist[$u] + $w < $dist[$v]) {
                    $dist[$v] = $dist[$u] + $w;
                    $prev[$v] = ['prev'=>$u, 'route_id'=>$rid];
                    $pq->insert($v, -$dist[$v]);
                }
            }
        }
        return ['dist'=>$dist, 'prev'=>$prev];
    }


    $pair_dist = [];
    $pair_path_route_ids = [];
    foreach ($nodes_of_interest as $src) {
        $resD = dijkstra_from($src, $adj);
        $dist_map = $resD['dist'];
        $prev = $resD['prev'];
        foreach ($nodes_of_interest as $dst) {
            if ($src === $dst) {
                $pair_dist[$src][$dst] = 0;
                $pair_path_route_ids[$src][$dst] = [];
                continue;
            }
            if (!isset($dist_map[$dst]) || $dist_map[$dst] === INF) {
                $pair_dist[$src][$dst] = INF;
                $pair_path_route_ids[$src][$dst] = null;
                continue;
            }
            $pair_dist[$src][$dst] = $dist_map[$dst];

            $cur = $dst;
            $route_ids = [];
            while (isset($prev[$cur]) && $cur !== $src) {
                $entry = $prev[$cur];
                $route_ids[] = $entry['route_id'];
                $cur = $entry['prev'];
            }
            $route_ids = array_reverse($route_ids);
            $pair_path_route_ids[$src][$dst] = $route_ids;
        }
    }


    $unreachable = [];
    foreach ($dest_list as $d) {
        if (!isset($pair_dist[$partida][$d]) || $pair_dist[$partida][$d] === INF) $unreachable[] = $d;
    }
    if (count($unreachable) > 0) {
        echo json_encode(['success'=>false,'error'=>'Alguns destinos não são alcançáveis a partir da partida','unreachable'=>$unreachable]);
        exit;
    }

    $targets = $dest_list;
    $nTargets = count($targets);
    if ($nTargets === 0) { echo json_encode(['success'=>true,'pontos'=>[]]); exit; }

    $compute_order_cost = function($order) use ($partida, $pair_dist) {
        $total = 0;
        $cur = $partida;
        foreach ($order as $node) {
            if (!isset($pair_dist[$cur][$node]) || $pair_dist[$cur][$node] === INF) return INF;
            $total += $pair_dist[$cur][$node];
            $cur = $node;
        }
        return $total;
    };

    $best_order = null;
    $best_cost = INF;
    if ($nTargets <= 8) {
        $perms = [];
        $permute = function($items, $prefix = []) use (&$permute, &$perms) {
            if (count($items) === 0) { $perms[] = $prefix; return; }
            for ($i=0;$i<count($items);$i++) {
                $copy = $items;
                $item = array_splice($copy, $i, 1)[0];
                $mp = $prefix; $mp[] = $item;
                $permute($copy, $mp);
            }
        };
        $permute($targets);
        foreach ($perms as $ord) {
            $cost = $compute_order_cost($ord);
            if ($cost < $best_cost) { $best_cost = $cost; $best_order = $ord; }
        }
    } else {
        $remaining = $targets;
        $cur = $partida;
        $order = [];
        while (count($remaining) > 0) {
            $best = null; $bestd = INF; $bestidx = null;
            foreach ($remaining as $idx => $cand) {
                $d = $pair_dist[$cur][$cand] ?? INF;
                if ($d < $bestd) { $bestd = $d; $best = $cand; $bestidx = $idx; }
            }
            if ($best === null) break;
            $order[] = $best;
            array_splice($remaining, $bestidx, 1);
            $cur = $best;
        }

        $best_order = $order;
        $best_cost = $compute_order_cost($best_order);
        $improved = true; $limitIter = 0;
        while ($improved && $limitIter < 100) {
            $improved = false; $limitIter++;
            for ($i=0;$i<count($best_order)-1;$i++) {
                for ($k=$i+1;$k<count($best_order);$k++) {
                    $new = array_merge(array_slice($best_order, 0, $i), array_reverse(array_slice($best_order, $i, $k-$i+1)), array_slice($best_order, $k+1));
                    $ncost = $compute_order_cost($new);
                    if ($ncost < $best_cost) { $best_cost = $ncost; $best_order = $new; $improved = true; }
                }
            }
        }
    }


    $full_route_ids = [];
    $curNode = $partida;
    foreach ($best_order as $nextNode) {
        $routeIds = $pair_path_route_ids[$curNode][$nextNode] ?? null;
        if ($routeIds === null) {
            echo json_encode(['success'=>false,'error'=>'Caminho interno ausente entre nós: '.$curNode.' -> '.$nextNode]); exit;
        }
        foreach ($routeIds as $rid) $full_route_ids[] = $rid;
        $curNode = $nextNode;
    }


    $pontos_final = [];
    foreach ($full_route_ids as $rid) {
        if (!isset($routes[$rid])) continue;
        $r = $routes[$rid];
        $pts = json_decode($r['pontos'], true);
        if (!is_array($pts) || count($pts) === 0) continue;

        if (count($pontos_final) === 0) {
            foreach ($pts as $p) $pontos_final[] = [$p[0], $p[1]];
            continue;
        }

        $last = $pontos_final[count($pontos_final)-1];
        $firstSeg = $pts[0];
        $lastKey = round($last[0],2).'_'.round($last[1],2);
        $firstKey = round($firstSeg[0],2).'_'.round($firstSeg[1],2);

        if ($lastKey === $firstKey) {
            for ($i=1;$i<count($pts);$i++) $pontos_final[] = [$pts[$i][0], $pts[$i][1]];
        } else {
            $lastSegPoint = $pts[count($pts)-1];
            $lastSegKey = round($lastSegPoint[0],2).'_'.round($lastSegPoint[1],2);
            if ($lastKey === $lastSegKey) {
                $rev = array_reverse($pts);
                for ($i=1;$i<count($rev);$i++) $pontos_final[] = [$rev[$i][0], $rev[$i][1]];
            } else {
                foreach ($pts as $p) $pontos_final[] = [$p[0], $p[1]];
            }
        }
    }

    echo json_encode([
        'success' => true,
        'pontos' => $pontos_final,
        'route_ids' => $full_route_ids,
        'order' => $best_order,
        'total_distance' => $best_cost
    ]);
    exit;
}

if (!isset($_SESSION['id'])) {
  header("Location: login.html");
  exit;
}

$userId = $_SESSION['id'];

$res = mysqli_query($conn, "SELECT * FROM mapas WHERE usuario_id = $userId");
$maps = [];
while ($r = mysqli_fetch_assoc($res)) $maps[] = $r;

if (count($maps) === 0) {
  header("Location: cadastrar_mapa.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Painel de Usuário - ZOO Operations</title>
  <link rel="stylesheet" href="Style.css">
  <style>
    .mapa-container { margin:20px; }
    .controles-rota { margin-top:10px; }
    .controles-rota button { margin-right:8px; padding:6px 10px; }
    .linha { stroke:red; stroke-width:4; fill:none; stroke-dasharray:15 10; }
    #pontosGroup circle { stroke:#fff; stroke-width:1; }
    #panelIniciar { background:#fff; padding:12px; border-radius:8px; box-shadow:0 0 10px rgba(0,0,0,0.12); margin:20px; max-width:900px; }
    #panelIniciar select, #panelIniciar button { padding:8px; margin-right:8px; }
  </style>
  </style>
</head>
<body>

<header class="painel-header">
  <h1>ZOO <span>Operations</span></h1>
  <a href="logout.php" class="buttonentrar" >Sair</a>
</header>

<main class="painel-main">
 <svg class="rota" class="ordem" width="1%" height="100%" viewBox="0 0 1000 600" preserveAspectRatio="xMidYMid meet">
        <path id="pathRota" d="M-200 -00 C-90 -50, -100 0, -100 800" stroke="black" stroke-width="3" fill="none"
            stroke-dasharray="20 10" />
    </svg>

  <section class="mapa-container">
    <h2>Mapa do Zoológico</h2>
    <svg id="mapa" viewBox="0 0 1000 600" preserveAspectRatio="xMidYMid meet"
         style="width:100%; height:auto; cursor:crosshair; background:#ddd; border-radius:8px; box-shadow:0 0 10px rgba(0,0,0,0.2);">
      <image href="<?= htmlspecialchars($maps[0]['imagem_mapa']) ?>" width="1000" height="600" />
      <path id="rotaDesenhada" class="linha" d=""/>
      <g id="pontosGroup"></g>
    </svg>
  
     

    <div class="controles-rota">
      <button id="btnModoCadastro" class="buttonGeral">Ativar Cadastro de Pontos</button>
      <button id="btnLimpar" class="buttonGeral">Limpar</button>
      <button id="btnCadastrarRota" class="buttonGeral">Cadastrar Rota</button>
    </div>

    <div id="coordenadas">
      <h3>Coordenadas da Rota</h3>
      <div id="listaCoordenadas">Nenhum ponto adicionado ainda.</div>
      <h3 style="margin-top:10px;">Código do Caminho SVG:</h3>
      <div id="codigoPath">d=""</div>
    </div>

    <div id="formRota">
      <h3>Cadastro da Rota</h3>
      <form id="rotaForm">
        <label for="nomeRota">Nome da Rota:</label>
        <input type="text" id="nomeRota" name="nomeRota" required>

        <label for="animalA">Animal A:</label>
        <input type="text" id="animalA" name="animalA" required>
        <label for="alimentoA">Alimento do Animal A:</label>
        <input type="text" id="alimentoA" name="alimentoA" required>

        <label for="animalB">Animal B:</label>
        <input type="text" id="animalB" name="animalB" required>
        <label for="alimentoB">Alimento do Animal B:</label>
        <input type="text" id="alimentoB" name="alimentoB" required>

        <label for="distancia">Distância entre os pontos (m):</label>
        <input type="number" id="distancia" name="distancia" required>

        <button type="submit"  class="buttonGeral">Salvar Rota</button>
      </form>
    </div>
  </section>

  <section id="panelIniciar">
    <h3>Iniciar Rota (filtrar por alimento)</h3>
    <label for="selectAlimento">Alimento:</label>
    <select id="selectAlimento"><option value="">-- Carregando --</option></select>

    <label for="selectPartida">Ponto de partida (animal):</label>
    <select id="selectPartida"><option value="">-- Carregando --</option></select>

    <button id="btnGerarRota"  class="buttonGeral">Gerar Rota</button>
    <button id="btnLimparIniciar"  class="buttonGeral">Limpar Rota Gerada</button>

    <div id="infoRota" style="margin-top:8px;color:#333;"></div>
  </section>

</main>

<script>
const svg = document.getElementById("mapa");
const rotaPath = document.getElementById("rotaDesenhada");
const pontosGroup = document.getElementById("pontosGroup");
const lista = document.getElementById("listaCoordenadas");
const codigoPath = document.getElementById("codigoPath");

// botões
const btnModoCadastro = document.getElementById("btnModoCadastro");
const btnLimpar = document.getElementById("btnLimpar");
const btnCadastrarRota = document.getElementById("btnCadastrarRota");
const btnGerarRota = document.getElementById("btnGerarRota");
const btnLimparIniciar = document.getElementById("btnLimparIniciar");

// selects
const selectAlimento = document.getElementById("selectAlimento");
const selectPartida = document.getElementById("selectPartida");

// formulário
const formRota = document.getElementById("formRota");
const rotaForm = document.getElementById("rotaForm");

// info
const infoRota = document.getElementById("infoRota");

// controle interno
let pontos = [];
let modoCadastro = false;

// ====================== FUNÇÕES DE AUXÍLIO ======================
function addCircleToGroup(x, y, color = "red") {
  const c = document.createElementNS("http://www.w3.org/2000/svg", "circle");
  c.setAttribute("cx", x);
  c.setAttribute("cy", y);
  c.setAttribute("r", 6);
  c.setAttribute("fill", color);
  pontosGroup.appendChild(c);
}

function clearPontosVisual() {
  pontosGroup.innerHTML = "";
  rotaPath.setAttribute("d", "");
  codigoPath.textContent = 'd=""';
  infoRota.textContent = "";
}

// ====================== ATUALIZAR PATH ======================
function atualizarPath() {
  if (pontos.length < 2) {
    rotaPath.setAttribute("d", "");
    codigoPath.textContent = 'd=""';
    return;
  }

  let d = `M ${pontos[0][0]} ${pontos[0][1]}`;
  for (let i = 1; i < pontos.length; i++) {
    d += ` L ${pontos[i][0]} ${pontos[i][1]}`;
  }

  rotaPath.setAttribute("d", d);
  codigoPath.textContent = 'd="' + d + '"';
}

// ====================== CARREGAR SELECTS ======================
function carregarSelectsAtualizados() {
  fetch(window.location.pathname + "?action=list_values")
    .then(r => r.json())
    .then(data => {
      if (!data.success) return;

      // ---- popula alimentos ----
      selectAlimento.innerHTML = '<option value="">--Escolha--</option>';
      data.alimentos.forEach(al => {
        const opt = document.createElement("option");
        opt.value = opt.textContent = al;
        selectAlimento.appendChild(opt);
      });

      // ---- popula animais (ponto de partida) ----
      selectPartida.innerHTML = '<option value="">--Escolha--</option>';
      data.animais.forEach(an => {
        const opt = document.createElement("option");
        opt.value = opt.textContent = an;
        selectPartida.appendChild(opt);
      });
    })
    .catch(err => console.error("Erro ao carregar selects", err));
}

// ====================== EVENTOS ======================

// alterna modo de cadastrar pontos
btnModoCadastro.addEventListener("click", () => {
  modoCadastro = !modoCadastro;
  btnModoCadastro.textContent = modoCadastro
    ? "Modo Cadastro Ativo"
    : "Ativar Cadastro de Pontos";
});

// clique no mapa para adicionar ponto
svg.addEventListener("click", (e) => {
  if (!modoCadastro) return;

  const pt = svg.createSVGPoint();
  pt.x = e.clientX;
  pt.y = e.clientY;

  const svgP = pt.matrixTransform(svg.getScreenCTM().inverse());
  const x = parseFloat(svgP.x.toFixed(2));
  const y = parseFloat(svgP.y.toFixed(2));

  pontos.push([x, y]);
  addCircleToGroup(x, y);

  lista.textContent = JSON.stringify(pontos, null, 2);
  atualizarPath();
});

// limpar pontos
btnLimpar.addEventListener("click", () => {
  pontos = [];
  rotaPath.setAttribute("d", "");
  lista.textContent = "Nenhum ponto adicionado ainda.";
  clearPontosVisual();
});

// abrir formulário
btnCadastrarRota.addEventListener("click", () => {
  if (pontos.length < 2) {
    alert("Adicione pelo menos dois pontos!");
    return;
  }
  formRota.style.display = "block";
});

// enviar rota
rotaForm.addEventListener("submit", async (e) => {
  e.preventDefault();

  const payload = {
    nomeRota: rotaForm.nomeRota.value,
    animalA: rotaForm.animalA.value,
    alimentoA: rotaForm.alimentoA.value,
    animalB: rotaForm.animalB.value,
    alimentoB: rotaForm.alimentoB.value,
    distancia: parseFloat(rotaForm.distancia.value),
    pontos: pontos,
    caminhoSVG: rotaPath.getAttribute("d"),
    mapaId: <?= intval($maps[0]['id']); ?>
  };

  const resp = await fetch(window.location.pathname + "?action=salvar_rota", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload)
  });

  const data = await resp.json();
  if (!data.success) {
    alert("Erro: " + data.error);
    return;
  }

  alert("Rota salva!");
  // limpar o formulário e visual
  formRota.style.display = "none";
  pontos = [];
  clearPontosVisual();
  lista.textContent = "Nenhum ponto adicionado ainda.";
  carregarSelectsAtualizados();
});

// gerar rota automática
btnGerarRota.addEventListener("click", async () => {
  const alimento = selectAlimento.value;
  const partida = selectPartida.value;

  if (!alimento || !partida) {
    alert("Escolha alimento e ponto de partida.");
    return;
  }

 
  btnGerarRota.disabled = true;
  btnGerarRota.textContent = "Gerando...";

  const resp = await fetch(window.location.pathname + "?action=gerar_rota", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ alimento, partida })
  });
  const data = await resp.json();

  btnGerarRota.disabled = false;
  btnGerarRota.textContent = "Gerar Rota";

  if (!data.success) {
    alert("Erro: " + (data.error || 'erro desconhecido'));
    console.error(data);
    return;
  }

  pontos = data.pontos || [];
  clearPontosVisual();


  pontos.forEach((p, idx) => {
    addCircleToGroup(p[0], p[1], idx === 0 ? "green" : "blue");
  });

  lista.textContent = JSON.stringify(pontos, null, 2);
  atualizarPath();


  infoRota.textContent = 'Distância total (aprox): ' + (data.total_distance !== undefined ? data.total_distance.toFixed(2) + ' m' : '—') +
                          ' | Ordem: ' + (data.order ? data.order.join(' -> ') : '—');
});


btnLimparIniciar.addEventListener("click", () => {
  pontos = [];
  rotaPath.setAttribute("d", "");
  clearPontosVisual();
  lista.textContent = "Nenhum ponto.";
});


carregarSelectsAtualizados();

</script>

</body>
</html>
