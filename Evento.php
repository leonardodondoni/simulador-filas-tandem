<?php

/**
 * Representa um evento na simulação.
 * Contém o tempo de ocorrência e o tipo do evento.
 */
class Evento
{
    /**
     * @var float O tempo de simulação em que o evento ocorre.
     */
    public float $tempo;

    /**
     * @var string O tipo do evento ('CHEGADA', 'SAIDA', 'PASSAGEM').
     */
    public string $tipo;

    /**
     * @var int Identificador para a fila associada ao evento.
     */
    public int $id_fila; 

    /**
     * Construtor da classe Evento.
     *
     * @param float $tempo
     * @param string $tipo
     */
    public function __construct(float $tempo, string $tipo, int $id_fila)
    {
        $this->tempo = $tempo;
        $this->tipo = $tipo;
        $this->id_fila = $id_fila;
    }
}