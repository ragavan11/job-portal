<?php
require __DIR__.'/reports.php';
page('Dashboard');
?>
<div class="line"><strong><?=h($me['name'])?> · <?=h(ucfirst($role))?></strong>
<a class="btn" href="reports.php?format=csv">Export applications ↓</a></div>
<?php if($role==='employer'): ?>
<p><a class="btn" href="listing.php">＋ Post a job</a></p>
<?php endif ?>
<?php if($role==='admin'||$role==='employer'):
    $mine=$role==='admin'?allRows(JOBS.'ORDER BY j.id DESC'):allRows(JOBS.'WHERE j.employer=? ORDER BY j.id DESC',[$uid]); ?>
    <h2>Listings · <?=count($mine)?></h2>
    <?php foreach($mine as $j): ?>
    <article class="line"><div><a href="jobDetails.php?id=<?=(int)$j['id']?>"><?=h($j['title'])?></a> · <?=h($j['company'])?>
      <p><?=activeJob($j)?'Open':($j['closed']?'Closed':'Expired')?> · <?=h($j['deadline'])?></p></div>
      <nav><?php if($role==='employer'): ?><a href="listing.php?id=<?=(int)$j['id']?>">Edit</a><?php endif ?>
      <?php actionButton($j['closed']?'reopen':'close',(int)$j['id'],$j['closed']?'Reopen':'Close') ?></nav>
    </article>
    <?php endforeach;endif ?>
<h2>Applications · <?=count($applications)?></h2>
<p>Use your browser’s Print option to save a PDF or export the table as CSV.</p>
<?php if(!$applications): ?><p class="panel">Applications will appear here.</p><?php endif ?>
<?php foreach($applications as $a): ?>
<article><small><?=h($a['submitted'])?> · <?=h($a['status'])?></small>
<h3><?=h($a['title'])?> · <?=h($a['company'])?></h3>
<?php if($role!=='seeker'): ?><p><?=h($a['candidate'])?> · <?=h($a['email'])?></p><?php endif ?>
<p><?=nl2br(h($a['note']))?></p>
<?php if($role==='employer'):startForm('status',(int)$a['id']); ?>
<label>Application status<select name="status"><?php choices(STATUSES,$a['status']) ?></select></label>
<button>Update status</button></form>
<?php endif ?></article>
<?php endforeach ?>
<?php if($role==='seeker'){
    echo '<h2>Saved jobs</h2>';
    cards(allRows(JOBS.'JOIN jp_saved b ON b.job=j.id WHERE b.seeker=? ORDER BY j.id DESC',[$uid]));
}finish(); ?>
