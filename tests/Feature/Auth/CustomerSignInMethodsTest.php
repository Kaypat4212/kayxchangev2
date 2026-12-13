<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\CustomerPasskeyController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Models\User;
use App\Services\CustomerSignIn;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Spatie\LaravelPasskeys\Actions\FindPasskeyToAuthenticateAction;
use Spatie\LaravelPasskeys\Actions\GeneratePasskeyAuthenticationOptionsAction;
use Tests\TestCase;

class CustomerSignInMethodsTest extends TestCase
{
    public function test_alternative_sign_in_requires_configured_two_factor_before_login(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        Schema::create('blacklists', function (Blueprint $table): void {
            $table->string('type');
            $table->string('value');
            $table->timestamp('expires_at')->nullable();
        });
        $user = new User(['two_factor_enabled' => true, 'two_factor_secret' => 'encrypted-secret']);
        $user->id = 42;

        $request = $this->requestForPasskeys();
        $response = app(CustomerSignIn::class)->login($request, $user);

        $this->assertGuest();
        $this->assertSame(route('two-factor.challenge'), $response->getTargetUrl());
        $this->assertSame(42, $request->session()->get('user_2fa_challenge_id'));
    }

    public function test_passkey_login_requires_user_verification_and_consumes_failed_challenge(): void
    {
        $request = $this->requestForPasskeys();
        $controller = app(CustomerPasskeyController::class);
        $response = $controller->loginOptions($request, app(GeneratePasskeyAuthenticationOptionsAction::class));
        $options = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('required', $options['userVerification']);
        $this->assertSame('example.test', $options['rpId']);

        $request->merge(['credential' => '{}']);
        $find = $this->mock(FindPasskeyToAuthenticateAction::class)->shouldReceive('execute')->once()->andReturnNull()->getMock();
        try {
            $controller->login($request, $find, app(CustomerSignIn::class));
            $this->fail('The invalid credential should be rejected.');
        } catch (ValidationException) {
            $this->assertFalse($request->session()->has('customer_passkey.login'));
            $this->assertGuest();
        }
    }

    public function test_verified_google_email_does_not_sign_into_an_unlinked_account(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->string('google_subject')->nullable()->unique();
        });
        DB::table('users')->insert(['email' => 'customer@gmail.com']);
        $google = (new GoogleUser)->setRaw(['email_verified' => true])->map([
            'id' => '1234567', 'email' => 'customer@gmail.com',
        ]);
        $provider = $this->mock(GoogleProvider::class);
        $provider->shouldReceive('enablePKCE')->once()->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($google);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
        $request = $this->requestForPasskeys();
        $request->session()->put('google_intent', [
            'type' => 'register', 'user_id' => null, 'expires' => now()->addMinute()->timestamp,
        ]);
        $response = app(GoogleAuthController::class)->callback($request, app(CustomerSignIn::class));

        $this->assertSame(route('login'), $response->getTargetUrl());
        $this->assertGuest();
        $this->assertFalse($request->session()->has('google_registration'));
        $this->assertDatabaseHas('users', ['email' => 'customer@gmail.com', 'google_subject' => null]);
    }

    private function requestForPasskeys(): Request
    {
        config([
            'passkeys.enabled' => true,
            'passkeys.origin' => 'https://example.test',
            'passkeys.relying_party.id' => 'example.test',
        ]);
        $request = Request::create('https://example.test/auth/passkeys/options', 'POST');
        $request->setLaravelSession(app('session')->driver());
        $request->session()->start();

        return $request;
    }
}
