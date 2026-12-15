<?php

namespace VkmApps\XForm\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use VkmApps\XForm\Console\Concerns\ManagesFrontendImports;
use function Laravel\Prompts\multiselect;

class XFormAutoInstaller extends Command
{
    use ManagesFrontendImports;
    protected $signature = 'x-form:install
        {--all : Publish all publishable files and configure the search route}
        {--config : Publish the configuration file}
        {--views : Publish the Blade component views}
        {--filemanager : Publish the FileManager Livewire views}
        {--assets : Publish CSS, flag sprites, and icon assets}
        {--search : Append Route::xFormSearch() to routes/web.php}
        {--imports : Add X-Form CSS/JS imports and @source directives to app.css and app.js}
        {--force : Overwrite any existing published files}';

    protected $description = 'Install and publish X-Form configuration, views, assets, and search route';

    public function handle(): int
    {
        $selected = $this->resolveSelections();

        if ($selected === []) {
            $this->components->warn('Nothing selected. Exiting.');

            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');

        $publishTags = [
            'config' => ['tag' => 'x-form:config', 'label' => 'Configuration (config/x-form.php)'],
            'views' => ['tag' => 'x-form:views', 'label' => 'Component views (resources/views/vendor/x-form)'],
            'filemanager' => ['tag' => 'x-form:filemanager', 'label' => 'FileManager views (resources/views/vendor/vkm-apps/filemanager)'],
            'assets' => ['tag' => 'x-form:assets', 'label' => 'Assets (resources/vendor/x-form)'],
        ];

        foreach ($selected as $key) {
            if (isset($publishTags[$key])) {
                $this->components->task("Publishing {$publishTags[$key]['label']}", function () use ($publishTags, $key, $force) {
                    $this->callSilently('vendor:publish', [
                        '--tag' => $publishTags[$key]['tag'],
                        '--force' => $force,
                    ]);
                });
            } elseif ($key === 'search') {
                $this->installSearchRoute();
            } elseif ($key === 'imports') {
                $this->installFrontendImports();
            }
        }

        $this->newLine();
        $this->components->info('X-Form installation complete.');
        $this->line('  Next: ensure <comment>npm i @alpinejs/anchor</comment> (if using <comment>&lt;x-form.search&gt;</comment>, register <comment>Alpine.plugin(anchor)</comment>), <comment>npm i libphonenumber-js</comment> (if using phone fields), and run <comment>npm run build</comment>.');

        return self::SUCCESS;
    }

    /**
     * Determine which items to install from CLI options or an interactive prompt.
     *
     * @return array<int, string>
     */
    protected function resolveSelections(): array
    {
        $keys = ['config', 'views', 'filemanager', 'assets', 'search', 'imports'];

        if ($this->option('all')) {
            return $keys;
        }

        $fromFlags = array_values(array_filter($keys, fn (string $key) => (bool) $this->option($key)));
        if ($fromFlags !== []) {
            return $fromFlags;
        }

        if (! $this->input->isInteractive()) {
            return ['config'];
        }

        return multiselect(
            label: 'Select what you want to install / publish for X-Form',
            options: [
                'config' => 'Config (config/x-form.php)',
                'views' => 'Component Views (resources/views/vendor/x-form)',
                'filemanager' => 'FileManager Views (resources/views/vendor/vkm-apps/filemanager)',
                'assets' => 'Assets (CSS, flags & icons -> resources/vendor/x-form)',
                'search' => 'Search Route (append Route::xFormSearch() to routes/web.php)',
                'imports' => 'Frontend Imports (add CSS/JS imports & @source to app.css and app.js)',
            ],
            default: ['config'],
            hint: 'Space to toggle, Enter to confirm',
        );
    }

    protected function installSearchRoute(): void
    {
        $routesPath = base_path('routes/web.php');

        if (! File::exists($routesPath)) {
            $this->components->warn('routes/web.php not found. Add Route::xFormSearch(); manually to your routes file.');

            return;
        }

        $contents = File::get($routesPath);

        if (str_contains($contents, 'xFormSearch')) {
            $this->components->info('Route::xFormSearch() is already present in routes/web.php (skipped).');

            return;
        }

        $this->components->task('Adding Route::xFormSearch() to routes/web.php', function () use ($routesPath, $contents) {
            $separator = str_ends_with($contents, "\n") ? '' : "\n";
            File::put($routesPath, $contents . $separator . "\nRoute::xFormSearch();\n");
        });
    }
}
