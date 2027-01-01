<?php

namespace IapwsUnits;

use HumidAir\Exceptions\ConvergenceException;
use HumidAir\Exceptions\OutOfRangeException;
use HumidAir\State;
use JsonSerializable;
use UnitValues\UnitSystem;
use UnitValues\UnitType;
use UnitValues\UnitValue;

/**
 * A state of humid air with its properties as unit values in a chosen unit system.
 *
 * The specific properties are per mass of humid air; see enthalpyPerDryAir(), entropyPerDryAir(),
 * and volumePerDryAir() for those per mass of dry air, as on psychrometric charts. The humidity
 * ratio and those three are null for pure water vapor, which has no dry air.
 *
 * The enthalpy and entropy of dry air are zero at 0 °C and 1 atm in every unit system, including
 * US customary units, where many tables and charts use 0 °F instead.
 *
 * The isothermal compressibility and isobaric expansivity, which unit-values has no units for, are
 * in $standardState, in 1/MPa and 1/K.
 */
final readonly class HumidAirState implements JsonSerializable
{
    /**
     * @internal States come from HumidAirProperties or fromState(); constructing one directly is not part of the public API.
     */
    public function __construct(
        public State $standardState,
        public UnitValue $pressure,
        public UnitValue $temperature,
        public UnitValue $specificVolume,
        public UnitValue $density,
        public UnitValue $specificInternalEnergy,
        public UnitValue $specificEnthalpy,
        public UnitValue $specificEntropy,
        public UnitValue $isobaricHeatCapacity,
        public UnitValue $isochoricHeatCapacity,
        public UnitValue $speedOfSound,
        public ?UnitValue $humidityRatio,
        public UnitValue $waterMassFraction,
        public UnitValue $airMassFraction,
        public UnitValue $waterMoleFraction,
        public UnitValue $waterPartialPressure,
        public ?UnitValue $waterChemicalPotential,
    ) {}

    /**
     * Express a state of humid air, in its standard metric units, in the given unit system.
     */
    public static function fromState(State $state, UnitSystem $units): self
    {
        return new self(
            standardState: $state,
            pressure: $units->fromStandard($state->pressure, UnitType::Pressure),
            temperature: $units->fromStandard($state->temperature, UnitType::Temperature),
            specificVolume: $units->fromStandard($state->specificVolume, UnitType::SpecificVolume),
            density: $units->fromStandard($state->density, UnitType::Density),
            specificInternalEnergy: $units->fromStandard($state->specificInternalEnergy, UnitType::SpecificEnergy),
            specificEnthalpy: $units->fromStandard($state->specificEnthalpy, UnitType::SpecificEnergy),
            specificEntropy: $units->fromStandard($state->specificEntropy, UnitType::SpecificEntropy),
            isobaricHeatCapacity: $units->fromStandard($state->isobaricHeatCapacity, UnitType::SpecificHeatCapacity),
            isochoricHeatCapacity: $units->fromStandard($state->isochoricHeatCapacity, UnitType::SpecificHeatCapacity),
            speedOfSound: $units->fromStandard($state->speedOfSound, UnitType::Speed),
            humidityRatio: is_finite($state->humidityRatio) ? $units->fromStandard($state->humidityRatio, UnitType::Fraction) : null,
            waterMassFraction: $units->fromStandard($state->waterMassFraction, UnitType::Fraction),
            airMassFraction: $units->fromStandard($state->airMassFraction, UnitType::Fraction),
            waterMoleFraction: $units->fromStandard($state->waterMoleFraction, UnitType::Fraction),
            waterPartialPressure: $units->fromStandard($state->waterPartialPressure, UnitType::Pressure),
            waterChemicalPotential: $state->waterChemicalPotential === null ? null : $units->fromStandard($state->waterChemicalPotential, UnitType::SpecificEnergy),
        );
    }

    /**
     * The same state in another unit system.
     */
    public function inUnits(UnitSystem $units): self
    {
        return self::fromState($this->standardState, $units);
    }

    /**
     * The relative humidity, in the unit of the other fractions; over ice below the freezing point.
     *
     * @throws ConvergenceException
     */
    public function relativeHumidity(): UnitValue
    {
        return self::like($this->waterMassFraction, $this->standardState->relativeHumidity());
    }

    /**
     * The dew point, or frost point below freezing, in the unit of the temperature.
     *
     * @throws OutOfRangeException for dry air, or when it is below 193 K
     * @throws ConvergenceException
     */
    public function dewPointTemperature(): UnitValue
    {
        return self::like($this->temperature, $this->standardState->dewPointTemperature());
    }

    /**
     * The thermodynamic wet-bulb temperature, in the unit of the temperature.
     *
     * @throws OutOfRangeException when it is below 193 K
     * @throws ConvergenceException
     */
    public function wetBulbTemperature(): UnitValue
    {
        return self::like($this->temperature, $this->standardState->wetBulbTemperature());
    }

    /**
     * The enthalpy per mass of dry air, or null for pure water vapor.
     */
    public function enthalpyPerDryAir(): ?UnitValue
    {
        return $this->humidityRatio === null ? null : self::like($this->specificEnthalpy, $this->standardState->enthalpyPerDryAir());
    }

    /**
     * The entropy per mass of dry air, or null for pure water vapor.
     */
    public function entropyPerDryAir(): ?UnitValue
    {
        return $this->humidityRatio === null ? null : self::like($this->specificEntropy, $this->standardState->entropyPerDryAir());
    }

    /**
     * The volume per mass of dry air, or null for pure water vapor.
     */
    public function volumePerDryAir(): ?UnitValue
    {
        return $this->humidityRatio === null ? null : self::like($this->specificVolume, $this->standardState->volumePerDryAir());
    }

    /**
     * The specific Gibbs free energy g = h − Ts, in the unit of the specific enthalpy.
     */
    public function specificGibbsEnergy(): UnitValue
    {
        return self::like($this->specificEnthalpy, $this->standardState->specificGibbsEnergy());
    }

    /**
     * The properties, without those calculated when called, such as the relative humidity.
     *
     * @return array<string, array{value: float, unit: string, type: string}|null>
     */
    public function toArray(): array
    {
        return [
            'pressure' => $this->pressure->toArray(),
            'temperature' => $this->temperature->toArray(),
            'specific_volume' => $this->specificVolume->toArray(),
            'density' => $this->density->toArray(),
            'specific_internal_energy' => $this->specificInternalEnergy->toArray(),
            'specific_enthalpy' => $this->specificEnthalpy->toArray(),
            'specific_entropy' => $this->specificEntropy->toArray(),
            'isobaric_heat_capacity' => $this->isobaricHeatCapacity->toArray(),
            'isochoric_heat_capacity' => $this->isochoricHeatCapacity->toArray(),
            'speed_of_sound' => $this->speedOfSound->toArray(),
            'humidity_ratio' => $this->humidityRatio?->toArray(),
            'water_mass_fraction' => $this->waterMassFraction->toArray(),
            'air_mass_fraction' => $this->airMassFraction->toArray(),
            'water_mole_fraction' => $this->waterMoleFraction->toArray(),
            'water_partial_pressure' => $this->waterPartialPressure->toArray(),
            'water_chemical_potential' => $this->waterChemicalPotential?->toArray(),
        ];
    }

    /**
     * @return array<string, array{value: float, unit: string, type: string}|null>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * A value in standard units as a unit value of the same type and unit as another.
     */
    private static function like(UnitValue $other, float $standardValue): UnitValue
    {
        return UnitValue::fromStandard($standardValue, $other->type, $other->measurementUnit());
    }
}
