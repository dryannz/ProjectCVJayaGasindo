<?php

namespace App\Services\Pdf;

use DateTimeInterface;

final readonly class PdfDocument
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        private string $title,
        private string $documentNumber,
        private ?DateTimeInterface $date,
        private string $view,
        private array $data,
        private string $filename,
        private string $orientation = 'portrait',
        private string $paperSize = 'a4',
        private ?string $watermark = null,
    ) {}

    public function title(): string
    {
        return $this->title;
    }

    public function documentNumber(): string
    {
        return $this->documentNumber;
    }

    public function date(): ?DateTimeInterface
    {
        return $this->date;
    }

    public function view(): string
    {
        return $this->view;
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(): array
    {
        return [...$this->data, 'document' => $this];
    }

    public function filename(): string
    {
        return $this->filename;
    }

    public function orientation(): string
    {
        return $this->orientation;
    }

    public function paperSize(): string
    {
        return $this->paperSize;
    }

    public function watermark(): ?string
    {
        return $this->watermark;
    }
}
