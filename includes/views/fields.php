<?php // Dùng chung cách hiển thị từng ô cho các form Bootstrap.
foreach ($module['fields'] as $name => $field):
    $value = $state['values'][$name] ?? '';
    $invalid = isset($state['errors'][$name]);
?>
    <div class="<?= $field['type'] === 'textarea' ? 'col-12' : 'col-md-6' ?>">
        <label for="<?= e($name) ?>" class="form-label">
            <?= e($field['label']) ?> <?= !empty($field['required']) ? '<span class="text-danger">*</span>' : '' ?>
        </label>
        <?php if ($field['type'] === 'select'): ?>
            <select id="<?= e($name) ?>" name="<?= e($name) ?>" class="form-select <?= $invalid ? 'is-invalid' : '' ?>" <?= !empty($field['required']) ? 'required' : '' ?>>
                <option value="">-- Chọn <?= e($field['label']) ?> --</option>
                <?php if (isset($field['source'])): foreach ($state['options'][$name] as $option): ?>
                    <option value="<?= e($option['id']) ?>" <?= (string) $option['id'] === (string) $value ? 'selected' : '' ?> <?= isset($option['gia']) ? 'data-price="' . e($option['gia']) . '"' : '' ?>>
                        <?= e($option['label']) ?><?= isset($option['gia']) ? ' · ' . e(money($option['gia'])) : '' ?>
                    </option>
                <?php endforeach; else: foreach ($field['options'] as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= (string) $key === (string) $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; endif; ?>
            </select>
        <?php elseif ($field['type'] === 'textarea'): ?>
            <textarea id="<?= e($name) ?>" name="<?= e($name) ?>" class="form-control <?= $invalid ? 'is-invalid' : '' ?>" rows="3" maxlength="<?= e($field['max'] ?? 2000) ?>"><?= e($value) ?></textarea>
        <?php else: ?>
            <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($field['type']) ?>" value="<?= e($value) ?>" class="form-control <?= $invalid ? 'is-invalid' : '' ?>"
                <?= !empty($field['required']) ? 'required' : '' ?>
                <?= isset($field['max']) ? 'maxlength="' . e($field['max']) . '"' : '' ?>
                <?= isset($field['min']) ? 'min="' . e($field['min']) . '"' : '' ?>
                <?= isset($field['maxNumber']) ? 'max="' . e($field['maxNumber']) . '"' : '' ?>
                <?= isset($field['step']) ? 'step="' . e($field['step']) . '"' : '' ?>
                <?= !empty($field['past']) ? 'max="' . date('Y-m-d') . '"' : '' ?>>
        <?php endif; ?>
        <div id="<?= e($name) ?>-error" class="invalid-feedback"><?= e($state['errors'][$name] ?? 'Vui lòng nhập/chọn giá trị hợp lệ.') ?></div>
    </div>
<?php endforeach; ?>
