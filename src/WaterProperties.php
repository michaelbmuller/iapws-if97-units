<?php

namespace IapwsUnits;

use Closure;
use Iapws95\Exceptions\AmbiguousStateException as StandardAmbiguousStateException;
use Iapws95\Exceptions\InvalidArgumentException;
use Iapws95\State;
use Iapws95\Water;
use IapwsUnits\Exceptions\AmbiguousWaterStateException;
use UnitValues\Exceptions\InvalidValueException;
use UnitValues\Exceptions\UnitTypeMismatchException;
use UnitValues\UnitSystem;
use UnitValues\UnitType;
use UnitValues\UnitValue;

/**
 * IAPWS-95 calculations with unit values: inputs in any supported unit are converted to the
 * standard metric units of IAPWS-95, and results are returned in the output unit system.
 *
 * Each calculation calls the Iapws95\Water method of the same name; see it for the range and
 * behavior of each calculation. Each input must be of the expected unit type, or a
 * UnitTypeMismatchException is thrown. Where the given properties match more than one state,
 * an AmbiguousWaterStateException lists them in the output units.
 */
final readonly class WaterProperties
{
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
     * The state at any two of pressure, temperature, specific enthalpy, specific entropy, vapor
     * quality, and density, given as named arguments:
     * $water->from(pressure: new UnitValue(150, 'psig'), enthalpy: new UnitValue(1200, 'Btu/lb')).
     *
     * @throws InvalidArgumentException unless exactly two properties are given, or for a vapor quality outside 0 to 1
     * @throws AmbiguousWaterStateException when more than one state has both properties
     */
    public function from(
        ?UnitValue $pressure = null,
        ?UnitValue $temperature = null,
        ?UnitValue $enthalpy = null,
        ?UnitValue $entropy = null,
        ?UnitValue $quality = null,
        ?UnitValue $density = null,
    ): WaterState {
        return $this->solve(fn (): State => Water::from(
            pressure: self::optional($pressure, UnitType::Pressure),
            temperature: self::optional($temperature, UnitType::Temperature),
            enthalpy: self::optional($enthalpy, UnitType::SpecificEnergy),
            entropy: self::optional($entropy, UnitType::SpecificEntropy),
            quality: self::optional($quality, UnitType::Fraction),
            density: self::optional($density, UnitType::Density),
        ));
    }

    public function fromPressureAndTemperature(UnitValue $pressure, UnitValue $temperature): WaterState
    {
        return $this->result(Water::fromPressureAndTemperature(
            self::standard($pressure, UnitType::Pressure),
            self::standard($temperature, UnitType::Temperature),
        ));
    }

    public function fromPressureAndEnthalpy(UnitValue $pressure, UnitValue $enthalpy): WaterState
    {
        return $this->result(Water::fromPressureAndEnthalpy(
            self::standard($pressure, UnitType::Pressure),
            self::standard($enthalpy, UnitType::SpecificEnergy),
        ));
    }

    public function fromPressureAndEntropy(UnitValue $pressure, UnitValue $entropy): WaterState
    {
        return $this->result(Water::fromPressureAndEntropy(
            self::standard($pressure, UnitType::Pressure),
            self::standard($entropy, UnitType::SpecificEntropy),
        ));
    }

    public function fromPressureAndQuality(UnitValue $pressure, UnitValue $quality): WaterState
    {
        return $this->result(Water::fromPressureAndQuality(
            self::standard($pressure, UnitType::Pressure),
            self::standard($quality, UnitType::Fraction),
        ));
    }

    public function fromTemperatureAndQuality(UnitValue $temperature, UnitValue $quality): WaterState
    {
        return $this->result(Water::fromTemperatureAndQuality(
            self::standard($temperature, UnitType::Temperature),
            self::standard($quality, UnitType::Fraction),
        ));
    }

    /**
     * @throws AmbiguousWaterStateException
     */
    public function fromPressureAndDensity(UnitValue $pressure, UnitValue $density): WaterState
    {
        return $this->solve(fn (): State => Water::fromPressureAndDensity(
            self::standard($pressure, UnitType::Pressure),
            self::standard($density, UnitType::Density),
        ));
    }

    /**
     * @throws AmbiguousWaterStateException
     */
    public function fromTemperatureAndEnthalpy(UnitValue $temperature, UnitValue $enthalpy): WaterState
    {
        return $this->solve(fn (): State => Water::fromTemperatureAndEnthalpy(
            self::standard($temperature, UnitType::Temperature),
            self::standard($enthalpy, UnitType::SpecificEnergy),
        ));
    }

    /**
     * @throws AmbiguousWaterStateException
     */
    public function fromTemperatureAndEntropy(UnitValue $temperature, UnitValue $entropy): WaterState
    {
        return $this->solve(fn (): State => Water::fromTemperatureAndEntropy(
            self::standard($temperature, UnitType::Temperature),
            self::standard($entropy, UnitType::SpecificEntropy),
        ));
    }

    public function fromTemperatureAndDensity(UnitValue $temperature, UnitValue $density): WaterState
    {
        return $this->result(Water::fromTemperatureAndDensity(
            self::standard($temperature, UnitType::Temperature),
            self::standard($density, UnitType::Density),
        ));
    }

    public function fromEnthalpyAndEntropy(UnitValue $enthalpy, UnitValue $entropy): WaterState
    {
        return $this->result(Water::fromEnthalpyAndEntropy(
            self::standard($enthalpy, UnitType::SpecificEnergy),
            self::standard($entropy, UnitType::SpecificEntropy),
        ));
    }

    /**
     * @throws AmbiguousWaterStateException
     */
    public function fromEnthalpyAndQuality(UnitValue $enthalpy, UnitValue $quality): WaterState
    {
        return $this->solve(fn (): State => Water::fromEnthalpyAndQuality(
            self::standard($enthalpy, UnitType::SpecificEnergy),
            self::standard($quality, UnitType::Fraction),
        ));
    }

    public function fromEnthalpyAndDensity(UnitValue $enthalpy, UnitValue $density): WaterState
    {
        return $this->result(Water::fromEnthalpyAndDensity(
            self::standard($enthalpy, UnitType::SpecificEnergy),
            self::standard($density, UnitType::Density),
        ));
    }

    /**
     * @throws AmbiguousWaterStateException
     */
    public function fromEntropyAndQuality(UnitValue $entropy, UnitValue $quality): WaterState
    {
        return $this->solve(fn (): State => Water::fromEntropyAndQuality(
            self::standard($entropy, UnitType::SpecificEntropy),
            self::standard($quality, UnitType::Fraction),
        ));
    }

    public function fromEntropyAndDensity(UnitValue $entropy, UnitValue $density): WaterState
    {
        return $this->result(Water::fromEntropyAndDensity(
            self::standard($entropy, UnitType::SpecificEntropy),
            self::standard($density, UnitType::Density),
        ));
    }

    /**
     * @throws AmbiguousWaterStateException
     */
    public function fromQualityAndDensity(UnitValue $quality, UnitValue $density): WaterState
    {
        return $this->solve(fn (): State => Water::fromQualityAndDensity(
            self::standard($quality, UnitType::Fraction),
            self::standard($density, UnitType::Density),
        ));
    }

    /**
     * The equation evaluated as a single phase, whether or not that phase is stable, for metastable
     * states and extrapolation.
     */
    public function singlePhaseFromTemperatureAndDensity(UnitValue $temperature, UnitValue $density): WaterState
    {
        return $this->result(Water::singlePhaseFromTemperatureAndDensity(
            self::standard($temperature, UnitType::Temperature),
            self::standard($density, UnitType::Density),
        ));
    }

    /**
     * The saturated liquid and saturated vapor at a pressure, as single-phase states with a null
     * quality.
     *
     * @return array{WaterState, WaterState}
     */
    public function saturatedStatesAtPressure(UnitValue $pressure): array
    {
        [$liquid, $vapor] = Water::saturatedStatesAtPressure(self::standard($pressure, UnitType::Pressure));

        return [$this->result($liquid), $this->result($vapor)];
    }

    /**
     * The saturated liquid and saturated vapor at a temperature, as single-phase states with a
     * null quality.
     *
     * @return array{WaterState, WaterState}
     */
    public function saturatedStatesAtTemperature(UnitValue $temperature): array
    {
        [$liquid, $vapor] = Water::saturatedStatesAtTemperature(self::standard($temperature, UnitType::Temperature));

        return [$this->result($liquid), $this->result($vapor)];
    }

    public function saturationPressure(UnitValue $temperature): UnitValue
    {
        return $this->outputUnits->fromStandard(
            Water::saturationPressure(self::standard($temperature, UnitType::Temperature)),
            UnitType::Pressure,
        );
    }

    public function saturationTemperature(UnitValue $pressure): UnitValue
    {
        return $this->outputUnits->fromStandard(
            Water::saturationTemperature(self::standard($pressure, UnitType::Pressure)),
            UnitType::Temperature,
        );
    }

    /**
     * @throws UnitTypeMismatchException when the value is not of the expected unit type
     * @throws InvalidValueException when the value overflows in the standard unit
     */
    private static function standard(UnitValue $value, UnitType $type): float
    {
        return $value->assertType($type)->toStandard();
    }

    /**
     * @throws UnitTypeMismatchException when the value is not of the expected unit type
     */
    private static function optional(?UnitValue $value, UnitType $type): ?float
    {
        return $value === null ? null : self::standard($value, $type);
    }

    private function result(State $state): WaterState
    {
        return WaterState::fromState($state, $this->outputUnits);
    }

    /**
     * The result of a calculation that can match more than one state, with an ambiguity
     * rethrown with its states in the output units.
     *
     * @param  Closure(): State  $calculation
     *
     * @throws AmbiguousWaterStateException
     */
    private function solve(Closure $calculation): WaterState
    {
        try {
            return $this->result($calculation());
        } catch (StandardAmbiguousStateException $exception) {
            throw new AmbiguousWaterStateException(
                $exception,
                array_map($this->result(...), $exception->states),
            );
        }
    }
}
