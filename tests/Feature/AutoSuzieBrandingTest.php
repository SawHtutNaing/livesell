<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->withoutVite();
});

test('login exposes the shop logo and installation metadata', function () {
    $this->get('/login')->assertOk()
        ->assertSee('Auto Suzie Myat')
        ->assertSee('branding/auto-suzie-myat-logo.webp')
        ->assertSee('manifest.json?v=auto-suzie-myat-v1', false)
        ->assertSee('name="apple-mobile-web-app-title" content="Auto Suzie Myat"', false)
        ->assertSee('icons/apple-touch-icon.png?v=auto-suzie-myat-v1', false)
        ->assertDontSee('Vehicle POS')->assertDontSee('SmartWear');
});

test('the signed in layout shares the installation brand', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()
        ->assertSee('Auto Suzie Myat')
        ->assertSee('icons/icon-192.png?v=auto-suzie-myat-v1', false)
        ->assertSee('manifest.json?v=auto-suzie-myat-v1', false)
        ->assertDontSee('Vehicle POS');
});

test('install manifest references real correctly sized app icons', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);
    expect($manifest['name'])->toBe('Auto Suzie Myat')
        ->and($manifest['short_name'])->toBe('Auto Suzie Myat')
        ->and($manifest['id'])->toBe('/')
        ->and($manifest['start_url'])->toBe('/')
        ->and($manifest['display'])->toBe('standalone');

    foreach ($manifest['icons'] as $icon) {
        $path = public_path(ltrim(parse_url($icon['src'], PHP_URL_PATH), '/'));
        $dimensions = getimagesize($path);
        expect($dimensions[0].'x'.$dimensions[1])->toBe($icon['sizes']);
    }

    $apple = getimagesize(public_path('icons/apple-touch-icon.png'));
    expect([$apple[0], $apple[1]])->toBe([180, 180])
        ->and(array_column($manifest['icons'], 'purpose'))->toContain('maskable');
});

test('Myanmar quantity wording is suitable for vehicle parts', function () {
    $translations = json_decode(file_get_contents(lang_path('my.json')), true, flags: JSON_THROW_ON_ERROR);
    expect($translations['pcs'])->toBe('ခု');
    foreach ($translations as $value) {
        expect($value)->not->toContain('ထည်');
    }
});

test('legacy clothing unit labels are renamed while retaining their ids', function () {
    $id = DB::table('units')->insertGetId(['name' => 'ထည်']);
    $bodyId = DB::table('units')->insertGetId(['name' => 'ကိုယ်ထည်']);
    $migration = require database_path('migrations/2026_12_17_000004_rename_clothing_unit_labels.php');
    $migration->up();
    expect(DB::table('units')->where('id', $id)->value('name'))->toBe('Pcs')
        ->and(DB::table('units')->where('id', $bodyId)->value('name'))->toBe('ကိုယ်ထည်');
});
