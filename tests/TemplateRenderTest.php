<?php
declare(strict_types=1);

namespace carry0987\Template\Tests;

use PHPUnit\Framework\TestCase;
use carry0987\Template\Template;
use carry0987\Template\Exception\TemplateException;

class TemplateRenderTest extends TestCase
{
    private string $dir;
    private Template $template;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/template-engine-'.uniqid();
        mkdir($this->dir.'/template', 0777, true);
        mkdir($this->dir.'/cache', 0777, true);

        $this->template = new Template([
            'template_dir' => $this->dir.'/template',
            'cache_dir' => $this->dir.'/cache',
            'css_dir' => false,
            'js_dir' => false,
            'static_dir' => $this->dir,
            'auto_update' => true,
        ]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/{template,cache}/*', GLOB_BRACE) ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir.'/template');
        rmdir($this->dir.'/cache');
        rmdir($this->dir);
    }

    private function write(string $name, string $content): void
    {
        file_put_contents($this->dir.'/template/'.$name, $content);
    }

    public function testRenderReturnsStringWithoutPrinting(): void
    {
        $this->write('page.html', '<h1>Hello {$name}</h1>');

        $level = ob_get_level();
        ob_start();
        $output = $this->template->render('page.html', ['name' => 'X']);
        $printed = ob_get_clean();

        $this->assertSame('', $printed);
        $this->assertSame("<h1>Hello X</h1>\n", $output);
        $this->assertSame($level, ob_get_level());
    }

    public function testRenderConcatenatesTemplatesInOrder(): void
    {
        $this->write('a.html', 'A{$v}');
        $this->write('b.html', 'B{$v}');
        $this->write('c.html', 'C{$v}');

        $output = $this->template->render(['a.html', 'b.html', 'c.html'], ['v' => 1]);

        $this->assertSame('A1B1C1', $output);
    }

    public function testRenderRestoresBufferLevelWhenTemplateThrows(): void
    {
        $this->write('boom.html', 'before<?php throw new \RuntimeException("boom"); ?>');

        $level = ob_get_level();
        try {
            $this->template->render('boom.html');
            $this->fail('Expected exception was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertSame('boom', $e->getMessage());
        }

        $this->assertSame($level, ob_get_level());
    }

    public function testRenderThrowsForMissingTemplate(): void
    {
        $level = ob_get_level();
        try {
            $this->template->render('missing.html');
            $this->fail('Expected exception was not thrown.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(TemplateException::class, $e);
            $this->assertStringContainsString('missing.html', $e->getMessage());
        }

        $this->assertSame($level, ob_get_level());
    }

    public function testDataKeyCannotOverrideIncludePath(): void
    {
        $this->write('page.html', 'ok');

        $output = $this->template->render('page.html', ['__file' => '/etc/passwd', '__data' => []]);

        $this->assertSame("ok\n", $output);
    }
}
