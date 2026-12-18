<?php

namespace App\Services\MetadataParser;

use App\Services\MetadataParser\Contracts\MemoParserTemplateInterface;
use App\Services\MetadataParser\Templates\CorporateHeaderMemoTemplate;
use App\Services\MetadataParser\Templates\StandardLabelMemoTemplate;

class MetadataParserService
{
    /**
     * @var array<int, MemoParserTemplateInterface>
     */
    private array $templates = [];

    public function __construct(
        ?CorporateHeaderMemoTemplate $corporateTemplate = null,
        ?StandardLabelMemoTemplate $standardTemplate = null,
    ) {
        $dateParser = new IndonesianDateParser();
        $standard = $standardTemplate ?? new StandardLabelMemoTemplate($dateParser);
        $corporate = $corporateTemplate ?? new CorporateHeaderMemoTemplate($dateParser, $standard);

        $this->registerTemplate($corporate);
        $this->registerTemplate($standard);
    }

    public function registerTemplate(MemoParserTemplateInterface $template): void
    {
        $this->templates[] = $template;

        usort(
            $this->templates,
            fn (MemoParserTemplateInterface $a, MemoParserTemplateInterface $b) => $b->priority() <=> $a->priority()
        );
    }

    public function parse(string $rawText): ParsedMemoMetadata
    {
        foreach ($this->templates as $template) {
            if ($template->supports($rawText)) {
                return $template->parse($rawText);
            }
        }

        return new ParsedMemoMetadata(
            memoNumber: null,
            subject: null,
            sender: null,
            recipient: null,
            memoDate: null,
            notes: null,
            templateName: 'none',
        );
    }
}