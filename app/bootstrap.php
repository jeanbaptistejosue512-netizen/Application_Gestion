<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
$config = require ROOT . '/config/config.php';
date_default_timezone_set($config['app']['timezone'] ?? 'America/Port-au-Prince');
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('gestionpro_session');
    session_set_cookie_params(['httponly'=>true,'secure'=>$isHttps,'samesite'=>'Lax','path'=>'/']);
    session_start();
}
function db(): PDO {
    static $pdo = null; global $config;
    if (!$pdo) {
        $d=$config['db'];
        $pdo=new PDO("mysql:host={$d['host']};dbname={$d['name']};charset={$d['charset']}",$d['user'],$d['pass'],[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false,
        ]);
    }
    return $pdo;
}
function e($v): string { return htmlspecialchars((string)($v ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function csrf(): string { if(empty($_SESSION['_csrf'])) $_SESSION['_csrf']=bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function check_csrf(): void { if(!hash_equals($_SESSION['_csrf']??'',(string)($_POST['_csrf']??''))){http_response_code(419);exit('Session expirée. Rechargez la page puis réessayez.');} }
function auth(): void { if(empty($_SESSION['uid'])) go('login'); }
function can(string $permission): bool {
    $role=$_SESSION['role']??'';
    $rules=['admin'=>['*'],'manager'=>['dashboard','clients','products','employees','sales','invoices','expenses','reports','stock']];
    return in_array('*',$rules[$role]??[],true)||in_array($permission,$rules[$role]??[],true);
}
function permit(string $permission): void { auth(); if(!can($permission)){http_response_code(403);exit('Accès refusé : vous ne disposez pas de la permission nécessaire.');} }
function audit(string $action,string $details=''): void {
    try { $q=db()->prepare('INSERT INTO audit_logs(user_id,action,details,ip_address) VALUES(?,?,?,?)'); $q->execute([$_SESSION['uid']??null,$action,mb_substr($details,0,250),$_SERVER['REMOTE_ADDR']??null]); } catch(Throwable $e) { error_log('Audit: '.$e->getMessage()); }
}
function flash(string $message,string $type='ok'): void { $_SESSION['_flash']=['m'=>$message,'t'=>$type]; }
function go(string $route): never { header('Location: ?r='.rawurlencode($route)); exit; }
function money($amount): string { global $config; return number_format((float)$amount,2,',',' ').' '.($config['app']['currency']??'USD'); }
function layout_start(string $title,string $route): void {
    global $config; $f=$_SESSION['_flash']??null; unset($_SESSION['_flash']);
    $nav=['dashboard'=>['⌂','Vue générale'],'clients'=>['♙','Clients'],'products'=>['▦','Produits'],'stock'=>['⇅','Mouvements de stock'],'employees'=>['♧','Employés'],'sales'=>['↗','Ventes'],'invoices'=>['▤','Factures'],'expenses'=>['↘','Dépenses'],'payroll'=>['＄','Paie'],'reports'=>['▥','Rapports'],'users'=>['♙','Utilisateurs'],'audit'=>['◷','Journal d’activité']];
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#101d35"><title>'.e($title).' · '.e($config['app']['name']??'Gestion Pro').'</title><link rel="stylesheet" href="assets/app.css"></head><body>';
    echo '<div class="app-shell"><aside class="sidebar" id="sidebar"><a class="brand" href="?r=dashboard"><span class="brand-mark">G</span><span>GESTION <b>PRO</b><small>BUSINESS SUITE</small></span></a><div class="nav-caption">ESPACE DE TRAVAIL</div><nav>';
    foreach($nav as $key=>$item){if(can($key)) echo '<a class="nav-link '.($route===$key?'active':'').'" href="?r='.$key.'"><span class="nav-icon">'.$item[0].'</span><span>'.e($item[1]).'</span>'.($key==='products'?'<span class="nav-dot"></span>':'').'</a>';}
    echo '</nav><div class="sidebar-bottom"><div class="profile"><div class="avatar">'.e(mb_strtoupper(mb_substr($_SESSION['uname']??'U',0,1))).'</div><div><strong>'.e($_SESSION['uname']??'Utilisateur').'</strong><small>'.e($_SESSION['role']??'').'</small></div></div><a class="logout" href="?r=logout">↪ &nbsp; Déconnexion</a></div></aside>';
    echo '<main class="main-area"><header class="topbar"><div class="top-left"><button class="menu-toggle" id="menuToggle" aria-label="Menu">☰</button><div><div class="eyebrow">GESTION DE VOTRE ACTIVITÉ</div><h1>'.e($title).'</h1></div></div><div class="top-right"><span class="status-pill"><i></i> Système local</span><div class="date-label">'.date('d/m/Y').'</div></div></header><section class="content">';
    if($f) echo '<div class="alert '.($f['t']==='err'?'alert-error':'alert-success').'">'.e($f['m']).'</div>';
}
function layout_end(): void { echo '</section><footer class="footer">Gestion Pro <span>•</span> Gestion simple, décisions éclairées.</footer></main></div><script src="assets/app.js"></script></body></html>'; }
function page_title(string $title,string $subtitle='',string $action=''): void { echo '<div class="page-heading"><div><h2>'.e($title).'</h2>'.($subtitle?'<p>'.e($subtitle).'</p>':'').'</div>'.$action.'</div>'; }
function table_view(array $headers,array $rows): void {
    echo '<div class="panel table-panel"><div class="table-toolbar"><div class="table-count">'.count($rows).' enregistrement(s)</div><input class="table-search" type="search" placeholder="Rechercher dans ce tableau…" data-table-search></div><div class="table-wrap"><table class="data-table"><thead><tr>'; foreach($headers as $h) echo '<th>'.e($h).'</th>'; echo '</tr></thead><tbody>';
    foreach($rows as $row){echo '<tr>';foreach($row as $v)echo '<td>'.(string)$v.'</td>';echo '</tr>';}
    if(!$rows) echo '<tr><td class="empty-state" colspan="'.count($headers).'">Aucune donnée pour le moment.</td></tr>';
    echo '</tbody></table></div></div>';
}
function form_open(): void { echo '<div class="panel form-panel"><form method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><div class="form-grid">'; }
function input_field(string $label,string $name,string $type='text',string $extra=''): void { echo '<div class="field"><label for="'.e($name).'">'.e($label).'</label><input id="'.e($name).'" name="'.e($name).'" type="'.e($type).'" '.$extra.' required></div>'; }
function select_field(string $label,string $name,array $options): void { echo '<div class="field"><label for="'.e($name).'">'.e($label).'</label><select id="'.e($name).'" name="'.e($name).'" required>'; foreach($options as $k=>$v) echo '<option value="'.e((string)$k).'">'.e((string)$v).'</option>'; echo '</select></div>'; }
