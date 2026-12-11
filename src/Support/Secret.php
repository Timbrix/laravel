<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Support;

/**
 * Envuelve un valor secreto de la configuración (API key, webhook secret) para
 * que no se imprima en `config:show`, `dd()`, `var_dump()`, `print_r()` ni al
 * convertirlo a string. Solo `reveal()` devuelve el valor.
 */
final class Secret
{
    public function __construct(
        #[\SensitiveParameter]
        private ?string $value,
    ) {
    }

    /**
     * Lee la variable con `env()`. Solo funciona dentro de archivos de config:
     * con `config:cache`, Laravel ya no carga `.env` fuera de ellos.
     */
    public static function fromEnv(string $name): self
    {
        $value = env($name);

        return new self(is_scalar($value) ? (string) $value : null);
    }

    /**
     * El valor, o `null` si está vacío o solo tiene espacios.
     */
    public function reveal(): ?string
    {
        if ($this->value === null || trim($this->value) === '') {
            return null;
        }

        return $this->value;
    }

    /**
     * Lo usa `config:cache`, que guarda la configuración con `var_export`.
     *
     * @param array<string, mixed> $state
     */
    public static function __set_state(array $state): self
    {
        $value = $state['value'] ?? null;

        return new self(is_string($value) ? $value : null);
    }

    public function __toString(): string
    {
        return '[redacted]';
    }

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['value' => '[redacted]'];
    }

    /**
     * Codifica el valor para que `serialize()` no lo muestre a simple vista.
     * No es cifrado: la protección real está en no imprimirlo.
     *
     * @return array<string, ?string>
     */
    public function __serialize(): array
    {
        return ['value' => $this->value === null ? null : base64_encode($this->value)];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function __unserialize(array $data): void
    {
        $value = $data['value'] ?? null;
        $decoded = is_string($value) ? base64_decode($value, true) : false;
        $this->value = $decoded === false ? null : $decoded;
    }
}
