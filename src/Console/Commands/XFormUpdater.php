<?php

namespace VkmApps\XForm\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use VkmApps\XForm\Console\Concerns\ManagesFrontendImports;

class XFormUpdater extends Command
{
    use ManagesFrontendImports;

    protected $signature = 'x-form:update
        {--force : Back up and republish config/x-form.php if legacy keys are detected}';

    protected $description = 'Safely update X-Form frontend imports, published assets, and caches';

    public function handle(): int
    {
        $this->installFrontendImports();

        $this->refreshPublishedAssets();

        $this->checkPublishedConfig();

        $this->components->task('Clearing compiled views and config cache', function () {
            $this->callSilently('view:clear');
            $this->callSilently('config:clear');
        });

        $this->newLine();
        $this->components->info('X-Form update complete.');
        $this->line('  Next: run <comment>npm run build</comment> to rebuild your frontend bundle.');

        return self::SUCCESS;
    }

    protected function refreshPublishedAssets(): void
    {
        if (! File::isDirectory(resource_path('vendor/x-form'))) {
            return;
        }

        $this->components->task('Refreshing published assets (resources/vendor/x-form)', function () {
            $this->callSilently('vendor:publish', [
                '--tag' => 'x-form:assets',
                '--force' => true,
            ]);
        });
    }

    protected function checkPublishedConfig(): void
    {
        $configPath = config_path('x-form.php');

        if (! File::exists($configPath)) {
            return;
        }

        $contents = File::get($configPath);
        $issues = [];

        if (str_contains($contents, "'loading' =>")) {
            $issues[] = "Remove 'loading' array (moved to --xf-loading-* CSS variables in x-form.css).";
        }

        if (preg_match("/'border'\s*=>/", $contents)) {
            $issues[] = "Rename 'border' to 'border-dirty'.";
        }

        if (str_contains($contents, 'opacity-0 peer-checked:opacity-100')) {
            $issues[] = "Remove 'opacity-0 peer-checked:opacity-100' from checkbox.icon (handled by .xf-checkbox-box CSS).";
        }

        if ($issues === []) {
            $this->components->info('Published config/x-form.php is up to date.');

            return;
        }

        if ($this->option('force')) {
            $backupPath = $configPath . '.bak';
            $this->components->task('Backing up config/x-form.php to config/x-form.php.bak and republishing', function () use ($configPath, $backupPath) {
                File::copy($configPath, $backupPath);
                $this->callSilently('vendor:publish', [
                    '--tag' => 'x-form:config',
                    '--force' => true,
                ]);
            });

            return;
        }

        $this->components->warn('Published config/x-form.php contains legacy v2.1 entries:');
        foreach ($issues as $issue) {
            $this->line("  - {$issue}");
        }
        $this->line('  Run <comment>php artisan x-form:update --force</comment> to back it up (.bak) and republish.');
    }
}
