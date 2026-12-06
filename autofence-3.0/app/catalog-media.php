<?php
declare(strict_types=1);

function catalogStorage(string $directory): string
{
    $path=__DIR__.'/../storage/'.$directory;
    if (!is_dir($path)&&!mkdir($path,0750,true)&&!is_dir($path)) throw new RuntimeException('Katalog storage wymaga prawa zapisu.');
    return $path;
}

function catalogUploadMedia(PDO $db,array $file,string $alt): array
{
    if (($file['error']??null)!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name']??'')||$file['size']>5500000) {
        throw new DomainException('Prześlij prawidłowe zdjęcie do 5,5 MB.');
    }
    $formats=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
    $info=@getimagesize($file['tmp_name']);
    if (!$info||!isset($formats[$info[2]])||$info[0]<32||$info[1]<32||$info[0]>5200||$info[1]>5200||$info[0]*$info[1]>16000000) {
        throw new DomainException('Zdjęcie musi być w formacie JPG, PNG lub WebP i mieć maksymalnie 16 mln pikseli.');
    }
    [$width,$height,$imageType]=$info;
    $key=bin2hex(random_bytes(16));
    $directory=catalogStorage('catalog-media');
    $extension=$formats[$imageType];
    $thumb='';
    $source=$file['tmp_name'];
    $save=$directory.'/'.$key;
    try {
        if (function_exists('imagecreatetruecolor')&&function_exists('imagewebp')&&function_exists('imagecreatefromstring')) {
            $gd=@imagecreatefromstring(file_get_contents($source));
            if (!$gd) throw new DomainException('Zdjęcie jest uszkodzone.');
            if (!imagewebp($gd,$save.'.webp',87)) throw new RuntimeException('Błąd zapisu WebP.');
            $extension='webp';
            $thumb='webp';
            $ratio=min(1,420/max($width,$height));
            $small=imagescale($gd,max(1,(int)round($width*$ratio)),max(1,(int)round($height*$ratio)));
            if (!$small||!imagewebp($small,$save.'-thumb.webp',79)) $thumb='';
        } elseif (!move_uploaded_file($source,$save.'.'.$extension)) {
            throw new RuntimeException('Błąd zapisu zdjęcia.');
        }
        $db->prepare('INSERT INTO af_catalog_media (id,extension,thumb_extension,alt_text,width,height) VALUES (?,?,?,?,?,?)')
            ->execute([$key,$extension,$thumb,$alt,$width,$height]);
    } catch (Throwable $e) {
        foreach (glob($save.'*')?:[] as $path) unlink($path);
        throw $e;
    }
    return ['id'=>$key,'url'=>'/media/'.$key,'extension'=>$extension,'thumb_extension'=>$thumb];
}

function catalogMediaIsPublic(CatalogStore $store,string $path): bool
{
    $scope = $store->showDemo ? "status IN ('published','demo')" : "status='published'";
    $product = salesQuery($store->db,"SELECT 1 FROM af_catalog_products WHERE $scope AND JSON_CONTAINS(gallery,JSON_QUOTE(?)) LIMIT 1",[$path]);
    if ($product->fetchColumn()) return true;
    $projects = salesQuery($store->db, "SELECT value_json FROM af_catalog_options WHERE option_key LIKE 'project:%'
        AND JSON_CONTAINS(JSON_EXTRACT(value_json,'$.photos'),JSON_QUOTE(?))",[$path]);
    foreach ($projects->fetchAll(PDO::FETCH_COLUMN) as $raw) {
        $entry = catalogData($raw);
        if (($entry['status'] ?? (!empty($entry['published']) ? 'published' : 'draft')) === 'published') return true;
    }
    return false;
}

function catalogServeMedia(?CatalogStore $store,string $path,string $method,array $config): void
{
    if (!in_array($method,['GET','HEAD'],true)) { http_response_code(405); return; }
    if (!$store||!preg_match('~\A/media/([0-9a-f]{32})(/miniatura)?\z~D',$path,$match)) { http_response_code(404); return; }
    $query=$store->db->prepare('SELECT extension,thumb_extension FROM af_catalog_media WHERE id=?');
    $query->execute([$match[1]]);
    $row=$query->fetch(PDO::FETCH_ASSOC);
    if (!$row) { http_response_code(404); return; }
    $mini=!empty($match[2])&&$row['thumb_extension']!=='';
    $extension=$mini?$row['thumb_extension']:$row['extension'];
    $mime=['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'][$extension]??null;
    $file=__DIR__.'/../storage/catalog-media/'.$match[1].($mini?'-thumb':'').'.'.$extension;
    if (!$mime||!is_file($file)) { http_response_code(404); return; }
    if (catalogMediaIsPublic($store,'/media/'.$match[1]) || seoArticleImagePublic($store,'/media/'.$match[1])) {
        header('Cache-Control: public, max-age=300, must-revalidate');
        header('X-Robots-Tag: noindex, nofollow');
    } else {
        salesPrivacy();
        if (empty($_COOKIE['AFAdministration'])) { http_response_code(404); return; }
        try {
            setupSession($config);
        } catch (SessionUnavailable) {
            sessionUnavailableResponse();
            return;
        }
        $admin = adminPanel($config,'GET');
        salesPrivacy();
        if (!$admin['authorized'] || !erpRight($admin['access'],'catalog')) { http_response_code(404); return; }
    }
    header('Content-Type: '.$mime);
    header('Content-Length: '.filesize($file));
    if ($method==='GET') readfile($file);
}

function catalogMergeProjects(CatalogStore $catalog, array $projects, bool $includingDrafts = false): array
{
    $entries = $catalog->db->query("SELECT option_key,value_json,updated_at FROM af_catalog_options WHERE option_key LIKE 'project:%'");
    foreach ($entries as $entry) {
        $slug = substr($entry['option_key'],8);
        if (!catalogKey($slug)) continue;
        $option = catalogData($entry['value_json']);
        $status = $option['status'] ?? (!empty($option['published']) || isset($projects[$slug]) ? 'published' : 'draft');
        if (!$includingDrafts && $status !== 'published') {
            unset($projects[$slug]);
            continue;
        }
        // Keep the original gallery source when the administrator edits a static entry.
        $projects[$slug] = array_replace($projects[$slug] ?? ['slug'=>$slug,'source'=>'','category'=>'palisadowe','service'=>'ogrodzenie','kind'=>'grzebieniowe'],
            array_intersect_key($option,array_flip(['title','description','category','service','kind','photos','town','locality_ok','materials','color','gate','automation'])),
            ['status'=>$status,'updated_at'=>$entry['updated_at']]);
    }
    return $projects;
}

function catalogProjectImage(array $project, ?CatalogStore $catalog = null): string
{
    $image = $project['photos'][0] ?? '/assets/real-'.$project['slug'].'-640.webp';
    return seoPublicImage($image, $catalog);
}

function catalogProjectIsIndexable(array $project, ?CatalogStore $catalog): bool
{
    return trim($project['title'] ?? '') !== '' && strlen(trim($project['description'] ?? '')) >= 65
        && catalogProjectImage($project, $catalog) !== '';
}
