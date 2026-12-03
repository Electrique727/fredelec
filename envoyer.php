<?php
declare(strict_types=1);
ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function reply(int $code, bool $ok, string $message): never {
    http_response_code($code);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok'=>$ok,'message'=>$message], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Contact — Fred Électrique</title><link rel="stylesheet" href="fred-style.css"><main class="wrap section"><h1>'.($ok?'Merci pour votre demande':'Envoi indisponible').'</h1><p>'.htmlspecialchars($message,ENT_QUOTES,'UTF-8').'</p><a class="btn" href="fred-contact.html">Retour au formulaire</a></main></html>';
    }
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); reply(405,false,'Méthode non autorisée.'); }
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0)>40000) reply(413,false,'Le message est trop volumineux.');
if (!empty($_POST['website'])) reply(400,false,'La demande n’a pas pu être transmise.');
function field(string $key,int $max,bool $required=true): string {
    $v=$_POST[$key]??'';
    if (!is_string($v)) reply(422,false,'Veuillez vérifier les champs du formulaire.');
    $v=trim($v);
    if (($required && $v==='') || strlen($v)>$max*4 || preg_match('//u',$v)!==1 || str_contains($v,"\0")) reply(422,false,'Veuillez vérifier les champs du formulaire.');
    // Character limit, including multi-byte French text.
    if (preg_match_all('/./us',$v)>$max) reply(422,false,'Un champ dépasse la longueur autorisée.');
    return $v;
}
$name=field('Nom',120); $email=field('E-mail',254); $phone=field('Téléphone',50,false); $town=field('Commune',120); $service=field('Service',120); $project=field('Projet',5000);
if (!filter_var($email,FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/',$email)) reply(422,false,'Veuillez indiquer une adresse e-mail valide.');
$services=['Installation électrique','Mise en conformité','Éclairage','Domotique','Vidéosurveillance','Câblage réseau','Pompe à chaleur air/air','Bornes de recharge','Photovoltaïque & batteries','Autre demande'];
if (!in_array($service,$services,true)) reply(422,false,'Veuillez choisir un service.');
$config=require __DIR__.'/mail-config.php';
if (empty($config['enabled']) || !filter_var($config['recipient']??'',FILTER_VALIDATE_EMAIL) || !filter_var($config['sender']??'',FILTER_VALIDATE_EMAIL)) reply(503,false,'Le service d’envoi est momentanément indisponible. Contactez-nous au +32 474 06 40 54.');
// Simple per-IP rate limit using a locked private temporary file. No form content stored.
$ip=$_SERVER['REMOTE_ADDR']??'unknown';
$key=hash('sha256',__DIR__.'|'.$ip); $path=sys_get_temp_dir().'/fred-mail-'.$key;
$lock=@fopen($path,'c+');
if (!$lock || !flock($lock,LOCK_EX)) reply(503,false,'Service momentanément indisponible. Réessayez ultérieurement.');
$times=json_decode(stream_get_contents($lock)?:'[]',true); if(!is_array($times))$times=[];
$now=time(); $times=array_values(array_filter($times,fn($t)=>is_int($t)&&$t>$now-600));
if(count($times)>=3){flock($lock,LOCK_UN);fclose($lock);reply(429,false,'Trop de tentatives. Veuillez patienter quelques minutes.');}
$times[]=$now; rewind($lock); ftruncate($lock,0); fwrite($lock,json_encode($times)); fflush($lock); flock($lock,LOCK_UN); fclose($lock);
$body="Nouvelle demande de devis depuis le site Fred Électrique\n\nNom : $name\nE-mail : $email\nTéléphone : $phone\nCommune : $town\nService : $service\n\nProjet :\n$project\n";
$headers=['From'=>'Fred Electrique <'.$config['sender'].'>','Reply-To'=>$email,'MIME-Version'=>'1.0','Content-Type'=>'text/plain; charset=UTF-8','Content-Transfer-Encoding'=>'base64'];
try { $sent=mail($config['recipient'],'Nouvelle demande de devis - Fred Electrique',chunk_split(base64_encode($body)), $headers); } catch (Throwable $e) { $sent=false; }
if (!$sent) reply(502,false,'Votre demande n’a pas pu être transmise. Réessayez ou contactez-nous par téléphone.');
reply(200,true,'Merci ! Votre demande a été transmise au service de messagerie. Fred Électrique vous répondra dès que possible.');
