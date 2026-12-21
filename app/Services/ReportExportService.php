<?php
namespace App\Services;

use InvalidArgumentException;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

final class ReportExportService
{
    public function render(string $format, object $snapshot): array
    {
        if (isset($snapshot->snapshot_data['report']) && is_array($snapshot->snapshot_data['report'])) {
            $snapshot->snapshot_data['report'] = $this->normalizeReport($snapshot->snapshot_data['report']);
        }
        $baseName = 'report-' . $snapshot->report_number;
        return match ($format) {
            'pdf' => ['content' => $this->renderPdf($snapshot), 'content_type' => 'application/pdf', 'filename' => $baseName . '.pdf'],
            'xlsx' => ['content' => $this->renderXlsx($snapshot), 'content_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'filename' => $baseName . '.xlsx'],
            'docx' => ['content' => $this->renderDocx($snapshot), 'content_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'filename' => $baseName . '.docx'],
            default => throw new InvalidArgumentException('صيغة التصدير غير مدعومة.'),
        };
    }

    private function renderPdf(object $snapshot): string
    {
        $data = $snapshot->snapshot_data;
        $report = $data['report'] ?? [];
        $records = $report['records'] ?? [];
        $attachmentList = [];
        foreach ($records as $record) {
            $attachment = is_array($record) ? ($record['attachment'] ?? null) : ($record->attachment ?? null);
            if (!empty($attachment) && is_array($attachment)) {
                $attachmentList[] = $attachment;
            }
        }
        $totalAttachments = count($attachmentList);

        // Pass 1: summary only to get summary page count (for "صفحة N من M" within summary).
        $summaryProbe = $this->createMpdf();
        $summaryProbe->SetHTMLFooter($this->buildSummaryFooterHtml($snapshot, null));
        $summaryProbe->WriteHTML($this->wrapDocument($this->buildStyles($this->getBrand()), $this->buildHtml($snapshot)));
        $summaryPages = max(1, (int)$summaryProbe->page);

        // Pass 2: final PDF
        $mpdf = $this->createMpdf();
        $mpdf->SetTitle('تقرير أداء موظف معتمد - ' . (string)($snapshot->report_number ?? ''));
        $mpdf->SetAuthor('منصة البصمة');
        $mpdf->SetCreator('منصة البصمة');

        $mpdf->SetHTMLFooter($this->buildSummaryFooterHtml($snapshot, $summaryPages));
        $mpdf->WriteHTML($this->wrapDocument($this->buildStyles($this->getBrand()), $this->buildHtml($snapshot)));

        $attachmentIndex = 0;
        foreach ($attachmentList as $attachment) {
            $attachmentIndex++;
            $attachment['index'] = $attachmentIndex;
            $attachment['total'] = $totalAttachments;
            $mpdf->AddPage(); // close previous page with previous footer
            $mpdf->SetHTMLFooter($this->buildAttachmentFooterHtml($snapshot, $attachmentIndex, $totalAttachments));
            $mpdf->WriteHTML($this->buildAttachmentHtml($attachment, $this->getBrand()));
        }

        return $mpdf->Output('', 'S');
    }

    private function createMpdf(): Mpdf
    {
        $brand = $this->getBrand();
        $fontDir = dirname($brand['font']['regular']);
        if (!is_file($brand['font']['regular']) || !is_file($brand['font']['bold'])) {
            throw new \RuntimeException('ملفات خط Tajawal المطلوبة لتصدير PDF غير موجودة.');
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => $brand['font']['family'],
            'fontDir' => [$fontDir],
            'fontdata' => [
                $brand['font']['family'] => [
                    'R' => basename($brand['font']['regular']),
                    'B' => basename($brand['font']['bold']),
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'tempDir' => sys_get_temp_dir(),
            'margin_top' => 14,
            'margin_bottom' => 18,
            'margin_header' => 8,
            'margin_footer' => 8,
            'margin_left' => 14,
            'margin_right' => 14,
        ]);
        $mpdf->SetDirectionality('rtl');
        return $mpdf;
    }

    private function renderXlsx(object $snapshot): string
    {
        $data = $snapshot->snapshot_data;
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('تقرير الموظف');
        $employee = $data['employee'];
        $report = $data['report'];

        // Logo
        $logoPath = $this->getLogoPath();
        if ($logoPath !== null) {
            $drawing = new Drawing();
            $drawing->setName('شعار الشركة');
            $drawing->setPath($logoPath);
            $drawing->setHeight(50);
            $drawing->setCoordinates('A1');
            $drawing->setWorksheet($sheet);
        } else {
            $sheet->setCellValue('A1', 'شعار الشركة');
        }

        // Header (row 4+)
        $row = 4;
        $sheet->setCellValue("A{$row}", 'تقرير تقييم الموظف');
        $row++;
        $sheet->setCellValue("A{$row}", 'الاسم');
        $this->setText($sheet, "B{$row}", $employee['full_name'] ?? '');
        $row++;
        foreach ([
            'البريد الإلكتروني' => $employee['email'] ?? '',
            'الهاتف' => $employee['phone'] ?? '',
            'المدير المباشر' => $employee['manager_name'] ?? '',
            'تاريخ الالتحاق' => $employee['hire_date'] ?? '',
            'الحالة' => $employee['status'] ?? '',
        ] as $label => $value) {
            $sheet->setCellValue("A{$row}", $label);
            $this->setText($sheet, "B{$row}", $value);
            $row++;
        }
        $sheet->setCellValue("A{$row}", 'الرقم الوظيفي');
        $this->setText($sheet, "B{$row}", $employee['emp_code'] ?? '');
        $row++;
        $sheet->setCellValue("A{$row}", 'القسم');
        $this->setText($sheet, "B{$row}", $employee['department_name'] ?? '');
        $row++;
        $sheet->setCellValue("A{$row}", 'الفرع');
        $this->setText($sheet, "B{$row}", $employee['branch_name'] ?? '');
        $row++;
        $sheet->setCellValue("A{$row}", 'رقم التقرير');
        $this->setText($sheet, "B{$row}", $snapshot->report_number);
        $row++;
        $sheet->setCellValue("A{$row}", 'تاريخ الإنشاء');
        $this->setText($sheet, "B{$row}", $snapshot->created_at);
        $row++;
        // Sections grouped by template (per type)
        $rendered = false;
        $groupsSource = (is_array($report['groups'] ?? null) && $report['groups'] !== []) ? array_values($report['groups']) : $this->groupRecords($report['records'] ?? []);
        foreach ($groupsSource as $bucket) {
            if (empty($bucket['records'])) continue;
            $rendered = true;
            $row++;
            $sheet->setCellValue("A{$row}", $bucket['title']);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $row++;
            $templateGroups = $this->resolveTemplateGroups($bucket, is_array($report['records'] ?? null) ? $report['records'] : []);
            $isProgram = in_array($bucket['key'], ['course','workshop'], true);
            foreach ($templateGroups as $tg) {
                $templateName = (string)($tg['template_name'] ?? 'نموذج غير محدد');
                $records = is_array($tg['records'] ?? null) ? $tg['records'] : [];
                $summary = is_array($tg['summary'] ?? null) ? $tg['summary'] : ['average'=>null,'grade_label'=>null,'scored_count'=>0];
                $sheet->setCellValue("A{$row}", 'استمارة التقييم: ' . $templateName);
                $sheet->getStyle("A{$row}")->getFont()->setBold(true);
                $row++;
                if ($isProgram) {
                    $headers = [$bucket['key'] === 'course' ? 'اسم الدورة' : 'اسم ورشة العمل', 'تاريخ البدء', 'تاريخ الانتهاء', 'النتيجة', 'التقدير', 'ملاحظات ورأي المقيّم'];
                } else {
                    $headers = ['تاريخ التقييم', 'النتيجة', 'التقدير', 'ملاحظات ورأي المقيّم'];
                }
                foreach ($headers as $col => $h) { $sheet->setCellValue([$col+1,$row], $h); }
                $row++;
                foreach ($records as $rec) {
                    $score = $this->getRecordScore($rec);
                    if ($isProgram) {
                        $values = [
                            ['text', $this->recordValue($rec,'program_name','—')],
                            ['text', $this->formatDate($this->recordValue($rec,'program_start_date',''))],
                            ['text', $this->formatDate($this->recordValue($rec,'program_end_date',''))],
                            ['text', ($score===null||$score==='') ? '—' : number_format((float)$score,2)],
                            ['text', $this->recordValue($rec,'grade_label','—')],
                            ['text', $this->recordValue($rec,'evaluator_notes','—')],
                        ];
                    } else {
                        $values = [
                            ['text', $this->formatDate($this->recordValue($rec,'evaluation_date',''))],
                            ['text', ($score===null||$score==='') ? '—' : number_format((float)$score,2)],
                            ['text', $this->recordValue($rec,'grade_label','—')],
                            ['text', $this->recordValue($rec,'evaluator_notes','—')],
                        ];
                    }
                    foreach ($values as $col => [$type,$value]) {
                        $coord = [$col+1,$row];
                        $sheet->setCellValueExplicit($coord, (string)$value, DataType::TYPE_STRING);
                    }
                    $row++;
                }
                $avg = $summary['average'] ?? null;
                $grade = $summary['grade_label'] ?? '—';
                $avgText = ($avg === null || $avg === '') ? '—' : number_format((float)$avg, 2);
                $scored = (int)($summary['scored_count'] ?? 0);
                $sheet->setCellValue("A{$row}", 'النتيجة النهائية: ' . $avgText . '     التقدير العام: ' . (string)$grade);
                $sheet->getStyle("A{$row}")->getFont()->setBold(true);
                $row += 2;
            }
        }
        if (!$rendered) {
            $row++; $sheet->setCellValue("A{$row}", 'لا توجد تقييمات مكتملة لهذا الموظف ضمن هذا التقرير.'); $row++;
        }

        // Signatures
        $row++;
        $this->setText($sheet, "A{$row}", 'التوقيعات');
        $row++;
        foreach (['الموظف', 'المدير المباشر', 'مدير الموارد البشرية'] as $column => $role) {
            $sheet->setCellValue([$column + 1, $row], $role);
        }
        $row++;
        foreach (['الاسم: ___________', 'التوقيع: ___________', 'التاريخ: ____/____/____'] as $line) {
            foreach (['A', 'B', 'C'] as $column) { $this->setText($sheet, "{$column}{$row}", $line); }
            $row++;
        }

        foreach (range('A', 'E') as $column) { $sheet->getColumnDimension($column)->setAutoSize(true); }

        // Attachments as separate sheets
        $reportFlow = $report['records'] ?? [];
        $attachmentIndex = 0;
        foreach ($reportFlow as $record) {
            $attachment = is_array($record) ? ($record['attachment'] ?? null) : ($record->attachment ?? null);
            if (empty($attachment) || !is_array($attachment)) {
                continue;
            }
            $attachmentIndex++;
            $sheetAtt = $spreadsheet->createSheet();
            $sheetAtt->setRightToLeft(true);
            $sheetAtt->setTitle('مرفق ' . $attachmentIndex);

            $rowAtt = 1;
            $sheetAtt->setCellValue("A{$rowAtt}", 'مرفق ' . $attachmentIndex);
            $sheetAtt->getStyle("A{$rowAtt}")->getFont()->setBold(true);
            $sheetAtt->getStyle("A{$rowAtt}")->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
            $sheetAtt->getStyle("A{$rowAtt}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
            $sheetAtt->getStyle("A{$rowAtt}")->getFill()->getStartColor()->setARGB('FF0c2823');
            $rowAtt++;
            $this->setText($sheetAtt, "A{$rowAtt}", 'التقييم: ' . ($attachment['template']['template_name'] ?? ($attachment['evaluation']['template_name'] ?? 'تقييم')));
            $rowAtt++;
            $this->setText($sheetAtt, "A{$rowAtt}", 'رقم التقييم: ' . ($attachment['evaluation_id'] ?? ''));
            $rowAtt++;
            $this->setText($sheetAtt, "A{$rowAtt}", 'التاريخ: ' . ($this->formatDate($attachment['evaluation']['evaluation_date'] ?? '')));
            $rowAtt += 2;

            $employee = $attachment['employee'] ?? [];
            if (!is_array($employee)) { $employee = (array)($employee ?? []); }
            $sheetAtt->setCellValue("A{$rowAtt}", 'بيانات الموظف');
            $sheetAtt->getStyle("A{$rowAtt}")->getFont()->setBold(true);
            $sheetAtt->getStyle("A{$rowAtt}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
            $sheetAtt->getStyle("A{$rowAtt}")->getFill()->getStartColor()->setARGB('FFF5F5F5');
            $rowAtt++;
            foreach ([
                'الاسم' => $employee['full_name'] ?? '',
                'الرقم الوظيفي' => $employee['emp_code'] ?? '',
                'الفرع' => $employee['branch_name'] ?? '',
                'القسم' => $employee['department_name'] ?? '',
            ] as $label => $value) {
                $this->setText($sheetAtt, "A{$rowAtt}", $label);
                $sheetAtt->getStyle("A{$rowAtt}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                $sheetAtt->getStyle("A{$rowAtt}")->getFill()->getStartColor()->setARGB('FFF5F5F5');
                $this->setText($sheetAtt, "B{$rowAtt}", ($value ?: '—'));
                $rowAtt++;
            }
            $rowAtt += 1;

            $criteria = $attachment['template']['criteria'] ?? [];
            $answers = [];
            foreach (($attachment['answers'] ?? []) as $answerRow) {
                if (is_array($answerRow) && isset($answerRow['section_id'])) {
                    $answers[$answerRow['section_id']] = $answerRow;
                }
            }
            if ($criteria !== []) {
                $sheetAtt->setCellValue("A{$rowAtt}", 'معايير التقييم');
                $rowAtt++;
                $sheetAtt->setCellValue("A{$rowAtt}", 'عنصر التقييم');
                $sheetAtt->setCellValue("B{$rowAtt}", 'المستوى');
                $sheetAtt->setCellValue("C{$rowAtt}", 'ملاحظات');
                foreach (['A','B','C'] as $colLetter) {
                    $sheetAtt->getStyle("{$colLetter}{$rowAtt}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                    $sheetAtt->getStyle("{$colLetter}{$rowAtt}")->getFill()->getStartColor()->setARGB('FF0c2823');
                    $sheetAtt->getStyle("{$colLetter}{$rowAtt}")->getFont()->setBold(true);
                    $sheetAtt->getStyle("{$colLetter}{$rowAtt}")->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
                }
                $rowAtt++;
                foreach ($criteria as $criterion) {
                    $this->setText($sheetAtt, "A{$rowAtt}", ($criterion['criterion_name'] ?? ''));
                    $rowAtt++;
                    foreach (($criterion['sections'] ?? []) as $section) {
                        $answer = $answers[$section['id'] ?? 0] ?? null;
                        $display = '—';
                        if ($answer) {
                            if (($section['evaluation_type'] ?? '') === 'grade') {
                                $opts = json_decode($section['evaluation_options'] ?? '[]', true);
                                foreach (($opts ?? []) as $opt) {
                                    if ((string)($opt['value'] ?? '') === (string)($answer['raw_value'] ?? '') || (string)($opt['label'] ?? '') === (string)($answer['raw_value'] ?? '')) {
                                        $display = $opt['label'] ?? $answer['raw_value'];
                                        break;
                                    }
                                }
                                if ($display === '—') { $display = $answer['raw_value'] ?? '—'; }
                            } else {
                                $display = $answer['raw_value'] ?? '—';
                            }
                        }
                        $this->setText($sheetAtt, "A{$rowAtt}", $section['section_name'] ?? '');
                        $this->setText($sheetAtt, "B{$rowAtt}", $display);
                        $this->setText($sheetAtt, "C{$rowAtt}", ($answer['notes'] ?? '') !== '' ? ($answer['notes'] ?? '') : '—');
                        $rowAtt++;
                    }
                }
            }
        }

        return $this->captureOutput(static function () use ($spreadsheet): void { (new Xlsx($spreadsheet))->save('php://output'); });
    }

    private function renderDocx(object $snapshot): string
    {
        $brand = $this->getBrand();
        $word = new PhpWord();
        $word->setDefaultFontName($brand['font']['word_family']);
        $word->setDefaultFontSize(10);

        $section = $word->addSection([
            'marginTop' => 900,
            'marginBottom' => 900,
            'marginLeft' => 900,
            'marginRight' => 900,
            'footerHeight' => 500,
        ]);

        $this->addDocxFooter($section, $brand);
        $this->addDocxHeader($section, $snapshot, $brand);

        $data = $snapshot->snapshot_data;
        $employee = $data['employee'] ?? [];
        $report = $data['report'] ?? [];
        $records = $report['records'] ?? [];
        $averages = $report['averages'] ?? [];

        $this->addDocxEmployeeBox($section, $employee);

        $rendered = false;
        $groupsSource = (is_array($report['groups'] ?? null) && $report['groups'] !== []) ? array_values($report['groups']) : $this->groupRecords($records);
        foreach ($groupsSource as $bucket) {
            if (empty($bucket['records'])) {
                continue;
            }
            $rendered = true;
            $templateGroups = $this->resolveTemplateGroups($bucket, is_array($records) ? $records : []);
            $this->addDocxSection($section, $bucket['title'], $templateGroups, (string)$bucket['key']);
        }

        if (!$rendered) {
            $section->addTextBreak(1);
            $emptyTable = $section->addTable([
                'width' => 100, 'unit' => 'pct', 'borderSize' => 6, 'borderColor' => 'c8943f', 'cellMargin' => 120,
            ]);
            $emptyTable->addRow();
            $emptyTable->addCell(10100, ['bgColor' => 'fdfbf6', 'valign' => 'center'])
                ->addText(
                    'لا توجد تقييمات مسجلة لهذا الموظف حتى الآن.',
                    $this->docxFont(false, 11, $brand['colors']['gray']),
                    ['alignment' => Jc::CENTER, 'bidi' => true]
                );
        }

        $this->addDocxSignatures($section, $brand);
        $this->addDocxAttachments($word, $snapshot, $brand);

        return $this->captureOutput(static function () use ($word): void { IOFactory::createWriter($word, 'Word2007')->save('php://output'); });
    }

    /**
     * يُستخدم في الاختبارات ولمعاينة HTML الكامل دون كتابة ملفات.
     */
    protected function buildHtml(object $snapshot): string
    {
        $brand = $this->getBrand();
        return $this->wrapDocument(
            $this->buildStyles($brand),
            $this->buildHeaderHtml($snapshot, $brand) . $this->buildContentHtml($snapshot, $brand)
        );
    }

    private function wrapDocument(string $styles, string $body): string
    {
        return '<!doctype html><html lang="ar" dir="rtl"><meta charset="UTF-8">'
            . $styles . '<body>' . $body . '</body></html>';
    }

    private function buildStyles(array $brand): string
    {
        // Navy/gold official-document palette (mirrors _document_styles.php on the web preview)
        $navy = '#0f2a44';
        $navyLight = '#1e3a5f';
        $gold = '#c5a880';
        $goldLight = '#e8d5b5';
        $goldSoft = '#f5f0e3';
        $zebra = '#fbf9f3';
        $canvas = '#fffdf9';
        $border = '#d6d9e0';
        $borderLight = '#e8eaed';
        $ink = '#1a2332';
        $muted = '#6b7280';

        return '<style>'
            . '*{font-family:cairo;margin:0;padding:0;box-sizing:border-box}'
            . 'body{direction:rtl;color:' . $ink . ';font-size:9.5pt;line-height:1.55;background:#ffffff}'
            // الشريط العلوي (navy|gold|navy) — 3 أعمدة خامس
            . 'table.top-rule{width:100%;border-collapse:collapse;margin-bottom:0}'
            . 'table.top-rule td{border:0;padding:0;height:4px;line-height:0;font-size:0}'
            . 'td.rule-navy{background:' . $navy . ';width:38%}'
            . 'td.rule-gold{background:' . $gold . ';width:24%}'
            // الترويسة الرسمية (masthead)
            . 'table.mast{width:100%;border-collapse:collapse;border-bottom:1px solid ' . $borderLight . ';margin:0 0 4mm 0}'
            . 'table.mast td{border:0;padding:4mm 3mm;vertical-align:middle}'
            . 'td.mast-emblem{width:24mm;text-align:center}'
            . '.emblem{border:2.5px solid ' . $gold . ';border-radius:50%;width:22mm;height:22mm;background:#ffffff;text-align:center;display:inline-block}'
            . '.emblem-inner{margin-top:5.5mm;display:inline-block}'
            . 'td.mast-title{width:auto;text-align:center}'
            . '.company{font-size:10px;color:' . $muted . ';margin:0 0 1px 0}'
            . '.basmala{font-size:11px;color:#2d3a4f;margin:0 0 2px 0;font-weight:normal}'
            . '.doc-title{font-size:16.5px;font-weight:800;color:' . $navy . ';margin:0;line-height:1.35;border-bottom:2.5px solid ' . $gold . ';display:inline-block;padding:0 18pt 2px 18pt}'
            . '.doc-employee{font-size:21pt;font-weight:800;color:#000;line-height:1.3;margin-top:2mm}'
            . 'td.mast-meta{width:34mm;text-align:right;background:#f8fafc;border:1px solid ' . $borderLight . ';border-radius:8px;font-size:9.5px;line-height:1.7;color:#334155;padding:4mm 4mm}'
            . '.meta-row{margin:1px 0}'
            . '.meta-strong{color:' . $navy . ';font-weight:700}'
            . '.meta-div{border-top:1px dashed #d6d9e0;margin:3px 0;height:0}'
            . '.meta-ref{font-size:8.5px;color:#64748b;padding-top:1mm}'
            . '.ref-hash{color:' . $gold . ';font-weight:bold;font-size:9px}'
            . '.ref-num{font-weight:800;color:' . $navy . ';font-size:9.5px;letter-spacing:0.4px}'
            // الكتل ومقامات الأقسام
            . '.doc-body{padding:0 0 8mm 0}'
            . '.section-head{border-bottom:2px solid ' . $navy . ';padding:8px 0 6px 0;margin:14px 0 6px 0}'
            . '.section-num{display:inline-block;background:' . $navy . ';color:#fff;border-radius:50%;width:13pt;height:13pt;line-height:13pt;text-align:center;font-weight:800;font-size:10pt;padding-left:0.5pt;padding-right:0.5pt;margin-left:3mm}'
            . '.section-title{font-size:13pt;font-weight:800;color:' . $navy . ';display:inline-block;vertical-align:middle}'
            . '.section-count{font-size:8px;color:' . $muted . ';margin:2px 0 6px 0}'
            // بطاقة بيانات الموظف (program-card)
            . '.program-card{background:#fffbf3;border:2px solid ' . $gold . ';border-radius:10px;overflow:hidden;margin-bottom:8px;page-break-inside:avoid}'
            . 'table.prog{width:100%;border-collapse:collapse}'
            . 'table.prog td{text-align:center;vertical-align:middle;padding:4mm 3mm;border-left:1px solid #f1f3f5}'
            . 'table.prog td:last-child{border-left:none}'
            . '.cell-icon{display:block;margin-bottom:1mm}'
            . '.prog-lbl{font-size:9px;font-weight:700;color:' . $muted . ';text-transform:uppercase;letter-spacing:0.4px}'
            . '.prog-val{font-size:12.5px;font-weight:700;color:' . $ink . ';display:block}'
            // الجداول (زي ما هو على الويب)
            . 'table.data{width:100%;border-collapse:collapse;margin:4px 0 12px 0;font-size:9.5pt;background:#ffffff;border:1px solid ' . $border . ';border-radius:8px}'
            . 'table.data th{background:' . $navy . ';color:#ffffff;font-weight:800;font-size:10pt;padding:7pt 8pt;text-align:center;border-bottom:2px solid ' . $gold . '}'
            . 'table.data td{padding:6pt 8pt;border:1px solid #e8eaed;text-align:center;color:' . $ink . '}'
            . 'table.data tr:nth-child(even){background:' . $zebra . '}'
            . 'table.data tr.footer-row td{background:' . $goldLight . ';color:' . $navy . ';font-weight:800;border-top:2px solid ' . $gold . ';text-align:right}'
            . 'table.data tr.footer-row td.center{text-align:center}'
            // رابطان ومقاطع الفراغ
            . '.empty-state{margin:6mm 0;border:1px dashed ' . $gold . ';background:#fdfbf6;color:' . $muted . ';text-align:center;padding:8mm 3mm;font-size:11pt}'
            // جدول التوقيعات
            . 'table.sig{width:100%;border-collapse:collapse;margin-top:12mm;border:1px solid ' . $goldLight . '}'
            . 'table.sig th{background:' . $navy . ';color:#ffffff;font-weight:800;padding:6px;font-size:10pt;text-align:center;border:1px solid ' . $navy . ';border-bottom:2px solid ' . $gold . '}'
            . 'table.sig td{text-align:center;padding:12pt 6pt;border:1px solid #e8eaed;color:' . $muted . ';font-size:9pt;height:18mm;background:#ffffff}'
            . '</style>';
    }

    /**
     * SVG FontAwesome تضمين مضمّن (مPDF لا يتعامل مع عناصر نصية داخل SVG فائدته fill عبر المسار `<path>` مباشرة).
     */
    public static function inlineFileSvg(string $name, string $color, string $size): string
    {
        $dir = APP_ROOT . '/public/libs/fontawesome/svgs/solid/';
        $path = $dir . $name;
        if (!is_file($path)) {
            $path = $dir . $name . '.svg';
        }
        if (!is_file($path)) {
            $path = $dir . preg_replace('/\.svg$/i', '', $name) . '.svg';
        }
        $svg = is_file($path) ? (string)file_get_contents($path) : '';
        if ($svg === '') {
            return '';
        }
        $svg = (string)preg_replace('/<\?xml[^>]*\?>/', '', $svg);
        $svg = (string)preg_replace('/<!--.*?-->/s', '', $svg);
        // force fill color on every path — mPDF does not cascade root fill
        $svg = (string)preg_replace('/<path\b/i', '<path fill="' . $color . '"', $svg);
        // enforce size on the root
        if (preg_match('/<svg\b([^>]*)>/s', $svg, $m)) {
            $inner = $m[1];
            $newTag = '<svg ' . $inner . ' width="' . $size . '" height="' . $size . '"';
            if (stripos($inner, 'viewBox') === false && stripos($inner, 'viewbox') === false) {
                $newTag .= ' viewBox="0 0 512 512"';
            }
            $svg = str_replace($m[0], $newTag . '>', $svg);
        }
        return $svg;
    }

    private function buildHeaderHtml(object $snapshot, array $brand): string
    {
        $employee = $snapshot->snapshot_data['employee'] ?? [];
        $dates = self::getDocumentDates($snapshot->created_at ?? '');
        $identity = $this->getEmployeeIdentity($employee);
        $reportNumber = $snapshot->report_number ?? '';

        $emblem = self::inlineFileSvg('file-signature', '#0f2a44', '58');

        return '<table class="top-rule"><tr><td class="rule-navy"></td><td class="rule-gold"></td><td class="rule-navy"></td></tr></table>'
            . '<table class="mast"><tr>'
            . '<td class="mast-emblem"><div class="emblem"><span class="emblem-inner">' . $emblem . '</span></div></td>'
            . '<td class="mast-title">'
. '<p class="basmala">بسم الله الرحمن الرحيم</p>'
            . '<h1 class="doc-title">تقرير التقييم الشامل للموظف</h1>'
            . '<div class="doc-employee">' . self::esc($identity) . '</div>'
            . '</td>'
            . '<td class="mast-meta">'
            . '<div class="meta-row"><span class="meta-strong">التاريخ:</span> ' . self::esc($dates['gregorian']) . '</div>'
            . '<div class="meta-row"><span class="meta-strong">الموافق:</span> ' . self::esc($dates['hijri']) . '</div>'
            . '<div class="meta-row"><span class="meta-strong">اليوم:</span> ' . self::esc($dates['day']) . '</div>'
            . '<div class="meta-div"></div>'
            . '<div class="meta-ref"><span class="ref-hash">#</span> <span class="ref-num">رقم التقرير: ' . self::esc($reportNumber) . '</span></div>'
            . '</td>'
            . '</tr></table>';
    }

    private function buildContentHtml(object $snapshot, array $brand): string
    {
        $data = $snapshot->snapshot_data;
        $employee = $data['employee'] ?? [];
        $report = $data['report'] ?? [];
        $records = $report['records'] ?? [];

        $iconUser = self::inlineFileSvg('user', '#c5a880', '18');
        $iconHash = self::inlineFileSvg('hashtag', '#c5a880', '18');
        $iconBuilding = self::inlineFileSvg('building', '#c5a880', '18');
        $iconSitemap = self::inlineFileSvg('sitemap', '#c5a880', '18');

        $fields = [
            ['الاسم', $employee['full_name'] ?? '', $iconUser],
            ['الرقم الوظيفي', $employee['emp_code'] ?? '', $iconHash],
            ['الفرع', $employee['branch_name'] ?? '', $iconBuilding],
            ['القسم', $employee['department_name'] ?? '', $iconSitemap],
        ];

        $sectionNum = 0;
        $html = '<main class="doc-body">';
        $html .= $this->buildSectionHeadHtml(++$sectionNum, 'بيانات الموظف');
        $html .= '<div class="program-card"><table class="prog"><tr>';
        foreach ($fields as [$label, $value, $icon]) {
            $display = trim((string)$value) !== '' ? (string)$value : '—';
            $html .= '<td><span class="cell-icon">' . $icon . '</span><span class="prog-lbl">' . self::esc($label) . '</span><span class="prog-val">' . self::esc($display) . '</span></td>';
        }
        $html .= '</tr></table></div>';

        $rendered = false;
        $groupsSource = (is_array($report['groups'] ?? null) && $report['groups'] !== []) ? array_values($report['groups']) : $this->groupRecords($records);
        foreach ($groupsSource as $bucket) {
            if (empty($bucket['records'])) {
                continue;
            }
            $rendered = true;
            $sectionNum++;
            $templateGroups = $this->resolveTemplateGroups($bucket, is_array($records) ? $records : []);
            $html .= $this->buildSectionHtml($sectionNum, $bucket['title'], $templateGroups, $bucket['key']);
        }

        if (!$rendered) {
            $html .= '<div class="empty-state">لا توجد تقييمات مكتملة لهذا الموظف ضمن هذا التقرير.</div>';
        }

        $html .= $this->buildSectionHeadHtml(++$sectionNum, 'التوقيعات والاعتمادات');
        $html .= $this->buildSignaturesHtml();
        $html .= '</main>';
        return $html;
    }

    private function buildSectionHeadHtml(int $number, string $title): string
    {
        return '<div class="section-head"><span class="section-num">' . (int)$number . '</span><span class="section-title">' . self::esc($title) . '</span></div>';
    }

    /**
     * CD-043: إعادة تصنيف الأنواع حسب target_type (مع fallback employee للنسخ القديمة).
     */
    private function normalizeReport(array $report): array
    {
        $records = $report['records'] ?? [];
        if (!is_array($records)) {
            return $report;
        }

        $labels = [
            'employee' => 'تقييم فردي عام',
            'annual'   => 'سنوي',
            'periodic' => 'دوري',
            'course'   => 'دورة',
            'workshop' => 'ورشة',
            'skill'    => 'مهاري',
        ];

        $deriveType = static function ($record) use ($labels): string {
            $target = null;
            $legacy = null;
            if (is_array($record)) {
                $target = $record['target_type'] ?? null;
                $legacy = $record['evaluation_type'] ?? null;
            } elseif (is_object($record)) {
                $target = $record->target_type ?? null;
                $legacy = $record->evaluation_type ?? null;
            }
            if ($target === 'employee') return 'employee';
            if ($target === 'skill') return 'skill';
            if (in_array($target, ['employee_in_course', 'course'], true)) return 'course';
            if (in_array($target, ['employee_in_workshop', 'workshop'], true)) return 'workshop';
            $legacy = is_string($legacy) ? $legacy : '';
            if ($legacy === '' || $legacy === 'annual') {
                return 'employee';
            }
            return $legacy;
        };

        foreach ($records as $index => $record) {
            $type = $deriveType($record);
            if (is_array($record)) {
                $records[$index]['evaluation_type'] = $type;
                $records[$index]['evaluation_type_label'] = $labels[$type] ?? ($record['evaluation_type_label'] ?? 'غير محدد');
            } elseif (is_object($record)) {
                $record->evaluation_type = $type;
                $record->evaluation_type_label = $labels[$type] ?? ($record->evaluation_type_label ?? 'غير محدد');
                $records[$index] = $record;
            }
        }

        // Convert to objects for AveragesEngine.
        $objects = [];
        foreach ($records as $record) {
            $obj = new \stdClass();
            if (is_array($record)) {
                foreach ($record as $key => $value) {
                    $obj->{$key} = $value;
                }
            } elseif (is_object($record)) {
                foreach (get_object_vars($record) as $key => $value) {
                    $obj->{$key} = $value;
                }
            }
            $objects[] = $obj;
        }

        $scale = $this->getCanonicalScale();
        $engine = new \App\Services\AveragesEngine();
        $averages = [];
        foreach (['overall', 'employee', 'annual', 'periodic', 'course', 'workshop', 'skill'] as $type) {
            $matching = $type === 'overall'
                ? $objects
                : array_values(array_filter($objects, static fn($record): bool => $record->evaluation_type === $type));
            $averages[$type] = $engine->summarize($matching, $scale);
        }

        $report['records'] = $records;
        $report['averages'] = $averages;
        $report['yearly'] = $engine->summarizeByYear($objects, $scale);
        return $report;
    }

    private function getCanonicalScale(): array
    {
        static $scale = null;
        if ($scale !== null) {
            return $scale;
        }
        $db = \App\Core\Database::getInstance();
        $db->query("SELECT grade_label, min_value, max_value, numeric_value FROM grading_scales WHERE scale_name = :scale_name AND is_active = 1 ORDER BY sort_order, min_value, id");
        $db->bind(':scale_name', 'السلم الخماسي');
        $scale = $db->fetchAll();
        return $scale;
    }

    /**
     * @return array<string, array{title:string, records:array, summary:?array}>
     */
    /**
     * Build template groups from flat records (backward-compatible for old snapshots).
     * @param array $records
     * @return array<int,array{template_id:?int,template_name:string,records:array,summary:array}>
     */
    private function buildTemplateGroupsForRecords(array $records): array
    {
        $buckets = [];
        $order = [];
        foreach ($records as $record) {
            $templateId = $this->recordValue($record, 'template_id', null);
            $templateId = ($templateId !== null && $templateId !== '' && (int)$templateId > 0) ? (int)$templateId : null;
            $templateName = trim((string)$this->recordValue($record, 'template_name', ''));
            if ($templateName === '') {
                $templateName = 'نموذج غير محدد';
            }
            $key = $templateId !== null ? 'id:' . $templateId : 'name:' . mb_strtolower($templateName);
            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'template_id' => $templateId,
                    'template_name' => $templateName,
                    'records' => [],
                ];
                $order[] = $key;
            }
            $buckets[$key]['records'][] = $record;
        }
        $engine = new \App\Services\AveragesEngine();
        $scale = $this->getCanonicalScale();
        $result = [];
        foreach ($order as $key) {
            $bucket = $buckets[$key];
            $objects = [];
            foreach ($bucket['records'] as $r) {
                if (is_array($r)) { $o = new \stdClass(); foreach ($r as $k=>$v) { $o->{$k}=$v; } $objects[]=$o; }
                elseif (is_object($r)) { $objects[]=$r; }
            }
            $bucket['summary'] = $engine->summarize($objects, $scale);
            $result[] = $bucket;
        }
        return $result;
    }

    /**
     * Resolve template groups for a type bucket. Prefers new snapshot structure (record_indexes)
     * and falls back to dynamic grouping from flat records.
     */
    private function resolveTemplateGroups(array $bucket, array $allRecords): array
    {
        $templateGroups = $bucket['template_groups'] ?? null;
        if (is_array($templateGroups) && $templateGroups !== []) {
            $out = [];
            $engine = new \App\Services\AveragesEngine();
            $scale = $this->getCanonicalScale();
            foreach ($templateGroups as $tg) {
                $recs = [];
                $indexes = is_array($tg['record_indexes'] ?? null) ? $tg['record_indexes'] : [];
                foreach ($indexes as $ix) {
                    if (isset($allRecords[(int)$ix])) {
                        $recs[] = $allRecords[(int)$ix];
                    }
                }
                if (empty($recs) && !empty($tg['records']) && is_array($tg['records'])) {
                    $recs = $tg['records'];
                }
                if (is_array($tg['summary'] ?? null)) {
                    $summary = $tg['summary'];
                } else {
                    $objects = [];
                    foreach ($recs as $r) { if (is_array($r)) { $o=new \stdClass(); foreach($r as $k=>$v){$o->{$k}=$v;} $objects[]=$o; } elseif(is_object($r)){ $objects[]=$r; } }
                    $summary = $engine->summarize($objects, $scale);
                }
                $out[] = [
                    'template_id' => isset($tg['template_id']) ? $tg['template_id'] : null,
                    'template_name' => (string)($tg['template_name'] ?? 'نموذج غير محدد'),
                    'records' => $recs,
                    'summary' => $summary,
                ];
            }
            if (!empty($out)) {
                return $out;
            }
        }
        return $this->buildTemplateGroupsForRecords($bucket['records'] ?? []);
    }
    private function groupRecords(array $records): array
    {
        // نفس ترتيب وأسماء أقسام الويب: الدورات التدريبية، الورش، التقييمات المهارية، الفردية، السنوية
        $groups = [
            'course'   => ['title' => 'الدورات التدريبية', 'records' => [], 'summary' => null, 'key' => 'course'],
            'workshop' => ['title' => 'ورش العمل',        'records' => [], 'summary' => null, 'key' => 'workshop'],
            'skill'    => ['title' => 'التقييمات المهارية', 'records' => [], 'summary' => null, 'key' => 'skill'],
            'employee' => ['title' => 'التقييمات الفردية', 'records' => [], 'summary' => null, 'key' => 'employee'],
            'annual'   => ['title' => 'التقييمات السنوية', 'records' => [], 'summary' => null, 'key' => 'annual'],
        ];

        foreach ($records as $record) {
            $target = (string)$this->recordValue($record, 'target_type', '');
            if ($target === 'employee') {
                $type = 'employee';
            } elseif ($target === 'employee_in_course' || $target === 'course') {
                $type = 'course';
            } elseif ($target === 'employee_in_workshop' || $target === 'workshop') {
                $type = 'workshop';
            } elseif ($target === 'skill') {
                $type = 'skill';
            } elseif ($target === '') {
                $legacy = (string)$this->recordValue($record, 'evaluation_type', '');
                $type = ($legacy === '' || $legacy === 'annual') ? 'employee' : $legacy;
            } else {
                $type = (string)$this->recordValue($record, 'evaluation_type', '');
            }
            if (array_key_exists($type, $groups)) {
                $groups[$type]['records'][] = $record;
            } else {
                $groups['annual']['records'][] = $record;
            }
        }

        return $groups;
    }

    /**
     * CD-043: تسمية النوع حسب target_type (حتى للنسخ القديمة/الانتقالية).
     */
    private function derivedTypeLabel($record): string
    {
        $target = (string)$this->recordValue($record, 'target_type', '');
        if ($target === 'employee') {
            $type = 'employee';
        } elseif ($target === 'employee_in_course' || $target === 'course') {
            $type = 'course';
        } elseif ($target === 'employee_in_workshop' || $target === 'workshop') {
            $type = 'workshop';
        } elseif ($target === 'skill') {
            $type = 'skill';
        } elseif ($target === '') {
            $legacy = (string)$this->recordValue($record, 'evaluation_type', '');
            $type = ($legacy === '' || $legacy === 'annual') ? 'employee' : $legacy;
        } else {
            $type = (string)$this->recordValue($record, 'evaluation_type', '');
        }

        return match ($type) {
            'employee' => 'تقييم فردي عام',
            'annual' => 'سنوي',
            'periodic' => 'دوري',
            'course' => 'دورة',
            'workshop' => 'ورشة',
            'skill' => 'مهاري',
            default => (string)$this->recordValue($record, 'evaluation_type_label', '—'),
        };
    }

    private function buildSectionHtml(int $number, string $title, array $templateGroups, string $type): string
    {
        $html = $this->buildSectionHeadHtml($number, $title);
        $isProgram = ($type === 'course' || $type === 'workshop');

        foreach ($templateGroups as $tg) {
            $templateName = (string)($tg['template_name'] ?? 'نموذج غير محدد');
            $records = is_array($tg['records'] ?? null) ? $tg['records'] : [];
            $summary = is_array($tg['summary'] ?? null) ? $tg['summary'] : ['average' => null, 'grade_label' => null, 'scored_count' => 0];
            $avg = $summary['average'] ?? null;
            $grade = $summary['grade_label'] ?? '—';
            $avgText = ($avg === null || $avg === '') ? '—' : number_format((float)$avg, 2);
            $scored = (int)($summary['scored_count'] ?? 0);

            $html .= '<div class="template-block" style="margin:8px 0 14px;page-break-inside:avoid;">';
            $html .= '<div class="template-title" style="font-size:11pt;font-weight:800;color:#163a5c;margin:0 0 6px;padding:6px 10px;background:#faf6f0;border:1px solid #eadfcb;border-right:4px solid #c5a880;">استمارة التقييم: ' . self::esc($templateName) . '</div>';

            if ($isProgram) {
                $nameHeader = $type === 'course' ? 'اسم الدورة' : 'اسم ورشة العمل';
                $html .= '<table class="data"><thead><tr>'
                    . '<th>' . self::esc($nameHeader) . '</th>'
                    . '<th>تاريخ البدء</th><th>تاريخ الانتهاء</th><th>النتيجة</th><th>التقدير</th><th>ملاحظات ورأي المقيّم</th>'
                    . '</tr></thead><tbody>';
                foreach (array_values($records) as $record) {
                    $score = $this->getRecordScore($record);
                    $scoreText = $score === null || $score === '' ? '—' : number_format((float)$score, 2);
                    $html .= '<tr>'
                        . '<td>' . self::esc($this->recordValue($record, 'program_name', '—')) . '</td>'
                        . '<td>' . self::esc($this->formatDate($this->recordValue($record, 'program_start_date', ''))) . '</td>'
                        . '<td>' . self::esc($this->formatDate($this->recordValue($record, 'program_end_date', ''))) . '</td>'
                        . '<td>' . self::esc($scoreText) . '</td>'
                        . '<td>' . self::esc($this->recordValue($record, 'grade_label', '—')) . '</td>'
                        . '<td style="text-align:right;white-space:pre-wrap">' . self::esc($this->recordValue($record, 'evaluator_notes', '—')) . '</td>'
                        . '</tr>';
                }
                $html .= '<tr class="footer-row"><td colspan="6" style="padding:0;background:#fbf8f1;border-top:1px solid #c9b48a;">'
                    . '<table style="width:100%;border-collapse:collapse;"><tr>'
                    . '<td style="padding:8px 12px;border:0;width:50%;text-align:right;">'
                    . '<span style="color:#4b5563;font-size:9pt;font-weight:700;">النتيجة النهائية: </span>'
                    . '<span style="color:#0f2a44;font-size:13pt;font-weight:800;">' . self::esc($avgText) . '</span></td>'
                    . '<td style="padding:8px 12px;border:0;border-right:1px solid #d8cdaf;width:50%;text-align:right;">'
                    . '<span style="color:#4b5563;font-size:9pt;font-weight:700;">التقدير العام: </span>'
                    . '<span style="color:#0f2a44;font-size:13pt;font-weight:800;">' . self::esc((string)$grade) . '</span>'
                    . '</td></tr></table></td></tr>';
            } else {
                $html .= '<table class="data"><thead><tr>'
                    . '<th>تاريخ التقييم</th><th>النتيجة</th><th>التقدير</th><th>ملاحظات ورأي المقيّم</th>'
                    . '</tr></thead><tbody>';
                foreach (array_values($records) as $record) {
                    $score = $this->getRecordScore($record);
                    $scoreText = $score === null || $score === '' ? '—' : number_format((float)$score, 2);
                    $html .= '<tr>'
                        . '<td>' . self::esc($this->formatDate($this->recordValue($record, 'evaluation_date', ''))) . '</td>'
                        . '<td>' . self::esc($scoreText) . '</td>'
                        . '<td>' . self::esc($this->recordValue($record, 'grade_label', '—')) . '</td>'
                        . '<td style="text-align:right;white-space:pre-wrap">' . self::esc($this->recordValue($record, 'evaluator_notes', '—')) . '</td>'
                        . '</tr>';
                }
                $html .= '<tr class="footer-row"><td colspan="4" style="padding:0;background:#fbf8f1;border-top:1px solid #c9b48a;">'
                    . '<table style="width:100%;border-collapse:collapse;"><tr>'
                    . '<td style="padding:8px 12px;border:0;width:50%;text-align:right;">'
                    . '<span style="color:#4b5563;font-size:9pt;font-weight:700;">النتيجة النهائية: </span>'
                    . '<span style="color:#0f2a44;font-size:13pt;font-weight:800;">' . self::esc($avgText) . '</span></td>'
                    . '<td style="padding:8px 12px;border:0;border-right:1px solid #d8cdaf;width:50%;text-align:right;">'
                    . '<span style="color:#4b5563;font-size:9pt;font-weight:700;">التقدير العام: </span>'
                    . '<span style="color:#0f2a44;font-size:13pt;font-weight:800;">' . self::esc((string)$grade) . '</span>'
                    . '</td></tr></table></td></tr>';
            }

            $html .= '</tbody></table></div>';
        }

        return $html;
    }

    private function buildSignaturesHtml(): string
    {
        $html = '<table class="sig"><thead><tr>'
            . '<th>الموظف</th><th>المدير المباشر</th><th>مدير الموارد البشرية</th>'
            . '</tr></thead><tbody>';
        foreach (['الاسم: ___________', 'التوقيع: ___________', 'التاريخ: ____/____/____'] as $line) {
            $html .= '<tr><td>' . self::esc($line) . '</td><td>' . self::esc($line) . '</td><td>' . self::esc($line) . '</td></tr>';
        }
        return $html . '</tbody></table>';
    }

    private function buildSummaryFooterHtml(object $snapshot, ?int $summaryPages = null): string
    {
        $created = (string)($snapshot->created_at ?? date('Y-m-d H:i:s'));
        $userId = (int)($snapshot->created_by_user_id ?? 0);
        $reportNumber = $snapshot->report_number ?? '';
        $date = substr($created, 0, 19);
        $pageText = $summaryPages !== null
            ? 'صفحة {PAGENO} من ' . $summaryPages
            : 'صفحة {PAGENO} من {nbpg}';

        return '<div style="font-family:cairo;font-size:8.5pt;color:#6b7280;border-top:0.8px solid #d6d9e0;padding-top:2mm;">'
            . '<table style="width:100%;border-collapse:collapse;direction:rtl"><tr>'
            . '<td style="width:33%;text-align:right;border:0;vertical-align:middle;">'
            . '<span style="display:inline-block;width:4px;height:4px;background:#c5a880;border-radius:50%;vertical-align:middle;margin-left:4px;"></span>'
            . 'وثيقة سرية — للاستخدام الداخلي فقط</td>'
            . '<td style="width:34%;text-align:center;border:0;vertical-align:middle;">' . $pageText . '</td>'
            . '<td style="width:33%;text-align:left;border:0;vertical-align:middle;direction:ltr;">رقم التقرير: ' . self::esc($reportNumber) . ' · مُنشئ #' . (int)$userId . ' · ' . self::esc($date) . '</td>'
            . '</tr></table></div>';
    }

    private function buildAttachmentFooterHtml(object $snapshot, int $index, int $total): string
    {
        $created = (string)($snapshot->created_at ?? date('Y-m-d H:i:s'));
        $userId = (int)($snapshot->created_by_user_id ?? 0);
        $reportNumber = $snapshot->report_number ?? '';
        $date = substr($created, 0, 19);

        return '<div style="font-family:cairo;font-size:8.5pt;color:#6b7280;border-top:0.8px solid #d6d9e0;padding-top:2mm;">'
            . '<table style="width:100%;border-collapse:collapse;direction:rtl"><tr>'
            . '<td style="width:33%;text-align:right;border:0;vertical-align:middle;">'
            . '<span style="display:inline-block;width:4px;height:4px;background:#c5a880;border-radius:50%;vertical-align:middle;margin-left:4px;"></span>'
            . 'وثيقة سرية — للاستخدام الداخلي فقط</td>'
            . '<td style="width:34%;text-align:center;border:0;vertical-align:middle;">مرفق ' . $index . ' من ' . $total . '</td>'
            . '<td style="width:33%;text-align:left;border:0;vertical-align:middle;direction:ltr;">رقم التقرير: ' . self::esc($reportNumber) . ' · مُنشئ #' . (int)$userId . ' · ' . self::esc($date) . '</td>'
            . '</tr></table></div>';
    }

    // ------------------------------------------------------------------
    // Word (DOCX)
    // ------------------------------------------------------------------

    private function addDocxHeader($section, object $snapshot, array $brand): void
    {
        $employee = $snapshot->snapshot_data['employee'] ?? [];
        $dates = self::getDocumentDates($snapshot->created_at ?? '');
        $identity = $this->getEmployeeIdentity($employee);

        $table = $section->addTable([
            'width' => 100,
            'unit' => 'pct',
            'borderSize' => 0,
            'cellMargin' => 30,
            'bidiVisual' => true,
        ]);
        $table->addRow();

        $refCell = $table->addCell(29, ['unit' => 'pct', 'valign' => 'center', 'borderSize' => 0]);
        $refCell->addText('المرجع:', $this->docxFont(false, 8.5, $brand['colors']['gray']), $this->docxParagraph(Jc::RIGHT, 0));
        $refCell->addText((string)($snapshot->report_number ?? ''), $this->docxFont(true, 13, $brand['colors']['primary']), $this->docxParagraph(Jc::RIGHT, 0));

        $titleCell = $table->addCell(42, ['unit' => 'pct', 'valign' => 'center', 'borderSize' => 0]);
        $titleCell->addText('بسم الله الرحمن الرحيم', $this->docxFont(false, 11, $brand['colors']['primary']), $this->docxParagraph(Jc::CENTER, 0));
        $titleCell->addText('تقرير الموظف', $this->docxFont(true, 16, $brand['colors']['primary']), $this->docxParagraph(Jc::CENTER, 0));
        $titleCell->addText($identity, $this->docxFont(true, 22, '#000000'), $this->docxParagraph(Jc::CENTER, 0));

        $datesCell = $table->addCell(29, ['unit' => 'pct', 'valign' => 'center', 'borderSize' => 0]);
        foreach ([
            'التاريخ الميلادي' => $dates['gregorian'],
            'الموافق (الهجري)' => $dates['hijri'],
            'اليوم' => $dates['day'],
        ] as $label => $value) {
            $datesCell->addText($label . ': ' . $value, $this->docxFont(false, 8.5, '#444444'), $this->docxParagraph(Jc::LEFT, 0));
        }

        // الخط الذهبي الفاصل.
        $section->addText('', [], [
            'borderBottomSize' => 18,
            'borderBottomColor' => ltrim($brand['colors']['accent'], '#'),
            'spaceBefore' => 40,
            'spaceAfter' => 120,
        ]);
    }

    private function addDocxEmployeeBox($section, array $employee): void
    {
        $fields = [
            ['الاسم', $employee['full_name'] ?? ''],
            ['الرقم الوظيفي', $employee['emp_code'] ?? ''],
            ['الفرع', $employee['branch_name'] ?? ''],
            ['القسم', $employee['department_name'] ?? ''],
        ];

        $table = $section->addTable([
            'width' => 100,
            'unit' => 'pct',
            'borderSize' => 4,
            'borderColor' => 'e2ded4',
            'cellMargin' => 60,
            'bidiVisual' => true,
        ]);
        $table->addRow();
        $table->addCell(10100, ['bgColor' => 'f5f5f5', 'gridSpan' => 4])->addText(
            'بيانات الموظف',
            $this->docxFont(true, 11, '#0c2823'),
            $this->docxParagraph(Jc::RIGHT, 0)
        );
        foreach (array_chunk($fields, 2) as $pair) {
            $table->addRow();
            foreach ($pair as [$label, $value]) {
                $table->addCell(1400, ['bgColor' => 'f5f5f5'])->addText(
                    $label,
                    $this->docxFont(false, 8.5, '#6c757d'),
                    $this->docxParagraph(Jc::RIGHT, 0)
                );
                $table->addCell(3650, ['bgColor' => 'f5f5f5'])->addText(
                    trim((string)$value) !== '' ? (string)$value : '—',
                    $this->docxFont(true, 10, '#1a1a1a'),
                    $this->docxParagraph(Jc::RIGHT, 0)
                );
            }
        }
    }

    private function addDocxSection($section, string $title, array $templateGroups, string $type): void
    {
        $section->addText('', [], ['spaceBefore' => 120, 'spaceAfter' => 0]);

        $heading = $section->addTable([
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMargin' => 60,
            'alignment' => Jc::CENTER,
            'bidiVisual' => true,
        ]);
        $heading->addRow();
        $heading->addCell(10100, ['bgColor' => '0c2823'])->addText(
            $title,
            $this->docxFont(true, 11, '#ffffff'),
            $this->docxParagraph(Jc::RIGHT, 0)
        );

        $isProgram = ($type === 'course' || $type === 'workshop');
        foreach ($templateGroups as $tg) {
            $templateName = (string)($tg['template_name'] ?? 'نموذج غير محدد');
            $records = is_array($tg['records'] ?? null) ? $tg['records'] : [];
            $summary = is_array($tg['summary'] ?? null) ? $tg['summary'] : ['average'=>null,'grade_label'=>null,'scored_count'=>0];
            $avg = $summary['average'] ?? null;
            $grade = $summary['grade_label'] ?? '—';
            $avgText = ($avg === null || $avg === '') ? '—' : number_format((float)$avg, 2);
            $scored = (int)($summary['scored_count'] ?? 0);

            $section->addText('استمارة التقييم: ' . $templateName, $this->docxFont(true, 10, '#163a5c'), $this->docxParagraph(Jc::RIGHT, 0));

            $table = $section->addTable([
                'borderSize' => 6,
                'borderColor' => 'd7d7d7',
                'cellMargin' => 55,
                'alignment' => Jc::CENTER,
                'bidiVisual' => true,
            ]);

            if ($isProgram) {
                $headers = [$type === 'course' ? 'اسم الدورة' : 'اسم ورشة العمل', 'تاريخ البدء', 'تاريخ الانتهاء', 'النتيجة', 'التقدير', 'ملاحظات ورأي المقيّم'];
                $widths = [2200, 1200, 1200, 900, 1000, 3600];
            } else {
                $headers = ['تاريخ التقييم', 'النتيجة', 'التقدير', 'ملاحظات ورأي المقيّم'];
                $widths = [1800, 1200, 1400, 5700];
            }

            $table->addRow();
            foreach ($headers as $index => $header) {
                $table->addCell($widths[$index], ['bgColor' => '0c2823'])->addText(
                    $header,
                    $this->docxFont(true, 9, '#ffffff'),
                    $this->docxParagraph(Jc::CENTER, 0)
                );
            }

            foreach (array_values($records) as $index => $record) {
                $rowStyle = ['bgColor' => $index % 2 === 0 ? 'ffffff' : 'fafafa'];
                $table->addRow();
                if ($isProgram) {
                    $values = [
                        (string)$this->recordValue($record, 'program_name', '—'),
                        $this->formatDate($this->recordValue($record, 'program_start_date', '')),
                        $this->formatDate($this->recordValue($record, 'program_end_date', '')),
                        ($this->getRecordScore($record) === null || $this->getRecordScore($record) === '') ? '—' : number_format((float)$this->getRecordScore($record), 2),
                        (string)$this->recordValue($record, 'grade_label', '—'),
                        (string)$this->recordValue($record, 'evaluator_notes', '—'),
                    ];
                } else {
                    $values = [
                        $this->formatDate($this->recordValue($record, 'evaluation_date', '')),
                        ($this->getRecordScore($record) === null || $this->getRecordScore($record) === '') ? '—' : number_format((float)$this->getRecordScore($record), 2),
                        (string)$this->recordValue($record, 'grade_label', '—'),
                        (string)$this->recordValue($record, 'evaluator_notes', '—'),
                    ];
                }
                foreach ($values as $i => $val) {
                    $table->addCell($widths[$i], $rowStyle)->addText(
                        $val,
                        $this->docxFont(false, 9),
                        $this->docxParagraph($i === count($values)-1 ? Jc::RIGHT : Jc::CENTER, 0)
                    );
                }
            }

            $goldRow = ['bgColor' => 'efe6d2'];
            $table->addRow();
            $span = count($widths);
            $table->addCell(array_sum($widths), $goldRow + ['gridSpan' => $span])->addText(
                'النتيجة النهائية: ' . $avgText . '     التقدير العام: ' . (string)$grade,
                $this->docxFont(true, 9.5, '#0c2823'),
                $this->docxParagraph(Jc::RIGHT, 0)
            );
        }
    }

    private function addDocxSignatures($section, array $brand): void
    {
        $section->addTextBreak(2);

        $heading = $section->addTable([
            'width' => 100, 'unit' => 'pct', 'borderSize' => 0, 'cellMargin' => 50, 'bidiVisual' => true,
        ]);
        $heading->addRow();
        $heading->addCell(10100, ['bgColor' => '0c2823'])->addText(
            'التوقيعات',
            $this->docxFont(true, 11, '#ffffff'),
            $this->docxParagraph(Jc::RIGHT, 0)
        );

        $table = $section->addTable([
            'width' => 100, 'unit' => 'pct', 'borderSize' => 4, 'borderColor' => 'c8943f', 'cellMargin' => 60, 'bidiVisual' => true,
        ]);
        $table->addRow();
        foreach (['الموظف', 'المدير المباشر', 'مدير الموارد البشرية'] as $role) {
            $table->addCell(3366, ['bgColor' => 'f5f0e8'])->addText(
                $role,
                $this->docxFont(true, 9.5, $brand['colors']['primary']),
                $this->docxParagraph(Jc::CENTER, 0)
            );
        }
        foreach (['الاسم: ___________', 'التوقيع: ___________', 'التاريخ: ____/____/____'] as $line) {
            $table->addRow(500);
            for ($i = 0; $i < 3; $i++) {
                $table->addCell(3366)->addText($line, $this->docxFont(false, 8.5, '#555555'), $this->docxParagraph(Jc::CENTER, 0));
            }
        }
    }

    private function addDocxFooter($section, array $brand): void
    {
        $footer = $section->addFooter();
        $table = $footer->addTable([
            'width' => 100, 'unit' => 'pct', 'borderSize' => 0, 'bidiVisual' => true,
        ]);
        $table->addRow();
        $table->addCell(36, ['unit' => 'pct'])->addPreserveText(
            $brand['confidential'],
            $this->docxFont(false, 8, $brand['colors']['gray']),
            $this->docxParagraph(Jc::RIGHT, 0)
        );
        $table->addCell(28, ['unit' => 'pct'])->addPreserveText(
            'صفحة {PAGE} من {NUMPAGES}',
            $this->docxFont(false, 8, $brand['colors']['gray']),
            $this->docxParagraph(Jc::CENTER, 0)
        );
        $table->addCell(36, ['unit' => 'pct'])->addPreserveText(
            'تاريخ الطباعة: ' . date('Y/m/d'),
            $this->docxFont(false, 8, $brand['colors']['gray']),
            $this->docxParagraph(Jc::LEFT, 0)
        );
    }

    private function docxFont(bool $bold = false, float $size = 10, ?string $color = null): array
    {
        $style = ['name' => 'Cairo', 'size' => $size];
        if ($bold) {
            $style['bold'] = true;
        }
        if ($color !== null && $color !== '') {
            $style['color'] = ltrim($color, '#');
        }
        return $style;
    }

    private function docxParagraph(string $alignment, int $spaceAfter = 80): array
    {
        return ['alignment' => $alignment, 'bidi' => true, 'spaceAfter' => $spaceAfter];
    }

    // ------------------------------------------------------------------
    // Shared helpers
    // ------------------------------------------------------------------

    private function getEmployeeIdentity(array $employee): string
    {
        $name = trim((string)($employee['full_name'] ?? ''));
        if ($name !== '') {
            return $name;
        }
        $code = trim((string)($employee['emp_code'] ?? ''));
        return $code !== '' ? $code : '—';
    }

    /**
     * @return array{gregorian:string, hijri:string, day:string}
     */
    public static function getDocumentDates(mixed $createdAt): array
    {
        $timestamp = strtotime((string)$createdAt) ?: time();
        $timezone = date_default_timezone_get();
        $hijri = '';
        $day = '';

        if (class_exists(\IntlDateFormatter::class)) {
            try {
                $hijriFormatter = new \IntlDateFormatter(
                    'en_US@calendar=islamic-umalqura',
                    \IntlDateFormatter::FULL,
                    \IntlDateFormatter::NONE,
                    $timezone,
                    \IntlDateFormatter::TRADITIONAL,
                    'yyyy/MM/dd'
                );
                $hijri = (string)$hijriFormatter->format($timestamp);

                $dayFormatter = new \IntlDateFormatter(
                    'ar_SA',
                    \IntlDateFormatter::FULL,
                    \IntlDateFormatter::NONE,
                    $timezone,
                    \IntlDateFormatter::GREGORIAN,
                    'EEEE'
                );
                $day = (string)$dayFormatter->format($timestamp);
            } catch (\Throwable $exception) {
                $hijri = '';
                $day = '';
            }
        }

        return [
            'gregorian' => date('Y/m/d', $timestamp),
            'hijri' => $hijri !== '' ? $hijri : '—',
            'day' => $day !== '' ? $day : '—',
        ];
    }

    private function summarizeRecords(array $records, ?array $summary): array
    {
        $average = ($summary !== null && ($summary['average'] ?? null) !== null) ? (float)$summary['average'] : null;
        $grade = $summary['grade_label'] ?? null;

        $scores = [];
        foreach ($records as $record) {
            $score = $this->getRecordScore($record);
            if ($score !== null && is_numeric($score)) {
                $scores[] = (float)$score;
            }
        }
        if ($average === null && $scores !== []) {
            $average = array_sum($scores) / count($scores);
        }
        if ($grade === null || $grade === '') {
            $grade = null;
            foreach ($records as $record) {
                $candidate = $this->recordValue($record, 'grade_label');
                if ($candidate !== null && $candidate !== '') {
                    $grade = (string)$candidate;
                    break;
                }
            }
        }

        return ['average' => $average, 'grade_label' => $grade];
    }

    private function formatDate(mixed $value): string
    {
        $value = trim((string)($value ?? ''));
        if ($value === '') {
            return '—';
        }
        $timestamp = strtotime($value);
        return $timestamp !== false ? date('Y/m/d', $timestamp) : $value;
    }

    private function recordValue(mixed $record, string $key, mixed $default = null): mixed
    {
        if (is_array($record)) {
            return array_key_exists($key, $record) ? $record[$key] : $default;
        }
        if (is_object($record)) {
            return property_exists($record, $key) ? $record->{$key} : $default;
        }
        return $default;
    }

    private function recordHasKey(mixed $record, string $key): bool
    {
        if (is_array($record)) {
            return array_key_exists($key, $record);
        }
        if (is_object($record)) {
            return property_exists($record, $key);
        }
        return false;
    }

    /**
     * mPDF attachment document (official-document design identical to the web preview
     * and the main PDF page). Tables only — no flex/grid/FontAwesome.
     */
    private function buildAttachmentHtml(array $attachment, array $brand): string
    {
        $evaluation = isset($attachment['evaluation']) && is_array($attachment['evaluation']) ? (object)$attachment['evaluation'] : null;
        $template = $attachment['template'] ?? [];
        $employee = isset($attachment['employee']) && is_array($attachment['employee']) ? (object)$attachment['employee'] : null;
        $program = isset($attachment['program']) && is_array($attachment['program']) ? (object)$attachment['program'] : null;

        $navy = '#0f2a44';
        $navyLight = '#1e3a5f';
        $gold = '#c5a880';
        $goldLight = '#e8d5b5';
        $zebra = '#fbf9f3';
        $border = '#d6d9e0';
        $borderLight = '#e8eaed';
        $ink = '#1a2332';
        $muted = '#6b7280';

        // Icon per target type
        $targetKey = (string)($template['target_type'] ?? 'employee');
        $emblemIcon = ['employee' => 'user', 'employee_in_course' => 'graduation-cap', 'employee_in_workshop' => 'chalkboard', 'skill' => 'bullseye'][$targetKey] ?? 'user';

        $answersMap = [];
        foreach (($attachment['answers'] ?? []) as $answerRow) {
            if (is_array($answerRow) && isset($answerRow['section_id'])) { $answersMap[$answerRow['section_id']] = (object)$answerRow; }
        }
        $answers = $answersMap;

        $evaluationDate = $evaluation->evaluation_date ?? ($attachment['evaluation']['evaluation_date'] ?? date('Y-m-d'));
        $dates = self::getDocumentDates($evaluationDate);

        // Icons
        $iconUser = self::inlineFileSvg('user', $gold, '16');
        $iconHash = self::inlineFileSvg('hashtag', $gold, '16');
        $iconBuilding = self::inlineFileSvg('building', $gold, '16');
        $iconSitemap = self::inlineFileSvg('sitemap', $gold, '16');
        $iconBook = self::inlineFileSvg('book-open', $gold, '16');
        $iconCalendar = self::inlineFileSvg('calendar', $gold, '16');
        $iconUsers = self::inlineFileSvg('users', $gold, '16');
        $iconUserTie = self::inlineFileSvg('user-tie', $gold, '16');
        $iconTag = self::inlineFileSvg('tag', $gold, '16');
        $iconAward = self::inlineFileSvg('award', $gold, '16');
        $iconListCheck = self::inlineFileSvg('list-check', $gold, '16');
        $emblem = self::inlineFileSvg($emblemIcon, $navy, '46');

        // Badge class for a level label
        $badgeClass = static function (?string $display): string {
            if ($display === null || $display === '' || $display === '—') { return 'badge-na'; }
            $low = mb_strtolower(trim($display));
            if (mb_strpos($low, 'ممتاز') !== false) { return 'badge-excellent'; }
            if (mb_strpos($low, 'جيد') !== false) { return 'badge-good'; }
            return 'badge-average';
        };

        $html = '<style>'
            . '.attach-page{background:#ffffff;border:1px solid ' . $border . ';border-radius:3px;}'
            . '.top-rule{width:100%;border-collapse:collapse;margin:0;table-layout:fixed;}'
            . '.top-rule td{border:0;padding:0;height:4px;line-height:0;font-size:0;}'
            . '.rule-navy{background:' . $navy . ';width:33.33%;}'
            . '.rule-gold{background:' . $gold . ';width:33.34%;}'
            . 'table.attachment-head{width:100%;border-collapse:collapse;table-layout:fixed;margin:0 0 0 0;border-bottom:0;}'
            . 'table.attachment-head td{border:0;padding:3mm 3mm;vertical-align:middle;}'
            . '.emblem{border:0;border-radius:0;width:16mm;height:16mm;background:#ffffff;text-align:center;display:inline-block;margin:0 auto;}'
            . '.emblem-inner{margin-top:2.5mm;display:inline-block;}'
            . 'td.ah-emblem{width:18%;text-align:center;vertical-align:middle;padding:3mm 2mm;}'
            . 'td.ah-title{width:52%;text-align:center;vertical-align:middle;padding:3mm 3mm;}'
            . '.company{font-size:9px;color:' . $muted . ';margin:0}'
            . '.basmala{font-size:9.5pt;color:#2d3a4f;margin:0 0 1mm 0;font-weight:400;line-height:1.6;}'
            . '.doc-title{font-size:13.5px;font-weight:800;color:' . $navy . ';margin:0;line-height:1.4;border-bottom:2px solid ' . $gold . ';display:inline-block;padding:0 10pt 2px 10pt;}'
            . 'td.ah-meta{width:30%;text-align:right;vertical-align:middle;background:#fbfcfd;border:1px solid #dbe2ea;font-size:8.5pt;line-height:1.9;color:#334155;padding:3mm 3mm;}'
            . '.meta-row{margin:0;padding:0;}'
            . '.meta-strong{color:' . $navy . ';font-weight:700;display:inline-block;min-width:18mm;}'
            . '.meta-div{border-top:1px solid #d7dde5;margin:1.8mm 0;height:0;line-height:0;font-size:0;}'
            . '.meta-ref{margin:0;padding:0;}'
            . '.attach-section-head{border-bottom:2px solid ' . $navy . ';padding:5px 0 4px 0;margin:6px 0 5px 0;page-break-inside:avoid}'
            . '.attach-section-num{display:inline-block;background:' . $navy . ';color:#ffffff;border-radius:50%;width:13pt;height:13pt;line-height:13pt;text-align:center;font-weight:800;font-size:10pt;margin-left:3mm;vertical-align:middle}'
            . '.attach-section-title{font-size:11px;font-weight:800;color:' . $navy . ';display:inline-block;vertical-align:middle}'
            // برنامج الموظف/البرنامج التدريبي (بطاقات ذهبية)
            . '.program-card{background:#fffbf3;border:2px solid ' . $gold . ';border-radius:10px;overflow:hidden;margin-bottom:8px;page-break-inside:avoid}'
            . '.program-card-head{background:linear-gradient(135deg,' . $navy . ' 0%,' . $navyLight . ' 100%);color:#ffffff;padding:2.5mm 4mm}'
            . '.program-card-head h3{font-size:10pt;font-weight:800;color:#ffffff;margin:0}'
            . 'table.info-flat{width:100%;border-collapse:collapse;table-layout:fixed;font-size:9.5px;border:1px solid #d8c9a8;background:#fffdf8;margin-bottom:2px;}'
            . 'table.info-flat th,table.info-flat td{padding:2.2mm 2.5mm;border:1px solid #eadfcb;vertical-align:middle;}'
            . 'table.info-flat th{background:#f8f1e3;color:' . $navy . ';font-weight:700;width:11%;white-space:nowrap;text-align:right;}'
            . 'table.info-flat td{color:' . $text . ';font-weight:600;width:14%;text-align:right;background:#fffdfa;}'
            . 'table.program-flat{width:100%;border-collapse:collapse;table-layout:fixed;font-size:9.5px;border:1px solid #c5a880;background:#fffaf2;margin-bottom:2px;}'
            . 'table.program-flat th,table.program-flat td{padding:2mm 2.2mm;border:1px solid #eadfcb;vertical-align:middle;}'
            . 'table.program-flat th{background:#fbf3e7;color:#6b5a3a;font-weight:700;width:11%;white-space:nowrap;text-align:right;}'
            . 'table.program-flat td{color:' . $text . ';font-weight:600;width:22%;text-align:right;background:#fffdf9;}'
            . 'table.prog{width:100%;border-collapse:collapse}'
            . 'table.prog td{text-align:center;vertical-align:middle;padding:2.5mm 2mm;border-left:1px solid #f1f3f5}'
            . 'table.prog td:last-child{border-left:none}'
            . '.prog-lbl{font-size:8px;font-weight:700;color:' . $muted . ';text-transform:uppercase;letter-spacing:0.4px}'
            . '.prog-val{font-size:10.5px;font-weight:600;color:' . $ink . ';display:block;margin-top:1mm}'
            . '.prog-icon{display:block;margin-bottom:1mm;text-align:center}'
            // بطاقات المعايير
            . '.criterion-card{background:#ffffff;border:1px solid ' . $border . ';border-radius:8px;overflow:hidden;margin-bottom:8px;page-break-inside:avoid}'
            . '.criterion-head{background:' . $navy . ';color:#ffffff;padding:2.5mm 5mm}'
            . '.criterion-head h3{font-size:9.5pt;font-weight:800;color:#ffffff;margin:0;display:inline-block;vertical-align:middle}'
            . '.criterion-head .count{background:#ffffff;color:' . $navy . ';border-radius:12pt;padding:2px 10px;font-size:10pt;font-weight:800;display:inline-block;float:left}'
            . 'table.eval-table{width:100%;border-collapse:collapse;font-size:10pt}'
            . 'table.eval-table th{background:#f8f9fb;color:' . $navy . ';font-weight:800;font-size:10pt;padding:7px 8px;text-align:center;border:1px solid ' . $border . ';border-bottom:2px solid ' . $gold . '}'
            . 'table.eval-table td{padding:5px 6px;border:1px solid #e8eaed;vertical-align:middle;line-height:1.35}'
            . 'table.eval-table tbody tr:nth-child(even){background:' . $zebra . '}'
            . 'table.eval-table td:first-child{font-weight:500}'
            . 'table.eval-table td.center{text-align:center}'
            // أشرطة التقدير (badges)
            . '.badge{display:inline-block;min-width:44px;padding:3px 10px;border-radius:12pt;font-size:9.5pt;font-weight:700;text-align:center;border:1px solid}'
            . '.badge-excellent{background:#ecfdf5;color:#065f46;border-color:#a7f3d0}'
            . '.badge-good{background:#eff6ff;color:#1e40af;border-color:#bfdbfe}'
            . '.badge-average{background:#fef3c7;color:#92400e;border-color:#fde68a}'
            . '.badge-na{background:#f8fafc;color:#94a3b8;border-color:#e2e8f0}'
            . '.notes-cell{color:' . $muted . ';font-size:9pt}'
            . '.level-notes{font-size:7.5pt;color:#64748b;margin-top:2px;border-top:1px dashed #e2e8f0;padding-top:2px;line-height:1.3}'
            . '.evaluator-notes-card{background:#fffbf3;border:2px solid ' . $gold . ';border-radius:10px;padding:6mm 8mm;margin-bottom:6px;page-break-inside:avoid}'
            . '.evaluator-notes-text{font-size:10pt;line-height:1.75;color:#1a2332;white-space:pre-wrap}'
            . '.value-plain{color:#1a2332;font-size:9.5pt;line-height:1.3;display:inline-block;text-align:right;width:100%}'
            // بيانات القائم بالتقييم
            . 'table.evaluator{width:100%;border-collapse:separate;border-spacing:2mm 0;table-layout:fixed;margin-top:2mm;}'
            . 'table.evaluator td{width:33.33%;text-align:center;padding:2.5mm 2mm;background:#fbfcfd;border:1px solid #d8dee6;vertical-align:middle;}'
            . '.eval-lbl{font-size:8px;font-weight:700;color:' . $muted . ';letter-spacing:0.3px;display:block;margin-top:1px;}'
            . '.eval-val{font-size:11px;font-weight:700;color:' . $navy . ';display:block;margin-top:1mm;}'
            // التوقيع
            . 'table.signature-area{width:100%;border-collapse:separate;border-spacing:2mm 0;table-layout:fixed;margin-top:3mm;page-break-inside:avoid;}'
            . 'table.signature-area td{width:33.33%;text-align:center;vertical-align:bottom;padding:3mm 4mm;border:1px solid #d8dee6;background:#fbfcfd;page-break-inside:avoid;}'
            . '.sig-line{border-top:1px solid #94a3b8;width:85%;margin:8mm auto 0 auto;padding-top:2mm;font-size:9.5pt;color:' . $navy . ';font-weight:700;}'
            . '.sig-sub{font-size:8.5pt;color:' . $muted . ';min-height:4mm;margin-top:1.5mm;}'
            . '</style>'
            . '<div class="attach-page">'
            . '<table class="top-rule" dir="rtl"><tr><td class="rule-navy"></td><td class="rule-gold"></td><td class="rule-navy"></td></tr></table>';

        // — الترويسة
        $documentTitle = htmlspecialchars($template['template_name'] ?? 'وثيقة التقييم');
        $evalNum = str_pad((string)(int)($evaluation->id ?? 0), 5, '0', STR_PAD_LEFT);
        $html .= '<table class="attachment-head" dir="rtl"><tr>'
            . '<td class="ah-emblem" style="width:18%;text-align:center;vertical-align:middle;"><div class="emblem"><span class="emblem-inner">' . $emblem . '</span></div></td>'
            . '<td class="ah-title" style="width:52%;text-align:center;vertical-align:middle;"><p class="basmala">بسم الله الرحمن الرحيم</p><h1 class="doc-title">' . $documentTitle . '</h1></td>'
            . '<td class="ah-meta" style="width:30%;text-align:right;vertical-align:middle;">'
            . '<div class="meta-row"><span class="meta-strong">التاريخ الميلادي:</span> <span dir="ltr" style="unicode-bidi:embed;">' . self::esc($dates['gregorian']) . '</span></div>'
            . '<div class="meta-row"><span class="meta-strong">التاريخ الهجري:</span> <span dir="ltr" style="unicode-bidi:embed;">' . self::esc($dates['hijri']) . '</span></div>'
            . '<div class="meta-row"><span class="meta-strong">اليوم:</span> ' . self::esc($dates['day']) . '</div>'
            . '<div class="meta-div"></div>'
            . '<div class="meta-ref"><span class="meta-strong">تقييم:</span> <span dir="ltr" style="unicode-bidi:embed;font-weight:800;color:' . $navy . ';">#' . $evalNum . '</span></div>'
            . '</td></tr></table>'
            . '<table style="width:100%;border-collapse:collapse;margin:1.5mm 0 4mm 0;table-layout:fixed;"><tr>'
            . '<td style="width:36%;border-bottom:1px solid ' . $borderLight . ';height:1px;line-height:0;font-size:0;padding:0;"></td>'
            . '<td style="width:28%;border-bottom:2px solid ' . $gold . ';height:1px;line-height:0;font-size:0;padding:0;"></td>'
            . '<td style="width:36%;border-bottom:1px solid ' . $borderLight . ';height:1px;line-height:0;font-size:0;padding:0;"></td>'
            . '</tr></table>';

        // 1) بيانات الموظف — صف مضغوط (4 أعمدة)
        if ($employee) {
            $html .= $this->buildAttachSectionHead(1, 'بيانات الموظف');
            $html .= '<table class="info-flat"><tr>'
                . '<th>اسم الموظف</th><td>' . self::esc($employee->full_name ?? '—') . '</td>'
                . '<th>الرقم الوظيفي</th><td>' . self::esc($employee->emp_code ?? '—') . '</td>'
                . '<th>الفرع</th><td>' . self::esc($employee->branch_name ?? '—') . '</td>'
                . '<th>القسم</th><td>' . self::esc($employee->department_name ?? '—') . '</td>'
                . '</tr></table>';
        }
        // 2) بيانات البرنامج التدريبي (جدول مسطح مضغوط)
        $sectionNum = 1;
        $hasProgram = !empty($program);
        if ($hasProgram) {
            $sectionNum = 2;
            $progTypeLabel = ($program->type ?? '') === 'workshop' ? 'ورشة تدريبية' : 'دورة تدريبية';
            $programDates = !empty($program->start_date)
                ? date('Y/m/d', strtotime($program->start_date)) . ' → ' . (!empty($program->end_date) ? date('Y/m/d', strtotime($program->end_date)) : '—')
                : '—';
            $html .= $this->buildAttachSectionHead(2, 'بيانات البرنامج التدريبي');
            $html .= '<table class="program-flat"><tr>'
                . '<th>عنوان البرنامج</th><td>' . self::esc($program->title ?? '—') . '</td>'
                . '<th>النوع</th><td>' . self::esc($progTypeLabel) . '</td>'
                . '<th>الفترة</th><td>' . self::esc($programDates) . '</td>'
                . '</tr><tr>'
                . '<th>الفرع المنفّذ</th><td>' . self::esc($program->branch_name ?? '—') . '</td>'
                . '<th>القسم المنفّذ</th><td>' . self::esc($program->department_name ?? '—') . '</td>'
                . '<th>المسؤول</th><td>' . self::esc($program->responsible_person ?? '—') . '</td>'
                . '</tr></table>';
        }

        // 3) معايير التقييم — النمط الوصفي (موظف داخل دورة) يُلغي عمود «ملاحظات» ويوسع «الوصف» للمساحة الكاملة
        $sectionNum = $hasProgram ? 3 : 2;
        $descriptiveCourse = (($template['evaluation_mode'] ?? 'general') === 'descriptive');
        $descHeader = $descriptiveCourse ? 'الوصف' : 'المستوى';
        $html .= $this->buildAttachSectionHead($sectionNum, 'معايير التقييم');
        $tableHead = $descriptiveCourse
            ? '<th style="width:32%;text-align:right">عنصر التقييم</th><th style="width:68%;text-align:right">' . $descHeader . '</th>'
            : '<th style="width:42%;text-align:right">عنصر التقييم</th><th style="width:20%">' . $descHeader . '</th><th style="width:38%">ملاحظات</th>';
        foreach (($template['criteria'] ?? []) as $criterion) {
            $criteriaCount = count($criterion['sections']);
            $html .= '<div class="criterion-card">'
                . '<table class="criterion-head" dir="rtl" style="width:100%;border-collapse:collapse;background:' . $navy . ';"><tr>'
                . '<td style="padding:2.2mm 4mm;text-align:right;vertical-align:middle;border:0;">'
                . '<span style="font-size:10pt;font-weight:800;color:#ffffff;line-height:1.4;">' . self::inlineFileSvg('list-check', '#ffffff', 16) . ' ' . self::esc($criterion['criterion_name'] ?? '') . '</span>'
                . '</td>'
                . '</tr></table>'
                . '<table class="eval-table"><thead><tr>' . $tableHead . '</tr></thead><tbody>';
            foreach (($criterion['sections'] ?? []) as $section) {
                $sid = (int)($section['id'] ?? 0);
                $answer = $answers[$sid] ?? null;
                $display = null;
                $notes = '';
                if ($answer) {
                    $options = null;
                    $raw = (string)$answer->raw_value;
                    if (($section['evaluation_type'] ?? '') === 'grade') {
                        $opts = json_decode((string)($section['evaluation_options'] ?? '[]'), true) ?: [];
                        foreach ($opts as $opt) {
                            if ((string)($opt['value'] ?? '') === $raw || (string)($opt['label'] ?? '') === $raw) { $display = (string)($opt['label'] ?? $raw); break; }
                        }
                        if ($display === null) { $display = $raw; }
                    } else {
                        $display = $raw;
                    }
                    $notes = (string)($answer->notes ?? '');
                }
                $sType = (string)($section['evaluation_type'] ?? '');
                $cls = $badgeClass($display);
                $badgeable = in_array($sType, ['grade', 'overall_grade', 'percentage', 'numeric', 'boolean', 'scale', 'multiple_choice'], true);
                if ($descriptiveCourse) {
                    // موظف داخل دورة (وصفي): عمودان فقط — المستوى يأخذ كامل العرض بما فيها ملاحظاته الصغيرة
                    $notesInner = trim($notes) !== '' ? '<div class="level-notes">' . nl2br(self::esc($notes)) . '</div>' : '';
                    $valueHtml = $display === null || $display === ''
                        ? '<span style="color:#cbd5e1;">—</span>'
                        : ($badgeable
                            ? '<span class="badge ' . $cls . '">' . self::esc($display) . '</span>'
                            : '<div class="value-plain">' . self::esc($display) . '</div>' . $notesInner);
                    $html .= '<tr><td>' . self::esc($section['section_name'] ?? '') . '</td>'
                        . '<td class="text-cell">' . $valueHtml . '</td></tr>';
                } else {
                    $html .= '<tr><td>' . self::esc($section['section_name'] ?? '') . '</td>'
                        . '<td class="center">' . ($display === null || $display === ''
                            ? '<span class="badge badge-na">—</span>'
                            : ($badgeable
                                ? '<span class="badge ' . $cls . '">' . self::esc($display) . '</span>'
                                : '<span class="value-plain">' . self::esc($display) . '</span>')) . '</td>'
                        . '<td class="notes-cell">' . (trim($notes) !== '' ? nl2br(self::esc($notes)) : '<span style="color:#cbd5e1;">—</span>') . '</td></tr>';
                }
            }
            $html .= '</tbody></table></div>';
        }

        // 4) ملاحظات ورأي المقيّم (اختياري — تُعرض فقط عند وجودها)
        $evaluatorNotes = trim((string)($evaluation->notes ?? ''));
        $sectionNumAfterCriteria = $sectionNum;
        if ($evaluatorNotes !== '') {
            $sectionNumAfterCriteria++;
            $html .= $this->buildAttachSectionHead($sectionNumAfterCriteria, 'ملاحظات ورأي المقيّم');
            $html .= '<div class="evaluator-notes-card"><div class="evaluator-notes-text">' . nl2br(self::esc($evaluatorNotes)) . '</div></div>';
        }

        // 5) بيانات القائم بالتقييم
        $sectionNum = $sectionNumAfterCriteria + 1;
        $evaluatorName = (string)($evaluation->evaluator_name ?? '');
        $evaluatorTitle = (string)($evaluation->evaluator_title ?? '');
        $html .= $this->buildAttachSectionHead($sectionNum, 'بيانات القائم بالتقييم');
        $html .= '<table class="evaluator"><tr>'
            . '<td><span class="prog-icon">' . $iconUserTie . '</span><span class="eval-lbl">الاسم</span><span class="eval-val">' . self::esc($evaluatorName !== '' ? $evaluatorName : 'غير محدد') . '</span></td>'
            . '<td><span class="prog-icon">' . $iconAward . '</span><span class="eval-lbl">الصفة</span><span class="eval-val">' . self::esc($evaluatorTitle !== '' ? $evaluatorTitle : '—') . '</span></td>'
            . '<td><span class="prog-icon">' . $iconCalendar . '</span><span class="eval-lbl">تاريخ التقييم</span><span class="eval-val" dir="ltr">' . self::esc($evaluationDate ? date('Y/m/d', strtotime((string)$evaluationDate)) : '—') . '</span></td>'
            . '</tr></table>';
        // — التوقيع
        $html .= '<table class="signature-area"><tr>'
            . '<td><div class="sig-line">توقيع المقيّم</div><div class="sig-sub">' . self::esc($evaluatorName) . '</div></td>'
            . '<td><div class="sig-line">توقيع مسؤول النظام</div><div class="sig-sub"></div></td>'
            . '<td><div class="sig-line">الختم الرسمي</div><div class="sig-sub" style="color:#94a3b8;">—</div></td>'
            . '</tr></table>';

        $html .= '</div>';
        return $html;
    }

    private function buildAttachSectionHead(int $number, string $title): string
    {
        return '<div class="attach-section-head"><span class="attach-section-num">' . (int)$number . '</span><span class="attach-section-title">' . self::esc($title) . '</span></div>';
    }

    private function getRecordScore(mixed $record): mixed
    {
        if ($this->recordHasKey($record, 'final_score')) {
            return $this->recordValue($record, 'final_score');
        }
        return $this->recordValue($record, 'grade_value');
    }

    private static function esc(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function addDocxAttachments(PhpWord $word, object $snapshot, array $brand): void
    {
        $data = $snapshot->snapshot_data;
        $records = $data['report']['records'] ?? [];
        $attachments = [];
        foreach ($records as $record) {
            $attachment = is_array($record) ? ($record['attachment'] ?? null) : ($record->attachment ?? null);
            if (!empty($attachment) && is_array($attachment)) {
                $attachments[] = $attachment;
            }
        }
        if ($attachments === []) {
            return;
        }
        $total = count($attachments);
        foreach (array_values($attachments) as $idx => $attachment) {
            $i = $idx + 1;
            $section = $word->addSection([
                'marginTop' => 900,
                'marginBottom' => 900,
                'marginLeft' => 900,
                'marginRight' => 900,
                'footerHeight' => 500,
            ]);
            $this->addDocxFooter($section, $brand);
            $this->addDocxHeader($section, $snapshot, $brand);

            $heading = $section->addTable([
                'width' => 100, 'unit' => 'pct', 'borderSize' => 0, 'cellMargin' => 50, 'bidiVisual' => true,
            ]);
            $heading->addRow();
            $heading->addCell(10100, ['bgColor' => '0c2823'])->addText(
                'مرفق ' . $i . ' من ' . $total,
                $this->docxFont(true, 12, '#ffffff'),
                $this->docxParagraph(Jc::RIGHT, 0)
            );

            $this->addDocxEmployeeBox($section, $attachment['employee'] ?? []);

            $criteria = $attachment['template']['criteria'] ?? [];
            $answers = [];
            foreach (($attachment['answers'] ?? []) as $answerRow) {
                if (is_array($answerRow) && isset($answerRow['section_id'])) {
                    $answers[$answerRow['section_id']] = $answerRow;
                }
            }
            foreach ($criteria as $criterion) {
                $section->addTextBreak(1);
                $section->addText(
                    (string)($criterion['criterion_name'] ?? ''),
                    $this->docxFont(true, 11, $brand['colors']['primary']),
                    $this->docxParagraph(Jc::RIGHT, 0)
                );
                $table = $section->addTable([
                    'width' => 100, 'unit' => 'pct', 'borderSize' => 4, 'borderColor' => 'e2ded4', 'cellMargin' => 50, 'bidiVisual' => true,
                ]);
                $table->addRow();
                foreach (['#', 'عنصر التقييم', 'المستوى', 'ملاحظات'] as $col => $colTitle) {
                    $table->addCell(($col === 0 ? 600 : ($col === 3 ? 3600 : 2700)), ['bgColor' => '0c2823'])->addText(
                        $colTitle,
                        $this->docxFont(true, 9, '#ffffff'),
                        $this->docxParagraph($col === 0 ? Jc::CENTER : Jc::RIGHT, 0)
                    );
                }
                $sectionsList = $criterion['sections'] ?? [];
                $counter = 0;
                foreach ($sectionsList as $sectionRow) {
                    $counter++;
                    $answer = $answers[$sectionRow['id'] ?? 0] ?? null;
                    $display = '—';
                    if ($answer) {
                        if (($sectionRow['evaluation_type'] ?? '') === 'grade') {
                            $opts = json_decode($sectionRow['evaluation_options'] ?? '[]', true);
                            foreach (($opts ?? []) as $opt) {
                                if ((string)($opt['value'] ?? '') === (string)($answer['raw_value'] ?? '') || (string)($opt['label'] ?? '') === (string)($answer['raw_value'] ?? '')) {
                                    $display = $opt['label'] ?? $answer['raw_value'];
                                    break;
                                }
                            }
                            if ($display === '—') { $display = $answer['raw_value'] ?? '—'; }
                        } else {
                            $display = $answer['raw_value'] ?? '—';
                        }
                    }
                    $notes = ($answer['notes'] ?? '') !== '' ? ($answer['notes'] ?? '') : '—';
                    $table->addRow();
                    $table->addCell(600, ['bgColor' => 'f5f5f5', 'valign' => 'center'])->addText((string)$counter, $this->docxFont(true, 9, '#0c2823'), $this->docxParagraph(Jc::CENTER, 0));
                    $table->addCell(2700, ['bgColor' => 'f5f5f5'])->addText((string)($sectionRow['section_name'] ?? ''), $this->docxFont(false, 9, '#1a1a1a'), $this->docxParagraph(Jc::RIGHT, 0));
                    $table->addCell(2700, ['bgColor' => 'f5f5f5'])->addText((string)$display, $this->docxFont(true, 9, '#0c2823'), $this->docxParagraph(Jc::CENTER, 0));
                    $table->addCell(3600, ['bgColor' => 'f5f5f5'])->addText((string)$notes, $this->docxFont(false, 8, '#444444'), $this->docxParagraph(Jc::RIGHT, 0));
                }
            }

            $this->addDocxSignatures($section, $brand);
        }
    }

    private function getBrand(): array
    {
        return require dirname(__DIR__) . '/Views/reports/styles/brand.php';
    }

    private function getLogoPath(): ?string
    {
        $path = $this->getBrand()['logo'];
        return is_file($path) ? $path : null;
    }

    private function captureOutput(callable $writer): string
    {
        ob_start();
        try { $writer(); return (string)ob_get_clean(); }
        catch (\Throwable $e) { ob_end_clean(); throw $e; }
    }

    private function setText(Worksheet $sheet, string $coordinate, mixed $value): void
    {
        $sheet->setCellValueExplicit($coordinate, (string)$value, DataType::TYPE_STRING);
    }
}
