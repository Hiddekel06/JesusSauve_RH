<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class AttendanceSheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize
{
    public function __construct(private string $title, private array $rows, private array $headings, private ?string $caption = null) {}

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->caption ? [[$this->caption], $this->headings] : $this->headings;
    }

    public function title(): string
    {
        return $this->title;
    }
}
