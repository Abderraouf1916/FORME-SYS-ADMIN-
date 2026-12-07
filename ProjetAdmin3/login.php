<?php
// PAGE COMPTE : connexion, inscription et profil passent par l'API FORME.

require_once __DIR__.'/includes/auth.php';
$error=''; $success=''; $mode=$_POST['mode'] ?? 'login';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $error='Session invalide. Rechargez la page.';
    } elseif ($mode==='register') {
        $name=trim($_POST['name']??''); $email=strtolower(trim($_POST['email']??'')); $password=$_POST['password']??'';
        if (strlen($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8) $error='Nom (2 caractères), e-mail valide et mot de passe de 8 caractères requis.';
        else {
            try {
                api('POST', '/api/auth/register', ['name'=>$name,'email'=>$email,'password'=>$password]);
                header('Location: index.php');
                exit;
            } catch (Throwable $exception) {
                $error=$exception->getMessage();
            }
        }
    } elseif (in_array($mode,['profile_name','profile_email','profile_password'],true)) {
        $sessionUser=currentUser();
        if (!$sessionUser) {
            $error='Vous devez être connecté.';
        } else {
            $currentPassword=$_POST['current_password']??'';
            $payload=['currentPassword'=>$currentPassword];
            if ($mode==='profile_name') {
                $name=trim($_POST['profile_name']??'');
                if (strlen($name)<2) $error='Le nom doit contenir au moins 2 caractères.';
                else $payload['name']=$name;
            } elseif ($mode==='profile_email') {
                $email=strtolower(trim($_POST['profile_email']??''));
                if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Adresse e-mail invalide.';
                else $payload['email']=$email;
            } else {
                $newPassword=$_POST['new_password']??'';
                $confirmPassword=$_POST['confirm_password']??'';
                if (strlen($newPassword)<8) $error='Le nouveau mot de passe doit contenir au moins 8 caractères.';
                elseif ($newPassword!==$confirmPassword) $error='Les nouveaux mots de passe ne correspondent pas.';
                else $payload['newPassword']=$newPassword;
            }
            if ($error==='') {
                try {
                    api('PATCH', '/api/account/profile', $payload);
                    $success = $mode==='profile_name' ? 'Nom mis à jour.' : ($mode==='profile_email' ? 'Adresse e-mail mise à jour.' : 'Mot de passe mis à jour.');
                } catch (Throwable $exception) {
                    $error=$exception->getMessage();
                }
            }
        }
    } else {
        $email=strtolower(trim($_POST['email']??'')); $password=$_POST['password']??'';
        try {
            api('POST', '/api/auth/login', ['email'=>$email,'password'=>$password]);
            header('Location: index.php');
            exit;
        } catch (Throwable $exception) {
            $error = $exception->getMessage()==='Invalid email or password' ? 'E-mail ou mot de passe incorrect.' : $exception->getMessage();
        }
    }
}
$user=currentUser();
$createdAt=$user&&isset($user['created_at'])?date('d/m/Y à H:i',strtotime($user['created_at'])):'';
?><!doctype html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>FORME — Compte</title><link rel="stylesheet" href="styles.css"><link rel="stylesheet" href="modern.css"><style>.profile-edit-list{display:grid;gap:10px;margin:18px 0}.profile-edit-row{display:grid;grid-template-columns:110px 1fr;align-items:end;gap:10px}.profile-edit-row label{display:grid;gap:6px;font-size:13px;font-weight:800}.profile-edit-row input{height:50px;border:1px solid #ddd;background:#f7f6f1;padding:0 12px;width:100%}.profile-edit-button{height:50px;padding:0 12px}.profile-edit-form{margin:4px 0 14px;padding:14px;background:#f7f6f1;border:1px solid #ddd}.profile-edit-form[hidden]{display:none}@media(max-width:560px){.profile-edit-row{grid-template-columns:1fr}.profile-edit-button{order:2}}</style></head>
<body class="site-body"><div class="modern-shell"><?php include __DIR__.'/includes/header.php'; ?><main class="account-page"><section class="account-visual"><img src="assets/gym.jpg" alt="FORME fitness studio"><div class="account-visual-copy"><span class="eyebrow-modern">FORME MEMBER</span><h1>Stronger<br>starts here.</h1></div></section><section class="account-panel"><div class="account-panel-inner"><span class="eyebrow-modern">MY FORME</span><?php if($user): ?><h1>Bienvenue,<br><?= htmlspecialchars($user['name']) ?></h1><div class="account-intro"><p><strong>Email :</strong> <?= htmlspecialchars($user['email']) ?></p><p><strong>Membre depuis :</strong> <?= htmlspecialchars($createdAt) ?></p></div><?php if($success): ?><p class="account-error" style="background:#dfe9df;color:#2f5d3a"><?= htmlspecialchars($success) ?></p><?php endif; ?><?php if($error): ?><p class="account-error"><?= htmlspecialchars($error) ?></p><?php endif; ?><div class="profile-edit-list">
  <div class="profile-edit-row">
    <button type="button" class="button-modern light-button profile-edit-button" data-profile-edit="name-edit">Modifier</button>
    <label>Nom complet<input id="name-edit" value="<?= htmlspecialchars($user['name']) ?>" readonly></label>
  </div>
  <form class="account-form profile-edit-form" data-profile-form="name-edit" method="post" hidden>
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>"><input type="hidden" name="mode" value="profile_name">
    <label>Nouveau nom<input name="profile_name" required value="<?= htmlspecialchars($user['name']) ?>"></label>
    <label>Mot de passe actuel<input name="current_password" type="password" required autocomplete="current-password"></label>
    <button class="button-modern account-submit" type="submit"><span>Enregistrer le nom</span><span>→</span></button>
  </form>

  <div class="profile-edit-row">
    <button type="button" class="button-modern light-button profile-edit-button" data-profile-edit="email-edit">Modifier</button>
    <label>Adresse e-mail<input id="email-edit" type="email" value="<?= htmlspecialchars($user['email']) ?>" readonly></label>
  </div>
  <form class="account-form profile-edit-form" data-profile-form="email-edit" method="post" hidden>
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>"><input type="hidden" name="mode" value="profile_email">
    <label>Nouvelle adresse e-mail<input name="profile_email" type="email" required value="<?= htmlspecialchars($user['email']) ?>"></label>
    <label>Mot de passe actuel<input name="current_password" type="password" required autocomplete="current-password"></label>
    <button class="button-modern account-submit" type="submit"><span>Enregistrer l’e-mail</span><span>→</span></button>
  </form>

  <div class="profile-edit-row">
    <button type="button" class="button-modern light-button profile-edit-button" data-profile-edit="password-edit">Modifier</button>
    <label>Mot de passe<input id="password-edit" type="password" value="••••••••" readonly></label>
  </div>
  <form class="account-form profile-edit-form" data-profile-form="password-edit" method="post" hidden>
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>"><input type="hidden" name="mode" value="profile_password">
    <label>Mot de passe actuel<input name="current_password" type="password" required autocomplete="current-password"></label>
    <label>Nouveau mot de passe<input name="new_password" type="password" minlength="8" required autocomplete="new-password"></label>
    <label>Confirmer le nouveau mot de passe<input name="confirm_password" type="password" minlength="8" required autocomplete="new-password"></label>
    <button class="button-modern account-submit" type="submit"><span>Enregistrer le mot de passe</span><span>→</span></button>
  </form>
</div>
<?php else: ?><h1 id="account-title">Connexion</h1><p class="account-intro" id="account-intro">Retrouvez vos commandes et poursuivez votre entraînement.</p><div class="account-tabs"><button type="button" class="active" data-mode="login">Connexion</button><button type="button" data-mode="register">Créer un compte</button></div><form class="account-form" method="post" id="account-form"><input type="hidden" name="csrf" value="<?= csrfToken() ?>"><input type="hidden" name="mode" id="mode" value="login"><label id="name-field" hidden>Nom complet<input name="name" autocomplete="name" placeholder="Alex Morgan"></label><label>Adresse e-mail<input name="email" type="email" required autocomplete="email" placeholder="alex@example.com"></label><label>Mot de passe<input name="password" type="password" required minlength="8" autocomplete="current-password" placeholder="Au moins 8 caractères"></label><p class="account-error"><?= htmlspecialchars($error) ?></p><button class="button-modern account-submit" type="submit"><span id="submit-label">Se connecter</span><span>→</span></button></form><?php endif; ?></div></section></main></div><?php include __DIR__.'/includes/footer.php'; ?><script src="php-app.js"></script><script>document.querySelectorAll('[data-mode]').forEach(b=>b.onclick=()=>{document.querySelectorAll('[data-mode]').forEach(x=>x.classList.toggle('active',x===b));document.getElementById('mode').value=b.dataset.mode;document.getElementById('name-field').hidden=b.dataset.mode!== 'register';document.getElementById('account-title').textContent=b.dataset.mode==='register'?'Créer un compte':'Connexion';document.getElementById('submit-label').textContent=b.dataset.mode==='register'?'Créer mon compte':'Se connecter';});document.querySelectorAll('[data-profile-edit]').forEach(button=>{button.onclick=()=>{const target=button.dataset.profileEdit;document.querySelectorAll('[data-profile-form]').forEach(form=>{form.hidden=form.dataset.profileForm!==target});}});</script></body></html>
