<?php
require __DIR__.'/common.php';
requireRole('employer');
$id=(int)portalQueryText('id');
$j=$id?one('SELECT * FROM jp_jobs WHERE id=? AND employer=?',[$id,$uid]):[];
if($id&&!$j)stop(404,'Listing not found.');
page($id?'Edit listing':'New listing');
echo '<article class="detail">';
startForm('publish',$id);
foreach(['title'=>'Job title','location'=>'Location','industry'=>'Industry'] as $field=>$label): ?>
<label><?=$label?><input required name="<?=$field?>" maxlength="<?=['title'=>120,'location'=>100,'industry'=>80][$field]?>" value="<?=h($j[$field]??'')?>"></label>
<?php endforeach ?>
<label>Job type<select name="kind"><?php choices(TYPES,$j['kind']??'') ?></select></label>
<label>Monthly salary in rupees<input type="number" name="salary" required min="1" max="999999999" value="<?=h($j['salary']??'')?>"></label>
<label>Application deadline<input type="date" name="deadline" min="<?=date('Y-m-d')?>" required value="<?=h($j['deadline']??'')?>"></label>
<label>Responsibilities and qualifications<textarea name="description" required maxlength="6000"><?=h($j['description']??'')?></textarea></label>
<button>Save job</button></form></article><?php finish(); ?>
