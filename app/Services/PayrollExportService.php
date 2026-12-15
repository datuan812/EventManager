<?php

namespace App\Services;

use App\Models\PayrollPeriod;
use ZipArchive;

class PayrollExportService
{
    public function summary(PayrollPeriod $period): string
    {
        $period->load('records.employee');
        $rows = [['Kỳ công', $period->name], ['Trạng thái', $period->status === 'LOCKED' ? 'ĐÃ CHỐT' : 'CHƯA CHỐT / ĐỐI SOÁT'], [], ['Mã nhân viên', 'Họ tên', 'Tổng giờ đã duyệt', 'Giờ đã tính tiền', 'Tiền theo giờ', 'Bonus', 'Phụ cấp', 'Tổng tiền công', 'Trạng thái', 'Trạng thái thanh toán']];
        foreach ($period->records as $record) {
            $rows[] = [$record->employee?->code, $record->employee?->name, $record->approved_seconds / 3600, $record->calculated_seconds / 3600, $record->hourly_amount, $record->bonus_amount, $record->allowance_amount, $record->total_amount, $record->status, $record->payment_status];
        }

        return $this->write($period, $rows, 'Bang tien cong');
    }

    /** @param array<int, array<int, mixed>> $rows */
    private function write(PayrollPeriod $period, array $rows, string $sheet): string
    {
        $temp = tempnam(sys_get_temp_dir(), 'eventmanager-payroll-');
        $zip = new ZipArchive;
        $zip->open($temp, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="'.e($sheet).'" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $xml = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"/></sheetViews><sheetData>';
        foreach ($rows as $rowIndex => $row) {
            $xml .= '<row r="'.($rowIndex + 1).'">';
            foreach ($row as $column => $value) {
                $cell = $this->safe($value);
                $reference = chr(65 + $column).($rowIndex + 1);
                $xml .= is_numeric($cell) && $rowIndex > 0 ? '<c r="'.$reference.'"><v>'.$cell.'</v></c>' : '<c r="'.$reference.'" t="inlineStr"><is><t>'.e((string) $cell).'</t></is></c>';
            } $xml .= '</row>';
        }
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'</sheetData></worksheet>');
        $zip->close();

        return $temp;
    }

    private function safe(mixed $value): mixed
    {
        $value = (string) ($value ?? '');

        return in_array($value[0] ?? '', ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }
}
