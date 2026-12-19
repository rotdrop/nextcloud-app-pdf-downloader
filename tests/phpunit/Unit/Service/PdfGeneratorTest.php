<?php
/**
 * Recursive PDF Downloader App for Nextcloud
 *
 * @author Claus-Justus Heine <himself@claus-justus-heine.de>
 * @copyright 2026 Claus-Justus Heine <himself@claus-justus-heine.de>
 * @license AGPL-3.0-or-later
 */

namespace OCA\PdfDownloader\Tests\Unit\Service;

use OCA\PdfDownloader\Service\PdfGenerator;

class PdfGeneratorTest extends PdfGenerationTestCase
{
  public function testFontListHasExpectedShape():void
  {
    $fonts = (new PdfGenerator)->getFonts();
    $this->assertNotEmpty($fonts);
    foreach ($fonts as $font) {
      foreach (['family', 'type', 'fontName', 'flags', 'fontHash'] as $key) {
        $this->assertArrayHasKey($key, $font);
      }
      $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $font['fontHash']);
    }
  }

  public function testFontsRequiredByTheAppAreAvailable():void
  {
    $families = array_column((new PdfGenerator)->getFonts(), 'family');
    $this->assertContains('dejavusansmono', $families, 'overlay default font');
    $this->assertContains('dejavusans', $families, 'error-page default font');
  }

  public function testFontFamiliesAreUnique():void
  {
    $fonts = (new PdfGenerator)->getFonts();
    $keys = array_map(fn($f) => $f['family'] . '/' . $f['fontName'], $fonts);
    $this->assertSame(count($keys), count(array_unique($keys)));
  }

  public function testLegacyFontNameWithStyleSuffixIsAccepted():void
  {
    $pdf = new PdfGenerator;
    $pdf->setFont('dejavusansB');
    $pdf->addPage();
    $pdf->writeHTML('<b>bold</b>');
    $data = $pdf->Output('x.pdf', 'S');
    $this->assertIsPdf($data);
    $fonts = $this->popplerTool('pdffonts', $data);
    if ($fonts !== null) {
      $this->assertMatchesRegularExpression('/DejaVuSans-?Bold/i', $fonts);
    }
  }
}
