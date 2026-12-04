<?php

/**
 * For the full copyright and license information, please view the
 * LICENSE.md file that was distributed with this source code.
 */

namespace PrestaShop\Module\AutoUpgrade\Xml;

use PrestaShop\Module\AutoUpgrade\UpgradeTools\FilesystemAdapter;
use SimpleXMLElement;

class ChecksumCompare
{
    public const CATEGORY_MAIL = 'mail';
    public const CATEGORY_TRANSLATION = 'translation';
    public const CATEGORY_CORE = 'core';
    public const CATEGORY_THEME = 'themes';

    public const FILE_MISSING = 'missing';
    public const FILE_ALTERED = 'altered';
    /**
     * @var FileLoader
     */
    private $fileLoader;
    /**
     * @var FilesystemAdapter
     */
    private $filesystemAdapter;
    /**
     * @var string
     */
    private $prodPath;
    /**
     * @var string
     */
    private $adminPath;

    /**
     * @var array{
     *             'mail':array{'missing':string[],'altered':string[]},
     *             'translation':array{'missing':string[],'altered':string[]},
     *             'core':array{'missing':string[],'altered':string[]},
     *             'themes':array{'missing':string[],'altered':string[]}
     *             }|false
     */
    private $fileDifferences = [
        self::CATEGORY_MAIL => [
            self::FILE_MISSING => [],
            self::FILE_ALTERED => [],
        ],
        self::CATEGORY_TRANSLATION => [
            self::FILE_MISSING => [],
            self::FILE_ALTERED => [],
        ],
        self::CATEGORY_CORE => [
            self::FILE_MISSING => [],
            self::FILE_ALTERED => [],
        ],
        self::CATEGORY_THEME => [
            self::FILE_MISSING => [],
            self::FILE_ALTERED => [],
        ],
    ];

    public function __construct(FileLoader $fileLoader, FilesystemAdapter $filesystemAdapter, string $prodPath, string $adminPath)
    {
        $this->fileLoader = $fileLoader;
        $this->filesystemAdapter = $filesystemAdapter;
        $this->prodPath = $prodPath;
        $this->adminPath = $adminPath;
    }

    /**
     * @return false|array{'modified': string[], "deleted": string[]}
     */
    public function getFilesDiffBetweenVersions(string $version1, ?string $version2)
    {
        $checksum1 = $this->fileLoader->getXmlMd5File($version1);
        $checksum2 = $this->fileLoader->getXmlMd5File($version2);
        if ($checksum1) {
            $v1 = $this->md5FileAsArray($checksum1->ps_root_dir[0]);
        }
        if ($checksum2) {
            $v2 = $this->md5FileAsArray($checksum2->ps_root_dir[0]);
        }
        if (empty($v1) || empty($v2)) {
            return false;
        }

        return $this->compareReleases($v1, $v2);
    }

    /**
     * returns an array of files which are present in PrestaShop version $version and has been modified
     * in the current filesystem.
     *
     * @return array{
     *                'mail':array{'missing':string[],'altered':string[]},
     *                'translation':array{'missing':string[],'altered':string[]},
     *                'core':array{'missing':string[],'altered':string[]},
     *                'themes':array{'missing':string[],'altered':string[]}
     *                }|false
     */
    public function getTamperedFilesOnShop(string $version)
    {
        if (is_array($this->fileDifferences)) {
            $useCache = false;

            foreach ($this->fileDifferences as $section) {
                foreach ([self::FILE_MISSING, self::FILE_ALTERED] as $key) {
                    if (!empty($section[$key])) {
                        $useCache = true;
                    }
                }
            }

            if ($useCache) {
                return $this->fileDifferences;
            }

            $checksum = $this->fileLoader->getXmlMd5File($version);
            if (!$checksum) {
                $this->fileDifferences = false;
            } else {
                $this->browseXmlAndCompare($checksum->ps_root_dir[0]);
            }
        }

        return $this->fileDifferences;
    }

    public function isAuthenticPrestashopVersion(string $version): bool
    {
        return !$this->getTamperedFilesOnShop($version);
    }

    /**
     * returns an array of files which.
     *
     * @param array<string, string|mixed[]> $v1 result of method $this->md5FileAsArray()
     * @param array<string, string|mixed[]> $v2 result of method $this->md5FileAsArray()
     * @param bool $show_modif if set to false, the method will only
     *                         list deleted files
     * @param string $path
     *                     deleted files in version $v2. Otherwise, only deleted.
     *
     * @return array{'modified': string[], "deleted": string[]}
     *
     * @internal Made public for tests
     */
    public function compareReleases(array $v1, array $v2, bool $show_modif = true, string $path = '/'): array
    {
        // in that array the list of files present in v1 deleted in v2
        static $deletedFiles = [];
        // in that array the list of files present in v1 modified in v2
        static $modifiedFiles = [];

        foreach ($v1 as $file => $md5) {
            if ($this->filesystemAdapter->isFileSkipped($file, $path . $file, 'upgrade', '')) {
                continue;
            }
            if (is_array($md5)) {
                $subpath = $path . $file;
                if (isset($v2[$file]) && is_array($v2[$file])) {
                    $this->compareReleases($md5, $v2[$file], $show_modif, $path . $file . '/');
                } else { // also remove old dir
                    $deletedFiles[] = $subpath;
                }
            } else {
                if (in_array($file, array_keys($v2))) {
                    if ($show_modif && ($v1[$file] != $v2[$file])) {
                        $modifiedFiles[] = $path . $file;
                    }
                } else {
                    $deletedFiles[] = $path . $file;
                }
            }
        }

        return ['deleted' => $deletedFiles, 'modified' => $modifiedFiles];
    }

    /**
     * Compare the md5sum of the current files with the md5sum of the original.
     *
     * @param string[] $current_path
     */
    protected function browseXmlAndCompare(SimpleXMLElement $node, array &$current_path = [], int $level = 1): void
    {
        foreach ($node as $child) {
            // @phpstan-ignore function.alreadyNarrowedType (Looping on SimpleXMLElement variables brings nullable values before PHP 8)
            if (is_object($child) && $child->getName() === 'dir') {
                $directoryName = (string) $child['name'];
                if ($level === 1 && $directoryName === 'install') {
                    continue;
                }
                $current_path[$level] = $directoryName;
                $this->browseXmlAndCompare($child, $current_path, $level + 1);
            }
            // @phpstan-ignore function.alreadyNarrowedType (Looping on SimpleXMLElement variables brings nullable values before PHP 8)
            elseif (is_object($child) && $child->getName() === 'md5file') {
                // We will store only relative path.
                // absolute path is only used for file_exists and compare
                $relative_path = '';
                for ($i = 1; $i < $level; ++$i) {
                    $relative_path .= $current_path[$i] . '/';
                }
                $relative_path .= $child['name'];

                $fullPath = $this->prodPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative_path);
                $fullPath = str_replace('ps_root_dir', $this->prodPath, $fullPath);

                // replace default admin dir by current one
                // Add directory separator to ensure we only match the exact admin directory
                // and not directories like admin-api, etc. (fixes #40035)
                $fullPath = str_replace(
                    $this->prodPath . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR,
                    $this->adminPath . DIRECTORY_SEPARATOR,
                    $fullPath
                );

                if (!file_exists($fullPath) && !str_contains($fullPath, 'install' . DIRECTORY_SEPARATOR)) {
                    if (!$this->belongsToRemovedExtension($relative_path)) {
                        $this->addFileDifferences($relative_path, true);
                    }
                } elseif (!$this->compareChecksum($fullPath, (string) $child) && substr(str_replace(DIRECTORY_SEPARATOR, '-', $relative_path), 0, 7) != 'modules') {
                    $this->addFileDifferences($relative_path);
                }
                // else, file is original (and ok)
            }
        }
    }

    /**
     * Whether a path belongs to a module or a theme the shop does not carry at all.
     *
     * A native module that has been uninstalled, or a theme that has been replaced, is a merchant
     * decision rather than a tampered file, and neither is restored by the core file update - modules
     * are handled by their own update step. Listing every file of one drowns the report: the shop in
     * issue #1591 produced 1239 core entries and 265 theme entries this way, with nothing actionable
     * among them. The altered branch already skips modules for the same reason; only the missing
     * branch did not.
     *
     * The test is deliberately the whole extension directory, not the path prefix. A module or theme
     * that IS installed and has files missing from inside it is still reported, because that is the
     * case this report exists for.
     */
    protected function belongsToRemovedExtension(string $relativePath): bool
    {
        foreach (['modules', 'themes'] as $directory) {
            if (strpos($relativePath, $directory . '/') !== 0) {
                continue;
            }

            $segments = explode('/', $relativePath);
            if (empty($segments[1])) {
                return false;
            }

            return !is_dir($this->prodPath . DIRECTORY_SEPARATOR . $directory . DIRECTORY_SEPARATOR . $segments[1]);
        }

        return false;
    }

    /**
     * @return array<string, string|mixed[]>
     */
    protected function md5FileAsArray(SimpleXMLElement $node, string $dir = '/')
    {
        $array = [];
        foreach ($node as $child) {
            // @phpstan-ignore function.alreadyNarrowedType (Looping on SimpleXMLElement variables brings nullable values before PHP 8)
            if (is_object($child) && $child->getName() == 'dir') {
                $dir = (string) $child['name'];
                /**
                 * $current_path = $dir.(string)$child['name'];.
                 *
                 * @todo : something else than array pop ?
                 */
                $dir_content = $this->md5FileAsArray($child, $dir);
                $array[$dir] = $dir_content;
            }
            // @phpstan-ignore function.alreadyNarrowedType (Looping on SimpleXMLElement variables brings nullable values before PHP 8)
            elseif (is_object($child) && $child->getName() == 'md5file') {
                $array[(string) $child['name']] = (string) $child;
            }
        }

        return $array;
    }

    /** populate $this->$this->file_differences with $path
     * in sub arrays  mail, themes, translation and core items.
     *
     * @param string $path filepath to add, relative to _PS_ROOT_DIR_
     */
    protected function addFileDifferences(string $path, bool $isDeletedFile = false): void
    {
        $key = $isDeletedFile ? self::FILE_MISSING : self::FILE_ALTERED;

        $categories = [
            self::CATEGORY_MAIL => ['mails/'],
            self::CATEGORY_TRANSLATION => [
                '/en.php', '/fr.php', '/es.php', '/it.php', '/de.php',
                'translations/',
            ],
            self::CATEGORY_THEME => ['themes/'],
        ];

        foreach ($categories as $category => $patterns) {
            foreach ($patterns as $pattern) {
                if (strpos($path, $pattern) !== false) {
                    $this->fileDifferences[$category][$key][] = $path;

                    return;
                }
            }
        }

        $this->fileDifferences[self::CATEGORY_CORE][$key][] = $path;
    }

    protected function compareChecksum(string $filepath, string $md5sum): bool
    {
        return md5_file($filepath) == $md5sum;
    }
}
