<?php

namespace App\Services\MetadataParser\Templates;

use App\Services\MetadataParser\IndonesianDateParser;
use App\Services\MetadataParser\ParsedMemoMetadata;

class CorporateHeaderMemoTemplate extends AbstractMemoTemplate
{
    public function __construct(
        IndonesianDateParser $dateParser,
        private readonly StandardLabelMemoTemplate $standardTemplate,
    ) {
        parent::__construct($dateParser);
    }

    public function name(): string
    {
        return 'corporate_header';
    }

    public function priority(): int
    {
        return 20;
    }

    public function supports(string $rawText): bool
    {
        return (bool) preg_match('/\b(MEMO\s+INTERNAL|INTERNAL\s+MEMO|MEMORANDUM)\b/i', $rawText);
    }

    public function parse(string $rawText): ParsedMemoMetadata
    {
        $base = $this->standardTemplate->parse($rawText);

        // Fallback tanggal dari baris header "Kota, DD Bulan YYYY" jika label Tanggal tidak eksplisit
        $memoDate = $base->memoDate ?? $this->extractHeaderDateline($rawText);

        // Fallback penerima dari baris "Kepada Yth. <Nama/Jabatan>" tanpa titik dua
        $recipient = $base->recipient ?? $this->extractYthLine($rawText);

        return new ParsedMemoMetadata(
            memoNumber: $base->memoNumber,
            subject: $base->subject,
            sender: $base->sender,
            recipient: $recipient,
            memoDate: $memoDate,
            notes: $base->notes,
            templateName: $this->name(),
        );
    }

    private function extractHeaderDateline(string $rawText): ?string
    {
        $lines = array_slice(explode("\n", $rawText), 0, 25);

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (preg_match('/^[A-Za-z\.\s]{2,30},\s*\d{1,2}\s+[A-Za-z]+\.?\s+\d{4}$/u', $trimmed)) {
                $parsed = $this->dateParser->parse($trimmed);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
        }

        return null;
    }

    private function extractYthLine(string $rawText): ?string
    {
        $lines = array_slice(explode("\n", $rawText), 0, 25);

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (preg_match('/^(?:Kepada\s+)?Yth\.?\s+(?!:)(.+)$/iu', $trimmed, $m)) {
                return $this->limitLength($m[1], 150);
            }
        }

        return null;
    }
}