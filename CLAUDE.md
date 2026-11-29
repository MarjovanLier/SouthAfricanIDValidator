# South African ID Validator

## Project Overview

PHP library for validating 13-digit South African identity numbers (YYMMDDSSSSCAZ).
Validates date, gender, citizenship, race indicator, and Luhn checksum.

- **Namespace**: `MarjovanLier\SouthAfricanIDValidator`
- **PHP**: 8.4, 8.5 and 8.6 only (`~8.4.0 || ~8.5.0 || ~8.6.0`)
- **Production dependency**: `marjovanlier/stringmanipulation`

## Architecture

- `src/SouthAfricanIDValidator.php`: static facade (public API) that delegates to `src/Internal/`
- `src/Internal/`: `IdentityNumber`, `Luhn`, `DateOfBirth`, `ValueDescriber`; not for direct use
- `src/DTO/`: readonly DTOs with ArrayAccess for backwards compatibility
- `src/Enum/`: backed string enums (Gender, Citizenship, RaceIndicator)
- `src/Contract/`: interfaces the DTOs and enums implement

All public methods are static. DTOs are immutable (throw BadMethodCallException on mutation).
Enums use static factory methods (fromDigit, fromSequenceNumber).

## Quality Standards

- **100% line coverage** enforced by PHPUnit config (non-negotiable)
- **100% mutation score** (MSI and covered MSI) enforced by Infection; reshape code that only has equivalent mutants
- **PHPStan level max** with bleeding edge, strict, deprecation and PHPUnit rules, every exception checked
- **Psalm error level 1**, **Phan** with every applicable plugin, **mago** lint (every applicable rule) and analyse
- **PHPMD** every ruleset; only StaticAccess is excluded (static public API)
- **PER 3.0 coding style** enforced by Laravel Pint and the mago formatter (both must pass)
- **Rector** for automated refactoring checks (dry-run)
- Each tool's config states the reason for every check that is off; read it before changing one
- The editor LSPs (phpforge, phpantom) read `phpforge.toml` and `.phpantom.toml`
- Suppression is a cop-out — fix issues, do not suppress them

## Commands

```bash
composer tests                  # Run ALL quality checks (required before commit)
composer test:phpunit           # Unit tests + 100% coverage
composer test:infection         # Mutation testing (100% MSI)
composer test:phpstan           # Static analysis (level max)
composer test:psalm             # Static analysis (error level 1)
composer test:mago              # mago fmt --check, lint, analyze
composer test:phan              # AST-based static analysis (needs the ast extension)
composer test:code-style        # Pint (PER 3.0)
composer test:rector            # Refactoring check (dry-run)
composer test:phpmd             # Code smell detection
composer test:lint              # PHP syntax check
composer test:vulnerabilities   # Dependency security scan
composer test:composer-validate # Composer validation
```

## Development Conventions

- All files must have `declare(strict_types=1)`
- Use early returns for validation logic
- Prefer readonly DTOs for complex return values
- Prefer enums over constants for type safety
- Use comprehensive data providers in tests with descriptive names
- Write mutation-resistant tests — avoid trivial assertions
- Use `last_commit` bash command after each git commit
- Always use South African English without slang
- Always ask before making config file changes

## Testing Patterns

- Tests mirror the static method structure of the main class
- Data providers return typed arrays with descriptive keys
- `#[Test]`, `#[CoversMethod]` and `#[DataProvider]` attributes required; no `test` name prefix
- Assertions use `$this->assertX()`; PHPUnit calls take positional arguments (`@no-named-arguments`)
- Edge cases: historical dates (1800s), boundary conditions, invalid inputs
- Dedicated mutation killer tests for hard-to-kill mutants
- `tests/Golden/fixtures/` holds one JSON golden file per class in `tests/Unit` and `tests/Feature`, shared with the Rust port `MarjovanLier/SouthAfricanIDValidator-rs`: every library call each test and data set makes, with its result. The Rust copy in `tests/golden` must stay byte for byte the same as these files; the Rust CI fails on any difference. `GoldenFileTest` replays them and fails when a test or data set has no case, so run `composer golden:record` in the same change as the test and commit the fixture diff. Tests must not read the clock or random numbers, so recording twice gives the same files. The format is in the `GoldenFileTest` and `GoldenEncoder` docblocks
- Every bug, gap or fix that the Rust port finds (a fuzz finding, a proof counterexample, a surviving mutant, an untested case) comes back here first: a unit or feature test, its golden case recorded with `composer golden:record`, then the same fixtures copied to the Rust repository. A behaviour change needs the owner's approval and then lands in both libraries in the same step

## CI/CD

Two GitHub Actions workflows:
- **ci.yml**: Full test suite on PHP 8.4, 8.5 and 8.6, code quality checks, Codecov upload
- **php.yml**: Sequential build pipeline with auto-release on main
