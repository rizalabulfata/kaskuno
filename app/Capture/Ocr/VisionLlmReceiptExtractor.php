<?php

namespace App\Capture\Ocr;

use App\Capture\Contracts\ReceiptExtractor;
use App\Capture\DTO\ReceiptData;
use App\Capture\DTO\ReceiptItem;
use App\Models\Attachment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class VisionLlmReceiptExtractor implements ReceiptExtractor
{
    public function extract(Attachment $attachment): ReceiptData
    {
        $endpoint = (string) config('services.llm.endpoint', '');
        $apiKey = (string) config('services.llm.api_key', '');
        $model = (string) config('services.llm.model', 'gpt-4o-mini');

        if ($endpoint === '' || $apiKey === '') {
            throw new RuntimeException('LLM endpoint or API key is not configured.');
        }

        $bytes = Storage::disk($attachment->disk)->get($attachment->path);
        if ($bytes === null || $bytes === '') {
            throw new RuntimeException('Attachment file not found on private disk.');
        }

        $promptPath = resource_path('capture/prompts/receipt.id.txt');
        $prompt = file_exists($promptPath) ? (string) file_get_contents($promptPath) : 'Extract Indonesian receipt JSON.';
        $dataUri = 'data:'.$attachment->mime.';base64,'.base64_encode($bytes);

        $response = Http::withToken($apiKey)
            ->timeout(25)
            ->retry(2, 500)
            ->post($endpoint, [
                'model' => $model,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => [
                            ['type' => 'text', 'text' => $prompt],
                            ['type' => 'image_url', 'image_url' => ['url' => $dataUri]],
                        ],
                    ],
                ],
            ])
            ->throw();

        Log::info('capture.ocr.vision_llm', [
            'attachment_id' => $attachment->id,
            'model' => $model,
            'prompt_tokens' => $response->json('usage.prompt_tokens'),
            'completion_tokens' => $response->json('usage.completion_tokens'),
        ]);

        $content = (string) $response->json('choices.0.message.content', '');
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('Malformed JSON returned by Vision LLM.');
        }

        $total = $this->parseIntOrNull($decoded['total'] ?? null);
        $subtotal = $this->parseIntOrNull($decoded['subtotal'] ?? null);
        $tax = $this->parseIntOrNull($decoded['tax'] ?? null);
        $service = $this->parseIntOrNull($decoded['service'] ?? null);
        $discount = $this->parseIntOrNull($decoded['discount'] ?? null);

        if (isset($decoded['total']) && $total === null) {
            throw new RuntimeException('Non-numeric total returned by Vision LLM.');
        }

        $rawItems = is_array($decoded['items'] ?? null) ? $decoded['items'] : [];
        $items = [];
        foreach ($rawItems as $rawItem) {
            if (! is_array($rawItem)) {
                continue;
            }
            $items[] = new ReceiptItem(
                name: (string) ($rawItem['name'] ?? ''),
                qty: (float) ($rawItem['qty'] ?? 1),
                unitPrice: (int) ($rawItem['unit_price'] ?? 0),
                total: (int) ($rawItem['total'] ?? 0),
            );
        }

        $date = isset($decoded['date']) && is_string($decoded['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $decoded['date']) === 1
            ? $decoded['date']
            : null;

        $confidence = max(0, min(100, (int) ($decoded['confidence'] ?? 50)));
        if ($total === null || $total <= 0) {
            $confidence = min($confidence, 25);
        } elseif ($subtotal !== null && $total < $subtotal && ($discount === null || $discount === 0)) {
            $confidence = min($confidence, 45);
        }
        if ($date !== null && CarbonImmutable::parse($date)->isFuture()) {
            $confidence = min($confidence, 45);
        }

        return new ReceiptData(
            merchant: isset($decoded['merchant']) && is_string($decoded['merchant']) ? trim($decoded['merchant']) : null,
            date: $date,
            time: isset($decoded['time']) && is_string($decoded['time']) ? $decoded['time'] : null,
            currency: (string) ($decoded['currency'] ?? 'IDR'),
            subtotal: $subtotal,
            tax: $tax,
            service: $service,
            discount: $discount,
            total: $total,
            paymentMethod: isset($decoded['payment_method']) && is_string($decoded['payment_method']) ? trim($decoded['payment_method']) : null,
            items: $items,
            rawText: '',
            language: 'id',
            confidence: $confidence,
        );
    }

    private function parseIntOrNull(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }
        if (is_int($value)) {
            return $value >= 0 ? $value : null;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        return null;
    }
}
