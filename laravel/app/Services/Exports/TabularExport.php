<?php

declare(strict_types=1);

namespace App\Services\Exports;

use Illuminate\Support\Str;
use PharData;
use XMLWriter;

final class TabularExport
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public function workbook(iterable $records, string $title, string $period, string $caption, array $distribution): string
    {
        $name = storage_path('app/private/reporte-'.Str::uuid());
        if (! is_dir(dirname($name))) mkdir(dirname($name), 0750, true);
        $xml = new XMLWriter;
        $xml->openUri($name.'.xml');
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNS(null, 'worksheet', self::NS);
        $xml->writeAttribute('xmlns:r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $headerRow = $distribution === [] ? 6 : 8 + count($distribution);
        $xml->writeRaw('<sheetViews><sheetView showGridLines="0" workbookViewId="0"><pane ySplit="'.$headerRow.'" topLeftCell="A'.($headerRow + 1).'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>');
        $xml->writeRaw('<sheetFormatPr defaultRowHeight="20"/>');
        $xml->writeRaw('<cols><col min="1" max="1" width="8" customWidth="1"/><col min="2" max="2" width="34" customWidth="1"/><col min="3" max="3" width="22" customWidth="1"/><col min="4" max="20" width="19" customWidth="1"/></cols>');
        $xml->startElement('sheetData');

        $this->row($xml, 1, ['', config('business.name', 'Studio & Progetto')], [0, 1]);
        $this->row($xml, 2, ['', $title], [0, 2]);
        $this->row($xml, 3, ['', 'Periodo: '.$period.'    ·    Generado: '.now()->format('d/m/Y H:i')], [0, 3]);
        $this->row($xml, 4, [$caption], [3]);
        $this->row($xml, 5, []);

        $distributionStart = 6;
        if ($distribution !== []) {
            $this->row($xml, $distributionStart, ['Resumen del reporte', 'Valor'], [1, 4]);
            $line = $distributionStart + 1;
            foreach ($distribution as $label => $value) {
                $summaryStyle = is_numeric($value) && str_contains((string) $value, '.') ? 9 : 11;
                $this->row($xml, $line++, [(string) $label, $value], [5, $summaryStyle], ['grupo', 'distribucion']);
            }
            $this->row($xml, $line++, []);
            $headerRow = $line;
        } else {
            $headerRow = 6;
        }

        $recordGenerator = (function () use ($records) {
            $number = 0;
            foreach ($records as $record) yield ReportPresentation::numberedRecord((array) $record, ++$number);
        })();
        $recordGenerator->rewind();
        $hasRecords = $recordGenerator->valid();
        $keys = $hasRecords ? array_keys($recordGenerator->current()) : [];
        if ($keys === []) $keys = ['mensaje'];
        $this->row($xml, $headerRow, array_map(static fn ($key) => ReportPresentation::fieldLabel((string) $key), $keys), array_fill(0, count($keys), 4));
        $dataStart = $headerRow + 1;
        $lastRow = $headerRow;
        $alternate = false;
        if ($hasRecords) {
            foreach ($recordGenerator as $record) {
                $values = [];
                $styles = [];
                $columns = [];
                foreach ($keys as $index => $key) {
                    $value = $record[$key] ?? '';
                    $values[] = $value;
                    $columns[] = (string) $key;
                    $styles[] = ReportPresentation::isMoneyField((string) $key) ? ($alternate ? 8 : 7) : ($alternate ? 6 : 5);
                }
                $lastRow++;
                $this->row($xml, $lastRow, $values, $styles, $columns);
                $alternate = ! $alternate;
            }
        } else {
            $this->row($xml, $dataStart, ['Sin registros para esta consulta.'], [10]);
            $lastRow = $dataStart;
        }
        $xml->endElement();

        $lastColumn = $this->columnName(count($keys));
        $xml->writeRaw('<autoFilter ref="A'.$headerRow.':'.$lastColumn.$lastRow.'"/>');
        $xml->writeRaw('<mergeCells count="3"><mergeCell ref="B1:H1"/><mergeCell ref="B2:H2"/><mergeCell ref="B3:H3"/></mergeCells>');
        if ($distribution !== []) {
            $end = $distributionStart + count($distribution);
            $xml->writeRaw('<conditionalFormatting sqref="B'.($distributionStart + 1).':B'.$end.'"><cfRule type="dataBar" priority="1"><dataBar><cfvo type="num" val="0"/><cfvo type="max"/><color rgb="FF267D8B"/></dataBar></cfRule></conditionalFormatting>');
        }
        $xml->writeRaw('<pageMargins left="0.3" right="0.3" top="0.5" bottom="0.5" header="0.2" footer="0.2"/><pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/><drawing r:id="rId1"/>');
        $xml->endElement();
        $xml->endDocument();
        $xml->flush();

        $zip = new PharData($name.'.zip');
        $zip['[Content_Types].xml'] = '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/></Types>';
        $zip['_rels/.rels'] = '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
        $zip['xl/workbook.xml'] = '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Reporte" sheetId="1" r:id="rId1"/></sheets></workbook>';
        $zip['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
        $zip['xl/styles.xml'] = $this->styles();
        $zip->addFile($name.'.xml', 'xl/worksheets/sheet1.xml');
        $logo = ReportPresentation::logo();
        if (is_file($logo)) {
            $zip->addFile($logo, 'xl/media/logo.png');
            $zip['xl/worksheets/_rels/sheet1.xml.rels'] = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/></Relationships>';
            $zip['xl/drawings/_rels/drawing1.xml.rels'] = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/logo.png"/></Relationships>';
            $zip['xl/drawings/drawing1.xml'] = '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><xdr:oneCellAnchor><xdr:from><xdr:col>0</xdr:col><xdr:colOff>60000</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>10000</xdr:rowOff></xdr:from><xdr:ext cx="480000" cy="480000"/><xdr:pic><xdr:nvPicPr><xdr:cNvPr id="1" name="Logo"/><xdr:cNvPicPr/></xdr:nvPicPr><xdr:blipFill><a:blip r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor></xdr:wsDr>';
        } else {
            $zip['xl/worksheets/_rels/sheet1.xml.rels'] = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/></Relationships>';
            $zip['xl/drawings/drawing1.xml'] = '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing"/>';
        }
        unset($zip);
        unlink($name.'.xml');
        rename($name.'.zip', $name.'.xlsx');

        return $name.'.xlsx';
    }

    private function row(XMLWriter $xml, int $number, array $values, array $styles = [], array $columns = []): void
    {
        $xml->startElement('row');
        $xml->writeAttribute('r', (string) $number);
        foreach ($values as $index => $value) {
            $xml->startElement('c');
            $xml->writeAttribute('r', $this->columnName($index + 1).$number);
            if (isset($styles[$index])) $xml->writeAttribute('s', (string) $styles[$index]);
            $field = $columns[$index] ?? '';
            if (is_numeric($value) && (ReportPresentation::isMoneyField($field) || in_array($field, ['stock', 'minimo', 'cantidad', 'antes', 'despues', 'operaciones', 'unidades_netas', 'sellos', 'compras', 'defectuoso', 'distribucion'], true))) {
                $xml->writeElement('v', (string) $value);
            } else {
                $xml->writeAttribute('t', 'inlineStr');
                $xml->startElement('is');
                $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $value) ?? '';
                $xml->writeElement('t', $text);
                $xml->endElement();
            }
            $xml->endElement();
        }
        $xml->endElement();
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)).$name;
            $number = intdiv($number, 26);
        }
        return $name;
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="'.self::NS.'"><numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;S/&quot; #,##0.00;[Red]-&quot;S/&quot; #,##0.00"/></numFmts><fonts count="4"><font><sz val="10"/><color rgb="FF263750"/><name val="Aptos"/></font><font><b/><sz val="14"/><color rgb="FF1A2A44"/><name val="Aptos Display"/></font><font><b/><sz val="20"/><color rgb="FF1A2A44"/><name val="Aptos Display"/></font><font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Aptos"/></font></fonts><fills count="6"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE9EFF7"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF7F9FC"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FF1A2A44"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FF3456BB"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFD9E2EF"/></left><right style="thin"><color rgb="FFD9E2EF"/></right><top style="thin"><color rgb="FFD9E2EF"/></top><bottom style="thin"><color rgb="FFD9E2EF"/></bottom><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="12"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0"/><xf numFmtId="0" fontId="2" fillId="0" borderId="0"/><xf numFmtId="0" fontId="0" fillId="2" borderId="0"/><xf numFmtId="0" fontId="3" fillId="5" borderId="1" applyFont="1" applyFill="1" applyBorder="1"/><xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1"/><xf numFmtId="0" fontId="0" fillId="3" borderId="1" applyFill="1" applyBorder="1"/><xf numFmtId="164" fontId="0" fillId="0" borderId="1" applyNumberFormat="1" applyBorder="1"/><xf numFmtId="164" fontId="0" fillId="3" borderId="1" applyNumberFormat="1" applyFill="1" applyBorder="1"/><xf numFmtId="164" fontId="0" fillId="2" borderId="1" applyNumberFormat="1" applyFill="1" applyBorder="1"/><xf numFmtId="0" fontId="0" fillId="2" borderId="1" applyFill="1" applyBorder="1"/><xf numFmtId="0" fontId="0" fillId="2" borderId="1" applyFill="1" applyBorder="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }
}
