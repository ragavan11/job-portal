<?php
require __DIR__.'/common.php';
$id=(int)portalQueryText('id');
$company=one("SELECT name FROM jp_accounts WHERE id=? AND role='employer'",[$id]);
if(!$company)stop(404,'Company not found.');
page($company['name']);
echo '<h2>Open positions</h2>';
cards(allRows(JOBS.'WHERE j.employer=? AND j.closed=0 AND j.deadline>=? ORDER BY j.id DESC',[$id,date('Y-m-d')]));
echo '<h2>Company reviews</h2>';
$reviewed=false;
foreach(allRows('SELECT review,seeker FROM jp_reviews WHERE company=? ORDER BY id DESC',[$id]) as $review){
    if((int)$review['seeker']===$uid)$reviewed=true;
    echo '<article>'.nl2br(h($review['review'])).'</article>';
}
if($role==='seeker'&&!$reviewed){
    startForm('review',$id); ?>
    <label>Public review<textarea name="review" required maxlength="1500" placeholder="Share your experience without private contact details."></textarea></label>
    <button>Post review</button></form>
<?php } finish(); ?>
