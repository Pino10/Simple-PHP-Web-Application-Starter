<?php

require_once __DIR__ . '/../includes/functions.php';

it('sanitizes input by stripping tags and trimming', function () {
    $input = "  <b>Hello</b>\n";
    expect(sanitize_input($input))->toBe('Hello');
});

it('validates emails correctly', function () {
    expect(validate_email('user@example.com'))->toBe('user@example.com');
    expect(validate_email('not-an-email'))->toBeFalse();
});

it('generates a 64-char hex token', function () {
    $token = generate_random_token();
    expect(is_string($token))->toBeTrue();
    expect(strlen($token))->toBe(64);
});

