<?php

namespace IapwsIf97Units\Tests;

use Closure;
use IapwsIf97\Exceptions\InvalidArgumentException;
use IapwsIf97\Exceptions\OutOfRangeException;
use IapwsIf97\Phase;
use IapwsIf97\Region;
use IapwsIf97\Steam;
use IapwsIf97Units\Exceptions\AmbiguousStateException;
use IapwsIf97Units\SteamProperties;
use IapwsIf97Units\SteamState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;
use UnitValues\Enums\FractionUnit;
use UnitValues\Enums\PressureUnit;
use UnitValues\Enums\SpecificEnergyUnit;
use UnitValues\Enums\SpecificEntropyUnit;
use UnitValues\Enums\TemperatureUnit;
use UnitValues\Exceptions\InvalidValueException;
use UnitValues\Exceptions\UnitTypeMismatchException;
use UnitValues\UnitSystem;
use UnitValues\UnitType;
use UnitValues\UnitValue;

/**
 * @phpstan-type Property 'pressure'|'temperature'|'enthalpy'|'entropy'|'quality'|'density'
 */
class SteamPropertiesTest extends TestCase
{
    public function test_it_converts_inputs_to_standard_units_and_results_to_the_output_units(): void
    {
        $properties = new SteamProperties(UnitSystem::usCustomary());

        $state = $properties->fromPressureAndTemperature(new UnitValue(1000.0, 'psia'), new UnitValue(1000.0, '°F'));
        $expected = Steam::fromPressureAndTemperature(1000.0 * 0.006894757293168361, (1000.0 + 459.67) * 5.0 / 9.0);

        $this->assertSame(Region::SuperheatedVapor, $state->region);
        $this->assertSame('psia', $state->pressure->unit);
        $this->assertEqualsWithDelta(1000.0, $state->pressure->value, 1e-9);
        $this->assertSame('°F', $state->temperature->unit);
        $this->assertEqualsWithDelta(1000.0, $state->temperature->value, 1e-9);
        $this->assertSame('Btu/lb', $state->specificEnthalpy->unit);
        $this->assertEqualsWithDelta($expected->specificEnthalpy / 2.326, $state->specificEnthalpy->value, 1e-9);
        $this->assertSame(UnitType::SpecificEntropy, $state->specificEntropy->type);
        $this->assertEqualsWithDelta($expected->specificEntropy / 4.1868, $state->specificEntropy->value, 1e-12);
        $this->assertSame(UnitType::SpecificHeatCapacity, $state->isobaricHeatCapacity?->type);
        $this->assertSame('ft³/lb', $state->specificVolume->unit);
        $this->assertSame('ft/s', $state->speedOfSound?->unit);
        $this->assertEqualsWithDelta($expected->speedOfSound / 0.3048, $state->speedOfSound->value, 1e-9);
        $this->assertNull($state->quality);
    }

    public function test_results_default_to_the_standard_metric_units(): void
    {
        $state = (new SteamProperties)->fromPressureAndTemperature(new UnitValue(30.0, 'bar'), new UnitValue(226.85, '°C'));
        $expected = Steam::fromPressureAndTemperature(3.0, 500.0);

        $this->assertSame('MPa', $state->pressure->unit);
        $this->assertSame('kJ/kg', $state->specificEnthalpy->unit);
        $this->assertEqualsWithDelta($expected->specificEnthalpy, $state->specificEnthalpy->value, 1e-9);
        $this->assertSame($expected->specificVolume, $state->standardState->specificVolume);
    }

    public function test_inputs_in_entropy_and_enthalpy_units_reach_the_calculation_in_standard_units(): void
    {
        $properties = new SteamProperties(UnitSystem::metric());

        $fromEntropy = $properties->fromPressureAndEntropy(
            new UnitValue(1000.0, 'kPa'),
            new UnitValue(1.6, 'Btu/(lb·°F)', UnitType::SpecificEntropy),
        );
        $fromEnthalpy = $properties->fromPressureAndEnthalpy(new UnitValue(10.0, 'bar'), new UnitValue(1200.0, 'Btu/lb'));

        $this->assertEqualsWithDelta(Steam::fromPressureAndEntropy(1.0, 1.6 * 4.1868)->temperature - 273.15, $fromEntropy->temperature->value, 1e-9);
        $this->assertEqualsWithDelta(Steam::fromPressureAndEnthalpy(1.0, 1200.0 * 2.326)->temperature - 273.15, $fromEnthalpy->temperature->value, 1e-9);
        $this->assertSame('°C', $fromEnthalpy->temperature->unit);
    }

    public function test_two_phase_states_take_and_return_quality_in_any_fraction_unit(): void
    {
        $properties = new SteamProperties(UnitSystem::standard()->with(UnitType::Fraction, '%'));

        $state = $properties->fromPressureAndQuality(new UnitValue(1.0, 'MPa'), new UnitValue(90.0, '%'));

        $this->assertSame(Region::TwoPhase, $state->region);
        $this->assertSame('%', $state->quality?->unit);
        $this->assertEqualsWithDelta(90.0, $state->quality->value, 1e-9);
        $this->assertNull($state->isobaricHeatCapacity);
        $this->assertNull($state->speedOfSound);
    }

    public function test_saturation_values_are_returned_in_the_output_units(): void
    {
        $properties = new SteamProperties(UnitSystem::usCustomary());

        $temperature = $properties->saturationTemperature(new UnitValue(1.0, 'atm'));
        $pressure = $properties->saturationPressure(new UnitValue(100.0, '°C'));
        [$liquid, $vapor] = $properties->saturatedStatesAtPressure(new UnitValue(0.0, 'psig'));

        $this->assertSame('°F', $temperature->unit);
        $this->assertEqualsWithDelta(Steam::saturationTemperature(0.101325) * 9.0 / 5.0 - 459.67, $temperature->value, 1e-9);
        $this->assertSame('psia', $pressure->unit);
        $this->assertEqualsWithDelta(Steam::saturationPressure(373.15) / 0.006894757293168361, $pressure->value, 1e-9);
        $this->assertEqualsWithDelta($temperature->value, $liquid->temperature->value, 1e-9);
        $this->assertGreaterThan($liquid->specificEnthalpy->value, $vapor->specificEnthalpy->value);
    }

    public function test_states_can_be_re_expressed_in_another_unit_system(): void
    {
        $standard = (new SteamProperties)->fromPressureAndTemperature(new UnitValue(3.0, 'MPa'), new UnitValue(500.0, 'K'));

        $us = $standard->inUnits(UnitSystem::usCustomary());

        $this->assertSame('°F', $us->temperature->unit);
        $this->assertEqualsWithDelta(440.33, $us->temperature->value, 1e-9);
        $this->assertSame($standard->standardState, $us->standardState);
        $this->assertSame(['value' => $us->specificEnthalpy->value, 'unit' => 'Btu/lb', 'type' => 'specific_energy'], $us->toArray()['specific_enthalpy']);
    }

    public function test_it_rejects_inputs_of_the_wrong_unit_type(): void
    {
        $this->expectException(UnitTypeMismatchException::class);

        (new SteamProperties)->fromPressureAndTemperature(new UnitValue(500.0, '°F'), new UnitValue(100.0, 'psia'));
    }

    public function test_it_rejects_a_heat_capacity_given_as_entropy(): void
    {
        $this->expectException(UnitTypeMismatchException::class);

        (new SteamProperties)->fromPressureAndEntropy(
            new UnitValue(1.0, 'MPa'),
            new UnitValue(6.5, 'kJ/(kg·K)', UnitType::SpecificHeatCapacity),
        );
    }

    public function test_it_takes_enum_unit_inputs_and_returns_results_in_a_custom_unit_system(): void
    {
        $properties = new SteamProperties(UnitSystem::custom(
            pressure: PressureUnit::Kilopascal,
            temperature: TemperatureUnit::Celsius,
            specificEnergy: SpecificEnergyUnit::KilojoulePerKilogram,
            specificEntropy: SpecificEntropyUnit::JoulePerKilogramKelvin,
            fraction: FractionUnit::Percent,
        ));

        $state = $properties->fromPressureAndEntropy(
            new UnitValue(150.0, PressureUnit::PsiAbsolute),
            new UnitValue(1.5, SpecificEntropyUnit::BtuPerPoundFahrenheit),
        );
        $expected = Steam::fromPressureAndEntropy(150.0 * 0.006894757293168361, 1.5 * 4.1868);

        $this->assertSame(Region::TwoPhase, $state->region);
        $this->assertEqualsWithDelta($expected->pressure * 1000.0, $state->pressure->value, 1e-9);
        $this->assertSame(TemperatureUnit::Celsius, $state->temperature->measurementUnit());
        $this->assertEqualsWithDelta($expected->temperature - 273.15, $state->temperature->value, 1e-9);
        $this->assertEqualsWithDelta(1.5 * 4186.8, $state->specificEntropy->value, 1e-6);
        $this->assertEqualsWithDelta($expected->quality * 100.0, $state->quality?->value, 1e-9);
        $this->assertSame('m³/kg', $state->specificVolume->unit);
    }

    public function test_temperature_based_saturation_methods_and_region_take_unit_inputs(): void
    {
        $properties = new SteamProperties(UnitSystem::metric());

        $state = $properties->fromTemperatureAndQuality(new UnitValue(212.0, '°F'), new UnitValue(0.5, FractionUnit::Fraction));
        [$liquid, $vapor] = $properties->saturatedStatesAtTemperature(new UnitValue(373.15, 'K'));
        $expected = Steam::fromTemperatureAndQuality(373.15, 0.5);

        $this->assertSame(Region::TwoPhase, $state->region);
        $this->assertEqualsWithDelta($expected->pressure * 10.0, $state->pressure->value, 1e-9);
        $this->assertSame('bar', $state->pressure->unit);
        $this->assertEqualsWithDelta(100.0, $liquid->temperature->value, 1e-9);
        $this->assertSame(Region::CompressedLiquid, $liquid->region);
        $this->assertSame(Region::SuperheatedVapor, $vapor->region);
        $this->assertSame(Region::CompressedLiquid, $properties->region(new UnitValue(100.0, 'bar'), new UnitValue(100.0, '°C')));
    }

    public function test_with_output_units_returns_a_copy_in_the_new_units(): void
    {
        $standard = new SteamProperties;
        $us = $standard->withOutputUnits(UnitSystem::usCustomary());

        $this->assertNotSame($standard, $us);
        $this->assertSame('K', $standard->saturationTemperature(new UnitValue(1.0, 'atm'))->unit);
        $this->assertSame('°F', $us->saturationTemperature(new UnitValue(1.0, 'atm'))->unit);
    }

    public function test_states_encode_to_json_as_their_array_form(): void
    {
        $state = (new SteamProperties)->fromPressureAndQuality(new UnitValue(1.0, 'MPa'), new UnitValue(0.9, 'fraction'));

        $this->assertSame(json_encode($state->toArray()), json_encode($state));
    }

    public function test_out_of_range_states_throw_the_iapws_if97_exception(): void
    {
        $this->expectException(OutOfRangeException::class);

        (new SteamProperties)->fromPressureAndTemperature(new UnitValue(1000.0, 'psia'), new UnitValue(5000.0, '°F'));
    }

    /**
     * Each pair method with inputs in US customary units, and the IapwsIf97\Steam method with the
     * same values in standard units.
     *
     * @return iterable<string, array{string, Property, float, Property, float}>
     */
    public static function propertyPairs(): iterable
    {
        // Superheated vapor at 1 MPa and 500 K; two-phase states at 1 MPa.
        $vapor = Steam::fromPressureAndTemperature(1.0, 500.0);
        $wet = Steam::fromPressureAndQuality(1.0, 0.2);
        $wetter = Steam::fromPressureAndQuality(1.0, 0.6);

        yield 'pressure and density' => ['fromPressureAndDensity', 'pressure', 1.0, 'density', $vapor->density];
        yield 'temperature and enthalpy' => ['fromTemperatureAndEnthalpy', 'temperature', 500.0, 'enthalpy', $vapor->specificEnthalpy];
        yield 'temperature and entropy' => ['fromTemperatureAndEntropy', 'temperature', 500.0, 'entropy', $vapor->specificEntropy];
        yield 'temperature and density' => ['fromTemperatureAndDensity', 'temperature', 500.0, 'density', $vapor->density];
        yield 'enthalpy and entropy' => ['fromEnthalpyAndEntropy', 'enthalpy', $vapor->specificEnthalpy, 'entropy', $vapor->specificEntropy];
        yield 'enthalpy and quality' => ['fromEnthalpyAndQuality', 'enthalpy', $wet->specificEnthalpy, 'quality', 0.2];
        yield 'enthalpy and density' => ['fromEnthalpyAndDensity', 'enthalpy', $vapor->specificEnthalpy, 'density', $vapor->density];
        yield 'entropy and quality' => ['fromEntropyAndQuality', 'entropy', $wet->specificEntropy, 'quality', 0.2];
        yield 'entropy and density' => ['fromEntropyAndDensity', 'entropy', $vapor->specificEntropy, 'density', $vapor->density];
        yield 'quality and density' => ['fromQualityAndDensity', 'quality', 0.6, 'density', $wetter->density];
    }

    /**
     * @param  Property  $first
     * @param  Property  $second
     */
    #[DataProvider('propertyPairs')]
    public function test_each_property_pair_takes_inputs_in_any_units(string $method, string $first, float $firstValue, string $second, float $secondValue): void
    {
        $properties = new SteamProperties(UnitSystem::usCustomary());
        $expected = Steam::from(...[$first => $firstValue, $second => $secondValue]);

        $state = $properties->{$method}(self::usValue($first, $firstValue), self::usValue($second, $secondValue));
        $fromNamed = $properties->from(...[$first => self::usValue($first, $firstValue), $second => self::usValue($second, $secondValue)]);

        $this->assertInstanceOf(SteamState::class, $state);
        $this->assertSame($expected->region, $state->region);
        $this->assertSame('psia', $state->pressure->unit);
        $this->assertEqualsWithDelta($expected->pressure, $state->pressure->toStandard(), 1e-9 * $expected->pressure);
        $this->assertEqualsWithDelta($expected->temperature, $state->temperature->toStandard(), 1e-7);
        $this->assertEqualsWithDelta($expected->specificEnthalpy, $state->specificEnthalpy->toStandard(), 1e-7);
        $this->assertEqualsWithDelta($state->pressure->value, $fromNamed->pressure->value, 1e-9 * $state->pressure->value);
        $this->assertEqualsWithDelta($state->temperature->value, $fromNamed->temperature->value, 1e-7);
    }

    public function test_from_rejects_an_input_of_the_wrong_unit_type(): void
    {
        $this->expectException(UnitTypeMismatchException::class);

        (new SteamProperties)->from(pressure: new UnitValue(1.0, 'MPa'), density: new UnitValue(1.0, 'm³/kg'));
    }

    public function test_from_needs_exactly_two_properties(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new SteamProperties)->from(pressure: new UnitValue(1.0, 'MPa'));
    }

    public function test_an_ambiguous_pair_lists_its_states_in_the_output_units(): void
    {
        $properties = new SteamProperties(UnitSystem::usCustomary());

        try {
            $properties->fromTemperatureAndEnthalpy(new UnitValue(300.0, 'K'), new UnitValue(150.0, 'kJ/kg'));
            $this->fail('Expected an AmbiguousStateException.');
        } catch (AmbiguousStateException $exception) {
            $this->assertCount(2, $exception->states);
            [$wet, $liquid] = $exception->states;
            $this->assertSame(Region::TwoPhase, $wet->region);
            $this->assertSame(Phase::Liquid, $liquid->phase);
            $this->assertSame('psia', $liquid->pressure->unit);
            $this->assertEqualsWithDelta(41.2796474559, $liquid->pressure->toStandard(), 1e-6);
            $this->assertInstanceOf(\IapwsIf97\Exceptions\AmbiguousStateException::class, $exception->getPrevious());
            $this->assertSame($exception->getPrevious()->getMessage(), $exception->getMessage());
            $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        }
    }

    public function test_metastable_vapor_takes_unit_inputs(): void
    {
        $state = (new SteamProperties(UnitSystem::metric()))->metastableVaporFromPressureAndTemperature(
            new UnitValue(1.0, 'bar'),
            new UnitValue(365.0, 'K'),
        );

        $this->assertSame(Region::SuperheatedVapor, $state->region);
        $this->assertEqualsWithDelta(Steam::metastableVaporFromPressureAndTemperature(0.1, 365.0)->specificEnthalpy, $state->specificEnthalpy->value, 1e-9);
        $this->assertEqualsWithDelta(91.85, $state->temperature->value, 1e-9);
    }

    public function test_backward_equations_take_unit_inputs_and_return_output_units(): void
    {
        $properties = new SteamProperties(UnitSystem::metric());
        $pressure = new UnitValue(30.0, 'bar');
        $enthalpy = new UnitValue(500.0, 'kJ/kg');
        $entropy = new UnitValue(0.5, 'kJ/(kg·K)', UnitType::SpecificEntropy);

        $fromEnthalpy = $properties->backwardTemperatureFromPressureAndEnthalpy($pressure, $enthalpy);
        $fromEntropy = $properties->backwardTemperatureFromPressureAndEntropy($pressure, $entropy);

        $this->assertSame('°C', $fromEnthalpy->unit);
        $this->assertEqualsWithDelta(Steam::backwardTemperatureFromPressureAndEnthalpy(3.0, 500.0) - 273.15, $fromEnthalpy->value, 1e-9);
        $this->assertEqualsWithDelta(Steam::backwardTemperatureFromPressureAndEntropy(3.0, 0.5) - 273.15, $fromEntropy->value, 1e-9);
        $this->assertEqualsWithDelta($fromEnthalpy->value, $properties->backwardStateFromPressureAndEnthalpy($pressure, $enthalpy)->temperature->value, 1e-9);
        $this->assertEqualsWithDelta($fromEntropy->value, $properties->backwardStateFromPressureAndEntropy($pressure, $entropy)->temperature->value, 1e-9);
    }

    public function test_states_have_a_phase_and_a_specific_gibbs_energy(): void
    {
        $state = (new SteamProperties(UnitSystem::usCustomary()))->fromPressureAndTemperature(new UnitValue(1.0, 'MPa'), new UnitValue(500.0, 'K'));

        $this->assertSame(Phase::Vapor, $state->phase);
        $this->assertSame('vapor', $state->toArray()['phase']);
        $this->assertSame('Btu/lb', $state->specificGibbsEnergy()->unit);
        $this->assertEqualsWithDelta($state->standardState->specificGibbsEnergy(), $state->specificGibbsEnergy()->toStandard(), 1e-9);
    }

    /**
     * @param  Property  $property
     */
    private static function usValue(string $property, float $standardValue): UnitValue
    {
        $type = match ($property) {
            'pressure' => UnitType::Pressure,
            'temperature' => UnitType::Temperature,
            'enthalpy' => UnitType::SpecificEnergy,
            'entropy' => UnitType::SpecificEntropy,
            'quality' => UnitType::Fraction,
            'density' => UnitType::Density,
        };

        return UnitSystem::usCustomary()->fromStandard($standardValue, $type);
    }

    public function test_every_public_steam_method_has_a_unit_value_counterpart(): void
    {
        $parameterNames = fn (ReflectionMethod $method): array => array_map(
            fn (ReflectionParameter $parameter): string => $parameter->getName(),
            $method->getParameters(),
        );

        foreach ((new ReflectionClass(Steam::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $name = $method->getName();
            $this->assertTrue(method_exists(SteamProperties::class, $name), "SteamProperties has no {$name}().");
            $this->assertSame($parameterNames($method), $parameterNames(new ReflectionMethod(SteamProperties::class, $name)), "{$name}() takes different arguments.");
        }
    }

    /**
     * Each method that can match more than one state, with the number of states an ambiguous pair
     * matches and the call that gives it.
     *
     * @return iterable<string, array{int, Closure(SteamProperties): SteamState}>
     */
    public static function ambiguousPairs(): iterable
    {
        $pressure = new UnitValue(0.1, 'MPa');
        $liquidDensity = new UnitValue(Steam::fromPressureAndTemperature(0.1, 275.0)->density, 'kg/m³');
        $coldTemperature = new UnitValue(274.0, 'K');
        $coldEntropy = new UnitValue(Steam::fromPressureAndTemperature(10.0, 274.0)->specificEntropy, SpecificEntropyUnit::KilojoulePerKilogramKelvin);
        $wetEntropy = new UnitValue(Steam::fromTemperatureAndQuality(400.0, 0.45)->specificEntropy, SpecificEntropyUnit::KilojoulePerKilogramKelvin);
        $saturatedDensity = new UnitValue(Steam::fromTemperatureAndQuality(275.0, 0.0)->density, 'kg/m³');

        yield 'pressure and density' => [2, fn (SteamProperties $p): SteamState => $p->fromPressureAndDensity($pressure, $liquidDensity)];
        yield 'temperature and enthalpy' => [2, fn (SteamProperties $p): SteamState => $p->fromTemperatureAndEnthalpy(new UnitValue(300.0, 'K'), new UnitValue(150.0, 'kJ/kg'))];
        yield 'temperature and entropy' => [3, fn (SteamProperties $p): SteamState => $p->fromTemperatureAndEntropy($coldTemperature, $coldEntropy)];
        yield 'enthalpy and quality' => [2, fn (SteamProperties $p): SteamState => $p->fromEnthalpyAndQuality(new UnitValue(2750.0, 'kJ/kg'), new UnitValue(100.0, '%'))];
        yield 'entropy and quality' => [2, fn (SteamProperties $p): SteamState => $p->fromEntropyAndQuality($wetEntropy, new UnitValue(45.0, '%'))];
        yield 'quality and density' => [2, fn (SteamProperties $p): SteamState => $p->fromQualityAndDensity(new UnitValue(0.0, '%'), $saturatedDensity)];
        yield 'from()' => [2, fn (SteamProperties $p): SteamState => $p->from(pressure: $pressure, density: $liquidDensity)];
    }

    /**
     * @param  Closure(SteamProperties): SteamState  $call
     */
    #[DataProvider('ambiguousPairs')]
    public function test_every_ambiguous_pair_is_rethrown_with_states_in_the_output_units(int $count, Closure $call): void
    {
        try {
            $call(new SteamProperties(UnitSystem::metric()));
            $this->fail('Expected an AmbiguousStateException.');
        } catch (AmbiguousStateException $exception) {
            $this->assertCount($count, $exception->states);
            $this->assertInstanceOf(\IapwsIf97\Exceptions\AmbiguousStateException::class, $exception->getPrevious());

            foreach ($exception->states as $state) {
                $this->assertSame('bar', $state->pressure->unit);
                $this->assertSame('°C', $state->temperature->unit);
            }
        }
    }

    public function test_an_input_that_overflows_in_the_standard_unit_throws_when_used(): void
    {
        $enthalpy = new UnitValue(1e308, 'Btu/lb');

        $this->expectException(InvalidValueException::class);

        (new SteamProperties)->fromPressureAndEnthalpy(new UnitValue(1.0, 'MPa'), $enthalpy);
    }
}
