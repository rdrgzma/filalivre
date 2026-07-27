<?php
// index.php

$pdo = new PDO('sqlite:' . __DIR__ . '/database.sqlite');

$stmt = $pdo->query("SELECT * FROM maquinas ORDER BY nome ASC");
$todasMaquinas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$lavadoras = array_filter($todasMaquinas, fn($m) => $m['tipo'] === 'lavadora');
$secadoras = array_filter($todasMaquinas, fn($m) => $m['tipo'] === 'secadora');

function renderizarCard($maq) {
    $classeStatus = htmlspecialchars($maq['status']);
    $nome = htmlspecialchars($maq['nome']);
    $textoStatus = $maq['status'] === 'LIVRE' ? 'Disponível' : 'Em Uso';
    
    $html = "<div class='card {$classeStatus}'>";
    $html .= "<h3>{$nome}</h3>";
    $html .= "<div class='status'>{$textoStatus}</div>";
    
    if ($maq['status'] === 'EM_USO' && $maq['estimativa_fim']) {
        $horaFim = date('H:i', strtotime($maq['estimativa_fim']));
        $html .= "<div class='tempo'>Previsão de término:<br><strong>{$horaFim}</strong></div>";
    }
    
    $html .= "</div>";
    return $html;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel - FilaLivre</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f0f2f5; padding: 20px; margin: 0; }
        h1 { text-align: center; color: #333; margin-bottom: 30px; }
        h2 { color: #555; border-bottom: 2px solid #ccc; padding-bottom: 5px; margin-top: 30px; }
        .grid-container { display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 40px; }
        .card { background: white; padding: 20px; border-radius: 10px; width: 220px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border-top: 5px solid gray; text-align: center; transition: transform 0.2s; }
        .card:hover { transform: translateY(-5px); }
        .card.LIVRE { border-color: #28a745; }
        .card.EM_USO { border-color: #dc3545; }
        .card h3 { margin-top: 0; color: #333; font-size: 1.2rem; }
        .status { font-weight: bold; padding: 8px 15px; border-radius: 20px; display: inline-block; margin-top: 5px; font-size: 0.9rem; }
        .LIVRE .status { background-color: #d4edda; color: #155724; }
        .EM_USO .status { background-color: #f8d7da; color: #721c24; }
        .tempo { font-size: 0.9em; color: #666; margin-top: 15px; background: #f8f9fa; padding: 10px; border-radius: 5px; }
    </style>
    <meta http-equiv="refresh" content="5">
</head>
<body>
    <h1>FilaLivre - Status em Tempo Real</h1>
    <h2>Lavadoras</h2>
    <div class="grid-container">
        <?php foreach ($lavadoras as $maq) echo renderizarCard($maq); ?>
    </div>
    <h2>Secadoras</h2>
    <div class="grid-container">
        <?php foreach ($secadoras as $maq) echo renderizarCard($maq); ?>
    </div>
</body>
</html>