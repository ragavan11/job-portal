<?php
require __DIR__.'/common.php';
page('Explore companies');
$q=portalQueryText('q');
$list=allRows("SELECT e.id,e.name,COUNT(j.id) AS openings FROM jp_accounts e
 LEFT JOIN jp_jobs j ON e.id=j.employer AND j.closed=0 AND j.deadline>=?
 WHERE e.role='employer' AND e.name LIKE ? GROUP BY e.id,e.name ORDER BY e.name",[date('Y-m-d'),'%'.$q.'%']);
?>
<form class="filters" action="searchCompany.php"><label>Company name<input name="q" value="<?=h($q)?>"></label><button>Search</button></form>
<h2><?=count($list)?> companies</h2><div class="cards">
<?php foreach($list as $company): ?>
<article><h2><a href="companyDetails.php?id=<?=(int)$company['id']?>"><?=h($company['name'])?></a></h2>
<p><?=(int)$company['openings']?> open roles</p></article>
<?php endforeach ?></div><?php finish() ?>
