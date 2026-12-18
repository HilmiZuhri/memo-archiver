<?php

namespace App\Services\MetadataParser\Templates;

use App\Services\MetadataParser\ParsedMemoMetadata;

class StandardLabelMemoTemplate extends AbstractMemoTemplate
{
    public function name(): string
    {
        return 'standard_label';
    }

    public function priority(): int
    {
        return 10;
    }

    public function supports(string $rawText): bool
    {
        return trim($rawText) !== '';
    }

    public function parse(string $rawText): ParsedMemoMetadata
    {
        $memoNumber = $this->sanitizeMemoNumber($this->extractField($rawText, [
            'Nomor Memo',
            'No\.?\s*Memo',
            'Nomor Surat',
            'Memo Number',
            'Memo No\.?',
            'Nomor',
            'No\.?',
        ]));

        $subject = $this->limitLength($this->extractField($rawText, [
            'Perihal',
            'Hal',
            'Tentang',
            'Subject',
        ], allowMultiline: true, maxContinuationLines: 2), 255);

        $sender = $this->limitLength($this->extractField($rawText, [
            'Pengirim',
            'Dari',
            'From',
        ]), 150);

        $recipient = $this->limitLength($this->extractField($rawText, [
            'Penerima',
            'Ditujukan Kepada',
            'Kepada Yth\.?',
            'Kepada',
            'To',
        ]), 150);

        $rawDate = $this->extractField($rawText, [
            'Tanggal Memo',
            'Tgl\.?\s*Memo',
            'Tanggal',
            'Tgl\.?',
            'Date',
        ]);
        $memoDate = $this->dateParser->parse($rawDate);

        $notes = $this->limitLength($this->extractField($rawText, [
            'Keterangan',
            'Catatan',
            'Notes?',
        ], allowMultiline: true, maxContinuationLines: 3), 2000);

        return new ParsedMemoMetadata(
            memoNumber: $memoNumber,
            subject: $subject,
            sender: $sender,
            recipient: $recipient,
            memoDate: $memoDate,
            notes: $notes,
            templateName: $this->name(),
        );
    }
}