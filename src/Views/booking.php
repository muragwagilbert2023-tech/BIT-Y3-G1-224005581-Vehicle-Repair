<?php if (!empty($success)): ?>
    <section class="booking-success panel">
        <span class="success-mark" aria-hidden="true">✓</span>
        <p class="eyebrow">Booking received</p>
        <h1>Your vehicle is in the queue.</h1>
        <p>Repair request <strong>#<?= e($jobId) ?></strong> has been sent to the workshop. A mechanic will review it and contact you using the details provided.</p>
        <a class="button button-primary" href="<?= e(url('login')) ?>">Workshop team sign in</a>
    </section>
<?php else: ?>
    <section class="booking-heading">
        <p class="eyebrow">Customer booking</p>
        <h1>Tell us what your vehicle needs.</h1>
        <p class="muted">Send a repair request without creating an account. The workshop will confirm the booking with you.</p>
    </section>
    <section class="panel booking-panel">
        <?php if (isset($errors['form'])): ?><div class="notice notice-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('booking')) ?>" class="stack-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <h2>Your contact details</h2>
            <div class="booking-fields">
                <div class="form-field<?= isset($errors['full_name']) ? ' has-error' : '' ?>">
                    <label for="full_name">Full name <span class="required-mark">*</span></label>
                    <input id="full_name" name="full_name" type="text" maxlength="120" autocomplete="name" value="<?= e($input['full_name'] ?? '') ?>" required>
                    <?php if (isset($errors['full_name'])): ?><small class="field-error" role="alert"><?= e($errors['full_name']) ?></small><?php endif; ?>
                </div>
                <div class="form-field<?= isset($errors['phone']) ? ' has-error' : '' ?>">
                    <label for="phone">Phone <span class="required-mark">*</span></label>
                    <input id="phone" name="phone" type="tel" maxlength="30" autocomplete="tel" value="<?= e($input['phone'] ?? '') ?>" required>
                    <?php if (isset($errors['phone'])): ?><small class="field-error" role="alert"><?= e($errors['phone']) ?></small><?php endif; ?>
                </div>
                <div class="form-field<?= isset($errors['email']) ? ' has-error' : '' ?>">
                    <label for="email">Email <span class="required-mark">*</span></label>
                    <input id="email" name="email" type="email" maxlength="190" autocomplete="email" value="<?= e($input['email'] ?? '') ?>" required>
                    <?php if (isset($errors['email'])): ?><small class="field-error" role="alert"><?= e($errors['email']) ?></small><?php endif; ?>
                </div>
            </div>
            <h2>Your vehicle</h2>
            <div class="booking-fields">
                <div class="form-field<?= isset($errors['plate_no']) ? ' has-error' : '' ?>">
                    <label for="plate_no">Plate number <span class="required-mark">*</span></label>
                    <input id="plate_no" name="plate_no" type="text" maxlength="15" pattern="[A-Za-z0-9][A-Za-z0-9 \x2d]{1,14}" value="<?= e($input['plate_no'] ?? '') ?>" required>
                    <?php if (isset($errors['plate_no'])): ?><small class="field-error" role="alert"><?= e($errors['plate_no']) ?></small><?php endif; ?>
                </div>
                <div class="form-field<?= isset($errors['model']) ? ' has-error' : '' ?>">
                    <label for="model">Make and model <span class="required-mark">*</span></label>
                    <input id="model" name="model" type="text" maxlength="120" value="<?= e($input['model'] ?? '') ?>" required>
                    <?php if (isset($errors['model'])): ?><small class="field-error" role="alert"><?= e($errors['model']) ?></small><?php endif; ?>
                </div>
                <div class="form-field<?= isset($errors['year']) ? ' has-error' : '' ?>">
                    <label for="year">Year <span class="required-mark">*</span></label>
                    <input id="year" name="year" type="number" min="1886" max="<?= e((int) date('Y') + 1) ?>" step="1" value="<?= e($input['year'] ?? '') ?>" required>
                    <?php if (isset($errors['year'])): ?><small class="field-error" role="alert"><?= e($errors['year']) ?></small><?php endif; ?>
                </div>
            </div>
            <div class="form-field<?= isset($errors['description']) ? ' has-error' : '' ?>">
                <label for="description">What needs repair? <span class="required-mark">*</span></label>
                <textarea id="description" name="description" rows="5" maxlength="5000" required><?= e($input['description'] ?? '') ?></textarea>
                <?php if (isset($errors['description'])): ?><small class="field-error" role="alert"><?= e($errors['description']) ?></small><?php endif; ?>
            </div>
            <div class="form-actions">
                <button class="button button-primary" type="submit">Send repair request</button>
                <a class="button button-quiet" href="<?= e(url('login')) ?>">Cancel</a>
            </div>
        </form>
    </section>
<?php endif; ?>
