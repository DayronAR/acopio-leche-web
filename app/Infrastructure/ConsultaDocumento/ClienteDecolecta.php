<?php

declare(strict_types=1);

namespace App\Infrastructure\ConsultaDocumento;

use App\Application\Clientes\ConsultaDocumentoNoDisponibleException;
use App\Application\Clientes\DatosDocumento;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cliente HTTP de Decolecta (https://decolecta.gitbook.io/docs/): RENIEC para DNI y SUNAT para
 * RUC, con `Authorization: Bearer <token>`. Devuelve null si el documento no existe (4xx del
 * servicio) y lanza ConsultaDocumentoNoDisponibleException si no hay token o el servicio falla.
 */
final class ClienteDecolecta
{
    private const SEGUNDOS_ESPERA = 8;

    public function dni(string $numero): ?DatosDocumento
    {
        $json = $this->consultar('/reniec/dni', $numero);
        if ($json === null) {
            return null;
        }
        $nombre = trim(($json['first_name'] ?? '').' '.($json['first_last_name'] ?? '').' '.($json['second_last_name'] ?? ''));
        if ($nombre === '') {
            $nombre = trim((string) ($json['full_name'] ?? ''));
        }

        return $nombre === '' ? null : new DatosDocumento(nombre: $nombre);
    }

    public function ruc(string $numero): ?DatosDocumento
    {
        $json = $this->consultar('/sunat/ruc', $numero);
        $razonSocial = trim((string) ($json['razon_social'] ?? ''));
        if ($razonSocial === '') {
            return null;
        }
        // Dirección fiscal + distrito, provincia y departamento, sin los "-" que SUNAT usa para vacío
        // ni repetir un nombre (en Lima el distrito y la provincia suelen coincidir con el texto).
        $partes = [];
        foreach (['direccion', 'distrito', 'provincia', 'departamento'] as $campo) {
            $valor = trim((string) ($json[$campo] ?? ''));
            if ($valor !== '' && $valor !== '-' && ! in_array(mb_strtoupper($valor), array_map('mb_strtoupper', $partes), true)) {
                $partes[] = $valor;
            }
        }

        return new DatosDocumento(
            nombre: $razonSocial,
            direccion: $partes === [] ? null : implode(', ', $partes),
            estado: $json['estado'] ?? null,
            condicion: $json['condicion'] ?? null,
            esAgenteRetencion: (bool) ($json['es_agente_retencion'] ?? false),
        );
    }

    /** @return array<string, mixed>|null */
    private function consultar(string $ruta, string $numero): ?array
    {
        $token = config('services.decolecta.token');
        if (blank($token)) {
            throw new ConsultaDocumentoNoDisponibleException('La consulta de DNI/RUC todavía no está activada en el servidor.');
        }

        try {
            /** @var Response $respuesta */
            $respuesta = Http::withToken((string) $token)
                ->acceptJson()
                ->timeout(self::SEGUNDOS_ESPERA)
                ->get(rtrim((string) config('services.decolecta.url'), '/').$ruta, ['numero' => $numero]);
        } catch (ConnectionException) {
            throw new ConsultaDocumentoNoDisponibleException('El servicio de consulta de DNI/RUC no respondió.');
        }

        if ($respuesta->successful()) {
            return $respuesta->json();
        }

        // Solo "no existe" se trata como documento no encontrado. Un límite de consultas (429) o
        // un token rechazado antes se tomaban como "no encontrado" y además quedaban guardados en
        // caché: el DNI/RUC parecía no existir aunque el problema era el plan.
        if (in_array($respuesta->status(), [400, 404, 422], true)) {
            return null;
        }

        Log::warning('Consulta de DNI/RUC rechazada por Decolecta', [
            'estado_http' => $respuesta->status(),
            'respuesta' => mb_substr($respuesta->body(), 0, 300),
        ]);

        throw new ConsultaDocumentoNoDisponibleException(match (true) {
            $respuesta->status() === 401, $respuesta->status() === 403 => 'El token de consulta de DNI/RUC no es válido o venció: revisa DECOLECTA_TOKEN en el servidor.',
            $respuesta->status() === 429 => 'Se acabaron las consultas de DNI/RUC del plan por ahora: escribe los datos a mano.',
            default => 'El servicio de consulta de DNI/RUC falló.',
        });
    }
}
