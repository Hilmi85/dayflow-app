<?php

namespace App\Notifications;

use Minishlink\WebPush\VAPID;

/**
 * Generates VAPID (P-256 ECDSA) key pairs declared as base64url strings
 * that minishlink/web-push accepts for push subscriptions.
 */
final class VapidKeyGenerator
{
    /**
     * @return array{publicKey: string, privateKey: string}
     */
    public static function generate(): array
    {
        try {
            $keys = VAPID::createVapidKeys();

            if (! empty($keys['publicKey']) && ! empty($keys['privateKey'])) {
                return $keys;
            }
        } catch (\Throwable) {
            // Some Windows PHP builds cannot locate openssl.cnf implicitly; fall back to an explicit config path.
        }

        return self::generateWithOpenSsl();
    }

    /**
     * @return array{publicKey: string, privateKey: string}
     */
    private static function generateWithOpenSsl(): array
    {
        $options = [
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ];

        $config = self::opensslConfigPath();

        if ($config !== null) {
            $options['config'] = $config;
        }

        $resource = openssl_pkey_new($options);

        if ($resource === false) {
            throw new \RuntimeException('OpenSSL could not generate a P-256 key pair: '.(openssl_error_string() ?: 'unknown error'));
        }

        $details = openssl_pkey_get_details($resource);

        if ($details === false || ! isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])) {
            throw new \RuntimeException('OpenSSL returned no EC key details.');
        }

        $x = str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
        $d = str_pad($details['ec']['d'], 32, "\0", STR_PAD_LEFT);

        return [
            'publicKey' => self::base64Url("\x04".$x.$y),
            'privateKey' => self::base64Url($d),
        ];
    }

    private static function base64Url(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    private static function opensslConfigPath(): ?string
    {
        $candidates = [
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY).'/extras/ssl/openssl.cnf',
            dirname(PHP_BINARY).'/extras/openssl/openssl.cnf',
            'C:/laragon/bin/php/'.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'/extras/ssl/openssl.cnf',
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
