<?php
declare(strict_types=1);

function publicationSelection(string $type, string $id, array $row): string
{
    $payload = json_encode([$type, $id, $row], JSON_THROW_ON_ERROR);
    return $id.':'.hash_hmac('sha256', $payload, $_SESSION['setup_token']);
}

function publicationBatch(mixed $raw): array
{
    if (!is_array($raw) || count($raw) < 1 || count($raw) > 20) {
        throw new DomainException('Zaznacz od 1 do 20 pozycji do publikacji.');
    }
    $selected = [];
    foreach ($raw as $value) {
        if (!is_string($value) || !preg_match('/\A([a-z0-9][a-z0-9-]{0,89}):[a-f0-9]{64}\z/iD', $value, $match)) {
            throw new DomainException('Odśwież podgląd przed publikacją.');
        }
        $selected[$match[1]] = $value;
    }
    ksort($selected, SORT_STRING);
    return $selected;
}
