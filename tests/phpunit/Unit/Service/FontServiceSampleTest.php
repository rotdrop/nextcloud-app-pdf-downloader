<?php
/**
 * Recursive PDF Downloader App for Nextcloud
 *
 * @author Claus-Justus Heine <himself@claus-justus-heine.de>
 * @copyright 2026 Claus-Justus Heine <himself@claus-justus-heine.de>
 * @license AGPL-3.0-or-later
 */

namespace OCA\PdfDownloader\Tests\Unit\Service;

use OCA\PdfDownloader\Service\FontService;

class FontServiceSampleTest extends PdfGenerationTestCase
{
  public function testSamplePdfIsSinglePageAndContainsText():void
  {
    $service = $this->newWithoutConstructor(FontService::class);
    $data = $this->callPrivate($service, 'generateFontSamplePdf', 'Hello Wörld', 'dejavusans', 24, '#112233');
    $this->assertIsPdf($data);

    $info = $this->popplerTool('pdfinfo', $data);
    if ($info !== null) {
      $this->assertMatchesRegularExpression('/^Pages:\s+1$/m', $info);
    }
    $text = $this->popplerTool('pdftotext', $data);
    if ($text !== null) {
      $this->assertStringContainsString('Hello Wörld', $text);
    }
    $fonts = $this->popplerTool('pdffonts', $data);
    if ($fonts !== null) {
      $this->assertStringContainsString('DejaVuSans', $fonts);
    }
  }

  public function testSamplePageSizeFollowsTextWidth():void
  {
    $service = $this->newWithoutConstructor(FontService::class);
    $short = $this->callPrivate($service, 'generateFontSamplePdf', 'ab', 'dejavusans', 12);
    $long = $this->callPrivate($service, 'generateFontSamplePdf', 'abababababababababab', 'dejavusans', 12);
    $sizes = [];
    foreach ([$short, $long] as $data) {
      $info = $this->popplerTool('pdfinfo', $data);
      if ($info === null) {
        $this->markTestSkipped('pdfinfo is not available');
      }
      $this->assertSame(1, preg_match('/Page size:\s+([\d.]+) x ([\d.]+) pts/', $info, $m), $info);
      $sizes[] = (float)$m[1];
    }
    $this->assertGreaterThan($sizes[0], $sizes[1]);
  }
}
