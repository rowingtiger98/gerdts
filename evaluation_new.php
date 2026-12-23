<?php
/**
 * evaluation_new.php - starts an evaluation session: name the property, pick its
 * type and (optionally) its address. Creates a draft and opens it. The full input
 * form from the spreadsheet comes later.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$f = ['name' => '', 'type' => '', 'street' => '', 'city' => '', 'state' => '', 'zip' => ''];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($f as $key => $_) {
        $f[$key] = post_str($key);
    }

    if ($f['name'] === '') {
        $error = 'Give the property a name, such as its street address or a nickname.';
    } elseif (mb_strlen($f['name']) > PROPERTY_NAME_MAX) {
        $error = 'The name can be at most ' . PROPERTY_NAME_MAX . ' characters.';
    } elseif (property_type_info($f['type']) === null) {
        $error = 'Choose the property type.';
    } elseif (mb_strlen($f['street']) > PROPERTY_ADDRESS_MAX || mb_strlen($f['city']) > 96 || mb_strlen($f['state']) > 32 || mb_strlen($f['zip']) > 16) {
        $error = 'Part of the address is too long.';
    } else {
        db_run('INSERT INTO GD_Evaluations (GD_User_ID, GD_Property_Name, GD_Property_Type, GD_Street, GD_City, GD_State, GD_Zip)
                VALUES (?, ?, ?, ?, ?, ?, ?)',
               [$user['GD_User_ID'], $f['name'], $f['type'],
                $f['street'] ?: null, $f['city'] ?: null, $f['state'] ?: null, $f['zip'] ?: null]);
        $id = (int)db()->lastInsertId();
        flash('Evaluation started for ' . $f['name'] . '.');
        redirect('evaluation.php?id=' . $id);
    }
}

page_start('New Evaluation', ['nav' => 'dashboard']);
?>
<div class="wrap wrap-narrow">
    <a class="back-link" href="dashboard.php">&larr; Your properties</a>
    <div class="page-head">
        <div>
            <span class="eyebrow">New evaluation</span>
            <h1>What property are you looking at?</h1>
            <p>Start with the basics. You'll enter the numbers on the next step.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if ($error !== '') { ?><div class="form-error" role="alert"><?= e($error) ?></div><?php } ?>
            <form method="post" action="evaluation_new.php">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="field full">
                        <label for="name">Property name</label>
                        <input type="text" id="name" name="name" value="<?= e($f['name']) ?>" maxlength="<?= PROPERTY_NAME_MAX ?>" required autofocus>
                        <p class="hint">Whatever helps you recognize it, such as "Elm St fourplex".</p>
                    </div>
                    <div class="field full">
                        <label for="type">Property type</label>
                        <select id="type" name="type" required>
                            <option value="">Choose a type…</option>
                            <?php foreach (PROPERTY_TYPES as $class => $types) { ?>
                            <optgroup label="<?= e($class) ?>">
                                <?php foreach ($types as $key => $label) { ?>
                                <option value="<?= e($key) ?>"<?= $f['type'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php } ?>
                            </optgroup>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="field full">
                        <label for="street">Street address <span class="muted">(optional)</span></label>
                        <input type="text" id="street" name="street" value="<?= e($f['street']) ?>" maxlength="<?= PROPERTY_ADDRESS_MAX ?>" autocomplete="off">
                    </div>
                    <div class="field">
                        <label for="city">City</label>
                        <input type="text" id="city" name="city" value="<?= e($f['city']) ?>" maxlength="96" autocomplete="off">
                    </div>
                    <div class="form-grid" style="gap:20px">
                        <div class="field">
                            <label for="state">State</label>
                            <input type="text" id="state" name="state" value="<?= e($f['state']) ?>" maxlength="32" autocomplete="off">
                        </div>
                        <div class="field">
                            <label for="zip">ZIP</label>
                            <input type="text" id="zip" name="zip" value="<?= e($f['zip']) ?>" maxlength="16" inputmode="numeric" autocomplete="off">
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-lg">Start evaluation</button>
                    <a href="dashboard.php" class="btn btn-quiet">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php page_end();
