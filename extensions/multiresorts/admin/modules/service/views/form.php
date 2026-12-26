<?php

use Pandao\Common\Utils\DateUtils;
use Pandao\Common\Utils\HtmlUtils;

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

$hotelField = $moduleFields['id_hotel'] ?? null;
$hotelIsHidden = $hotelField !== null && $hotelField->type === 'hidden';
?>

<style>
.mr-svc-form .mr-svc-card {
    border-radius: 1rem;
}
.mr-svc-form .mr-svc-card__head {
    display: flex;
    align-items: center;
    gap: .55rem;
    padding: .95rem 1.25rem;
    border-bottom: 1px solid rgba(15, 23, 42, .08);
    font-weight: 700;
    font-size: .98rem;
}
.mr-svc-form .mr-svc-card__head i {
    color: var(--theme-color-1, #7c3aed);
    font-size: 1rem;
}
.mr-svc-form .mr-svc-card__body {
    padding: 1.15rem 1.25rem;
}
.mr-svc-form .mr-svc-label {
    display: block;
    margin-bottom: .35rem;
    font-weight: 600;
    font-size: .88rem;
}
.mr-svc-form .mr-svc-help {
    display: flex;
    align-items: flex-start;
    gap: .3rem;
    margin-top: .35rem;
    color: var(--bs-secondary-color, #64748b);
    font-size: .78rem;
    line-height: 1.38;
}
.mr-svc-form .mr-svc-help i {
    margin-top: .15rem;
    opacity: .75;
}
.mr-svc-form .mr-svc-control > .form-control,
.mr-svc-form .mr-svc-control > .form-select,
.mr-svc-form .mr-svc-control > .input-group {
    width: 100%;
    max-width: 100%;
}
.mr-svc-form .mr-svc-control textarea.form-control {
    min-height: 92px;
    resize: vertical;
}
.mr-svc-form .mr-svc-radios {
    display: flex;
    flex-wrap: wrap;
    gap: .5rem;
    padding-top: .1rem;
}
.mr-svc-form .mr-svc-radios .form-check {
    display: inline-flex;
    align-items: center;
    margin: 0;
    padding: .45rem .85rem;
    border: 1px solid var(--bs-border-color, #dbe2ee);
    border-radius: .65rem;
    background: var(--bs-body-bg, #fff);
    cursor: pointer;
    transition: border-color .15s ease, background-color .15s ease;
}
.mr-svc-form .mr-svc-radios .form-check:has(input:checked) {
    border-color: var(--theme-color-1, #7c3aed);
    background: rgba(124, 58, 237, .08);
}
.mr-svc-form .mr-svc-radios .form-check-label {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    cursor: pointer;
    font-weight: 500;
    font-size: .88rem;
}
.mr-svc-form .mr-svc-radios .form-check-input {
    float: none;
    margin: 0;
}
.mr-svc-form .mr-svc-rooms-picker {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    align-items: center;
    gap: .75rem;
}
.mr-svc-form .mr-svc-rooms-picker > select.form-select {
    width: 100%;
    min-width: 0;
    height: 180px;
    padding: .45rem;
    border-radius: .7rem;
}
.mr-svc-form .mr-svc-rooms-picker > .text-center {
    display: flex;
    flex-direction: column;
    gap: .45rem;
}
.mr-svc-form .mr-svc-rooms-picker > .text-center .mb-2 {
    margin-bottom: 0 !important;
}
.mr-svc-form .mr-svc-release-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: .5rem;
}
.mr-svc-form .mr-svc-release-item {
    display: flex;
    align-items: center;
    gap: .45rem;
    margin: 0;
    padding: .5rem .7rem;
    border: 1px solid var(--bs-border-color, #dbe2ee);
    border-radius: .65rem;
    background: var(--bs-body-bg, #fff);
    cursor: pointer;
    font-size: .86rem;
    font-weight: 500;
    transition: border-color .15s ease, background-color .15s ease;
}
.mr-svc-form .mr-svc-release-item:has(input:checked) {
    border-color: var(--theme-color-1, #7c3aed);
    background: rgba(124, 58, 237, .09);
}
.mr-svc-form .mr-svc-release-item input {
    margin: 0;
}
.mr-svc-form .mr-svc-mandatory-box {
    padding: .75rem .9rem;
    border: 1px solid var(--bs-border-color, #dbe2ee);
    border-radius: .75rem;
    background: var(--bs-tertiary-bg, #f8fafc);
}
.mr-svc-form .mr-svc-mandatory-box .form-check {
    margin: 0;
}
.mr-svc-form .mr-svc-icon-field .mr-icon-picker {
    max-height: 22rem;
    margin-top: .65rem;
}
.mr-svc-form .mr-svc-icon-field .form-select {
    width: 100%;
}
.mr-svc-form .mr-svc-date-input .input-group,
.mr-svc-form .mr-svc-date-input > input {
    width: 100%;
}
.mr-svc-form .mr-svc-date-input > div {
    width: 100%;
}
html.dark .mr-svc-form .mr-svc-card__head {
    border-bottom-color: var(--gogo-border-soft, rgba(255, 255, 255, .1));
}
html.dark .mr-svc-form .mr-svc-radios .form-check,
html.dark .mr-svc-form .mr-svc-release-item {
    background: var(--gogo-paper, #1f2430);
    border-color: var(--gogo-border-soft, rgba(255, 255, 255, .12));
    color: var(--gogo-text, #e2e8f0);
}
html.dark .mr-svc-form .mr-svc-radios .form-check:has(input:checked),
html.dark .mr-svc-form .mr-svc-release-item:has(input:checked) {
    border-color: var(--theme-color-1, #a78bfa);
    background: rgba(167, 139, 250, .14);
}
html.dark .mr-svc-form .mr-svc-mandatory-box {
    background: var(--gogo-subtle, rgba(255, 255, 255, .04));
    border-color: var(--gogo-border-soft, rgba(255, 255, 255, .12));
}
html.dark .mr-svc-form .mr-svc-help {
    color: var(--gogo-muted, #94a3b8);
}
@media (max-width: 767.98px) {
    .mr-svc-form .mr-svc-rooms-picker {
        grid-template-columns: 1fr;
    }
    .mr-svc-form .mr-svc-rooms-picker > .text-center {
        flex-direction: row;
        justify-content: center;
    }
}
</style>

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
                        <?php if ($hotelIsHidden): ?>
                            <?php $renderField('id_hotel', $defaultLang); ?>
                        <?php endif; ?>

                        <div class="row g-3 align-items-start">
                            <!-- Main Left Workspace -->
                            <div class="col-xl-8">
                                <!-- Basic Details -->
                                <div class="card admin-panel-card mr-svc-card mb-3">
                                    <?php if (MULTILINGUAL && count($languages) > 1): ?>
                                        <div class="card-header admin-panel-tabs-header">
                                            <ul class="nav nav-tabs card-header-tabs admin-panel-tabs">
                                                <?php foreach ($languages as $lang): ?>
                                                    <li class="nav-item">
                                                        <a class="nav-link form-language-tab <?php if (PMS_DEFAULT_LANG == $lang['id']) echo 'active'; ?>"
                                                           data-bs-toggle="tab"
                                                           data-language-title="<?php echo HtmlUtils::escape($lang['title']); ?>"
                                                           href="#lang_<?php echo (int) $lang['id']; ?>">
                                                            <img src="<?php echo HtmlUtils::url($lang['image']); ?>" alt="" border="0">
                                                            <span class="hidden-xs">
                                                                <?php echo HtmlUtils::escape($lang['title']);
                                                                if (PMS_DEFAULT_LANG == $lang['id']) echo ' <em>(' . HtmlUtils::escape($adminContext->texts['DEFAULT_LANGUAGE']) . ')</em>'; ?>
                                                            </span>
                                                        </a>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php else: ?>
                                        <div class="mr-svc-card__head">
                                            <i class="fa-light fa-fw fa-pen-to-square" aria-hidden="true"></i>
                                            <span>Service Details</span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="card-body mr-svc-card__body tab-content">
                                        <?php foreach ($languages as $lang):
                                            $langId = MULTILINGUAL ? (int) $lang['id'] : 0;
                                            $isDef = !MULTILINGUAL || $langId === $defaultLang; ?>
                                            <div id="lang_<?php echo $langId; ?>" class="tab-pane fade <?php if ($isDef) echo 'show active'; ?>">
                                                <div class="mb-3 mr-svc-control <?php echo $fieldErrorClass('title', $langId); ?>">
                                                    <label class="mr-svc-label"><?php echo $fieldLabel('title', $isDef); ?></label>
                                                    <?php $renderField('title', $langId); ?>
                                                </div>
                                                <div class="mr-svc-control <?php echo $fieldErrorClass('descr', $langId); ?>">
                                                    <label class="mr-svc-label"><?php echo $fieldLabel('descr', $isDef); ?></label>
                                                    <?php $renderField('descr', $langId); ?>
                                                    <?php echo $fieldComment('descr'); ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <!-- Pricing & Billing -->
                                <div class="card admin-panel-card mr-svc-card mb-3">
                                    <div class="mr-svc-card__head">
                                        <i class="fa-light fa-fw fa-tags" aria-hidden="true"></i>
                                        <span>Pricing &amp; Billing</span>
                                    </div>
                                    <div class="card-body mr-svc-card__body">
                                        <div class="row g-3">
                                            <div class="col-md-4 mr-svc-control <?php echo $fieldErrorClass('price'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('price'); ?></label>
                                                <?php $renderField('price'); ?>
                                                <?php echo $fieldComment('price'); ?>
                                            </div>
                                            <div class="col-md-4 <?php echo $fieldErrorClass('basis'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('basis'); ?></label>
                                                <div class="mr-svc-radios">
                                                    <?php $renderField('basis'); ?>
                                                </div>
                                            </div>
                                            <div class="col-md-4 mr-svc-control <?php echo $fieldErrorClass('target'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('target'); ?></label>
                                                <?php $renderField('target'); ?>
                                                <?php echo $fieldComment('target'); ?>
                                            </div>
                                        </div>
                                        <div class="row g-3 mt-1">
                                            <div class="col-md-6 mr-svc-control <?php echo $fieldErrorClass('fee'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('fee'); ?></label>
                                                <?php $renderField('fee'); ?>
                                                <?php echo $fieldComment('fee'); ?>
                                            </div>
                                            <div class="col-md-6 mr-svc-control <?php echo $fieldErrorClass('vat_rate'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('vat_rate'); ?></label>
                                                <?php $renderField('vat_rate'); ?>
                                                <?php echo $fieldComment('vat_rate'); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Rooms & Availability -->
                                <div class="card admin-panel-card mr-svc-card mb-3">
                                    <div class="mr-svc-card__head">
                                        <i class="fa-light fa-fw fa-bed" aria-hidden="true"></i>
                                        <span>Rooms &amp; Availability</span>
                                    </div>
                                    <div class="card-body mr-svc-card__body">
                                        <?php if (!$hotelIsHidden && $hotelField !== null): ?>
                                            <div class="mb-3 mr-svc-control <?php echo $fieldErrorClass('id_hotel'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('id_hotel'); ?></label>
                                                <?php $renderField('id_hotel'); ?>
                                            </div>
                                        <?php endif; ?>

                                        <div class="mb-3 <?php echo $fieldErrorClass('rooms'); ?>">
                                            <label class="mr-svc-label"><?php echo $fieldLabel('rooms'); ?></label>
                                            <div class="mr-svc-rooms-picker">
                                                <?php $renderField('rooms'); ?>
                                            </div>
                                            <?php echo $fieldComment('rooms'); ?>
                                        </div>

                                        <div class="row g-3 pt-2 border-top">
                                            <div class="col-md-4 mr-svc-control <?php echo $fieldErrorClass('max_quantity'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('max_quantity'); ?></label>
                                                <?php $renderField('max_quantity'); ?>
                                                <?php echo $fieldComment('max_quantity'); ?>
                                            </div>
                                            <div class="col-md-4 mr-svc-control mr-svc-date-input <?php echo $fieldErrorClass('start_date'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('start_date'); ?></label>
                                                <?php $renderField('start_date'); ?>
                                                <?php echo $fieldComment('start_date'); ?>
                                            </div>
                                            <div class="col-md-4 mr-svc-control mr-svc-date-input <?php echo $fieldErrorClass('end_date'); ?>">
                                                <label class="mr-svc-label"><?php echo $fieldLabel('end_date'); ?></label>
                                                <?php $renderField('end_date'); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Compact Right Sidebar -->
                            <div class="col-xl-4">
                                <!-- Publishing & Options -->
                                <div class="card admin-panel-card mr-svc-card mb-3">
                                    <div class="mr-svc-card__head">
                                        <i class="fa-light fa-fw fa-sliders" aria-hidden="true"></i>
                                        <span>Status &amp; Rules</span>
                                    </div>
                                    <div class="card-body mr-svc-card__body">
                                        <?php if (VALIDATION && $adminContext->publishAllowed): ?>
                                            <div class="mb-3">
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
                                            </div>
                                        <?php endif; ?>

                                        <div class="mr-svc-mandatory-box <?php echo $fieldErrorClass('mandatory'); ?>">
                                            <label class="mr-svc-label mb-1"><?php echo $fieldLabel('mandatory'); ?></label>
                                            <?php $renderField('mandatory'); ?>
                                            <?php echo $fieldComment('mandatory'); ?>
                                        </div>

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

                                <!-- Icon Picker -->
                                <div class="card admin-panel-card mr-svc-card mb-3">
                                    <div class="mr-svc-card__head">
                                        <i class="fa-light fa-fw fa-icons" aria-hidden="true"></i>
                                        <span><?php echo $fieldLabel('icon'); ?></span>
                                    </div>
                                    <div class="card-body mr-svc-card__body mr-svc-icon-field <?php echo $fieldErrorClass('icon'); ?>">
                                        <div class="row g-0">
                                            <div class="col-12">
                                                <?php $renderField('icon'); ?>
                                            </div>
                                        </div>
                                        <?php echo $fieldComment('icon'); ?>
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
