<?php
/**
 * Recursive PDF Downloader App for Nextcloud
 *
 * @author Claus-Justus Heine <himself@claus-justus-heine.de>
 * @copyright 2026 Claus-Justus Heine <himself@claus-justus-heine.de>
 * @license AGPL-3.0-or-later
 */

namespace OCA\PdfDownloader\Tests\Unit\Service;

use OCA\PdfDownloader\Service\PdfCombiner;

class PdfCombinerOverlayTest extends PdfGenerationTestCase
{
  private function makeNode(array $pages):array
  {
    return [
      'path' => 'dir',
      'name' => 'file.pdf',
      'meta' => [
        'NumberOfPages' => count($pages),
        'PageMedia' => $pages,
      ],
    ];
  }

  private function makeL10nStub():\OCP\IL10N
  {
    $l = $this->createStub(\OCP\IL10N::class);
    $l->method('t')->willReturnArgument(0);
    return $l;
  }

  private function makeCombiner():object
  {
    $combiner = $this->newWithoutConstructor(PdfCombiner::class);
    $this->setProperty($combiner, 'overlayTemplate', '{DIR_PAGE_NUMBER}/{DIR_TOTAL_PAGES}');
    $this->setProperty($combiner, 'l', $this->makeL10nStub());
    return $combiner;
  }

  public function testOverlayHasOnePagePerSourcePageWithMatchingSizes():void
  {
    $node = $this->makeNode([
      ['Dimensions' => '595.28 841.89', 'Rotation' => '0'],
      ['Dimensions' => '842 595', 'Rotation' => '0'],
      ['Dimensions' => '595 842', 'Rotation' => '90'],
    ]);
    $combiner = $this->makeCombiner();
    $data = $this->callPrivate($combiner, 'makePageLabel', $node, 5, 12);
    $this->assertIsPdf($data);

    $info = $this->popplerTool('pdfinfo', $data, ['-f', '1', '-l', '3']);
    if ($info === null) {
      $this->markTestSkipped('pdfinfo is not available');
    }
    $this->assertMatchesRegularExpression('/^Pages:\s+3$/m', $info);
    $this->assertMatchesRegularExpression('/Page\s+1 size:\s+595\.\d+ x 841\.\d+/', $info);
    $this->assertMatchesRegularExpression('/Page\s+2 size:\s+842(\.0+)? x 595(\.0+)?/', $info);
    // rotated media swaps width and height
    $this->assertMatchesRegularExpression('/Page\s+3 size:\s+842(\.0+)? x 595(\.0+)?/', $info);
  }

  public function testOverlayContainsPageLabelsAndEmbedsFont():void
  {
    $node = $this->makeNode([
      ['Dimensions' => '595 842', 'Rotation' => '0'],
      ['Dimensions' => '595 842', 'Rotation' => '0'],
    ]);
    $data = $this->callPrivate($this->makeCombiner(), 'makePageLabel', $node, 7, 20);
    $text = $this->popplerTool('pdftotext', $data);
    if ($text !== null) {
      $this->assertStringContainsString('7/20', $text);
      $this->assertStringContainsString('8/20', $text);
    }
    $fonts = $this->popplerTool('pdffonts', $data);
    if ($fonts !== null) {
      $this->assertStringContainsString('DejaVuSansMono', $fonts);
    }
  }

  public function testOverlayLabelStaysInsidePage():void
  {
    $node = $this->makeNode([['Dimensions' => '300 400', 'Rotation' => '0']]);
    $data = $this->callPrivate($this->makeCombiner(), 'makePageLabel', $node, 1, 1);
    $bbox = $this->popplerTool('pdftotext', $data, ['-bbox']);
    if ($bbox === null) {
      $this->markTestSkipped('pdftotext is not available');
    }
    $this->assertSame(1, preg_match('/<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="([\d.]+)"/', $bbox, $m), $bbox);
    $this->assertGreaterThanOrEqual(0.0, (float)$m[1]);
    $this->assertLessThanOrEqual(300.0, (float)$m[3]);
    $this->assertLessThanOrEqual(400.0, (float)$m[4]);
    // the label sits in the upper right corner
    $this->assertGreaterThan(150.0, (float)$m[1]);
  }
}
