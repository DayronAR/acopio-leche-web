<?php

declare(strict_types=1);

namespace App\Application\Clientes;

/** La consulta no se pudo hacer: falta el token o el servicio no respondió. El cliente se escribe a mano. */
final class ConsultaDocumentoNoDisponibleException extends \RuntimeException {}
