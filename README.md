# Aether PassCal

PassCal events on UAMS Statamic sites through a server-rendered tag. [PassCal](https://github.com/UAMS-Web/passcal) is the UAMS calendar system. The add-on is part of the Aether ecosystem and lives under the `UAMSWeb\Aether\Passcal` namespace.

This repository is the skeleton: it boots as a Statamic add-on and holds no feature code yet. The tag moves in from the PassCal repository in [UAMS-Web/aether-passcal#7](https://github.com/UAMS-Web/aether-passcal/issues/7).

## Requirements

- PHP 8.4 or later
- Statamic 6.35 or later

## Installation

No release is tagged yet. Once one is, check the [requirements](#requirements) first, then:

```bash
composer require uams-web/aether-passcal
```

The service provider is discovered through `extra.laravel.providers`. To publish the configuration file:

```bash
php artisan vendor:publish --tag=aether-passcal-config
```

## Development

Developing against a host application is covered in [the development guide](docs/DEVELOPMENT.md), and the Packagist and Marketplace steps in [the submission checklist](docs/SUBMISSION.md). The gate is `composer ci`; `AGENTS.md` lists the commands.

Decisions are recorded in [`docs/DECISIONS.md`](docs/DECISIONS.md).
