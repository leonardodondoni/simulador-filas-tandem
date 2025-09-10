<?php

/**
 * Encapsula o estado, os parâmetros e as estatísticas de uma fila no sistema.
 */
class Fila
{
    private int $Server;
    private int $Capacity;
    private float $MinArrival;
    private float $MaxArrival;
    private float $MinService;
    private float $MaxService;
    private int $Customers;
    private int $Loss;
    private array $Times;

    public function __construct(int $servers, int $capacity, float $minArrival, float $maxArrival, float $minService, float $maxService)
    {
        $this->Server = $servers;
        $this->Capacity = $capacity;
        $this->MinArrival = $minArrival;
        $this->MaxArrival = $maxArrival;
        $this->MinService = $minService;
        $this->MaxService = $maxService;
        $this->Customers = 0;
        $this->Loss = 0;
        $this->Times = array_fill(0, $capacity + 1, 0.0);
    }

    public function Status(): int
    {
        return $this->Customers;
    }

    public function Capacity(): int
    {
        return $this->Capacity;
    }

    public function Servers(): int
    {
        return $this->Server;
    }

    public function addLoss(): void
    {
        $this->Loss++;
    }

    public function getLoss(): int
    {
        return $this->Loss;
    }

    public function In(): void
    {
        if ($this->Customers < $this->Capacity) {
            $this->Customers++;
        }
    }

    public function Out(): void
    {
        if ($this->Customers > 0) {
            $this->Customers--;
        }
    }

    public function generateArrivalTime(): float
    {
        return $this->generateRandomFloat($this->MinArrival, $this->MaxArrival);
    }

    public function generateServiceTime(): float
    {
        return $this->generateRandomFloat($this->MinService, $this->MaxService);
    }

    public function accumulateTime(float $timeDelta): void
    {
        if (isset($this->Times[$this->Customers])) {
            $this->Times[$this->Customers] += $timeDelta;
        }
    }

    public function getTimes(): array
    {
        return $this->Times;
    }

    private function generateRandomFloat(float $min, float $max): float
    {
        return $min + mt_rand() / mt_getrandmax() * ($max - $min);
    }
}