<?php

namespace VkmApps\XForm\Console\Concerns;

use Illuminate\Support\Facades\File;

trait ManagesFrontendImports
{
    protected function installFrontendImports(): void
    {
        $this->installCssImports();
        $this->installJsImports();
    }

    protected function installCssImports(): void
    {
        $cssPath = resource_path('css/app.css');

        if (! File::exists($cssPath)) {
            $this->components->warn('resources/css/app.css not found. Import x-form.css and @source directives manually.');

            return;
        }

        $contents = File::get($cssPath);

        $entries = [
            [
                'needle' => 'x-form/resources/views/components',
                'line' => "@source '../../vendor/vkm-apps/x-form/resources/views/components/**/*.blade.php';",
            ],
            [
                'needle' => 'config/x-form.php',
                'line' => "@source '../../config/x-form.php';",
            ],
            [
                'needle' => 'x-form.css',
                'line' => "@import '../../vendor/vkm-apps/x-form/resources/assets/css/x-form.css';",
            ],
        ];

        $missing = array_values(array_filter(
            $entries,
            fn (array $entry): bool => ! str_contains($contents, $entry['needle'])
        ));

        if ($missing === []) {
            $this->components->info('X-Form CSS imports are already present in resources/css/app.css (skipped).');

            return;
        }

        $block = implode("\n", array_column($missing, 'line'));

        $this->components->task('Adding X-Form styles & @source to resources/css/app.css', function () use ($cssPath, $contents, $block) {
            if (preg_match('/^@import\s+[\'"]tailwindcss[\'"]\s*;\s*$/m', $contents, $match, PREG_OFFSET_CAPTURE)) {
                $insertAt = $match[0][1] + strlen($match[0][0]);
                $updated = substr($contents, 0, $insertAt)
                    . "\n" . $block . "\n"
                    . ltrim(substr($contents, $insertAt), "\r\n");
            } else {
                $separator = str_ends_with($contents, "\n") ? '' : "\n";
                $updated = $contents . $separator . $block . "\n";
            }

            File::put($cssPath, $updated);
        });
    }

    protected function installJsImports(): void
    {
        $jsPath = resource_path('js/app.js');

        if (! File::exists($jsPath)) {
            $this->components->warn('resources/js/app.js not found. Import x-form.js, x-form-countries.js, and x-form-editor.js manually.');

            return;
        }

        $contents = File::get($jsPath);

        $entries = [
            [
                'needle' => 'x-form.js',
                'line' => "import '../../vendor/vkm-apps/x-form/resources/assets/js/x-form.js';",
            ],
            [
                'needle' => 'x-form-countries.js',
                'line' => "import '../../vendor/vkm-apps/x-form/resources/assets/js/x-form-countries.js';",
            ],
            [
                'needle' => 'x-form-editor.js',
                'line' => "import '../../vendor/vkm-apps/x-form/resources/assets/js/x-form-editor.js';",
            ],
        ];

        $missing = array_values(array_filter(
            $entries,
            fn (array $entry): bool => ! str_contains($contents, $entry['needle'])
        ));

        if ($missing === []) {
            $this->components->info('X-Form JS imports are already present in resources/js/app.js (skipped).');

            return;
        }

        $block = implode("\n", array_column($missing, 'line'));

        $this->components->task('Adding X-Form JS imports to resources/js/app.js', function () use ($jsPath, $contents, $block) {
            $separator = str_ends_with($contents, "\n") ? '' : "\n";
            File::put($jsPath, $contents . $separator . "\n" . $block . "\n");
        });
    }
}
