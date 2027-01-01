<?php

namespace IapwsUnits;

use HumidAir\HumidAir;
use HumidAir\State;
use UnitValues\Exceptions\InvalidValueException;
use UnitValues\Exceptions\UnitTypeMismatchException;
use UnitValues\UnitSystem;
use UnitValues\UnitType;
use UnitValues\UnitValue;

/**
 * IAPWS G8-10 humid air calculations with unit values: inputs in any supported unit are converted
 * to the standard metric units of humid-air, and results are returned in the output unit system.
 *
 * Each calculation calls the HumidAir\HumidAir method of the same name; see it for the range and
 * behavior of each calculation. Each input must be of the expected unit type, or a
 * UnitTypeMismatchException is thrown.
 */
final readonly class HumidAirProperties
{
    /** How far, as a fraction, a dew point or wet bulb can be above the temperature from the rounding of a unit conversion. */
    private const float CONVERSION_ROUND_OFF = 1e-14;

    public UnitSystem $outputUnits;

    public function __construct(?UnitSystem $outputUnits = null)
    {
        $this->outputUnits = $outputUnits ?? UnitSystem::standard();
    }

    /**
     * A copy returning results in the given unit system.
     */
    public function withOutputUnits(UnitSystem $outputUnits): self
    {
        return new self($outputUnits);
    }

    /**
     * Dry air at a pressure and temperature.
     */
    public function dry(UnitValue $pressure, UnitValue $temperature): HumidAirState
    {
        return $this->result(HumidAir::dry(
            self::standard($pressure, UnitType::Pressure),
            self::standard($temperature, UnitType::Temperature),
        ));
    }

    /**
     * Saturated air at a pressure and temperature, in equilibrium with liquid water, or with ice
     * below the freezing point.
     */
    public function saturated(UnitValue $pressure, UnitValue $temperature): HumidAirState
    {
        return $this->result(HumidAir::saturated(
            self::standard($pressure, UnitType::Pressure),
            self::standard($temperature, UnitType::Temperature),
        ));
    }

    /**
     * Humid air with a humidity ratio, the mass of water per mass of dry air, as a fraction:
     * new UnitValue(0.01, 'fraction') is 0.01 kg/kg or 0.01 lb/lb.
     */
    public function fromHumidityRatio(UnitValue $pressure, UnitValue $temperature, UnitValue $humidityRatio): HumidAirState
    {
        return $this->result(HumidAir::fromHumidityRatio(
            self::standard($pressure, UnitType::Pressure),
            self::standard($temperature, UnitType::Temperature),
            self::standard($humidityRatio, UnitType::Fraction),
        ));
    }

    /**
     * Humid air with a relative humidity, as a fraction: new UnitValue(50, '%').
     */
    public function fromRelativeHumidity(UnitValue $pressure, UnitValue $temperature, UnitValue $relativeHumidity): HumidAirState
    {
        return $this->result(HumidAir::fromRelativeHumidity(
            self::standard($pressure, UnitType::Pressure),
            self::standard($temperature, UnitType::Temperature),
            self::standard($relativeHumidity, UnitType::Fraction),
        ));
    }

    /**
     * Humid air with a dew point, or frost point below freezing.
     */
    public function fromDewPoint(UnitValue $pressure, UnitValue $temperature, UnitValue $dewPoint): HumidAirState
    {
        $standardTemperature = self::standard($temperature, UnitType::Temperature);

        return $this->result(HumidAir::fromDewPoint(
            self::standard($pressure, UnitType::Pressure),
            $standardTemperature,
            self::notJustAbove($standardTemperature, self::standard($dewPoint, UnitType::Temperature)),
        ));
    }

    /**
     * Humid air with a thermodynamic wet-bulb temperature.
     */
    public function fromWetBulb(UnitValue $pressure, UnitValue $temperature, UnitValue $wetBulb): HumidAirState
    {
        $standardTemperature = self::standard($temperature, UnitType::Temperature);

        return $this->result(HumidAir::fromWetBulb(
            self::standard($pressure, UnitType::Pressure),
            $standardTemperature,
            self::notJustAbove($standardTemperature, self::standard($wetBulb, UnitType::Temperature)),
        ));
    }

    /**
     * A dew point or wet bulb, or the temperature when it is the same but for rounding: 77 °F is
     * about 6e-14 K above 25 °C once both are converted, which would be out of range.
     */
    private static function notJustAbove(float $temperature, float $other): float
    {
        return $other > $temperature && $other <= $temperature * (1.0 + self::CONVERSION_ROUND_OFF) ? $temperature : $other;
    }

    /**
     * @throws UnitTypeMismatchException when the value is not of the expected unit type
     * @throws InvalidValueException when the value overflows in the standard unit
     */
    private static function standard(UnitValue $value, UnitType $type): float
    {
        return $value->assertType($type)->toStandard();
    }

    private function result(State $state): HumidAirState
    {
        return HumidAirState::fromState($state, $this->outputUnits);
    }
}
