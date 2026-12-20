<?php

namespace App\Services;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Log;
use Throwable;

class WalletAddressQr
{
    /** Build a self-contained QR image containing the exact wallet address. */
    public static function dataUri(string $address): ?string
    {
        $address = trim($address);
        if ($address === '') {
            return null;
        }

        try {
            $options = new QROptions([
                'outputType' => QRCode::OUTPUT_MARKUP_SVG,
                'imageBase64' => false,
                'eccLevel' => QRCode::ECC_M,
                'addQuietzone' => true,
                'svgViewBoxSize' => 360,
                'cssClass' => 'wallet-address-qr',
            ]);

            $svg = (new QRCode($options))->render($address);
            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        } catch (Throwable $exception) {
            Log::warning('Wallet QR generation failed.', [
                'exception' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
