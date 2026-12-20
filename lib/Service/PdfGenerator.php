<?php
/**
 * Recursive PDF Downloader App for Nextcloud
 *
 * @author Claus-Justus Heine <himself@claus-justus-heine.de>
 * @copyright 2022, 2026 Claus-Justus Heine <himself@claus-justus-heine.de>
 * @license AGPL-3.0-or-later
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

namespace OCA\PdfDownloader\Service;

use Imagick;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Exception as ProcessExceptions;

use OCA\PdfDownloader\Scoped\Symfony\Component\Finder\Finder as FileNodeFinder;
use OCA\PdfDownloader\Scoped\TCPDF;
use OCA\PdfDownloader\Scoped\Com\Tecnick\Pdf\Font\FontPaths;

/**
 * Abstraction for currently used PDF generator PHP class.
 */
class PdfGenerator extends TCPDF
{
  /** @var int */
  public const FONT_FLAG_MONOSPACE = (1 << 0);

  /** @var int */
  public const FONT_FLAG_SYMBOLIC = (1 << 2);

  /** @var int */
  public const FONT_FLAG_NORMAL = (1 << 5);

  /** @var int */
  public const FONT_FLAG_ITALIC = (1 << 6);

  /**
   * @var array
   *
   * Supported font flags.
   */
  public const FONT_FLAGS = [
    self::FONT_FLAG_MONOSPACE,
    self::FONT_FLAG_SYMBOLIC,
    self::FONT_FLAG_NORMAL,
    self::FONT_FLAG_ITALIC,
  ];

  /**
   * @var array
   * Per request cache of the list of distributed fonts.
   */
  private $distributedFonts = [];

  // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
  public function __construct(
    $orientation = 'P',
    $unit = 'mm',
    $format = 'A4',
    $unicode = true,
    $encoding = 'UTF-8',
    $diskcache = false,
    $pdfa = false,
  ) {
    // positional arguments: the parameter names differ between TCPDF 6 and 7
    parent::__construct($orientation, $unit, $format, $unicode, $encoding, $diskcache, $pdfa);
  }

  /**
   * Return the array of available fonts
   *
   * @return array
   *
   * @todo This should be done offline
   *
   */
  public function getFonts():array
  {
    if (empty($this->distributedFonts)) {
      $fontPaths = FontPaths::getPackagePaths();
      $configPath = FontPaths::getConfigPath();
      if (!empty($configPath) && is_dir($configPath)) {
        array_unshift($fontPaths, $configPath);
      }
      $fontPaths = array_unique(array_filter(array_map('realpath', $fontPaths)));
      $finder = new FileNodeFinder;
      $seenFonts = [];
      /** @var \SplFileInfo $finderFile */
      foreach ($finder->in($fontPaths)->files()->name('*.json') as $finderFile) {
        $fontData = json_decode(file_get_contents($finderFile->getRealPath()), true);
        if (empty($fontData['desc']['Flags']) || empty($fontData['name'])) {
          continue;
        }
        $family = $finderFile->getBasename('.json');
        // uppercase font-style s.t. it is understood again bei TCPDF
        $flags = $fontData['desc']['Flags'];
        $style = '';
        if (substr($family, -1) == 'i' && ($flags & self::FONT_FLAG_ITALIC)) {
          $style = 'I';
          $family = substr($family, 0, -1);
        }
        if (substr($family, -1) == 'b') {
          $style = 'B' . $style;
          $family = substr($family, 0, -1);
        }
        $family .= $style;

        // overlapping font roots yield the same font more than once, the first (configured) one wins
        $key = $family . '/' . $fontData['name'];
        if (isset($seenFonts[$key])) {
          continue;
        }
        $seenFonts[$key] = true;

        $this->distributedFonts[] = [
          'family' => $family,
          'type' => $fontData['type'],
          'fontName' => $fontData['name'],
          'flags' => $flags,
          'fontHash' => md5_file($finderFile->getRealPath()),
        ];
      }
      usort($this->distributedFonts, fn($fontA, $fontB) => strcmp($fontA['fontName'], $fontB['fontName']));
    }
    return $this->distributedFonts;
  }
}
