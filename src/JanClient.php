<?php
declare(strict_types=1);

final class JanClient
{

    private const URL     = 'http://127.0.0.1:1337/v1/chat/completions'; // This is deafault, you can set your own.
    private const API_KEY = 'dZ9UDQDBTRoVk2z2TcesgrdTTspcbJWl';   
    private const MODEL   = 'Jan-v3-4b-base-instruct-Q4_K_M';     // see http://127.0.0.1:1337/v1/models

    public function chat(array $messages, float $temperature = 0.3): string
    {
        $ch = curl_init(self::URL);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . self::API_KEY,
            ],
            CURLOPT_POSTFIELDS     => json_encode([
                'model'       => self::MODEL,
                'messages'    => $messages,
                'temperature' => $temperature,
                'stream'      => false,
            ], JSON_UNESCAPED_UNICODE),
        ]);

        $response = curl_exec($ch);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('Jan nie odpowiada: ' . $error);
        }

        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true);
        $content = $data['choices'][0]['message']['content'] ?? null;

        if ($status !== 200 || !is_string($content)) {
            throw new RuntimeException('Błąd Jan (HTTP ' . $status . '): ' . $response);
        }

        return $content;
    }
}