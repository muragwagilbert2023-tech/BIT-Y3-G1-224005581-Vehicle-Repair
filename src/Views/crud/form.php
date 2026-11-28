<section class="page-heading">
    <div>
        <p class="eyebrow"><?= e($definition['title']) ?></p>
        <h1><?= e($pageTitle) ?></h1>
        <p class="muted">Fields marked with <span class="required-mark">*</span> are required.</p>
    </div>
    <a class="button button-quiet" href="<?= e(url($entity)) ?>">← Back to <?= e($definition['title']) ?></a>
</section>
<section class="panel form-panel">
    <?php if (isset($errors['form'])): ?><div class="notice notice-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url($entity, 'save')) ?>" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php if ($id !== null): ?><input type="hidden" name="id" value="<?= e($id) ?>"><?php endif; ?>
        <?php foreach ($definition['fields'] as $field => $spec): ?>
            <?php
            $value = $input[$field] ?? '';
            $fieldOptions = [];
            if (isset($spec['options'])) {
                $fieldOptions = $spec['options'];
            } elseif (isset($spec['options_key'])) {
                foreach ($options[$spec['options_key']] ?? [] as $option) {
                    $fieldOptions[(string) $option['id']] = $option['label'];
                }
            }
            $selectAttributes = '';
            if ($field === 'customer_id' && $entity === 'jobs') {
                $selectAttributes = 'data-customer-select data-api-url="' . e(url('api/vehicles')) . '"';
            }
            if ($field === 'vehicle_id' && $entity === 'jobs') {
                $selectAttributes = 'data-vehicle-select';
            }
            ?>
            <div class="form-field<?= isset($errors[$field]) ? ' has-error' : '' ?>">
                <label for="<?= e($field) ?>"><?= e($spec['label']) ?><?php if ($spec['required']): ?> <span class="required-mark" aria-hidden="true">*</span><?php endif; ?></label>
                <?php if ($spec['type'] === 'textarea'): ?>
                    <textarea id="<?= e($field) ?>" name="<?= e($field) ?>" rows="5" maxlength="5000" <?= $spec['required'] ? 'required' : '' ?>><?= e($value) ?></textarea>
                <?php elseif ($spec['type'] === 'select'): ?>
                    <select id="<?= e($field) ?>" name="<?= e($field) ?>" <?= $spec['required'] ? 'required' : '' ?> <?= $selectAttributes ?>>
                        <option value="">Choose <?= e(strtolower($spec['label'])) ?></option>
                        <?php foreach ($fieldOptions as $optionValue => $optionLabel): ?>
                            <option value="<?= e($optionValue) ?>" <?= (string) $value === (string) $optionValue ? 'selected' : '' ?>><?= e($optionLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input id="<?= e($field) ?>" name="<?= e($field) ?>" type="<?= e($spec['type']) ?>" value="<?= $spec['type'] === 'password' ? '' : e($value) ?>"
                        <?= $spec['required'] && ($field !== 'password' || $id === null) ? 'required' : '' ?>
                        <?php if ($field === 'username'): ?>minlength="3" maxlength="40" pattern="[A-Za-z0-9._\x2d]+" autocomplete="username"<?php endif; ?>
                        <?php if ($field === 'email'): ?>maxlength="190" autocomplete="email"<?php endif; ?>
                        <?php if ($field === 'password'): ?>minlength="12" maxlength="72" autocomplete="new-password"<?php endif; ?>
                        <?php if ($field === 'full_name' || $field === 'model'): ?>maxlength="120"<?php endif; ?>
                        <?php if ($field === 'phone'): ?>maxlength="30" autocomplete="tel"<?php endif; ?>
                        <?php if ($field === 'plate_no'): ?>maxlength="15" pattern="[A-Za-z0-9][A-Za-z0-9 \x2d]{1,14}"<?php endif; ?>
                        <?php if ($field === 'year'): ?>min="1886" max="<?= e((int) date('Y') + 1) ?>" step="1"<?php endif; ?>
                        <?php if ($field === 'cost'): ?>min="0" max="99999999.99" step="0.01"<?php endif; ?>>
                <?php endif; ?>
                <?php if ($field === 'password' && $id !== null): ?><small class="field-help">Leave blank to keep the current password.</small><?php endif; ?>
                <?php if (isset($errors[$field])): ?><small class="field-error" role="alert"><?= e($errors[$field]) ?></small><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if ($entity === 'jobs'): ?>
            <?php
            $partRows = $input['parts'] ?? [];
            if (!is_array($partRows)) {
                $partRows = [];
            }
            if ($partRows === []) {
                $partRows = [['part_id' => '', 'quantity' => ''], ['part_id' => '', 'quantity' => '']];
            } else {
                $partRows[] = ['part_id' => '', 'quantity' => ''];
            }
            ?>
            <fieldset class="parts-editor">
                <legend>Parts used</legend>
                <p class="field-help">Record each part once and enter its quantity. Prices are saved as a snapshot.</p>
                <?php if (isset($errors['parts'])): ?><small class="field-error" role="alert"><?= e($errors['parts']) ?></small><?php endif; ?>
                <p class="field-error" data-parts-status aria-live="polite"></p>
                <?php if (($options['parts'] ?? []) === []): ?>
                    <p class="field-help">The parts catalog is empty. Add parts from the Parts page before recording usage.</p>
                <?php endif; ?>
                <div class="parts-rows" data-parts-rows data-next-index="<?= e(count($partRows)) ?>">
                    <?php foreach ($partRows as $index => $partRow): ?>
                        <?php if (!is_array($partRow)): $partRow = []; endif; ?>
                        <div class="part-row" data-part-row>
                            <label for="part-id-<?= e($index) ?>">Part
                                <select id="part-id-<?= e($index) ?>" name="parts[<?= e($index) ?>][part_id]">
                                    <option value="">Choose a part</option>
                                    <?php foreach ($options['parts'] ?? [] as $part): ?>
                                        <option value="<?= e($part['id']) ?>" <?= (string) ($partRow['part_id'] ?? '') === (string) $part['id'] ? 'selected' : '' ?>>
                                            <?= e($part['part_no'] . ' — ' . $part['part_name'] . ' (' . number_format((float) $part['unit_price'], 2) . ' each)') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label for="part-quantity-<?= e($index) ?>">Quantity
                                <input id="part-quantity-<?= e($index) ?>" name="parts[<?= e($index) ?>][quantity]" type="number" min="0.01" max="999999.99" step="0.01" value="<?= e($partRow['quantity'] ?? '') ?>">
                            </label>
                            <button class="button button-danger-quiet button-small" type="button" data-remove-part>Remove</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <template data-part-row-template>
                    <div class="part-row" data-part-row>
                        <label>Part
                            <select name="parts[__INDEX__][part_id]">
                                <option value="">Choose a part</option>
                                <?php foreach ($options['parts'] ?? [] as $part): ?>
                                    <option value="<?= e($part['id']) ?>"><?= e($part['part_no'] . ' — ' . $part['part_name'] . ' (' . number_format((float) $part['unit_price'], 2) . ' each)') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Quantity
                            <input name="parts[__INDEX__][quantity]" type="number" min="0.01" max="999999.99" step="0.01">
                        </label>
                        <button class="button button-danger-quiet button-small" type="button" data-remove-part>Remove</button>
                    </div>
                </template>
                <button class="button button-secondary button-small" type="button" data-add-part>＋ Add another part</button>
            </fieldset>
        <?php endif; ?>
        <p class="form-status" data-form-status aria-live="polite"></p>
        <div class="form-actions">
            <button class="button button-primary" type="submit">Save <?= e($definition['singular']) ?></button>
            <a class="button button-quiet" href="<?= e(url($entity)) ?>">Cancel</a>
        </div>
    </form>
</section>
