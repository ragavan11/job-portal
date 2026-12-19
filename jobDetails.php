<?php
require __DIR__.'/common.php';
$id=(int)portalQueryText('id');
$j=one(JOBS.'WHERE j.id=?',[$id]);
if(!$j)stop(404,'Job not found.');
page($j['title']);
?>
<article class="detail">
<a href="companyDetails.php?id=<?=(int)$j['employer']?>"><?=h($j['company'])?></a>
<h2><?=h($j['location'])?> · <?=h($j['kind'])?></h2>
<p><?=h($j['industry'])?> · ₹<?=number_format($j['salary'])?> per month</p>
<p><?=nl2br(h($j['description']))?></p>
<strong><?=activeJob($j)?'Deadline '.h($j['deadline']):'Applications closed'?></strong>
<?php
if($role==='guest'&&activeJob($j))echo '<p><a href="login.php">Sign in to save or apply</a></p>';
if($role==='seeker'){
    if(one('SELECT job FROM jp_saved WHERE job=? AND seeker=?',[$id,$uid]))actionButton('unsave',$id,'Remove saved job');
    elseif(activeJob($j))actionButton('save',$id,'Save job');
    $app=one('SELECT status FROM jp_applications WHERE job=? AND seeker=?',[$id,$uid]);
    if($app)echo '<p>Application status · '.h($app['status']).'</p>';
    elseif(activeJob($j)){
        startForm('apply',$id); ?>
        <label>Application message<textarea name="note" required maxlength="3000" placeholder="Share relevant skills and a portfolio link."></textarea></label>
        <p>Your name, email and message will be shared with the employer and portal administrators.</p>
        <button>Send application</button></form>
    <?php }
} ?>
</article><?php finish() ?>
