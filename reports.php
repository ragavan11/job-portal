<?php
require_once __DIR__.'/common.php';
requireRole('seeker','employer','admin');
$sql='SELECT a.id,a.submitted,j.title,e.name AS company,s.name AS candidate,s.email,a.status,a.note
      FROM jp_applications a JOIN jp_jobs j ON j.id=a.job
      JOIN jp_accounts s ON s.id=a.seeker JOIN jp_accounts e ON e.id=j.employer ';
$args=[];
if($role==='seeker'){$sql.='WHERE a.seeker=? ';$args[]=$uid;}
if($role==='employer'){$sql.='WHERE j.employer=? ';$args[]=$uid;}
$applications=allRows($sql.'ORDER BY a.id DESC',$args);
if(portalQueryText('format')==='csv'){
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="applications.csv"');
    $stream=fopen('php://output','w');
    fputcsv($stream,['ID','Submitted','Position','Company','Candidate','Email','Status','Message'],',','"','');
    foreach($applications as $r){
        $clean=array_map(fn($v)=>preg_match('/^\s*[=+@-]/u',(string)$v)?"'".$v:$v,$r);
        fputcsv($stream,$clean,',','"','');
    }
    exit;
}
if(basename($_SERVER['SCRIPT_FILENAME'])==='reports.php')redirectTo('dashboard.php');
