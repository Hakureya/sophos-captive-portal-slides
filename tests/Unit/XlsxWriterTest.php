<?php
namespace Tests\Unit;

use App\Support\StatsReport;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class XlsxWriterTest extends TestCase
{
    public function test_report_is_valid_zip_with_tables_and_text_is_never_a_formula(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'xl');
        StatsReport::build($path,
            ['from' => '2026-12-04', 'to' => '2026-12-10', 'days' => 7, 'generated' => 'x', 'views' => 5, 'unique' => 3],
            [['title' => '=HYPERLINK("http://x","y")', 'status' => 'Tayang', 'views' => 5, 'unique' => 3, 'total' => 9]],
            [['date' => '2026-12-10', 'title' => 'A', 'views' => 5, 'unique' => 3]],
            array_fill(0, 24, 1)
        );

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path));
        foreach (['xl/workbook.xml', 'xl/styles.xml', 'xl/sharedStrings.xml', 'xl/tables/table1.xml', 'xl/tables/table2.xml', 'xl/tables/table3.xml'] as $part) {
            $this->assertNotFalse($zip->locateName($part), "bagian $part hilang");
        }
        $this->assertStringContainsString('HYPERLINK', $zip->getFromName('xl/sharedStrings.xml'));      // disimpan sebagai teks
        $this->assertStringNotContainsString('HYPERLINK', $zip->getFromName('xl/worksheets/sheet1.xml')); // bukan rumus di sel
        $zip->close();
        unlink($path);
    }
}
