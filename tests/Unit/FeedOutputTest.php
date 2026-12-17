<?php

declare(strict_types=1);

use UAMSWeb\Aether\Passcal\Support\FeedOutput;

/**
 * Every string of the feed is made safe to print, by what its field holds.
 *
 * @command  vendor/bin/pest tests/Unit/FeedOutputTest.php
 */

/**
 * One field of one event, after preparation.
 *
 * @param  string  $field  The feed's name for the field.
 * @param  mixed  $value  What the feed put in it.
 * @return mixed What a template receives.
 */
function preparedField(string $field, mixed $value): mixed
{
    /** @var array{0: array<string, mixed>} $events */
    $events = (new FeedOutput)->events([[$field => $value]]);

    return $events[0][$field];
}

it('encodes markup in text fields, including fields it does not know', function (string $field): void {
    expect(preparedField($field, '<b a="1" b=\'2\'>x & y</b>'))
        ->toBe('&lt;b a=&quot;1&quot; b=&#039;2&#039;&gt;x &amp; y&lt;/b&gt;');
})->with(['title', 'location', 'something_new']);

it('leaves an existing entity as it is', function (): void {
    expect(preparedField('title', 'Q&amp;A'))->toBe('Q&amp;A');
});

it('encodes the strings of a nested list and keeps other types', function (): void {
    expect(preparedField('tags', ['<a>', ['<b>']]))->toBe(['&lt;a&gt;', ['&lt;b&gt;']])
        ->and(preparedField('date_ts', 5))->toBe(5)
        ->and(preparedField('is_online', null))->toBeNull();
});

it('encodes the strings of a list in a markup or address field', function (string $field): void {
    expect(preparedField($field, ['<a>']))->toBe(['&lt;a&gt;']);
})->with(['description', 'url']);

it('keeps safe markup and its classes where PassCal writes it', function (string $field): void {
    expect(preparedField($field, 'May 1<span class="lw_date_year">, 2027</span>'))
        ->toBe('May 1<span class="lw_date_year">, 2027</span>');
})->with(['date', 'repeats_until', 'thumbnail:html']);

it('keeps safe markup without classes in what an author writes', function (string $field): void {
    expect(preparedField($field, '<p class="fixed inset-0">Join <a class="block" href="https://x.test/">here</a></p>'))
        ->toBe('<p>Join <a href="https://x.test/">here</a></p>');
})->with(['description', 'contact_info', 'online_instructions']);

it('removes active content, handlers, ids and script links from markup', function (): void {
    $dirty = '<script>alert(1)</script><iframe src="https://e.test"></iframe><form><input type="password"></form>'
        .'<p id="x" style="position:fixed" onclick="x()">k</p><a href="javascript:alert(1)">j</a>'
        .'<img src="data:text/html,x" onerror="y()">';

    expect(preparedField('description', $dirty))->toBe('<p>k</p><a>j</a><img />');
});

it('keeps the links and images the feed uses', function (): void {
    expect(preparedField('contact_info', '<a href="mailto:a@b.test">m</a><a href="tel:5">t</a><a href="/r">r</a>'))
        ->toBe('<a href="mailto:a&#64;b.test">m</a><a href="tel:5">t</a><a href="/r">r</a>')
        ->and(preparedField('thumbnail:html', '<picture><img src="https://x.test/a.jpg" alt="a" loading="lazy"/></picture>'))
        ->toBe('<picture><img src="https://x.test/a.jpg" alt="a" loading="lazy" /></picture>')
        ->and(preparedField('description', '<img src="/live/a.jpg">'))->toBe('<img src="/live/a.jpg" />');
});

it('reads a field up to its limit and no further', function (string $field): void {
    $limit = str_repeat('a', 100_000);

    expect(preparedField($field, $limit))->toBe($limit)
        ->and(preparedField($field, $limit.'b'))->toBe($limit);
})->with(['description', 'date']);

it('keeps a web address, encoded', function (string $field): void {
    expect(preparedField($field, 'https://x.test/a?b=1&copy=2&q="'))->toBe('https://x.test/a?b=1&amp;copy=2&amp;q=&quot;')
        ->and(preparedField($field, 'HTTP://x.test/'))->toBe('HTTP://x.test/');
})->with(['url', 'online_url', 'thumbnail']);

it('empties anything that is not a web address', function (string $value): void {
    expect(preparedField('url', $value))->toBe('');
})->with([
    'a script' => 'javascript:alert(1)',
    'a script after a web address' => "javascript:alert(1)//\nhttps://x.test",
    'a data address' => 'data:text/html,x',
    'a leading space' => ' https://x.test',
    'a tab' => "https://x.test/\tx",
    'a trailing newline' => "https://x.test\n",
    'a relative path' => '/path',
    'no scheme' => 'x.test',
    'a scheme alone' => 'https://',
]);

it('encodes an entry that is not an event', function (): void {
    expect((new FeedOutput)->events(['<a>']))->toBe(['&lt;a&gt;']);
});

it('gives no events for a response that is not a list', function (mixed $response): void {
    expect((new FeedOutput)->events($response))->toBe([]);
})->with([null, '<a>', 5, true, [['error' => 'x']]]);

it('empties a script address in every address field', function (string $field): void {
    expect(preparedField($field, 'javascript:alert(1)'))->toBe('');
})->with(['url', 'online_url', 'thumbnail']);

it('does not encode an entity in an address again', function (): void {
    expect(preparedField('url', 'https://x.test/?a=1&amp;b=2'))->toBe('https://x.test/?a=1&amp;b=2');
});

it('keeps web links and images over both web schemes', function (string $scheme): void {
    $markup = '<a href="'.$scheme.'://x.test/">l</a><img src="'.$scheme.'://x.test/a.jpg" />';

    expect(preparedField('description', $markup))->toBe($markup);
})->with(['http', 'https']);

it('encodes the spaces of an image address', function (): void {
    expect(preparedField('thumbnail', 'https://x.test/My Photo.jpg'))->toBe('https://x.test/My%20Photo.jpg')
        ->and(preparedField('url', 'https://x.test/ onmouseover=x'))->toBe('https://x.test/%20onmouseover=x');
});

it('takes thumbnail_html from the thumbnail markup, never from a field of that name', function (): void {
    /** @var array{0: array<string, mixed>, 1: array<string, mixed>} $events */
    $events = (new FeedOutput)->events([
        ['thumbnail_html' => '<b>x</b>', 'thumbnail:html' => '<img src="/a.jpg">'],
        ['title' => 'none'],
    ]);

    expect($events[0]['thumbnail_html'])->toBe('<img src="/a.jpg" />')
        ->and($events[1])->not->toHaveKey('thumbnail_html');
});

it('keeps the name of an image map, which links its areas, in both kinds of field', function (string $field): void {
    expect(preparedField($field, '<map name="m1"><area href="/a"></map>'))
        ->toBe('<map name="m1"><area href="/a" /></map>');
})->with(['description', 'date']);

/**
 * One field of one event, after preparation, with the parser's own tree-error warnings set aside.
 *
 * A table cell or row with no table around it makes the sanitizer's DOM parser report a tree error,
 * which the sanitizer itself silences; the test runner's handler would list it as a warning.
 *
 * @param  string  $field  The feed's name for the field.
 * @param  mixed  $value  What the feed put in it.
 * @return mixed What a template receives.
 */
function preparedFieldQuietly(string $field, mixed $value): mixed
{
    set_error_handler(static fn (): bool => true);

    try {
        return preparedField($field, $value);
    } finally {
        restore_error_handler();
    }
}

it('unwraps a table cell or row that has no table around it', function (string $fragment): void {
    expect(preparedFieldQuietly('description', $fragment))->toBe('cell');
})->with(['a cell' => '<td>cell</td>', 'a row' => '<tr><td>cell</td></tr>']);

it('keeps a table, adding the body its rows need', function (): void {
    expect(preparedField('description', '<table><tbody><tr><td>c</td></tr></tbody></table>'))
        ->toBe('<table><tbody><tr><td>c</td></tr></tbody></table>')
        ->and(preparedField('description', '<table><caption>k</caption><tr><th>h</th></tr></table>'))
        ->toBe('<table><caption>k</caption><tbody><tr><th>h</th></tr></tbody></table>');
});

it('drops an image candidate whose address ends with a comma once rebuilt', function (): void {
    // The empty port is dropped, which would leave the comma to turn the descriptor into another address
    expect(preparedField('description', '<img src="/a.jpg" srcset="https://x.test,: 1x">'))->toBe('<img src="/a.jpg" />')
        ->and(preparedField('description', '<img src="/a.jpg" srcset="https://x.test,: 1x, https://y.test/b 2x">'))
        ->toBe('<img src="/a.jpg" srcset="https://y.test/b 2x" />')
        ->and(preparedField('description', '<img src="/a.jpg" srcset="https://x.test/a.jpg 1x, https://x.test/b.jpg 2x">'))
        ->toBe('<img src="/a.jpg" srcset="https://x.test/a.jpg 1x, https://x.test/b.jpg 2x" />');
});

it('drops an image candidate that is not a web address', function (): void {
    expect(preparedField('description', '<img src="/a.jpg" srcset="javascript:alert(1) 1x, https://y.test/b 2x">'))
        ->toBe('<img src="/a.jpg" srcset="https://y.test/b 2x" />');
});

it('removes vector graphics with their link attributes and animations', function (string $svg): void {
    expect(preparedField('description', $svg))->toBe('');
})->with([
    'a script link' => '<svg><a xlink:href="javascript:alert(1)"><text>t</text></a></svg>',
    'an animation that sets a link' => '<svg><a href="https://x.test"><animate attributeName="href" to="javascript:alert(1)"/></a></svg>',
    'a set that sets a link' => '<svg><set attributeName="xlink:href" to="javascript:alert(1)"/></svg>',
]);

it('removes a blocked element wherever it sits, including inside a table', function (string $markup): void {
    expect(preparedField('description', $markup))->toBe('<table><tbody><tr><td>ok</td></tr></tbody></table>');
})->with([
    'a script' => '<table><tr><td><script>alert(1)</script>ok</td></tr></table>',
    'a frame' => '<table><tr><td><iframe src="https://e.test"></iframe>ok</td></tr></table>',
]);

it('does not grow markup with unclosed formatting elements before each block', function (): void {
    $input = str_repeat('<b><p>', 2_000);

    // Each block used to reopen every formatting element before it, so the output grew with the square of the input
    expect(preparedField('description', $input))->toBeString()->toHaveLength(28_000);
});

it('keeps every level of deeply nested markup inside the limit', function (): void {
    $nested = str_repeat('<div>', 5_000).'x'.str_repeat('</div>', 5_000);

    expect($nested)->toHaveLength(55_001)
        ->and(preparedField('description', $nested))->toBe($nested);
});
