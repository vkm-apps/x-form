<?php

namespace VkmApps\XForm\Search;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;
use RuntimeException;

class SearchManager
{
    /** @var array<string, class-string<SearchProvider>> */
    protected array $providers = [];

    /**
     * Register a named search provider alias.
     *
     * @param  class-string<SearchProvider>  $providerClass
     */
    public function register(string $alias, string $providerClass): void
    {
        if (! is_subclass_of($providerClass, SearchProvider::class)) {
            throw new InvalidArgumentException("[{$providerClass}] must extend " . SearchProvider::class);
        }

        $this->providers[$alias] = $providerClass;
    }

    /**
     * Resolve a provider alias or FQCN.
     *
     * @return class-string<SearchProvider>
     */
    public function resolveProviderClass(string $provider): string
    {
        $class = $this->providers[$provider] ?? $provider;

        if (! class_exists($class) || ! is_subclass_of($class, SearchProvider::class)) {
            throw new InvalidArgumentException("Search provider [{$provider}] could not be resolved.");
        }

        return $class;
    }

    /**
     * Create an encrypted, signed token representing the server-side search config.
     */
    public function createToken(array $payload): string
    {
        $data = array_merge($payload, [
            'v' => 1,
            'iat' => time(),
        ]);

        return Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR));
    }

    /**
     * Decrypt and validate a search token.
     */
    public function parseToken(string $token): array
    {
        try {
            $raw = Crypt::decryptString($token);
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException $e) {
            throw new RuntimeException('Invalid search token.', 0, $e);
        }

        if (! is_array($data) || ($data['v'] ?? null) !== 1) {
            throw new RuntimeException('Malformed search token.');
        }

        $ttl = (int) config('x-form.search.token_ttl', 43200);
        if ($ttl > 0 && isset($data['iat']) && (time() - (int) $data['iat']) > $ttl) {
            throw new RuntimeException('Search token expired.');
        }

        return $data;
    }

    /**
     * Instantiate the SearchProvider described by a verified token payload.
     */
    public function makeProviderFromToken(array $payload): SearchProvider
    {
        if (! empty($payload['provider'])) {
            $class = $this->resolveProviderClass((string) $payload['provider']);

            return app()->make($class);
        }

        if (! empty($payload['model'])) {
            /** @var ModelSearchProvider $provider */
            $provider = app()->make(ModelSearchProvider::class);

            return $provider->configure(
                (string) $payload['model'],
                is_array($payload['columns'] ?? null) ? $payload['columns'] : []
            );
        }

        throw new InvalidArgumentException('Search token does not specify a provider or model.');
    }
}
