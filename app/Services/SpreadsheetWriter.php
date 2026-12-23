<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * Arma planillas .xlsx de una hoja sin librerías externas (la contraparte de SpreadsheetReader).
 * La primera fila queda en negrita, fija al bajar y con filtros.
 */
class SpreadsheetWriter
{
    /** Formatos de columna: el valor es el número de estilo en styles.xml. */
    public const NUMBER = 0;

    public const MONEY = 2;

    public const TEXT = 3;

    private const HEADER_STYLE = 1;

    private const MAIN_NAMESPACE = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const RELATIONSHIPS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /**
     * @param  list<array{label: string, width: int, format: int}>  $columns
     * @param  iterable<list<string|int|float|null>>  $rows  en el mismo orden que las columnas
     * @return string ruta del archivo temporal (lo borra quien lo usa)
     */
    public function write(string $sheetName, array $columns, iterable $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;

        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo de Excel.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->relationships('officeDocument', 'xl/workbook.xml'));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->relationships('worksheet', 'worksheets/sheet1.xml', 'styles', 'styles.xml'));
        $zip->addFromString('xl/styles.xml', $this->styles());

        [$sheet, $range] = $this->sheet($columns, $rows);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->addFromString('xl/workbook.xml', $this->workbook($sheetName, $range));

        if (! $zip->close()) {
            throw new RuntimeException('No se pudo guardar el archivo de Excel.');
        }

        return $path;
    }

    /**
     * @return array{0: string, 1: string} XML de la hoja y rango con datos ("$A$1:$P$74")
     */
    private function sheet(array $columns, iterable $rows): array
    {
        $widths = '';
        foreach ($columns as $index => $column) {
            $number = $index + 1;
            $widths .= "<col min=\"{$number}\" max=\"{$number}\" width=\"{$column['width']}\" customWidth=\"1\"/>";
        }

        $line = 1;
        $data = $this->row($line, array_column($columns, 'label'), array_fill(0, count($columns), self::HEADER_STYLE));

        $formats = array_column($columns, 'format');
        foreach ($rows as $row) {
            $data .= $this->row(++$line, $row, $formats);
        }

        $lastColumn = $this->columnLetters(count($columns) - 1);

        $xml = $this->xml('<worksheet xmlns="'.self::MAIN_NAMESPACE.'">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            ."<cols>{$widths}</cols><sheetData>{$data}</sheetData><autoFilter ref=\"A1:{$lastColumn}{$line}\"/></worksheet>");

        return [$xml, "\$A\$1:\${$lastColumn}\${$line}"];
    }

    /**
     * Los textos van como texto aunque parezcan números: así un código de barras no termina en 7,79E+12.
     *
     * @param  list<string|int|float|null>  $values
     * @param  list<int>  $styles
     */
    private function row(int $line, array $values, array $styles): string
    {
        $cells = '';

        foreach ($values as $index => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $reference = $this->columnLetters($index).$line;

            $cells .= is_string($value)
                ? "<c r=\"{$reference}\" s=\"{$styles[$index]}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$this->escape($value)}</t></is></c>"
                : "<c r=\"{$reference}\" s=\"{$styles[$index]}\"><v>{$value}</v></c>";
        }

        return "<row r=\"{$line}\">{$cells}</row>";
    }

    /**
     * Los caracteres de control no se permiten en XML: con uno solo, Excel dice que el archivo está dañado.
     */
    private function escape(string $value): string
    {
        $value = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub($value, 'UTF-8'));

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * 0 -> "A", 25 -> "Z", 26 -> "AA"
     */
    private function columnLetters(int $index): string
    {
        $letters = '';

        for ($number = $index + 1; $number > 0; $number = intdiv($number - 1, 26)) {
            $letters = chr(65 + ($number - 1) % 26).$letters;
        }

        return $letters;
    }

    /**
     * El orden de <cellXfs> es el que usan las constantes: número, encabezado, plata y texto.
     * El primero es el de las celdas vacías: si fuera texto, Excel no calcularía las fórmulas que se agreguen.
     */
    private function styles(): string
    {
        return $this->xml('<styleSheet xmlns="'.self::MAIN_NAMESPACE.'">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEFE6DA"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
    }

    private function workbook(string $sheetName, string $range): string
    {
        $name = $this->escape($sheetName);

        return $this->xml('<workbook xmlns="'.self::MAIN_NAMESPACE.'" xmlns:r="'.self::RELATIONSHIPS.'">'
            ."<sheets><sheet name=\"{$name}\" sheetId=\"1\" r:id=\"rId1\"/></sheets>"
            // Excel guarda el rango de los filtros también acá, con este nombre reservado.
            ."<definedNames><definedName name=\"_xlnm._FilterDatabase\" localSheetId=\"0\" hidden=\"1\">'{$name}'!{$range}</definedName></definedNames>"
            .'</workbook>');
    }

    private function contentTypes(): string
    {
        $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml';

        return $this->xml('<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            ."<Override PartName=\"/xl/workbook.xml\" ContentType=\"{$type}.sheet.main+xml\"/>"
            ."<Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"{$type}.worksheet+xml\"/>"
            ."<Override PartName=\"/xl/styles.xml\" ContentType=\"{$type}.styles+xml\"/>"
            .'</Types>');
    }

    /**
     * Recibe pares tipo, destino.
     */
    private function relationships(string ...$pairs): string
    {
        $relationships = '';

        foreach (array_chunk($pairs, 2) as $index => [$type, $target]) {
            $relationships .= '<Relationship Id="rId'.($index + 1).'" Type="'.self::RELATIONSHIPS."/{$type}\" Target=\"{$target}\"/>";
        }

        return $this->xml("<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">{$relationships}</Relationships>");
    }

    private function xml(string $content): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n".$content;
    }
}
