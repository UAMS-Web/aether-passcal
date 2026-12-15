# Aether PassCal

PassCal events on UAMS Statamic sites through a server-rendered tag. [PassCal](https://github.com/UAMS-Web/passcal) is the UAMS calendar system. The add-on is part of the Aether ecosystem and lives under the `UAMSWeb\Aether\Passcal` namespace.

## Requirements

- PHP 8.4 or later
- Statamic 6.43.2 or later

## Installation

Check the [requirements](#requirements) first, then:

```bash
composer require uams-web/aether-passcal:^0.2
```

The service provider is discovered through `extra.laravel.providers`. To publish the configuration file:

```bash
php artisan vendor:publish --tag=aether-passcal-config
```

## Usage

```antlers
{{ passcal:events group="Get Healthy UAMS" max="5" }}
    {{ events }}
        <a href="{{ url }}">{{ title }}</a>: {{ date }} {{ date_time }}
    {{ /events }}
    {{ if no_results }}No upcoming events.{{ /if }}
{{ /passcal:events }}
```

The events are fetched on the server and cached, so the page does not depend on client JavaScript. A request that fails renders no results. Fields arrive ready to print: `date`, `repeats_until`, `description`, `contact_info` and `online_instructions` keep an allowlist of HTML, `url`, `online_url` and `thumbnail` are empty unless they are web addresses, and everything else is encoded. Print the feed's thumbnail markup with `{{ thumbnail_html }}`; a template cannot use its feed name, `thumbnail:html`, because Antlers reads the colon as a path. The parameters map to PassCal's feed filters: `group`, `tag`, `tag_mode`, `category`, `audience`, `start_date`, `end_date`, `only_starred`, `search` and `max`.

| Setting | Environment variable | Default |
| --- | --- | --- |
| `base_url` | `PASSCAL_BASE_URL` | `https://calendar.uams.edu` |
| `cache_ttl` (seconds) | `PASSCAL_CACHE_TTL` | `300` |

## Development

Developing against a host application is covered in [the development guide](docs/DEVELOPMENT.md), and the Packagist and Marketplace steps in [the submission checklist](docs/SUBMISSION.md). The gate is `composer ci`; `AGENTS.md` lists the commands.

Decisions are recorded in [`docs/DECISIONS.md`](docs/DECISIONS.md).

## Support

Report a problem or ask a question in the [issue tracker](https://github.com/UAMS-Web/aether-passcal/issues). Report a security problem privately, through [the security advisory form](https://github.com/UAMS-Web/aether-passcal/security/advisories/new). Changes are listed on the [releases page](https://github.com/UAMS-Web/aether-passcal/releases).

## License

MIT. See [`LICENSE`](LICENSE).
