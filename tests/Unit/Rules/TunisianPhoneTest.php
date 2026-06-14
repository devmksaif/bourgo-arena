<?php

use App\Rules\TunisianPhone;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

uses(TestCase::class);

test('accepts +216XXXXXXXX format', function () {
    $rule = new TunisianPhone;

    $validator = Validator::make(['phone' => '+21620123456'], [
        'phone' => [$rule],
    ]);

    expect($validator->passes())->toBeTrue();
});

test('accepts 8-digit local format', function () {
    $rule = new TunisianPhone;

    $validator = Validator::make(['phone' => '20123456'], [
        'phone' => [$rule],
    ]);

    expect($validator->passes())->toBeTrue();
});

test('accepts +216 with spaces and dashes', function () {
    $rule = new TunisianPhone;

    $validator = Validator::make(['phone' => '+216 20 123 456'], [
        'phone' => [$rule],
    ]);

    expect($validator->passes())->toBeTrue();
});

test('rejects non-Tunisian international number', function () {
    $rule = new TunisianPhone;

    $validator = Validator::make(['phone' => '+33612345678'], [
        'phone' => [$rule],
    ]);

    expect($validator->fails())->toBeTrue();
});

test('rejects too short number', function () {
    $rule = new TunisianPhone;

    $validator = Validator::make(['phone' => '12345'], [
        'phone' => [$rule],
    ]);

    expect($validator->fails())->toBeTrue();
});

test('rejects too long number', function () {
    $rule = new TunisianPhone;

    $validator = Validator::make(['phone' => '1234567890123'], [
        'phone' => [$rule],
    ]);

    expect($validator->fails())->toBeTrue();
});

test('rejects empty string', function () {
    $rule = new TunisianPhone;

    $validator = Validator::make(['phone' => ''], [
        'phone' => ['required', $rule],
    ]);

    expect($validator->fails())->toBeTrue();
});

test('normalize adds +216 prefix to 8-digit number', function () {
    expect(TunisianPhone::normalize('20123456'))->toBe('+21620123456');
});

test('normalize returns +216XXXXXXXX unchanged', function () {
    expect(TunisianPhone::normalize('+21620123456'))->toBe('+21620123456');
});

test('normalize strips spaces and dashes', function () {
    expect(TunisianPhone::normalize('+216 20 123 456'))->toBe('+21620123456');
    expect(TunisianPhone::normalize('+216-20-123-456'))->toBe('+21620123456');
});

test('format displays +216 XX XXX XXX', function () {
    expect(TunisianPhone::format('+21620123456'))->toBe('+216 20 123 456');
    expect(TunisianPhone::format('20123456'))->toBe('+216 20 123 456');
});
