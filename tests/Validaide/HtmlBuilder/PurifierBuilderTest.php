<?php declare(strict_types=1);

namespace Tests\Validaide\HtmlBuilder;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Validaide\HtmlBuilder\HTML;
use Validaide\HtmlBuilder\PurifierBuilder;

/**
 * PurifierBuilder keeps its purifier in a static property, so every test runs in its own process.
 *
 * @runTestsInSeparateProcesses
 */
class PurifierBuilderTest extends TestCase
{
    private string $cachePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cachePath = sys_get_temp_dir() . '/html-builder-test-' . bin2hex(random_bytes(8));
        mkdir($this->cachePath);
    }

    protected function tearDown(): void
    {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->cachePath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->cachePath);
        unset($this->cachePath);

        parent::tearDown();
    }

    /*****************************************************************************/
    /* Tests
    /*****************************************************************************/

    public function test_the_purifier_is_configured_with_the_system_temp_dir_and_default_permissions_when_the_cache_is_not_configured(): void
    {
        // Act
        $purifier = PurifierBuilder::purifier();

        // Assert
        $this->assertSame(sys_get_temp_dir(), $purifier->config->get('Cache.SerializerPath'));
        $this->assertSame(0755, $purifier->config->get('Cache.SerializerPermissions'));
    }

    public function test_the_purifier_is_configured_with_the_configured_folder_and_permissions(): void
    {
        // Arrange
        PurifierBuilder::configureCache($this->cachePath, 0777);

        // Act
        $purifier = PurifierBuilder::purifier();

        // Assert
        $this->assertSame($this->cachePath, $purifier->config->get('Cache.SerializerPath'));
        $this->assertSame(0777, $purifier->config->get('Cache.SerializerPermissions'));
    }

    public function test_rendering_html_writes_the_definition_cache_into_the_configured_folder(): void
    {
        // Arrange
        PurifierBuilder::configureCache($this->cachePath, 0777);

        // Act
        (string) HTML::create('a')->attr('href', 'https://www.validaide.com')->text('Validaide');

        // Assert
        $this->assertNotEmpty(glob($this->cachePath . '/URI/*.ser'));
    }

    public function test_rendering_html_creates_the_configured_folder_when_it_does_not_exist(): void
    {
        // Arrange
        $missingPath = $this->cachePath . '/var/cache/htmlpurifier';
        PurifierBuilder::configureCache($missingPath, 0777);

        // Act
        (string) HTML::create('a')->attr('href', 'https://www.validaide.com')->text('Validaide');

        // Assert
        $this->assertNotEmpty(glob($missingPath . '/URI/*.ser'));
    }

    public function test_configuring_the_same_cache_again_keeps_the_built_purifier(): void
    {
        // Arrange
        PurifierBuilder::configureCache($this->cachePath, 0777);
        $purifier = PurifierBuilder::purifier();

        // Act
        PurifierBuilder::configureCache($this->cachePath, 0777);

        // Assert
        $this->assertSame($purifier, PurifierBuilder::purifier());
    }

    public function test_configuring_another_folder_after_the_purifier_is_built_rebuilds_it_with_that_folder(): void
    {
        // Arrange
        PurifierBuilder::purifier();

        // Act
        PurifierBuilder::configureCache($this->cachePath, 0777);

        // Assert
        $this->assertSame($this->cachePath, PurifierBuilder::purifier()->config->get('Cache.SerializerPath'));
    }

    public function test_configuring_other_permissions_after_the_purifier_is_built_rebuilds_it_with_those_permissions(): void
    {
        // Arrange
        PurifierBuilder::configureCache($this->cachePath, 0777);
        PurifierBuilder::purifier();

        // Act
        PurifierBuilder::configureCache($this->cachePath, 0755);

        // Assert
        $this->assertSame(0755, PurifierBuilder::purifier()->config->get('Cache.SerializerPermissions'));
    }
}
