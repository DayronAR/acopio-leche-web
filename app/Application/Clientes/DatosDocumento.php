<?php

declare(strict_types=1);

namespace App\Application\Clientes;

/** Lo que devuelve la consulta de un DNI o RUC. `estado`/`condicion` solo vienen en un RUC. */
final readonly class DatosDocumento
{
    public function __construct(
        public string $nombre,
        public ?string $direccion = null,
        public ?string $estado = null,
        public ?string $condicion = null,
        public bool $esAgenteRetencion = false,
    ) {}

    /**
     * Para guardarlo en caché como arreglo: la caché de Laravel no deserializa objetos
     * (`cache.serializable_classes = false`, protección ante una APP_KEY filtrada), así que un
     * DatosDocumento guardado tal cual volvía como __PHP_Incomplete_Class y la consulta fallaba.
     *
     * @return array{nombre: string, direccion: ?string, estado: ?string, condicion: ?string, esAgenteRetencion: bool}
     */
    public function aArreglo(): array
    {
        return [
            'nombre' => $this->nombre,
            'direccion' => $this->direccion,
            'estado' => $this->estado,
            'condicion' => $this->condicion,
            'esAgenteRetencion' => $this->esAgenteRetencion,
        ];
    }

    /** @param array<string, mixed> $datos */
    public static function desdeArreglo(array $datos): self
    {
        return new self(
            nombre: (string) $datos['nombre'],
            direccion: $datos['direccion'] ?? null,
            estado: $datos['estado'] ?? null,
            condicion: $datos['condicion'] ?? null,
            esAgenteRetencion: (bool) ($datos['esAgenteRetencion'] ?? false),
        );
    }

    /**
     * Avisos para quien vende, nunca bloqueos: un RUC dado de baja o "no habido" no debería
     * recibir factura, y un agente de retención puede retener parte del IGV al pagar.
     */
    public function advertencia(): ?string
    {
        $avisos = [];
        if ($this->estado !== null && strtoupper($this->estado) !== 'ACTIVO') {
            $avisos[] = "El RUC figura como {$this->estado} en SUNAT.";
        } elseif ($this->condicion !== null && strtoupper($this->condicion) !== 'HABIDO') {
            $avisos[] = "El RUC figura como {$this->condicion} en SUNAT.";
        }
        if ($this->esAgenteRetencion) {
            $avisos[] = 'Es agente de retención del IGV: al pagar una factura puede retener una parte del IGV.';
        }

        return $avisos === [] ? null : implode(' ', $avisos);
    }
}
