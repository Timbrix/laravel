<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Support;

use Symfony\Component\VarDumper\Cloner\AbstractCloner;
use Timbrix\Http\Transport;

/**
 * Casters de VarDumper que ocultan la API key y el webhook secret en `dd()` y `dump()`.
 *
 * VarDumper muestra las propiedades privadas aunque el objeto tenga
 * `__debugInfo`, así que sin estos casters `dd(app(TimbrixClient::class))`
 * imprimiría la key que guarda `Timbrix\Http\Transport`. El cliente y los
 * recursos solo llegan a la key a través de Transport, por eso basta con él.
 */
final class RedactingCasters
{
    private const REDACTED = '[redacted]';

    public static function register(): void
    {
        AbstractCloner::$defaultCasters[Transport::class] = [self::class, 'castTransport'];
        AbstractCloner::$defaultCasters[Secret::class] = [self::class, 'castSecret'];
    }

    /**
     * @param array<string, mixed> $a
     * @return array<string, mixed>
     */
    public static function castTransport(Transport $transport, array $a): array
    {
        $key = "\0" . Transport::class . "\0apiKey";
        if (array_key_exists($key, $a)) {
            $a[$key] = self::REDACTED;
        }

        return $a;
    }

    /**
     * @param array<string, mixed> $a
     * @return array<string, mixed>
     */
    public static function castSecret(Secret $secret, array $a): array
    {
        return ["\0" . Secret::class . "\0value" => self::REDACTED];
    }
}
