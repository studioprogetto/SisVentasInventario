<?php

declare(strict_types=1);

namespace App\Services\Exports;

final class PdfReport
{
    public function render(string $title, iterable $records, string $period, string $caption, array $distribution): string
    {
        $brand = (string) config('business.name', 'Studio & Progetto');
        $logo = ReportPresentation::logo();
        $pdf = new class('L', 'mm', 'A4') extends \FPDF {
            public string $brand = '';
            public string $heading = '';
            public string $periodLabel = '';
            public string $logoFile = '';

            public function Header(): void
            {
                $this->SetFillColor(26, 42, 68);
                $this->Rect(0, 0, 297, 29, 'F');
                if ($this->logoFile !== '' && is_file($this->logoFile)) {
                    $this->Image($this->logoFile, 10, 5, 18, 18);
                }
                $this->SetTextColor(255, 255, 255);
                $this->SetXY(32, 5);
                $this->SetFont('Helvetica', 'B', 14);
                $this->Cell(220, 7, iconv('UTF-8', 'Windows-1252//TRANSLIT', $this->brand) ?: '', 0, 1);
                $this->SetX(32);
                $this->SetFont('Helvetica', 'B', 10);
                $this->Cell(220, 6, iconv('UTF-8', 'Windows-1252//TRANSLIT', $this->heading) ?: '', 0, 1);
                $this->SetX(32);
                $this->SetFont('Helvetica', '', 8);
                $meta = $this->periodLabel.' · Generado '.date('d/m/Y H:i');
                $this->Cell(250, 5, iconv('UTF-8', 'Windows-1252//TRANSLIT', $meta) ?: '', 0, 1);
                $this->SetY(35);
            }

            public function Footer(): void
            {
                $this->SetY(-12);
                $this->SetDrawColor(210, 219, 231);
                $this->Line(10, $this->GetY(), 287, $this->GetY());
                $this->SetY(-10);
                $this->SetTextColor(96, 111, 132);
                $this->SetFont('Helvetica', '', 7);
                $brand = iconv('UTF-8', 'Windows-1252//TRANSLIT', $this->brand) ?: '';
                $this->Cell(220, 6, $brand.' · Reporte del sistema', 0, 0, 'L');
                $this->Cell(57, 6, 'Página '.$this->PageNo().'/{nb}', 0, 0, 'R');
            }
        };
        $pdf->brand = $brand;
        $pdf->heading = $title;
        $pdf->periodLabel = $period;
        $pdf->logoFile = $logo;
        $pdf->SetTitle($this->text($brand.' - '.$title));
        $pdf->SetAuthor($this->text($brand));
        $pdf->SetMargins(10, 36, 10);
        $pdf->SetAutoPageBreak(true, 16);
        $pdf->AliasNbPages();
        $pdf->AddPage();

        if ($caption !== '') {
            $pdf->SetTextColor(70, 88, 112);
            $pdf->SetFont('Helvetica', '', 8.5);
            $pdf->MultiCell(0, 5, $this->text($caption));
            $pdf->Ln(2);
        }
        if ($distribution !== []) {
            $pdf->SetFont('Helvetica', 'B', 10);
            $pdf->SetTextColor(26, 42, 68);
            $pdf->Cell(0, 7, $this->text('Resumen del reporte'), 0, 1);
            $max = max(1, ...array_map(static fn ($value) => abs((float) $value), array_values($distribution)));
            foreach ($distribution as $label => $value) {
                $pdf->SetFont('Helvetica', '', 8);
                $pdf->SetTextColor(52, 69, 93);
                $pdf->Cell(55, 6, $this->text(mb_strimwidth((string) $label, 0, 28, '…')), 0, 0);
                $barX = $pdf->GetX();
                $pdf->SetFillColor(232, 238, 246);
                $pdf->Rect($barX, $pdf->GetY() + 1, 145, 4, 'F');
                $pdf->SetFillColor((float) $value < 0 ? 177 : 38, (float) $value < 0 ? 56 : 125, (float) $value < 0 ? 75 : 139);
                $pdf->Rect($barX, $pdf->GetY() + 1, max(1, 145 * abs((float) $value) / $max), 4, 'F');
                $pdf->SetX($barX + 149);
                $pdf->SetFont('Helvetica', 'B', 8);
                $isAmount = ReportPresentation::isMoneyField((string) $label) || (is_numeric($value) && str_contains((string) $value, '.'));
                $pdf->Cell(45, 6, $this->text(is_numeric($value) ? ($isAmount ? 'S/ '.number_format((float) $value, 2) : number_format((float) $value, 0)) : (string) $value), 0, 1, 'R');
            }
            $pdf->Ln(3);
        }

        $headers = null;
        $rowNumber = 0;
        foreach ($records as $record) {
            $record = ReportPresentation::numberedRecord((array) $record, ++$rowNumber);
            if ($headers === null) {
                $headers = array_keys($record);
                $this->tableHeading($pdf, $headers);
            }
            $widths = $this->columnWidths($headers);
            $fontSize = count($headers) > 9 ? 6.5 : (count($headers) > 6 ? 7 : 8);
            $pdf->SetFont('Helvetica', '', $fontSize);
            $pdf->SetTextColor(35, 52, 76);
            $pdf->SetFillColor($rowNumber % 2 === 0 ? 255 : 243, $rowNumber % 2 === 0 ? 255 : 247, $rowNumber % 2 === 0 ? 255 : 251);
            $wrapped = [];
            $lineCount = 1;
            foreach ($headers as $index => $key) {
                $value = $record[$key] ?? '';
                $value = is_scalar($value) || $value === null ? (string) ($value ?? '—') : json_encode($value, JSON_UNESCAPED_UNICODE);
                if (ReportPresentation::isMoneyField((string) $key) && is_numeric($value)) {
                    $value = 'S/ '.number_format((float) $value, 2, '.', ',');
                }
                $wrapped[$index] = $this->wrapText($pdf, $value, $widths[$index] - 3);
                $lineCount = max($lineCount, count($wrapped[$index]));
            }
            $rowHeight = max(7, $lineCount * 4.5 + 2);
            if ($pdf->GetY() + $rowHeight > 195) {
                $pdf->AddPage();
                $this->tableHeading($pdf, $headers);
            }
            $x = $pdf->GetX();
            $y = $pdf->GetY();
            foreach ($headers as $index => $key) {
                $width = $widths[$index];
                $pdf->Rect($x, $y, $width, $rowHeight, 'DF');
                $pdf->SetXY($x + 1.5, $y + 1);
                foreach ($wrapped[$index] as $line => $text) {
                    $pdf->SetXY($x + 1.5, $y + 1 + ($line * 4.5));
                    $pdf->Cell($width - 3, 4.5, $this->text($text), 0, 0, ReportPresentation::isMoneyField((string) $key) ? 'R' : 'L');
                }
                $x += $width;
            }
            $pdf->SetXY(10, $y + $rowHeight);
        }
        if ($headers === null) {
            $pdf->SetFillColor(243, 247, 251);
            $pdf->SetTextColor(96, 111, 132);
            $pdf->SetFont('Helvetica', 'I', 9);
            $pdf->Cell(0, 14, $this->text('No hay registros para el periodo seleccionado.'), 0, 1, 'C', true);
        }

        return $pdf->Output('S');
    }

    private function tableHeading(\FPDF $pdf, array $keys): void
    {
        $widths = $this->columnWidths($keys);
        $pdf->SetFillColor(52, 86, 187);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetDrawColor(52, 86, 187);
        $pdf->SetFont('Helvetica', 'B', count($keys) > 9 ? 6.5 : 7.5);
        foreach ($keys as $index => $key) {
            $pdf->Cell($widths[$index], 8, $this->text($this->fitText($pdf, ReportPresentation::fieldLabel((string) $key), $widths[$index] - 2)), 0, 0, 'L', true);
        }
        $pdf->Ln();
        $pdf->SetDrawColor(210, 219, 231);
    }

    private function columnWidths(array $keys): array
    {
        $weights = [];
        foreach ($keys as $key) {
            $field = mb_strtolower((string) $key);
            $weights[] = ReportPresentation::isMoneyField($field) ? 1.05 : (preg_match('/(nombre|producto|descripcion|concepto|referencia|observacion|cliente|proveedor|responsable)/u', $field) ? 2.2 : (preg_match('/(fecha|registro|apertura|cierre)/u', $field) ? 1.35 : 0.9));
        }
        $available = 277;
        $sum = array_sum($weights) ?: 1;
        return array_map(static fn ($weight) => $available * $weight / $sum, $weights);
    }

    private function wrapText(\FPDF $pdf, string $text, float $width): array
    {
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);
        if ($text === '') return ['—'];
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', $text) ?: [] as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;
            if ($line !== '' && $pdf->GetStringWidth($this->text($candidate)) > $width) {
                $lines[] = $line;
                $line = $word;
                continue;
            }
            $line = $candidate;
        }
        if ($line !== '') $lines[] = $line;

        // Wrap unusually long unbroken codes too, rather than clipping the cell.
        $result = [];
        foreach ($lines as $item) {
            while ($pdf->GetStringWidth($this->text($item)) > $width && mb_strlen($item) > 1) {
                $chunk = '';
                while ($item !== '' && $pdf->GetStringWidth($this->text($chunk.mb_substr($item, 0, 1))) <= $width) {
                    $chunk .= mb_substr($item, 0, 1);
                    $item = mb_substr($item, 1);
                }
                $result[] = $chunk;
            }
            if ($item !== '') $result[] = $item;
        }
        return $result ?: ['—'];
    }

    private function fitText(\FPDF $pdf, string $text, float $width): string
    {
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);
        if ($pdf->GetStringWidth($this->text($text)) <= $width) return $text;
        while ($text !== '' && $pdf->GetStringWidth($this->text($text.'…')) > $width) {
            $text = mb_substr($text, 0, -1, 'UTF-8');
        }
        return rtrim($text).'…';
    }

    private function text(string $text): string
    {
        return iconv('UTF-8', 'Windows-1252//TRANSLIT', $text) ?: '';
    }
}
