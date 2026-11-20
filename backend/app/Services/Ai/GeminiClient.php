<?php

namespace App\Services\Ai;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiClient
{
    public function kirim(string $slot, string $prompt, ?array $gambar, array $skema): ?array
    {
        $apiKey = config('ai.'.$slot.'.api_key');
        $model = config('ai.'.$slot.'.model');

        if (empty($apiKey) || empty($model)) {
            Log::error('Konfigurasi Gemini belum lengkap.', ['slot' => $slot]);

            return null;
        }

        $bagian = [['text' => $prompt]];

        if ($gambar !== null) {
            $bagian[] = [
                'inline_data' => [
                    'mime_type' => $gambar['mime'],
                    'data' => $gambar['data'],
                ],
            ];
        }

        $alamat = config('ai.base_url').'/'.$model.':generateContent';

        try {
            $respon = Http::timeout(config('ai.timeout'))
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->post($alamat, [
                    'contents' => [
                        ['role' => 'user', 'parts' => $bagian],
                    ],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'responseSchema' => $skema,
                        'temperature' => 0.2,
                    ],
                ]);
        } catch (Exception $e) {
            Log::warning('Gemini tidak bisa dihubungi.', ['slot' => $slot, 'galat' => $e->getMessage()]);

            return null;
        }

        if ($respon->failed()) {
            Log::warning('Gemini mengembalikan galat.', ['slot' => $slot, 'status' => $respon->status()]);

            return null;
        }

        $teks = $respon->json('candidates.0.content.parts.0.text');

        if (! is_string($teks)) {
            Log::warning('Gemini tidak mengirim teks jawaban.', ['slot' => $slot]);

            return null;
        }

        $data = json_decode($teks, true);

        if (! is_array($data)) {
            Log::warning('Jawaban Gemini bukan JSON yang valid.', ['slot' => $slot]);

            return null;
        }

        return $data;
    }
}
