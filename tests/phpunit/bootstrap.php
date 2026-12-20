<?php
/**
 * Recursive PDF Downloader App for Nextcloud
 *
 * @author Claus-Justus Heine <himself@claus-justus-heine.de>
 * @copyright 2022, 2023, 2024, 2025, 2026 Claus-Justus Heine <himself@claus-justus-heine.de>
 * @license AGPL-3.0-or-later
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *"
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

namespace OCA\PdfDownloader\Tests;

date_default_timezone_set('UTC');

// the app code under test may live elsewhere, e.g. in an unpacked release archive
$appRoot = getenv('PDFDOWNLOADER_TEST_APP_ROOT') ?: dirname(__DIR__, 2);
$nextcloudBootstrap = $appRoot . '/../../tests/bootstrap.php';

if (is_file($nextcloudBootstrap)) {
  // running inside a Nextcloud server tree
  putenv('TEST_DONT_LOAD_APPS=1');
  $oldReporting = error_reporting(0);
  require_once $nextcloudBootstrap;
  error_reporting($oldReporting);
}

if (is_file($appRoot . '/vendor/autoload.php')) {
  require_once $appRoot . '/vendor/autoload.php';
}
// the php-scoper output, only present after "make build" or "make dev-setup"
if (is_file($appRoot . '/vendor-scoped/autoload.php')) {
  require_once $appRoot . '/vendor-scoped/autoload.php';
}

spl_autoload_register(function (string $class) use ($appRoot) {
  $prefix = 'OCA\\PdfDownloader\\';
  if (str_starts_with($class, $prefix) && !str_starts_with($class, $prefix . 'Scoped\\')) {
    $file = $appRoot . '/lib/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
      require_once $file;
    }
  }
});

// minimal stand-in for the server interface when running without a Nextcloud tree
if (!interface_exists(\OCP\Files\IMimeTypeDetector::class)) {
  eval('namespace OCP\\Files; interface IMimeTypeDetector { public function detectPath($path); public function detectString($data); }');
}
if (!interface_exists(\OCP\IL10N::class)) {
  eval('namespace OCP; interface IL10N { public function t($text, $parameters = []); }');
}
if (!class_exists(\OCP\AppFramework\Controller::class)) {
  eval('namespace OCP\\AppFramework; abstract class Controller {}');
}

require_once __DIR__ . '/Unit/Service/PdfGenerationTestCase.php';
