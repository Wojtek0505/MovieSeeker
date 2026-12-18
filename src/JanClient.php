<?php
declare(strict_types=1);

final class JanClient
{
    private const URL = 'http://127.0.0.1:1337/v1/chat/completions';

    private function getConfig(): array
    {
        $configPath = dirname(__DIR__) . '/config/Jan-key.txt';

        if (!is_file($configPath)) {
            throw new RuntimeException('Nie znaleziono pliku config/Jan-key.txt.');
        }

        $lines = file($configPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false || count($lines) < 2) {
            throw new RuntimeException('Plik Jan-key.txt musi zawierać klucz API i Model ID w osobnych liniach.');
        }

        $apiKey = trim($lines[0]);
        $model = trim($lines[1]);

        if ($apiKey === '' || $model === '') {
            throw new RuntimeException('Klucz API lub Model ID w pliku Jan-key.txt jest pusty.');
        }

        return [$apiKey, $model];
    }

    public function chat(array $messages, float $temperature = 0.3): string
    {
        [$apiKey, $model] = $this->getConfig();

        $ch = curl_init(self::URL);

        if ($ch === false) {
            throw new RuntimeException('Nie udało się zainicjować połączenia z Jan.');
        }

        try {
            $payload = json_encode([
                'model' => $model,
                'messages' => $messages,
                'temperature' => $temperature,
                'stream' => false,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 300,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $apiKey,
                ],
                CURLOPT_POSTFIELDS => $payload,
            ]);

            $response = curl_exec($ch);

            if ($response === false) {
                throw new RuntimeException('Jan nie odpowiada: ' . curl_error($ch));
            }

            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $data = json_decode($response, true);

            $content = $data['choices'][0]['message']['content'] ?? null;

            if ($status !== 200 || !is_string($content)) {
                throw new RuntimeException(
                    'Błąd Jan (HTTP ' . $status . '): ' . $response
                );
            }

            return $content;
        } catch (JsonException $e) {
            throw new RuntimeException('Błąd przetwarzania JSON: ' . $e->getMessage());
        } finally {
            curl_close($ch);
        }
    }
}
