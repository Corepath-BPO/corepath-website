<?php

namespace App\Support;

use App\Models\PerformanceEvaluation;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * An appraisal as an .xlsx workbook laid out like COS's review form: the
 * Performance Evaluation on the left (columns A-F), the Development
 * Assessment beside it (H-J), then the KPI quarters, the totals and the year.
 *
 * Every figure comes from AppraisalForm, the same as the PDF. Percentages
 * are written as fractions with a percent format, so HR can work with them
 * in Excel as numbers rather than as text.
 */
class AppraisalSpreadsheet
{
    private const NAVY = '0B2545';

    private const PALE = 'EEF2F7';

    private Worksheet $sheet;

    private int $row = 1;

    /**
     * @param  array<string, mixed>  $form
     */
    private function __construct(private array $form)
    {
        $spreadsheet = new Spreadsheet;

        // Every string is stored as text, never as a formula. Remarks and
        // evidence are typed by employees, and the default binder would turn
        // "=HYPERLINK(...)" in one into a live formula in HR's copy. Numbers,
        // nulls and booleans keep their types, so percentages stay numeric.
        $spreadsheet->setValueBinder(
            (new StringValueBinder)
                ->setNumericConversion(false)
                ->setNullConversion(false)
                ->setBooleanConversion(false)
                ->setFormulaConversion(true),
        );

        $this->sheet = $spreadsheet->getActiveSheet();
    }

    public static function download(PerformanceEvaluation $evaluation): StreamedResponse
    {
        $builder = new self(AppraisalForm::for($evaluation));
        $builder->build();

        // The workbook holds no formulas, so nothing should be calculated.
        $writer = (new Xlsx($builder->sheet->getParent()))->setPreCalculateFormulas(false);

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            AppraisalForm::fileName($evaluation).'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /**
     * The workbook, for tests that read cells back.
     *
     * @param  array<string, mixed>  $form
     */
    public static function workbook(array $form): Spreadsheet
    {
        $builder = new self($form);
        $builder->build();

        return $builder->sheet->getParent();
    }

    private function build(): void
    {
        $sheet = $this->sheet;
        $sheet->setTitle('Appraisal');
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        foreach (['A' => 22, 'B' => 42, 'C' => 34, 'D' => 8, 'E' => 34, 'F' => 8, 'G' => 3, 'H' => 22, 'I' => 26, 'J' => 26] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $this->header();
        $this->competencies();
        $this->kpi();
        $this->totals();
        $this->development();
        $this->year();
        $this->remarks();
    }

    private function header(): void
    {
        $form = $this->form;

        $this->sheet->setCellValue('A1', 'PERFORMANCE EVALUATION');
        $this->sheet->setCellValue('H1', 'DEVELOPMENT ASSESSMENT');
        $this->band('A1:F1');
        $this->band('H1:J1');

        $this->sheet->fromArray([
            ['Employee', $form['employee']['name'], 'Position', $form['employee']['position'] ?? '—'],
            ['Period', $form['half_label'].' · '.$form['period_label'], 'Status', $form['is_draft'] ? 'DRAFT — not yet released' : $form['status_label']],
            ['Evaluated by', $form['evaluated_by'] ?? '—', 'Released', $form['released_at'] ?? '—'],
        ], null, 'A2');

        foreach ([2, 3, 4] as $line) {
            $this->sheet->getStyle("A{$line}")->getFont()->setBold(true);
            $this->sheet->getStyle("C{$line}")->getFont()->setBold(true);
        }

        $this->row = 6;
    }

    private function competencies(): void
    {
        $this->title('PROFESSIONAL LEVEL & TRAINING NEEDS', 'H', 'J', $this->row);
        $this->title('CORE COMPETENCIES — '.$this->weight($this->form['competency']['weight']), 'A', 'F');

        $this->sheet->setCellValue("H{$this->row}", 'Demonstrated professional maturity, competency gaps and development needs. Not counted toward the score.');
        $this->sheet->mergeCells("H{$this->row}:J{$this->row}");
        $this->sheet->getStyle("H{$this->row}")->getAlignment()->setWrapText(true);
        $this->sheet->getStyle("H{$this->row}")->getFont()->setItalic(true)->getColor()->setRGB('4B5563');
        $this->note('Essential professional behaviors expected of every CorePath employee. Only the supervisor\'s assessment counts toward the score.', 'A', 'F');

        foreach ($this->form['groups'] as $group) {
            $this->section($group['name']);
            $this->tableHead(['Competency', 'Description', 'Self-Assessment', 'Rate', 'Supervisor\'s Assessment', 'Score'], 'A');
            $this->tableHead(['Competency', 'Self-Assessment', 'Supervisor\'s Assessment'], 'H');
            $this->row++;

            foreach ($group['competencies'] as $competency) {
                $line = $this->row;

                $this->sheet->fromArray([
                    $competency['name'],
                    implode("\n", $competency['indicators']),
                    $this->assessment($competency['self_markers'], $competency['self_remarks']),
                    $competency['self_rating'],
                    $this->assessment($competency['markers'], $competency['remarks'], $competency['rating']),
                    $competency['score'],
                ], null, "A{$line}");

                $this->sheet->fromArray([
                    $competency['name'],
                    $this->level($competency['development_self_level'], $competency['development_self_rating']),
                    $this->level($competency['development_level'], $competency['development_rating']),
                ], null, "H{$line}");

                $this->sheet->getStyle("A{$line}:F{$line}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
                $this->sheet->getStyle("H{$line}:J{$line}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
                $this->sheet->getStyle("A{$line}")->getFont()->setBold(true);
                $this->sheet->getStyle("H{$line}")->getFont()->setBold(true);
                $this->sheet->getStyle("D{$line}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $this->sheet->getStyle("F{$line}")->getNumberFormat()->setFormatCode('0.00');
                $this->grid("A{$line}:F{$line}");
                $this->grid("H{$line}:J{$line}");

                $this->row++;
            }
        }

        $this->row++;
    }

    private function kpi(): void
    {
        $kpi = $this->form['kpi'];

        $this->title('PERFORMANCE KPI — '.$this->weight($kpi['weight']), 'A', 'F');

        foreach ($kpi['quarters'] as $quarter) {
            $this->tableHead([$quarter['label'], 'Description', 'Rate'], 'A');
            $this->row++;

            foreach ($quarter['months'] as $month) {
                $this->sheet->fromArray([$month['month'], $month['band'] ?? '—', $this->fraction($month['percent'])], null, "A{$this->row}");
                $this->sheet->getStyle("C{$this->row}")->getNumberFormat()->setFormatCode('0.00%');
                $this->grid("A{$this->row}:C{$this->row}");
                $this->row++;
            }
        }

        $this->sheet->fromArray([
            strtoupper($this->form['half_label']).' PERFORMANCE RATING', null, $this->fraction($kpi['percent']), $kpi['band'] ?? '—',
        ], null, "A{$this->row}");
        $this->sheet->getStyle("C{$this->row}")->getNumberFormat()->setFormatCode('0.00%');
        $this->sheet->getStyle("A{$this->row}:D{$this->row}")->getFont()->setBold(true);
        $this->row += 2;
    }

    private function totals(): void
    {
        $form = $this->form;

        $this->title('RESULT', 'A', 'F');
        $this->tableHead(['', 'Score', 'Rating', 'Weight', 'Points'], 'A');
        $this->row++;

        $rows = [
            ['Total Performance Score (KPI)', $form['kpi']['percent'], $form['kpi']['weight'], $form['kpi']['contribution']],
            ['Total Competency Score (supervisor)', $form['competency']['percent'], $form['competency']['weight'], $form['competency']['contribution']],
            ['Self-assessment (for reference, not counted)', $form['competency']['self_percent'], null, null],
        ];

        foreach ($rows as [$label, $percent, $weight, $points]) {
            $this->sheet->fromArray([$label, null, $this->fraction($percent), $this->fraction($weight), $this->fraction($points)], null, "A{$this->row}");
            $this->sheet->mergeCells("A{$this->row}:B{$this->row}");
            $this->sheet->getStyle("C{$this->row}:E{$this->row}")->getNumberFormat()->setFormatCode('0.00%');
            $this->grid("A{$this->row}:E{$this->row}");
            $this->row++;
        }

        $this->sheet->fromArray([
            strtoupper($form['half_label']).' OVERALL RATING', null, $this->fraction($form['overall']['percent']), $form['overall']['band'] ?? '—',
        ], null, "A{$this->row}");
        $this->sheet->mergeCells("A{$this->row}:B{$this->row}");
        $this->sheet->getStyle("C{$this->row}")->getNumberFormat()->setFormatCode('0.00%');
        $this->sheet->getStyle("A{$this->row}:D{$this->row}")->getFont()->setBold(true)->setSize(12);
        $this->row++;

        $this->note((string) $form['overall']['description'], 'A', 'F');
        $this->row++;
    }

    private function development(): void
    {
        $development = $this->form['development'];

        $this->title('PROFESSIONAL LEVEL', 'A', 'F');
        $this->tableHead(['', 'Average', 'Level'], 'A');
        $this->row++;

        foreach ([
            ['Self-Assessment', $development['self_average'], $development['self_level']],
            ['Supervisor\'s Assessment', $development['supervisor_average'] ?? null, $development['supervisor_level'] ?? null],
        ] as [$label, $average, $level]) {
            $this->sheet->fromArray([$label, $average, $level ?? '—'], null, "A{$this->row}");
            $this->sheet->getStyle("B{$this->row}")->getNumberFormat()->setFormatCode('0.00');
            $this->sheet->getStyle("C{$this->row}")->getFont()->setBold(true);
            $this->grid("A{$this->row}:C{$this->row}");
            $this->row++;
        }

        $this->row++;
    }

    private function year(): void
    {
        $year = $this->form['year'];

        $this->title($year['year'].' OVERALL PERFORMANCE RATING', 'A', 'F');
        $this->tableHead(['', 'Rating', 'Description'], 'A');
        $this->row++;

        foreach ($year['halves'] as $half) {
            $this->sheet->fromArray([$half['label'], $this->fraction($half['overall_percent']), $half['band'] ?? '—'], null, "A{$this->row}");
            $this->sheet->getStyle("B{$this->row}")->getNumberFormat()->setFormatCode('0.00%');
            $this->grid("A{$this->row}:C{$this->row}");
            $this->row++;
        }

        $this->sheet->fromArray([
            'OVERALL PERFORMANCE RATING'.($year['complete'] ? '' : ' (one half so far)'),
            $this->fraction($year['annual_percent']),
            $year['annual_band'] ?? '—',
        ], null, "A{$this->row}");
        $this->sheet->getStyle("B{$this->row}")->getNumberFormat()->setFormatCode('0.00%');
        $this->sheet->getStyle("A{$this->row}:C{$this->row}")->getFont()->setBold(true);
        $this->grid("A{$this->row}:C{$this->row}");
        $this->row++;

        if ($year['annual_description']) {
            $this->note($year['annual_description'], 'A', 'F');
        }

        $this->row++;
    }

    private function remarks(): void
    {
        $form = $this->form;

        foreach ([
            'Supervisor\'s remarks' => $form['overall_remarks'],
            'Employee\'s remarks' => $form['self_remarks'],
            'Recommendation' => $form['recommendation'],
            'Training needs' => $form['training_needs'],
            'Development notes' => $form['development_notes'],
        ] as $label => $text) {
            $this->sheet->setCellValue("A{$this->row}", $label);
            $this->sheet->setCellValue("B{$this->row}", $text ?: '—');
            $this->sheet->mergeCells("B{$this->row}:F{$this->row}");
            $this->sheet->getStyle("A{$this->row}")->getFont()->setBold(true);
            $this->sheet->getStyle("B{$this->row}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
            $this->sheet->getStyle("A{$this->row}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
            $this->grid("A{$this->row}:F{$this->row}");
            $this->row++;
        }
    }

    /**
     * A navy heading bar across the given columns, returning its row.
     */
    private function title(string $text, string $from, string $to, ?int $row = null): int
    {
        $line = $row ?? $this->row;

        $this->sheet->setCellValue("{$from}{$line}", $text);
        $this->band("{$from}{$line}:{$to}{$line}");

        if ($row === null) {
            $this->row++;
        }

        return $line;
    }

    private function note(string $text, string $from, string $to): void
    {
        $this->sheet->setCellValue("{$from}{$this->row}", $text);
        $this->sheet->mergeCells("{$from}{$this->row}:{$to}{$this->row}");
        $this->sheet->getStyle("{$from}{$this->row}")->getAlignment()->setWrapText(true);
        $this->sheet->getStyle("{$from}{$this->row}")->getFont()->setItalic(true)->getColor()->setRGB('4B5563');
        $this->sheet->getRowDimension($this->row)->setRowHeight(28);
        $this->row++;
    }

    private function section(string $name): void
    {
        foreach (['A' => 'F', 'H' => 'J'] as $from => $to) {
            $this->sheet->setCellValue("{$from}{$this->row}", strtoupper($name));
            $this->sheet->mergeCells("{$from}{$this->row}:{$to}{$this->row}");
            $this->sheet->getStyle("{$from}{$this->row}")->getFont()->setBold(true)->getColor()->setRGB(self::NAVY);
        }

        $this->row++;
    }

    /**
     * @param  list<string>  $labels
     */
    private function tableHead(array $labels, string $from, ?int $row = null): void
    {
        $line = $row ?? $this->row;
        $to = chr(ord($from) + count($labels) - 1);

        $this->sheet->fromArray($labels, null, "{$from}{$line}");
        $style = $this->sheet->getStyle("{$from}{$line}:{$to}{$line}");
        $style->getFont()->setBold(true)->getColor()->setRGB(self::NAVY);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::PALE);
        $this->grid("{$from}{$line}:{$to}{$line}");
    }

    private function band(string $range): void
    {
        $this->sheet->mergeCells($range);
        $style = $this->sheet->getStyle($range);
        $style->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('FFFFFF');
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::NAVY);
    }

    private function grid(string $range): void
    {
        $this->sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
    }

    /**
     * A rating's cell: the level's markers, then the evidence written for it.
     *
     * @param  list<string>  $markers
     */
    private function assessment(array $markers, ?string $remarks, ?int $rating = null): string
    {
        $lines = [];

        if ($rating !== null) {
            $lines[] = $rating.' of 5';
        }

        if ($markers !== []) {
            $lines[] = implode(', ', $markers);
        }

        if ($remarks) {
            $lines[] = 'Evidence: '.$remarks;
        }

        return $lines === [] ? '—' : implode("\n", $lines);
    }

    private function level(?string $name, ?int $rating): string
    {
        if ($rating === null) {
            return '—';
        }

        return ($name ?? 'Level '.$rating).' ('.$rating.')';
    }

    private function fraction(?float $percent): ?float
    {
        return $percent === null ? null : round($percent / 100, 4);
    }

    private function weight(float $weight): string
    {
        return rtrim(rtrim(number_format($weight, 2), '0'), '.').'%';
    }
}
