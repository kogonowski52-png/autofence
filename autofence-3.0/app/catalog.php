<?php
declare(strict_types=1);

require_once __DIR__.'/catalog-seed.php';

const CATALOG_STATUSES=['draft'=>'Szkic','demo'=>'Demonstracyjny','published'=>'Opublikowany','archived'=>'Archiwalny'];
const CATALOG_PRIVACY=['open'=>'Ażurowe','medium'=>'Częściowa osłona','high'=>'Wysoka osłona'];
const CATALOG_UNITS=['m'=>'m','szt.'=>'szt.','kpl.'=>'kpl.','m²'=>'m²','m³'=>'m³'];

function catalogData(mixed $value): array
{
    if (is_array($value)) return $value;
    if (!is_string($value)) return [];
    $decoded=json_decode($value,true,64);
    return is_array($decoded)?$decoded:[];
}

function catalogKey(mixed $value,int $max=90): string
{
    return is_string($value)&&strlen($value)<=$max&&preg_match('/\A[a-z0-9][a-z0-9-]*\z/iD',$value)?$value:'';
}

function catalogText(array $input,string $name,int $limit): string
{
    $value=$input[$name]??'';
    if (!is_string($value)||!preg_match('/\A.{0,'.$limit.'}\z/su',$value)||str_contains($value,"\0")) {
        throw new DomainException('Przekroczono dopuszczalną długość pola '.$name.'.');
    }
    return trim($value);
}

function catalogMoneyInput(mixed $value): ?int
{
    if ($value===''||$value===null) return null;
    $cents=decimalCentimeters($value,1,9999999);
    if ($cents===null) throw new DomainException('Wpisz kwotę w PLN z dokładnością do grosza lub zostaw puste pole.');
    return $cents;
}

function catalogImage(mixed $path): string
{
    if (!is_string($path)||strlen($path)>125) return '';
    if (preg_match('~\A/media/[0-9a-f]{32}\z~D',$path)) return $path;
    if (preg_match('~\A/assets/[a-zA-Z0-9_-]+\.webp\z~D',$path)&&is_file(__DIR__.'/../public'.$path)) return $path;
    return '';
}

function catalogPriceValue(array $pricing,string $key): mixed
{
    $value=$pricing;
    foreach (explode('.',$key) as $part) {
        if (!is_array($value)||!array_key_exists($part,$value)) return null;
        $value=$value[$part];
    }
    return $value;
}

function catalogRatePaths(array $pricing): array
{
    $paths=[];
    $numeric=static function(mixed $value,string $key) use (&$numeric,&$paths): void {
        if (is_array($value)) {
            foreach ($value as $name=>$item) $numeric($item,$key.'.'.$name);
        } elseif (is_int($value)&&$value>=0) {
            $paths[$key]=$value;
        }
    };
    foreach (['mounting','design_rates','wicket','planner.barrier','planner.barrier_install','planner.equipment',
        'planner.equipment_install','joniec.rates','comb.rates'] as $group) $numeric(catalogPriceValue($pricing,$group),$group);
    unset($paths['wicket.width']);
    foreach (['types'=>1,'foundations'=>1,'colors'=>2,'joniec.blocks'=>4,'joniec.caps'=>3] as $group=>$column) {
        foreach (catalogPriceValue($pricing,$group) as $key=>$row) $numeric($row[$column],$group.'.'.$key.'.'.$column);
    }
    foreach ($pricing['models'] as $family=>$models) {
        foreach ($models as $key=>$model) $numeric($model[1],'models.'.$family.'.'.$key.'.1');
    }
    foreach (['gates','motors'] as $group) {
        foreach ($pricing[$group] as $key=>$row) foreach ([1,2] as $column) $numeric($row[$column],$group.'.'.$key.'.'.$column);
    }
    return $paths;
}

function catalogApplyRates(array $pricing,array $rates): array
{
    $allowed=catalogRatePaths($pricing);
    foreach ($rates as $key=>$amount) {
        if (!isset($allowed[$key])||($key==='design_rates.vat'&&$amount>100)) continue;
        $target=&$pricing;
        foreach (explode('.',$key) as $part) $target=&$target[$part];
        $target=(int)$amount;
        unset($target);
    }
    return $pricing;
}

final class CatalogStore
{
    private array $products=[];
    private ?array $categoriesCache=null;
    private ?array $brandsCache=null;
    private ?array $seoProductsCache=null;
    private array $mediaCache=[];

    public function __construct(public readonly PDO $db,public readonly bool $showDemo) {}

    public static function connect(array $config): ?self
    {
        if ($config['database']['dsn']==='') return null;
        try {
            $db=quoteConnection($config['database']);
            $db->query('SELECT rate_key FROM af_catalog_rates LIMIT 1');
            return new self($db,(bool)($config['catalog_demo']??$config['quote_demo']));
        } catch (PDOException $e) {
            // Old installations continue serving their previous features until the admin applies the migration.
            if (!in_array($e->getCode(),['42S02','42000'],true)) error_log('AutoFence catalog unavailable: '.$e->getCode());
            return null;
        }
    }

    public function rates(): array
    {
        return $this->db->query('SELECT rate_key,amount FROM af_catalog_rates')->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function options(string $prefix='site:'): array
    {
        $statement=$this->db->prepare('SELECT option_key,value_json FROM af_catalog_options WHERE option_key LIKE ?');
        $statement->execute([$prefix.'%']);
        return array_map('catalogData',$statement->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    public function categories(): array
    {
        return $this->categoriesCache??=array_column($this->db->query('SELECT * FROM af_catalog_categories ORDER BY sort_order,label')->fetchAll(PDO::FETCH_ASSOC),null,'slug');
    }

    public function brands(): array
    {
        return $this->brandsCache??=array_column($this->db->query('SELECT * FROM af_catalog_brands ORDER BY name')->fetchAll(PDO::FETCH_ASSOC),null,'slug');
    }

    private function scope(string $alias='p'): string
    {
        return $this->showDemo?"$alias.status IN ('published','demo')":"$alias.status='published'";
    }

    public function availability(bool $approvedOnly=false): array
    {
        $scope=$approvedOnly?"p.status='published'":$this->scope();
        return $this->db->query("SELECT category,COUNT(*) FROM af_catalog_products p WHERE $scope GROUP BY category")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function listing(array $filters,int $size=12): array
    {
        $where=[$this->scope()];$values=[];
        foreach (['category','brand','privacy'] as $key) {
            if ($filters[$key]!=='') { $where[]='p.'.$key.'=?'; $values[]=$filters[$key]; }
        }
        if ($filters['q']!=='') {
            $value='%'.strtr($filters['q'],['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $where[]="(p.name LIKE ? ESCAPE '!' OR CONVERT(p.sku USING utf8mb4) LIKE ? ESCAPE '!' OR p.intro LIKE ? ESCAPE '!')";
            array_push($values,$value,$value,$value);
        }
        $variant=[];
        foreach (['color','height_mm'] as $key) {
            if ($filters[$key]!=='') $variant[$key]=$filters[$key];
        }
        if ($variant) {
            $keys=array_keys($variant);
            $terms=static fn(string $alias): string =>implode(' AND ',array_map(static function(string $key) use ($alias): string {
                if ($alias==='p') return 'p.'.$key.'=?';
                $empty=$key==='color'?"''":'0';
                return "COALESCE(NULLIF(v.$key,$empty),p.$key)=?";
            },$keys));
            $where[]='(('.$terms('p').') OR EXISTS (SELECT 1 FROM af_catalog_variants v WHERE v.product_sku=p.sku AND '.$terms('v').'))';
            array_push($values,...array_values($variant),...array_values($variant));
        }
        $conditions=implode(' AND ',$where);
        $count=$this->db->prepare('SELECT COUNT(*) FROM af_catalog_products p WHERE '.$conditions);
        $count->execute($values);
        $total=(int)$count->fetchColumn();
        $pages=max(1,(int)ceil($total/$size));
        $page=min($pages,$filters['page']);
        $sorted=match($filters['sort']) {
            'name'=>'p.name ASC,p.sku',
            'price-asc'=>'approved_price IS NULL,approved_price ASC,p.sku',
            'price-desc'=>'approved_price IS NULL,approved_price DESC,p.sku',
            'latest'=>'p.updated_at DESC,p.sku',
            default=>'p.sort_order ASC,p.category,p.sku',
        };
        $offset=($page-1)*$size;
        $statement=$this->db->prepare("SELECT p.*,b.name AS brand_name,CASE WHEN p.status='demo' THEN COALESCE(p.price_net,COALESCE(r.amount,JSON_UNQUOTE(JSON_EXTRACT(p.spec,'$.base_rate')))*COALESCE(JSON_UNQUOTE(JSON_EXTRACT(p.spec,'$.rate_factor')),1)) WHEN p.approved=1 THEN p.price_net END AS approved_price
             FROM af_catalog_products p JOIN af_catalog_brands b ON p.brand=b.slug LEFT JOIN af_catalog_rates r ON r.rate_key=JSON_UNQUOTE(JSON_EXTRACT(p.spec,'$.rate')) WHERE $conditions ORDER BY $sorted LIMIT $size OFFSET $offset");
        $statement->execute($values);
        return ['rows'=>array_map([$this,'decodeProduct'],$statement->fetchAll(PDO::FETCH_ASSOC)),'total'=>$total,'page'=>$page,'pages'=>$pages];
    }

    public function decodeProduct(array $row): array
    {
        $row['spec']=catalogData($row['spec']);
        $row['gallery']=catalogData($row['gallery']);
        return $row;
    }

    public function product(string $id,bool $private=false,bool $bySlug=false): ?array
    {
        if (!catalogKey($id)) return null;
        $key=($private?'private:':'public:').($bySlug?'slug:':'sku:').$id;
        if (array_key_exists($key,$this->products)) return $this->products[$key];
        $where=$bySlug?'p.slug=?':'p.sku=?';
        if (!$private) $where.=' AND '.$this->scope();
        $statement=$this->db->prepare('SELECT p.*,b.name AS brand_name FROM af_catalog_products p JOIN af_catalog_brands b ON p.brand=b.slug WHERE '.$where);
        $statement->execute([$id]);
        $row=$statement->fetch(PDO::FETCH_ASSOC);
        return $this->products[$key]=$row?$this->decodeProduct($row):null;
    }

    public function variants(string $sku): array
    {
        $statement=$this->db->prepare('SELECT * FROM af_catalog_variants WHERE product_sku=? ORDER BY sort_order,label LIMIT 100');
        $statement->execute([$sku]);
        $rows=$statement->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) $row['spec']=catalogData($row['spec']);
        return array_column($rows,null,'sku');
    }

    public function selection(string $sku,string $variant='',bool $private=false): ?array
    {
        $product=$this->product($sku,$private);
        if (!$product) return null;
        if ($variant==='') return $product+['variant'=>'','variant_label'=>''];
        if (!catalogKey($variant)) return null;
        $statement=$this->db->prepare('SELECT * FROM af_catalog_variants WHERE sku=? AND product_sku=?');
        $statement->execute([$variant,$sku]);
        $variation=$statement->fetch(PDO::FETCH_ASSOC);
        if (!$variation) return null;
        foreach (['price_net','labor_net'] as $key) $product[$key]=$variation[$key]??$product[$key];
        foreach (['height_mm','color'] as $key) if ($variation[$key]) $product[$key]=$variation[$key];
        $product['spec']=array_replace_recursive($product['spec'],catalogData($variation['spec']));
        return $product+['variant'=>$variant,'variant_label'=>$variation['label']];
    }

    public function media(string $id): ?array
    {
        if (array_key_exists($id, $this->mediaCache)) return $this->mediaCache[$id];
        $query = $this->db->prepare('SELECT extension,thumb_extension,alt_text,width,height FROM af_catalog_media WHERE id=?');
        $query->execute([$id]);
        return $this->mediaCache[$id] = $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function preloadMedia(array $ids): void
    {
        $ids = array_values(array_diff(array_unique($ids),array_keys($this->mediaCache)));
        foreach (array_chunk($ids,200) as $batch) {
            $parameters = implode(',',array_fill(0,count($batch),'?'));
            $statement = $this->db->prepare('SELECT id,extension,thumb_extension,alt_text,width,height FROM af_catalog_media WHERE id IN ('.$parameters.')');
            $statement->execute($batch);
            $found = array_column($statement->fetchAll(PDO::FETCH_ASSOC),null,'id');
            foreach ($batch as $id) $this->mediaCache[$id] = $found[$id] ?? null;
        }
    }

    public function seoProducts(): array
    {
        if ($this->seoProductsCache !== null) return $this->seoProductsCache;
        $query = $this->db->query("SELECT p.* FROM af_catalog_products p JOIN af_catalog_brands b ON b.slug=p.brand
            JOIN af_catalog_categories c ON c.slug=p.category WHERE p.status='published' AND p.approved=1 ORDER BY p.category,p.slug");
        $products = [];
        $rows = [];
        $media = [];
        while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
            $product = $this->decodeProduct($row);
            $rows[] = $product;
            $image = $product['gallery'][0] ?? '';
            if (is_string($image) && preg_match('~\A/media/([0-9a-f]{32})\z~D',$image,$match)) $media[] = $match[1];
        }
        $this->preloadMedia($media);
        foreach ($rows as $product) {
            if (seoProductEligible($product, $this)) $products[catalogUrl($product)] = $product;
        }
        return $this->seoProductsCache = $products;
    }
}

function catalogFilters(array $input,string $category=''): array
{
    $q=is_string($input['q']??null)&&preg_match('/\A.{0,80}\z/u',$input['q'])?trim($input['q']):'';
    return ['category'=>$category?:catalogKey($input['kategoria']??''),'brand'=>catalogKey($input['marka']??''),
        'privacy'=>array_key_exists(catalogKey($input['prywatnosc']??''),CATALOG_PRIVACY)?$input['prywatnosc']:'',
        'color'=>catalogKey($input['ral']??'',8),'height_mm'=>catalogKey($input['wysokosc']??'',4),
        'q'=>$q,'sort'=>catalogKey($input['sort']??''),'view'=>($input['widok']??'')==='lista'?'lista':'siatka',
        'page'=>max(1,(int)catalogKey($input['strona']??'',5))];
}

function catalogPrice(array $product,array $pricing,string $kind='price'): ?int
{
    if ($product['status']==='published'&&!(int)$product['approved']) return null;
    $field=$kind==='price'?'price_net':'labor_net';
    if ($product[$field]!==null) return (int)$product[$field];
    if ($product['status']!=='demo') return null;
    $path=$kind==='price'?'rate':'labor_rate';
    $key=$product['spec'][$path]??'';
    if (!is_string($key)||$key==='') return null;
    $value=catalogPriceValue($pricing,$key);
    return is_int($value)&&$value>0?$value*(int)($product['spec'][$path.'_factor']??1):null;
}

function catalogUrl(array $product): string
{
    return '/katalog/'.$product['category'].'/'.$product['slug'];
}

function catalogPhotoUrl(array $product,bool $thumb=false): string
{
    $path=catalogImage($product['gallery'][0]??null);
    if ($path!==''&&$thumb&&str_starts_with($path,'/media/')) return $path.'/miniatura';
    return $path?:'/assets/hero-768.webp';
}

function catalogToolUrl(array $product,bool $planner=false,bool $editable=false): ?string
{
    $tool=$product['spec']['tool']??'item';
    $ref=['produkt'=>$product['sku'],'wariant'=>$product['variant']??''];
    if ($planner&&in_array($tool,['studio','item','basket'],true)) return '/planer-ogrodzenia?'.http_build_query($ref);
    if ($tool==='studio') {
        return '/konfigurator?'.http_build_query(($editable||($product['spec']['kind']??'')==='kit')?($product['spec']['params']??[]):$ref);
    }
    if ($tool==='planner') return '/planer-ogrodzenia?'.http_build_query(['preset'=>$product['spec']['preset']??'']);
    if ($tool==='basket') return '/koszyk-wyceny?'.http_build_query(['zestaw'=>$product['sku']]);
    return null;
}
