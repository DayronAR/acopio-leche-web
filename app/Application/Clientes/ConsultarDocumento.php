<?php

declare(strict_types=1);

namespace App\Application\Clientes;

use App\Domain\Enums\TipoDocumentoCliente;
use App\Infrastructure\ConsultaDocumento\ClienteDecolecta;
use Illuminate\Support\Facades\Cache;

/**
 * Busca el nombre (y la dirección, en un RUC) de un documento para autocompletar el cliente de
 * una venta. Guarda cada respuesta 30 días: el mismo cliente vuelve seguido y el plan gratis del
 * servicio tiene un límite de consultas al mes. Un documento que no existe también se guarda (un
 * día), para no gastar consultas repitiéndolo.
 *
 * Devuelve null si el documento no existe. Lanza ConsultaDocumentoNoDisponibleException si no se
 * pudo consultar (sin token o el servicio falló): quien llama deja escribir los datos a mano.
 */
final readonly class ConsultarDocumento
{
    private const DIAS_CACHE = 30;

    public function __construct(
        private ClienteDecolecta $cliente,
    ) {}

    public function ejecutar(TipoDocumentoCliente $tipo, string $numero): ?DatosDocumento
    {
        if (! ctype_digit($numero) || strlen($numero) !== $tipo->longitudNumero()) {
            return null;
        }

        // v4: descarta lo guardado antes como objeto (no se puede leer, ver DatosDocumento::aArreglo)
        // y los "no encontrado" que en v2 se guardaron por un límite de consultas o un token rechazado.
        $clave = "consulta-documento:v4:{$tipo->value}:{$numero}";
        $guardado = Cache::get($clave);
        if ($guardado === false) {
            return null;
        }
        if (is_array($guardado)) {
            return DatosDocumento::desdeArreglo($guardado);
        }

        $datos = $tipo === TipoDocumentoCliente::RUC
            ? $this->cliente->ruc($numero)
            : $this->cliente->dni($numero);

        // Se guarda como arreglo, nunca el objeto: ver DatosDocumento::aArreglo().
        Cache::put($clave, $datos?->aArreglo() ?? false, $datos === null ? now()->addDay() : now()->addDays(self::DIAS_CACHE));

        return $datos;
    }
}
