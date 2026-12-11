<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Timbrix\TimbrixClient;

/**
 * Facade del cliente de Timbrix registrado en el contenedor.
 *
 * @method static \Timbrix\Resources\Invoices invoices()
 * @method static \Timbrix\Resources\Customers customers()
 * @method static \Timbrix\Resources\Products products()
 * @method static \Timbrix\Resources\Sat sat()
 *
 * @see TimbrixClient
 */
final class Timbrix extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TimbrixClient::class;
    }
}
