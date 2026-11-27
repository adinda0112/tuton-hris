<?php

namespace App\Services;

use Phar;
use PharData;

class ReportSpreadsheet
{
    public function render(array $rows): string
    {
        $temporary = tempnam(sys_get_temp_dir(), 'tuton-report-');
        abort_if($temporary === false, 503);
        $path = $temporary.'.zip';
        try {
            $zip = new PharData($path, 0, null, Phar::ZIP);
            $zip['[Content_Types].xml'] = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>';
            $zip['_rels/.rels'] = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
            $zip['xl/workbook.xml'] = '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Kehadiran" sheetId="1" r:id="rId1"/></sheets></workbook>';
            $zip['xl/_rels/workbook.xml.rels'] = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>';
            $sheet = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="7" width="24" customWidth="1"/></cols><sheetData>';
            foreach ($rows as $i => $row) {
                $sheet .= '<row r="'.($i+1).'">';
                foreach ($row as $cell) {
                    $sheet .= is_int($cell) ? '<c><v>'.$cell.'</v></c>' :
                        '<c t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars(
                            preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/','',(string)$cell),
                            ENT_XML1|ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'
                        ).'</t></is></c>';
                }
                $sheet .= '</row>';
            }
            $zip['xl/worksheets/sheet1.xml'] = $sheet.'</sheetData></worksheet>';
            unset($zip);
            $contents = file_get_contents($path);
            abort_if($contents === false,503);
            return $contents;
        } finally {
            unset($zip);
            if (is_file($path)) unlink($path);
            unlink($temporary);
        }
    }
}