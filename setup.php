<?php
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require __DIR__.'/db.php';
$db=database();
$schema=file_get_contents(__DIR__.'/JobPortal.sql');
if ($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite') {
    $schema=str_replace(' AUTO_INCREMENT','',$schema);
}
foreach (explode(';',$schema) as $sql) if (trim($sql)!=='') $db->exec($sql);
echo "Schema ready.\n";

if (($argv[1]??'')==='admin') {
    $email=strtolower(trim($argv[2]??''));
    $name=trim($argv[3]??'Portal admin');
    $secret=getenv('PORTAL_ADMIN_PASSWORD');
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)||!$secret||strlen($secret)<12||strlen($secret)>72) {
        fwrite(STDERR,"Supply a new admin email and set PORTAL_ADMIN_PASSWORD (12–72 bytes).\n");exit(1);
    }
    queryDB("INSERT INTO jp_accounts(name,email,hash,role) VALUES(?,?,?,'admin')",
      [$name,$email,password_hash($secret,PASSWORD_DEFAULT)]);
    echo "Administrator created.\n";
} elseif (($argv[1]??'')==='demo') {
    $db->beginTransaction();
    foreach (['Cloud Orchard','Harbour Metrics','Marigold Studio'] as $i=>$name) {
        $email='demo'.$i.'@example.invalid';
        if (one('SELECT id FROM jp_accounts WHERE email=?',[$email])) continue;
        queryDB("INSERT INTO jp_accounts(name,email,hash,role) VALUES(?,?,?,'employer')",
          [$name,$email,password_hash(bin2hex(random_bytes(28)),PASSWORD_DEFAULT)]);
        $id=$db->lastInsertId();
        $roles=[
          ['Data Analyst','Tirunelveli','Analytics','Full-time',32000,'Build SQL reports and explain weekly changes in sales. Work with Excel and Power BI to check business metrics.'],
          ['Software Intern','Remote','Technology','Internship',18000,'Test small features in a PHP application. Write clear bug reports and collaborate with the engineering team.'],
          ['Campaign Analyst','Chennai','Marketing','Part-time',24000,'Report campaign spend and conversion rates. Share weekly findings with the creative team.']
        ];
        queryDB('INSERT INTO jp_jobs(employer,title,location,industry,kind,salary,description,deadline) VALUES(?,?,?,?,?,?,?,?)',
          array_merge([$id],$roles[$i],[date('Y-m-d',strtotime('+60 days'))]));
    }
    $db->commit();
    echo "Fictional companies and jobs ready. These accounts have no demo passwords.\n";
}
