<?php

namespace App\Libraries;

class ApiClient
{
    private static function opsi(array $tambahan = []): array
    {
        return array_merge([
            'timeout'     => 20,
            'http_errors' => false,
            'headers'     => ['X-API-KEY' => env('API_SECRET'), 'Accept' => 'application/json'],
        ], $tambahan);
    }

    private static function kirim(string $method, string $url, array $opsi): array
    {
        try {
            $res = \Config\Services::curlrequest()->request(strtoupper($method), $url, $opsi);
            return ['code' => $res->getStatusCode(), 'body' => json_decode($res->getBody(), true)];
        } catch (\Throwable $e) {
            // App tujuan mati atau timeout: app ini tetap menjawab, tidak ikut error 500
            return ['code' => 503, 'body' => [
                'status'  => 'error',
                'message' => 'Tidak bisa menghubungi ' . $url . ': ' . $e->getMessage(),
            ]];
        }
    }

    public static function get(string $url, array $query = []): array
    {
        return self::kirim('GET', $url, self::opsi(['query' => $query]));
    }

    public static function post(string $url, array $data): array
    {
        return self::kirim('POST', $url, self::opsi(['json' => $data]));
    }

    // Pesan error terakhir dari panggilan publik() (untuk diagnosa)
    public static string $lastError = '';

    // Untuk API publik (tanpa API key)
    public static function publik(string $url, array $query = []): ?array
    {
        self::$lastError = '';

        try {
            $res = \Config\Services::curlrequest()->get($url, [
                'timeout' => 20, 'http_errors' => false, 'query' => $query, 'allow_redirects' => true,
'force_ip_resolve' => 'v4',
            ]);

            if ($res->getStatusCode() !== 200) {
                self::$lastError = 'HTTP ' . $res->getStatusCode() . ' dari ' . $url;
                log_message('error', 'ApiClient::publik ' . self::$lastError);
                return null;
            }

            $data = json_decode($res->getBody(), true);
            if ($data === null) {
                self::$lastError = 'Respons bukan JSON valid dari ' . $url;
                log_message('error', 'ApiClient::publik ' . self::$lastError);
            }
            return $data;
        } catch (\Throwable $e) {
            self::$lastError = get_class($e) . ': ' . $e->getMessage();
            log_message('error', 'ApiClient::publik ' . self::$lastError . ' (' . $url . ')');
            return null;
        }
    }
}