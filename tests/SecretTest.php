<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Tests;

use PHPUnit\Framework\TestCase;
use Timbrix\Laravel\Support\Secret;

final class SecretTest extends TestCase
{
    public function test_reveal_returns_the_value(): void
    {
        $this->assertSame('sk_test_abc', (new Secret('sk_test_abc'))->reveal());
    }

    public function test_reveal_treats_empty_and_blank_as_missing(): void
    {
        $this->assertNull((new Secret(null))->reveal());
        $this->assertNull((new Secret(''))->reveal());
        $this->assertNull((new Secret('   '))->reveal());
    }

    public function test_string_cast_is_redacted(): void
    {
        $this->assertSame('[redacted]', (string) new Secret('sk_test_SECRETO'));
    }

    public function test_print_r_and_var_dump_do_not_show_the_value(): void
    {
        $secret = new Secret('sk_test_SECRETO');

        $this->assertStringNotContainsString('SECRETO', print_r($secret, true));

        ob_start();
        var_dump($secret);
        $this->assertStringNotContainsString('SECRETO', (string) ob_get_clean());
    }

    public function test_var_export_round_trip_keeps_the_value(): void
    {
        $exported = var_export(['api_key' => new Secret('sk_test_abc')], true);

        /** @var array{api_key: Secret} $restored */
        $restored = eval('return ' . $exported . ';');

        $this->assertInstanceOf(Secret::class, $restored['api_key']);
        $this->assertSame('sk_test_abc', $restored['api_key']->reveal());
    }

    public function test_serialize_does_not_contain_the_plain_value(): void
    {
        $serialized = serialize(new Secret('sk_test_SECRETO'));

        $this->assertStringNotContainsString('SECRETO', $serialized);
        $restored = unserialize($serialized);
        $this->assertInstanceOf(Secret::class, $restored);
        $this->assertSame('sk_test_SECRETO', $restored->reveal());
    }
}
