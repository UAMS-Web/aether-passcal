<?php

declare(strict_types=1);

/**
 * `Support` holds the code that makes the feed safe to print, and the tag in
 * `Tags` does the fetching and caching around it. These rules keep that split:
 * `Support` reaches no framework or Statamic class and makes no network or
 * filesystem call, so it stays testable without booting anything.
 *
 * Laravel's global `e()` helper is the one framework function `Support` uses.
 * It needs no booted application, so the rule does not forbid it.
 *
 * Each rule has controls that the same matcher must pass on the same subject,
 * so a rule that matches nothing (a misspelled namespace, a moved class) fails
 * a control instead of passing silently. `arch()` reads direct references only:
 * a class reached through a string or dynamic dispatch is not seen.
 *
 * @command  vendor/bin/pest tests/Unit/ArchitectureTest.php
 */
arch('Support uses no framework or Statamic class')
    ->expect('UAMSWeb\Aether\Passcal\Support')
    ->not->toUse(['Illuminate', 'Statamic']);

arch('Support makes no network or filesystem call')
    ->expect('UAMSWeb\Aether\Passcal\Support')
    ->not->toUse([
        'curl_init',
        'curl_exec',
        'fsockopen',
        'stream_socket_client',
        'file_get_contents',
        'file_put_contents',
        'fopen',
    ]);

// Controls: the matcher sees a namespace prefix and a function call in Support
arch('the boundary check sees a namespace prefix that Support uses')
    ->expect('UAMSWeb\Aether\Passcal\Support')
    ->toUse('Symfony\Component\HtmlSanitizer');

arch('the boundary check sees a function call that Support makes')
    ->expect('UAMSWeb\Aether\Passcal\Support')
    ->toUse('preg_match');

// Control: the forbidden prefix is seen where it is used
arch('the boundary check sees a framework class where one is used')
    ->expect('UAMSWeb\Aether\Passcal\Tags')
    ->toUse('Illuminate');
