<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Turns a submitted editor section (fields described by SiteSchema) into content
 * values and stores them through SiteContent. Input arrives as f[<field index>]:
 *   scalar fields     f[i]
 *   image / file      f[i][value] (+ f[i][upload] file)
 *   repeater          f[i][<row>][<key>]   (image/file subfields: [<key>][value|upload])
 */
class SiteContentEditor
{
    public const IMAGE_MIMES = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'ico'];
    public const IMAGE_MAX_KB = 5120;
    public const FILE_MIMES = ['pdf'];
    public const FILE_MAX_KB = 10240;

    /** @var string[] upload problems to show the admin */
    public array $warnings = [];

    /** Current value of every field in a section, for the form. */
    public static function values(array $section): array
    {
        $out = [];
        foreach ($section['fields'] as $i => $field) {
            if (($field['type'] ?? '') === 'divider') {
                continue;
            }
            $value = SiteContent::get($field['path']);
            if ($value === null && ($field['type'] === 'toggle')) {
                $value = $field['default'] ?? true;
            }
            $out[$i] = $value;
        }

        return $out;
    }

    /** Saves one section. Returns the number of fields written. */
    public function save(array $section, array $input, ?bool $visible, ?int $userId): int
    {
        $writes = [];
        foreach ($section['fields'] as $i => $field) {
            if (($field['type'] ?? '') === 'divider') {
                continue;
            }
            $writes[$field['path']] = $this->clean($field, $input[$i] ?? null);
        }
        if (!empty($section['visibility']) && $visible !== null) {
            $writes['visibility.' . $section['visibility']] = $visible;
        }

        $this->write($writes, $userId);

        return count($writes);
    }

    /** Puts every field of a section back to the config/idps.php default. */
    public function reset(array $section, ?int $userId): void
    {
        $writes = [];
        foreach ($section['fields'] as $field) {
            if (($field['type'] ?? '') === 'divider') {
                continue;
            }
            $writes[$field['path']] = config('idps.' . $field['path'], $field['type'] === 'toggle' ? true : null);
        }
        if (!empty($section['visibility'])) {
            $writes['visibility.' . $section['visibility']] = true;
        }
        $this->write($writes, $userId);
    }

    private function write(array $writes, ?int $userId): void
    {
        $groups = [];
        foreach ($writes as $path => $value) {
            [$group, $rest] = array_pad(explode('.', $path, 2), 2, null);
            if (!array_key_exists($group, $groups)) {
                $current = SiteContent::group($group);
                $groups[$group] = is_array($current) ? $current : [];
            }
            if ($rest === null) {
                $groups[$group] = $value;
            } else {
                // data_set would treat "*" specially; paths here never contain it.
                data_set($groups[$group], $rest, $value);
            }
        }
        foreach ($groups as $group => $value) {
            SiteContent::put($group, $value, $userId);
        }
    }

    // ── Cleaning ────────────────────────────────────────────────────────────

    public function clean(array $field, $raw)
    {
        switch ($field['type']) {
            case 'toggle':
                return (bool) $raw;
            case 'number':
                $n = is_numeric($raw) ? (int) $raw : (int) ($field['min'] ?? 0);
                if (isset($field['min'])) { $n = max($field['min'], $n); }
                if (isset($field['max'])) { $n = min($field['max'], $n); }
                return $n;
            case 'lines':
                $lines = preg_split('/\r\n|\r|\n/', (string) (is_array($raw) ? implode("\n", $raw) : $raw));
                return array_values(array_filter(array_map(fn ($l) => Str::limit(trim($l), 500, ''), $lines), fn ($l) => $l !== ''));
            case 'date':
                $raw = trim((string) $raw);
                return preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) ? $raw : '';
            case 'url':
                return $this->safeLink((string) $raw);
            case 'textarea':
                $text = Str::limit(str_replace("\r\n", "\n", trim((string) $raw)), $field['max'] ?? 6000, '');
                return ($field['path'] ?? '') === 'school.map_embed' ? $this->mapSrc($text) : $text;
            case 'image':
            case 'file':
                return $this->media($field, is_array($raw) ? $raw : ['value' => $raw]);
            case 'repeater':
                return $this->repeater($field, is_array($raw) ? $raw : []);
            case 'select':
                $v = trim((string) $raw);
                return (isset($field['options'][$v]) || !empty($field['allow_custom'])) ? Str::limit($v, 60, '') : (string) array_key_first($field['options'] ?? ['' => '']);
            default: // text, title, icon
                $v = Str::limit(trim((string) $raw), $field['max'] ?? 500, '');
                return $field['type'] === 'icon' ? preg_replace('/[^a-z0-9\- ]/i', '', $v) : $v;
        }
    }

    private function repeater(array $field, array $rows): array
    {
        $out = [];
        $slugs = [];
        foreach (array_values($rows) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $item = [];
            foreach ($field['fields'] as $sub) {
                $item[$sub['key']] = $this->clean($sub + ['path' => ''], $row[$sub['key']] ?? null);
            }
            $hasContent = collect($item)->contains(fn ($v) => $v !== '' && $v !== [] && $v !== null && $v !== false && $v !== 0);
            if (!$hasContent) {
                continue;
            }
            foreach ($field['fields'] as $sub) {
                if (!empty($sub['slug_from'])) {
                    $base = Str::slug($item[$sub['key']] ?: ($item[$sub['slug_from']] ?? '')) ?: 'item';
                    $slug = $base;
                    for ($n = 2; in_array($slug, $slugs, true); $n++) {
                        $slug = $base . '-' . $n;
                    }
                    $slugs[] = $item[$sub['key']] = $slug;
                }
            }
            $out[] = $item;
            if (!empty($field['max_items']) && count($out) >= $field['max_items']) {
                break;
            }
        }

        return $out;
    }

    private function media(array $field, array $raw): string
    {
        $upload = $raw['upload'] ?? null;
        if ($upload instanceof UploadedFile) {
            $isImage = $field['type'] === 'image';
            $allowed = $isImage ? self::IMAGE_MIMES : self::FILE_MIMES;
            $maxKb = $isImage ? self::IMAGE_MAX_KB : self::FILE_MAX_KB;
            $ext = strtolower($upload->getClientOriginalExtension());
            $guessed = strtolower((string) $upload->guessExtension());
            $mimeOk = $isImage
                ? (str_starts_with((string) $upload->getMimeType(), 'image/') && $upload->getMimeType() !== 'image/svg+xml')
                : $upload->getMimeType() === 'application/pdf';

            if (!$upload->isValid()) {
                $this->warnings[] = "“{$field['label']}”: the upload failed (the file may be larger than the server allows).";
            } elseif (!in_array($ext, $allowed, true) || !$mimeOk) {
                $this->warnings[] = "“{$field['label']}”: only " . strtoupper(implode(', ', $allowed)) . ' files are allowed.';
            } elseif ($upload->getSize() > $maxKb * 1024) {
                $this->warnings[] = "“{$field['label']}”: the file is larger than " . ($maxKb / 1024) . ' MB.';
            } else {
                $dir = public_path('uploads/site');
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                $name = date('Ymd') . '-' . Str::random(16) . '.' . ($ext === 'jpeg' ? 'jpg' : ($ext ?: $guessed));
                $upload->move($dir, $name);

                return 'uploads/site/' . $name;
            }
        }

        $value = trim((string) ($raw['value'] ?? ''));
        if ($value === '') {
            return '';
        }
        // Keep site-relative paths and http(s) URLs only.
        if (preg_match('#^https?://#i', $value)) {
            return Str::limit($value, 1000, '');
        }
        if (preg_match('#^/?[\w\-./]+$#', $value) && !str_contains($value, '..')) {
            return Str::limit(ltrim($value, '/'), 1000, '');
        }

        return '';
    }

    private function safeLink(string $href): string
    {
        $href = trim($href);
        if (preg_match('#^\s*(javascript|data|vbscript):#i', $href)) {
            return '';
        }

        return Str::limit($href, 1000, '');
    }

    /** Accepts a pasted <iframe> or a plain URL; keeps only an https Google Maps URL. */
    private function mapSrc(string $text): string
    {
        if (preg_match('/src=["\']([^"\']+)["\']/i', $text, $m)) {
            $text = html_entity_decode($m[1]);
        }
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        if (!preg_match('#^https://(www\.)?google\.[a-z.]+/maps#i', $text) && !preg_match('#^https://maps\.google\.[a-z.]+/#i', $text)) {
            $this->warnings[] = 'Google Map: paste the embed code or link from Google Maps (it must start with https://www.google.com/maps).';
            return (string) SiteContent::get('school.map_embed', '');
        }

        return Str::limit($text, 2000, '');
    }
}
