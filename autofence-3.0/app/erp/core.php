<?php
declare(strict_types=1);

const ERP_MODULES = [
    'lejek' => ['Lejek sprzedażowy', '1007'],
    'zadania' => ['Zadania i przypomnienia', '1007'],
];

const ERP_PRIORITIES = ['low'=>'Niski', 'normal'=>'Zwykły', 'high'=>'Wysoki', 'urgent'=>'Pilny'];

function erpModuleReady(string $module, array $versions): bool
{
    return isset(ERP_MODULES[$module]) && in_array(ERP_MODULES[$module][1], $versions, true);
}

function erpMigrated(PDO $db, string $version = '1007'): bool
{
    return (bool)salesQuery($db, 'SELECT 1 FROM af_migrations WHERE version=?', [$version])->fetchColumn();
}

function erpWarsaw(): DateTimeZone
{
    return new DateTimeZone('Europe/Warsaw');
}

function erpLocalDate(?string $utc, string $format = 'Y-m-d\TH:i'): string
{
    if ($utc === null || $utc === '') return '';
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(erpWarsaw())->format($format);
}

function erpUtc(DateTimeImmutable $date): string
{
    return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function erpDateTime(mixed $value, bool $required = false): ?string
{
    if ($value === '' || $value === null) {
        if ($required) throw new DomainException('Wpisz datę i godzinę.');
        return null;
    }
    if (!is_string($value) || !preg_match('/\A20\d\d-\d\d-\d\dT\d\d:\d\d\z/D', $value)) {
        throw new DomainException('Wpisz prawidłową datę i godzinę.');
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, erpWarsaw());
    if (!$date || $date->format('Y-m-d\TH:i') !== $value) {
        throw new DomainException('Wpisz prawidłową datę i godzinę w strefie Europe/Warsaw.');
    }
    return erpUtc($date);
}

function erpOptionalId(mixed $value): ?int
{
    if ($value === '' || $value === null) return null;
    $id = salesId($value);
    if (!$id) throw new DomainException('Sprawdź numer powiązanego rekordu.');
    return $id;
}

function erpStaffOptions(PDO $db): array
{
    return [''=>'Nieprzypisany'] + $db->query('SELECT id,email FROM af_admins ORDER BY email')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function erpStaff(PDO $db, mixed $raw): ?int
{
    $id = erpOptionalId($raw);
    if ($id && !salesOne($db, 'SELECT id FROM af_admins WHERE id=?', [$id])) {
        throw new DomainException('Nie znaleziono osoby odpowiedzialnej.');
    }
    return $id;
}

function erpPeriod(string $period): array
{
    $today = new DateTimeImmutable('today', erpWarsaw());
    return match ($period) {
        'kwartal' => [$today->modify('first day of this month')->modify('-'.(((int)$today->format('n')-1)%3).' months'), '+3 months', '-3 months', 4],
        'rok' => [$today->setDate((int)$today->format('Y'), 1, 1), '+1 year', '-1 year', 4],
        default => [$today->modify('first day of this month'), '+1 month', '-1 month', 6],
    };
}

function erpDispatch(PDO $db, string $module, string $action, int $actor): void
{
    if ($module === 'lejek') {
        $id = crmSaveDeal($db, $_POST, $actor, $action);
        $detail = $action === 'erp-deal-save' || ($_POST['detail'] ?? '') === '1';
        salesFlash('Zapisano kartę lejka.', salesUrl('lejek', $detail ? ['id'=>$id] : []));
        return;
    }
    if ($module === 'zadania') {
        $id = match ($action) {
            'erp-task-save' => crmSaveTask($db, $_POST, $actor),
            'erp-task-complete' => crmCompleteTask($db, $_POST, $actor),
            default => throw new DomainException('Wybierz prawidłową operację zadania.'),
        };
        salesFlash($action === 'erp-task-complete' ? 'Zakończono zadanie.' : 'Zapisano zadanie.', salesUrl('zadania', ['id'=>$id]));
        return;
    }
    if ($module === 'klienci') {
        $id = crmClientAction($db, $action, $_POST, $actor);
        salesFlash('Zaktualizowano kartę klienta.', salesUrl('klienci', ['id'=>$id]));
        return;
    }
    throw new DomainException('Wybierz prawidłową operację.');
}
