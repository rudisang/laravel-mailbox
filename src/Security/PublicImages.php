<?php

declare(strict_types=1);

namespace Rudisang\Mailbox\Security;

use finfo;
use Rudisang\Mailbox\Support\Limits;

/** @internal Resolves static assets for one preview without making HTTP requests. */
final class PublicImages
{
    private int $remainingBytes;

    private int $remainingFiles;

    /** @var list<string> */
    private array $prefixes = [];

    public function __construct(Limits $limits)
    {
        $this->remainingBytes = $limits->previewBytes;
        $this->remainingFiles = $limits->parts;

        // A queued email can use HTTPS even when the workbench runs on HTTP.
        // Match the entire authority and path prefix, including any port.
        foreach (array_unique([asset(''), url('/'), (string) config('app.url')]) as $base) {
            $prefix = preg_replace('~^https?://~i', '//', rtrim($base, '/').'/') ?? '';

            if (str_starts_with($prefix, '//')) {
                $this->prefixes[] = $prefix;
            }
        }
    }

    public function dataUri(string $source): ?string
    {
        if ($this->remainingFiles <= 0 || $this->remainingBytes <= 0) {
            return null;
        }

        $path = $this->relativePath($source);

        if ($path === null) {
            return null;
        }

        $this->remainingFiles--;
        $root = $this->publicRoot($path);
        $file = realpath(public_path($path));

        if ($root === null || $file === false || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || ! is_file($file)) {
            return null;
        }

        $size = @filesize($file);

        if ($size === false || $size < 1 || $size > $this->remainingBytes) {
            return null;
        }

        $this->remainingBytes -= $size;
        $bytes = @file_get_contents($file, false, null, 0, $size);

        if ($bytes === false || strlen($bytes) !== $size) {
            return null;
        }

        $type = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        return in_array($type, AttachmentPolicy::INLINE_TYPES, true)
            ? 'data:'.$type.';base64,'.base64_encode($bytes)
            : null;
    }

    public function inlineCss(string $css): string
    {
        // Only substitute simple url() values. The preview CSP still applies
        // to all CSS, including unrecognised syntax and remote backgrounds.
        return preg_replace_callback(
            '~\burl\(\s*+(["\']?)([^()"\'\\\\]{1,2048})\1\s*\)~i',
            function (array $match): string {
                $uri = $this->dataUri(trim($match[2]));

                return $uri === null ? $match[0] : 'url('.$uri.')';
            },
            $css,
        ) ?? $css;
    }

    private function publicRoot(string $path): ?string
    {
        // Laravel's storage:link points outside public/. Trust only the
        // configured public disk, and only when the link actually targets it.
        if (str_starts_with($path, 'storage/') && is_link(public_path('storage'))) {
            $disk = config('filesystems.disks.public.root');
            $target = realpath(public_path('storage'));

            return is_string($disk) && $disk !== '' && $target !== false && $target === realpath($disk)
                ? $target
                : null;
        }

        return realpath(public_path()) ?: null;
    }

    private function relativePath(string $source): ?string
    {
        $source = preg_replace('~^https?://~i', '//', $source) ?? '';
        foreach ($this->prefixes as $prefix) {
            if (str_starts_with($source, $prefix)) {
                $source = substr($source, strlen($prefix));

                break;
            }
        }

        $path = rawurldecode(substr($source, 0, strcspn($source, '?#')));

        if (str_starts_with($path, './')) {
            $path = substr($path, 2);
        }

        if (str_starts_with($path, '//')
            || preg_match('/[\x00-\x1f\x7f:\\\\]/', $path)
            || preg_match('~(?:^|/)\.~', $path)
            || ! preg_match('/\.(?:png|jpe?g|gif|webp|bmp)$/iD', $path)) {
            return null;
        }

        return ltrim($path, '/');
    }
}
