<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
require_once __DIR__.'/form-protection.php';
require_once __DIR__.'/mailer.php';
require_once __DIR__.'/share.php';
require_once __DIR__.'/schema.php';
require_once __DIR__.'/onboarding.php';
require_once __DIR__.'/content.php';

function post():bool{return ($_SERVER['REQUEST_METHOD']??'GET')==='POST';}
function clean(string $key,int $max=10000):string{return mb_substr(trim((string)($_POST[$key]??'')),0,$max,'UTF-8');}
function emailField(string $key):string{$v=trim((string)($_POST[$key]??''));return filter_var($v,FILTER_VALIDATE_EMAIL)?mb_strtolower($v):'';}

/** ATACJL is now an English-only website. Legacy language columns are retained
 * in MySQL so historical data is not deleted; English content takes priority.
 */
function supportedLanguages(): array { return ['en']; }
function lang(): string { return 'en'; }
function field(string $base, string $language = 'en'): string { return $base . '_en'; }

/** English-only content accessors. Legacy language columns remain in MySQL
 * for non-destructive history, but are never displayed or searched.
 */
function firstLocalizedValue(array $row, string $base): string
{
    return trim((string)($row[$base . '_en'] ?? ''));
}

function localisedField(array $row, string $base, string $language = 'en'): string
{
    return trim((string)($row[$base . '_en'] ?? ''));
}

function localTitle(array $row, string $language = 'en'): string { return localisedField($row, 'title'); }
function localBody(array $row, string $language = 'en'): string { return localisedField($row, 'body'); }
function localDescription(array $row, string $language = 'en'): string { return localisedField($row, 'description'); }

function localGalleryCaption(array $row, string $language = 'en'): string
{
    return trim((string)($row['caption_en'] ?? ''));
}
function displayCategory(?string $category):string{
    $label=trim((string)$category);$label=preg_replace('/[_-]+/u',' ',$label)??$label;
    if($label==='')return 'Community activity';
    return function_exists('mb_convert_case')?mb_convert_case($label,MB_CASE_TITLE,'UTF-8'):ucwords(strtolower($label));
}

/** Load site_settings once per request; no external translation or network calls. */
function allSettings():array{
    static $settings=null;
    if($settings!==null)return $settings;
    $settings=[];
    $rows=db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach($rows as $key=>$value)$settings[(string)$key]=(string)$value;
    return $settings;
}
function setting(string $key,string $default=''):string{
    $settings=allSettings();
    return array_key_exists($key,$settings)?(string)$settings[$key]:$default;
}

/** Check a database column once per request, supporting older hosted schemas safely. */
function dbHasColumn(string $table,string $column):bool{
    static $cache=[];
    if(!preg_match('/^[A-Za-z0-9_]+$/',$table)||!preg_match('/^[A-Za-z0-9_]+$/',$column))return false;
    $key=$table.'.'.$column;
    if(array_key_exists($key,$cache))return $cache[$key];
    try{
        $rows=db()->query('SHOW COLUMNS FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as $row){
            if((string)($row['Field']??'')===$column)return $cache[$key]=true;
        }
    }catch(Throwable $error){error_log('ATACJL schema check failed for '.$key.': '.$error->getMessage());}
    return $cache[$key]=false;
}
/** Per-request cache so list pages can fetch every like count with ONE query instead of one per item. */
function &likeCountCache():array{static $c=[];return $c;}
function primeLikeCounts(string $type,array $ids):void{
    $ids=array_values(array_unique(array_filter(array_map('intval',$ids),static fn($i)=>$i>0)));
    $cache=&likeCountCache();
    foreach($ids as $id)$cache[$type.':'.$id]=0;
    if(!$ids)return;
    $s=db()->prepare('SELECT content_id, COUNT(*) FROM likes WHERE content_type=? AND content_id IN ('.implode(',',array_fill(0,count($ids),'?')).') GROUP BY content_id');
    $s->execute(array_merge([$type],$ids));
    foreach($s->fetchAll(PDO::FETCH_NUM) as [$cid,$n])$cache[$type.':'.(int)$cid]=(int)$n;
}
function likeCount(string $type,int $id):int{$cache=&likeCountCache();if(isset($cache[$type.':'.$id]))return $cache[$type.':'.$id];$s=db()->prepare('SELECT COUNT(*) FROM likes WHERE content_type=? AND content_id=?');$s->execute([$type,$id]);return (int)$s->fetchColumn();}
function commentsFor(string $type,int $id):array{$s=db()->prepare("SELECT c.*,u.full_name,u.profile_photo FROM comments c JOIN users u ON u.id=c.user_id WHERE c.content_type=? AND c.content_id=? AND c.status='visible' ORDER BY c.created_at DESC");$s->execute([$type,$id]);return $s->fetchAll();}
function toggleLike(string $type,int $id):void{$u=requireVerifiedUser();$allowed=['project','news','event','gallery'];if(!in_array($type,$allowed,true))return;$s=db()->prepare('SELECT id FROM likes WHERE user_id=? AND content_type=? AND content_id=?');$s->execute([$u['id'],$type,$id]);if($s->fetch())db()->prepare('DELETE FROM likes WHERE user_id=? AND content_type=? AND content_id=?')->execute([$u['id'],$type,$id]);else db()->prepare('INSERT INTO likes(user_id,content_type,content_id) VALUES(?,?,?)')->execute([$u['id'],$type,$id]);}
/** Same upload as before, but also returns ImgBB's smaller variants: ['url'=>original,'thumb'=>…,'medium'=>…]. */
function imgbbUploadDetailed(array $file):array{
    if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new RuntimeException('Image upload failed.');
    if(($file['size']??0)>8*1024*1024)throw new RuntimeException('Image must be smaller than 8 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed=['image/jpeg','image/png','image/gif','image/webp'];
    if(!in_array($mime,$allowed,true))throw new RuntimeException('Only JPG, PNG, GIF or WebP images are allowed.');
    $api=envv('IMGBB_API_KEY','');
    if($api==='')throw new RuntimeException('Image storage is not configured.');

    // Upload the original file bytes as Base64. Do not resize or compress here.
    $binary=file_get_contents($file['tmp_name']);
    if($binary===false||$binary==='')throw new RuntimeException('The uploaded image could not be read.');
    $ch=curl_init(envv('IMGBB_ENDPOINT','https://api.imgbb.com/1/upload').'?key='.rawurlencode($api));
    curl_setopt_array($ch,[
        CURLOPT_POST=>true,
        CURLOPT_POSTFIELDS=>['image'=>base64_encode($binary)],
        CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_CONNECTTIMEOUT=>15,
        CURLOPT_TIMEOUT=>45,
    ]);
    $raw=curl_exec($ch);
    $err=curl_error($ch);
    $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
    curl_close($ch);
    if($raw===false||$err||$code<200||$code>=300){
        $detail='';
        $body=is_string($raw)?json_decode($raw,true):null;
        if(is_array($body)&&isset($body['error']['message']))$detail=' ('.substr((string)$body['error']['message'],0,120).')';
        elseif($err!=='')$detail=' ('.substr($err,0,120).')';
        error_log('ATACJL ImgBB upload failed: HTTP '.$code.' '.$err.' '.(is_string($raw)?substr($raw,0,300):''));
        throw new RuntimeException('Image storage service rejected the upload'.($code?' (HTTP '.$code.')':'').$detail.'. Check IMGBB_API_KEY and server outbound access.');
    }

    $json=json_decode($raw,true);
    if(!is_array($json)||empty($json['success'])||!is_array($json['data']??null)){
        throw new RuntimeException('Image storage returned an invalid response.');
    }

    // ImgBB returns multiple variants. Prefer the original uploaded image URL;
    // display_url/medium/thumb may be smaller display derivatives.
    $url=(string)(
        $json['data']['image']['url']
        ??$json['data']['url']
        ??$json['data']['display_url']
        ??''
    );
    $httpsOnly=envv('THUMB_ALLOW_HTTP')==='1'?['http://','https://']:['https://'];
    $okScheme=false;foreach($httpsOnly as $sch)if(str_starts_with($url,$sch))$okScheme=true;
    if($url===''||!filter_var($url,FILTER_VALIDATE_URL)||!$okScheme){
        throw new RuntimeException('Image storage returned an invalid original image URL.');
    }
    $pick=static function(array $d,string $k)use($url):string{$v=(string)($d[$k]['url']??'');return($v!==''&&filter_var($v,FILTER_VALIDATE_URL))?$v:$url;};
    return ['url'=>$url,'thumb'=>$pick($json['data'],'thumb'),'medium'=>$pick($json['data'],'medium')];
}
function imgbbUpload(array $file):string{return imgbbUploadDetailed($file)['url'];}
function safeFileUpload(string $field):?string{if(empty($_FILES[$field])||($_FILES[$field]['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)return null;return imgbbUpload($_FILES[$field]);}
function validPassword(string $p):bool{return mb_strlen($p)>=8&&preg_match('/[A-Za-z]/',$p)&&preg_match('/\d/',$p);}
