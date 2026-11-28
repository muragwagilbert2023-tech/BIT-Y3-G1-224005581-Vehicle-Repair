<section class="page-heading">
    <div>
        <p class="eyebrow">Workshop records</p>
        <h1><?= e($definition['title']) ?></h1>
        <p class="muted">
            <?= e(count($records)) ?>
            <?= $search === '' ? 'record' . (count($records) === 1 ? '' : 's') . ' in your workspace.' : 'matching record' . (count($records) === 1 ? '' : 's') . '.' ?>
        </p>
    </div>
    <a class="button button-primary" href="<?= e(url($entity, 'create')) ?>">＋ Add <?= e($definition['singular']) ?></a>
</section>
<section class="panel table-panel">
    <form class="table-search" method="get" action="index.php" role="search">
        <input type="hidden" name="route" value="<?= e($entity) ?>">
        <input type="hidden" name="action" value="index">
        <label class="sr-only" for="table-search">Search <?= e($definition['title']) ?></label>
        <input id="table-search" type="search" name="search" value="<?= e($search) ?>" maxlength="100" placeholder="Search <?= e(strtolower($definition['title'])) ?>…">
        <button class="button button-secondary" type="submit">Search</button>
        <?php if ($search !== ''): ?><a class="button button-quiet" href="<?= e(url($entity)) ?>">Clear</a><?php endif; ?>
    </form>
    <?php if ($records === []): ?>
        <div class="empty-state"><span class="empty-icon">◌</span>
            <?php if ($search !== ''): ?>
                <h2>No matching <?= e($definition['title']) ?></h2>
                <p>No records matched “<?= e($search) ?>”. Try a different search.</p>
                <a class="button button-secondary" href="<?= e(url($entity)) ?>">Clear search</a>
            <?php else: ?>
                <h2>No <?= e($definition['title']) ?> yet</h2>
                <p>Add your first <?= e($definition['singular']) ?> to get started.</p>
                <a class="button button-secondary" href="<?= e(url($entity, 'create')) ?>">Add <?= e($definition['singular']) ?></a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <thead><tr>
                    <?php foreach ($definition['columns'] as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?>
                    <th scope="col" class="actions-heading">Actions</th>
                </tr></thead>
                <tbody>
                <?php foreach ($records as $record): ?>
                    <?php
                    $recordLabel = $record['full_name'] ?? $record['part_name'] ?? $record['plate_no'] ?? $record['username'] ?? $record['description'] ?? 'record';
                    ?>
                    <tr>
                        <?php foreach ($definition['columns'] as $field => $label): ?>
                            <?php $value = $record[$field] ?? ''; ?>
                            <td>
                                <?php if ($field === 'status'): ?>
                                    <span class="status-badge status-<?= e($value) ?>"><?= e(str_replace('_', ' ', ucfirst($value))) ?></span>
                                <?php elseif ($field === 'cost' || $field === 'unit_price'): ?>
                                    <?= e(number_format((float) $value, 2)) ?>
                                <?php else: ?>
                                    <?= e($value) ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="row-actions">
                            <a class="button button-quiet button-small" href="<?= e(url($entity, 'edit', ['id' => $record[$definition['key']]])) ?>">Edit</a>
                            <form method="post" action="<?= e(url($entity, 'delete')) ?>" data-confirm="Delete <?= e($definition['singular']) ?> &quot;<?= e($recordLabel) ?>&quot;? This cannot be undone.">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= e($record[$definition['key']]) ?>">
                                <button class="button button-danger-quiet button-small" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
