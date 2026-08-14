<?php
declare(strict_types=1);

namespace App\Service;

use RuntimeException;
use ZipArchive;

// phpcs:disable Generic.Files.LineLength.TooLong -- Office Open XML payloads are intentionally kept readable in one fragment.
/** Creates a self-contained Excel workbook for a project planning version. */
class ProjectExcelExporter
{
    /**
     * @param object $projectVersion
     * @param array<int, array{activity: object, level: int, month_totals: array<string, float>, total: float}> $activityRows
     * @param array<int, array{key: string, label: string}> $months
     * @param array<string, float> $totalLoadByMonth
     * @param array<string, float> $remainingByMonth
     * @param array<string, float> $possibleByMonth
     */
    public function export(
        object $projectVersion,
        array $activityRows,
        array $months,
        array $totalLoadByMonth,
        array $remainingByMonth,
        array $possibleByMonth,
    ): string {
        $filename = tempnam(sys_get_temp_dir(), 'orbit-xlsx-');
        if ($filename === false) {
            throw new RuntimeException('Unable to create the Excel export file.');
        }

        try {
            $archive = new ZipArchive();
            if ($archive->open($filename, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to create the Excel export archive.');
            }
            $archive->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $archive->addFromString('_rels/.rels', $this->rootRelationshipsXml());
            $archive->addFromString('xl/workbook.xml', $this->workbookXml());
            $archive->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationshipsXml());
            $archive->addFromString('xl/styles.xml', $this->stylesXml());
            $archive->addFromString('xl/worksheets/sheet1.xml', $this->informationSheetXml($projectVersion));
            $archive->addFromString(
                'xl/worksheets/sheet2.xml',
                $this->planningSheetXml($activityRows, $months, $totalLoadByMonth, $remainingByMonth, $possibleByMonth),
            );
            $archive->addFromString('xl/worksheets/sheet3.xml', $this->milestonesSheetXml($projectVersion));
            $archive->close();

            $contents = file_get_contents($filename);
            if ($contents === false) {
                throw new RuntimeException('Unable to read the Excel export file.');
            }

            return $contents;
        } finally {
            if (is_file($filename)) {
                unlink($filename);
            }
        }
    }

    /** Builds the project metadata worksheet. */
    private function informationSheetXml(object $projectVersion): string
    {
        $project = $projectVersion->project;
        $rows = [
            ['Projet', trim((string)$project->code . ' - ' . (string)$project->name)],
            ['Version', (string)$projectVersion->name],
            ['Statut de la version', (string)$projectVersion->status],
            ['Périmètre', (string)$project->organization_level],
            ['Département', (string)($project->department?->name ?? '')],
            ['Service', (string)($project->service?->name ?? '')],
            ['Équipe', (string)($project->team?->name ?? '')],
            ['Description', (string)($project->description ?? '')],
        ];

        return $this->worksheetXml($rows, [26, 70]);
    }

    /**
     * @param array<int, array{activity: object, level: int, month_totals: array<string, float>, total: float}> $activityRows
     * @param array<int, array{key: string, label: string}> $months
     * @param array<string, float> $totalLoadByMonth
     * @param array<string, float> $remainingByMonth
     * @param array<string, float> $possibleByMonth
     */
    private function planningSheetXml(
        array $activityRows,
        array $months,
        array $totalLoadByMonth,
        array $remainingByMonth,
        array $possibleByMonth,
    ): string {
        $rows = [[
            'Niveau', 'Activité', 'Rôle', 'Début', 'Fin', 'Charge totale',
            ...array_map(static fn(array $month): string => $month['label'], $months),
        ]];
        $summaryRows = [
            'Charge total' => $totalLoadByMonth,
            'Charge restant' => $remainingByMonth,
            'Charge possible' => $possibleByMonth,
        ];
        foreach ($summaryRows as $label => $monthTotals) {
            $values = [$label, '', '', '', '', ''];
            foreach ($months as $month) {
                $value = (float)($monthTotals[$month['key']] ?? 0.0);
                $values[] = abs($value) < 0.005 ? '' : $value;
            }
            $rows[] = $values;
        }
        foreach ($activityRows as $row) {
            $activity = $row['activity'];
            $values = [
                $row['level'],
                str_repeat('  ', (int)$row['level']) . (string)$activity->name,
                (string)($activity->role?->name ?? ''),
                $activity->start_date?->format('d/m/Y') ?? '',
                $activity->end_date?->format('d/m/Y') ?? '',
                abs((float)$row['total']) < 0.005 ? '' : (float)$row['total'],
            ];
            foreach ($months as $month) {
                $value = (float)($row['month_totals'][$month['key']] ?? 0.0);
                $values[] = abs($value) < 0.005 ? '' : $value;
            }
            $rows[] = $values;
        }

        return $this->worksheetXml(
            $rows,
            array_merge([10, 42, 24, 13, 13, 16], array_fill(0, count($months), 13)),
            true,
            [1 => 2, 2 => 2, 3 => 2],
        );
    }

    /** Builds the milestones worksheet. */
    private function milestonesSheetXml(object $projectVersion): string
    {
        $rows = [['Clé', 'Jalon', 'Type', 'Visibilité', 'Date fixe', 'Activité']];
        foreach ($projectVersion->milestones ?? [] as $milestone) {
            $rows[] = [
                (string)$milestone->stable_key,
                (string)$milestone->name,
                (string)$milestone->type,
                (string)$milestone->visibility,
                $milestone->fixed_date?->format('d/m/Y') ?? '',
                (string)($milestone->activity?->name ?? ''),
            ];
        }

        return $this->worksheetXml($rows, [20, 40, 18, 16, 14, 40], true);
    }

    /**
     * @param array<int, array<int, string|int|float>> $rows
     * @param array<int, int> $widths
     * @param array<int, int> $rowStyles
     */
    private function worksheetXml(array $rows, array $widths, bool $hasHeader = false, array $rowStyles = []): string
    {
        $columns = '';
        foreach ($widths as $index => $width) {
            $column = $index + 1;
            $columns .= sprintf('<col min="%d" max="%d" width="%d" customWidth="1"/>', $column, $column, $width);
        }
        $xmlRows = '';
        foreach ($rows as $rowIndex => $row) {
            $cells = '';
            foreach ($row as $columnIndex => $value) {
                $cellReference = $this->columnName($columnIndex + 1) . ($rowIndex + 1);
                $styleIndex = $rowStyles[$rowIndex] ?? ($hasHeader && $rowIndex === 0 ? 1 : 0);
                $style = $styleIndex > 0 ? ' s="' . $styleIndex . '"' : '';
                if (is_int($value) || is_float($value)) {
                    $cells .= sprintf('<c r="%s"%s><v>%s</v></c>', $cellReference, $style, $this->number($value));
                } else {
                    $cells .= sprintf('<c r="%s" t="inlineStr"%s><is><t xml:space="preserve">%s</t></is></c>', $cellReference, $style, $this->escape($value));
                }
            }
            $xmlRows .= sprintf('<row r="%d">%s</row>', $rowIndex + 1, $cells);
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<cols>' . $columns . '</cols><sheetData>' . $xmlRows . '</sheetData>'
            . ($hasHeader ? '<autoFilter ref="A1:' . $this->columnName(count($widths)) . '1"/>' : '')
            . '</worksheet>';
    }

    /** Escapes a value for a SpreadsheetML XML node. */
    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** Formats a numeric value for SpreadsheetML. */
    private function number(float|int $value): string
    {
        return rtrim(rtrim(number_format((float)$value, 2, '.', ''), '0'), '.');
    }

    /** Converts a one-based column number into its Excel name. */
    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)) . $name;
            $number = intdiv($number, 26);
        }

        return $name;
    }

    /** Builds the Office Open XML content type manifest. */
    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';
    }

    /** Builds the package-to-workbook relationship. */
    private function rootRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
    }

    /** Builds the workbook and its sheets declaration. */
    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Informations" sheetId="1" r:id="rId1"/><sheet name="Planning" sheetId="2" r:id="rId2"/><sheet name="Jalons" sheetId="3" r:id="rId3"/></sheets></workbook>';
    }

    /** Builds the workbook internal relationships. */
    private function workbookRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet3.xml"/><Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    /** Builds the minimal style definitions used by the worksheets. */
    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFB7E5F4"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs></styleSheet>';
    }
}
// phpcs:enable Generic.Files.LineLength.TooLong
