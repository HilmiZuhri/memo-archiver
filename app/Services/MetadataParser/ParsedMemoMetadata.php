<?php

namespace App\Services\MetadataParser;

readonly class ParsedMemoMetadata
{
    public function __construct(
        public ?string $memoNumber,
        public ?string $subject,
        public ?string $sender,
        public ?string $recipient,
        public ?string $memoDate,
        public ?string $notes,
        public string $templateName,
    ) {}

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'memo_number' => $this->memoNumber,
            'subject' => $this->subject,
            'sender' => $this->sender,
            'recipient' => $this->recipient,
            'memo_date' => $this->memoDate,
            'notes' => $this->notes,
        ];
    }

    public function filledFieldsCount(): int
    {
        return count(array_filter($this->toArray(), fn (?string $val) => $val !== null && $val !== ''));
    }
}