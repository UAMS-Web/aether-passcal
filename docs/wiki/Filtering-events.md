Written against the unreleased `main` branch.

A page should list only some events: one group's, those with a tag, or those in a date range.

## Steps

1. Add parameters to the tag. Each narrows the list:

   ```antlers
   {{ passcal:events group="Get Healthy UAMS" start_date="+1 week" max="3" }}
       {{ events }}
           <p>{{ title | sanitize }}: {{ date }}</p>
       {{ /events }}
       {{ if no_results }}<p>No upcoming events.</p>{{ /if }}
   {{ /passcal:events }}
   ```

2. Load the page. It lists up to three of that group's events, starting a week from today.

**Warning:** leave `only_starred` out unless it is `"true"`. A false value shifts the filters after it ([#11](https://github.com/UAMS-Web/aether-passcal/issues/11)).

## Reference

- [Reference](Reference.md#parameters): every parameter and what it matches.
