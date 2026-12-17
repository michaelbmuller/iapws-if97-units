<?php

namespace IapwsIf97Units;

use Closure;
use IapwsIf97\Exceptions\AmbiguousStateException as StandardAmbiguousStateException;
use IapwsIf97\Exceptions\InvalidArgumentException;
use IapwsIf97\Region;
use IapwsIf97\State;
use IapwsIf97\Steam;
use IapwsIf97Units\Exceptions\AmbiguousStateException;
use UnitValues\Exceptions\InvalidValueException;
use UnitValues\Exceptions\UnitTypeMismatchException;
use UnitValues\UnitSystem;
use UnitValues\UnitType;
use UnitValues\UnitValue;

/**
 * IAPWS-IF97 calculations with unit values: inputs in any supported unit are converted to the
 * standard metric units of IAPWS-IF97, and results are returned in the output unit system.
 *
 * Each calculation calls the IapwsIf97\Steam method of the same name; see it for the range and
 * behavior of each calculation. Each input must be of the expected unit type, or a
 * UnitTypeMismatchException is thrown. Where the given properties match more than one state,
 * an AmbiguousStateException lists them in the output units.
 */
final readonly class SteamProperties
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
     * $steam->from(pressure: new UnitValue(150, 'psig'), enthalpy: new UnitValue(1200, 'Btu/lb')).
     *
     * @throws InvalidArgumentException unless exactly two properties are given, or for a vapor quality outside 0 to 1
     * @throws AmbiguousStateException when more than one state has both properties
     */
    public function from(
        ?UnitValue $pressure = null,
        ?UnitValue $temperature = null,
        ?UnitValue $enthalpy = null,
        ?UnitValue $entropy = null,
        ?UnitValue $quality = null,
        ?UnitValue $density = null,
    ): SteamState {
        return $this->solve(fn (): State => Steam::from(
            pressure: self::optional($pressure, UnitType::Pressure),
            temperature: self::optional($temperature, UnitType::Temperature),
            enthalpy: self::optional($enthalpy, UnitType::SpecificEnergy),
            entropy: self::optional($entropy, UnitType::SpecificEntropy),
            quality: self::optional($quality, UnitType::Fraction),
            density: self::optional($density, UnitType::Density),
        ));
    }

    public function fromPressureAndTemperature(UnitValue $pressure, UnitValue $temperature): SteamState
    {
        return $this->result(Steam::fromPressureAndTemperature(
            self::standard($pressure, UnitType::Pressure),
            self::standard($temperature, UnitType::Temperature),
        ));
    }

    public function fromPressureAndEnthalpy(UnitValue $pressure, UnitValue $enthalpy): SteamState
    {
        return $this->result(Steam::fromPressureAndEnthalpy(
            self::standard($pressure, UnitType::Pressure),
            self::standard($enthalpy, UnitType::SpecificEnergy),
        ));
    }

    public function fromPressureAndEntropy(UnitValue $pressure, UnitValue $entropy): SteamState
    {
        return $this->result(Steam::fromPressureAndEntropy(
            self::standard($pressure, UnitType::Pressure),
            self::standard($entropy, UnitType::SpecificEntropy),
        ));
    }

    public function fromPressureAndQuality(UnitValue $pressure, UnitValue $quality): SteamState
    {
        return $this->result(Steam::fromPressureAndQuality(
            self::standard($pressure, UnitType::Pressure),
            self::standard($quality, UnitType::Fraction),
        ));
    }

    public function fromTemperatureAndQuality(UnitValue $temperature, UnitValue $quality): SteamState
    {
        return $this->result(Steam::fromTemperatureAndQuality(
            self::standard($temperature, UnitType::Temperature),
            self::standard($quality, UnitType::Fraction),
        ));
    }

    /**
     * @throws AmbiguousStateException
     */
    public function fromPressureAndDensity(UnitValue $pressure, UnitValue $density): SteamState
    {
        return $this->solve(fn (): State => Steam::fromPressureAndDensity(
            self::standard($pressure, UnitType::Pressure),
            self::standard($density, UnitType::Density),
        ));
    }

    /**
     * @throws AmbiguousStateException
     */
    public function fromTemperatureAndEnthalpy(UnitValue $temperature, UnitValue $enthalpy): SteamState
    {
        return $this->solve(fn (): State => Steam::fromTemperatureAndEnthalpy(
            self::standard($temperature, UnitType::Temperature),
            self::standard($enthalpy, UnitType::SpecificEnergy),
        ));
    }

    /**
     * @throws AmbiguousStateException
     */
    public function fromTemperatureAndEntropy(UnitValue $temperature, UnitValue $entropy): SteamState
    {
        return $this->solve(fn (): State => Steam::fromTemperatureAndEntropy(
            self::standard($temperature, UnitType::Temperature),
            self::standard($entropy, UnitType::SpecificEntropy),
        ));
    }

    public function fromTemperatureAndDensity(UnitValue $temperature, UnitValue $density): SteamState
    {
        return $this->result(Steam::fromTemperatureAndDensity(
            self::standard($temperature, UnitType::Temperature),
            self::standard($density, UnitType::Density),
        ));
    }

    public function fromEnthalpyAndEntropy(UnitValue $enthalpy, UnitValue $entropy): SteamState
    {
        return $this->result(Steam::fromEnthalpyAndEntropy(
            self::standard($enthalpy, UnitType::SpecificEnergy),
            self::standard($entropy, UnitType::SpecificEntropy),
        ));
    }

    /**
     * @throws AmbiguousStateException
     */
    public function fromEnthalpyAndQuality(UnitValue $enthalpy, UnitValue $quality): SteamState
    {
        return $this->solve(fn (): State => Steam::fromEnthalpyAndQuality(
            self::standard($enthalpy, UnitType::SpecificEnergy),
            self::standard($quality, UnitType::Fraction),
        ));
    }

    public function fromEnthalpyAndDensity(UnitValue $enthalpy, UnitValue $density): SteamState
    {
        return $this->result(Steam::fromEnthalpyAndDensity(
            self::standard($enthalpy, UnitType::SpecificEnergy),
            self::standard($density, UnitType::Density),
        ));
    }

    /**
     * @throws AmbiguousStateException
     */
    public function fromEntropyAndQuality(UnitValue $entropy, UnitValue $quality): SteamState
    {
        return $this->solve(fn (): State => Steam::fromEntropyAndQuality(
            self::standard($entropy, UnitType::SpecificEntropy),
            self::standard($quality, UnitType::Fraction),
        ));
    }

    public function fromEntropyAndDensity(UnitValue $entropy, UnitValue $density): SteamState
    {
        return $this->result(Steam::fromEntropyAndDensity(
            self::standard($entropy, UnitType::SpecificEntropy),
            self::standard($density, UnitType::Density),
        ));
    }

    /**
     * @throws AmbiguousStateException
     */
    public function fromQualityAndDensity(UnitValue $quality, UnitValue $density): SteamState
    {
        return $this->solve(fn (): State => Steam::fromQualityAndDensity(
            self::standard($quality, UnitType::Fraction),
            self::standard($density, UnitType::Density),
        ));
    }

    /**
     * Metastable (supercooled) vapor, from the supplementary equation of IAPWS-IF97.
     */
    public function metastableVaporFromPressureAndTemperature(UnitValue $pressure, UnitValue $temperature): SteamState
    {
        return $this->result(Steam::metastableVaporFromPressureAndTemperature(
            self::standard($pressure, UnitType::Pressure),
            self::standard($temperature, UnitType::Temperature),
        ));
    }

    /**
     * The temperature from the IF97 backward equations, in regions 1 and 2.
     */
    public function backwardTemperatureFromPressureAndEnthalpy(UnitValue $pressure, UnitValue $enthalpy): UnitValue
    {
        return $this->outputUnits->fromStandard(
            Steam::backwardTemperatureFromPressureAndEnthalpy(
                self::standard($pressure, UnitType::Pressure),
                self::standard($enthalpy, UnitType::SpecificEnergy),
            ),
            UnitType::Temperature,
        );
    }

    /**
     * The temperature from the IF97 backward equations, in regions 1 and 2.
     */
    public function backwardTemperatureFromPressureAndEntropy(UnitValue $pressure, UnitValue $entropy): UnitValue
    {
        return $this->outputUnits->fromStandard(
            Steam::backwardTemperatureFromPressureAndEntropy(
                self::standard($pressure, UnitType::Pressure),
                self::standard($entropy, UnitType::SpecificEntropy),
            ),
            UnitType::Temperature,
        );
    }

    /**
     * The state from the IF97 backward temperature and the basic equation of its region.
     */
    public function backwardStateFromPressureAndEnthalpy(UnitValue $pressure, UnitValue $enthalpy): SteamState
    {
        return $this->result(Steam::backwardStateFromPressureAndEnthalpy(
            self::standard($pressure, UnitType::Pressure),
            self::standard($enthalpy, UnitType::SpecificEnergy),
        ));
    }

    /**
     * The state from the IF97 backward temperature and the basic equation of its region.
     */
    public function backwardStateFromPressureAndEntropy(UnitValue $pressure, UnitValue $entropy): SteamState
    {
        return $this->result(Steam::backwardStateFromPressureAndEntropy(
            self::standard($pressure, UnitType::Pressure),
            self::standard($entropy, UnitType::SpecificEntropy),
        ));
    }

    /**
     * The saturated liquid and saturated vapor at a pressure, as single-phase states with a null
     * quality.
     *
     * @return array{SteamState, SteamState}
     */
    public function saturatedStatesAtPressure(UnitValue $pressure): array
    {
        [$liquid, $vapor] = Steam::saturatedStatesAtPressure(self::standard($pressure, UnitType::Pressure));

        return [$this->result($liquid), $this->result($vapor)];
    }

    /**
     * The saturated liquid and saturated vapor at a temperature, as single-phase states with a
     * null quality.
     *
     * @return array{SteamState, SteamState}
     */
    public function saturatedStatesAtTemperature(UnitValue $temperature): array
    {
        [$liquid, $vapor] = Steam::saturatedStatesAtTemperature(self::standard($temperature, UnitType::Temperature));

        return [$this->result($liquid), $this->result($vapor)];
    }

    public function saturationPressure(UnitValue $temperature): UnitValue
    {
        return $this->outputUnits->fromStandard(
            Steam::saturationPressure(self::standard($temperature, UnitType::Temperature)),
            UnitType::Pressure,
        );
    }

    public function saturationTemperature(UnitValue $pressure): UnitValue
    {
        return $this->outputUnits->fromStandard(
            Steam::saturationTemperature(self::standard($pressure, UnitType::Pressure)),
            UnitType::Temperature,
        );
    }

    public function region(UnitValue $pressure, UnitValue $temperature): Region
    {
        return Steam::region(
            self::standard($pressure, UnitType::Pressure),
            self::standard($temperature, UnitType::Temperature),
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

    private function result(State $state): SteamState
    {
        return SteamState::fromState($state, $this->outputUnits);
    }

    /**
     * The result of a calculation that can match more than one state, with an ambiguity
     * rethrown with its states in the output units.
     *
     * @param  Closure(): State  $calculation
     *
     * @throws AmbiguousStateException
     */
    private function solve(Closure $calculation): SteamState
    {
        try {
            return $this->result($calculation());
        } catch (StandardAmbiguousStateException $exception) {
            throw new AmbiguousStateException(
                $exception,
                array_map($this->result(...), $exception->states),
            );
        }
    }
}
