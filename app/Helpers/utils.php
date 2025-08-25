<?php


function identifyAndNormalizeUsername(string $input): array
{
    $originalInput = $input;
    $trimmedInput = trim($input);
    $emailRegex = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/i';

    if (preg_match($emailRegex, $trimmedInput)) {
        return [
            'type' => 'email',
            'value' => $trimmedInput,
            'original' => $originalInput,
        ];
    }

    $cleanedMobileInput = $trimmedInput;
    $leadingPlus = '';

    if (str_starts_with($cleanedMobileInput, '+')) {
        $leadingPlus = '+';
        $cleanedMobileInput = substr($cleanedMobileInput, 1);
    }

    $cleanedMobileInput = preg_replace('/\D/', '', $cleanedMobileInput);
    $cleanedMobileInput = $leadingPlus . $cleanedMobileInput;
    $iranianMobileRegex = '/^(?:0|\+98|98)?(9\d{9})$/';

    if (preg_match($iranianMobileRegex, $cleanedMobileInput, $matches)) {
        $normalizedMobile = '0' . $matches[1];
        return [
            'type' => 'phone',
            'value' => $normalizedMobile,
            'original' => $originalInput,
        ];
    }

    return [
        'type' => 'unknown',
        'value' => $trimmedInput,
        'original' => $originalInput,
    ];
}

function normalizePhone(string $input): string
{
    $cleanedMobileInput = trim($input);
    $leadingPlus = '';

    if (str_starts_with($cleanedMobileInput, '+')) {
        $leadingPlus = '+';
        $cleanedMobileInput = substr($cleanedMobileInput, 1);
    }

    $cleanedMobileInput = preg_replace('/\D/', '', $cleanedMobileInput);
    $cleanedMobileInput = $leadingPlus . $cleanedMobileInput;
    $iranianMobileRegex = '/^(?:0|\+98|98)?(9\d{9})$/';

    if (preg_match($iranianMobileRegex, $cleanedMobileInput, $matches)) {
        return '0' . $matches[1];
    }

    throw new InvalidArgumentException("Invalid phone number format: {$input}");
}

function generateAutomaticPassword(): string
{
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $password = '';
    for ($i = 0; $i < 8; $i++) {
        $password .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $password;
}

