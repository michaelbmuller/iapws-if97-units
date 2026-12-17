<?php

namespace IapwsIf97Units\Exceptions;

use IapwsIf97\Exceptions\AmbiguousStateException as StandardAmbiguousStateException;
use IapwsIf97\Exceptions\InvalidArgumentException;
use IapwsIf97Units\SteamState;

/**
 * Thrown when the two given properties do not fix a single state because more than one state has
 * them. The matching states are in $states, in the output unit system.
 *
 * It wraps IapwsIf97\Exceptions\AmbiguousStateException, which is the previous exception and
 * whose message gives values in the standard metric units. Like it, this extends
 * IapwsIf97\Exceptions\InvalidArgumentException.
 */
final class AmbiguousStateException extends InvalidArgumentException
{
    /**
     * @internal Thrown by SteamProperties; constructing one directly is not part of the public API.
     *
     * @param  list<SteamState>  $states  the states that have both given properties, by increasing pressure and temperature
     */
    public function __construct(StandardAmbiguousStateException $previous, public readonly array $states)
    {
        parent::__construct($previous->getMessage(), 0, $previous);
    }
}
