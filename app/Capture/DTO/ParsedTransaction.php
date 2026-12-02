<?php

namespace App\Capture\DTO;

final readonly class ParsedTransaction
{
    public int $confidence;

    /**
     * @param  list<ReceiptItem>  $items
     * @param  list<int>  $candidateCategoryIds
     */
    public function __construct(
        public string $type,
        public ?int $amount,
        public string $occurredOn,
        public ?int $accountId = null,
        public ?int $toAccountId = null,
        public ?int $categoryId = null,
        public ?string $note = null,
        public ?string $merchant = null,
        public array $items = [],
        int $confidence = 0,
        public array $candidateCategoryIds = [],
    ) {
        $this->confidence = max(0, min(100, $confidence));
    }

    /**
     * @return array{
     *     type: string,
     *     amount: int|null,
     *     occurred_on: string,
     *     account_id: int|null,
     *     to_account_id: int|null,
     *     category_id: int|null,
     *     note: string|null,
     *     merchant: string|null,
     *     items: list<array{name: string, qty: float, unit_price: int, total: int}>,
     *     confidence: int,
     *     candidate_category_ids: list<int>
     * }
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'amount' => $this->amount,
            'occurred_on' => $this->occurredOn,
            'account_id' => $this->accountId,
            'to_account_id' => $this->toAccountId,
            'category_id' => $this->categoryId,
            'note' => $this->note,
            'merchant' => $this->merchant,
            'items' => array_map(fn (ReceiptItem $item): array => $item->toArray(), $this->items),
            'confidence' => $this->confidence,
            'candidate_category_ids' => $this->candidateCategoryIds,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $rawItems = is_array($data['items'] ?? null) ? $data['items'] : [];
        $items = [];
        foreach ($rawItems as $item) {
            if (is_array($item)) {
                $items[] = ReceiptItem::fromArray($item);
            }
        }

        $rawCandidates = is_array($data['candidate_category_ids'] ?? null) ? $data['candidate_category_ids'] : [];
        $candidates = array_values(array_map(fn (mixed $id): int => (int) $id, $rawCandidates));

        return new self(
            type: (string) ($data['type'] ?? 'expense'),
            amount: isset($data['amount']) ? (int) $data['amount'] : null,
            occurredOn: (string) ($data['occurred_on'] ?? now()->toDateString()),
            accountId: isset($data['account_id']) ? (int) $data['account_id'] : null,
            toAccountId: isset($data['to_account_id']) ? (int) $data['to_account_id'] : null,
            categoryId: isset($data['category_id']) ? (int) $data['category_id'] : null,
            note: isset($data['note']) ? (string) $data['note'] : null,
            merchant: isset($data['merchant']) ? (string) $data['merchant'] : null,
            items: $items,
            confidence: (int) ($data['confidence'] ?? 0),
            candidateCategoryIds: $candidates,
        );
    }
}
