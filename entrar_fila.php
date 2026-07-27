<?php
// entrar_fila.php

$dbFile = __DIR__ . '/database.sqlite';
$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$mensagemAlerta = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $whatsapp = trim($_POST['whatsapp'] ?? '');
    $tipo = $_POST['tipo'] ?? '';

    $whatsappLimpo = preg_replace('/[^0-9]/', '', $whatsapp);

    if (empty($nome) || empty($whatsappLimpo) || !in_array($tipo, ['lavadora', 'secadora'])) {
        $mensagemAlerta = "<div class='alerta erro'>Por favor, preencha todos os campos corretamente.</div>";
    } else {
        $stmt = $pdo->prepare("INSERT INTO fila (tipo_maquina, nome_usuario, whatsapp) VALUES (?, ?, ?)");
        $stmt->execute([$tipo, $nome, $whatsappLimpo]);
        $mensagemAlerta = "<div class='alerta sucesso'>Pronto, <strong>{$nome}</strong>! Você entrou na fila para <strong>" . ucfirst($tipo) . "</strong>. Avisaremos no seu WhatsApp.</div>";
    }
}

$stmt = $pdo->query("SELECT tipo_maquina, COUNT(*) as qtd FROM fila WHERE status = 'AGUARDANDO' GROUP BY tipo_maquina");
$filaStatus = ['lavadora' => 0, 'secadora' => 0];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $filaStatus[$row['tipo_maquina']] = $row['qtd'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar na Fila - FilaLivre</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f9; display: flex; justify-content: center; padding: 20px; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        h2 { text-align: center; color: #333; margin-top: 0; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #666; font-weight: bold; }
        input[type="text"], input[type="tel"], select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background-color: #0056b3; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; font-weight: bold; }
        button:hover { background-color: #004494; }
        .alerta { padding: 10px; border-radius: 4px; margin-bottom: 20px; text-align: center; }
        .erro { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .sucesso { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .status-fila { margin-top: 20px; font-size: 0.9em; color: #555; text-align: center; border-top: 1px solid #eee; padding-top: 15px;}
    </style>
</head>
<body>
    <div class="container">
        <h2>Entrar na Fila</h2>
        <?= $mensagemAlerta ?>
        <form method="POST" action="">
            <div class="form-group">
                <label for="nome">Seu Nome</label>
                <input type="text" id="nome" name="nome" placeholder="Ex: João Silva" required>
            </div>
            <div class="form-group">
                <label for="whatsapp">WhatsApp (com DDD)</label>
                <input type="tel" id="whatsapp" name="whatsapp" placeholder="Ex: 51999999999" required>
            </div>
            <div class="form-group">
                <label for="tipo">O que você quer usar?</label>
                <select id="tipo" name="tipo" required>
                    <option value="">Selecione...</option>
                    <option value="lavadora">Lavar Roupas (Lavadora)</option>
                    <option value="secadora">Secar Roupas (Secadora)</option>
                </select>
            </div>
            <button type="submit">Garantir meu lugar</button>
        </form>
        <div class="status-fila">
            <strong>Pessoas na fila agora:</strong><br>
            Lavadoras: <?= $filaStatus['lavadora'] ?> | Secadoras: <?= $filaStatus['secadora'] ?>
        </div>
    </div>
</body>
</html>