<?php
require __DIR__.'/common.php';
page('Find your next role');
$q=portalQueryText('q');$location=portalQueryText('location');$industry=portalQueryText('industry');$kind=portalQueryText('kind');
$sql=JOBS.'WHERE j.closed=0 AND j.deadline>=?';
$args=[date('Y-m-d')];
if($q!==''){
    $sql.=' AND (j.title LIKE ? OR e.name LIKE ? OR j.description LIKE ?)';
    $args=array_merge($args,array_fill(0,3,'%'.$q.'%'));
}
foreach(['location'=>$location,'industry'=>$industry] as $field=>$value){
    if($value!==''){$sql.=" AND j.$field LIKE ?";$args[]='%'.$value.'%';}
}
if($kind!==''){$sql.=' AND j.kind=?';$args[]=$kind;}
$jobs=allRows($sql.' ORDER BY j.id DESC',$args);
?>
<form class="filters" action="searchJob.php">
<label>Keyword<input name="q" placeholder="Job or company" value="<?=h($q)?>"></label>
<label>Location<input name="location" placeholder="City or remote" value="<?=h($location)?>"></label>
<label>Industry<input name="industry" placeholder="Any industry" value="<?=h($industry)?>"></label>
<label>Type<select name="kind"><option value="">Any type</option><?php choices(TYPES,$kind) ?></select></label>
<button>Search jobs</button></form>
<div class="line"><h2><?=count($jobs)?> open roles</h2><a href="index.php">Clear filters</a></div>
<?php cards($jobs);finish(); ?>
