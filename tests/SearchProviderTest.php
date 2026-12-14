<?php

namespace VkmApps\XForm\Tests;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use InvalidArgumentException;
use VkmApps\XForm\Search\SearchManager;
use VkmApps\XForm\Search\SearchProvider;

class SearchProviderTest extends TestCase
{
    /** @var array<int, string> */
    protected array $createdFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        View::share('errors', new ViewErrorBag());
        config()->set('app.key', 'base64:' . base64_encode(random_bytes(32)));
    }

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            if (File::exists($path)) {
                File::delete($path);
            }
        }

        $searchDir = app_path('Search');
        if (File::isDirectory($searchDir) && File::files($searchDir) === []) {
            File::deleteDirectory($searchDir);
        }

        parent::tearDown();
    }

    public function test_search_manager_resolves_config_provider_aliases_and_rejects_model_tokens(): void
    {
        config()->set('x-form.search.providers', [
            'dummy' => DummySearchProvider::class,
        ]);

        /** @var SearchManager $manager */
        $manager = app(SearchManager::class);

        $this->assertSame(DummySearchProvider::class, $manager->resolveProviderClass('dummy'));
        $this->assertInstanceOf(
            DummySearchProvider::class,
            $manager->makeProviderFromToken(['provider' => 'dummy'])
        );

        $this->expectException(InvalidArgumentException::class);
        $manager->makeProviderFromToken(['model' => 'App\\Models\\User', 'columns' => ['name']]);
    }

    public function test_search_component_requires_provider_and_renders_with_alias(): void
    {
        config()->set('x-form.search.providers', [
            'dummy' => DummySearchProvider::class,
        ]);

        $html = Blade::render('<x-form.search provider="dummy" model="customer_id" label="Customer" />');

        $this->assertStringContainsString('xf-search-skeleton', $html);
        $this->assertStringContainsString('data-xf-loading-style="beam"', $html);
        $this->assertStringContainsString(':data-xf-loading="loading ? \'\' : null"', $html);

        $this->expectExceptionMessage('<x-form.search> requires a `provider` attribute.');
        Blade::render('<x-form.search model="customer_id" label="Customer" />');
    }

    public function test_make_search_provider_command_scaffolds_provider_class(): void
    {
        $target = app_path('Search/InvoiceTestSearch.php');
        $this->createdFiles[] = $target;

        $exitCode = Artisan::call('make:search-provider', [
            'name' => 'InvoiceTestSearch',
            '--model' => DummySearchModel::class,
            '--force' => true,
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertFileExists($target);

        $contents = File::get($target);
        $this->assertStringContainsString('class InvoiceTestSearch extends SearchProvider', $contents);
        $this->assertStringContainsString('use ' . DummySearchModel::class . ';', $contents);
        $this->assertStringContainsString("return ['id:exact', 'name', 'email'];", $contents);
        $this->assertStringContainsString("return ['id', 'name', 'email'];", $contents);
        $this->assertStringContainsString('public function authorize(Request $request): bool', $contents);
    }
}

class DummySearchModel extends Model
{
    protected $fillable = ['name', 'email', 'company_id'];
}

class DummySearchProvider extends SearchProvider
{
    public function query(Request $request, array $context = []): Builder
    {
        return (new DummySearchModel())->newQuery();
    }

    public function searchable(): array
    {
        return ['id:exact', 'name'];
    }

    public function map(Model $record): array
    {
        return [
            'value' => $record->getKey(),
            'label' => (string) $record->getAttribute('name'),
        ];
    }
}
