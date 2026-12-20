<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Settings;
use App\Services\NepvoxClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * "Listen to this product": reads the product description aloud with the
 * shop owner's own Nepvox AI API key. Off by default; the button and this
 * endpoint only work when the owner turned it on and added a key in
 * Admin > Settings.
 *
 * Audio is cached per product, voice and text, so each description uses
 * the owner's Nepvox allowance once, not on every click.
 */
class ProductAudioController extends Controller
{
    /** Longest text sent for one product (characters). */
    public const MAX_CHARS = 1500;

    public function show(string $slug)
    {
        $settings = Settings::current();
        if (! $settings || ! $settings->listenButtonActive() || blank($settings->nepvox_voice_id)) {
            abort(404);
        }

        $product = Product::where('slug', $slug)->where('status', 'active')->firstOrFail();
        $text = self::speakableText($product);
        if ($text === '') {
            return response()->json(['message' => 'This product has no description to read.'], 422);
        }

        $voice = $settings->nepvox_voice_id;
        $key = 'nepvox-audio:'.$product->id.':'.sha1($voice.'|'.$text);

        try {
            $url = Cache::remember($key, now()->addDays(7), function () use ($settings, $text, $voice, $product) {
                return (new NepvoxClient($settings->nepvox_api_key))->textToSpeech($text, $voice, $product->title);
            });
        } catch (\Throwable $e) {
            Log::warning('Product audio failed: '.$e->getMessage(), ['product' => $product->id]);

            return response()->json(['message' => 'Audio is not available right now. Please try again later.'], 503);
        }

        return response()->json(['audio_url' => $url]);
    }

    /**
     * Title, summary and description as plain text, trimmed to MAX_CHARS
     * at a sentence or word boundary.
     */
    public static function speakableText(Product $product): string
    {
        $parts = [$product->title, $product->summary, $product->description];
        $text = collect($parts)
            ->map(fn ($p) => html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>'], ' . ', (string) $p)), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
            ->map(fn ($p) => trim(preg_replace('/\s+/u', ' ', $p)))
            ->filter()
            ->unique()
            ->implode('. ');
        $text = preg_replace('/(\s*\.\s*){2,}/u', '. ', $text);

        if (mb_strlen($text) <= self::MAX_CHARS) {
            return trim($text);
        }

        $cut = mb_substr($text, 0, self::MAX_CHARS);
        $end = max(mb_strrpos($cut, '. ') ?: 0, mb_strrpos($cut, '! ') ?: 0, mb_strrpos($cut, '? ') ?: 0);

        return trim($end > self::MAX_CHARS / 2 ? mb_substr($cut, 0, $end + 1) : Str::beforeLast($cut, ' '));
    }
}
