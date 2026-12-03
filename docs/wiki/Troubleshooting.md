Written against the unreleased `main` branch.

One entry per symptom, as you meet it: the behavior, its cause, and the fix.

- [The list is empty](#the-list-is-empty)
- [A new event does not show](#a-new-event-does-not-show)
- [Filters after only_starred have no effect](#filters-after-only_starred-have-no-effect)

## The list is empty

The page shows what the template prints for `no_results`. The add-on writes no log entry for a failed request.

**Cause:** the filters match no event, the site cannot reach `base_url`, or the instance answered with an error. An empty answer is cached for `cache_ttl` seconds.

**Fix:** remove the filters one at a time; check that the server can open `<base_url>/live/json/events`; then wait out the cache lifetime or run `php artisan cache:clear`.

## A new event does not show

**Cause:** the list was cached before the event was published.

**Fix:** wait for `cache_ttl` seconds (300 by default), or run `php artisan cache:clear`.

## Filters after only_starred have no effect

**Cause:** `only_starred` was passed a false value ([#11](https://github.com/UAMS-Web/aether-passcal/issues/11)).

**Fix:** leave the parameter out when starred events should not be singled out.
