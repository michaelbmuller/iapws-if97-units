<?php

namespace IapwsUnits\Tests;

use Closure;
use HumidAir\Exceptions\InvalidArgumentException;
use HumidAir\Exceptions\OutOfRangeException;
use HumidAir\HumidAir;
use HumidAir\State;
use Iapws95\Water;
use IapwsUnits\HumidAirProperties;
use IapwsUnits\HumidAirState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use UnitValues\Enums\FractionUnit;
use UnitValues\Enums\PressureUnit;
use UnitValues\Enums\TemperatureUnit;
use UnitValues\Exceptions\UnitTypeMismatchException;
use UnitValues\UnitSystem;
use UnitValues\UnitType;
use UnitValues\UnitValue;

class HumidAirPropertiesTest extends TestCase
{
    private const float PSI = 0.006894757293168361;

    public function test_it_converts_inputs_to_standard_units_and_results_to_the_output_units(): void
    {
        $state = (new HumidAirProperties(UnitSystem::usCustomary()))->fromRelativeHumidity(
            new UnitValue(14.696, 'psia'),
            new UnitValue(77.0, '°F'),
            new UnitValue(50.0, '%'),
        );
        $expected = HumidAir::fromRelativeHumidity(14.696 * self::PSI, 298.15, 0.5);

        $values = [
            ['psia', 14.696, $state->pressure],
            ['°F', 77.0, $state->temperature],
            ['ft³/lb', $expected->specificVolume * 0.45359237 / 0.3048 ** 3, $state->specificVolume],
            ['lb/ft³', $expected->density * 0.3048 ** 3 / 0.45359237, $state->density],
            ['Btu/lb', $expected->specificInternalEnergy / 2.326, $state->specificInternalEnergy],
            ['Btu/lb', $expected->specificEnthalpy / 2.326, $state->specificEnthalpy],
            ['Btu/(lb·°F)', $expected->specificEntropy / 4.1868, $state->specificEntropy],
            ['Btu/(lb·°F)', $expected->isobaricHeatCapacity / 4.1868, $state->isobaricHeatCapacity],
            ['Btu/(lb·°F)', $expected->isochoricHeatCapacity / 4.1868, $state->isochoricHeatCapacity],
            ['ft/s', $expected->speedOfSound / 0.3048, $state->speedOfSound],
            ['fraction', $expected->humidityRatio, $state->humidityRatio],
            ['fraction', $expected->waterMassFraction, $state->waterMassFraction],
            ['fraction', $expected->airMassFraction, $state->airMassFraction],
            ['fraction', $expected->waterMoleFraction, $state->waterMoleFraction],
            ['psia', $expected->waterPartialPressure / self::PSI, $state->waterPartialPressure],
            ['Btu/lb', $expected->waterChemicalPotential / 2.326, $state->waterChemicalPotential],
            ['fraction', 0.5, $state->relativeHumidity()],
            ['°F', $expected->dewPointTemperature() * 1.8 - 459.67, $state->dewPointTemperature()],
            ['°F', $expected->wetBulbTemperature() * 1.8 - 459.67, $state->wetBulbTemperature()],
            ['Btu/lb', $expected->enthalpyPerDryAir() / 2.326, $state->enthalpyPerDryAir()],
            ['Btu/(lb·°F)', $expected->entropyPerDryAir() / 4.1868, $state->entropyPerDryAir()],
            ['ft³/lb', $expected->volumePerDryAir() * 0.45359237 / 0.3048 ** 3, $state->volumePerDryAir()],
            ['Btu/lb', $expected->specificGibbsEnergy() / 2.326, $state->specificGibbsEnergy()],
        ];

        foreach ($values as $index => [$unit, $value, $actual]) {
            $this->assertSame($unit, $actual?->unit, "#{$index}");
            $this->assertEqualsWithDelta($value, $actual->value, 1e-8 * max(abs($value), 1.0), "#{$index}");
        }

        $this->assertSame(UnitType::SpecificEntropy, $state->entropyPerDryAir()?->type);
        $this->assertSame(UnitType::SpecificHeatCapacity, $state->isobaricHeatCapacity->type);
    }

    public function test_results_default_to_the_standard_metric_units(): void
    {
        $state = (new HumidAirProperties)->fromHumidityRatio(new UnitValue(1.0, 'atm'), new UnitValue(25.0, '°C'), new UnitValue(0.01, 'fraction'));
        $expected = HumidAir::fromHumidityRatio(0.101325, 298.15, 0.01);

        $this->assertSame('MPa', $state->pressure->unit);
        $this->assertSame('K', $state->dewPointTemperature()->unit);
        $this->assertEqualsWithDelta($expected->specificEnthalpy, $state->specificEnthalpy->value, 1e-9);
        $this->assertEqualsWithDelta($expected->isobaricExpansivity, $state->standardState->isobaricExpansivity, 1e-12);
    }

    /**
     * Each way of giving the humidity in mixed units, and the same calculation in standard units.
     *
     * @return iterable<string, array{Closure(HumidAirProperties): HumidAirState, Closure(): State}>
     */
    public static function calculations(): iterable
    {
        $pressure = new UnitValue(1000.0, 'mbar');
        $temperature = new UnitValue(86.0, '°F');

        yield 'dry' => [fn (HumidAirProperties $air): HumidAirState => $air->dry($pressure, $temperature), fn (): State => HumidAir::dry(0.1, 303.15)];
        yield 'saturated' => [fn (HumidAirProperties $air): HumidAirState => $air->saturated($pressure, $temperature), fn (): State => HumidAir::saturated(0.1, 303.15)];
        yield 'humidity ratio' => [fn (HumidAirProperties $air): HumidAirState => $air->fromHumidityRatio($pressure, $temperature, new UnitValue(1.2, '%')), fn (): State => HumidAir::fromHumidityRatio(0.1, 303.15, 0.012)];
        yield 'relative humidity' => [fn (HumidAirProperties $air): HumidAirState => $air->fromRelativeHumidity($pressure, $temperature, new UnitValue(0.4, FractionUnit::Fraction)), fn (): State => HumidAir::fromRelativeHumidity(0.1, 303.15, 0.4)];
        yield 'dew point' => [fn (HumidAirProperties $air): HumidAirState => $air->fromDewPoint($pressure, $temperature, new UnitValue(12.0, '°C')), fn (): State => HumidAir::fromDewPoint(0.1, 303.15, 285.15)];
        yield 'wet bulb' => [fn (HumidAirProperties $air): HumidAirState => $air->fromWetBulb($pressure, $temperature, new UnitValue(20.0, '°C')), fn (): State => HumidAir::fromWetBulb(0.1, 303.15, 293.15)];
    }

    /**
     * @param  Closure(HumidAirProperties): HumidAirState  $withUnits
     * @param  Closure(): State  $standard
     */
    #[DataProvider('calculations')]
    public function test_each_calculation_takes_inputs_in_any_units(Closure $withUnits, Closure $standard): void
    {
        $state = $withUnits(new HumidAirProperties(UnitSystem::metric()));
        $expected = $standard();

        $this->assertSame('bar', $state->pressure->unit);
        $this->assertEqualsWithDelta($expected->pressure, $state->pressure->toStandard(), 1e-12);
        $this->assertEqualsWithDelta(30.0, $state->temperature->value, 1e-9);
        $this->assertEqualsWithDelta($expected->humidityRatio, $state->humidityRatio?->value, 1e-10);
        $this->assertEqualsWithDelta($expected->specificEnthalpy, $state->specificEnthalpy->value, 1e-7);
    }

    public function test_a_dew_point_or_wet_bulb_at_the_temperature_in_another_unit_is_saturated_air(): void
    {
        $air = new HumidAirProperties;
        $pressure = new UnitValue(1.0, 'atm');

        foreach ([[25.0, 77.0], [-10.0, 14.0], [60.0, 140.0]] as [$celsius, $fahrenheit]) {
            foreach ([['°C', $celsius, '°F', $fahrenheit], ['°F', $fahrenheit, '°C', $celsius]] as [$unit, $value, $otherUnit, $otherValue]) {
                $temperature = new UnitValue($value, $unit);
                $other = new UnitValue($otherValue, $otherUnit);

                $this->assertEqualsWithDelta(1.0, $air->fromDewPoint($pressure, $temperature, $other)->relativeHumidity()->value, 1e-9);
                $this->assertEqualsWithDelta(1.0, $air->fromWetBulb($pressure, $temperature, $other)->relativeHumidity()->value, 1e-9);
            }
        }
    }

    public function test_a_dew_point_above_the_temperature_is_out_of_range(): void
    {
        $this->expectException(OutOfRangeException::class);

        (new HumidAirProperties)->fromDewPoint(new UnitValue(1.0, 'atm'), new UnitValue(77.0, '°F'), new UnitValue(77.0001, '°F'));
    }

    public function test_results_can_be_given_back_as_inputs(): void
    {
        $air = new HumidAirProperties(UnitSystem::usCustomary()->with(UnitType::Fraction, '%'));
        $state = $air->fromRelativeHumidity(new UnitValue(12.0, 'psia'), new UnitValue(95.0, '°F'), new UnitValue(35.0, '%'));
        $this->assertNotNull($state->humidityRatio);

        $this->assertEqualsWithDelta(35.0, $state->relativeHumidity()->value, 1e-8);

        foreach ([
            $air->fromHumidityRatio($state->pressure, $state->temperature, $state->humidityRatio),
            $air->fromDewPoint($state->pressure, $state->temperature, $state->dewPointTemperature()),
            $air->fromWetBulb($state->pressure, $state->temperature, $state->wetBulbTemperature()),
        ] as $same) {
            $this->assertEqualsWithDelta($state->humidityRatio->value, $same->humidityRatio?->value, 1e-7);
        }
    }

    public function test_saturated_air_can_be_given_back_by_its_humidity_ratio(): void
    {
        $air = new HumidAirProperties(UnitSystem::usCustomary()->with(UnitType::Fraction, '%'));

        foreach ([-40.0, 20.0, 70.0, 180.0] as $temperature) {
            $state = $air->saturated(new UnitValue(1.0, 'atm'), new UnitValue($temperature, '°F'));
            $this->assertNotNull($state->humidityRatio);
            $same = $air->fromHumidityRatio($state->pressure, $state->temperature, $state->humidityRatio);

            $this->assertEqualsWithDelta(100.0, $same->relativeHumidity()->value, 1e-6);
        }
    }

    public function test_dry_air_has_no_chemical_potential_of_water_or_dew_point(): void
    {
        $state = (new HumidAirProperties(UnitSystem::metric()))->dry(new UnitValue(1.0, 'bar'), new UnitValue(20.0, '°C'));

        $this->assertNull($state->waterChemicalPotential);
        $this->assertSame(0.0, $state->humidityRatio?->value);
        $this->assertSame(0.0, $state->relativeHumidity()->value);
        $this->assertNull($state->toArray()['water_chemical_potential']);
        $this->assertLessThan(20.0, $state->wetBulbTemperature()->value);

        $this->expectException(OutOfRangeException::class);
        $state->dewPointTemperature();
    }

    public function test_pure_water_vapor_has_no_properties_per_mass_of_dry_air(): void
    {
        // Here the highest relative humidity is the pressure over the vapor pressure, nudged past rounding.
        $pressure = 0.05;
        $relativeHumidity = $pressure / Water::saturationPressure(400.0) * (1.0 + 1e-12);
        $standard = HumidAir::fromRelativeHumidity($pressure, 400.0, $relativeHumidity);
        $this->assertSame(1.0, $standard->waterMassFraction);

        $state = HumidAirState::fromState($standard, UnitSystem::metric());

        $this->assertNull($state->humidityRatio);
        $this->assertNull($state->enthalpyPerDryAir());
        $this->assertNull($state->entropyPerDryAir());
        $this->assertNull($state->volumePerDryAir());
        $this->assertNull($state->toArray()['humidity_ratio']);
        $this->assertSame(0.5, $state->waterPartialPressure->value);
        $this->assertIsString(json_encode($state));
    }

    public function test_states_can_be_re_expressed_in_another_unit_system(): void
    {
        $standard = (new HumidAirProperties)->saturated(new UnitValue(0.1, 'MPa'), new UnitValue(300.0, 'K'));
        $us = $standard->inUnits(UnitSystem::custom(pressure: PressureUnit::PsiAbsolute, temperature: TemperatureUnit::Fahrenheit, fraction: FractionUnit::Percent));

        $this->assertSame($standard->standardState, $us->standardState);
        $this->assertEqualsWithDelta(80.33, $us->temperature->value, 1e-9);
        $this->assertSame('%', $us->relativeHumidity()->unit);
        $this->assertEqualsWithDelta(100.0, $us->relativeHumidity()->value, 1e-7);
        $this->assertEqualsWithDelta($us->temperature->value, $us->dewPointTemperature()->value, 1e-6);
    }

    public function test_with_output_units_returns_a_copy_in_the_new_units(): void
    {
        $standard = new HumidAirProperties;
        $us = $standard->withOutputUnits(UnitSystem::usCustomary());
        $inputs = [new UnitValue(1.0, 'atm'), new UnitValue(20.0, '°C')];

        $this->assertSame('K', $standard->dry(...$inputs)->temperature->unit);
        $this->assertSame('°F', $us->dry(...$inputs)->temperature->unit);
    }

    public function test_states_encode_to_json_as_their_array_form_with_every_property(): void
    {
        $state = (new HumidAirProperties)->saturated(new UnitValue(1.0, 'atm'), new UnitValue(20.0, '°C'));

        $this->assertSame(json_encode($state->toArray()), json_encode($state));

        foreach ((new ReflectionClass(HumidAirState::class))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->getName() !== 'standardState') {
                $key = strtolower((string) preg_replace('/[A-Z]/', '_$0', $property->getName()));
                $value = $property->getValue($state);
                $this->assertInstanceOf(UnitValue::class, $value);
                $this->assertSame($value->toArray(), $state->toArray()[$key] ?? null, $key);
            }
        }
    }

    public function test_it_rejects_inputs_of_the_wrong_unit_type(): void
    {
        $this->expectException(UnitTypeMismatchException::class);

        (new HumidAirProperties)->fromRelativeHumidity(new UnitValue(1.0, 'atm'), new UnitValue(20.0, '°C'), new UnitValue(10.0, '°C'));
    }

    public function test_out_of_range_states_throw_the_humid_air_exception(): void
    {
        $this->expectException(OutOfRangeException::class);

        (new HumidAirProperties)->dry(new UnitValue(1.0, 'atm'), new UnitValue(400.0, '°F'));
    }

    public function test_a_relative_humidity_above_100_percent_throws_the_humid_air_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new HumidAirProperties)->fromRelativeHumidity(new UnitValue(1.0, 'atm'), new UnitValue(20.0, '°C'), new UnitValue(101.0, '%'));
    }

    public function test_every_public_humid_air_method_and_property_has_a_unit_value_counterpart(): void
    {
        $parameterNames = fn (ReflectionMethod $method): array => array_map(
            fn (ReflectionParameter $parameter): string => $parameter->getName(),
            $method->getParameters(),
        );

        foreach ((new ReflectionClass(HumidAir::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $name = $method->getName();
            $this->assertTrue(method_exists(HumidAirProperties::class, $name), "HumidAirProperties has no {$name}().");
            $this->assertSame($parameterNames($method), $parameterNames(new ReflectionMethod(HumidAirProperties::class, $name)), "{$name}() takes different arguments.");
        }

        foreach ((new ReflectionClass(State::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $this->assertTrue(method_exists(HumidAirState::class, $method->getName()), "HumidAirState has no {$method->getName()}().");
        }

        foreach ((new ReflectionClass(State::class))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if (! in_array($property->getName(), ['isothermalCompressibility', 'isobaricExpansivity'], true)) {
                $this->assertTrue(property_exists(HumidAirState::class, $property->getName()), "HumidAirState has no \${$property->getName()}.");
            }
        }
    }
}
