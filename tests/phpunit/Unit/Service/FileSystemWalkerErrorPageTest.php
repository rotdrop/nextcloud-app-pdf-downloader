<?php
/**
 * Recursive PDF Downloader App for Nextcloud
 *
 * @author Claus-Justus Heine <himself@claus-justus-heine.de>
 * @copyright 2026 Claus-Justus Heine <himself@claus-justus-heine.de>
 * @license AGPL-3.0-or-later
 */

namespace OCA\PdfDownloader\Tests\Unit\Service;

use OCA\PdfDownloader\Service\FileSystemWalker;

class FileSystemWalkerErrorPageTest extends PdfGenerationTestCase
{
  private function makeWalker():object
  {
    $walker = $this->newWithoutConstructor(FileSystemWalker::class);
    $detector = new class implements \OCP\Files\IMimeTypeDetector {
      public function detectPath($path)
      {
        return 'text/markdown';
      }
      public function detectString($data)
      {
        return 'text/plain';
      }
    };
    $this->setProperty($walker, 'mimeTypeDetector', $detector);
    return $walker;
  }

  public function testErrorPageIsGenerated():void
  {
    $data = $this->callPrivate(
      $this->makeWalker(),
      'generateErrorPage',
      'some text',
      '/dir/file.md',
      new \RuntimeException('conversion failed'),
    );
    $this->assertIsPdf($data);
    $text = $this->popplerTool('pdftotext', $data);
    if ($text !== null) {
      $this->assertStringContainsString('Error converting /dir/file.md to PDF', $text);
      $this->assertStringContainsString('text/markdown', $text);
      $this->assertStringContainsString('conversion failed', $text);
    }
  }

  public function testMarkupInPathAndMessageIsRenderedLiterally():void
  {
    // a file name or exception message must never be interpreted as HTML, e.g. as <img src="http://...">
    $path = '/dir/<img src="http://127.0.0.1:9/x.png">&amp;.md';
    $message = 'bad <b>input</b> & more';
    $data = $this->callPrivate(
      $this->makeWalker(),
      'generateErrorPage',
      null,
      $path,
      new \RuntimeException($message),
    );
    $this->assertIsPdf($data);
    $text = $this->popplerTool('pdftotext', $data);
    if ($text !== null) {
      // the renderer wraps long lines
      $text = preg_replace('/\s+/', ' ', $text);
      $this->assertStringContainsString('<img src="http://127.0.0.1:9/x.png">&amp;.md to PDF', $text);
      $this->assertStringContainsString('bad <b>input</b> & more', $text);
    }
  }
}
