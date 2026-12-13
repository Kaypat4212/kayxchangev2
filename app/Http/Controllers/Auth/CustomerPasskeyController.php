<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerSignIn;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelPasskeys\Actions\FindPasskeyToAuthenticateAction;
use Spatie\LaravelPasskeys\Actions\GeneratePasskeyAuthenticationOptionsAction;
use Spatie\LaravelPasskeys\Actions\GeneratePasskeyRegisterOptionsAction;
use Spatie\LaravelPasskeys\Actions\StorePasskeyAction;
use Spatie\LaravelPasskeys\Support\Serializer;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;

class CustomerPasskeyController extends Controller
{
    public function loginOptions(Request $request, GeneratePasskeyAuthenticationOptionsAction $generate)
    {
        $this->ensureOrigin($request);
        $options = Serializer::make()->fromJson($generate->execute(), PublicKeyCredentialRequestOptions::class);
        $request->session()->forget('passkey-authentication-options');
        $options->userVerification = 'required';
        return $this->challenge($request, 'login', Serializer::make()->toJson($options));
    }

    public function login(Request $request, FindPasskeyToAuthenticateAction $find, CustomerSignIn $signIn)
    {
        $this->ensureOrigin($request);
        [$credential, $options] = $this->consume($request, 'login');
        try {
            $user = $find->execute($credential, $options)?->authenticatable;
        } catch (\Exception) {
            $user = null;
        }
        if (!$user instanceof User) {
            throw ValidationException::withMessages(['credential' => 'Passkey verification failed. Start again.']);
        }

        return response()->json(['redirect' => $signIn->login($request, $user)->getTargetUrl()]);
    }

    public function registrationOptions(Request $request, GeneratePasskeyRegisterOptionsAction $generate)
    {
        $this->ensureManagement($request);
        $options = $generate->execute($request->user(), false);
        $options->authenticatorSelection = new AuthenticatorSelectionCriteria(null, 'required', 'required');
        $options->pubKeyCredParams = [PublicKeyCredentialParameters::createPk(-7), PublicKeyCredentialParameters::createPk(-257)];

        return $this->challenge($request, 'register', Serializer::make()->toJson($options));
    }

    public function store(Request $request, StorePasskeyAction $store)
    {
        $this->ensureManagement($request);
        $name = $request->validate(['name' => 'required|string|max:80'])['name'];
        [$credential, $options] = $this->consume($request, 'register');
        try {
            $store->execute($request->user(), $credential, $options, $request->getHost(), ['name' => $name]);
        } catch (\Exception) {
            throw ValidationException::withMessages(['credential' => 'This passkey could not be added. Try again or choose a different passkey.']);
        }

        return response()->json(['redirect' => route('profile.two-factor')], 201);
    }

    public function destroy(Request $request, int $passkey)
    {
        $this->ensureManagement($request);
        $request->user()->passkeys()->findOrFail($passkey)->delete();
        return back()->with('success', 'Passkey removed.');
    }

    private function challenge(Request $request, string $type, string $options)
    {
        $request->session()->put("customer_passkey.$type", [
            'options' => $options, 'user_id' => $request->user()?->id, 'expires' => now()->addMinutes(3)->timestamp,
        ]);
        return response($options)->header('Content-Type', 'application/json')->header('Cache-Control', 'no-store');
    }

    private function consume(Request $request, string $type): array
    {
        $challenge = $request->session()->pull("customer_passkey.$type");
        if (!$challenge || $challenge['expires'] < now()->timestamp || $challenge['user_id'] !== $request->user()?->id) {
            throw ValidationException::withMessages(['credential' => 'The passkey request expired. Start again.']);
        }

        return [$request->validate(['credential' => 'required|string|max:65535|json'])['credential'], $challenge['options']];
    }

    private function ensureOrigin(Request $request): void
    {
        abort_unless(config('passkeys.enabled') && $request->getSchemeAndHttpHost() === config('passkeys.origin'), 404);
    }

    private function ensureManagement(Request $request): void
    {
        $this->ensureOrigin($request);
        abort_unless(CustomerSignIn::eligible($request->user()), 403);
        abort_unless(CustomerSignIn::recentlyConfirmed($request), 403, 'Confirm your password in Account Security first.');
    }
}
