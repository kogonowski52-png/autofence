<?php
$crewOptions = erpCrewOptions($db);
$crew = salesId($_GET['ekipa']??null) ?: null;
[$mode,$start,$end,$gridStart,$gridEnd,$previous,$next] = erpSchedulePeriod($_GET);
$format = ['widok'=>$mode,'dzien'=>$start->format('Y-m-d'),'ekipa'=>$crew];
$record = $id ? salesOne($db,'SELECT * FROM af_erp_calendar WHERE id=?',[$id]) : null;
if ($id&&!$record) { echo '<p class="af-warning">Nie znaleziono terminu.</p>'; return; }
if ($record || isset($_GET['nowy'])):
    $job = salesId($_GET['realizacja']??null) ?: null;
    $measure = salesId($_GET['pomiar']??null) ?: null;
    $kind = $job?'installation':($measure?'measurement':'meeting');
    $planned = salesFilter('dzien') ?: $start->format('Y-m-d');
?>
<section class="af-panel">
    <a class="af-back" href="<?= e(salesUrl('kalendarz',$format)) ?>">← Kalendarz</a>
    <h2><?= e($record['title']??'Nowy termin') ?></h2>
    <?php if (!empty($record['cancelled_at'])): ?><p class="af-state">Termin odwołany</p>
        <p><?= e(afSalesDate($record['starts_at']).' – '.afSalesDate($record['ends_at'])) ?></p>
    <?php else: ?>
        <form class="af-form-grid" method="post" action="<?= e(salesUrl('kalendarz',$id?['id'=>$id]:['nowy'=>1])) ?>">
            <?php adminToken('erp-calendar-save'); ?>
            <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= (int)($record['version']??0) ?>">
            <?php afSalesText('Nazwa terminu','title',$record['title']??'',180,'text',true);
            afSalesSelect('Rodzaj terminu','kind',array_diff_key(ERP_EVENT_TYPES,['task'=>1]),$record['kind']??$kind);
            afSalesText('Początek','starts_at',erpLocalDate($record['starts_at']??null)?:$planned.'T08:00',16,'datetime-local',true);
            afSalesText('Koniec','ends_at',erpLocalDate($record['ends_at']??null)?:$planned.'T09:00',16,'datetime-local',true);
            afSalesSelect('Ekipa','crew_id',$crewOptions,$record['crew_id']??$crew??'');
            afSalesText('Numer realizacji','job_id',$record['job_id']??$job,20,'number');
            afSalesText('Numer pomiaru','measurement_id',$record['measurement_id']??$measure,20,'number');
            afSalesArea('Uwagi','notes',$record['notes']??'',2400); ?>
            <div class="af-wide"><button class="button" type="submit">Zapisz termin</button></div>
        </form>
        <?php if ($id): ?>
            <form class="erp-separate" method="post" action="<?= e(salesUrl('kalendarz',['id'=>$id])) ?>">
                <?php adminToken('erp-calendar-cancel'); ?><input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="version" value="<?= (int)$record['version'] ?>"><button class="af-quiet" type="submit">Odwołaj termin</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($record['job_id']??null): ?><p><a class="af-quiet" href="<?= e(salesUrl('zlecenia',['id'=>$record['job_id']])) ?>">Realizacja</a></p><?php endif; ?>
    <?php if ($record['measurement_id']??null): ?><p><a class="af-quiet" href="<?= e(salesUrl('pomiary',['id'=>$record['measurement_id']])) ?>">Protokół pomiaru</a></p><?php endif; ?>
</section>
<?php return; endif;
$entries = erpCalendarEntries($db,$gridStart,$gridEnd,$crew,$access);
$days = ['Pn','Wt','Śr','Cz','Pt','So','Nd'];
?>
<section class="af-panel">
    <div class="af-panel-top"><div><h2>Harmonogram</h2><p><?= e($start->format('d.m.Y').' – '.$end->modify('-1 day')->format('d.m.Y')) ?></p></div>
        <div class="af-actions"><a class="af-quiet" href="<?= e(salesUrl('kalendarz',['format'=>'ics']+$format)) ?>">Pobierz ICS</a>
            <a class="button" href="<?= e(salesUrl('kalendarz',['nowy'=>1]+$format)) ?>">Dodaj termin</a></div>
    </div>
    <div class="erp-calendar-toolbar">
        <nav class="af-actions" aria-label="Zakres kalendarza">
            <a class="af-quiet" href="<?= e(salesUrl('kalendarz',['dzien'=>$start->modify($previous)->format('Y-m-d')]+$format)) ?>">← Poprzedni</a>
            <a class="af-quiet" href="<?= e(salesUrl('kalendarz',['dzien'=>(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d')]+$format)) ?>">Dziś</a>
            <a class="af-quiet" href="<?= e(salesUrl('kalendarz',['dzien'=>$start->modify($next)->format('Y-m-d')]+$format)) ?>">Następny →</a>
        </nav>
        <form method="get" class="af-toolbar" action="/administracja"><input type="hidden" name="modul" value="kalendarz">
            <?php afSalesSelect('Widok','widok',['dzien'=>'Dzień','tydzien'=>'Tydzień','miesiac'=>'Miesiąc'],$mode);
            afSalesText('Dzień','dzien',$start->format('Y-m-d'),10,'date'); afSalesSelect('Ekipa','ekipa',[''=>'Wszystkie']+$crewOptions,$crew??''); ?>
            <button type="submit" class="af-quiet">Zastosuj</button>
        </form>
    </div>
    <?php if (count($entries)>400): ?><p class="af-warning">Wynik jest obszerny. Użyj krótszego widoku lub filtra ekipy.</p><?php endif; ?>
    <div class="erp-calendar erp-calendar-<?= e($mode) ?>">
        <?php for ($day=$gridStart; $day<$gridEnd; $day=$day->modify('+1 day')):
            $begin=erpUtc($day); $finish=erpUtc($day->modify('+1 day'));
            $iso=$day->format('Y-m-d'); $dateTitle=$days[(int)$day->format('N')-1].' '.$day->format('d.m');
        ?>
            <section class="erp-day <?= $day<$start||$day>=$end?'erp-day-outside':'' ?>" aria-label="<?= e($dateTitle) ?>">
                <h3><a href="<?= e(salesUrl('kalendarz',['widok'=>'dzien','dzien'=>$iso]+$format)) ?>"><?= e($dateTitle) ?></a></h3>
                <?php foreach (array_slice($entries,0,400) as $entry): if ($entry['starts_at']>=$finish||$entry['ends_at']<=$begin) continue; ?>
                    <a class="erp-event" data-kind="<?= e($entry['kind']) ?>" href="<?= e($entry['url']) ?>">
                        <small><?= e(ERP_EVENT_TYPES[$entry['kind']].(!empty($entry['all_day'])?'':' · '.($entry['starts_at']>=$begin?erpLocalDate($entry['starts_at'],'H:i'):'cd.'))) ?></small>
                        <strong><?= e($entry['title']) ?></strong>
                        <?php if (!empty($entry['crew'])): ?><span><?= e($entry['crew']) ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endfor; ?>
    </div>
</section>
