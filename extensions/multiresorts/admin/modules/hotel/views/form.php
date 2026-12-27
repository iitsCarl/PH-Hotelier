<?php

use DevCarl\Admin\Models\ModuleModel;
use DevCarl\Common\Utils\DateUtils;
use DevCarl\Common\Utils\HtmlUtils;

$defaultLang = MULTILINGUAL ? (int) PMS_DEFAULT_LANG : 0;
$moduleFields = $fields[MODULE]['fields'] ?? [];

$hasField = static function (string $name) use ($moduleFields): bool {
    return isset($moduleFields[$name]) && $moduleFields[$name]->type !== 'hidden';
};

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
    return '<div class="gogo-form-help"><i class="fa-light fa-fw fa-circle-info" aria-hidden="true"></i> <span>' . $field->comment . '</span></div>';
};

$fieldErrorClass = static function (string $name, int $langId = 0) use ($model, $moduleFields, $defaultLang): string {
    $field = $moduleFields[$name] ?? null;
    if ($field === null) {
        return '';
    }
    $targetLang = $field->multilingual ? $langId : $defaultLang;
    return $model->getClassAttr($field->type, $field->validation, $field->getNotice(0, $targetLang), $targetLang);
};

$renderMutationButton = static function ($action, array $parameters, $title, $iconClasses, $confirm = '') {
    $formAction = http_build_query(
        array_merge(['module' => MODULE, 'view' => 'form'], $parameters),
        '',
        '&',
        PHP_QUERY_RFC3986
    );
    $classes = 'btn-reset tips' . ($confirm !== '' ? ' js-confirm' : '');
    echo '<button type="submit" class="' . HtmlUtils::escape($classes) . '"'
        . ' name="action" value="' . HtmlUtils::escape($action) . '"'
        . ' formaction="' . HtmlUtils::escape($formAction) . '"'
        . ' title="' . HtmlUtils::escape($title) . '"'
        . ' aria-label="' . HtmlUtils::escape($title) . '"'
        . ($confirm !== '' ? ' data-confirm="' . HtmlUtils::escape($confirm) . '"' : '')
        . '><i class="' . HtmlUtils::escape(HtmlUtils::classNames($iconClasses)) . '"></i></button>';
};

$multiPolicyFields = ['standard_cancellation', 'availability_requests', 'online_cancellation', 'reviews', 'search_adults', 'search_children'];
$hasMultiPolicies = false;
foreach ($multiPolicyFields as $pf) {
    if ($hasField($pf)) {
        $hasMultiPolicies = true;
        break;
    }
}
?>

<style>
.mr-hotel-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: .4rem;
    padding: .5rem;
    margin-bottom: 1rem;
    border-radius: 1rem;
    background: var(--bs-body-bg, #fff);
    border: 1px solid rgba(15, 23, 42, .08);
    box-shadow: 0 4px 14px rgba(15, 23, 42, .04);
}
.mr-hotel-tabs .nav-link {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    padding: .55rem 1rem;
    border-radius: .72rem;
    font-weight: 700;
    font-size: .88rem;
    color: var(--bs-secondary-color, #64748b);
    border: 0;
    background: transparent;
    transition: all .15s ease;
}
.mr-hotel-tabs .nav-link:hover {
    color: var(--bs-body-color, #0f172a);
    background: rgba(124, 58, 237, .06);
}
.mr-hotel-tabs .nav-link.active {
    color: #fff;
    background: linear-gradient(135deg, var(--theme-color-1, #7c3aed), #9d4edd);
    box-shadow: 0 4px 12px rgba(124, 58, 237, .24);
}
.mr-hotel-form .mr-hotel-map {
    margin-top: .85rem;
    padding-top: .85rem;
    border-top: 1px solid rgba(15, 23, 42, .08);
}
.mr-hotel-form .mr-hotel-map > .col-xl-4 {
    width: 100%;
    padding-top: 0;
    margin-bottom: .35rem;
    font-weight: 600;
    font-size: .88rem;
}
.mr-hotel-form .mr-hotel-map > .col-xl-8 {
    width: 100%;
}
.mr-hotel-form .medias-gallery {
    margin-top: 0 !important;
}
.mr-hotel-form .medias-gallery legend {
    font-size: .9rem;
    font-weight: 600;
    margin-bottom: .85rem;
    padding-bottom: .6rem;
    border-bottom: 1px solid rgba(15, 23, 42, .08);
}
.mr-hotel-form .mr-hotel-address-wrap .mr-hotel-map__find {
    margin-top: .5rem !important;
}
html.dark .mr-hotel-tabs {
    background: var(--gogo-paper, #1f2430);
    border-color: var(--gogo-border-soft, rgba(255, 255, 255, .1));
}
html.dark .mr-hotel-tabs .nav-link {
    color: var(--gogo-muted, #94a3b8);
}
html.dark .mr-hotel-tabs .nav-link:hover {
    color: var(--gogo-text-strong, #f8fafc);
    background: rgba(167, 139, 250, .12);
}
html.dark .mr-hotel-tabs .nav-link.active {
    color: #fff;
}
html.dark .mr-hotel-form .mr-hotel-map,
html.dark .mr-hotel-form .medias-gallery legend {
    border-color: var(--gogo-border-soft, rgba(255, 255, 255, .1));
}
</style>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5 gogo-modern-form mr-hotel-form">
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
                        <?php foreach ($moduleFields as $fn => $f) {
                            if ($f->type === 'hidden') {
                                $renderField($fn, $defaultLang);
                            }
                        } ?>

                        <div class="row g-3 align-items-start">
                            <!-- Main Tabbed Left Workspace -->
                            <div class="col-xl-8">
                                <ul class="nav nav-pills mr-hotel-tabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="hotel-tab-overview" data-bs-toggle="pill" data-bs-target="#hotel-pane-overview" type="button" role="tab">
                                            <i class="fa-light fa-fw fa-pen-to-square" aria-hidden="true"></i> Overview
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="hotel-tab-contact" data-bs-toggle="pill" data-bs-target="#hotel-pane-contact" type="button" role="tab">
                                            <i class="fa-light fa-fw fa-location-dot" aria-hidden="true"></i> Contact &amp; Map
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="hotel-tab-media" data-bs-toggle="pill" data-bs-target="#hotel-pane-media" type="button" role="tab">
                                            <i class="fa-light fa-fw fa-images" aria-hidden="true"></i> Facilities &amp; Media
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="hotel-tab-rules" data-bs-toggle="pill" data-bs-target="#hotel-pane-rules" type="button" role="tab">
                                            <i class="fa-light fa-fw fa-sliders" aria-hidden="true"></i> Rules &amp; SEO
                                        </button>
                                    </li>
                                </ul>

                                <div class="tab-content">
                                    <!-- TAB 1: Overview -->
                                    <div class="tab-pane fade show active" id="hotel-pane-overview" role="tabpanel">
                                        <div class="card admin-panel-card gogo-form-card mb-3">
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
                                                <div class="gogo-form-card__head">
                                                    <i class="fa-light fa-fw fa-hotel" aria-hidden="true"></i>
                                                    <span>Property Overview</span>
                                                </div>
                                            <?php endif; ?>
                                            <div class="card-body gogo-form-card__body tab-content">
                                                <?php foreach ($languages as $lang):
                                                    $langId = MULTILINGUAL ? (int) $lang['id'] : 0;
                                                    $isDef = !MULTILINGUAL || $langId === $defaultLang; ?>
                                                    <div id="lang_<?php echo $langId; ?>" class="tab-pane fade <?php if ($isDef) echo 'show active'; ?>">
                                                        <div class="row g-3 mb-3">
                                                            <div class="col-md-6 gogo-form-control <?php echo $fieldErrorClass('title', $langId); ?>">
                                                                <label class="gogo-form-label"><?php echo $fieldLabel('title', $isDef); ?></label>
                                                                <?php $renderField('title', $langId); ?>
                                                            </div>
                                                            <div class="col-md-6 gogo-form-control <?php echo $fieldErrorClass('subtitle', $langId); ?>">
                                                                <label class="gogo-form-label"><?php echo $fieldLabel('subtitle', $isDef); ?></label>
                                                                <?php $renderField('subtitle', $langId); ?>
                                                            </div>
                                                        </div>
                                                        <div class="row g-3 mb-3">
                                                            <div class="col-md-6 gogo-form-control <?php echo $fieldErrorClass('alias', $langId); ?>">
                                                                <label class="gogo-form-label"><?php echo $fieldLabel('alias', $isDef); ?></label>
                                                                <?php $renderField('alias', $langId); ?>
                                                                <?php echo $fieldComment('alias'); ?>
                                                            </div>
                                                            <div class="col-md-6 gogo-form-control <?php echo $fieldErrorClass('title_tag', $langId); ?>">
                                                                <label class="gogo-form-label"><?php echo $fieldLabel('title_tag', $isDef); ?></label>
                                                                <?php $renderField('title_tag', $langId); ?>
                                                                <?php echo $fieldComment('title_tag'); ?>
                                                            </div>
                                                        </div>
                                                        <div class="mb-3 gogo-form-control <?php echo $fieldErrorClass('descr', $langId); ?>">
                                                            <label class="gogo-form-label"><?php echo $fieldLabel('descr', $isDef); ?></label>
                                                            <?php $renderField('descr', $langId); ?>
                                                            <?php echo $fieldComment('descr'); ?>
                                                        </div>
                                                        <div class="mb-3 gogo-form-control row-editor <?php echo $fieldErrorClass('text', $langId); ?>">
                                                            <label class="gogo-form-label"><?php echo $fieldLabel('text', $isDef); ?></label>
                                                            <?php $renderField('text', $langId); ?>
                                                        </div>
                                                        <?php if ($hasField('video')): ?>
                                                            <div class="gogo-form-control <?php echo $fieldErrorClass('video', $langId); ?>">
                                                                <label class="gogo-form-label"><?php echo $fieldLabel('video', $isDef); ?></label>
                                                                <?php $renderField('video', $langId); ?>
                                                                <?php echo $fieldComment('video'); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- TAB 2: Contact & Map -->
                                    <div class="tab-pane fade" id="hotel-pane-contact" role="tabpanel">
                                        <div class="card admin-panel-card gogo-form-card mb-3">
                                            <div class="gogo-form-card__head">
                                                <i class="fa-light fa-fw fa-location-dot" aria-hidden="true"></i>
                                                <span>Contact Details &amp; Location</span>
                                            </div>
                                            <div class="card-body gogo-form-card__body">
                                                <div class="row g-3 mb-3">
                                                    <div class="col-md-4 gogo-form-control <?php echo $fieldErrorClass('email'); ?>">
                                                        <label class="gogo-form-label"><?php echo $fieldLabel('email'); ?></label>
                                                        <?php $renderField('email'); ?>
                                                    </div>
                                                    <div class="col-md-4 gogo-form-control <?php echo $fieldErrorClass('phone'); ?>">
                                                        <label class="gogo-form-label"><?php echo $fieldLabel('phone'); ?></label>
                                                        <?php $renderField('phone'); ?>
                                                    </div>
                                                    <div class="col-md-4 gogo-form-control <?php echo $fieldErrorClass('web'); ?>">
                                                        <label class="gogo-form-label"><?php echo $fieldLabel('web'); ?></label>
                                                        <?php $renderField('web'); ?>
                                                    </div>
                                                </div>

                                                <div class="mb-3 gogo-form-control mr-hotel-address-wrap <?php echo $fieldErrorClass('address'); ?>">
                                                    <label class="gogo-form-label"><?php echo $fieldLabel('address'); ?></label>
                                                    <?php $renderField('address'); ?>
                                                </div>

                                                <div class="row g-3">
                                                    <div class="col-md-6 gogo-form-control <?php echo $fieldErrorClass('lat'); ?>">
                                                        <label class="gogo-form-label"><?php echo $fieldLabel('lat'); ?></label>
                                                        <?php $renderField('lat'); ?>
                                                    </div>
                                                    <div class="col-md-6 gogo-form-control <?php echo $fieldErrorClass('lng'); ?>">
                                                        <label class="gogo-form-label"><?php echo $fieldLabel('lng'); ?></label>
                                                        <?php $renderField('lng'); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- TAB 3: Facilities & Media -->
                                    <div class="tab-pane fade" id="hotel-pane-media" role="tabpanel">
                                        <?php if ($hasField('facilities') || $hasField('tags')): ?>
                                            <div class="card admin-panel-card gogo-form-card mb-3">
                                                <div class="gogo-form-card__head">
                                                    <i class="fa-light fa-fw fa-sparkles" aria-hidden="true"></i>
                                                    <span>Facilities<?php echo $hasField('tags') ? ' &amp; Themes' : ''; ?></span>
                                                </div>
                                                <div class="card-body gogo-form-card__body">
                                                    <?php if ($hasField('facilities')): ?>
                                                        <div class="<?php echo $hasField('tags') ? 'mb-3 ' : ''; ?><?php echo $fieldErrorClass('facilities'); ?>">
                                                            <label class="gogo-form-label"><?php echo $fieldLabel('facilities'); ?></label>
                                                            <div class="gogo-dual-select">
                                                                <?php $renderField('facilities'); ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($hasField('tags')): ?>
                                                        <div class="pt-2 border-top <?php echo $fieldErrorClass('tags'); ?>">
                                                            <label class="gogo-form-label"><?php echo $fieldLabel('tags'); ?></label>
                                                            <div class="gogo-dual-select">
                                                                <?php $renderField('tags'); ?>
                                                            </div>
                                                            <?php echo $fieldComment('tags'); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (NB_FILES > 0):
                                            $id_lang = $defaultLang; ?>
                                            <div class="card admin-panel-card gogo-form-card mb-3">
                                                <div class="gogo-form-card__head">
                                                    <i class="fa-light fa-fw fa-images" aria-hidden="true"></i>
                                                    <span><?php echo $adminContext->texts['MEDIAS']; ?></span>
                                                </div>
                                                <div class="card-body gogo-form-card__body">
                                                    <fieldset class="medias-gallery">
                                                        <legend class="form-inline">
                                                            <?php
                                                            if ($id_lang == PMS_DEFAULT_LANG || FILE_MULTI || $id_lang == 0) {
                                                                echo $mediasCounter[$id_lang]['num_uploaded'] . '/' . NB_FILES . ' - ' . $mediasCounter[$id_lang]['max_files'] . ' ' . $adminContext->texts['REMAINING'];
                                                                if ($upload_allowed) {
                                                                    if ($mediasCounter[$id_lang]['num_files'] > 0 && $adminContext->editAllowed) { ?>
                                                                        <label class="media-select-all d-inline-flex align-items-center gap-2 mb-0 me-2">
                                                                            <input type="checkbox" class="form-check-input selectall-files">
                                                                            <span><?php echo $adminContext->texts['SELECT_ALL']; ?></span>
                                                                        </label>
                                                                        <select name="multiple_actions_file" class="form-select form-select-sm">
                                                                            <option value="">- <?php echo $adminContext->texts['ACTIONS']; ?> -</option>
                                                                            <option value="check_multi_file"><?php echo $adminContext->texts['PUBLISH']; ?></option>
                                                                            <option value="uncheck_multi_file"><?php echo $adminContext->texts['UNPUBLISH']; ?></option>
                                                                            <option value="display_home_multi_file"><?php echo $adminContext->texts['SHOW_HOMEPAGE']; ?></option>
                                                                            <option value="remove_home_multi_file"><?php echo $adminContext->texts['REMOVE_HOMEPAGE']; ?></option>
                                                                            <option value="delete_multi_file"><?php echo $adminContext->texts['DELETE']; ?></option>
                                                                        </select>
                                                                    <?php }
                                                                    if ($mediasCounter[$id_lang]['max_files'] > 0) { ?>
                                                                        <input type="file" name="file_upload_<?php echo $id_lang; ?>" id="file_upload_<?php echo $id_lang; ?>" class="file_upload" rel="<?php echo $id_lang . ', ' . $mediasCounter[$id_lang]['max_files']; ?>">
                                                                    <?php }
                                                                }
                                                            } ?>
                                                        </legend>
                                                        <div class="alert-container">
                                                            <div class="alert alert-info alert-dismissible fade show" role="alert"></div>
                                                        </div>
                                                        <?php if ($adminContext->uploadAllowed && (!empty($mediaSizeNotice) || !empty($uploadLimitsNotice))): ?>
                                                            <div class="alert alert-info" role="note">
                                                                <?php if (!empty($mediaSizeNotice)): ?>
                                                                    <div><i class="fa-light fa-fw fa-image" aria-hidden="true"></i> <?php echo HtmlUtils::escape($mediaSizeNotice); ?></div>
                                                                <?php endif; ?>
                                                                <?php if (!empty($uploadLimitsNotice)): ?>
                                                                    <div><i class="fa-light fa-fw fa-file-arrow-up" aria-hidden="true"></i> <?php echo HtmlUtils::escape($uploadLimitsNotice); ?></div>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($adminContext->uploadAllowed): ?>
                                                            <div id="file_upload_<?php echo $id_lang; ?>-queue" class="uploadify-queue"></div>
                                                        <?php endif; ?>
                                                        <div class="uploaded clearfix alert alert-success" id="file_uploaded_<?php echo $id_lang; ?>">
                                                            <p><?php echo $adminContext->texts['FILES_READY_UPLOAD']; ?></p>
                                                            <?php if (!empty($tmpFiles[$id_lang])):
                                                                foreach ($tmpFiles[$id_lang] as $file): ?>
                                                                    <div class="prev-file card float-start me-3" style="width: 18rem;">
                                                                        <?php if ($file[4] == 0 && $file[5] == 0): ?>
                                                                            <span class="file-icon"><i class="fa-regular fa-<?php echo HtmlUtils::classNames(\DevCarl\Admin\Models\MediaModel::fileIcon((string) $file[2])); ?>" aria-hidden="true"></i></span>
                                                                            <?php echo HtmlUtils::escape(substr((string) $file[1], 0, 15) . ((mb_strlen((string) $file[1]) >= 15) ? '...' : '.') . $file[2]) . '<br>' . HtmlUtils::escape($file[3]); ?>
                                                                        <?php else: ?>
                                                                            <img class="card-img-top" src="<?php echo HtmlUtils::url(str_replace(SYSBASE, DOCBASE, (string) $file[0]), ''); ?>" alt="">
                                                                            <div class="card-body">
                                                                                <?php echo HtmlUtils::escape(substr((string) $file[1], 0, 15) . ((mb_strlen((string) $file[1]) >= 15) ? '...' : '.') . $file[2]) . '<br>' . HtmlUtils::escape($file[3] . ' | ' . (int) $file[4] . ' x ' . (int) $file[5]); ?>
                                                                            </div>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                <?php endforeach;
                                                            endif; ?>
                                                        </div>
                                                        <ul class="files-list<?php if ($id_lang == PMS_DEFAULT_LANG || FILE_MULTI || $id_lang == 0) echo ' sortable'; ?>" id="files_list_<?php echo $id_lang; ?>">
                                                            <?php foreach ($filesData[$id_lang] ?? [] as $file): ?>
                                                                <li id="file_<?php echo $file['id']; ?>" class="card float-start me-3" data-media-file-id="<?php echo (int) $file['id']; ?>" style="width: 16rem;">
                                                                    <div class="prev-file"><?php echo $file['preview_html']; ?></div>
                                                                    <div class="card-body">
                                                                        <div class="actions-file">
                                                                            <?php if ($file['type'] == 'image'): ?>
                                                                                <a class="image-link" href="<?php echo DOCBASE . $file['paths']['zoom_path']; ?>" target="_blank"><i class="fa-light fa-fw fa-search-plus"></i></a>
                                                                            <?php endif;
                                                                            if ($adminContext->editAllowed) {
                                                                                $actionConfirm = $adminContext->texts['ACTION_CONFIRM'] . ' ' . $adminContext->texts['LOOSE_DATAS'];
                                                                                if ($file['checked'] == 0) {
                                                                                    $renderMutationButton('check_file', ['id' => (int) $id, 'file' => (int) $file['id']], $adminContext->texts['PUBLISH'], 'fa-light fa-fw fa-check text-success', $actionConfirm);
                                                                                    $renderMutationButton('uncheck_file', ['id' => (int) $id, 'file' => (int) $file['id']], $adminContext->texts['UNPUBLISH'], 'fa-light fa-fw fa-ban text-danger', $actionConfirm);
                                                                                } elseif ($file['checked'] == 1) {
                                                                                    echo '<i class="fa-light fa-fw fa-check text-muted"></i>';
                                                                                    $renderMutationButton('uncheck_file', ['id' => (int) $id, 'file' => (int) $file['id']], $adminContext->texts['UNPUBLISH'], 'fa-light fa-fw fa-ban text-danger', $actionConfirm);
                                                                                } elseif ($file['checked'] == 2) {
                                                                                    $renderMutationButton('check_file', ['id' => (int) $id, 'file' => (int) $file['id']], $adminContext->texts['PUBLISH'], 'fa-light fa-fw fa-check text-success', $actionConfirm);
                                                                                    echo '<i class="fa-light fa-fw fa-ban text-muted"></i>';
                                                                                }
                                                                                if ($file['home'] == 0) {
                                                                                    $renderMutationButton('display_home_file', ['id' => (int) $id, 'file' => (int) $file['id']], $adminContext->texts['SHOW_HOMEPAGE'], 'fa-light fa-fw fa-home text-danger', $actionConfirm);
                                                                                } elseif ($file['home'] == 1) {
                                                                                    $renderMutationButton('remove_home_file', ['id' => (int) $id, 'file' => (int) $file['id']], $adminContext->texts['REMOVE_HOMEPAGE'], 'fa-light fa-fw fa-home text-success', $actionConfirm);
                                                                                }
                                                                                if ($upload_allowed) {
                                                                                    if ($file['extension'] !== '') { ?>
                                                                                        <button type="button" class="btn-reset tips module-media-replace" title="<?php echo HtmlUtils::escape($adminContext->texts['MEDIA_REPLACE'] ?? 'Replace file'); ?>" aria-label="<?php echo HtmlUtils::escape($adminContext->texts['MEDIA_REPLACE'] ?? 'Replace file'); ?>"><i class="fa-light fa-fw fa-file-pen text-primary"></i></button>
                                                                                        <input type="file" class="d-none module-media-replace-input" accept=".<?php echo HtmlUtils::escape($file['extension']); ?>" data-file-id="<?php echo (int) $file['id']; ?>" data-item-id="<?php echo (int) $id; ?>" data-lang="<?php echo (int) $id_lang; ?>">
                                                                                    <?php }
                                                                                    $renderMutationButton('delete_file', ['id' => (int) $id, 'file' => (int) $file['id']], $adminContext->texts['DELETE'], 'fa-light fa-fw fa-trash-alt text-danger', $adminContext->texts['DELETE_FILE_CONFIRM'] . ' ' . $adminContext->texts['LOOSE_DATAS']);
                                                                                }
                                                                            } ?>
                                                                            <button class="btn-reset copy-file-path" href="#" data-path="<?php echo htmlentities($file['copy_path'], ENT_QUOTES, 'UTF-8'); ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo $adminContext->texts['COPY_FILE_LINK']; ?>"><i class="fa-light fa-fw fa-link text-primary"></i></button>
                                                                            <a href="module=<?php echo MODULE; ?>&view=form&action=download&file=<?php echo $file['id']; ?>&id=<?php echo $id; ?>&type=<?php echo $file['type']; ?>" title="<?php echo $adminContext->texts['DOWNLOAD']; ?>"><i class="fa-light fa-fw fa-download"></i></a>
                                                                            <input type="checkbox" class="form-check-input ms-1" name="multiple_file[]" value="<?php echo $file['id']; ?>">
                                                                        </div>
                                                                        <div class="infos-file">
                                                                            <input name="<?php echo $file['fieldname'] . '_label'; ?>" placeholder="Label" class="form-control" type="text" value="<?php echo $file['label']; ?>">
                                                                            <span class="filename"><?php echo $file['filename']; ?></span><br>
                                                                            <span class="filesize"><?php echo $file['filesize']; ?></span>
                                                                            <?php echo (string) DevCarl\Common\Core\Extensions\Hooks::filter('admin.file.fields', '', (string) MODULE, $file, (int) $id, (int) $id_lang, $adminContext); ?>
                                                                        </div>
                                                                    </div>
                                                                </li>
                                                            <?php endforeach; ?>
                                                        </ul>
                                                        <div style="clear:left;"></div>
                                                    </fieldset>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- TAB 4: Rules & SEO -->
                                    <div class="tab-pane fade" id="hotel-pane-rules" role="tabpanel">
                                        <div class="card admin-panel-card gogo-form-card mb-3">
                                            <div class="gogo-form-card__head">
                                                <i class="fa-light fa-fw fa-sliders" aria-hidden="true"></i>
                                                <span>Booking Rules &amp; SEO</span>
                                            </div>
                                            <div class="card-body gogo-form-card__body">
                                                <div class="row g-3">
                                                    <?php if ($hasField('booking_mode')): ?>
                                                        <div class="col-md-6 gogo-form-control <?php echo $fieldErrorClass('booking_mode'); ?>">
                                                            <label class="gogo-form-label"><?php echo $fieldLabel('booking_mode'); ?></label>
                                                            <?php $renderField('booking_mode'); ?>
                                                            <?php echo $fieldComment('booking_mode'); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($hasField('standard_cancellation')): ?>
                                                        <div class="col-md-6 gogo-form-control <?php echo $fieldErrorClass('standard_cancellation'); ?>">
                                                            <label class="gogo-form-label"><?php echo $fieldLabel('standard_cancellation'); ?></label>
                                                            <?php $renderField('standard_cancellation'); ?>
                                                            <?php echo $fieldComment('standard_cancellation'); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($hasMultiPolicies): ?>
                                                        <?php if ($hasField('availability_requests')): ?>
                                                            <div class="col-md-4 gogo-form-control <?php echo $fieldErrorClass('availability_requests'); ?>">
                                                                <label class="gogo-form-label"><?php echo $fieldLabel('availability_requests'); ?></label>
                                                                <?php $renderField('availability_requests'); ?>
                                                                <?php echo $fieldComment('availability_requests'); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($hasField('online_cancellation')): ?>
                                                            <div class="col-md-4 gogo-form-control <?php echo $fieldErrorClass('online_cancellation'); ?>">
                                                                <label class="gogo-form-label"><?php echo $fieldLabel('online_cancellation'); ?></label>
                                                                <?php $renderField('online_cancellation'); ?>
                                                                <?php echo $fieldComment('online_cancellation'); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($hasField('reviews')): ?>
                                                            <div class="col-md-4 gogo-form-control <?php echo $fieldErrorClass('reviews'); ?>">
                                                                <label class="gogo-form-label"><?php echo $fieldLabel('reviews'); ?></label>
                                                                <?php $renderField('reviews'); ?>
                                                                <?php echo $fieldComment('reviews'); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($hasField('search_adults')): ?>
                                                            <div class="col-md-6 gogo-form-control <?php echo $fieldErrorClass('search_adults'); ?>">
                                                                <label class="gogo-form-label"><?php echo $fieldLabel('search_adults'); ?></label>
                                                                <?php $renderField('search_adults'); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($hasField('search_children')): ?>
                                                            <div class="col-md-6 gogo-form-control <?php echo $fieldErrorClass('search_children'); ?>">
                                                                <label class="gogo-form-label"><?php echo $fieldLabel('search_children'); ?></label>
                                                                <?php $renderField('search_children'); ?>
                                                                <?php echo $fieldComment('search_children'); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                    <?php if ($hasField('robots')): ?>
                                                        <div class="col-md-6 <?php echo $fieldErrorClass('robots'); ?>">
                                                            <label class="gogo-form-label"><?php echo $fieldLabel('robots'); ?></label>
                                                            <div class="gogo-pill-group">
                                                                <?php $renderField('robots'); ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Useful, Balanced Right Sidebar -->
                            <div class="col-xl-4 form-aside">
                                <!-- Release & Visibility -->
                                <div class="card admin-panel-card gogo-form-card mb-3">
                                    <div class="gogo-form-card__head">
                                        <i class="fa-light fa-fw fa-circle-check" aria-hidden="true"></i>
                                        <span><?php echo $adminContext->texts['RELEASE']; ?></span>
                                    </div>
                                    <div class="card-body gogo-form-card__body">
                                        <?php if (VALIDATION && $adminContext->publishAllowed): ?>
                                            <div class="gogo-release-grid mb-3">
                                                <label class="gogo-release-item"><input name="checked" type="radio" class="form-check-input" value="1" <?php if ($model->checked == 1) echo 'checked="checked"'; ?>><span><?php echo $adminContext->texts['PUBLISHED']; ?></span></label>
                                                <label class="gogo-release-item"><input name="checked" type="radio" class="form-check-input" value="2" <?php if ($model->checked == 2) echo 'checked="checked"'; ?>><span><?php echo $adminContext->texts['NOT_PUBLISHED']; ?></span></label>
                                                <label class="gogo-release-item"><input name="checked" type="radio" class="form-check-input" value="0" <?php if ($model->checked == 0) echo 'checked="checked"'; ?>><span><?php echo $adminContext->texts['AWAITING']; ?></span></label>
                                                <label class="gogo-release-item"><input name="checked" type="radio" class="form-check-input" value="3" <?php if ($model->checked == 3) echo 'checked="checked"'; ?>><span><?php echo $adminContext->texts['ARCHIVED']; ?></span></label>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (HOME && $adminContext->publishAllowed): ?>
                                            <div class="gogo-switch-box d-flex align-items-center justify-content-between">
                                                <span class="fw-semibold small"><?php echo $adminContext->texts['HOMEPAGE']; ?></span>
                                                <?php if ('pm_' . MODULE === ModuleModel::HOME_PAGE_TABLE): ?>
                                                    <span class="small text-muted"><?php echo $model->home == 1 ? HtmlUtils::escape($adminContext->texts['CURRENT_HOMEPAGE']) : 'No'; ?></span>
                                                <?php else: ?>
                                                    <div class="form-check form-switch mb-0">
                                                        <input name="home" type="checkbox" class="form-check-input" value="1" <?php if ($model->home == 1) echo 'checked="checked"'; ?>>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Quick Property Snapshot -->
                                <div class="card admin-panel-card gogo-form-card mb-3">
                                    <div class="gogo-form-card__head">
                                        <i class="fa-light fa-fw fa-clock" aria-hidden="true"></i>
                                        <span>Property Snapshot</span>
                                    </div>
                                    <div class="card-body gogo-form-card__body">
                                        <div class="row g-3">
                                            <?php if ($hasField('class')): ?>
                                                <div class="<?php echo $hasField('id_destination') ? 'col-5' : 'col-12'; ?> gogo-form-control <?php echo $fieldErrorClass('class'); ?>">
                                                    <label class="gogo-form-label"><?php echo $fieldLabel('class'); ?></label>
                                                    <?php $renderField('class'); ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($hasField('id_destination')): ?>
                                                <div class="col-7 gogo-form-control <?php echo $fieldErrorClass('id_destination'); ?>">
                                                    <label class="gogo-form-label"><?php echo $fieldLabel('id_destination'); ?></label>
                                                    <?php $renderField('id_destination'); ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($hasField('check_in')): ?>
                                                <div class="col-12 gogo-form-control <?php echo $fieldErrorClass('check_in'); ?>">
                                                    <label class="gogo-form-label"><?php echo $fieldLabel('check_in'); ?></label>
                                                    <?php $renderField('check_in'); ?>
                                                    <?php echo $fieldComment('check_in'); ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($hasField('check_out')): ?>
                                                <div class="col-12 gogo-form-control <?php echo $fieldErrorClass('check_out'); ?>">
                                                    <label class="gogo-form-label"><?php echo $fieldLabel('check_out'); ?></label>
                                                    <?php $renderField('check_out'); ?>
                                                    <?php echo $fieldComment('check_out'); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($is_users_field):
                                    $userLabel = static function (array $user) use ($adminContext): string {
                                        $name = trim((string) ($user['firstname'] ?? '') . ' ' . (string) ($user['lastname'] ?? ''));
                                        $label = $name !== '' ? $name . ' (' . $user['login'] . ')' : (string) $user['login'];
                                        return empty($user['admin_access']) ? $label . ' – ' . ($adminContext->texts['ITEM_OWNERS_NO_ACCESS'] ?? 'no access to the administration') : $label;
                                    }; ?>
                                    <div class="card admin-panel-card gogo-form-card mb-3">
                                        <div class="gogo-form-card__head">
                                            <i class="fa-light fa-fw fa-users" aria-hidden="true"></i>
                                            <span><?php echo HtmlUtils::escape($adminContext->texts['ITEM_OWNERS'] ?? 'Owners'); ?></span>
                                        </div>
                                        <div class="card-body gogo-form-card__body">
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
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </main>
    </div>
</div>
<script>
(function () {
    // Trigger Leaflet resize when switching to Contact & Map tab so tiles render cleanly.
    var tab = document.getElementById('hotel-tab-contact');
    if (tab) {
        tab.addEventListener('shown.bs.tab', function () {
            window.dispatchEvent(new Event('resize'));
        });
    }
})();
</script>
