<?php
/**
 * For the full copyright and license information, please view the
 * LICENSE.md file that was distributed with this source code.
 */

use PHPUnit\Framework\TestCase;

class TranslationFilesTest extends TestCase
{
    /**
     * Symfony rejects a whole XLIFF file when an id is used twice, which stops the update of the shop.
     *
     * @dataProvider getTranslationFiles
     */
    public function testTranslationIdsAreUnique($file)
    {
        $document = new DOMDocument();
        $this->assertTrue($document->load($file));

        $ids = [];
        foreach ($document->getElementsByTagName('trans-unit') as $unit) {
            $ids[] = $unit->getAttribute('id');
        }

        $this->assertNotEmpty($ids);
        $this->assertSame([], array_values(array_diff_assoc($ids, array_unique($ids))));
    }

    public function getTranslationFiles()
    {
        foreach (glob(__DIR__ . '/../../translations/*.xlf') as $file) {
            yield basename($file) => [$file];
        }
    }
}
