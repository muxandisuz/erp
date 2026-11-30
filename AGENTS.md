<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

## Conventions

- Follow all existing code conventions used in this application.
- Use descriptive names for variables and methods.
- Check for existing components to reuse before writing a new one.

## PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion.
- Use explicit return type declarations and type hints for all method parameters.
- Use TitleCase for Enum keys.

## Laravel Core

- Use `php artisan make:` commands with `--no-interaction` to create new files.
- Prefer named routes and the `route()` function.
- Run `vendor/bin/pint --dirty --format agent` after modifying PHP files.
</laravel-boost-guidelines>
