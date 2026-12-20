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
<?php if(in_array(mailMode(),['mail','test'],true)): ?>
<div class="cards"><article><h2>Get an email code</h2>
<?php startForm('requestCode'); ?>
<label>Email<input name="email" type="email" required maxlength="190"></label>
<label>Reason<select name="purpose"><option value="reset">Forgot password</option><option value="verify">Verify email</option></select></label>
<button>Request code</button></form></article>
<article><h2>Use a code</h2>
<?php startForm('useCode'); ?>
<label>Email<input name="email" type="email" required maxlength="190"></label>
<label>Reason<select name="purpose"><option value="verify">Verify email</option><option value="reset">Reset password</option></select></label>
<label>Code<input name="code" autocomplete="one-time-code" required maxlength="48"></label>
<label>New password for resets only<input type="password" name="new_password" minlength="10" maxlength="72" autocomplete="new-password"></label>
<button>Confirm</button></form></article></div>
<?php endif; ?>
<?php finish(); ?>
