<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/** Traducido desde TipoNotificacion.kt. */
enum TipoNotificacion: string
{
    case RESUMEN_ENTREGA_DIARIA = 'RESUMEN_ENTREGA_DIARIA';
    case RESUMEN_ENTREGA_SEMANAL = 'RESUMEN_ENTREGA_SEMANAL';
    case ALERTA_ADULTERACION = 'ALERTA_ADULTERACION';
    case RESULTADO_DENSIDAD = 'RESULTADO_DENSIDAD';
    case CITACION_REUNION = 'CITACION_REUNION';
    case AVISO_CAPACITACION = 'AVISO_CAPACITACION';
}
