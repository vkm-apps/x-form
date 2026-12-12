<?php

namespace VkmApps\XForm\Tests;

use Illuminate\Support\Facades\File;

class InstallerTest extends TestCase
{
    protected string $cssPath;
    protected string $jsPath;
    protected ?string $originalCss = null;
    protected ?string $originalJs = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cssPath = resource_path('css/app.css');
        $this->jsPath = resource_path('js/app.js');

        if (File::exists($this->cssPath)) {
            $this->originalCss = File::get($this->cssPath);
        }
        if (File::exists($this->jsPath)) {
            $this->originalJs = File::get($this->jsPath);
        }

        File::ensureDirectoryExists(dirname($this->cssPath));
        File::ensureDirectoryExists(dirname($this->jsPath));

        File::put($this->cssPath, "@import 'tailwindcss';\n\n@theme {\n}\n");
        File::put($this->jsPath, "import './bootstrap';\n");
    }

    protected function tearDown(): void
    {
        if ($this->originalCss !== null) {
            File::put($this->cssPath, $this->originalCss);
        } else {
            File::delete($this->cssPath);
        }

        if ($this->originalJs !== null) {
            File::put($this->jsPath, $this->originalJs);
        } else {
            File::delete($this->jsPath);
        }

        parent::tearDown();
    }

    public function test_installer_adds_frontend_imports_idempotently(): void
    {
        $this->artisan('x-form:install', ['--imports' => true])
            ->assertExitCode(0);

        $css = File::get($this->cssPath);
        $js = File::get($this->jsPath);

        $this->assertStringContainsString("@import '../../vendor/vkm-apps/x-form/resources/assets/css/x-form.css';", $css);
        $this->assertStringContainsString("@source '../../vendor/vkm-apps/x-form/resources/views/components/**/*.blade.php';", $css);
        $this->assertStringContainsString("@source '../../config/x-form.php';", $css);
        $this->assertLessThan(strpos($css, '@theme'), strpos($css, 'x-form.css'));

        $this->assertStringContainsString("import '../../vendor/vkm-apps/x-form/resources/assets/js/x-form.js';", $js);
        $this->assertStringContainsString("import '../../vendor/vkm-apps/x-form/resources/assets/js/x-form-countries.js';", $js);
        $this->assertStringContainsString("import '../../vendor/vkm-apps/x-form/resources/assets/js/x-form-editor.js';", $js);

        // Running a second time must not duplicate any lines
        $this->artisan('x-form:install', ['--imports' => true])
            ->assertExitCode(0);

        $this->assertSame(1, substr_count(File::get($this->cssPath), 'x-form.css'));
        $this->assertSame(1, substr_count(File::get($this->jsPath), 'x-form.js'));
        $this->assertSame(1, substr_count(File::get($this->jsPath), 'x-form-countries.js'));
        $this->assertSame(1, substr_count(File::get($this->jsPath), 'x-form-editor.js'));
    }

    public function test_update_command_syncs_imports_and_backs_up_legacy_config_with_force(): void
    {
        $configPath = config_path('x-form.php');
        $backupPath = $configPath . '.bak';

        File::ensureDirectoryExists(dirname($configPath));
        File::put($configPath, "<?php\nreturn [\n    'loading' => [],\n    'border' => 'border-amber-500!',\n    'checkbox' => ['icon' => 'opacity-0 peer-checked:opacity-100'],\n];\n");

        try {
            // Without --force: warns but preserves published config
            $this->artisan('x-form:update')
                ->expectsOutputToContain('legacy v2.1 entries')
                ->assertExitCode(0);

            $this->assertFileDoesNotExist($backupPath);
            $this->assertStringContainsString("import '../../vendor/vkm-apps/x-form/resources/assets/js/x-form.js';", File::get($this->jsPath));

            // With --force: backs up to .bak and republishes clean config
            $this->artisan('x-form:update', ['--force' => true])
                ->assertExitCode(0);

            $this->assertFileExists($backupPath);
            $this->assertStringContainsString("'border-dirty' => 'xf-border-dirty'", File::get($configPath));
        } finally {
            File::delete([$configPath, $backupPath]);
        }
    }
}
