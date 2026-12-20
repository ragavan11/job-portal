<?php
// Local demonstrations have no outbound mail by default.
function mailMode(): string {
    return (string)getenv('PORTAL_MAIL_MODE');
}
function sendCode(array $account,string $purpose): void {
    $id=(int)$account['id'];
    $last=one('SELECT expires FROM jp_mail_codes WHERE account_id=? AND purpose=?',[$id,$purpose]);
    if($last && (int)$last['expires']>time()+840)return;
    $code=bin2hex(random_bytes(24));
    $db=database();
    $db->beginTransaction();
    queryDB('DELETE FROM jp_mail_codes WHERE account_id=? AND purpose=?',[$id,$purpose]);
    queryDB('INSERT INTO jp_mail_codes(account_id,purpose,digest,expires) VALUES(?,?,?,?)',
        [$id,$purpose,hash('sha256',$code),time()+900]);
    $db->commit();
    $body="Workfield account $purpose\nEnter this code on the portal within 15 minutes.\n$code\nIf you didn't request this, ignore the message.";
    if(mailMode()==='test' && PHP_SAPI==='cli-server'){
        $dir=realpath((string)getenv('PORTAL_TEST_OUTBOX'));
        if(!getenv('PORTAL_TEST_OUTBOX') || !$dir || str_starts_with($dir,realpath(__DIR__)))throw new RuntimeException('Use an external test directory.');
        $file=$dir.DIRECTORY_SEPARATOR.$purpose.'-'.$id.'.txt';
        file_put_contents($file,$body,LOCK_EX);
        chmod($file,0600);
    }elseif(mailMode()==='mail'){
        if(!mail($account['email'],'Workfield account '.$purpose,$body))error_log('Portal mail delivery failed');
    }else throw new RuntimeException('Mail delivery is not configured.');
}
function handleRecovery(string $action): void {
    requireRole('guest');
    if(!in_array(mailMode(),['mail','test'],true))stop(403,'Mail is disabled.');
    $email=strtolower(input('email',190));
    if(!filter_var($email,FILTER_VALIDATE_EMAIL))stop(422,'Enter a valid email.');
    $purpose=option('purpose',['reset','verify']);
    $account=one('SELECT id,email,role FROM jp_accounts WHERE email=?',[$email]);
    $state=$account?one('SELECT * FROM jp_account_state WHERE account_id=?',[$account['id']]):null;
    if($action==='requestCode'){
        if($account && $account['role']!=='admin' && ($purpose==='reset'||!($state['verified']??false)))sendCode($account,$purpose);
        redirectTo('login.php','If eligible, check your inbox for a code. Allow a minute before resending.');
    }
    $code=input('code',48);
    $password=$_POST['new_password']??'';
    if($purpose==='reset' && (!is_string($password)||strlen($password)<10||strlen($password)>72||str_contains($password,"\0")))
        stop(422,'Use a password of 10–72 bytes.');
    $db=database();
    $db->beginTransaction();
    if(!$account || $account['role']==='admin' || queryDB(
        'DELETE FROM jp_mail_codes WHERE account_id=? AND purpose=? AND digest=? AND expires>?',
        [$account['id'],$purpose,hash('sha256',$code),time()])->rowCount()!==1){
        $db->rollBack();
        stop(422,'Invalid or expired code.');
    }
    $id=$account['id'];
    if(!$state)queryDB('INSERT INTO jp_account_state(account_id) VALUES(?)',[$id]);
    if($purpose==='reset'){
        queryDB('UPDATE jp_accounts SET hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
        queryDB('UPDATE jp_account_state SET version=version+1,verified=1 WHERE account_id=?',[$id]);
        queryDB('DELETE FROM jp_mail_codes WHERE account_id=?',[$id]);
    }else queryDB('UPDATE jp_account_state SET verified=1 WHERE account_id=?',[$id]);
    $db->commit();
    session_regenerate_id(true);
    redirectTo('login.php','Account confirmed. Sign in to continue.');
}
