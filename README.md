# IAPWS Units for PHP

[![Tests](https://github.com/michaelbmuller/iapws-units-php/actions/workflows/ci.yml/badge.svg)](https://github.com/michaelbmuller/iapws-units-php/actions/workflows/ci.yml)
[![Latest version](https://img.shields.io/packagist/v/michaelbmuller/iapws-units)](https://packagist.org/packages/michaelbmuller/iapws-units)
[![PHP version](https://img.shields.io/packagist/dependency-v/michaelbmuller/iapws-units/php)](https://packagist.org/packages/michaelbmuller/iapws-units)
[![License](https://img.shields.io/packagist/l/michaelbmuller/iapws-units)](LICENSE)

[IAPWS-IF97](https://github.com/michaelbmuller/iapws-if97-php) and
[IAPWS-95](https://github.com/michaelbmuller/iapws-95-php) water and steam properties, and
[humid air](https://github.com/michaelbmuller/humid-air-php) properties, with inputs and results as
[unit values](https://github.com/michaelbmuller/unit-values), so users can work in any supported
units.

Inputs are converted to the standard metric units of those packages, calculated without changes to
them, and the results are returned in the chosen unit system.

| Class | Formulation | Use it for |
| --- | --- | --- |
| `SteamProperties` | IAPWS-IF97 | Process and power calculations: the industrial standard, and much faster |
| `WaterProperties` | IAPWS-95 | Reference values, vapor below 0 °C, and pressures above 100 MPa |
| `HumidAirProperties` | IAPWS G8-10 | Humid air: humidity, dew point, wet bulb, enthalpy, and density |

This package was named `iapws-if97-units` before version 0.2.0; see
[Upgrading](#upgrading-from-iapws-if97-units).

```bash
composer require michaelbmuller/iapws-units
```

## Usage

```php
use IapwsUnits\SteamProperties;
use UnitValues\Enums\PressureUnit;
use UnitValues\Enums\SpecificEntropyUnit;
use UnitValues\Enums\TemperatureUnit;
use UnitValues\UnitSystem;
use UnitValues\UnitType;
use UnitValues\UnitValue;

$steam = new SteamProperties(UnitSystem::usCustomary());

$state = $steam->fromPressureAndTemperature(new UnitValue(1000, 'psia'), new UnitValue(1000, '°F'));
$state->specificEnthalpy;   // 1506.17 Btu/lb
$state->specificEntropy;    // 1.6535 Btu/(lb·°F)
$state->region;             // IapwsIf97\Region::SuperheatedVapor
$state->phase;              // IapwsIf97\Phase::Vapor

$steam->from(pressure: new UnitValue(150, 'psig'), enthalpy: new UnitValue(1200, 'Btu/lb'));
$steam->fromPressureAndEntropy(new UnitValue(10, 'bar'), new UnitValue(6.5, 'kJ/(kg·K)', UnitType::SpecificEntropy));
$steam->fromPressureAndEntropy(new UnitValue(10, PressureUnit::Bar), new UnitValue(6.5, SpecificEntropyUnit::KilojoulePerKilogramKelvin));
$steam->fromPressureAndQuality(new UnitValue(0, 'psig'), new UnitValue(90, '%'));
$steam->saturationTemperature(new UnitValue(1, 'atm'));   // 211.95 °F

$state->inUnits(UnitSystem::metric());
$state->inUnits(UnitSystem::custom(pressure: PressureUnit::Kilopascal, temperature: TemperatureUnit::Celsius));
$state->specificGibbsEnergy();   // g = h − Ts, in the unit of the enthalpy
$state->toArray();          // the properties as value/unit/type arrays
json_encode($state);        // the same, as JSON
$state->standardState;      // the IapwsIf97\State in standard metric units
```

`SteamProperties` covers the whole `IapwsIf97\Steam` API, with each method taking and returning
unit values:

| Method | Inputs | Result |
| --- | --- | --- |
| `from()` | any two of `pressure`, `temperature`, `enthalpy`, `entropy`, `quality`, `density`, as named arguments | `SteamState` |
| `fromPressureAndTemperature()`, `fromPressureAndEnthalpy()`, `fromPressureAndEntropy()`, `fromPressureAndQuality()`, `fromPressureAndDensity()` | pressure and the second property | `SteamState` |
| `fromTemperatureAndEnthalpy()`, `fromTemperatureAndEntropy()`, `fromTemperatureAndQuality()`, `fromTemperatureAndDensity()` | temperature and the second property | `SteamState` |
| `fromEnthalpyAndEntropy()`, `fromEnthalpyAndQuality()`, `fromEnthalpyAndDensity()`, `fromEntropyAndQuality()`, `fromEntropyAndDensity()`, `fromQualityAndDensity()` | the two properties | `SteamState` |
| `metastableVaporFromPressureAndTemperature()` | pressure, temperature | `SteamState` of supercooled vapor |
| `backwardTemperatureFromPressureAndEnthalpy()`, `backwardTemperatureFromPressureAndEntropy()` | pressure and enthalpy or entropy | temperature from the IF97 backward equations |
| `backwardStateFromPressureAndEnthalpy()`, `backwardStateFromPressureAndEntropy()` | pressure and enthalpy or entropy | `SteamState` from the backward temperature |
| `saturatedStatesAtPressure()`, `saturatedStatesAtTemperature()` | pressure or temperature | `[liquid, vapor]` |
| `saturationPressure()`, `saturationTemperature()` | temperature or pressure | pressure or temperature |
| `region()` | pressure, temperature | `IapwsIf97\Region` |

Enthalpy is a specific energy, density a density, and quality a fraction (`fraction` or `%`).
See the [IAPWS-IF97 README](https://github.com/michaelbmuller/iapws-if97-php) for the range and
behavior of each calculation, such as which property pairs can match more than one state.

### IAPWS-95

`WaterProperties` works the same way for the `Iapws95\Water` API:

```php
use IapwsUnits\WaterProperties;

$water = new WaterProperties(UnitSystem::usCustomary());

$state = $water->fromPressureAndTemperature(new UnitValue(1000, 'psia'), new UnitValue(1000, '°F'));
$state->specificEnthalpy;   // 1506.22 Btu/lb

// Vapor at 0 °F, below the range of IAPWS-IF97
$water->fromPressureAndTemperature(new UnitValue(0.01, 'psia'), new UnitValue(0, '°F'))->density; // 3.6524e-5 lb/ft³
```

It has `from()`, the same 15 `from*And*()` methods, `saturatedStatesAtPressure()`,
`saturatedStatesAtTemperature()`, `saturationPressure()`, and `saturationTemperature()`, returning
`WaterState`s. `singlePhaseFromTemperatureAndDensity()` replaces the metastable-vapor method, and
there are no backward equations or `region()`, which belong to IF97.

A `WaterState` has the same properties as a `SteamState` except `region`, and adds
`specificHelmholtzEnergy()`. Isothermal compressibility and isobaric expansivity have no unit type
in unit-values, so they are only in `standardState`, in 1/MPa and 1/K. See the
[IAPWS-95 README](https://github.com/michaelbmuller/iapws-95-php) for its range and behavior.

### Humid air

`HumidAirProperties` does the same for the `HumidAir\HumidAir` API. Each calculation takes the pressure,
the temperature, and the humidity in one of several ways:

```php
use IapwsUnits\HumidAirProperties;

$humidAir = new HumidAirProperties(UnitSystem::usCustomary()->with(UnitType::Fraction, '%'));
$pressure = new UnitValue(14.696, 'psia');
$temperature = new UnitValue(77, '°F');

$air = $humidAir->fromRelativeHumidity($pressure, $temperature, new UnitValue(50, '%'));
$air->dewPointTemperature();              // 56.9613 °F
$air->wetBulbTemperature();               // 64.1908 °F
$air->humidityRatio->to('fraction');      // 0.00992719, in lb/lb or kg/kg
$air->density;                            // 0.0734987 lb/ft³
$air->volumePerDryAir();                  // 13.7407 ft³/lb of dry air
$air->enthalpyPerDryAir();                // 21.6798 Btu/lb of dry air, from 0 at 32 °F

$humidAir->dry($pressure, $temperature);
$humidAir->saturated($pressure, $temperature);
$humidAir->fromHumidityRatio($pressure, $temperature, new UnitValue(0.01, 'fraction'));
$humidAir->fromDewPoint($pressure, $temperature, new UnitValue(55, '°F'));
$humidAir->fromWetBulb($pressure, $temperature, new UnitValue(60, '°F'));
```

- **Enthalpy and entropy of dry air are zero at 0 °C (32 °F)** and 1 atm in every unit system. US
  customary charts and tables usually use 0 °F, which makes their enthalpies about 7.69 Btu/lb of dry
  air higher. Differences between two states are the same, so compare those.
- The specific properties, such as `specificEnthalpy`, are per mass of humid air. `enthalpyPerDryAir()`,
  `entropyPerDryAir()`, and `volumePerDryAir()` are per mass of dry air, as on psychrometric charts.
- The humidity ratio, relative humidity, and mass and mole fractions are all fractions, so they share
  the fraction unit of the unit system: with `%`, a humidity ratio of 0.01 lb/lb is 1 %. Use `to()`
  for another unit.
- For pure water vapor, the humidity ratio and the properties per mass of dry air are `null`.
- `relativeHumidity()`, `dewPointTemperature()`, `wetBulbTemperature()`, and the properties per mass of
  dry air are calculated when called, so they aren't in `toArray()` or the JSON.
- The range is 193 K to 473 K (about −112 °F to 391 °F, or −80 °C to 199 °C) and up to 5 MPa (725 psia).
  Isothermal compressibility and isobaric expansivity are only in `standardState`.

See the [humid-air README](https://github.com/michaelbmuller/humid-air-php) for its definitions, such as
relative humidity below freezing, and its accuracy.

### Output units

Results default to the standard metric units. To get results in another unit system, pass one
to the constructor or call `withOutputUnits()`.

A `SteamState` has the IF97 `region` whose equation gives it and the physical `phase`. Two-phase
states have a `quality` and no heat capacities or speed of sound, so those properties are
`null`. The saturated states are single-phase states with a `null` quality; for mixtures of
quality 0 and 1, use `fromPressureAndQuality()` or `fromTemperatureAndQuality()`.

### Unit enums

Units can be given as symbols (`'psia'`, `'°F'`) or as the unit enums in `UnitValues\Enums`:
`PressureUnit`, `TemperatureUnit`, `SpecificVolumeUnit`, `DensityUnit`, `SpecificEnergyUnit`,
`SpecificEntropyUnit`, `SpecificHeatCapacityUnit`, `SpeedUnit`, and `FractionUnit`. Each case
is backed by its canonical symbol and carries its unit type. That means no `UnitType` is needed
for units shared between types, such as `kJ/(kg·K)` for specific entropy and specific heat
capacity, and your IDE can autocomplete the cases. Enums work anywhere a symbol does: in
`UnitValue` inputs, in `UnitValue::to()`, and in `UnitSystem::custom()`.

```php
use UnitValues\Enums\FractionUnit;
use UnitValues\Enums\PressureUnit;
use UnitValues\Enums\SpecificEnergyUnit;
use UnitValues\Enums\TemperatureUnit;

$state = $steam->fromPressureAndTemperature(
    new UnitValue(1000, PressureUnit::PsiAbsolute),
    new UnitValue(1000, TemperatureUnit::Fahrenheit),
);
$steam->fromPressureAndQuality(new UnitValue(0, PressureUnit::PsiGauge), new UnitValue(90, FractionUnit::Percent));
$state->specificEnthalpy->to(SpecificEnergyUnit::KilojoulePerKilogram);
```

See [unit-values](https://github.com/michaelbmuller/unit-values) for every supported unit and
its enum case.

## Errors

- An input of the wrong unit type, such as a temperature passed as pressure, throws
  `UnitValues\Exceptions\UnitTypeMismatchException`. Unknown or ambiguous unit symbols, and NaN
  or infinite values, throw other subclasses of `UnitValues\Exceptions\UnitException` when the
  `UnitValue` is created; a finite value too large to convert to the standard unit, such as
  1e308 Btu/lb, throws `UnitValues\Exceptions\InvalidValueException` when it is used.
- Where two properties match more than one state, such as 300 K and 150 kJ/kg (a wet mixture
  and a compressed liquid), `IapwsUnits\Exceptions\AmbiguousStateException` is thrown. Its
  `$states` lists the matching states as `SteamState`s in the output units. It replaces
  `IapwsIf97\Exceptions\AmbiguousStateException`, which is final, so catch this class, not that
  one; both extend `IapwsIf97\Exceptions\InvalidArgumentException`.
- `WaterProperties` does the same with `IapwsUnits\Exceptions\AmbiguousWaterStateException`, which
  lists `WaterState`s and extends `Iapws95\Exceptions\InvalidArgumentException`.
- The other errors come from IAPWS-IF97 unchanged: `IapwsIf97\Exceptions\OutOfRangeException`
  outside the range of validity, `IapwsIf97\Exceptions\InvalidArgumentException` for a vapor
  quality outside 0 to 1 or a `from()` call without exactly two properties, and
  `IapwsIf97\Exceptions\ConvergenceException` when a solver fails to converge.
  `WaterProperties` throws the exceptions of the same names in `Iapws95\Exceptions`, and
  `HumidAirProperties` those in `HumidAir\Exceptions`, which also cover more water than the air can
  hold, and a dew point or wet bulb above the temperature.
- Every IAPWS-IF97 error, including `AmbiguousStateException`, implements
  `IapwsIf97\Exceptions\ExceptionInterface`, and every IAPWS-95 error, including
  `AmbiguousWaterStateException`, implements `Iapws95\Exceptions\ExceptionInterface`. Every humid air
  error implements `HumidAir\Exceptions\ExceptionInterface`. Their messages give values in the standard metric units (MPa, K, kJ/kg), not the units you passed in.

## Public API

`SteamProperties`, `SteamState`, `WaterProperties`, `WaterState`, `HumidAirProperties`,
`HumidAirState`, and the exceptions in `IapwsUnits\Exceptions` are the public API and follow semantic versioning. Until 1.0.0, a minor
release such as 0.4.0 can change the public API; patch releases won't. Anything marked `@internal`,
including the state and exception constructors, can change in any release.
`SteamState::fromState()`, `WaterState::fromState()`, and `HumidAirState::fromState()` are public, for
expressing an `IapwsIf97\State`, `Iapws95\State`, or `HumidAir\State` in a unit system.

## Upgrading from iapws-if97-units

1. Replace the package:

   ```bash
   composer remove michaelbmuller/iapws-if97-units
   composer require michaelbmuller/iapws-units
   ```

2. Change the namespace `IapwsIf97Units` to `IapwsUnits`.

The class names, methods, and results are unchanged.

## Testing

```bash
composer test       # PHPUnit
composer analyse    # PHPStan, level max
composer format     # Pint
```

## Contributing

Bug reports and pull requests are welcome. See [CONTRIBUTING.md](CONTRIBUTING.md), and report
incorrect results or security problems as described in [SECURITY.md](SECURITY.md).

## License

MIT. See [LICENSE](LICENSE).
