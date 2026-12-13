<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Spatie\LaravelPasskeys\Models\Passkey;
use Spatie\LaravelPasskeys\Support\Serializer;
use Webauthn\PublicKeyCredentialSource;

class CustomerPasskey extends Passkey
{
    protected $table = 'passkeys';

    public static function encodeCredentialId(string $raw): string
    {
        return hash('sha256', $raw);
    }

    public function data(): Attribute
    {
        return Attribute::make(
            get: parent::data()->get,
            set: fn (PublicKeyCredentialSource $value) => [
                'credential_id' => self::encodeCredentialId($value->publicKeyCredentialId),
                'data' => Serializer::make()->toJson($value),
            ],
        );
    }
}
