# Security policy

## Supported versions

Fixes are released for the latest minor version only while the package is below 1.0.0, and for
the latest major version after that.

## Reporting a problem

Report security vulnerabilities privately through
[GitHub private vulnerability reporting](https://github.com/michaelbmuller/iapws-units-php/security/advisories/new),
not in a public issue. You'll get a reply within a week.

This package computes engineering properties, so an incorrect result can matter as much as a
vulnerability. If a result is wrong in a way that could affect safety, such as a design or
equipment rating, report it privately in the same way. Other incorrect results can go in a public
[bug report](https://github.com/michaelbmuller/iapws-units-php/issues/new/choose).

If the result is also wrong from `IapwsIf97\Steam`, `Iapws95\Water`, or `HumidAir\HumidAir` with the
inputs in standard metric units, the problem is in
[iapws-if97](https://github.com/michaelbmuller/iapws-if97-php/security/policy),
[iapws-95](https://github.com/michaelbmuller/iapws-95-php/security/policy), or
[humid-air](https://github.com/michaelbmuller/humid-air-php/security/policy); if a
unit conversion is wrong, it is in
[unit-values](https://github.com/michaelbmuller/unit-values/security/policy). Report it there, or
here if you're not sure.
