<?php

declare(strict_types=1);

namespace Orimora\Kirby;

/**
 * Raised for any Orimora Pull-API problem (not configured, transport error,
 * non-2xx, invalid JSON). Carries no secrets — the token is never included in
 * the message.
 */
final class OrimoraException extends \RuntimeException
{
}
