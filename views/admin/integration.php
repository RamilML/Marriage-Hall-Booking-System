<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('admin.integration_title')) ?></h1>
        <p class="subtitle"><?= $e($t('common.mode_label')) ?>: <strong><?= $e($mode) ?></strong></p>
    </div>
</div>

<div class="card mb-3">
    <h2 class="card-title"><?= $e($t('admin.integration_status')) ?></h2>
    <p>
        Наши таблицы в общей БД (<code>users</code>, <code>reviews</code>, <code>notifications</code>, <code>admin_logs</code>) работают напрямую через PDO.
        Данные смежных модулей (<code>venues</code>, <code>venue_owners</code>, <code>bookings</code>) изолированы за интерфейсами <code>VenueGatewayInterface</code> и <code>BookingGatewayInterface</code>.
        При переключении <code>INTEGRATION_MODE=database</code> в <code>.env</code> система автоматически работает с общей MySQL БД без изменения контроллеров и сервисов.
    </p>
</div>

<?php if ($mode === 'stub'): ?>
    <section class="card">
        <h2 class="card-title"><?= $e($t('admin.integration_sim_title')) ?></h2>
        <p class="text-muted mb-3">
            Позволяет проверить сквозную работу <code>ModuleBridge::onBookingStatusChanged()</code>: изменение статуса заявки и автоматическую доставку уведомления клиенту.
        </p>

        <form method="post" action="<?= $e($url('/admin/integration.php')) ?>">
            <?= $csrfField ?>
            <div class="grid grid-3">
                <div class="form-group">
                    <label class="form-label" for="sim_booking">Бронирование</label>
                    <select class="form-control" id="sim_booking" name="booking_id" required>
                        <?php foreach ($bookings as $b): ?>
                            <option value="<?= (int) $b['id'] ?>">
                                #<?= (int) $b['id'] ?> — <?= $e($localized($b, 'venue_name')) ?> (<?= $e($b['status'] ?? '') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="sim_status">Новый статус</label>
                    <select class="form-control" id="sim_status" name="status" required>
                        <option value="confirmed">confirmed (<?= $e($t('status.confirmed')) ?>)</option>
                        <option value="completed">completed (<?= $e($t('status.completed')) ?>)</option>
                        <option value="pending">pending (<?= $e($t('status.pending')) ?>)</option>
                        <option value="rejected">rejected (<?= $e($t('status.rejected')) ?>)</option>
                        <option value="cancelled">cancelled (<?= $e($t('status.cancelled')) ?>)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="sim_reason">Комментарий</label>
                    <input class="form-control" type="text" id="sim_reason" name="reason" placeholder="Подтверждено менеджером зала">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><?= $e($t('admin.integration_sim_btn')) ?></button>
        </form>
    </section>
<?php endif; ?>
