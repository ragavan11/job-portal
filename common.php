<?php
declare(strict_types=1);
require_once __DIR__.'/db.php';
require_once __DIR__.'/recovery.php';
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'; object-src 'none'");
$_SESSION['token']??=bin2hex(random_bytes(32));
const TYPES=['Full-time','Part-time','Internship','Contract'];
const STATUSES=['Applied','Shortlisted','Interview','Hired','Declined'];
const JOBS='SELECT j.*,e.name AS company FROM jp_jobs j JOIN jp_accounts e ON j.employer=e.id ';
function h($s): string {return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function portalQueryText(string $k): string {return is_string($_GET[$k]??null)?trim($_GET[$k]):'';}
function stop(int $status,string $message): never {
    http_response_code($status);
    echo '<!doctype html><meta charset="utf-8"><title>Job portal</title><p>'.h($message).'</p><a href="index.php">Back to jobs</a>';exit;
}
set_exception_handler(function(Throwable $e){
    error_log('Portal error: '.get_class($e).' at '.basename($e->getFile()).':'.$e->getLine());
    stop(500,'Request failed. Check the database connection and run php setup.php.');
});
$me=isset($_SESSION['uid'])?one('SELECT id,name,email,role FROM jp_accounts WHERE id=?',[$_SESSION['uid']]):null;
if($me){
    $state=one('SELECT version,verified FROM jp_account_state WHERE account_id=?',[$me['id']]);
    if((int)($state['version']??0)!==(int)($_SESSION['version']??0)
        || (mailMode()!=='' && $me['role']!=='admin' && !($state['verified']??false))){
        unset($_SESSION['uid']);$me=null;
    }
}
$uid=(int)($me['id']??0);
$role=$me['role']??'guest';
function requireRole(string ...$allowed): void {
    global $role;
    if(!in_array($role,$allowed,true))stop(403,'Sign in with the correct account type.');
}
function redirectTo(string $path,string $message=''): never {
    if($message!=='')$_SESSION['message']=$message;
    header('Location: '.$path,true,303);exit;
}
function startForm(string $action,int $id=0): void {
    echo '<form method="post" action="action.php"><input type="hidden" name="token" value="'.h($_SESSION['token']).'">';
    echo '<input type="hidden" name="action" value="'.h($action).'"><input type="hidden" name="id" value="'.$id.'">';
}
function actionButton(string $action,int $id,string $label): void {
    startForm($action,$id);echo '<button>'.h($label).'</button></form>';
}
function choices(array $items,string $selected=''): void {
    foreach($items as $item)echo '<option'.($item===$selected?' selected':'').'>'.h($item).'</option>';
}
function activeJob(array $job): bool {return !$job['closed']&&$job['deadline']>=date('Y-m-d');}
function page(string $title): void {
    global $me;
    ?>
    <!doctype html><html lang="en"><head><meta charset="utf-8"><title><?=h($title)?> | Job portal</title>
    <meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="style.css"></head>
    <body><header><a class="brand" href="index.php">Workfield</a><nav><a href="findJobs.php">Jobs</a>
    <a href="browseCompanies.php">Companies</a>
    <?php if($me): ?><a href="dashboard.php">Dashboard</a><?php actionButton('logout',0,'Sign out') ?>
    <?php else: ?><a class="btn" href="login.php">Sign in or register</a><?php endif ?>
    </nav></header><main>
    <?php if(isset($_SESSION['message'])){echo '<p role="status">'.h($_SESSION['message']).'</p>';unset($_SESSION['message']);} ?>
    <h1><?=h($title)?></h1>
    <?php
}
function finish(): void {echo '</main><footer>Workfield · Job portal &nbsp; / &nbsp; Monthly salary in INR</footer></body></html>';}
function cards(array $jobs): void {
    if(!$jobs){echo '<p class="panel">No jobs to show here yet.</p>';return;}
    echo '<div class="cards">';
    foreach($jobs as $j): ?>
      <article><small><?=h($j['industry'])?> · <?=h($j['kind'])?></small>
      <h2><a href="jobDetails.php?id=<?=(int)$j['id']?>"><?=h($j['title'])?></a></h2>
      <a href="companyDetails.php?id=<?=(int)$j['employer']?>"><?=h($j['company'])?></a>
      <p><?=h($j['location'])?> · ₹<?=number_format((int)$j['salary'])?> / month</p>
      <span><?=activeJob($j)?'Apply by '.h($j['deadline']):'Closed'?></span>
      <a class="more" href="jobDetails.php?id=<?=(int)$j['id']?>">Details →</a></article>
    <?php endforeach;echo '</div>';
}
