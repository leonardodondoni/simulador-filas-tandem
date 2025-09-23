<?php

/**
 * Encapsula o estado, os parâmetros e as estatísticas de uma fila no sistema.
 */
class Fila
{
    private int $id;
    private int $Server;
    private ?int $Capacity;
    private float $MinArrival;
    private float $MaxArrival;
    private float $MinService;
    private float $MaxService;
    private int $Customers;
    private int $Loss;
    private array $Times;

    public function __construct(int $id, int $servers, ?int $capacity, float $minService, float $maxService)
    {
        $this->id = $id;
        $this->Server = $servers;
        $this->Capacity = $capacity;
        $this->MinService = $minService;
        $this->MaxService = $maxService;
        $this->Customers = 0;
        $this->Loss = 0;
        $size = $capacity ?? 100;
        $this->Times = array_fill(0, $size + 1, 0.0);
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function isCapacityFull(): bool
    {
        if ($this->Capacity === null) {
            return false;
        }
        return $this->Customers >= $this->Capacity;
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
        if (!$this->isCapacityFull()) {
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
        return self::generateRandomFloat($this->MinService, $this->MaxService);
    }

    public function accumulateTime(float $timeDelta): void
    {
        if (array_key_exists($this->Customers, $this->Times)) {
            $this->Times[$this->Customers] += $timeDelta;
        } else {
            $this->Times[$this->Customers] = $timeDelta;
        }
    }

    public function getTimes(): array
    {
        return $this->Times;
    }

    public static function generateRandomFloat(float $min, float $max): float
    {
        return $min + mt_rand() / mt_getrandmax() * ($max - $min);
    }
}