<?php

namespace VkmApps\XForm;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use VkmApps\XForm\Console\Commands\MakeSearchProviderCommand;
use VkmApps\XForm\Console\Commands\XFormAutoInstaller;
use VkmApps\XForm\Console\Commands\XFormUpdater;
use VkmApps\XForm\Http\Controllers\SearchController;
use VkmApps\XForm\Livewire\FileManager;
use VkmApps\XForm\Rules\CountryRule;
use VkmApps\XForm\Rules\PhoneRule;
use VkmApps\XForm\Search\SearchManager;
use VkmApps\XForm\Support\FileManagerContext;
use VkmApps\XForm\View\Components\Flag;
use VkmApps\XForm\View\Components\Form\Checkbox;
use VkmApps\XForm\View\Components\Form\CheckboxGroup;
use VkmApps\XForm\View\Components\Form\Code;
use VkmApps\XForm\View\Components\Form\Country;
use VkmApps\XForm\View\Components\Form\Date;
use VkmApps\XForm\View\Components\Form\Disabled;
use VkmApps\XForm\View\Components\Form\Editor;
use VkmApps\XForm\View\Components\Form\EditorModal;
use VkmApps\XForm\View\Components\Form\File;
use VkmApps\XForm\View\Components\Form\FileUrl;
use VkmApps\XForm\View\Components\Form\FormElement;
use VkmApps\XForm\View\Components\Form\Input;
use VkmApps\XForm\View\Components\Form\Label;
use VkmApps\XForm\View\Components\Form\Money;
use VkmApps\XForm\View\Components\Form\Password;
use VkmApps\XForm\View\Components\Form\Phone;
use VkmApps\XForm\View\Components\Form\PhoneText;
use VkmApps\XForm\View\Components\Form\Radio;
use VkmApps\XForm\View\Components\Form\Search;
use VkmApps\XForm\View\Components\Form\Select;
use VkmApps\XForm\View\Components\Form\Textarea;

class XFormServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Register Livewire component filemanager when Livewire is available
        if (class_exists(Livewire::class)) {
            Livewire::component('filemanager', FileManager::class);

            $resolveFileManager = static function ($component): void {
                if (is_object($component) && ! $component instanceof FileManager) {
                    app(FileManagerContext::class)->resolveFromObject($component);
                }
            };

            Livewire::listen('mount', $resolveFileManager);
            Livewire::listen('hydrate', $resolveFileManager);
            Livewire::listen('render', static function ($component): void {
                FormElement::resetUsedUuids();

                if (is_object($component) && ! $component instanceof FileManager) {
                    $context = app(FileManagerContext::class);
                    $context->resetRenderedDisks();
                    $context->resolveFromObject($component);
                }
            });
        }

        $this->app->terminating(static fn () => FormElement::resetUsedUuids());

        // Publish config file
        $this->publishes([__DIR__ . '/../config/x-form.php' => $this->getConfigPath()], 'x-form:config');

        // Load translations
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'x-form');
        $this->publishes([
            __DIR__ . '/../resources/lang' => lang_path('vendor/x-form'),
        ], 'x-form:lang');

        // Load views for components (Blade components)
        $this->loadViewsFrom(__DIR__.'/../resources/views/components/form', 'x-form');
        $this->loadViewsFrom(__DIR__.'/../resources/views/components/form', 'form');

        // Optionally load general package views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'x-form');

        // Publish Blade components' views
        $this->publishes([
            __DIR__ . '/../resources/views/components/form' => resource_path('views/vendor/x-form'),
        ], 'x-form:views');

        // Publish Livewire views
        $this->publishes([
            __DIR__.'/../resources/views/livewire' => resource_path('views/vendor/vkm-apps/filemanager'),
        ], 'x-form:filemanager');

        // Publish CSS, flag sprites, and icon assets
        $this->publishes([
            __DIR__.'/../resources/assets' => resource_path('vendor/x-form'),
        ], 'x-form:assets');

        // Register Blade components (if necessary)
        $this->registerBladeComponents();

        // Register validation rules ('country' and 'phone')
        $this->registerValidationRules();

        // Register Route::xFormSearch() macro for the search endpoint
        if (! Route::hasMacro('xFormSearch')) {
            Route::macro('xFormSearch', function (string $uri = '/x-form/search', string $name = 'x-form.search') {
                $route = Route::post($uri, [SearchController::class, '__invoke'])->name($name);
                $throttle = config('x-form.search.throttle', '60,1');
                if (is_string($throttle) && $throttle !== '') {
                    $route->middleware('throttle:' . $throttle);
                }

                return $route;
            });
        }

        // Register console commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeSearchProviderCommand::class,
                XFormAutoInstaller::class,
                XFormUpdater::class,
            ]);
        }
    }

    public function register(): void
    {
        // Merge package config with the app's config
        $this->mergeConfigFrom(__DIR__.'/../config/x-form.php', 'x-form');

        $this->app->singleton(SearchManager::class, fn () => new SearchManager());
        $this->app->scoped(FileManagerContext::class, fn () => new FileManagerContext());
    }

    protected function registerBladeComponents(): void
    {
        Blade::component('form.checkbox-group', CheckboxGroup::class);
        Blade::component('form.checkbox', Checkbox::class);
        Blade::component('form.input', Input::class);
        Blade::component('form.date', Date::class);
        Blade::component('form.editor', Editor::class);
        Blade::component('form.editor-modal', EditorModal::class);
        Blade::component('form.label', Label::class);
        Blade::component('form.radio', Radio::class);
        Blade::component('form.search', Search::class);
        Blade::component('form.select', Select::class);
        Blade::component('flag', Flag::class);
        Blade::component('form.country', Country::class);
        Blade::component('form.file', File::class);
        Blade::component('form.file-url', FileUrl::class);
        Blade::component('form.textarea', Textarea::class);
        Blade::component('form.disabled', Disabled::class);
        Blade::component('form.money', Money::class);
        Blade::component('form.password', Password::class);
        Blade::component('form.phone', Phone::class);
        Blade::component('form.phone-text', PhoneText::class);
        Blade::component('form.code', Code::class);
    }

    protected function registerValidationRules(): void
    {
        Validator::extend('country', static fn ($attribute, $value, $parameters, $validator): bool => CountryRule::validateExtension($attribute, $value, $parameters, $validator));
        Validator::replacer('country', static fn ($message, $attribute, $rule, $parameters, $validator): string => CountryRule::replaceExtension($message, $attribute, $rule, $parameters, $validator));

        Validator::extend('phone', static fn ($attribute, $value, $parameters, $validator): bool => PhoneRule::validateExtension($attribute, $value, $parameters, $validator));
        Validator::replacer('phone', static fn ($message, $attribute, $rule, $parameters, $validator): string => PhoneRule::replaceExtension($message, $attribute, $rule, $parameters, $validator));
    }

    public function provides()
    {
        return ['x-form'];
    }

    protected function getConfigPath()
    {
        return config_path('x-form.php');
    }
}
