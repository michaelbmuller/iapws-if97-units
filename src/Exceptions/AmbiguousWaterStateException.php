<?php

namespace IapwsUnits\Exceptions;

use Iapws95\Exceptions\AmbiguousStateException as StandardAmbiguousStateException;
use Iapws95\Exceptions\InvalidArgumentException;
use IapwsUnits\WaterState;

/**
 * Thrown when the two given properties do not fix a single state because more than one state has
 * them. The matching states are in $states, in the output unit system.
 *
 * It wraps Iapws95\Exceptions\AmbiguousStateException, which is the previous exception and
 * whose message gives values in the standard metric units. Like it, this extends
 * Iapws95\Exceptions\InvalidArgumentException.
 */
final class AmbiguousWaterStateException extends InvalidArgumentException
{
    /**
     * @internal Thrown by WaterProperties; constructing one directly is not part of the public API.
     *
     * @param  list<WaterState>  $states  the states that have both given properties, by increasing pressure and temperature
     */
    public function __construct(StandardAmbiguousStateException $previous, public readonly array $states)
    {
        parent::__construct($previous->getMessage(), 0, $previous);
    }
}
