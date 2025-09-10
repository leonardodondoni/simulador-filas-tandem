<?php

/**
 * Estende a SplPriorityQueue e sobrescreve o método compare para priorizar eventos com menor tempo.
 */
class Escalonador extends SplPriorityQueue
{
    /**
     * Compara as prioridades (tempos) para ordenar a fila.
     * A lógica é invertida para que o menor tempo tenha a maior prioridade.
     *
     * @param mixed $priority1 Tempo do primeiro evento.
     * @param mixed $priority2 Tempo do segundo evento.
     * @return int Retorna -1 se priority1 > priority2, 1 se priority1 < priority2.
     */
    public function compare($priority1, $priority2): int
    {
        if ($priority1 === $priority2) {
            return 0;
        }
        return ($priority1 > $priority2)? -1 : 1;
    }
}