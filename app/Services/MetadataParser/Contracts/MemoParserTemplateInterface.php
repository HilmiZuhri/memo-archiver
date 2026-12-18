<?php

namespace App\Services\MetadataParser\Contracts;

use App\Services\MetadataParser\ParsedMemoMetadata;

interface MemoParserTemplateInterface
{
    public function name(): string;

    /**
     * Semakin tinggi nilainya, semakin diprioritaskan untuk dicek lebih dulu.
     */
    public function priority(): int;

    public function supports(string $rawText): bool;

    public function parse(string $rawText): ParsedMemoMetadata;
}