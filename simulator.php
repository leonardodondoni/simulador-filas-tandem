<?php

require_once 'Evento.php';
require_once 'Escalonador.php';
require_once 'Fila.php';

// --- Carregamento do Modelo ---
// Os parâmetros da simulação são carregados de um arquivo externo .json.
$modeloJson = file_get_contents('modelo.json');
$modelo = json_decode($modeloJson);
if (!$modelo) {
    die("Erro: Não foi possível carregar o arquivo modelo.json");
}

// --- Parâmetros da Simulação ---
// As variáveis de controle são extraídas do objeto do modelo carregado.
$totalRandoms = $modelo->config->total_randoms;
$tempoChegadaInicial = $modelo->config->initial_time;
$minArrivalGlobal = $modelo->arrivals->min_arrival;
$maxArrivalGlobal = $modelo->arrivals->max_arrival;
$initialTargetQueueId = $modelo->arrivals->target_queue_id;
$routingRules = $modelo->routing;

// --- Inicialização do Simulador ---
mt_srand(12345);
$relogioGlobal = 0.0;
$randomsUtilizados = 0;
$escalonador = new Escalonador();

// As filas são instanciadas dinamicamente com base na configuração do modelo.
$filas = [];
foreach ($modelo->queues as $q_data) {
    $filas[$q_data->id] = new Fila($q_data->id, $q_data->servers, $q_data->capacity, $q_data->min_service, $q_data->max_service);
}

// O primeiro evento de chegada é inserido no escalonador.
// Esta chamada estava correta.
$escalonador->insert(new Evento($tempoChegadaInicial, 'CHEGADA', $initialTargetQueueId), $tempoChegadaInicial);

// --- Funções de Tratamento de Eventos ---

/**
 * Processa a chegada de um cliente a uma determinada fila.
 * Se houver capacidade, o cliente entra na fila e, se houver um servidor livre, sua saída é agendada.
 * Caso contrário, é registrada uma perda.
 */
function handleArrival(Fila &$fila, Escalonador &$escalonador, float $relogioGlobal, int &$randomsUtilizados) {
    if (!$fila->isCapacityFull()) {
        $fila->In();
        if ($fila->Status() <= $fila->Servers()) {
            $tempoServico = $fila->generateServiceTime();
            $randomsUtilizados++;
            $tempoSaida = $relogioGlobal + $tempoServico;
            // CORRIGIDO: A ordem dos parâmetros agora é (tempo, tipo, id_fila)
            $escalonador->insert(new Evento($tempoSaida, 'SAIDA', $fila->getId()), $tempoSaida);
        }
    } else {
        $fila->addLoss();
    }
}

/**
 * Processa a saída de um cliente de uma fila.
 * O cliente liberado é roteado para seu próximo destino (outra fila ou a saída do sistema).
 * Se houver mais clientes na fila, a saída do próximo é agendada.
 */
function handleDeparture(Fila &$filaOrigem, array &$todasAsFilas, object $routingRules, Escalonador &$escalonador, float $relogioGlobal, int &$randomsUtilizados) {
    $filaOrigem->Out();

    if ($filaOrigem->Status() >= $filaOrigem->Servers()) {
        $tempoServico = $filaOrigem->generateServiceTime();
        $randomsUtilizados++;
        $tempoSaida = $relogioGlobal + $tempoServico;
        // CORRIGIDO: A ordem dos parâmetros agora é (tempo, tipo, id_fila)
        $escalonador->insert(new Evento($tempoSaida, 'SAIDA', $filaOrigem->getId()), $tempoSaida);
    }
    
    // Define o destino do cliente que acabou de ser atendido.
    $idOrigem = (string) $filaOrigem->getId();
    if (isset($routingRules->$idOrigem)) {
        $rand = Fila::generateRandomFloat(0, 1);
        $randomsUtilizados++;
        $probAcumulada = 0.0;

        foreach ($routingRules->$idOrigem as $rota) {
            $probAcumulada += $rota->probability;
            if ($rand <= $probAcumulada) {
                if ($rota->target_queue_id !== 'SAIDA') {
                    $filaDestino = $todasAsFilas[$rota->target_queue_id];
                    handleArrival($filaDestino, $escalonador, $relogioGlobal, $randomsUtilizados);
                }
                break;
            }
        }
    }
}

// --- Loop Principal da Simulação ---
while ($randomsUtilizados < $totalRandoms && !$escalonador->isEmpty()) {
    /** @var Evento $eventoAtual */
    $eventoAtual = $escalonador->extract();
    $tempoDelta = $eventoAtual->tempo - $relogioGlobal;
    
    // Avança o relógio e acumula os tempos de estado para todas as filas.
    if ($tempoDelta > 0) {
        foreach ($filas as $fila) {
            $fila->accumulateTime($tempoDelta);
        }
    }
    $relogioGlobal = $eventoAtual->tempo;
    
    // Obtém a fila associada ao evento atual para processamento.
    $filaDoEvento = $filas[$eventoAtual->id_fila];

    switch ($eventoAtual->tipo) {
        case 'CHEGADA':
            handleArrival($filaDoEvento, $escalonador, $relogioGlobal, $randomsUtilizados);

            // Agenda a próxima chegada de um cliente externo ao sistema.
            $tempoProximaChegada = Fila::generateRandomFloat($minArrivalGlobal, $maxArrivalGlobal);
            $randomsUtilizados++;
            $tempoChegada = $relogioGlobal + $tempoProximaChegada;
            // CORRIGIDO: A ordem dos parâmetros agora é (tempo, tipo, id_fila)
            $escalonador->insert(new Evento($tempoChegada, 'CHEGADA', $initialTargetQueueId), $tempoChegada);
            break;

        case 'SAIDA':
            handleDeparture($filaDoEvento, $filas, $routingRules, $escalonador, $relogioGlobal, $randomsUtilizados);
            break;
    }
}

// --- Geração de Relatório ---
function printReport(string $title, Fila $fila, float $relogioGlobal) {
    echo "=================================================================\n";
    echo $title. "\n";
    echo "-----------------------------------------------------------------\n";
    echo sprintf("%-10s | %-25s | %-20s\n", "Estado", "Tempo Acumulado", "Probabilidade (%)");
    echo "-----------------------------------------------------------------\n";
    $temposAcumulados = $fila->getTimes();
    ksort($temposAcumulados);
    foreach ($temposAcumulados as $estado => $tempo) {
        if ($tempo > 0.00001) {
            $probabilidade = ($relogioGlobal > 0)? ($tempo / $relogioGlobal) * 100 : 0;
            echo sprintf("%-10d | %-25.4f | %-20.4f\n", $estado, $tempo, $probabilidade);
        }
    }
    echo "-----------------------------------------------------------------\n";
    echo sprintf("Total de Perdas na Fila: %d\n", $fila->getLoss());
    echo "=================================================================\n\n";
}

// Gera um relatório individual para cada fila definida no modelo.
foreach ($filas as $id => $fila) {
    printReport("Resultados para Fila " . $id, $fila, $relogioGlobal);
}

echo "-----------------------------------------------------------------\n";
echo sprintf("Tempo Global da Simulação: %.4f\n", $relogioGlobal);
echo "-----------------------------------------------------------------\n";