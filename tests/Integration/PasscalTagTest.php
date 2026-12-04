<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Statamic\Facades\Antlers;

/**
 * `{{ passcal:events }}` fetches the PassCal feed on the server, caches it and
 * renders each event.
 *
 * @command  vendor/bin/pest tests/Integration/PasscalTagTest.php
 */
const PASSCAL_TEMPLATE = '{{ passcal:events }}{{ if no_results }}none{{ /if }}{{ events }}[{{ title }}]{{ /events }}{{ /passcal:events }}';

/**
 * Render a template as a page would.
 *
 * @param  string  $template  The Antlers source.
 * @return string The rendered output.
 */
function renderPasscal(string $template = PASSCAL_TEMPLATE): string
{
    return (string) Antlers::parse($template, [], true);
}

beforeEach(function (): void {
    // No request may leave the test, and no response may carry over
    Http::preventStrayRequests();
    Cache::flush();
});

it('renders each event of the feed', function (): void {
    // Answer with two events
    Http::fake(['*' => Http::response([['title' => 'One'], ['title' => 'Two']])]);

    // Expect both in the output, from the unfiltered feed
    expect(renderPasscal())->toBe('[One][Two]');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://calendar.uams.edu/live/json/events');
});

it('adds each filled filter parameter to the feed URL, encoded and in a fixed order', function (): void {
    // Answer any URL
    Http::fake(['*' => Http::response([])]);

    // Pass every parameter out of order, one blank and one the feed does not take
    renderPasscal('{{ passcal:events max="5" group="Get Healthy" tag="a/b" tag_mode="all" category="c" audience="d" start_date="2026-01-01" end_date="2026-02-01" only_starred="true" search="" other="x" }}{{ /passcal:events }}');

    // Expect the filters in the declared order, without the blank and unknown ones
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://calendar.uams.edu/live/json/events'
        .'/group/Get%20Healthy/tag/a%2Fb/tag_mode/all/category/c/audience/d'
        .'/start_date/2026-01-01/end_date/2026-02-01/only_starred/1/max/5');
});

it('passes the search parameter and a numeric value on', function (): void {
    // Answer any URL
    Http::fake(['*' => Http::response([])]);

    // Pass a search term, and a number through a variable
    Antlers::parse('{{ passcal:events search="flu shot" :max="limit" }}{{ /passcal:events }}', ['limit' => 3], true)->__toString();

    // Expect both as path segments
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/events/search/flu%20shot/max/3'));
});

it('requests the configured instance, without doubling its trailing slash', function (): void {
    // Point the add-on at another instance
    config()->set('aether-passcal.base_url', 'https://calendar.example.test/');
    Http::fake(['*' => Http::response([])]);

    renderPasscal();

    // Expect one slash before the feed path
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://calendar.example.test/live/json/events');
});

it('gives the feed ten seconds to answer', function (): void {
    // Record the options the request was sent with
    $timeout = null;
    Http::fake(function (Request $request, array $options) use (&$timeout) {
        $timeout = $options['timeout'] ?? null;

        return Http::response([]);
    });

    renderPasscal();

    expect($timeout)->toBe(10);
});

it('serves a feed from the cache until the configured lifetime passes', function (): void {
    // A one-minute lifetime, given as the environment would give it
    config()->set('aether-passcal.cache_ttl', '60');
    Http::fake(['*' => Http::sequence()->push([['title' => 'First']])->push([['title' => 'Second']])]);

    // Expect the first response to be reused just inside the lifetime
    $this->freezeTime();
    expect(renderPasscal())->toBe('[First]');
    $this->travel(59)->seconds();
    expect(renderPasscal())->toBe('[First]');
    Http::assertSentCount(1);

    // Expect a fresh request once it has passed
    $this->travel(1)->seconds();
    expect(renderPasscal())->toBe('[Second]');
    Http::assertSentCount(2);
});

it('caches for five minutes when no lifetime is configured', function (): void {
    // Remove the setting altogether
    config()->set('aether-passcal', ['base_url' => 'https://calendar.uams.edu']);
    Http::fake(['*' => Http::sequence()->push([['title' => 'First']])->push([['title' => 'Second']])]);

    // Expect the response to last 300 seconds and no longer
    $this->freezeTime();
    expect(renderPasscal())->toBe('[First]');
    $this->travel(299)->seconds();
    expect(renderPasscal())->toBe('[First]');
    $this->travel(1)->seconds();
    expect(renderPasscal())->toBe('[Second]');
});

it('does not keep the feed when the lifetime is set to nothing', function (): void {
    // An explicit null is a zero lifetime, never a permanent cache entry
    config()->set('aether-passcal.cache_ttl');
    Http::fake(['*' => Http::sequence()->push([['title' => 'First']])->push([['title' => 'Second']])]);

    expect(renderPasscal())->toBe('[First]')
        ->and(renderPasscal())->toBe('[Second]');
});

it('keeps a separate cache entry per feed URL, under the aether-passcal prefix', function (): void {
    // Answer two different filters
    Http::fake(['*' => Http::response([['title' => 'One']])]);

    renderPasscal();
    renderPasscal('{{ passcal:events tag="x" }}{{ /passcal:events }}');

    // Expect one entry for each URL
    Http::assertSentCount(2);
    expect(Cache::get('aether-passcal:safe:'.md5('https://calendar.uams.edu/live/json/events')))->toBe([['title' => 'One']])
        ->and(Cache::has('aether-passcal:safe:'.md5('https://calendar.uams.edu/live/json/events/tag/x')))->toBeTrue();
});

it('renders no results when the feed cannot be read', function (Closure $fake): void {
    // Fail in the dataset's way
    Http::fake(['*' => $fake]);

    expect(renderPasscal())->toBe('none');
})->with([
    'an error status with a body' => [fn () => Http::response([['title' => 'Error page']], 500)],
    'a body that is not JSON' => [fn () => Http::response('not json')],
    'no connection' => [fn (): never => throw new ConnectionException('down')],
]);

it('renders no results for an empty feed', function (): void {
    Http::fake(['*' => Http::response([])]);

    expect(renderPasscal())->toBe('none');
});

it('prints the fields safely from the first response and from the cache', function (): void {
    // Text with markup and with template syntax, a date with its year, and a script address
    Http::fake(['*' => Http::response([[
        'title' => '<i>{{ 1 + 1 }}</i>',
        'date' => 'May 1<span class="lw_date_year">, 2027</span>',
        'url' => 'javascript:alert(1)',
    ]])]);
    $template = '{{ passcal:events }}{{ events }}{{ title }}|{{ date }}|{{ url }}{{ /events }}{{ /passcal:events }}';
    $expected = '&lt;i&gt;{{ 1 + 1 }}&lt;/i&gt;|May 1<span class="lw_date_year">, 2027</span>|';

    // Expect the same safe output twice, from one request
    expect(renderPasscal($template))->toBe($expected)
        ->and(renderPasscal($template))->toBe($expected);
    Http::assertSentCount(1);
});

it('renders no results for a response that is not a list', function (): void {
    Http::fake(['*' => Http::response('"text"')]);

    expect(renderPasscal())->toBe('none');
});

it('never prints an entry cached before the fields were prepared', function (): void {
    // An unprepared entry under the key the add-on used before
    Cache::put('aether-passcal:'.md5('https://calendar.uams.edu/live/json/events'), [['title' => '<b>old</b>']], 300);
    Http::fake(['*' => Http::response([['title' => 'new']])]);

    expect(renderPasscal())->toBe('[new]');
});

it('leaves a false parameter out, so the filters after it keep their names', function (): void {
    Http::fake(['*' => Http::response([])]);

    // Statamic hands the tag a boolean for the word "false"
    renderPasscal('{{ passcal:events only_starred="false" search="flu" max="5" }}{{ /passcal:events }}');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://calendar.uams.edu/live/json/events/search/flu/max/5');
});

it('still passes a zero on', function (): void {
    Http::fake(['*' => Http::response([])]);

    // Zero is a value, unlike false
    Antlers::parse('{{ passcal:events :max="limit" }}{{ /passcal:events }}', ['limit' => 0], true)->__toString();

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/events/max/0'));
});

it('prints the thumbnail markup under a name a template can use', function (): void {
    // Antlers reads the colon in the feed's own name as a path
    Http::fake(['*' => Http::response([['thumbnail:html' => '<img src="https://x.test/a.jpg" onerror="x()">']])]);

    expect(renderPasscal('{{ passcal:events }}{{ events }}{{ thumbnail_html }}{{ /events }}{{ /passcal:events }}'))
        ->toBe('<img src="https://x.test/a.jpg" />');
});
