<?php
/**
 * Recursive PDF Downloader App for Nextcloud
 *
 * @author Claus-Justus Heine <himself@claus-justus-heine.de>
 * @copyright 2026 Claus-Justus Heine <himself@claus-justus-heine.de>
 * @license AGPL-3.0-or-later
 */

namespace OCA\PdfDownloader\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;

use OCA\PdfDownloader\Service\PdfGenerator;

/**
 * Common helpers for tests which need the scoped TCPDF build and the
 * generated fonts. The tests are skipped if those are not available.
 */
abstract class PdfGenerationTestCase extends TestCase
{
  protected function setUp():void
  {
    parent::setUp();
    if (!class_exists(\OCA\PdfDownloader\Scoped\TCPDF::class) || !class_exists(PdfGenerator::class)) {
      $this->markTestSkipped('The scoped build is missing, run "make build" or "make dev-setup" first.');
    }
    if (empty((new PdfGenerator)->getFonts())) {
      $this->markTestSkipped('No fonts found, run "make build-fonts" first.');
    }
  }

  /** @return object An instance without running the (DI-heavy) constructor. */
  protected function newWithoutConstructor(string $class):object
  {
    return (new \ReflectionClass($class))->newInstanceWithoutConstructor();
  }

  protected function setProperty(object $object, string $name, mixed $value):void
  {
    $property = new \ReflectionProperty($object, $name);
    $property->setValue($object, $value);
  }

  protected function callPrivate(object $object, string $method, mixed ...$args):mixed
  {
    return (new \ReflectionMethod($object, $method))->invoke($object, ...$args);
  }

  /** Run a poppler tool on PDF data, null if the tool is missing. */
  protected function popplerTool(string $tool, string $pdfData, array $args = []):?string
  {
    $binary = trim((string)shell_exec('command -v ' . escapeshellarg($tool) . ' 2>/dev/null'));
    if ($binary === '') {
      return null;
    }
    $file = tempnam(sys_get_temp_dir(), 'pdftest');
    file_put_contents($file, $pdfData);
    try {
      $cmd = escapeshellarg($binary) . ' ' . implode(' ', array_map('escapeshellarg', $args))
        . ' ' . escapeshellarg($file) . ' ' . ($tool === 'pdftotext' ? '-' : '') . ' 2>&1';
      return (string)shell_exec($cmd);
    } finally {
      unlink($file);
    }
  }

  protected function assertIsPdf(string $data):void
  {
    $this->assertStringStartsWith('%PDF-', $data);
    $this->assertStringContainsString('%%EOF', $data);
  }
}
