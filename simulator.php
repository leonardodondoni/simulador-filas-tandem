<?php

require_once 'Evento.php';
require_once 'Escalonador.php';
require_once 'Fila.php';

// --- Parâmetros da Simulação ---
const TOTAL_RANDOMS = 100000;
const TEMPO_CHEGADA_INICIAL = 1.5;

// Fila 1 (G/G/2/3)
const F1_SERVERS = 2;
const F1_CAPACITY = 3;
const F1_MIN_ARRIVAL = 1.0;
const F1_MAX_ARRIVAL = 4.0;
const F1_MIN_SERVICE = 3.0;
const F1_MAX_SERVICE = 4.0;

// Fila 2 (G/G/1/5)
const F2_SERVERS = 1;
const F2_CAPACITY = 5;
const F2_MIN_SERVICE = 2.0;
const F2_MAX_SERVICE = 3.0;
const F2_MIN_ARRIVAL = 0.0;
const F2_MAX_ARRIVAL = 0.0;

// --- Inicialização do Simulador ---
mt_srand(12345);
$relogioGlobal = 0.0;
$randomsUtilizados = 0;

$escalonador = new Escalonador();
$fila1 = new Fila(F1_SERVERS, F1_CAPACITY, F1_MIN_ARRIVAL, F1_MAX_ARRIVAL, F1_MIN_SERVICE, F1_MAX_SERVICE);
$fila2 = new Fila(F2_SERVERS, F2_CAPACITY, F2_MIN_ARRIVAL, F2_MAX_ARRIVAL, F2_MIN_SERVICE, F2_MAX_SERVICE);

$escalonador->insert(new Evento(TEMPO_CHEGADA_INICIAL, 'CHEGADA'), TEMPO_CHEGADA_INICIAL);

// --- Funções de Tratamento de Eventos ---
function handleArrival(Fila &$fila1, Escalonador &$escalonador, float $relogioGlobal, int &$randomsUtilizados) {
    if ($fila1->Status() < $fila1->Capacity()) {
        $fila1->In();
        if ($fila1->Status() <= $fila1->Servers()) {
            $tempoServico = $fila1->generateServiceTime();
            $randomsUtilizados++;
            $tempoPassagem = $relogioGlobal + $tempoServico;
            $escalonador->insert(new Evento($tempoPassagem, 'PASSAGEM'), $tempoPassagem);
        }
    } else {
        $fila1->addLoss();
    }
    $tempoProximaChegada = $fila1->generateArrivalTime();
    $randomsUtilizados++;
    $tempoChegada = $relogioGlobal + $tempoProximaChegada;
    $escalonador->insert(new Evento($tempoChegada, 'CHEGADA'), $tempoChegada);
}

function handlePassage(Fila &$fila1, Fila &$fila2, Escalonador &$escalonador, float $relogioGlobal, int &$randomsUtilizados) {
    $fila1->Out();
    if ($fila1->Status() >= $fila1->Servers()) {
        $tempoServico = $fila1->generateServiceTime();
        $randomsUtilizados++;
        $tempoPassagem = $relogioGlobal + $tempoServico;
        $escalonador->insert(new Evento($tempoPassagem, 'PASSAGEM'), $tempoPassagem);
    }
    if ($fila2->Status() < $fila2->Capacity()) {
        $fila2->In();
        if ($fila2->Status() <= $fila2->Servers()) {
            $tempoServico = $fila2->generateServiceTime();
            $randomsUtilizados++;
            $tempoSaida = $relogioGlobal + $tempoServico;
            $escalonador->insert(new Evento($tempoSaida, 'SAIDA'), $tempoSaida);
        }
    } else {
        $fila2->addLoss();
    }
}

function handleDeparture(Fila &$fila2, Escalonador &$escalonador, float $relogioGlobal, int &$randomsUtilizados) {
    $fila2->Out();
    if ($fila2->Status() >= $fila2->Servers()) {
        $tempoServico = $fila2->generateServiceTime();
        $randomsUtilizados++;
        $tempoSaida = $relogioGlobal + $tempoServico;
        $escalonador->insert(new Evento($tempoSaida, 'SAIDA'), $tempoSaida);
    }
}

// --- Loop Principal da Simulação ---
while ($randomsUtilizados < TOTAL_RANDOMS &&!$escalonador->isEmpty()) {
    /** @var Evento $eventoAtual */
    $eventoAtual = $escalonador->extract();
    $tempoDelta = $eventoAtual->tempo - $relogioGlobal;
    if ($tempoDelta > 0) {
        $fila1->accumulateTime($tempoDelta);
        $fila2->accumulateTime($tempoDelta);
    }
    $relogioGlobal = $eventoAtual->tempo;
    switch ($eventoAtual->tipo) {
        case 'CHEGADA':
            handleArrival($fila1, $escalonador, $relogioGlobal, $randomsUtilizados);
            break;
        case 'PASSAGEM':
            handlePassage($fila1, $fila2, $escalonador, $relogioGlobal, $randomsUtilizados);
            break;
        case 'SAIDA':
            handleDeparture($fila2, $escalonador, $relogioGlobal, $randomsUtilizados);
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
    foreach ($temposAcumulados as $estado => $tempo) {
        $probabilidade = ($relogioGlobal > 0)? ($tempo / $relogioGlobal) * 100 : 0;
        echo sprintf("%-10d | %-25.4f | %-20.4f\n", $estado, $tempo, $probabilidade);
    }
    echo "-----------------------------------------------------------------\n";
    echo sprintf("Total de Perdas na Fila: %d\n", $fila->getLoss());
    echo "=================================================================\n\n";
}

printReport("Resultados para Fila 1 (G/G/2/3)", $fila1, $relogioGlobal);
printReport("Resultados para Fila 2 (G/G/1/5)", $fila2, $relogioGlobal);

echo "-----------------------------------------------------------------\n";
echo sprintf("Tempo Global da Simulação: %.4f\n", $relogioGlobal);
echo "-----------------------------------------------------------------\n";