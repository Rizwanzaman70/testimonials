<?php

use App\Models\Testimonial;
use App\Models\User;

/**
 * The marketing homepage's rendered contract.
 *
 * The application's HTTP response carries only the Inertia page shell — its
 * SSR bundle is not running in this repository, so the React output is
 * produced in the browser. To assert on the markup that actually ships, these
 * tests render the very same page component to a string through Inertia's own
 * server renderer.
 */
function renderMarketingHomepage(bool $authenticated = false, ?string $appName = null): string
{
    $script = base_path('tests/Feature/marketing-render.mjs');

    $command = ['node', $script];

    if ($authenticated) {
        $command[] = '--authenticated';
    }

    if ($appName !== null) {
        $command[] = '--app-name='.$appName;
    }

    $process = proc_open(
        $command,
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        base_path(),
    );

    if (! is_resource($process)) {
        throw new RuntimeException('Unable to start the marketing homepage renderer.');
    }

    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);

    fclose($pipes[1]);
    fclose($pipes[2]);

    $status = proc_close($process);

    if ($status !== 0) {
        throw new RuntimeException(
            'The marketing homepage renderer failed: '.$stderr
        );
    }

    return $stdout;
}

/**
 * @param  list<string>  $fragments
 */
function assertMarketingHomepageContains(string $html, array $fragments): void
{
    foreach ($fragments as $fragment) {
        expect($html)->toContain($fragment);
    }
}

/**
 * @param  list<string>  $fragments
 */
function assertMarketingHomepageOmits(string $html, array $fragments): void
{
    foreach ($fragments as $fragment) {
        expect($html)->not->toContain($fragment);
    }
}

test('the homepage responds successfully for a guest', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
});

test('the homepage renders the required marketing copy', function () {
    $html = renderMarketingHomepage();

    assertMarketingHomepageContains($html, [
        'The trust layer for your business',
        'Trust,',
        'beautifully',
        'displayed.',
        "The simplest way to collect glowing testimonials and let them quietly win over everyone who\u{2019}s still deciding.",
        "Start collecting \u{2014} free",
        'See a live wall',
    ]);
});

test('the headline emphasises the word beautifully in italic gold', function () {
    $html = renderMarketingHomepage();

    expect($html)->toContain(
        '<em class="font-normal text-marketing-gold italic">beautifully</em>'
    );
});

test('the homepage presents exactly three sample testimonial cards', function () {
    $html = renderMarketingHomepage();

    expect(substr_count($html, '<figure'))->toBe(3)
        ->and(substr_count($html, '<blockquote'))->toBe(3)
        ->and(substr_count($html, '<figcaption'))->toBe(3);
});

test('the sample cards carry distinct deterministic rotational offsets', function () {
    $html = renderMarketingHomepage();

    // The same render must produce the same offsets every time.
    expect(renderMarketingHomepage())->toBe($html);

    assertMarketingHomepageContains($html, [
        'lg:-rotate-2',
        'lg:rotate-1',
        'lg:-rotate-1',
    ]);
});

test('the sample wall discloses that its testimonials are illustrative', function () {
    $html = renderMarketingHomepage();

    assertMarketingHomepageContains($html, [
        'Illustrative content.',
        'The testimonials shown above are illustrative examples used to demonstrate the card design.',
        'not real customer submissions',
    ]);
});

test('the sample wall states that the quoted people are fictional', function () {
    $html = renderMarketingHomepage();

    // A fictional quote attributed to a named person with a job title and a
    // company is the shape of a genuine endorsement. The wall has to say
    // otherwise, not merely omit a disclaimer.
    assertMarketingHomepageContains($html, [
        'fictional',
        'The people quoted, their roles and their companies are',
    ]);
});

test('every sample card is individually marked as a sample', function () {
    $html = renderMarketingHomepage();

    // The wall-level disclosure can be missed by a visitor who lands on the
    // section, or by anyone reading a single card out of context.
    expect(substr_count($html, 'Sample testimonial'))->toBe(3);
});

test('the wall is labelled as illustrative before the sample quotes appear', function () {
    $html = renderMarketingHomepage();

    // The disclosure must precede the first sample quote, not trail it.
    expect($html)->toContain('Illustrative examples — not real submissions');

    expect(strpos($html, 'Illustrative examples — not real submissions'))
        ->toBeLessThan(strpos($html, '<blockquote'));
});

test('the marketing copy does not claim the unbuilt surfaces are live', function () {
    $html = renderMarketingHomepage();

    // The collection page, the inbox, the Wall of Love and the embed widget
    // are design and schema only — no route serves them. The copy must not
    // read as though they are available today.
    assertMarketingHomepageContains($html, [
        'Not yet live.',
        'still being built',
        'Still in build.',
    ]);
});

test('the product section describes the flow in the future tense', function () {
    $html = renderMarketingHomepage();

    // "in terms the implemented product supports" — the steps describe what
    // the product will do, so they are written prospectively.
    assertMarketingHomepageContains($html, [
        'How it will work',
        'Respondents will be able to submit a testimonial',
        'Submissions will land in one inbox',
    ]);
});

test('the navigation contains the required items and resolves to real destinations', function () {
    $html = renderMarketingHomepage();

    assertMarketingHomepageContains($html, [
        'aria-label="Main"',
        '>Product</a>',
        '>Stories</a>',
        '>Log in</a>',
        '>Start free</a>',
        'href="#product"',
        'href="#stories"',
        'href="'.route('login', absolute: false).'"',
        'href="'.route('register', absolute: false).'"',
    ]);
});

test('the navigation and calls to action avoid unserved product surfaces', function () {
    $html = renderMarketingHomepage();

    // The public collection page, the Wall of Love and the embed widget are
    // not served by this application yet.
    assertMarketingHomepageOmits($html, [
        '/s/',
        '/w/',
        '/widget/',
    ]);
});

test('the primary call to action resolves to registration for a guest', function () {
    $html = renderMarketingHomepage();

    assertMarketingHomepageContains($html, [
        "Start collecting \u{2014} free",
        'href="'.route('register', absolute: false).'"',
    ]);
});

test('the primary call to action resolves to the dashboard for an authenticated visitor', function () {
    $html = renderMarketingHomepage(authenticated: true);

    assertMarketingHomepageContains($html, [
        "Start collecting \u{2014} free",
        'href="'.route('dashboard', absolute: false).'"',
    ]);
    expect($html)->not->toContain('>Log in</a>');
    expect($html)->toContain('>Dashboard</a>');
});

test('the secondary call to action resolves to the sample wall', function () {
    $html = renderMarketingHomepage();

    assertMarketingHomepageContains($html, [
        'See a live wall',
        'href="#stories"',
        'id="stories"',
    ]);
});

test('the product section is present and addressable', function () {
    $html = renderMarketingHomepage();

    assertMarketingHomepageContains($html, [
        'id="product"',
        'Collect it. Curate it. Publish it.',
        '>Collect</h3>',
        '>Curate</h3>',
        '>Publish</h3>',
    ]);
});

test('the page exposes a main landmark and a single level-one heading', function () {
    $html = renderMarketingHomepage();

    expect(substr_count($html, '<main'))->toBe(1)
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and(substr_count($html, '<h2'))->toBe(2)
        ->and(substr_count($html, '<h3'))->toBe(3);
});

test('the framework welcome content is absent', function () {
    $html = renderMarketingHomepage();

    assertMarketingHomepageOmits($html, [
        'Let&#039;s get started',
        "Let's get started",
        'laravel.com/docs',
        'laracasts.com',
        'cloud.laravel.com',
        'Deploy now',
    ]);
});

test('the page title is no longer the framework default', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertDontSee('<title>Welcome</title>', false);

    // The marketing title ships in the page component's <Head>.
    expect(renderMarketingHomepage())->toContain('Testimonials');
});

test('the branding uses the configured application name', function () {
    $html = renderMarketingHomepage(appName: 'Acme Testimonials');

    expect($html)->toContain('Acme Testimonials');
});

test('the homepage creates no testimonial records and changes no product data', function () {
    $before = Testimonial::count();
    $spacesBefore = DB::table('spaces')->count();
    $usersBefore = User::count();

    $this->get(route('home'))->assertOk();

    expect(Testimonial::count())->toBe($before)
        ->and(DB::table('spaces')->count())->toBe($spacesBefore)
        ->and(User::count())->toBe($usersBefore);
});

test('the existing home route assertion still holds', function () {
    $this->get(route('home'))->assertOk();
});
