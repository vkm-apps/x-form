<?php

namespace VkmApps\XForm\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use VkmApps\XForm\Attributes\FileManager;
use VkmApps\XForm\Support\FileManagerContext;
use VkmApps\XForm\View\Components\Form\Editor;

class EditorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app(FileManagerContext::class)->reset();
    }

    public function test_editor_component_renders_lazy_loader_attributes(): void
    {
        View::share('errors', new ViewErrorBag());

        $html = Blade::render('<x-form.editor model="body" label="Content" />');

        $this->assertStringContainsString('x-init="$xFormLoadEditor($el)"', $html);
        $this->assertStringContainsString('data-x-form-editor', $html);
        $this->assertStringContainsString('x-ignore', $html);
        $this->assertMatchesRegularExpression('/x-data="editor\(\'body-[a-z0-9]{6}\', \'body\', \$wire, \'\'\)"/', $html);
        $this->assertStringContainsString('Content', $html);
        $this->assertStringNotContainsString('wire:submit.prevent="save"', $html);
    }

    public function test_multiple_editors_with_same_model_get_unique_uuids_and_singleton_modals(): void
    {
        View::share('errors', new ViewErrorBag());

        $html = Blade::render('
            <x-form.editor model="body" />
            <x-form.editor model="body" />
        ');

        preg_match_all('/id="(body-[a-z0-9]{6})"/', $html, $matches);
        $this->assertCount(2, $matches[1]);
        $this->assertNotSame($matches[1][0], $matches[1][1]);

        $this->assertSame(1, substr_count($html, 'x-data="editorColorPicker"'));
        $this->assertSame(1, substr_count($html, 'x-data="editorVideoModal"'));
        $this->assertSame(1, substr_count($html, 'x-data="editorTableModal"'));
        $this->assertSame(1, substr_count($html, 'x-data="editorImageModal"'));
        $this->assertSame(1, substr_count($html, 'x-data="editorTableContextMenu"'));
    }

    public function test_file_manager_attribute_enables_filemanager_and_overrides_disk(): void
    {
        View::share('errors', new ViewErrorBag());

        $pageWithoutAttr = new class {};
        app(FileManagerContext::class)->resolveFromObject($pageWithoutAttr);
        $this->assertFalse(app(FileManagerContext::class)->isEnabled());

        $htmlWithout = Blade::render('<x-form.editor model="body" />');
        $this->assertStringNotContainsString('editor:open-file-manager', $htmlWithout);

        $pageWithDefaultDisk = new #[FileManager] class {};
        app(FileManagerContext::class)->resolveFromObject($pageWithDefaultDisk);
        $this->assertTrue(app(FileManagerContext::class)->isEnabled());
        $this->assertNull(app(FileManagerContext::class)->disk());

        $pageWithCustomDisk = new #[FileManager('s3')] class {};
        app(FileManagerContext::class)->reset();
        app(FileManagerContext::class)->resolveFromObject($pageWithCustomDisk);
        $this->assertTrue(app(FileManagerContext::class)->isEnabled());
        $this->assertSame('s3', app(FileManagerContext::class)->disk());
    }

    public function test_per_editor_disk_override_renders_one_singleton_per_unique_disk(): void
    {
        View::share('errors', new ViewErrorBag());

        $page = new #[FileManager('public')] class {};
        app(FileManagerContext::class)->resolveFromObject($page);

        $firstDefault = new Editor(model: 'body');
        $secondDefault = new Editor(model: 'summary');
        $firstOverride = new Editor(model: 'attachments', disk: 's3');
        $secondOverride = new Editor(model: 'gallery', disk: 's3');

        $this->assertSame('public', $firstDefault->disk);
        $this->assertTrue($firstDefault->renderFilemanager);

        $this->assertSame('public', $secondDefault->disk);
        $this->assertFalse($secondDefault->renderFilemanager);

        $this->assertSame('s3', $firstOverride->disk);
        $this->assertTrue($firstOverride->renderFilemanager);

        $this->assertSame('s3', $secondOverride->disk);
        $this->assertFalse($secondOverride->renderFilemanager);

        app(FileManagerContext::class)->resetRenderedDisks();
        $html = Blade::render('
            <x-form.editor model="body" />
            <x-form.editor model="summary" />
            <x-form.editor model="attachments" disk="s3" />
            <x-form.editor model="gallery" disk="s3" />
        ');

        $this->assertSame(2, substr_count($html, "disk: 'public'"));
        $this->assertSame(2, substr_count($html, "disk: 's3'"));
        $this->assertSame(2, substr_count($html, '<livewire:filemanager'));
    }

    public function test_editor_validation_error_renders_outside_x_ignore_block(): void
    {
        $errorBag = new ViewErrorBag();
        $errorBag->put('default', new MessageBag(['body' => 'The body field is required.']));
        View::share('errors', $errorBag);

        $html = Blade::render('<x-form.editor model="body" label="Content" />');

        $this->assertStringContainsString('The body field is required.', $html);

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);
        $ignoredEditor = $xpath->query('//*[@data-x-form-editor and @x-ignore]')->item(0);
        $this->assertNotNull($ignoredEditor);
        $this->assertStringNotContainsString(
            'The body field is required.',
            $dom->saveHTML($ignoredEditor)
        );

        $outerWrapper = $xpath->query('//*[@x-init="$xFormLoadEditor($el)"]')->item(0);
        $this->assertNotNull($outerWrapper);
        $this->assertStringContainsString(
            'The body field is required.',
            $dom->saveHTML($outerWrapper)
        );
    }

    public function test_editor_modal_component_renders_empty_string_as_noop(): void
    {
        $html = Blade::render('<x-form.editor-modal />');

        $this->assertSame('', trim($html));
    }
}
