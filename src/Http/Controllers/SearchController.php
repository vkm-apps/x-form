<?php

namespace VkmApps\XForm\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use VkmApps\XForm\Search\SearchManager;

class SearchController extends Controller
{
    public function __invoke(Request $request, SearchManager $manager): JsonResponse|Response
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:8192'],
            'q' => ['nullable', 'string', 'max:200'],
            'offset' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'resolve' => ['nullable', 'array', 'max:100'],
            'resolve.*' => ['nullable', 'regex:/^[^\x00-\x1F\x7F]{1,191}$/u'],
        ]);

        try {
            $payload = $manager->parseToken($validated['token']);
            $provider = $manager->makeProviderFromToken($payload);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        if (! $provider->authorize($request)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $context = is_array($payload['context'] ?? null) ? $payload['context'] : [];

        // Preset value resolution (edit forms when $wire updates programmatically)
        if (array_key_exists('resolve', $validated) && is_array($validated['resolve'])) {
            return response()->json([
                'items' => $provider->resolveValues($request, $validated['resolve'], $context),
            ]);
        }

        $term = trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', (string) ($validated['q'] ?? '')));
        $minChars = (int) ($payload['min'] ?? config('x-form.search.min_chars', 2));

        if (mb_strlen($term) < $minChars) {
            return response()->json([
                'items' => [],
                'has_more' => false,
                'next_offset' => null,
            ]);
        }

        $limit = (int) ($payload['limit'] ?? config('x-form.search.limit', 10));
        $offset = (int) ($validated['offset'] ?? 0);
        $resultsMode = (string) ($payload['results'] ?? 'limit');

        $ttl = $provider->cacheTtl;
        if ($ttl !== null && $ttl > 0) {
            $cacheKey = 'xform:search:' . md5(json_encode([
                'provider' => $provider::class,
                'model' => $payload['model'] ?? null,
                'columns' => $payload['columns'] ?? [],
                'scope' => $provider->cacheKeyScope($request, $context),
                'q' => $term,
                'offset' => $offset,
                'limit' => $limit,
                'results' => $resultsMode,
            ]));

            $result = Cache::remember($cacheKey, $ttl, fn () => $provider->execute(
                $request,
                $term,
                $limit,
                $offset,
                $resultsMode,
                $context
            ));

            $etag = '"' . md5(json_encode($result, JSON_THROW_ON_ERROR)) . '"';
            if (in_array($etag, $request->getETags(), true)) {
                return response('', 304)
                    ->header('ETag', $etag)
                    ->header('Cache-Control', "private, max-age={$ttl}");
            }

            return response()
                ->json($result)
                ->header('ETag', $etag)
                ->header('Cache-Control', "private, max-age={$ttl}");
        }

        $result = $provider->execute($request, $term, $limit, $offset, $resultsMode, $context);

        return response()->json($result);
    }
}
