<?php
require __DIR__.'/common.php';
if($_SERVER['REQUEST_METHOD']!=='POST')stop(405,'POST required.');
if(!is_string($_POST['token']??null)||!hash_equals($_SESSION['token'],$_POST['token']))stop(403,'Reload the page and try again.');
function input(string $key,int $max=100): string {
    $value=$_POST[$key]??null;
    if(!is_string($value)||trim($value)===''||strlen(trim($value))>$max)stop(422,'Check the field '.$key.'.');
    return trim($value);
}
function option(string $key,array $allowed): string {
    $s=input($key);
    if(!in_array($s,$allowed,true))stop(422,'Invalid selection.');
    return $s;
}
$action=input('action');
$id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT);
if($id===false||$id<0)stop(422,'Check the record ID.');
$today=date('Y-m-d');
if(in_array($action,['requestCode','useCode'],true))handleRecovery($action);
if($action==='logout'){
    $_SESSION=[];session_destroy();redirectTo('index.php');
}
if(in_array($action,['register','login'],true)){
    requireRole('guest');
    $email=strtolower(input('email',190));
    $password=$_POST['password']??null;
    if(!is_string($password)||strlen($password)<10||strlen($password)>72||str_contains($password,"\0")
      ||!filter_var($email,FILTER_VALIDATE_EMAIL))stop(422,'Use a valid email and a 10–72 byte password.');
    $account=one('SELECT id,hash,role,email FROM jp_accounts WHERE email=?',[$email]);
    if($action==='register'){
        if($account)stop(409,'Email already registered. Sign in instead.');
        $newRole=option('role',['seeker','employer']);
        queryDB('INSERT INTO jp_accounts(name,email,hash,role) VALUES(?,?,?,?)',
            [input('name'),$email,password_hash($password,PASSWORD_DEFAULT),$newRole]);
        $account=['id'=>database()->lastInsertId(),'email'=>$email,'role'=>$newRole];
    }elseif(!$account||!password_verify($password,$account['hash'])){
        stop(401,'Email or password is incorrect.');
    }
    $state=one('SELECT version,verified FROM jp_account_state WHERE account_id=?',[$account['id']]);
    if(mailMode()!=='' && ($account['role']??'')!=='admin' && !($state['verified']??false)){
        sendCode($account,'verify');
        redirectTo('login.php','Check your email and enter the verification code to continue.');
    }
    session_regenerate_id(true);
    $_SESSION=['version'=>(int)($state['version']??0),'uid'=>(int)$account['id'],'token'=>bin2hex(random_bytes(32))];
    redirectTo('dashboard.php','You are signed in.');
}
if($action==='publish'){
    requireRole('employer');
    $deadline=input('deadline',10);
    $parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$deadline);
    $salary=filter_var(input('salary',9),FILTER_VALIDATE_INT);
    if(!$parsed||$parsed->format('Y-m-d')!==$deadline||$deadline<$today||!$salary||$salary<1)
        stop(422,'Check salary and application deadline.');
    $fields=[input('title',120),input('location'),input('industry',80),option('kind',TYPES),$salary,input('description',6000),$deadline];
    if($id){
        if(!one('SELECT id FROM jp_jobs WHERE id=? AND employer=?',[$id,$uid]))stop(403,'Only the owner can edit this listing.');
        queryDB('UPDATE jp_jobs SET title=?,location=?,industry=?,kind=?,salary=?,description=?,deadline=? WHERE id=? AND employer=?',
            array_merge($fields,[$id,$uid]));
    }else{
        queryDB('INSERT INTO jp_jobs(title,location,industry,kind,salary,description,deadline,employer) VALUES(?,?,?,?,?,?,?,?)',
            array_merge($fields,[$uid]));
    }
    redirectTo('dashboard.php','Job saved.');
}
if($action==='close'||$action==='reopen'){
    requireRole('employer','admin');
    $job=one('SELECT * FROM jp_jobs WHERE id=?',[$id]);
    if(!$job||($role!=='admin'&&(int)$job['employer']!==$uid))stop(403,'Listing unavailable.');
    if($action==='reopen'&&$job['deadline']<$today)stop(422,'Extend the deadline before reopening.');
    queryDB('UPDATE jp_jobs SET closed=? WHERE id=?',[$action==='close'?1:0,$id]);
    redirectTo('dashboard.php','Job updated.');
}
if($action==='status'){
    requireRole('employer');
    $app=one('SELECT a.id FROM jp_applications a JOIN jp_jobs j ON j.id=a.job WHERE a.id=? AND j.employer=?',[$id,$uid]);
    if(!$app)stop(403,'Application unavailable.');
    queryDB('UPDATE jp_applications SET status=? WHERE id=?',[option('status',STATUSES),$id]);
    redirectTo('dashboard.php','Application status updated.');
}
requireRole('seeker');
if($action==='review'){
    if(!one("SELECT id FROM jp_accounts WHERE id=? AND role='employer'",[$id]))stop(404,'Company missing.');
    if(one('SELECT id FROM jp_reviews WHERE company=? AND seeker=?',[$id,$uid]))stop(409,'Review already submitted.');
    queryDB('INSERT INTO jp_reviews(company,seeker,review) VALUES(?,?,?)',[$id,$uid,input('review',1500)]);
    redirectTo('companyDetails.php?id='.$id,'Review submitted.');
}
if($action==='unsave'){
    queryDB('DELETE FROM jp_saved WHERE job=? AND seeker=?',[$id,$uid]);
    redirectTo('dashboard.php','Removed from saved jobs.');
}
$job=one('SELECT * FROM jp_jobs WHERE id=?',[$id]);
if(!$job||!activeJob($job))stop(409,'This position is closed.');
if($action==='save'){
    if(!one('SELECT job FROM jp_saved WHERE job=? AND seeker=?',[$id,$uid]))
        queryDB('INSERT INTO jp_saved(job,seeker) VALUES(?,?)',[$id,$uid]);
    redirectTo('jobDetails.php?id='.$id,'Job saved.');
}
if($action==='apply'){
    if(one('SELECT id FROM jp_applications WHERE job=? AND seeker=?',[$id,$uid]))stop(409,'Already applied.');
    queryDB('INSERT INTO jp_applications(job,seeker,note,submitted) VALUES(?,?,?,?)',[$id,$uid,input('note',3000),$today]);
    redirectTo('dashboard.php','Application submitted.');
}
stop(400,'Unknown action.');
