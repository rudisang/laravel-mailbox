<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Rudisang\Mailbox\Storage\MessageStore;
use Workbench\App\Mail\HostileMail;
use Workbench\App\Mail\WelcomeMail;

function mailboxHtmlPreview(string $html): DOMDocument
{
    Mail::html($html, fn ($message) => $message->to('v@example.com')->subject('Site images'));
    $id = mailboxStore()->list()[0]->id;
    $preview = test()->get('/_mailbox/messages/'.$id.'/preview/html')->assertOk();
    $document = new DOMDocument;
    $document->loadHTML($preview->getContent());

    return $document;
}

it('serves a sandboxed, csp-protected html preview with cid images resolved to part urls', function () {
    Mail::to('v@example.com')->send(new WelcomeMail('Ada'));
    $id = app(MessageStore::class)->list()[0]->id;

    $response = $this->get('/_mailbox/messages/'.$id.'/preview/html');

    $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy', 'no-referrer');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $csp = $response->headers->get('Content-Security-Policy');
    $partsPrefix = rtrim((string) config('app.url'), '/').'/_mailbox/messages/'.$id.'/parts/';
    expect($csp)
        ->toContain("default-src 'none'")
        ->toContain('img-src data: '.$partsPrefix)
        ->not->toContain("img-src 'self'")
        ->toContain('sandbox')
        ->toContain("frame-ancestors 'self'");
    expect($response->getContent())->toContain('src="'.$partsPrefix)->not->toContain('href=');
});

it('shows local site images from public files without allowing arbitrary image URLs or private files', function () {
    $this->app->usePublicPath($this->mailboxStoragePath.'/public');
    File::ensureDirectoryExists(public_path('images'));
    $logo = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
    File::put(public_path('images/site logo.png'), base64_decode($logo));
    File::put(public_path('images/fake.png'), '<html>private</html>');
    File::put($this->mailboxStoragePath.'/private.png', base64_decode($logo));

    $document = mailboxHtmlPreview('<img src="'.asset('images/site%20logo.png').'?v=2" alt="Header">'
        .'<img src="/images/site%20logo.png" alt="Footer">'
        .'<img src="https://tracker.example/images/site%20logo.png">'
        .'<img src="//tracker.example/images/site%20logo.png">'
        .'<img src="/%2e%2e/private.png"><img src="/images/fake.png"><img src="/logout">');

    $sources = [];
    foreach ($document->getElementsByTagName('img') as $image) {
        if ($image->hasAttribute('src')) {
            $sources[$image->getAttribute('alt')] = $image->getAttribute('src');
        }
    }

    expect($sources)->toBe([
        'Header' => 'data:image/png;base64,'.$logo,
        'Footer' => 'data:image/png;base64,'.$logo,
    ]);
});

it('displays local header backgrounds in styles and email tables', function () {
    $this->app->usePublicPath($this->mailboxStoragePath.'/public');
    File::ensureDirectoryExists(public_path());
    File::copy(__DIR__.'/../../../workbench/resources/images/mailbox.png', public_path('banner.png'));

    $document = mailboxHtmlPreview('<style>.header {background: url("/banner.png?v=1") center}</style>'
        .'<div class="header">Header</div><div style="background-image:url(./banner.png)">Footer</div>'
        .'<table><tr><td background="/banner.png">Title</td><td background="//tracker.example/banner.png">Ad</td></tr></table>');

    expect($document->getElementsByTagName('style')->item(0)->textContent)->toContain('data:image/png;base64,')
        ->and($document->getElementsByTagName('div')->item(1)->getAttribute('style'))->toContain('data:image/png;base64,')
        ->and($document->getElementsByTagName('td')->item(0)->getAttribute('background'))->toStartWith('data:image/png;base64,')
        ->and($document->getElementsByTagName('td')->item(1)->hasAttribute('background'))->toBeFalse();
});

it('resolves the public storage link but refuses links out of either public directory', function () {
    $this->app->usePublicPath($this->mailboxStoragePath.'/public');
    $disk = $this->mailboxStoragePath.'/uploads';
    config(['filesystems.disks.public.root' => $disk]);
    File::ensureDirectoryExists(public_path());
    File::ensureDirectoryExists($disk);
    symlink($disk, public_path('storage'));
    $image = __DIR__.'/../../../workbench/resources/images/mailbox.png';
    File::copy($image, $disk.'/brand.png');
    symlink($image, public_path('outside.png'));
    symlink($image, $disk.'/outside.png');

    $document = mailboxHtmlPreview('<img src="/storage/brand.png"><img src="/outside.png"><img src="/storage/outside.png">');
    $images = $document->getElementsByTagName('img');
    expect($images->item(0)->getAttribute('src'))->toStartWith('data:image/png;base64,')
        ->and($images->item(1)->hasAttribute('src'))->toBeFalse()
        ->and($images->item(2)->hasAttribute('src'))->toBeFalse();
})->skip(fn (): bool => PHP_OS_FAMILY === 'Windows', 'Symlink creation is not reliably available on Windows.');

it('neuters hostile mail and lists its links and diagnostics in the workbench', function () {
    Mail::to('v@example.com')->send(new HostileMail);
    $id = app(MessageStore::class)->list()[0]->id;

    $preview = $this->get('/_mailbox/messages/'.$id.'/preview/html');
    expect(strtolower($preview->getContent()))
        ->not->toContain('<script')
        ->not->toContain('onload')
        ->not->toContain('src="https://evil.example.com')
        ->not->toContain('href="https://evil.example.com');

    $detail = $this->get('/_mailbox/messages/'.$id.'?partial=detail');
    $detail->assertOk()->assertSee('reset-password?token=SECRET123')->assertSee('html.scripts_removed')->assertDontSee('<script>alert', false);
    $text = $this->get('/_mailbox/messages/'.$id.'/preview/text');
    $text->assertOk()->assertHeader('Content-Security-Policy');
    expect($text->headers->get('Cache-Control'))->toContain('no-store');
});

it('escapes hostile subjects in the workbench dom', function () {
    Mail::to('v@example.com')->send(new HostileMail);

    $this->get('/_mailbox')->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
});
