<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$e = fn($v) => H::e($v);
?>
<main class="container page-block">
  <div class="page-head">
    <h1 class="page-title"><?= $e(t('nav.preferences')) ?></h1>
  </div>

  <form method="post" action="/preferences" class="form">
    <input type="hidden" name="csrf" value="<?= $e(Auth::csrfToken()) ?>">

    <div class="field">
      <label for="language"><?= $e(t('pref.language')) ?></label>
      <select id="language" name="language">
        <option value="fr" <?= $prefs['language'] === 'fr' ? 'selected' : '' ?>>Français</option>
        <option value="en" <?= $prefs['language'] === 'en' ? 'selected' : '' ?>>English</option>
      </select>
    </div>

    <div class="field">
      <label class="check">
        <input type="checkbox" name="notifications" value="1"
          <?= $prefs['notifications'] ? 'checked' : '' ?>>
        <?= $e(t('pref.notifications')) ?>
      </label>
    </div>

    <div class="form__actions">
      <button type="submit" class="btn"><?= $e(t('pref.save')) ?></button>
    </div>
  </form>
</main>