<?php

declare(strict_types=1);

namespace App\Domain\SancionAplicada;

/**
 * Registro histórico de una sanción ya aplicada (RF-19) — a diferencia de ResultadoSancion, que
 * es solo la decisión en el momento de evaluar, esto persiste para poder contar "primera vez"
 * vs. "segunda vez" (RN-11) en futuras detecciones del mismo proveedor. Traducido desde el
 * `sealed interface SancionAplicada` de SancionAplicada.kt (allí con id/proveedorId/fecha como
 * propiedades comunes de la interfaz; en PHP cada variante las declara por su cuenta, igual que
 * en EstadoEntrega y ResultadoAnalisis).
 */
interface SancionAplicada {}
