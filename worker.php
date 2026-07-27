<?php
// worker.php

require __DIR__ . '/vendor/autoload.php';

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

$dbFile = __DIR__ . '/database.sqlite';
$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Função Mock para simular Evolution API
function notificar_proximo_fila_mock($pdo, $maquinaTipo, $maquinaNome) {
    $stmt = $pdo->prepare("SELECT * FROM fila WHERE tipo_maquina = ? AND status = 'AGUARDANDO' ORDER BY criado_em ASC LIMIT 1");
    $stmt->execute([$maquinaTipo]);
    $proximo = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($proximo) {
        $whatsapp = $proximo['whatsapp'];
        $nome = $proximo['nome_usuario'];
        $filaId = $proximo['id'];

        $mensagem = "Olá, {$nome}! A máquina *{$maquinaNome}* acabou de liberar. Você tem 10 minutos para iniciar seu ciclo, ou a vez passará para o próximo.";

        $logSaida = "========================================\n";
        $logSaida .= "DATA/HORA: " . date('Y-m-d H:i:s') . "\n";
        $logSaida .= "PARA:      " . $whatsapp . "\n";
        $logSaida .= "MENSAGEM:  " . $mensagem . "\n";
        $logSaida .= "========================================\n";

        file_put_contents(__DIR__ . '/whatsapp_envios.log', $logSaida, FILE_APPEND);
        
        echo "\n[WHATSAPP MOCK] Simulando disparo...\n";
        echo $logSaida;

        $agora = date('Y-m-d H:i:s');
        $updateFila = $pdo->prepare("UPDATE fila SET status = 'NOTIFICADO', notificado_em = ? WHERE id = ?");
        $updateFila->execute([$agora, $filaId]);
    }
}

$server   = 'broker.emqx.io';
$port     = 1883;
$clientId = 'FilaLivre_Worker_' . uniqid();

$mqtt = new MqttClient($server, $port, $clientId);
$settings = (new ConnectionSettings())->setKeepAliveInterval(60)->setUseTls(false);

try {
    $mqtt->connect($settings, true);
    echo "Worker conectado ao MQTT EMQX! Escutando todas as máquinas...\n";

    $mqtt->subscribe('lavanderia/+/status', function ($topic, $message) use ($pdo) {
        $dados = json_decode($message, true);
        if (!isset($dados['maquina_id']) || !isset($dados['leitura'])) return;

        $maquinaId = $dados['maquina_id'];
        $leitura = (int) $dados['leitura'];
        $agora = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare("SELECT * FROM maquinas WHERE id = ?");
        $stmt->execute([$maquinaId]);
        $maquina = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$maquina) return;

        // Limiar de corrente alta (Acima de ~1.5V no ADC)
        if ($leitura > 2000) {
            if ($maquina['status'] === 'LIVRE') {
                echo "[!] Máquina {$maquinaId} INICIOU o ciclo.\n";
                $estimativa = date('Y-m-d H:i:s', strtotime('+40 minutes'));
                $update = $pdo->prepare("UPDATE maquinas SET status = 'EM_USO', ultimo_pico_ativo = ?, estimativa_fim = ? WHERE id = ?");
                $update->execute([$agora, $estimativa, $maquinaId]);
            } else {
                $update = $pdo->prepare("UPDATE maquinas SET ultimo_pico_ativo = ? WHERE id = ?");
                $update->execute([$agora, $maquinaId]);
            }
        } else {
            // Verifica debounce de 3 minutos (180 segundos)
            if ($maquina['status'] === 'EM_USO' && $maquina['ultimo_pico_ativo']) {
                $ultimoPico = strtotime($maquina['ultimo_pico_ativo']);
                $tempoSemSinal = time() - $ultimoPico;

                if ($tempoSemSinal > 180) { 
                    echo "[OK] Máquina {$maquinaId} FINALIZOU o ciclo.\n";
                    
                    $update = $pdo->prepare("UPDATE maquinas SET status = 'LIVRE', estimativa_fim = NULL WHERE id = ?");
                    $update->execute([$maquinaId]);

                    notificar_proximo_fila_mock($pdo, $maquina['tipo'], $maquina['nome']);
                }
            }
        }
    }, 0);

    $mqtt->loop(true);

} catch (Exception $e) {
    echo "Erro MQTT: " . $e->getMessage() . "\n";
}