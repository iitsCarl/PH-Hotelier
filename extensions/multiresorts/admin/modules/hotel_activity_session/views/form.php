<?php

use DevCarl\Common\Utils\DateUtils;
use DevCarl\Common\Utils\HtmlUtils;

$defaultLang = MULTILINGUAL ? (int) PMS_DEFAULT_LANG : 0;
$moduleFields = $fields[MODULE]['fields'] ?? [];

$renderField = static function (string $name, int $langId = 0) use ($model, $moduleFields, $defaultLang): void {
    $field = $moduleFields[$name] ?? null;
    if ($field === null) {
        return;
    }
    $targetLang = $field->multilingual ? $langId : $defaultLang;
    $notice = $field->getNotice(0, $targetLang);
    $model->displayField($field, MODULE, 0, $targetLang);
    if ($notice !== '') {
        echo '<p class="text-danger small w-100 mb-0 mt-1" data-field-error>' . HtmlUtils::escape($notice) . '</p>';
    }
};

$fieldLabel = static function (string $name, bool $isDefaultLang = true) use ($moduleFields): string {
    $field = $moduleFields[$name] ?? null;
    if ($field === null) {
        return '';
    }
    $req = ($isDefaultLang && $field->required) ? ' <span class="text-danger">*</span>' : '';
    return $field->label . $req;
};

$fieldComment = static function (string $name) use ($moduleFields): string {
    $field = $moduleFields[$name] ?? null;
    if ($field === null || $field->comment === '') {
        return '';
    }
    return '<div class="mr-svc-help"><i class="fa-light fa-fw fa-circle-info" aria-hidden="true"></i> <span>' . $field->comment . '</span></div>';
};

$fieldErrorClass = static function (string $name, int $langId = 0) use ($model, $moduleFields, $defaultLang): string {
    $field = $moduleFields[$name] ?? null;
    if ($field === null) {
        return '';
    }
    $targetLang = $field->multilingual ? $langId : $defaultLang;
    return $model->getClassAttr($field->type, $field->validation, $field->getNotice(0, $targetLang), $targetLang);
};
?>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5 mr-svc-form">
            <?php if (!$adminContext->noAccess): ?>
                <form id="form" class="form-horizontal" role="form" action="module=<?php echo MODULE; ?>&view=form" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo HtmlUtils::escape($csrf_token); ?>">

                    <?php
                    $contentHeaderTitle = TITLE_ELEMENT;
                    $contentHeaderIcon = ICON;

                    ob_start();
                    if (is_array($lastActivity ?? null)) {
                        $activityTime = (int) ($lastActivity['created_at'] ?? 0); ?>
                        <div class="small text-muted mt-1">
                            <i class="fa-light fa-fw fa-clock"></i>
                            <span class="js-last-activity"
                                  data-owner="<?php echo HtmlUtils::escape((string) ($lastActivity['owner'] ?? '')); ?>"
                                  data-timestamp="<?php echo $activityTime; ?>"
                                  data-template="<?php echo HtmlUtils::escape($adminContext->texts['LAST_MODIFIED_BY'] ?? 'Modified by %s %s'); ?>"
                                  title="<?php echo HtmlUtils::escape(DateUtils::strftime(PMS_DATE_FORMAT . ' ' . PMS_TIME_FORMAT, $activityTime)); ?>"></span>
                        </div>
                    <?php }
                    $contentHeaderSubtitle = (string) ob_get_clean();

                    ob_start();
                    if ($adminContext->addAllowed && $db_access) { ?>
                        <a href="module=<?php echo MODULE; ?>&view=form&id=0" data-confirm="<?php echo HtmlUtils::escape($adminContext->texts['LOOSE_DATAS']); ?>" class="btn btn-primary js-confirm">
                            <i class="fa-light fa-fw fa-plus-circle"></i> <span class="d-none d-sm-inline-block"><?php echo $adminContext->texts['NEW']; ?></span>
                        </a>
                    <?php }
                    if (file_exists($directory . '/views/partials/custom_nav_form.php')) {
                        include $directory . '/views/partials/custom_nav_form.php';
                    }
                    $hasList = $adminContext->listAllowed;
                    if ($hasList) { ?>
                        <a href="module=<?php echo MODULE; ?>&view=list" class="btn btn-secondary">
                            <i class="fa-light fa-fw fa-reply"></i> <span class="d-none d-sm-inline-block"><?php echo $adminContext->texts['BACK_TO_LIST']; ?></span>
                        </a>
                    <?php }
                    if ($db_access && !$editLocked) {
                        if ($id > 0) {
                            if ($adminContext->editAllowed) { ?>
                                <button type="submit" name="edit" class="btn <?php echo $hasList ? 'btn-secondary d-none d-sm-inline-block' : 'btn-success'; ?>">
                                    <i class="fa-light fa-fw fa-floppy-disk"></i> <?php echo $adminContext->texts['SAVE']; ?>
                                </button>
                                <?php if ($hasList) { ?>
                                    <button type="submit" name="edit_back" class="btn btn-success">
                                        <i class="fa-light fa-fw fa-floppy-disk"></i> <span class="d-none d-sm-inline-block"><?php echo $adminContext->texts['SAVE_EXIT']; ?></span>
                                    </button>
                                <?php }
                            }
                            if ($adminContext->addAllowed) { ?>
                                <button type="submit" name="add" class="btn btn-secondary">
                                    <i class="fa-light fa-fw fa-copy"></i> <span class="d-none d-sm-inline-block"><?php echo $adminContext->texts['REPLICATE']; ?></span>
                                </button>
                            <?php }
                        } elseif ($adminContext->addAllowed) { ?>
                            <button type="submit" name="add" class="btn <?php echo $hasList ? 'btn-secondary d-none d-sm-inline-block' : 'btn-success'; ?>">
                                <i class="fa-light fa-fw fa-floppy-disk"></i> <?php echo $adminContext->texts['SAVE']; ?>
                            </button>
                            <?php if ($hasList) { ?>
                                <button type="submit" name="add_back" class="btn btn-success">
                                    <i class="fa-light fa-fw fa-floppy-disk"></i> <span class="d-none d-sm-inline-block"><?php echo $adminContext->texts['SAVE_EXIT']; ?></span>
                                </button>
                            <?php }
                        }
                    }
                    $contentHeaderActions = (string) ob_get_clean();

                    require SYSBASE . PMS_ADMIN_FOLDER . '/views/partials/content_header.php';
                    ?>

                    <?php if ($editLocked): ?>
                        <div class="alert alert-warning show" role="alert">
                            <i class="fa-light fa-fw fa-user-lock"></i>
                            <?php echo HtmlUtils::escape(sprintf(
                                $adminContext->texts['EDIT_LOCKED'] ?? 'This item is currently being edited by %s. The form is read-only.',
                                $editLock['owner'] !== '' ? $editLock['owner'] : 'another user'
                            )); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($autosave['enabled']) && is_array($autosave['draft'] ?? null)): ?>
                        <div id="autosave-recovery" class="alert alert-info show" role="alert">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span><i class="fa-light fa-fw fa-clock-rotate-left"></i> <span id="autosave-recovery-message"></span></span>
                                <span class="text-nowrap">
                                    <button type="button" id="autosave-restore" class="btn btn-sm btn-primary"><?php echo HtmlUtils::escape($adminContext->texts['AUTOSAVE_RESTORE'] ?? 'Restore'); ?></button>
                                    <button type="button" id="autosave-discard" class="btn btn-sm btn-outline-secondary"><?php echo HtmlUtils::escape($adminContext->texts['AUTOSAVE_DISCARD'] ?? 'Discard'); ?></button>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="alert-container">
                        <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                        <div class="alert alert-warning alert-dismissible fade show" role="alert"></div>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
                    </div>
                    <?php if (!empty($autosave['enabled'])): ?>
                        <div id="autosave-status" class="small text-muted text-end mb-2" aria-live="polite"></div>
                    <?php endif; ?>

                    <?php if ($db_access): ?>
                        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">

                        <div class="row g-3 align-items-start">
                            <div class="col-xl-8">
                                <!-- Schedule & Times -->
                                <div class="card admin-panel-card mr-svc-card mb-3">
                                    <div class="mr-svc-card__head">
                                        <i class="fa-light fa-fw fa-clock" aria-hidden="true"></i>
                                        <span>Session Schedule</span>
                                    </div>
                                    <div class="card-body mr-svc-card__body">
                                        <div class="mb-3 mr-svc-control <?php echo $fieldErrorClass('id_activity'); ?>">
                                            <label class="mr-svc-label"><?php echo $fieldLabel('id_activity'); ?></label>
                                            <?php $renderField('id_activity'); ?>
                                        </div>

                                        <div class="row g-3 mb-3">
                                            <div class="col-md-4 mr-svc-control mr-svc-date-input <?php echo $fieldErrorClass('start_date'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('start_date'); ?></label>
                                                <?php $renderField('start_date'); ?>
                                            </div>
                                            <div class="col-md-4 mr-svc-control mr-svc-date-input <?php echo $fieldErrorClass('end_date'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('end_date'); ?></label>
                                                <?php $renderField('end_date'); ?>
                                            </div>
                                            <div class="col-md-4 mr-svc-control <?php echo $fieldErrorClass('times'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('times'); ?></label>
                                                <?php $renderField('times'); ?>
                                                <?php echo $fieldComment('times'); ?>
                                            </div>
                                        </div>

                                        <div class="<?php echo $fieldErrorClass('days'); ?>">
                                            <label class="mr-svc-label"><?php echo $fieldLabel('days'); ?></label>
                                            <div class="mr-svc-radios">
                                                <?php $renderField('days'); ?>
                                            </div>
                                            <?php echo $fieldComment('days'); ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Optional Overrides -->
                                <div class="card admin-panel-card mr-svc-card mb-3">
                                    <div class="mr-svc-card__head">
                                        <i class="fa-light fa-fw fa-sliders" aria-hidden="true"></i>
                                        <span>Price &amp; Capacity Overrides</span>
                                    </div>
                                    <div class="card-body mr-svc-card__body">
                                        <div class="row g-3">
                                            <div class="col-md-4 mr-svc-control <?php echo $fieldErrorClass('price'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('price'); ?></label>
                                                <?php $renderField('price'); ?>
                                                <?php echo $fieldComment('price'); ?>
                                            </div>
                                            <div class="col-md-4 mr-svc-control <?php echo $fieldErrorClass('price_child'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('price_child'); ?></label>
                                                <?php $renderField('price_child'); ?>
                                                <?php echo $fieldComment('price_child'); ?>
                                            </div>
                                            <div class="col-md-4 mr-svc-control <?php echo $fieldErrorClass('max_people'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('max_people'); ?></label>
                                                <?php $renderField('max_people'); ?>
                                                <?php echo $fieldComment('max_people'); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Sidebar -->
                            <div class="col-xl-4">
                                <div class="card admin-panel-card mr-svc-card mb-3">
                                    <div class="mr-svc-card__head">
                                        <i class="fa-light fa-fw fa-circle-check" aria-hidden="true"></i>
                                        <span>Status</span>
                                    </div>
                                    <div class="card-body mr-svc-card__body">
                                        <?php if (VALIDATION && $adminContext->publishAllowed): ?>
                                            <label class="mr-svc-label"><?php echo $adminContext->texts['RELEASE']; ?></label>
                                            <div class="mr-svc-release-grid">
                                                <label class="mr-svc-release-item">
                                                    <input name="checked" type="radio" class="form-check-input" value="1" <?php if ($model->checked == 1) echo 'checked="checked"'; ?>>
                                                    <span><?php echo $adminContext->texts['PUBLISHED']; ?></span>
                                                </label>
                                                <label class="mr-svc-release-item">
                                                    <input name="checked" type="radio" class="form-check-input" value="2" <?php if ($model->checked == 2) echo 'checked="checked"'; ?>>
                                                    <span><?php echo $adminContext->texts['NOT_PUBLISHED']; ?></span>
                                                </label>
                                                <label class="mr-svc-release-item">
                                                    <input name="checked" type="radio" class="form-check-input" value="0" <?php if ($model->checked == 0) echo 'checked="checked"'; ?>>
                                                    <span><?php echo $adminContext->texts['AWAITING']; ?></span>
                                                </label>
                                                <label class="mr-svc-release-item">
                                                    <input name="checked" type="radio" class="form-check-input" value="3" <?php if ($model->checked == 3) echo 'checked="checked"'; ?>>
                                                    <span><?php echo $adminContext->texts['ARCHIVED']; ?></span>
                                                </label>
                                            </div>
                                        <?php elseif (VALIDATION):
                                            $statusMap = [
                                                1 => [$adminContext->texts['PUBLISHED'] ?? 'Published', 'bg-success text-white'],
                                                2 => [$adminContext->texts['NOT_PUBLISHED'] ?? 'Not published', 'bg-secondary text-white'],
                                                3 => [$adminContext->texts['ARCHIVED'] ?? 'Archived', 'bg-dark text-white'],
                                            ];
                                            [$stLabel, $stClass] = $statusMap[(int) $model->checked] ?? [$adminContext->texts['AWAITING'] ?? 'Awaiting', 'bg-warning text-dark'];
                                        ?>
                                            <label class="mr-svc-label"><?php echo $adminContext->texts['RELEASE']; ?></label>
                                            <div class="d-flex align-items-center gap-2 mb-1">
                                                <span class="badge rounded-pill <?php echo $stClass; ?>"><?php echo HtmlUtils::escape($stLabel); ?></span>
                                            </div>
                                            <p class="small text-muted mb-0">Read-only — only managers or administrators can change publishing status.</p>
                                        <?php endif; ?>

                                        <?php if ($is_users_field):
                                            $userLabel = static function (array $user) use ($adminContext): string {
                                                $name = trim((string) ($user['firstname'] ?? '') . ' ' . (string) ($user['lastname'] ?? ''));
                                                $label = $name !== '' ? $name . ' (' . $user['login'] . ')' : (string) $user['login'];
                                                return empty($user['admin_access']) ? $label . ' – ' . ($adminContext->texts['ITEM_OWNERS_NO_ACCESS'] ?? 'no access to the administration') : $label;
                                            }; ?>
                                            <div class="mt-3 pt-3 border-top">
                                                <label class="mr-svc-label" for="users"><?php echo HtmlUtils::escape($adminContext->texts['ITEM_OWNERS'] ?? 'Owners'); ?></label>
                                                <select name="users[]" multiple="multiple" id="users" size="3" class="form-select">
                                                    <?php foreach ($usersIn as $user): ?>
                                                        <option value="<?php echo (int) $user['id']; ?>" selected="selected"><?php echo HtmlUtils::escape($userLabel($user)); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="d-flex flex-wrap gap-2 my-2">
                                                    <a href="#" class="btn btn-sm btn-outline-secondary add_option" rel="users"><i class="fa-light fa-fw fa-arrow-up"></i> <?php echo HtmlUtils::escape($adminContext->texts['ITEM_OWNERS_ADD'] ?? 'Add'); ?></a>
                                                    <a href="#" class="btn btn-sm btn-outline-secondary remove_option" rel="users"><i class="fa-light fa-fw fa-arrow-down"></i> <?php echo HtmlUtils::escape($adminContext->texts['ITEM_OWNERS_REMOVE'] ?? 'Remove'); ?></a>
                                                </div>
                                                <label class="small text-muted mb-1" for="users_tmp"><?php echo HtmlUtils::escape($adminContext->texts['ITEM_OWNERS_OTHERS'] ?? 'Other accounts'); ?></label>
                                                <select name="users_tmp[]" multiple="multiple" id="users_tmp" size="4" class="form-select">
                                                    <?php foreach ($usersNotIn as $user): ?>
                                                        <option value="<?php echo (int) $user['id']; ?>"><?php echo HtmlUtils::escape($userLabel($user)); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </main>
    </div>
</div>
