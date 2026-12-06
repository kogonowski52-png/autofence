<?php
declare(strict_types=1);

const ERP_MODULES = [
    'lejek' => ['Lejek sprzedażowy', '1007'],
    'zadania' => ['Zadania i przypomnienia', '1007'],
    'kalendarz' => ['Kalendarz', '1007.2'],
    'pomiary' => ['Pomiary', '1007.2'],
    'zlecenia' => ['Realizacje', '1007.2'],
    'ekipy' => ['Ekipy i pracownicy', '1007.2'],
    'warsztat' => ['Zlecenia produkcyjne', '1007.3'],
    'magazyn' => ['Magazyn', '1007.3'],
    'dostawcy' => ['Dostawcy', '1007.3'],
    'zamowienia' => ['Zamówienia materiałów', '1007.3'],
    'finanse' => ['Finanse i rentowność', '1007.4'],
    'dokumenty' => ['Dokumenty i protokoły', '1007.4'],
    'serwis' => ['Serwis i gwarancja', '1007.5'],
    'przetargi' => ['Przetargi', '1007.5'],
    'uzytkownicy' => ['Użytkownicy i uprawnienia', '1007.6'],
    'konto' => ['Moje konto', '1007.6'],
    'powiadomienia' => ['Powiadomienia', '1007.6'],
    'szukaj' => ['Szukaj w panelu', '1007.6'],
    'seo-centrum' => ['Centrum SEO', '1008'],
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

function erpDispatch(PDO $db, array $config, string $module, string $action, int $actor,array $access): void
{
    if ($module === 'seo-centrum') {
        if (!erpRight($access, 'settings')) throw new DomainException('Brak uprawnienia do edycji SEO.');
        if ($action === 'erp-seo-mode') {
            seoSaveMode($db, $config, $_POST, $actor);
            salesFlash('Zapisano tryb indeksowania.', salesUrl($module));
        } elseif ($action === 'erp-seo-rate' && erpMigrated($db, '1008.2')) {
            seoChangeRate($db, require __DIR__.'/../../config/pricing.php', $_POST, $actor);
            salesFlash('Zapisano ustawienie publikacji stawki.', salesUrl($module, ['sekcja'=>'cennik']));
        } elseif ($action === 'erp-seo-article' && erpMigrated($db,'1010.5')) {
            $slug = seoArticleSave($db,$config,$_POST,$actor,$config['seo_article_records']);
            salesFlash('Zapisano poradnik.',salesUrl($module,['sekcja'=>'redakcja','tekst'=>$slug]).'#edytor-poradnika');
        } elseif ($action === 'erp-seo-article-restore' && erpMigrated($db,'1010.5')) {
            $slug = catalogRequireKey($_POST,'slug',90);
            seoArticleRestore($db,$slug,salesId($_POST['revision']??null),$actor,$config['seo_article_records'][$slug] ?? []);
            salesFlash('Przywrócono treść jako szkic.',salesUrl($module,['sekcja'=>'redakcja','tekst'=>$slug]).'#edytor-poradnika');
        } elseif ($action === 'erp-seo-local' && erpMigrated($db,'1008.3')) {
            $pair = salesAtomic($db,static function() use ($db,$config): string {
                seoSettingsLock($db);
                return seoLocalServiceSave($db,$config,$_POST);
            });
            salesFlash('Zapisano usługę lokalną.',salesUrl($module,['sekcja'=>'uslugi-lokalne','para'=>$pair]).'#edycja-uslugi-lokalnej');
        } elseif ($action === 'erp-seo-town-batch' && erpMigrated($db, '1008.3')) {
            $count = seoTownPublishBatch($db, $actor, $_POST,$config);
            salesFlash('Opublikowano miejscowości: '.$count.'.', salesUrl($module, ['sekcja'=>'miejscowosci']));
        } elseif ($action === 'erp-seo-town' && erpMigrated($db, '1008.3')) {
            $slug = salesAtomic($db,static function() use ($db,$actor,$config): string {
                seoSettingsLock($db);
                return seoTownSave($db,$actor,$_POST,$config);
            });
            salesFlash('Zapisano miejscowość.', salesUrl($module, ['sekcja'=>'miejscowosci','miasto'=>$slug]).'#edycja-miasta');
        } elseif ($action === 'erp-seo-quality-review') {
            salesAtomic($db,static function() use ($db,$config,$actor): void {
                seoSettingsLock($db);
                seoQualityReviewSave($db,$config,$_POST,$actor);
            });
            salesFlash('Zapisano przegląd jakości.',salesUrl($module,['sekcja'=>'jakosc']));
        } elseif ($action === 'erp-seo-quality-settings') {
            $review = catalogIntField($_POST['review_threshold']??null,45,90);
            $block = catalogIntField($_POST['block_threshold']??null,$review+3,99);
            seoUpdateSettings($db,$actor,static fn(array $settings): array => ['quality_thresholds'=>compact('review','block')]+$settings);
            salesFlash('Zapisano progi audytu.',salesUrl($module,['sekcja'=>'jakosc']));
        } elseif (erpMigrated($db,'1008.4')) {
            $args = match($action) {
                'erp-seo-page','erp-seo-restore' => ['sekcja'=>'strony','adres'=>seoSavePage($db,$config,$actor,$_POST,$action==='erp-seo-restore')],
                'erp-seo-redirect' => seoAdminRedirect($db,$config,$actor,$_POST),
                'erp-seo-verification' => seoAdminVerification($db,$actor,$_POST),
                'erp-seo-search-import' => seoAdminSearchImport($db,$actor,$_FILES['search_csv']??[],$_POST),
                'erp-seo-analytics' => erpMigrated($db,'1008.5') ? seoSaveAnalytics($db,$actor,$_POST)
                    : throw new DomainException('Zastosuj migrację analityki.'),
                default => throw new DomainException('Wybierz dostępną operację SEO.'),
            };
            salesFlash('Zapisano zmiany w centrum SEO.',salesUrl($module,$args));
        } else throw new DomainException('Wybierz dostępną operację SEO.');
        return;
    }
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
    if ($module === 'kalendarz') {
        $id = match ($action) {
            'erp-calendar-save' => erpSaveCalendar($db,$_POST,$actor),
            'erp-calendar-cancel' => erpSaveCalendar($db,$_POST,$actor,true),
            default => throw new DomainException('Wybierz operację kalendarza.'),
        };
        salesFlash('Zaktualizowano harmonogram.',salesUrl($module,['id'=>$id]));
        return;
    }
    if ($module === 'pomiary') {
        $id = salesId($_POST['id']??null);
        if ($action === 'erp-measurement-project' && salesOne($db,'SELECT id FROM af_erp_measurements WHERE id=?',[$id])) {
            $_SESSION['af_measurement_plan'] = ['id'=>$id,'actor'=>$actor,'expires'=>time()+300];
            header('Location: /planer-ogrodzenia?pomiar=1',true,303);
            return;
        }
        if ($action !== 'erp-measurement-save') throw new DomainException('Wybierz zapisany pomiar.');
        $id = erpSaveMeasurement($db,$_POST,$_FILES['documents']??[],$actor,$_FILES['photos']??[]);
        salesFlash('Zapisano pomiar.',salesUrl($module,['id'=>$id]));
        return;
    }
    if ($module === 'zlecenia') {
        if (str_starts_with($action,'erp-customer-')) {
            if (!erpMigrated($db,'1007.5')) throw new DomainException('Zastosuj migrację strefy klienta.');
            $id=salesId($_POST['id']??null);
            $payload=[];
            if ($action==='erp-customer-link') $payload=['link'=>erpCustomerLink($db,$id,salesExpiry($_POST['expires']??null),$actor)];
            else erpCustomerManage($db,$action,$_POST,$actor);
            salesFlash('Zaktualizowano strefę klienta.',salesUrl($module,['id'=>$id]),$payload);
            return;
        }
        $id = match ($action) {
            'erp-job-create'=>erpCreateJob($db,$_POST,$actor),
            'erp-job-save'=>erpUpdateJob($db,$_POST,$actor),
            'erp-job-log'=>erpJobLog($db,$_POST,$_FILES['documents']??[],$actor),
            'erp-job-material'=>erpMigrated($db,'1007.3')
                ? erpSaveRequirement($db,$_POST,$actor) : throw new DomainException('Zastosuj migrację magazynu.'),
            default=>throw new DomainException('Wybierz operację realizacji.'),
        };
        salesFlash('Zapisano realizację.',salesUrl($module,['id'=>$id]));
        return;
    }
    if ($module === 'ekipy') {
        $id = $action==='erp-employee-account'?erpInstallerAccount($db,$_POST,$actor):erpSaveRoster($db,$action,$_POST,$actor);
        salesFlash('Zapisano zespół.',salesUrl($module,['id'=>$id,'typ'=>$action==='erp-crew-save'?'ekipa':'pracownik']));
        return;
    }
    if ($module==='magazyn') {
        $id=salesId($_POST['id']??null);
        if ($action==='erp-stock-move') erpMoveStock($db,$_POST,$actor);
        elseif ($action==='erp-stock-save') $id=erpStockItem($db,$_POST,$actor);
        else throw new DomainException('Wybierz operację magazynową.');
        salesFlash('Zapisano zmiany magazynowe.',salesUrl($module,['id'=>$id]));
        return;
    }
    if ($module==='warsztat') {
        $id=match ($action) {
            'erp-workshop-create'=>erpCreateWorkshop($db,$_POST,$actor),
            'erp-workshop-stage'=>erpSetWorkshopStage($db,$_POST,$actor),
            default=>throw new DomainException('Wybierz operację produkcji.'),
        };
        salesFlash('Zapisano zlecenie produkcyjne.',salesUrl($module,['id'=>$id]));
        return;
    }
    if ($module==='dostawcy') {
        $id=erpSupplierSave($db,$action,$_POST,$_FILES['documents']??[],$actor);
        salesFlash('Zapisano kartę dostawcy.',salesUrl($module,['id'=>$id]));
        return;
    }
    if ($module==='zamowienia') {
        if ($action==='erp-purchase-send') {
            $id=salesId($_POST['id']??null);
            $error=erpPurchaseSend($db,$config,$id,$actor);
            salesFlash($error??'Wysłano zamówienie z PDF.',salesUrl($module,['id'=>$id]),['error'=>$error!==null]);
            return;
        }
        $id=$action==='erp-purchase-create'?erpPurchaseCreate($db,$_POST,$actor):erpPurchaseUpdate($db,$action,$_POST,$actor);
        salesFlash('Zapisano zamówienie.',salesUrl($module,['id'=>$id]));
        return;
    }
    if ($module==='finanse') {
        $id=match ($action) {
            'erp-finance-save'=>erpFinanceSave($db,$_POST,$actor),
            'erp-finance-void'=>erpFinanceVoid($db,$_POST,$actor),
            default=>throw new DomainException('Wybierz operację rozliczeniową.'),
        };
        salesFlash('Zaktualizowano rozliczenie.',salesUrl($module,['id'=>$id]));
        return;
    }
    if ($module==='dokumenty') {
        $params=erpDocSave($db,$action,$_POST,$actor);
        salesFlash('Zapisano ustawienia dokumentu.',salesUrl($module,$params));
        return;
    }
    if ($module==='serwis') {
        $id=erpServiceSave($db,$action,$_POST,$_FILES['documents']??[],$actor,$access['role']==='technician'?$actor:null);
        salesFlash('Zapisano dane serwisu.',salesUrl($module,['id'=>$id]));
        return;
    }
    if ($module==='przetargi') {
        $id=erpTenderSave($db,$action,$_POST,$_FILES['documents']??[],$actor);
        salesFlash('Zapisano postępowanie.',salesUrl($action==='erp-tender-job'?'zlecenia':$module,['id'=>$id]));
        return;
    }
    if ($module==='uzytkownicy') {
        [$id,$extra]=erpAccessSave($db,$action,$_POST,$actor);
        salesFlash('Zaktualizowano dostęp.',salesUrl($module,['id'=>$id]),$extra);
        return;
    }
    if ($module==='konto') {
        erpAccountAction($db,$config,$action,$_POST,$actor);
        salesFlash('Zaznaczono zmianę ustawień konta.',salesUrl($module));
        return;
    }
    if ($module==='powiadomienia') {
        $count=erpAlertAction($db,$config,$action,$_POST,$actor,$access);
        salesFlash($count?sprintf('Obsłużono powiadomienia (%d).',$count):'Zaktualizowano powiadomienia.',salesUrl($module));
        return;
    }
    throw new DomainException('Wybierz prawidłową operację.');
}

function erpAdminRead(PDO $db,string $module,array $query,array $access=[]): bool
{
    $id = salesId($query['id']??null);
    $format = $query['format']??'';
    $scope = ['pomiary'=>'measurement','zlecenia'=>'job','dostawcy'=>'supplier','warsztat'=>'production','serwis'=>'service','przetargi'=>'tender'][$module]??null;
    if ($scope && isset($query['zalacznik'])) {
        $record = salesOne($db,'SELECT content,mime,label FROM af_erp_files WHERE scope=? AND record_id=? AND id=?',
            [$scope,$id,salesId($query['zalacznik'])]);
        if (!$record) http_response_code(404);
        else salesFileResponse($record,true);
        return true;
    }
    if ($module==='kalendarz' && $format==='ics') {
        [,$start,$end] = erpSchedulePeriod($query);
        $crew = erpOptionalId($query['ekipa']??null);
        header('Content-Type: text/calendar; charset=UTF-8');
        header('Content-Disposition: attachment; filename="autofence-harmonogram.ics"');
        echo erpCalendarIcs(erpCalendarEntries($db,$start,$end,$crew,$access));
        return true;
    }
    if ($module==='serwis' && $format==='pdf') {
        $ticket=salesOne($db,'SELECT * FROM af_erp_service WHERE id=?',[$id]);
        if (!$ticket) http_response_code(404);
        else salesPdfDownload(erpServicePdf($db,$ticket,($query['typ']??'')==='usterki'),'autofence-serwis-'.$id);
        return true;
    }
    if ($module==='dokumenty' && $format==='pdf') {
        $key=salesChoice($query,'typ',ERP_DOCUMENTS);
        $record=erpDocRecord($db,$key,$id);
        if (!$record) http_response_code(404);
        else salesPdfDownload(erpGenerateDocument($db,$key,$record),'autofence-'.$key.'-'.$id);
        return true;
    }
    if ($module==='pomiary' && $format==='pdf') {
        $record = salesOne($db,'SELECT * FROM af_erp_measurements WHERE id=?',[$id]);
        if (!$record) http_response_code(404);
        else salesPdfDownload(erpMigrated($db,'1007.4')?erpGenerateDocument($db,'pomiar',$record):erpMeasurementPdf($db,$record),'autofence-pomiar-'.$id);
        return true;
    }
    if ($module==='warsztat' && $format==='pdf') {
        $record=salesOne($db,'SELECT * FROM af_erp_production_orders WHERE id=?',[$id]);
        if (!$record) http_response_code(404);
        else salesPdfDownload(erpMigrated($db,'1007.4')?erpGenerateDocument($db,'karta-produkcji',$record):erpWorkshopPdf($record),'autofence-karta-produkcji-'.$id);
        return true;
    }
    if ($module==='zamowienia' && $format==='pdf') {
        $record=salesOne($db,'SELECT * FROM af_erp_purchase_orders WHERE id=?',[$id]);
        if (!$record) http_response_code(404);
        else salesPdfDownload(erpMigrated($db,'1007.4')?erpGenerateDocument($db,'zamowienie',$record):erpPurchasePdf($db,$record),'autofence-zamowienie-'.$id);
        return true;
    }
    if ($module==='zlecenia' && $format==='json') {
        $record = erpJob($db,$id);
        if (!$record) http_response_code(404);
        else salesJsonDownload('autofence-projekt-realizacji-'.$id,salesReadJson($record['project_json']));
        return true;
    }
    return false;
}
