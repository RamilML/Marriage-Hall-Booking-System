<div class="grid grid-2">
    <div class="card">
        <h1 class="page-title"><?= $e($t('auth.login_title')) ?></h1>
        <p class="subtitle mb-3"><?= $e($t('auth.login_subtitle')) ?></p>

        <form method="post" action="<?= $e($url('/auth/login.php')) ?>">
            <?= $csrfField ?>
            <input type="hidden" name="redirect" value="<?= $e($redirect ?? '/client/profile.php') ?>">

            <div class="hp-field" aria-hidden="true">
                <label for="login_website">Website</label>
                <input type="text" id="login_website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="form-group">
                <label class="form-label" for="login_email"><?= $e($t('auth.email')) ?></label>
                <input class="form-control" type="email" id="login_email" name="email" value="<?= $e($oldVal('email')) ?>" required autocomplete="email">
                <?php if ($err = $fieldError('email')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="login_password"><?= $e($t('auth.password')) ?></label>
                <input class="form-control" type="password" id="login_password" name="password" required autocomplete="current-password">
                <?php if ($err = $fieldError('password')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <div class="row-actions">
                <button type="submit" class="btn btn-primary"><?= $e($t('auth.login_btn')) ?></button>
                <a class="btn btn-secondary" href="<?= $e($url('/auth/register.php')) ?>"><?= $e($t('auth.create_account')) ?></a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2 class="card-title"><?= $e($t('auth.demo_title')) ?></h2>
        <p class="subtitle mb-3"><?= $e($t('auth.demo_subtitle')) ?></p>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th><?= $e($t('admin.users_col_role')) ?></th>
                    <th><?= $e($t('auth.email')) ?></th>
                    <th><?= $e($t('auth.password')) ?></th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td><?= $e($t('role.admin')) ?></td>
                    <td><code>admin@toizal.kg</code></td>
                    <td><code>Admin1234!</code></td>
                </tr>
                <tr>
                    <td><?= $e($t('role.client')) ?> 1</td>
                    <td><code>client1@toizal.kg</code></td>
                    <td><code>Client1234!</code></td>
                </tr>
                <tr>
                    <td><?= $e($t('role.client')) ?> 2</td>
                    <td><code>client2@toizal.kg</code></td>
                    <td><code>Client1234!</code></td>
                </tr>
                <tr>
                    <td><?= $e($t('role.restaurant_owner')) ?></td>
                    <td><code>owner1@toizal.kg</code></td>
                    <td><code>Owner1234!</code></td>
                </tr>
                <tr>
                    <td><?= $e($t('status.blocked')) ?></td>
                    <td><code>blocked@toizal.kg</code></td>
                    <td><code>Blocked1234!</code></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
