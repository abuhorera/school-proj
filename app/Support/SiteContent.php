<?php

namespace App\Support;

use App\Models\SiteContent as SiteContentRow;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Schema;

/**
 * Public website content: defaults from config/idps.php with the admin's saved
 * edits (table `site_contents`) layered on top.
 *
 * Shared with every view as `$site`:
 *   $site('school.phone')          value at a dotted path
 *   $site->title('Hello {World}')  escaped text; {braces} become the gold highlight
 *   $site->on('home.why')          is that section switched on?
 *   $site->img($pathOrUrl)         absolute URL for an uploaded file or external image
 */
class SiteContent
{
    private static ?array $saved = null;
    private static array $groups = [];

    public function __invoke(string $path, $default = null)
    {
        return self::get($path, $default);
    }

    public static function get(string $path, $default = null)
    {
        [$group, $rest] = array_pad(explode('.', $path, 2), 2, null);
        $value = self::group($group);

        return $rest === null ? ($value ?? $default) : data_get($value, $rest, $default);
    }

    /** A whole group, merged. */
    public static function group(string $group)
    {
        if (!array_key_exists($group, self::$groups)) {
            $default = config('idps.' . $group);
            $saved = self::saved()[$group] ?? null;
            self::$groups[$group] = $saved === null ? $default : self::merge($default, $saved);
        }

        return self::$groups[$group];
    }

    /** Stores a whole group. */
    public static function put(string $group, $value, ?int $userId = null): void
    {
        SiteContentRow::updateOrCreate(['group' => $group], ['value' => $value, 'updated_by' => $userId]);
        self::flush();
    }

    /** Drops saved edits for a group, so config defaults show again. */
    public static function reset(string $group): void
    {
        SiteContentRow::where('group', $group)->delete();
        self::flush();
    }

    public static function isCustomised(string $group): bool
    {
        return array_key_exists($group, self::saved());
    }

    public static function lastUpdated(): ?string
    {
        try {
            return optional(SiteContentRow::max('updated_at'), fn ($d) => (string) $d);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function flush(): void
    {
        self::$saved = null;
        self::$groups = [];
    }

    public function title(?string $text): HtmlString
    {
        $safe = e((string) $text);

        return new HtmlString(preg_replace('/\{(.+?)\}/u', '<span>$1</span>', $safe));
    }

    /** Plain text version of a highlighted title (for <title>, alt text…). */
    public function plain(?string $text): string
    {
        return str_replace(['{', '}'], '', (string) $text);
    }

    public function on(string $section): bool
    {
        return (bool) self::get('visibility.' . $section, true);
    }

    public function img(?string $src): string
    {
        $src = (string) $src;
        if ($src === '' || preg_match('#^(https?:)?//|^data:#i', $src)) {
            return $src;
        }

        return asset(ltrim($src, '/'));
    }

    /** Link entered by an admin: full URLs, #anchors, mailto: and tel: kept; paths made absolute. */
    public function link(?string $href): string
    {
        $href = trim((string) $href);
        if ($href === '' || preg_match('#^\s*(javascript|data|vbscript):#i', $href)) {
            return '#';
        }
        if (preg_match('#^(https?:)?//|^(mailto|tel):|^\##i', $href)) {
            return $href;
        }

        return url($href);
    }

    public function tel(?string $phone): string
    {
        return preg_replace('/[^0-9+]/', '', (string) $phone);
    }

    /** Defaults merged with saved values: maps merge key by key, lists are replaced whole. */
    public static function merge($default, $saved)
    {
        if (!is_array($default) || !is_array($saved) || array_is_list($saved) || array_is_list($default)) {
            return $saved;
        }
        foreach ($saved as $key => $value) {
            $default[$key] = array_key_exists($key, $default) ? self::merge($default[$key], $value) : $value;
        }

        return $default;
    }

    private static function saved(): array
    {
        if (self::$saved === null) {
            self::$saved = [];
            try {
                if (Schema::hasTable('site_contents')) {
                    self::$saved = SiteContentRow::pluck('value', 'group')
                        ->map(fn ($v) => is_string($v) ? json_decode($v, true) : $v)
                        ->all();
                }
            } catch (\Throwable $e) {
                self::$saved = [];
            }
        }

        return self::$saved;
    }
}
