# Contributing

## Reporting incorrect results

Open a [bug report](https://github.com/michaelbmuller/iapws-units-php/issues/new/choose) with the call you made, the result, and the value you
expected and where it comes from, such as `IapwsIf97\Steam`, `Iapws95\Water`, or `HumidAir\HumidAir` with
the inputs in standard units, a table in IAPWS R7-97(2012), R6-95(2018), or G8-10, or another implementation. Include the
versions of this package, iapws-if97, iapws-95, humid-air, unit-values, and PHP.

This package only converts units around
[iapws-if97](https://github.com/michaelbmuller/iapws-if97-php),
[iapws-95](https://github.com/michaelbmuller/iapws-95-php), and
[humid-air](https://github.com/michaelbmuller/humid-air-php), so a result that is also wrong from
`IapwsIf97\Steam`, `Iapws95\Water`, or `HumidAir\HumidAir` belongs there, and a wrong conversion belongs in
[unit-values](https://github.com/michaelbmuller/unit-values).

## Pull requests

1. Fork the repository and branch from `main`.
2. Add tests. Check results against `IapwsIf97\Steam`, `Iapws95\Water`, or `HumidAir\HumidAir` with the inputs converted to standard
   units by a factor from an authoritative source, such as NIST SP 811.
3. Run the checks:

   ```bash
   composer test
   composer analyse
   composer format
   ```

4. Add an entry under `[Unreleased]` in [CHANGELOG.md](CHANGELOG.md).

A new `IapwsIf97\Steam` method needs a `SteamProperties` method of the same name, and a new
`Iapws95\Water` method a `WaterProperties` one, and a new `HumidAir\HumidAir` method a
`HumidAirProperties` one, taking and returning unit values.

Changes to the public API follow semantic versioning. Classes and methods marked `@internal` can
change freely.
