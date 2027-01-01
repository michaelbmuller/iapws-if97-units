<?php

namespace IapwsUnits;

use Iapws95\Phase;
use Iapws95\State;
use JsonSerializable;
use UnitValues\UnitSystem;
use UnitValues\UnitType;
use UnitValues\UnitValue;

/**
 * An IAPWS-95 state with its properties as unit values in a chosen unit system.
 *
 * Two-phase states have a vapor quality and no heat capacities or speed of sound. The isothermal
 * compressibility and isobaric expansivity, which unit-values has no units for, are in
 * $standardState, in 1/MPa and 1/K.
 */
final readonly class WaterState implements JsonSerializable
{
    /**
     * @internal States come from WaterProperties or fromState(); constructing one directly is not part of the public API.
     */
    public function __construct(
        public State $standardState,
        public Phase $phase,
        public UnitValue $pressure,
        public UnitValue $temperature,
        public UnitValue $specificVolume,
        public UnitValue $density,
        public UnitValue $specificInternalEnergy,
        public UnitValue $specificEnthalpy,
        public UnitValue $specificEntropy,
        public ?UnitValue $isobaricHeatCapacity,
        public ?UnitValue $isochoricHeatCapacity,
        public ?UnitValue $speedOfSound,
        public ?UnitValue $quality,
    ) {}

    /**
     * Express an IAPWS-95 state, in its standard metric units, in the given unit system.
     */
    public static function fromState(State $state, UnitSystem $units): self
    {
        $value = fn (?float $standardValue, UnitType $type): ?UnitValue => $standardValue === null
            ? null
            : $units->fromStandard($standardValue, $type);

        return new self(
            standardState: $state,
            phase: $state->phase,
            pressure: $units->fromStandard($state->pressure, UnitType::Pressure),
            temperature: $units->fromStandard($state->temperature, UnitType::Temperature),
            specificVolume: $units->fromStandard($state->specificVolume, UnitType::SpecificVolume),
            density: $units->fromStandard($state->density, UnitType::Density),
            specificInternalEnergy: $units->fromStandard($state->specificInternalEnergy, UnitType::SpecificEnergy),
            specificEnthalpy: $units->fromStandard($state->specificEnthalpy, UnitType::SpecificEnergy),
            specificEntropy: $units->fromStandard($state->specificEntropy, UnitType::SpecificEntropy),
            isobaricHeatCapacity: $value($state->isobaricHeatCapacity, UnitType::SpecificHeatCapacity),
            isochoricHeatCapacity: $value($state->isochoricHeatCapacity, UnitType::SpecificHeatCapacity),
            speedOfSound: $value($state->speedOfSound, UnitType::Speed),
            quality: $value($state->quality, UnitType::Fraction),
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
     * The specific Gibbs free energy g = h − Ts, in the unit of the specific enthalpy.
     */
    public function specificGibbsEnergy(): UnitValue
    {
        return UnitValue::fromStandard(
            $this->standardState->specificGibbsEnergy(),
            UnitType::SpecificEnergy,
            $this->specificEnthalpy->measurementUnit(),
        );
    }

    /**
     * The specific Helmholtz free energy f = u − Ts, in the unit of the specific enthalpy.
     */
    public function specificHelmholtzEnergy(): UnitValue
    {
        return UnitValue::fromStandard(
            $this->standardState->specificHelmholtzEnergy(),
            UnitType::SpecificEnergy,
            $this->specificEnthalpy->measurementUnit(),
        );
    }

    /**
     * @return array<string, array{value: float, unit: string, type: string}|string|null>
     */
    public function toArray(): array
    {
        return [
            'phase' => $this->phase->value,
            'pressure' => $this->pressure->toArray(),
            'temperature' => $this->temperature->toArray(),
            'specific_volume' => $this->specificVolume->toArray(),
            'density' => $this->density->toArray(),
            'specific_internal_energy' => $this->specificInternalEnergy->toArray(),
            'specific_enthalpy' => $this->specificEnthalpy->toArray(),
            'specific_entropy' => $this->specificEntropy->toArray(),
            'isobaric_heat_capacity' => $this->isobaricHeatCapacity?->toArray(),
            'isochoric_heat_capacity' => $this->isochoricHeatCapacity?->toArray(),
            'speed_of_sound' => $this->speedOfSound?->toArray(),
            'quality' => $this->quality?->toArray(),
        ];
    }

    /**
     * @return array<string, array{value: float, unit: string, type: string}|string|null>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
