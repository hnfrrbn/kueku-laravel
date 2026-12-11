<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class KuekuRevenueWorkbookExport
{
    private const COLOR_BROWN_BANNER = '4A2C2A';

    private const COLOR_TEXT_DARK = '3E2723';

    private const COLOR_CARD_CREAM = 'FDF8F2';

    private const COLOR_CARD_BORDER = 'E5D3C3';

    private const COLOR_ZEBRA = 'FAF4EC';

    private const COLOR_TOTAL_BG = 'F2E3D5';

    private const COLOR_QRIS_BADGE = 'FEF7E0';

    private const COLOR_QRIS_TEXT = '9A6700';

    private const COLOR_TRANSFER_BADGE = 'E8F0FE';

    private const COLOR_TRANSFER_TEXT = '1967D2';

    private const FORMAT_RUPIAH = '"Rp" #,##0';

    private const FORMAT_INTEGER = '#,##0';

    private const FORMAT_PERCENT = '0.0%';

    /**
     * Build the 4-sheet reconciliation Excel workbook using PhpSpreadsheet.
     *
     * @param  array<string, mixed>  $payload
     */
    public function buildSpreadsheet(array $payload): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('Kueku Dapur Ibu')
            ->setTitle('Laporan Penjualan & Rekonsiliasi QRIS vs Transfer Bank - Kueku')
            ->setSubject('Laporan Rekonsiliasi Penjualan');

        $spreadsheet->getDefaultStyle()
            ->getFont()
            ->setName('Calibri')
            ->setSize(10)
            ->getColor()
            ->setRGB(self::COLOR_TEXT_DARK);

        $reports = $payload['reports'] ?? [];
        $summary = $payload['summary'] ?? [];
        $settings = $payload['settings'] ?? [];

        $orderRows = array_values($reports['all_orders'] ?? []);
        $dailyRows = array_values($reports['daily'] ?? []);
        $monthlyRows = array_values($reports['monthly'] ?? []);
        $yearlyRows = array_values($reports['yearly'] ?? []);

        $detailStartRow = 9;
        $detailEndRow = count($orderRows) > 0
            ? $detailStartRow + count($orderRows) - 1
            : $detailStartRow;

        $dailySheet = $spreadsheet->getActiveSheet();
        $this->buildDailySheet($dailySheet, $dailyRows, $detailStartRow, $detailEndRow, $summary);

        $monthlySheet = $spreadsheet->createSheet();
        $this->buildMonthlySheet($monthlySheet, $monthlyRows, $detailStartRow, $detailEndRow, $summary);

        $yearlySheet = $spreadsheet->createSheet();
        $this->buildYearlySheet($yearlySheet, $yearlyRows, $detailStartRow, $detailEndRow, $summary);

        $detailSheet = $spreadsheet->createSheet();
        $this->buildDetailSheet($detailSheet, $orderRows, $summary, $settings);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Stream the generated workbook as a downloadable .xlsx file.
     *
     * @param  array<string, mixed>  $payload
     */
    public function writeToOutput(array $payload): void
    {
        $spreadsheet = $this->buildSpreadsheet($payload);
        $writer = new Xlsx($spreadsheet);
        $writer->setIncludeCharts(true);
        $writer->save('php://output');
    }

    /**
     * Write the dark brown title banner (rows 1-2) and 4 cream KPI summary cards (rows 4-6).
     *
     * @param  array<string, mixed>  $summary
     * @param  array{totalFormula: string, qrisFormula: string, qrisPctFormula: string, transferFormula: string, transferPctFormula: string, ordersFormula: string, itemsFormula: string}  $kpi
     */
    private function applyBannerAndKpiCards(
        Worksheet $sheet,
        string $lastCol,
        string $subtitleText,
        array $summary,
        array $kpi,
        bool $wideLayout
    ): void {
        $periodLabel = (string) ($summary['selected_month_label'] ?? date('F Y'));
        $printedLabel = (string) ($summary['today_date_label'] ?? date('d M Y'));

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A1', 'LAPORAN PENJUALAN & REKONSILIASI KUEKU • DAPUR IBU');
        $sheet->setCellValue('A2', "{$subtitleText} | Periode Aktif: {$periodLabel} | Dicetak: {$printedLabel} WIB");

        $sheet->getStyle("A1:{$lastCol}2")->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::COLOR_BROWN_BANNER],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'indent' => 1,
            ],
        ]);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB(self::COLOR_TOTAL_BG);

        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getRowDimension(2)->setRowHeight(19);
        $sheet->getRowDimension(3)->setRowHeight(8);
        $sheet->getRowDimension(4)->setRowHeight(18);
        $sheet->getRowDimension(5)->setRowHeight(22);
        $sheet->getRowDimension(6)->setRowHeight(18);
        $sheet->getRowDimension(7)->setRowHeight(8);

        if ($wideLayout) {
            // Layout across A..K for Detail Pesanan
            $cards = [
                ['range' => 'A4:C6', 'head' => 'A4:C4', 'mid' => 'A5:C5', 'footLabel' => 'A6:C6', 'footVal' => null, 'title' => 'Total Semua Penghasilan', 'val' => $kpi['totalFormula'], 'fmt' => self::FORMAT_RUPIAH, 'sub' => 'Pesanan Terkonfirmasi', 'subVal' => null, 'subFmt' => null],
                ['range' => 'D4:E6', 'head' => 'D4:E4', 'mid' => 'D5:E5', 'footLabel' => 'D6', 'footVal' => 'E6', 'title' => 'Masuk via QRIS', 'val' => $kpi['qrisFormula'], 'fmt' => self::FORMAT_RUPIAH, 'sub' => 'Porsi QRIS:', 'subVal' => $kpi['qrisPctFormula'], 'subFmt' => self::FORMAT_PERCENT],
                ['range' => 'F4:H6', 'head' => 'F4:H4', 'mid' => 'F5:H5', 'footLabel' => 'F6:G6', 'footVal' => 'H6', 'title' => 'Masuk via Transfer Bank', 'val' => $kpi['transferFormula'], 'fmt' => self::FORMAT_RUPIAH, 'sub' => 'Porsi Transfer:', 'subVal' => $kpi['transferPctFormula'], 'subFmt' => self::FORMAT_PERCENT],
                ['range' => 'I4:K6', 'head' => 'I4:K4', 'mid' => 'I5:K5', 'footLabel' => 'I6:K6', 'footVal' => null, 'title' => 'Total Pesanan & Kue Terjual', 'val' => $kpi['ordersFormula'], 'fmt' => '#,##0" Pesanan"', 'sub' => $kpi['itemsFormula'], 'subVal' => null, 'subFmt' => '#,##0" Kue"'],
            ];
        } else {
            // Layout across A..F for Rekap Harian, Rekap Bulanan, Rekap Tahunan
            $cards = [
                ['range' => 'A4:A6', 'head' => 'A4', 'mid' => 'A5', 'footLabel' => 'A6', 'footVal' => null, 'title' => 'Total Semua Penghasilan', 'val' => $kpi['totalFormula'], 'fmt' => self::FORMAT_RUPIAH, 'sub' => '100% Akumulasi Terkonfirmasi', 'subVal' => null, 'subFmt' => null],
                ['range' => 'B4:C6', 'head' => 'B4:C4', 'mid' => 'B5:C5', 'footLabel' => 'B6', 'footVal' => 'C6', 'title' => 'Masuk via QRIS', 'val' => $kpi['qrisFormula'], 'fmt' => self::FORMAT_RUPIAH, 'sub' => 'Porsi QRIS:', 'subVal' => $kpi['qrisPctFormula'], 'subFmt' => self::FORMAT_PERCENT],
                ['range' => 'D4:E6', 'head' => 'D4:E4', 'mid' => 'D5:E5', 'footLabel' => 'D6', 'footVal' => 'E6', 'title' => 'Masuk via Transfer Bank', 'val' => $kpi['transferFormula'], 'fmt' => self::FORMAT_RUPIAH, 'sub' => 'Porsi Transfer:', 'subVal' => $kpi['transferPctFormula'], 'subFmt' => self::FORMAT_PERCENT],
                ['range' => 'F4:F6', 'head' => 'F4', 'mid' => 'F5', 'footLabel' => 'F6', 'footVal' => null, 'title' => 'Total Pesanan & Kue Terjual', 'val' => $kpi['ordersFormula'], 'fmt' => '#,##0" Pesanan"', 'sub' => $kpi['itemsFormula'], 'subVal' => null, 'subFmt' => '#,##0" Kue"'],
            ];
        }

        foreach ($cards as $card) {
            foreach (['head', 'mid', 'footLabel'] as $part) {
                $target = $card[$part];
                if ($target !== null && str_contains($target, ':')) {
                    $sheet->mergeCells($target);
                }
            }

            $headStart = explode(':', $card['head'])[0];
            $midStart = explode(':', $card['mid'])[0];
            $footStart = explode(':', $card['footLabel'])[0];

            $sheet->setCellValue($headStart, $card['title']);
            $sheet->setCellValue($midStart, $card['val']);
            $sheet->setCellValue($footStart, $card['sub']);

            $sheet->getStyle($card['range'])->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => self::COLOR_CARD_CREAM],
                ],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_CARD_BORDER]],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_CARD_BORDER]],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_CARD_BORDER]],
                    'left' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => self::COLOR_BROWN_BANNER]],
                ],
            ]);

            $sheet->getStyle($card['head'])->applyFromArray([
                'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '795548']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            ]);
            $sheet->getStyle($card['mid'])->applyFromArray([
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => self::COLOR_TEXT_DARK]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            ]);
            $sheet->getStyle($midStart)->getNumberFormat()->setFormatCode($card['fmt']);

            $sheet->getStyle($card['footLabel'])->applyFromArray([
                'font' => ['size' => 9, 'bold' => $card['subFmt'] !== null, 'color' => ['rgb' => '5D4037']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            ]);
            if ($card['subFmt'] !== null && $card['footVal'] === null) {
                $sheet->getStyle($footStart)->getNumberFormat()->setFormatCode($card['subFmt']);
            }
            if ($card['footVal'] !== null) {
                $sheet->setCellValue($card['footVal'], $card['subVal']);
                $sheet->getStyle($card['footVal'])->applyFromArray([
                    'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => self::COLOR_BROWN_BANNER]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle($card['footVal'])->getNumberFormat()->setFormatCode((string) $card['subFmt']);
            }
        }
    }

    /**
     * Build Sheet 1: Rekap Harian (synchronized with Detail Pesanan via SUMIFS/COUNTIFS).
     *
     * @param  list<array<string, mixed>>  $dailyRows
     * @param  array<string, mixed>  $summary
     */
    private function buildDailySheet(
        Worksheet $sheet,
        array $dailyRows,
        int $detailStartRow,
        int $detailEndRow,
        array $summary
    ): void {
        $sheet->setTitle('Rekap Harian');
        $sheet->setShowGridlines(true);

        $rowCount = count($dailyRows);
        $dataStart = 9;
        $dataEnd = $rowCount > 0 ? $dataStart + $rowCount - 1 : $dataStart;
        $totalRow = $dataEnd + 1;

        $this->applyBannerAndKpiCards($sheet, 'F', 'Rekapitulasi Pendapatan Harian Berdasarkan Tanggal Ambil', $summary, [
            'totalFormula' => "=F{$totalRow}",
            'qrisFormula' => "=D{$totalRow}",
            'qrisPctFormula' => '=IFERROR(B5/A5,0)',
            'transferFormula' => "=E{$totalRow}",
            'transferPctFormula' => '=IFERROR(D5/A5,0)',
            'ordersFormula' => "=B{$totalRow}",
            'itemsFormula' => "=C{$totalRow}",
        ], false);

        $headers = ['Tanggal', 'Jumlah Pesanan', 'Kue Terjual', 'Pemasukan QRIS', 'Pemasukan Transfer Bank', 'Total Penghasilan'];
        $sheet->fromArray($headers, null, 'A8');
        $this->styleTableHeader($sheet, 'A8:F8');

        $detailRef = "'Detail Pesanan'";
        if ($rowCount === 0) {
            $sheet->setCellValue("A{$dataStart}", 'Belum ada transaksi');
            for ($c = 'B'; $c <= 'F'; $c++) {
                $sheet->setCellValue("{$c}{$dataStart}", 0);
            }
        } else {
            foreach ($dailyRows as $idx => $row) {
                $r = $dataStart + $idx;
                $excelDate = ExcelDate::stringToExcel((string) $row['date']);
                $sheet->setCellValue("A{$r}", $excelDate !== false ? $excelDate : (string) $row['date_label']);
                $sheet->setCellValue("B{$r}", "=COUNTIFS({$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},A{$r},{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Menunggu Bayar\",{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Dibatalkan\")");
                $sheet->setCellValue("C{$r}", "=SUMIFS({$detailRef}!\$F\${$detailStartRow}:\$F\${$detailEndRow},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},A{$r},{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Menunggu Bayar\",{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Dibatalkan\")");
                $sheet->setCellValue("D{$r}", "=SUMIFS({$detailRef}!\$H\${$detailStartRow}:\$H\${$detailEndRow},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},A{$r},{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Menunggu Bayar\",{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Dibatalkan\")");
                $sheet->setCellValue("E{$r}", "=SUMIFS({$detailRef}!\$I\${$detailStartRow}:\$I\${$detailEndRow},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},A{$r},{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Menunggu Bayar\",{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Dibatalkan\")");
                $sheet->setCellValue("F{$r}", "=SUM(D{$r}:E{$r})");

                if ($excelDate !== false) {
                    $sheet->getStyle("A{$r}")->getNumberFormat()->setFormatCode('dd mmm yyyy');
                }
                $this->styleRekapDataRow($sheet, $r, $idx % 2 === 1);
            }
        }

        $this->writeTotalRow($sheet, $totalRow, $dataStart, $dataEnd, 'A', 'F');

        // 3-point bank reconciliation guide box below Rekap Harian
        $guideStart = $totalRow + 2;
        $guides = [
            'PANDUAN SINGKAT REKONSILIASI MUTASI REKENING (3 LANGKAH):',
            '1. Bandingkan kolom "Pemasukan QRIS" (ditandai kuning lembut pada tab Detail Pesanan) dengan rincian settlement merchant QRIS Kueku Dapur Ibu.',
            '2. Bandingkan kolom "Pemasukan Transfer Bank" (ditandai biru lembut pada tab Detail Pesanan) dengan mutasi kredit rekening bank toko.',
            '3. Pesanan berstatus "Menunggu Bayar" atau "Dibatalkan" otomatis dihitung Rp 0 agar nominal laporan hanya mencerminkan pembayaran masuk yang sah.',
        ];
        foreach ($guides as $offset => $line) {
            $gr = $guideStart + $offset;
            $sheet->mergeCells("A{$gr}:F{$gr}");
            $sheet->setCellValue("A{$gr}", $line);
            $sheet->getRowDimension($gr)->setRowHeight($offset === 0 ? 22 : 20);
        }
        $guideEnd = $guideStart + 3;
        $sheet->getStyle("A{$guideStart}:F{$guideEnd}")->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::COLOR_CARD_CREAM],
            ],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_CARD_BORDER]],
                'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_CARD_BORDER]],
                'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_CARD_BORDER]],
                'left' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => self::COLOR_BROWN_BANNER]],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
                'indent' => 1,
            ],
        ]);
        $sheet->getStyle("A{$guideStart}")->getFont()->setBold(true)->setSize(10)->getColor()->setRGB(self::COLOR_BROWN_BANNER);

        $this->setStandardRekapColumnWidths($sheet);
        $sheet->freezePane('A9');
    }

    /**
     * Build Sheet 2: Rekap Bulanan with SUMIFS sync and a Stacked BarChart.
     *
     * @param  list<array<string, mixed>>  $monthlyRows
     * @param  array<string, mixed>  $summary
     */
    private function buildMonthlySheet(
        Worksheet $sheet,
        array $monthlyRows,
        int $detailStartRow,
        int $detailEndRow,
        array $summary
    ): void {
        $sheet->setTitle('Rekap Bulanan');
        $sheet->setShowGridlines(true);

        $dataStart = 9;
        $rowCount = count($monthlyRows);
        $dataEnd = $rowCount > 0 ? $dataStart + $rowCount - 1 : $dataStart;
        $totalRow = $dataEnd + 1;

        $this->applyBannerAndKpiCards($sheet, 'F', 'Rekapitulasi Pendapatan Bulanan & Perbandingan QRIS vs Transfer Bank', $summary, [
            'totalFormula' => "=F{$totalRow}",
            'qrisFormula' => "=D{$totalRow}",
            'qrisPctFormula' => '=IFERROR(B5/A5,0)',
            'transferFormula' => "=E{$totalRow}",
            'transferPctFormula' => '=IFERROR(D5/A5,0)',
            'ordersFormula' => "=B{$totalRow}",
            'itemsFormula' => "=C{$totalRow}",
        ], false);

        $headers = ['Bulan', 'Jumlah Pesanan', 'Kue Terjual', 'Pemasukan QRIS', 'Pemasukan Transfer Bank', 'Total Penghasilan'];
        $sheet->fromArray($headers, null, 'A8');
        $this->styleTableHeader($sheet, 'A8:F8');

        $detailRef = "'Detail Pesanan'";
        foreach ($monthlyRows as $idx => $row) {
            $r = $dataStart + $idx;
            $monthFirstDay = ((string) $row['month']).'-01';
            $excelDate = ExcelDate::stringToExcel($monthFirstDay);

            $sheet->setCellValue("A{$r}", $excelDate !== false ? $excelDate : (string) $row['month_label']);
            $sheet->setCellValue("B{$r}", "=COUNTIFS({$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\">=\"&A{$r},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\"<=\"&EOMONTH(A{$r},0),{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Menunggu Bayar\",{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Dibatalkan\")");
            $sheet->setCellValue("C{$r}", "=SUMIFS({$detailRef}!\$F\${$detailStartRow}:\$F\${$detailEndRow},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\">=\"&A{$r},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\"<=\"&EOMONTH(A{$r},0),{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Menunggu Bayar\",{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Dibatalkan\")");
            $sheet->setCellValue("D{$r}", "=SUMIFS({$detailRef}!\$H\${$detailStartRow}:\$H\${$detailEndRow},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\">=\"&A{$r},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\"<=\"&EOMONTH(A{$r},0),{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Menunggu Bayar\",{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Dibatalkan\")");
            $sheet->setCellValue("E{$r}", "=SUMIFS({$detailRef}!\$I\${$detailStartRow}:\$I\${$detailEndRow},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\">=\"&A{$r},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\"<=\"&EOMONTH(A{$r},0),{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Menunggu Bayar\",{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Dibatalkan\")");
            $sheet->setCellValue("F{$r}", "=SUM(D{$r}:E{$r})");

            if ($excelDate !== false) {
                $sheet->getStyle("A{$r}")->getNumberFormat()->setFormatCode('mmm yyyy');
            }
            $this->styleRekapDataRow($sheet, $r, $idx % 2 === 1);
        }

        $this->writeTotalRow($sheet, $totalRow, $dataStart, $dataEnd, 'A', 'F');

        // Stacked BarChart comparing QRIS vs Transfer Bank per month
        if ($rowCount > 0) {
            $sheetRef = "'Rekap Bulanan'";
            $labels = [
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "{$sheetRef}!\$D\$8", null, 1),
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "{$sheetRef}!\$E\$8", null, 1),
            ];
            $categories = [
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "{$sheetRef}!\$A\${$dataStart}:\$A\${$dataEnd}", null, $rowCount),
            ];
            $values = [
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "{$sheetRef}!\$D\${$dataStart}:\$D\${$dataEnd}", null, $rowCount, [], null, 'D97706'),
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "{$sheetRef}!\$E\${$dataStart}:\$E\${$dataEnd}", null, $rowCount, [], null, '2563EB'),
            ];

            $series = new DataSeries(
                DataSeries::TYPE_BARCHART,
                DataSeries::GROUPING_STACKED,
                range(0, count($values) - 1),
                $labels,
                $categories,
                $values,
                DataSeries::DIRECTION_COL
            );

            $plotArea = new PlotArea(null, [$series]);
            $legend = new Legend(Legend::POSITION_BOTTOM, null, false);
            $chartTitle = new Title('Perbandingan Pemasukan QRIS vs Transfer Bank per Bulan');
            $yAxisTitle = new Title('Pemasukan (Rp)');

            $chart = new Chart(
                'qris_vs_transfer_chart',
                $chartTitle,
                $legend,
                $plotArea,
                true,
                DataSeries::EMPTY_AS_ZERO,
                null,
                $yAxisTitle
            );
            $chart->setTopLeftPosition('A'.($totalRow + 2));
            $chart->setBottomRightPosition('F'.($totalRow + 19));

            $sheet->addChart($chart);
        }

        $this->setStandardRekapColumnWidths($sheet);
        $sheet->freezePane('A9');
    }

    /**
     * Build Sheet 3: Rekap Tahunan (synchronized with Detail Pesanan via SUMIFS/COUNTIFS).
     *
     * @param  list<array<string, mixed>>  $yearlyRows
     * @param  array<string, mixed>  $summary
     */
    private function buildYearlySheet(
        Worksheet $sheet,
        array $yearlyRows,
        int $detailStartRow,
        int $detailEndRow,
        array $summary
    ): void {
        $sheet->setTitle('Rekap Tahunan');
        $sheet->setShowGridlines(true);

        $dataStart = 9;
        $rowCount = count($yearlyRows);
        $dataEnd = $rowCount > 0 ? $dataStart + $rowCount - 1 : $dataStart;
        $totalRow = $dataEnd + 1;

        $this->applyBannerAndKpiCards($sheet, 'F', 'Rekapitulasi Pendapatan Tahunan & Ringkasan Pembayaran', $summary, [
            'totalFormula' => "=F{$totalRow}",
            'qrisFormula' => "=D{$totalRow}",
            'qrisPctFormula' => '=IFERROR(B5/A5,0)',
            'transferFormula' => "=E{$totalRow}",
            'transferPctFormula' => '=IFERROR(D5/A5,0)',
            'ordersFormula' => "=B{$totalRow}",
            'itemsFormula' => "=C{$totalRow}",
        ], false);

        $headers = ['Tahun', 'Jumlah Pesanan', 'Kue Terjual', 'Pemasukan QRIS', 'Pemasukan Transfer Bank', 'Total Penghasilan'];
        $sheet->fromArray($headers, null, 'A8');
        $this->styleTableHeader($sheet, 'A8:F8');

        $detailRef = "'Detail Pesanan'";
        foreach ($yearlyRows as $idx => $row) {
            $r = $dataStart + $idx;
            $yearInt = (int) $row['year'];

            $sheet->setCellValue("A{$r}", $yearInt);
            $sheet->setCellValue("B{$r}", "=COUNTIFS({$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\">=\"&DATE(A{$r},1,1),{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\"<=\"&DATE(A{$r},12,31),{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Menunggu Bayar\",{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Dibatalkan\")");
            $sheet->setCellValue("C{$r}", "=SUMIFS({$detailRef}!\$F\${$detailStartRow}:\$F\${$detailEndRow},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\">=\"&DATE(A{$r},1,1),{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\"<=\"&DATE(A{$r},12,31),{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Menunggu Bayar\",{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Dibatalkan\")");
            $sheet->setCellValue("D{$r}", "=SUMIFS({$detailRef}!\$H\${$detailStartRow}:\$H\${$detailEndRow},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\">=\"&DATE(A{$r},1,1),{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\"<=\"&DATE(A{$r},12,31),{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Menunggu Bayar\",{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Dibatalkan\")");
            $sheet->setCellValue("E{$r}", "=SUMIFS({$detailRef}!\$I\${$detailStartRow}:\$I\${$detailEndRow},{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\">=\"&DATE(A{$r},1,1),{$detailRef}!\$C\${$detailStartRow}:\$C\${$detailEndRow},\"<=\"&DATE(A{$r},12,31),{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Menunggu Bayar\",{$detailRef}!\$K\${$detailStartRow}:\$K\${$detailEndRow},\"<>Dibatalkan\")");
            $sheet->setCellValue("F{$r}", "=SUM(D{$r}:E{$r})");

            $sheet->getStyle("A{$r}")->getNumberFormat()->setFormatCode('0');
            $this->styleRekapDataRow($sheet, $r, $idx % 2 === 1);
        }

        $this->writeTotalRow($sheet, $totalRow, $dataStart, $dataEnd, 'A', 'F');
        $this->setStandardRekapColumnWidths($sheet);
        $sheet->freezePane('A9');
    }

    /**
     * Build Sheet 4: Detail Pesanan (Master sheet with =IF(...) payment split, badges, AutoFilter, Freeze Panes).
     *
     * @param  list<array<string, mixed>>  $orderRows
     * @param  array<string, mixed>  $summary
     * @param  array<string, mixed>  $settings
     */
    private function buildDetailSheet(
        Worksheet $sheet,
        array $orderRows,
        array $summary,
        array $settings
    ): void {
        $sheet->setTitle('Detail Pesanan');
        $sheet->setShowGridlines(true);

        $dataStart = 9;
        $rowCount = count($orderRows);
        $dataEnd = $rowCount > 0 ? $dataStart + $rowCount - 1 : $dataStart;
        $totalRow = $dataEnd + 1;

        $this->applyBannerAndKpiCards($sheet, 'K', 'Rincian Lengkap Seluruh Pesanan & Pemisahan Masuk QRIS / Transfer Bank', $summary, [
            'totalFormula' => "=H{$totalRow}+I{$totalRow}",
            'qrisFormula' => "=H{$totalRow}",
            'qrisPctFormula' => '=IFERROR(D5/A5,0)',
            'transferFormula' => "=I{$totalRow}",
            'transferPctFormula' => '=IFERROR(F5/A5,0)',
            'ordersFormula' => "=COUNTIFS(K{$dataStart}:K{$dataEnd},\"<>Menunggu Bayar\",K{$dataStart}:K{$dataEnd},\"<>Dibatalkan\")",
            'itemsFormula' => "=F{$totalRow}",
        ], true);

        $headers = [
            'No',
            'Kode Pesanan',
            'Tanggal Ambil',
            'Nama Pemesan',
            'Rincian Menu & Varian Kue',
            'Jumlah Kue',
            'Metode Bayar',
            'Pemasukan QRIS',
            'Pemasukan Transfer Bank',
            'Total Bayar',
            'Status',
        ];
        $sheet->fromArray($headers, null, 'A8');
        $this->styleTableHeader($sheet, 'A8:K8');

        $bankName = (string) ($settings['bank_name'] ?? 'SeaBank');

        if ($rowCount === 0) {
            $sheet->setCellValue("A{$dataStart}", 1);
            $sheet->setCellValue("B{$dataStart}", '-');
            $sheet->setCellValue("C{$dataStart}", ExcelDate::PHPToExcel(time()));
            $sheet->setCellValue("D{$dataStart}", 'Belum ada pesanan');
            $sheet->setCellValue("E{$dataStart}", '-');
            $sheet->setCellValue("F{$dataStart}", 0);
            $sheet->setCellValue("G{$dataStart}", 'QRIS');
            $sheet->setCellValue("H{$dataStart}", 0);
            $sheet->setCellValue("I{$dataStart}", 0);
            $sheet->setCellValue("J{$dataStart}", 0);
            $sheet->setCellValue("K{$dataStart}", 'Dibatalkan');
        } else {
            foreach ($orderRows as $idx => $row) {
                $r = $dataStart + $idx;
                $isQris = (bool) ($row['is_qris'] ?? (strtoupper((string) ($row['payment_method'] ?? '')) === 'QRIS'));
                $methodBadgeText = $isQris ? 'QRIS' : "Transfer {$bankName}";
                $pickupIso = (string) ($row['delivery_date'] ?? $row['order_date'] ?? date('Y-m-d'));
                $excelDate = ExcelDate::stringToExcel($pickupIso);

                $sheet->setCellValue("A{$r}", $idx + 1);
                $sheet->setCellValue("B{$r}", (string) $row['order_code']);
                $sheet->setCellValue("C{$r}", $excelDate !== false ? $excelDate : $pickupIso);
                $sheet->setCellValue("D{$r}", (string) $row['customer_name']);
                $sheet->setCellValue("E{$r}", (string) $row['items_summary']);
                $sheet->setCellValue("F{$r}", (int) ($row['items_count'] ?? 1));
                $sheet->setCellValue("G{$r}", $methodBadgeText);
                $sheet->setCellValue("H{$r}", "=IF(OR(K{$r}=\"Menunggu Bayar\",K{$r}=\"Dibatalkan\"),0,IF(G{$r}=\"QRIS\",J{$r},0))");
                $sheet->setCellValue("I{$r}", "=IF(OR(K{$r}=\"Menunggu Bayar\",K{$r}=\"Dibatalkan\"),0,IF(G{$r}<>\"QRIS\",J{$r},0))");
                $sheet->setCellValue("J{$r}", (int) $row['total_amount']);
                $sheet->setCellValue("K{$r}", (string) $row['status']);

                $rowBg = ($idx % 2 === 1) ? self::COLOR_ZEBRA : 'FFFFFF';
                $sheet->getStyle("A{$r}:K{$r}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rowBg]],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_CARD_BORDER]]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);

                if ($excelDate !== false) {
                    $sheet->getStyle("C{$r}")->getNumberFormat()->setFormatCode('dd mmm yyyy');
                }
                $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$r}")->getFont()->setBold(true);
                $sheet->getStyle("C{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$r}")->getAlignment()->setWrapText(true);

                $sheet->getStyle("F{$r}")->getNumberFormat()->setFormatCode(self::FORMAT_INTEGER);
                $sheet->getStyle("F{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->getStyle("G{$r}")->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $isQris ? self::COLOR_QRIS_BADGE : self::COLOR_TRANSFER_BADGE],
                    ],
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => $isQris ? self::COLOR_QRIS_TEXT : self::COLOR_TRANSFER_TEXT],
                    ],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                $sheet->getStyle("H{$r}:J{$r}")->getNumberFormat()->setFormatCode(self::FORMAT_RUPIAH);
                $sheet->getStyle("H{$r}:J{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("J{$r}")->getFont()->setBold(true);
                $sheet->getStyle("K{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getRowDimension($r)->setRowHeight(22);
            }
        }

        // Total row at bottom of Detail Pesanan
        $sheet->mergeCells("A{$totalRow}:E{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL KESELURUHAN');
        $sheet->setCellValue("F{$totalRow}", "=SUMIFS(F{$dataStart}:F{$dataEnd},K{$dataStart}:K{$dataEnd},\"<>Menunggu Bayar\",K{$dataStart}:K{$dataEnd},\"<>Dibatalkan\")");
        $sheet->setCellValue("G{$totalRow}", '-');
        $sheet->setCellValue("H{$totalRow}", "=SUM(H{$dataStart}:H{$dataEnd})");
        $sheet->setCellValue("I{$totalRow}", "=SUM(I{$dataStart}:I{$dataEnd})");
        $sheet->setCellValue("J{$totalRow}", "=SUMIFS(J{$dataStart}:J{$dataEnd},K{$dataStart}:K{$dataEnd},\"<>Menunggu Bayar\",K{$dataStart}:K{$dataEnd},\"<>Dibatalkan\")");
        $sheet->setCellValue("K{$totalRow}", 'Terkonfirmasi');

        $sheet->getStyle("A{$totalRow}:K{$totalRow}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_TOTAL_BG]],
            'font' => ['bold' => true, 'color' => ['rgb' => self::COLOR_TEXT_DARK]],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BROWN_BANNER]],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => self::COLOR_BROWN_BANNER]],
                'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_CARD_BORDER]],
                'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_CARD_BORDER]],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        $sheet->getStyle("F{$totalRow}")->getNumberFormat()->setFormatCode(self::FORMAT_INTEGER);
        $sheet->getStyle("F{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("G{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("H{$totalRow}:J{$totalRow}")->getNumberFormat()->setFormatCode(self::FORMAT_RUPIAH);
        $sheet->getStyle("H{$totalRow}:J{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("K{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension($totalRow)->setRowHeight(24);

        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(17);
        $sheet->getColumnDimension('C')->setWidth(15);
        $sheet->getColumnDimension('D')->setWidth(24);
        $sheet->getColumnDimension('E')->setWidth(46);
        $sheet->getColumnDimension('F')->setWidth(13);
        $sheet->getColumnDimension('G')->setWidth(18);
        $sheet->getColumnDimension('H')->setWidth(20);
        $sheet->getColumnDimension('I')->setWidth(24);
        $sheet->getColumnDimension('J')->setWidth(20);
        $sheet->getColumnDimension('K')->setWidth(22);

        $sheet->setAutoFilter("A8:K{$dataEnd}");
        $sheet->freezePane('A9');
    }

    private function styleTableHeader(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_BROWN_BANNER]],
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '6D4C41']]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension(8)->setRowHeight(26);
    }

    private function styleRekapDataRow(Worksheet $sheet, int $rowNum, bool $isEvenRow): void
    {
        $bg = $isEvenRow ? self::COLOR_ZEBRA : 'FFFFFF';
        $sheet->getStyle("A{$rowNum}:F{$rowNum}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_CARD_BORDER]]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);
        $sheet->getStyle("B{$rowNum}:C{$rowNum}")->getNumberFormat()->setFormatCode(self::FORMAT_INTEGER);
        $sheet->getStyle("B{$rowNum}:C{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("D{$rowNum}:F{$rowNum}")->getNumberFormat()->setFormatCode(self::FORMAT_RUPIAH);
        $sheet->getStyle("D{$rowNum}:F{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("F{$rowNum}")->getFont()->setBold(true);
        $sheet->getRowDimension($rowNum)->setRowHeight(21);
    }

    private function writeTotalRow(
        Worksheet $sheet,
        int $totalRow,
        int $dataStart,
        int $dataEnd,
        string $firstCol,
        string $lastCol
    ): void {
        $sheet->setCellValue("{$firstCol}{$totalRow}", 'TOTAL KESELURUHAN');
        $sheet->setCellValue("B{$totalRow}", "=SUM(B{$dataStart}:B{$dataEnd})");
        $sheet->setCellValue("C{$totalRow}", "=SUM(C{$dataStart}:C{$dataEnd})");
        $sheet->setCellValue("D{$totalRow}", "=SUM(D{$dataStart}:D{$dataEnd})");
        $sheet->setCellValue("E{$totalRow}", "=SUM(E{$dataStart}:E{$dataEnd})");
        $sheet->setCellValue("{$lastCol}{$totalRow}", "=SUM({$lastCol}{$dataStart}:{$lastCol}{$dataEnd})");

        $sheet->getStyle("{$firstCol}{$totalRow}:{$lastCol}{$totalRow}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_TOTAL_BG]],
            'font' => ['bold' => true, 'color' => ['rgb' => self::COLOR_TEXT_DARK]],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BROWN_BANNER]],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => self::COLOR_BROWN_BANNER]],
                'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_CARD_BORDER]],
                'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_CARD_BORDER]],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("B{$totalRow}:C{$totalRow}")->getNumberFormat()->setFormatCode(self::FORMAT_INTEGER);
        $sheet->getStyle("B{$totalRow}:C{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("D{$totalRow}:F{$totalRow}")->getNumberFormat()->setFormatCode(self::FORMAT_RUPIAH);
        $sheet->getStyle("D{$totalRow}:F{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($totalRow)->setRowHeight(24);
    }

    private function setStandardRekapColumnWidths(Worksheet $sheet): void
    {
        $sheet->getColumnDimension('A')->setWidth(27);
        $sheet->getColumnDimension('B')->setWidth(18);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(23);
        $sheet->getColumnDimension('E')->setWidth(25);
        $sheet->getColumnDimension('F')->setWidth(26);
    }
}
