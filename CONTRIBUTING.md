# Contributing to BeeGoodIT Laravel Packages

Thank you for your interest in contributing to the BeeGoodIT Laravel Packages monorepo!

## Getting Started

### Prerequisites

- PHP 8.3, 8.4 or 8.5 (see [Supported versions](#supported-versions))
- Composer
- Git

### Development Setup

1. Clone the repository:
```bash
git clone https://github.com/beegoodit/beegoodit-laravel.git
cd beegoodit-laravel
```

2. Install dependencies:
```bash
composer install
```

3. Run tests to ensure everything works:
```bash
composer test
```

## Development Workflow

### Making Changes

1. Create a new branch for your changes:
```bash
git checkout -b feature/your-feature-name
```

2. Make your changes in the appropriate package directory:
   - Package source code: `packages/package-name/src/`
   - Tests: `packages/package-name/tests/`
   - Documentation: `packages/package-name/README.md`

3. Run tests to ensure your changes work:
```bash
composer test
```

4. Format your code:
```bash
composer format
```

5. Commit your changes with a clear message:
```bash
git commit -m "feat(package-name): description of your change"
```

### Supported versions

Every package supports the same versions of PHP, Laravel and Filament, so a host can combine them.

**The rule**

- Laravel and Filament: the current major and the one before it, for as long as the vendor still fixes security issues in it.
- PHP: every version the current Laravel runs on that PHP still fixes security issues in.
- A version leaves on the day its vendor's support ends. A new major enters when it is stable and our dependencies install on it.

**Today (9 Dec 2026)**

| | Supported |
|---|---|
| PHP | 8.3, 8.4, 8.5 |
| Laravel | 12, 13 |
| Filament | 4, 5 |

In a package's `composer.json`:

```json
"php": "^8.3",
"illuminate/support": "^12.0|^13.0",
"filament/filament": "^4.0|^5.0"
```

Declare the whole range, not only the version you developed on, and do not add a version that is outside it.

**The next dates**

| Date | What happens | What we do |
|---|---|---|
| 31 Dec 2026 | PHP 8.2 ends | Nothing: already unsupported |
| 15 Jan 2027 | Filament 4 gets security fixes only | It stays; new work targets Filament 5 |
| 24 Feb 2027 | Laravel 12 ends | Remove `^12.0` from every package |
| about Mar 2027 | Laravel 14 is expected | Add it once it is stable and our dependencies install |
| 31 Dec 2027 | PHP 8.3 ends | Raise `php` to `^8.4` |
| 15 Jan 2028 | Filament 4 ends | Remove `^4.0` |
| 17 Mar 2028 | Laravel 13 ends | Remove `^13.0` |
| no date | PHP 8.6 on Laravel's list of supported versions | Add it to CI |
| no date | Filament 6 stable | The range becomes 5 and 6 |

The rule and its reasons are recorded as decision 0209 in Octake (`.development/decisions/0209-supported-php-laravel-and-filament-versions.md`). When the range changes, update this section, the packages' `composer.json` files and the CI matrix in the same change.

Known exceptions (9 Dec 2026), to be settled when the package is next worked on:

- `filament-streaks` allows Filament 4 only.
- `filament-connect` allows Laravel 12 only.
- `filament-tenancy-plugins` and `filament-tenancy-roles` require PHP 8.4.
- The monorepo's own tests run on Laravel 12 and Filament 5; Laravel 13 and Filament 4 are declared but not tested here.

### Code Style

We use [Laravel Pint](https://laravel.com/docs/pint) to maintain consistent code style. All code must follow PSR-12 standards.

Before committing, always run:
```bash
composer format
```

### Database table naming

Package-owned tables use the Composer package name as a prefix so they never collide with host-app tables or other packages.

**Pattern:** replace `/` and `-` in the Composer name with `_`, then append `_{entity}`:

```text
{vendor}_{package_with_underscores}_{entity}
```

| Composer package | Entity | Table name |
|---|---|---|
| `beegoodit/filament-pm` | `tasks` | `beegoodit_filament_pm_tasks` |
| `beegoodit/filament-opening-times` | `schedules` | `beegoodit_filament_opening_times_schedules` |
| `beegoodit/eveant` | `events` | `beegoodit_eveant_events` |

Rules:

- **Entity** is the resource name only (`tasks`, `feeds`, `policies`). Do not restate package words (`partners`, not `partners_partners`).
- Strip legacy short prefixes when renaming (`pm_tasks` → entity `tasks`; `opening_times_schedules` → entity `schedules`).
- Prefer a config key for the table name (or a shared prefix) so host apps can override if needed.
- Keep names practical for Postgres (identifiers max 63 bytes; indexes and FK names add length — aim under ~45 characters when you can).
- **Host applications** keep their own domain tables unprefixed (e.g. Octake `work_items`). This rule applies to BeeGood packages only.

Reference implementations already following this pattern: `beegoodit/eveant`, `beegoodit/menu`.

### Testing

- All packages use PHPUnit with Orchestra Testbench
- Tests should be written for new features and bug fixes
- Aim for high test coverage
- Run tests before submitting:
```bash
composer test
```

### Documentation

- Update package README.md if you add new features
- Update CHANGELOG.md with your changes under [Unreleased]
- Keep documentation clear and concise

## Submitting Changes

### Pull Request Process

1. Push your branch to GitHub:
```bash
git push origin feature/your-feature-name
```

2. Create a Pull Request on GitHub
   - Provide a clear title and description
   - Reference any related issues
   - Ensure all tests pass

3. Wait for review
   - We'll review your PR and provide feedback
   - Make any requested changes
   - Once approved, your PR will be merged

### Commit Message Format

We follow [Conventional Commits](https://www.conventionalcommits.org/):

```
<type>(<scope>): <description>

[optional body]

[optional footer]
```

Types:
- `feat`: New feature
- `fix`: Bug fix
- `docs`: Documentation changes
- `style`: Code style changes (formatting)
- `refactor`: Code refactoring
- `test`: Adding or updating tests
- `chore`: Maintenance tasks

Examples:
```
feat(eloquent-userstamps): add soft delete support
fix(filament-oauth): resolve token expiration issue
docs(laravel-file-storage): update S3 configuration examples
```

## Reporting Issues

### Before Reporting

- Check if the issue already exists
- Ensure you're using the latest version
- Verify it's not a configuration issue

### Creating an Issue

When creating an issue, please include:

1. **Package name** and version
2. **Laravel version** you're using
3. **PHP version**
4. **Description** of the issue
5. **Steps to reproduce**
6. **Expected behavior**
7. **Actual behavior**
8. **Error messages** (if any)
9. **Code examples** (if relevant)

## Package Structure

Each package should have:

- `composer.json` - Package configuration
- `README.md` - Documentation
- `CHANGELOG.md` - Change log
- `LICENSE` - MIT license
- `src/` - Source code
- `tests/` - Test files

## Questions?

If you have questions about contributing, please:
- Open a discussion on GitHub
- Check existing issues and PRs
- Review package documentation

Thank you for contributing! 🎉

