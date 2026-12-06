<?php
declare(strict_types=1);

const SEO_PAGE_LIMITS = ['title'=>140,'description'=>300,'heading'=>140,'lead'=>600,'body'=>4200,'related_label'=>120,'keyword'=>120,'secondary'=>320];

function seoManagedPages(?CatalogStore $catalog): array
{
    if (!$catalog) return [];
    try {
        $records = $catalog->db->query('SELECT path,payload,updated_at FROM af_seo_pages');
        $pages = [];
        foreach ($records as $record) $pages[$record['path']] = catalogData($record['payload']) + ['updated_at'=>$record['updated_at']];
        return $pages;
    } catch (PDOException $error) {
        if ($error->getCode() !== '42S02') throw $error;
        return [];
    }
}

function seoSettingsLock(PDO $db): array
{
    $db->exec("INSERT IGNORE INTO af_seo_settings (id,settings_json) VALUES (1,'{}')");
    return catalogData($db->query('SELECT settings_json FROM af_seo_settings WHERE id=1 FOR UPDATE')->fetchColumn());
}

function seoUpdateSettings(PDO $db, int $actor, Closure $update): void
{
    salesAtomic($db, static function() use ($db,$actor,$update): void {
        seoSaveSettings($db, $update(seoSettingsLock($db)), $actor);
    });
}

function seoEditorialText(array $post, string $key, int $limit): string
{
    $text = catalogText($post,$key,$limit);
    if (str_contains($text,'<') || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$text)) {
        throw new DomainException('Użyj zwykłego tekstu w polu '.$key.'.');
    }
    return $text;
}

function seoSavePage(PDO $db, array $config, int $actor, array $post, bool $restore): string
{
    $path = seoPath($post['path'] ?? null);
    if ($path === null || seoProtected($path) || !($config['seo_path_exists'])($path)) {
        throw new DomainException('Wybierz publiczny adres z listy.');
    }
    return salesAtomic($db, static function() use ($db,$config,$actor,$post,$path,$restore): string {
        $locked = seoSettingsLock($db);
        $rules = seoManagedPages(new CatalogStore($db,false));
        $existing = $rules[$path] ?? [];
        unset($existing['updated_at']);
        if ($restore) {
            $selected = salesOne($db,'SELECT payload FROM af_seo_revisions WHERE id=? AND path=?',[salesId($post['revision']??null),$path]);
            if (!$selected) throw new DomainException('Nie znaleziono tej wersji strony.');
            $content = catalogData($selected['payload']);
        } else {
            $content = [];
            foreach (SEO_PAGE_LIMITS as $field=>$limit) $content[$field] = seoEditorialText($post,$field,$limit);
            foreach (['canonical','related'] as $field) $content[$field] = catalogText($post,$field,240);
            $intent = catalogText($post,'intent',35);
            if ($intent !== '' && !in_array($intent,['zakupowa','usługowa','lokalna','lokalno-usługowa','informacyjna','porównawcza','techniczna'],true)) {
                throw new DomainException('Wybierz prawidłową intencję wyszukiwania.');
            }
            $content['intent'] = $intent;
            $content['noindex'] = ($post['noindex'] ?? '') === '1';
            $content = array_filter($content, static fn($value): bool => $value !== '' && $value !== false);
        }
        foreach (['canonical','related'] as $field) {
            if (empty($content[$field])) continue;
            $target = seoPath($content[$field]);
            $redirects = array_replace($config['seo_legacy_redirects'], $locked['redirects'] ?? []);
            $publicDestination = $target !== null && isset($config['seo_inventory'][$target]) && !array_key_exists($target,$redirects);
            if (!$publicDestination || $target === $path || !empty($rules[$target]['canonical']) || !empty($rules[$target]['noindex'])) {
                throw new DomainException('Wybierz działający docelowy adres kanoniczny z listy indeksowalnych stron.');
            }
        }
        if ($path === '/' && !empty($content['canonical'])) throw new DomainException('Strona główna używa kanonicznego adresu domeny.');
        if ($content === $existing) return $path;
        if (empty($content['canonical']) && empty($content['noindex']) && isset($config['seo_quality_corpus'])) {
            $candidate = ($config['seo_quality_corpus'])()[$path] ?? null;
            if ($candidate) {
                foreach (['title','description','heading','keyword','secondary','intent'] as $name) {
                    if (!empty($content[$name])) $candidate[$name] = $content[$name];
                }
                if (!empty($content['body'])) $candidate['sections']['Treść redakcyjna'] = $content['body'];
                seoQualityAssert($config,$path,$candidate,false);
            }
        }
        if (!isset($rules[$path])) {
            salesQuery($db,'INSERT INTO af_seo_revisions(path,payload,changed_by) VALUES (?,?,?)',
                [$path,json_encode([],JSON_THROW_ON_ERROR),$actor]);
        }
        $json = json_encode($content,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        salesQuery($db,'INSERT INTO af_seo_pages(path,payload,updated_by) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE payload=VALUES(payload),updated_by=VALUES(updated_by)',[$path,$json,$actor]);
        salesQuery($db,'INSERT INTO af_seo_revisions(path,payload,changed_by) VALUES (?,?,?)',[$path,$json,$actor]);
        return $path;
    });
}

function seoSaveRedirect(PDO $db, array $config, int $actor, array $post): void
{
    $from = seoPath($post['source'] ?? null);
    if ($from === null || $from === '/' || seoProtected($from) || in_array($from,['/robots.txt','/sitemap.xml',...SEO_SITEMAPS],true)) {
        throw new DomainException('Podaj źródłową ścieżkę publiczną z witryny.');
    }
    $remove = ($post['operation'] ?? '') === 'remove';
    $to = seoPath($post['target'] ?? null);
    seoUpdateSettings($db,$actor,static function(array $settings) use ($config,$from,$to,$remove): array {
        $redirects = $settings['redirects'] ?? [];
        if ($remove) {
            unset($redirects[$from]);
        } else {
            if (!$to || !isset($config['seo_inventory'][$to]) || !empty($config['seo_pages'][$to]['canonical']) || !empty($config['seo_pages'][$to]['noindex'])
                || isset($redirects[$to]) || isset($config['seo_legacy_redirects'][$to])) throw new DomainException('Wybierz bezpośrednio docelowy adres z listy stron.');
            $redirects[$from] = $to;
            if (count($redirects)>300) throw new DomainException('Usuń nieużywaną regułę przed dodaniem następnej.');
            $merged = array_replace($config['seo_legacy_redirects'],$redirects);
            foreach ($redirects as $source=>$value) {
                if (seoRedirectTarget($source,$merged,$config['gone'],$config['seo_path_exists']) === null) {
                    throw new DomainException('Reguła prowadzi do pętli lub niedostępnego adresu.');
                }
            }
        }
        $settings['redirects'] = $redirects;
        return $settings;
    });
}

function seoSaveVerification(PDO $db,int $actor,array $post): void
{
    $value = catalogText($post,'google_verification',128);
    if ($value !== '' && !preg_match('/\A[A-Za-z0-9_-]{10,128}\z/D',$value)) {
        throw new DomainException('Wklej samą wartość content ze znacznika Google.');
    }
    seoUpdateSettings($db,$actor,static fn(array $settings): array => ['google_verification'=>$value]+$settings);
}

function seoMissingPath(string $path): ?string
{
    if (strlen($path)>150 || !preg_match('~\A(?:/[a-z][a-z0-9-]{0,40}){1,4}\z~D',$path) ||
        seoProtected($path) || preg_match('/\d{5}|[a-f0-9]{16}/',$path)) return null;
    return $path;
}

function seoRemember404(?CatalogStore $catalog,string $path): void
{
    if (!$catalog || !($path=seoMissingPath($path))) return;
    try {
        $count = (int)$catalog->db->query('SELECT COUNT(*) FROM af_seo_404')->fetchColumn();
        if ($count >= 250) {
            salesQuery($catalog->db,'DELETE FROM af_seo_404 WHERE last_seen < UTC_TIMESTAMP() - INTERVAL 30 DAY');
            $count = (int)$catalog->db->query('SELECT COUNT(*) FROM af_seo_404')->fetchColumn();
        }
        if ($count >= 250) {
            salesQuery($catalog->db,'UPDATE af_seo_404 SET hits=LEAST(hits+1,4294967295),last_seen=UTC_TIMESTAMP() WHERE path=?',[$path]);
            return;
        }
        salesQuery($catalog->db,'INSERT INTO af_seo_404 (path,last_seen) VALUES (?,UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE hits=LEAST(hits+1,4294967295),last_seen=UTC_TIMESTAMP()',[$path]);
    } catch (PDOException $error) {
        if ($error->getCode() !== '42S02') error_log('AutoFence SEO status report unavailable');
    }
}

function seoFlatInventory(array $groups): array
{
    $routes = [];
    foreach ($groups as $group=>$entries) {
        foreach ($entries as $path=>$lastmod) $routes[$path] = ['group'=>$group,'updated_at'=>$lastmod];
    }
    ksort($routes);
    return $routes;
}

function seoAdminRedirect(PDO $db,array $config,int $actor,array $post): array
{
    seoSaveRedirect($db,$config,$actor,$post);
    return ['sekcja'=>'przekierowania'];
}

function seoAdminVerification(PDO $db,int $actor,array $post): array
{
    seoSaveVerification($db,$actor,$post);
    return ['sekcja'=>'search-console'];
}
