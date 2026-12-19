<?php
require __DIR__.'/common.php';
if($me)redirectTo('dashboard.php');
page('Your account');
?>
<div class="cards"><article><h2>Sign in</h2>
<?php startForm('login'); ?>
<label>Email<input name="email" type="email" autocomplete="email" required maxlength="190"></label>
<label>Password<input name="password" type="password" autocomplete="current-password" required></label>
<button>Sign in</button></form></article>
<article><h2>Create an account</h2>
<?php startForm('register'); ?>
<label>Account type<select name="role"><option value="seeker">Job seeker</option><option value="employer">Employer</option></select></label>
<label>Your name or company<input name="name" required maxlength="100"></label>
<label>Email<input name="email" type="email" autocomplete="email" required maxlength="190"></label>
<label>Password (10–72 bytes)<input name="password" type="password" autocomplete="new-password" minlength="10" maxlength="72" required></label>
<button>Register</button></form></article></div>
<?php finish(); ?>
