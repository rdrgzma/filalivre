<?php
// setup.php

$dbFile = __DIR__ . '/database.sqlite';
$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "Criando tabelas...\n";

// Tabela de Máquinas
$pdo->exec("CREATE TABLE IF NOT EXISTS maquinas (
    id TEXT PRIMARY KEY,
    nome TEXT,
    tipo TEXT,
    status TEXT DEFAULT 'LIVRE',
    ultimo_pico_ativo DATETIME,
    estimativa_fim DATETIME
)");

// Tabela de Fila
$pdo->exec("CREATE TABLE IF NOT EXISTS fila (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    tipo_maquina TEXT,
    nome_usuario TEXT,
    whatsapp TEXT,
    status TEXT DEFAULT 'AGUARDANDO',
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    notificado_em DATETIME
)");

echo "Inserindo máquinas iniciais...\n";

$maquinas = [
    ['WE1100P_1', 'Lavadora 01', 'lavadora'],
    ['WE1100P_2', 'Lavadora 02', 'lavadora'],
    ['WE1100P_3', 'Lavadora 03', 'lavadora'],
    ['TE1220E_1', 'Secadora 01', 'secadora'],
    ['TE1220E_2', 'Secadora 02', 'secadora'],
    ['TE1220E_3', 'Secadora 03', 'secadora']
];

$stmt = $pdo->prepare("INSERT OR IGNORE INTO maquinas (id, nome, tipo) VALUES (?, ?, ?)");

foreach ($maquinas as $maq) {
    $stmt->execute($maq);
}

echo "Banco de dados inicializado com sucesso no arquivo database.sqlite!\n";