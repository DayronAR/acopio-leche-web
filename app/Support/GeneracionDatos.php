<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** La "generación de los datos" del sistema (ver la migración de estado_sistema). */
final class GeneracionDatos
{
    private const CLAVE = 'generacion_datos';

    private const CACHE = 'estado-sistema:generacion-datos';

    public static function actual(): string
    {
        return Cache::rememberForever(self::CACHE, function () {
            $valor = DB::table('estado_sistema')->where('clave', self::CLAVE)->value('valor');
            if ($valor !== null) {
                return $valor;
            }
            $valor = (string) Str::uuid();
            DB::table('estado_sistema')->insert(['clave' => self::CLAVE, 'valor' => $valor, 'created_at' => now(), 'updated_at' => now()]);

            return $valor;
        });
    }

    /** Nueva generación: los celulares borrarán su copia local en la próxima petición. */
    public static function renovar(): string
    {
        $valor = (string) Str::uuid();
        DB::table('estado_sistema')->updateOrInsert(['clave' => self::CLAVE], ['valor' => $valor, 'updated_at' => now()]);
        Cache::forget(self::CACHE);

        return $valor;
    }
}
