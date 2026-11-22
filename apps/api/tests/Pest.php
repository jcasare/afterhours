<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

function fakeSms(): Tests\Fakes\FakeSmsSender
{
    $fake = new Tests\Fakes\FakeSmsSender;
    app()->instance(App\Domains\Identity\Contracts\SmsSender::class, $fake);

    return $fake;
}

/** The code from the most recent sign-in email sent to this address. */
function emailedCode(string $email): string
{
    $code = null;
    Illuminate\Support\Facades\Notification::assertSentOnDemand(
        App\Domains\Identity\Notifications\OneTimeCodeNotification::class,
        function ($notification, $channels, $notifiable) use ($email, &$code) {
            if ($notifiable->routes['mail'] === $email) {
                $code = $notification->code;
            }

            return true;
        },
    );

    return $code ?? throw new RuntimeException("No code emailed to {$email}");
}

function knust(): App\Domains\Campus\Models\Campus
{
    return App\Domains\Campus\Models\Campus::factory()
        ->withDomain('st.knust.edu.gh')
        ->create(['slug' => 'knust', 'short_name' => 'KNUST']);
}

/** A verified student on the given campus (KNUST by default). */
function student(?App\Domains\Campus\Models\Campus $campus = null, bool $verified = true): App\Models\User
{
    $campus ??= App\Domains\Campus\Models\Campus::where('slug', 'knust')->first() ?? knust();

    return App\Models\User::factory()->onCampus($campus, $verified)->create();
}
