<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * Origen del dato capturado del LactoScan en campo (RF-29).
 * Permite distinguir si los parámetros provienen del escaneo/OCR del ticket o del ingreso
 * manual. Traducido desde OrigenDatoAnalisis.kt.
 */
enum OrigenDatoAnalisis: string
{
    case OCR_COMPROBANTE = 'OCR_COMPROBANTE';
    case INGRESO_MANUAL = 'INGRESO_MANUAL';
}
