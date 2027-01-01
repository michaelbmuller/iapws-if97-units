# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow
[Semantic Versioning](https://semver.org/).

## [0.3.0] - 2027-01-01

### Added

- `HumidAirProperties` and `HumidAirState`, covering the whole `HumidAir\HumidAir` API of humid-air with
  unit values: density, enthalpy, humidity ratio, relative humidity, dew point, and wet bulb of humid
  air. The package now requires humid-air.

## [0.2.0] - 2027-01-01

### Changed

- **Breaking:** the package is renamed from `michaelbmuller/iapws-if97-units` to
  `michaelbmuller/iapws-units`, and the namespace from `IapwsIf97Units` to `IapwsUnits`, since it
  now covers IAPWS-95 too. To upgrade, require the new package and change the namespace; the class
  names, methods, and results are the same.

### Added

- `WaterProperties` and `WaterState`, covering the whole `Iapws95\Water` API of iapws-95 with unit
  values, and `AmbiguousWaterStateException`.

## [0.1.1] - 2026-12-17

### Changed

- The package description names the supported units and says it covers the whole iapws-if97 API.
- Requires iapws-if97 1.0.2 and unit-values 0.1.2 or later, the latest releases. Neither changes
  their library code, so the results are unchanged.

## [0.1.0] - 2026-12-17

First release.

### Added

- `SteamProperties`, covering the whole `IapwsIf97\Steam` API of iapws-if97 1.0 with inputs and
  results as `UnitValues\UnitValue`s: inputs in any supported unit are converted to the standard
  metric units of IAPWS-IF97, and results are returned in a chosen `UnitSystem`. It includes
  `from()` with any two of pressure, temperature, enthalpy, entropy, quality, and density, a
  method for each property pair, metastable vapor, the backward equations, saturation, and
  `region()`.
- `SteamState`, with each property as a `UnitValue`, the IF97 region and the physical phase,
  `specificGibbsEnergy()`, `inUnits()`, `toArray()`, JSON serialization, and the underlying
  `IapwsIf97\State` in standard units.
- `IapwsIf97Units\Exceptions\AmbiguousStateException`, listing the states that match an
  ambiguous property pair as `SteamState`s in the output units.
- Inputs of the wrong unit type throw `UnitValues\Exceptions\UnitTypeMismatchException`.

[Unreleased]: https://github.com/michaelbmuller/iapws-units-php/compare/v0.3.0...HEAD
[0.3.0]: https://github.com/michaelbmuller/iapws-units-php/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/michaelbmuller/iapws-units-php/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/michaelbmuller/iapws-units-php/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/michaelbmuller/iapws-units-php/releases/tag/v0.1.0
