<?php

namespace App\Traits;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

trait ClearsNextjsCache
{
    protected static function bootClearsNextjsCache(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function ($model) {
                $payload = static::nextjsRevalidationPayload($model);

                if (empty($payload)) {
                    return;
                }

                $baseUrl = rtrim((string) env('NEXTJS_URL'), '/');
                $secret = env('NEXTJS_REVALIDATION_SECRET');

                if ($baseUrl === '' || empty($secret)) {
                    Log::warning('Next.js revalidation skipped: NEXTJS_URL or NEXTJS_REVALIDATION_SECRET missing', [
                        'model' => class_basename($model),
                        'id' => $model->getKey(),
                    ]);

                    return;
                }

                $response = Http::withoutVerifying()
                    ->withHeaders([
                        'x-revalidate-secret' => $secret,
                        'Accept' => 'application/json',
                    ])
                    ->timeout(60)
                    ->post($baseUrl . '/api/revalidate', $payload);

                if (! $response->successful()) {
                    Log::warning('Next.js revalidation failed', [
                        'model' => class_basename($model),
                        'id' => $model->getKey(),
                        'payload' => $payload,
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            });
        }
    }

    protected static function nextjsRevalidationPayload($model): array
    {
        $tag = Str::plural(Str::kebab(class_basename($model)));

        // A source change means its channel page changed.
        // Send channelSlugs, not just a tag: the endpoint derives
        // tag "channel:<slug>" AND path "/channels/<slug>" from it.
        if ($tag === 'sources') {
            $slug = $model->channel?->slug;

            if (! $slug) {
                return [];
            }

            return ['channelSlugs' => [$slug]];
        }

        if ($tag === 'channels') {
            $slugs = array_values(array_unique(array_filter([
                $model->getOriginal('slug'),
                $model->slug,
            ])));

            if (empty($slugs)) {
                return [];
            }

            return [
                'channelSlugs' => $slugs,
                // "channels" invalidates the list data. The endpoint
                // already adds "channel:<old>" and "channel:<new>".
                'tags' => ['channels'],
                // Listings that show this channel.
                'paths' => ['/', '/channels'],
            ];
        }

        if ($tag === 'slides') {
            // getSlides has a "slides" tag, and slides only show on "/".
            return [
                'tags' => ['slides'],
                'paths' => ['/'],
            ];
        }

        // Fallback: tag-only. This still invalidates the Next.js tag,
        // but the endpoint cannot purge Cloudflare without a path.
        return ['tags' => [$tag]];
    }
}