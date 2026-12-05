<?php
declare(strict_types=1);

function crmChecklist(array $post): array
{
    $completed = is_array($post['checked'] ?? null) ? $post['checked'] : [];
    $items = array_values(array_filter(array_map('trim', explode("\n", salesText($post, 'checklist', 3000))), static fn(string $line): bool => $line !== ''));
    if (count($items) > 25) throw new DomainException('Lista kontrolna może mieć maksymalnie 25 pozycji.');
    if (count($items) !== count(array_unique($items))) throw new DomainException('Każda pozycja listy kontrolnej musi być unikatowa.');
    return array_map(static function (string $item) use ($completed): array {
        if (!preg_match('/\A.{0,180}\z/su',$item)) throw new DomainException('Pozycja listy kontrolnej może mieć do 180 znaków.');
        return ['label'=>$item, 'done'=>in_array(hash('sha256', $item), $completed, true)];
    }, $items);
}

function crmSaveTask(PDO $db, array $post, int $actor): int
{
    $id = salesId($post['id'] ?? null);
    $links = ['client_id'=>erpOptionalId($post['client_id']??null), 'quote_id'=>erpOptionalId($post['quote_id']??null)];
    $title = salesText($post, 'title', 180, true);
    $notes = salesText($post, 'notes', 3500);
    $kind = salesChoice($post, 'kind', CRM_TASK_KINDS);
    $priority = salesChoice($post, 'priority', ERP_PRIORITIES);
    $frequency = salesChoice($post, 'frequency', CRM_FREQUENCY);
    $due = erpDateTime($post['due_at'] ?? null, true);
    $reminder = erpDateTime($post['reminder_at'] ?? null);
    if ($reminder !== null && $reminder > $due) throw new DomainException('Przypomnienie nie może przypadać po terminie zadania.');
    $checklist = crmChecklist($post);
    return salesAtomic($db, static function () use ($db,$post,$actor,$id,$links,$title,$notes,$kind,$priority,$frequency,$due,$reminder,$checklist): int {
        $job = null;
        if (erpMigrated($db,'1007.2')) {
            $jobId = erpOptionalId($post['job_id']??null);
            $job = $jobId ? erpJob($db,$jobId) : null;
            if ($jobId && !$job) throw new DomainException('Nie znaleziono realizacji.');
            if ($job) {
                foreach (array_keys($links) as $key) {
                    if ($links[$key] && $job[$key] && $links[$key] !== (int)$job[$key]) {
                        throw new DomainException('Sprawdź powiązania z realizacją.');
                    }
                    $links[$key] ??= $job[$key]===null?null:(int)$job[$key];
                }
            }
        }
        $inquiry = $links['quote_id'] ? salesInquiry($db, $links['quote_id']) : null;
        if ($links['quote_id'] && !$inquiry) throw new DomainException('Nie znaleziono powiązanego zapytania.');
        $client = $links['client_id'] ?? $inquiry['client_id'] ?? null;
        if ($client) {
            $card = crmCanonicalClient($db, (int)$client, true);
            if ($card['archived_at']) throw new DomainException('Przywróć powiązanego klienta z archiwum.');
            $client = (int)$card['id'];
        }
        if ($inquiry && $inquiry['client_id'] && $client !== (int)$inquiry['client_id']) {
            throw new DomainException('Wybrane zapytanie należy do innej karty klienta.');
        }
        $owner = erpStaff($db, $post['owner_id'] ?? null);
        $anchor = (int)erpLocalDate($due, 'j');
        $fields = [$client,$links['quote_id'],$owner,$title,$kind,$notes,salesJson($checklist),$priority,$due,$reminder,$frequency];
        if ($id) {
            $current = salesOne($db, 'SELECT * FROM af_crm_tasks WHERE id=? FOR UPDATE', [$id]);
            if (!$current || $current['completed_at'] || (int)$current['version'] !== salesId($post['version'] ?? null)) {
                throw new DomainException('Zadanie zostało zakończone albo zmienione. Odśwież jego kartę.');
            }
            if ($current['due_at'] === $due && $current['frequency'] === $frequency) $anchor = (int)$current['recurrence_day'];
            salesQuery($db, 'UPDATE af_crm_tasks SET client_id=?,quote_id=?,owner_id=?,title=?,kind=?,notes=?,checklist=?,priority=?,
                due_at=?,reminder_at=?,frequency=?,recurrence_day=?,version=version+1,updated_at=UTC_TIMESTAMP() WHERE id=?', [...$fields,$anchor,$id]);
        } else {
            salesQuery($db, 'INSERT INTO af_crm_tasks(client_id,quote_id,owner_id,title,kind,notes,checklist,priority,due_at,reminder_at,
                frequency,recurrence_day,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())', [...$fields,$anchor]);
            $id = (int)$db->lastInsertId();
        }
        if ($job) salesQuery($db,'INSERT INTO af_erp_job_tasks(task_id,job_id) VALUES(?,?) ON DUPLICATE KEY UPDATE job_id=VALUES(job_id)',[$id,$job['id']]);
        elseif (erpMigrated($db,'1007.2') && array_key_exists('job_id',$post)) salesQuery($db,'DELETE FROM af_erp_job_tasks WHERE task_id=?',[$id]);
        salesEvent($db, 'task', $id, 'crm_task_saved', $actor, ['status'=>CRM_TASK_KINDS[$kind]]);
        return $id;
    });
}

function crmNextTaskDate(array $task): DateTimeImmutable
{
    $local = (new DateTimeImmutable($task['due_at'], new DateTimeZone('UTC')))->setTimezone(erpWarsaw());
    if ($task['frequency'] === 'monthly') {
        $first = $local->modify('first day of next month');
        $day = min(max(1, (int)$task['recurrence_day']), (int)$first->format('t'));
        return $first->setDate((int)$first->format('Y'), (int)$first->format('m'), $day);
    }
    return $local->modify($task['frequency'] === 'weekly' ? '+1 week' : '+1 day');
}

function crmCompleteTask(PDO $db, array $post, int $actor): int
{
    $id = salesId($post['id'] ?? null);
    return salesAtomic($db, static function () use ($db,$post,$actor,$id): int {
        $task = salesOne($db, 'SELECT * FROM af_crm_tasks WHERE id=? FOR UPDATE', [$id]);
        if (!$task) throw new DomainException('Nie znaleziono zadania.');
        if ($task['completed_at']) return $id;
        if ((int)$task['version'] !== salesId($post['version'] ?? null)) throw new DomainException('Zadanie zostało zmienione. Odśwież jego kartę.');
        $checklist = salesReadJson($task['checklist']);
        foreach ($checklist as $item) {
            if (!$item['done']) throw new DomainException('Zapisz wykonanie wszystkich pozycji listy kontrolnej.');
        }
        salesQuery($db, 'UPDATE af_crm_tasks SET completed_at=UTC_TIMESTAMP(),updated_at=UTC_TIMESTAMP(),version=version+1 WHERE id=?', [$id]);
        salesEvent($db, 'task', $id, 'crm_task_completed', $actor);
        if ($task['frequency'] !== '') {
            $next = crmNextTaskDate($task);
            $offset = $task['reminder_at'] === null ? null : strtotime($task['due_at'].' UTC') - strtotime($task['reminder_at'].' UTC');
            $reminder = $offset === null ? null : gmdate('Y-m-d H:i:s', $next->getTimestamp()-$offset);
            $checklist = array_map(static fn(array $item): array => ['label'=>$item['label'],'done'=>false], $checklist);
            salesQuery($db, 'INSERT INTO af_crm_tasks(client_id,quote_id,owner_id,title,kind,notes,checklist,priority,due_at,reminder_at,
                frequency,recurrence_day,previous_id,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())',
                [$task['client_id'],$task['quote_id'],$task['owner_id'],$task['title'],$task['kind'],$task['notes'],salesJson($checklist),
                    $task['priority'],erpUtc($next),$reminder,$task['frequency'],$task['recurrence_day'],$id]);
            $nextId=(int)$db->lastInsertId();
            if (erpMigrated($db,'1007.2')) salesQuery($db,'INSERT INTO af_erp_job_tasks(task_id,job_id) SELECT ?,job_id FROM af_erp_job_tasks WHERE task_id=?',[$nextId,$id]);
            salesEvent($db, 'task', $nextId, 'crm_task_repeated', $actor, ['status'=>'Po zadaniu #'.$id]);
        }
        return $id;
    });
}
