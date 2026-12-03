Written against the unreleased `main` branch.

By the end of this page, a template lists upcoming PassCal events, each linked to its page on the calendar.

It assumes the add-on is installed (see [Installation (README)](https://github.com/UAMS-Web/aether-passcal#installation)) in a site that can reach the PassCal instance.

## 1. Add the tag to a template

```antlers
{{ passcal:events max="5" }}
    <ul>
        {{ events }}
            <li><a href="{{ url | sanitize }}">{{ title | sanitize }}</a>: {{ date }} {{ date_time }}</li>
        {{ /events }}
    </ul>
    {{ if no_results }}<p>No upcoming events.</p>{{ /if }}
{{ /passcal:events }}
```

Load the page. It lists up to five upcoming events.

**Note:** print text from the calendar, such as `title`, `location` and `url`, through Statamic's `sanitize` modifier, as above. `date` holds markup around the year of an event in another year, so it is printed without the modifier.

## 2. Point at another PassCal instance, if needed

The default is `https://calendar.uams.edu`. To use another instance, set it in the site's `.env`:

```bash
PASSCAL_BASE_URL=https://calendar.example.test
```

Reload the page. The events now come from that instance.

## Go further

- [Filtering events](Filtering-events.md): choose which events the list holds.
