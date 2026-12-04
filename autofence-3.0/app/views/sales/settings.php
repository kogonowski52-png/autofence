<?php
$smtp=salesSmtpConfiguration($config);
$history=$db->query('SELECT id,event_key,recipient,subject,status,error_text,updated_at,attempts,link_id FROM af_sales_outbox ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
$mailEvents=['test'=>'Test SMTP','offer'=>'Oferta','inquiry'=>'Nowe zapytanie','reply'=>'Odpowiedź klienta'];
$mailStatuses=['queued'=>'W kolejce','sending'=>'Wysyłanie','sent'=>'Wysłano','failed'=>'Błąd'];
$url=salesUrl('sprzedaz-ustawienia');
?>
<section class="af-panel"><h2>Dane firmy i model wyceny</h2>
    <p>Dane firmy są kopiowane do nowej wersji oferty. Wprowadź dane potwierdzone przez właściciela.</p>
    <form method="post" class="af-form-grid af-four" action="<?= e($url) ?>">
        <?php adminToken('sales-settings');
        foreach (SALES_COMPANY as $key=>$label) afSalesText($label,'company_'.$key,$settings['company'][$key],240,$key==='email'?'email':'text');
        ?>
        <h3 class="af-wide">Numeracja ofert</h3><p class="af-wide af-muted">Format obsługuje {prefix}, {year} i {serial}. Przykładowy numer AF/<?= e((new DateTimeImmutable('today',new DateTimeZone('Europe/Warsaw')))->format('Y')) ?>/0001.</p>
        <?php afSalesText('Format','pattern',$settings['numbering']['pattern'],52,'text',true);
        afSalesText('Prefiks','prefix',$settings['numbering']['prefix'],16,'text',true);
        afSalesText('Minimalna liczba cyfr','digits',$settings['numbering']['digits'],1,'number',true);
        afSalesSelect('Cykl numeracji','period',['year'=>'Roczny','continuous'=>'Ciągły'],$settings['numbering']['period']);
        ?><h3 class="af-wide">Domyślne zasady rentowności</h3>
        <?php foreach (SALES_POLICIES as $key=>$label) afSalesText($label.' (%)','policy_'.$key,$settings['defaults'][$key],10); ?>
        <h3 class="af-wide" id="grupy">Jednostki i grupy cenowe</h3>
        <?php afSalesArea('Dodatkowe jednostki · jedna w wierszu','units',implode("\n",$settings['units']),900,3);
        $groups=[];foreach ($settings['groups'] as $key=>$name) $groups[]=$key.' | '.$name;
        afSalesArea('Grupy cenowe · identyfikator | Nazwa','groups',implode("\n",$groups),1800,3); ?>
        <div class="af-wide"><button class="button" type="submit">Zapisz ustawienia sprzedaży</button></div>
    </form>
</section>
<section class="af-panel" id="smtp"><h2>Wysyłka SMTP</h2>
    <?php if ($config['quote_demo']): ?><p>Podgląd korzysta z lokalnej skrzynki testowej. Wiadomości pozostają w środowisku testowym.</p><?php endif; ?>
    <form method="post" class="af-form-grid" action="<?= e($url) ?>#smtp">
        <?php adminToken('smtp-save');
        afSalesText('Host SMTP','host',$smtp['host'],253);
        afSalesText('Port SMTP','port',$smtp['port'],5,'number',true);
        $methods=['tls'=>'STARTTLS','ssl'=>'TLS od początku'];if ($config['quote_demo']) $methods['none']='Lokalny SMTP testowy';
        afSalesSelect('Bezpieczeństwo połączenia','security',$methods,$smtp['security']);
        afSalesText('Login','username',$smtp['username']);
        afSalesText('Hasło SMTP','password','',250,'password');
        afSalesText('Adres nadawcy','from',$smtp['from'],254,'email');
        afSalesText('Nazwa nadawcy','from_name',$smtp['from_name'],90,'text',true);
        afSalesText('Adres powiadomień','notifications',$smtp['notifications'],254,'email'); ?>
        <label class="af-check"><input type="checkbox" name="notify_inquiry" value="1" <?= $smtp['notify_inquiry']?'checked':'' ?>>Powiadom o nowym zapytaniu</label>
        <label class="af-check"><input type="checkbox" name="notify_reply" value="1" <?= $smtp['notify_reply']?'checked':'' ?>>Powiadom o odpowiedzi klienta</label>
        <label class="af-check"><input type="checkbox" name="clear_password" value="1">Usuń zapisane hasło SMTP</label>
        <span class="af-muted"><?= $smtp['password']!==''?'Hasło jest zapisane. Puste pole zachowuje hasło.':'Hasło SMTP nie jest ustawione.' ?></span>
        <div class="af-wide"><button class="button" type="submit">Zapisz konfigurację SMTP</button></div>
    </form>
    <div class="af-toolbar">
        <form method="post" action="<?= e($url) ?>#smtp"><?php adminToken('smtp-test'); ?><button class="af-quiet" type="submit">Testuj połączenie</button></form>
        <form method="post" class="af-toolbar" action="<?= e($url) ?>#smtp"><?php adminToken('smtp-send-test'); ?>
            <?php afSalesText('Adres odbiorcy testu','recipient','',254,'email',true); ?><button class="af-quiet" type="submit">Wyślij testową wiadomość</button></form>
    </div>
</section>
<section class="af-panel"><h2>Szablony wiadomości</h2>
    <p>Dostępne pola w ofercie to {NUMER}, {TYTUL} i {LINK}. W powiadomieniach możesz użyć {NUMER} i {PANEL}.</p>
    <form method="post" action="<?= e($url) ?>#smtp"><?php adminToken('mail-templates'); ?>
        <?php foreach ($settings['mail_templates'] as $key=>$template): ?>
            <details class="af-details"><summary><?= e($mailEvents[$key]) ?></summary><div class="af-form-grid">
                <?php afSalesText('Temat',$key.'[subject]',$template['subject'],145,'text',true);afSalesArea('Treść',$key.'[body]',$template['body'],3000,6); ?>
            </div></details>
        <?php endforeach; ?>
        <button class="button" type="submit">Zapisz szablony wiadomości</button>
    </form>
</section>
<section class="af-panel"><h2>Historia wysyłek</h2>
    <div class="table-scroll"><table class="af-table"><thead><tr><th>Kiedy</th><th>Typ i odbiorca</th><th>Temat</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($history as $email): ?><tr><td><?= e(afSalesDate($email['updated_at'])) ?></td><td><?= e($mailEvents[$email['event_key']]) ?><small><?= e($email['recipient']) ?></small></td>
        <td><?= e($email['subject']) ?></td><td><span class="af-state"><?= e($mailStatuses[$email['status']]) ?></span>
            <?php if ($email['error_text']): ?><small><?= e($email['error_text']) ?></small><?php endif; ?>
            <?php if ($email['status']!=='sent'&&!$email['link_id']): ?>
                <form method="post" action="<?= e($url) ?>#smtp"><?php adminToken('smtp-retry'); ?><input type="hidden" name="mail_id" value="<?= (int)$email['id'] ?>"><button class="af-quiet" type="submit">Ponów</button></form>
            <?php endif; ?>
        </td></tr><?php endforeach;
        if (!$history): ?><tr><td colspan="4">Brak zapisanych wysyłek.</td></tr><?php endif; ?>
    </tbody></table></div>
    <div class="af-actions"><a class="af-quiet" href="<?= e(salesUrl('ustawienia')) ?>">Ustawienia strony</a><a class="af-quiet" href="<?= e(salesUrl('migracje')) ?>">Migracje bazy</a></div>
</section>
