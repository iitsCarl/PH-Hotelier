<?php

use Pandao\Common\Utils\HtmlUtils;

$escape = static function ($value) {
    return HtmlUtils::escape((string) $value);
};
// The words of the page: texts of the administration, in the language of the installation.
$text = static function ($key) use ($adminContext) {
    return (string) ($adminContext->texts[$key] ?? '');
};
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
?>
<body class="bg-gray d-flex justify-content-center min-vh-100">
    <div id="overlay"><div class="loader"></div></div>
    <div class="container">
        <div class="row justify-content-center min-vh-100 py-3 py-sm-5 align-items-center">
            <div class="col-sm-8 col-md-8">
                <form id="form" class="form-horizontal" role="form" action="module=setup&amp;action=install&amp;lang=<?php echo $escape($language); ?>" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo $escape($csrf_token); ?>">
                    <div id="setup" class="card pt-4 pb-4 px-3 px-sm-5 shadow-sm">

                        <?php
                        // The languages of the administration, each in its own language.
                        if (count($languages) > 1) { ?>
                            <nav class="text-center text-lg-end small" aria-label="<?php echo $escape($text('LANGUAGE')); ?>">
                                <ul class="list-inline mb-0">
                                    <?php
                                    foreach ($languages as $code => $name) { ?>
                                        <li class="list-inline-item">
                                            <a href="module=setup&amp;lang=<?php echo $escape($code); ?>" lang="<?php echo $escape($code); ?>" hreflang="<?php echo $escape($code); ?>"<?php echo $code === $language ? ' aria-current="true" class="fw-bold text-body text-decoration-none"' : ''; ?>><?php echo $escape($name); ?></a>
                                        </li>
                                        <?php
                                    } ?>
                                </ul>
                            </nav>
                            <?php
                        } ?>

                        <?php
                        // On a phone or a tablet, the logo above the welcome: beside it, the title left the card. ?>
                        <div class="mb-4 d-lg-flex text-center text-lg-start">
                            <div>
                                <img src="assets/images/logo-admin.png" alt="PH Hotelier" class="gogo-brand-logo me-lg-5 mt-4">
                            </div>
                            <div class="mt-4">
                                <h1><?php echo $escape($text('SETUP_WELCOME')); ?></h1>
                                <p><?php echo $escape($text('SETUP_INTRO')); ?></p>
                            </div>
                        </div>

                        <div class="alert-container">
                            <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                            <div class="alert alert-info alert-dismissible fade show" role="alert"></div>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
                        </div>

                        <?php
                        if(!$installed){ ?>

                            <legend><?php echo $escape($text('GENERAL')); ?></legend>

                            <div class="mb-2 row">
                                <label class="col-lg-3 col-form-label" for="site_title"><?php echo $escape($text('SITE_TITLE')); ?></label>
                                <div class="col-lg-9 col-xxl-8">
                                    <input class="form-control" type="text" value="<?php echo $escape($config_tmp['pms_site_title']); ?>" name="site_title" id="site_title">
                                    <div class="field-notice text-danger" rel="site_title"></div>
                                </div>
                            </div>

                            <div class="mb-2 row">
                                <label class="col-lg-3 col-form-label" for="canonical_url"><?php echo $escape($text('CANONICAL_URL')); ?> <span class="text-danger">*</span></label>
                                <div class="col-lg-9 col-xxl-8">
                                    <input class="form-control" type="url" value="<?php echo $escape($config_tmp['pms_canonical_url'] ?? ''); ?>" name="canonical_url" id="canonical_url" required aria-describedby="canonical_url_notice">
                                    <div class="field-notice text-danger" rel="canonical_url"></div>
                                    <div class="form-text text-muted" id="canonical_url_notice"><?php echo $escape($text('CANONICAL_URL_NOTICE')); ?></div>
                                </div>
                            </div>

                            <div class="mb-2 row">
                                <label class="col-lg-3 col-form-label" for="email"><?php echo $escape($text('EMAIL')); ?></label>
                                <div class="col-lg-9 col-xxl-8">
                                    <input class="form-control" type="text" value="<?php echo $escape($config_tmp['pms_email']); ?>" name="email" id="email">
                                    <div class="field-notice text-danger" rel="email"></div>
                                </div>
                            </div>

                            <div class="mb-2 row">
                                <label class="col-lg-3 col-form-label" for="user"><?php echo $escape($text('USERNAME')); ?> <span class="text-danger">*</span></label>
                                <div class="col-lg-9 col-xxl-8">
                                    <input class="form-control" type="text" value="<?php echo $escape($user_data['login']); ?>" name="user" id="user">
                                    <div class="field-notice text-danger" rel="user"></div>
                                </div>
                            </div>
                            <div class="mb-2 row">
                                <label class="col-lg-3 col-form-label" for="password"><?php echo $escape($text('PASSWORD')); ?></label>
                                <div class="col-md col-xxl-4">
                                    <div class="input-group">
                                        <input type="password" class="form-control pr-password" value="" name="password" id="password" placeholder="<?php echo $escape($text('PASSWORD_NOTICE')); ?>" autocomplete="new-password" minlength="12" data-password-rule="<?php echo $escape($text('PASSWORD_NOTICE')); ?>">
                                        <button type="button" class="input-group-text toggle-password" aria-label="<?php echo $escape($text('SHOW_PASSWORD')); ?>" data-hide-label="<?php echo $escape($text('HIDE_PASSWORD')); ?>"></button>
                                    </div>
                                    <div class="field-notice text-danger" rel="password"></div>
                                </div>
                                <div class="col-md col-xxl-4 mt-2 mt-md-0">
                                    <input class="form-control" type="password" value="" name="password2" placeholder="<?php echo $escape($text('PASSWORD_CONFIRM')); ?>" aria-label="<?php echo $escape($text('PASSWORD_CONFIRM')); ?>" autocomplete="new-password" minlength="12">
                                </div>
                            </div>

                            <legend class="mt-4"><?php echo $escape($text('DATABASE')); ?></legend>

                            <div class="mb-2 row">
                                <label class="col-lg-3 col-form-label" for="db_name"><?php echo $escape($text('NAME')); ?> <span class="text-danger">*</span></label>
                                <div class="col-lg-9 col-xxl-8">
                                    <input class="form-control" type="text" value="<?php echo $escape($config_tmp['pms_db_name']); ?>" name="db_name" id="db_name">
                                    <div class="field-notice text-danger" rel="db_name"></div>
                                </div>
                            </div>
                            <div class="mb-2 row">
                                <label class="col-lg-3 col-form-label" for="db_host"><?php echo $escape($text('HOST')); ?> <span class="text-danger">*</span></label>
                                <div class="col-lg-9 col-xxl-8">
                                    <input class="form-control" type="text" value="<?php echo $escape($config_tmp['pms_db_host']); ?>" name="db_host" id="db_host">
                                    <div class="field-notice text-danger" rel="db_host"></div>
                                </div>
                            </div>
                            <div class="mb-2 row">
                                <label class="col-lg-3 col-form-label" for="db_port"><?php echo $escape($text('PORT')); ?> <span class="text-danger">*</span></label>
                                <div class="col-lg-9 col-xxl-8">
                                    <input class="form-control" type="text" value="<?php echo $escape($config_tmp['pms_db_port']); ?>" name="db_port" id="db_port">
                                    <div class="field-notice text-danger" rel="db_port"></div>
                                </div>
                            </div>
                            <div class="mb-2 row">
                                <label class="col-lg-3 col-form-label" for="db_user"><?php echo $escape($text('USER')); ?> <span class="text-danger">*</span></label>
                                <div class="col-lg-9 col-xxl-8">
                                    <input class="form-control" type="text" value="<?php echo $escape($config_tmp['pms_db_user']); ?>" name="db_user" id="db_user">
                                    <div class="field-notice text-danger" rel="db_user"></div>
                                </div>
                            </div>
                            <div class="mb-2 row">
                                <label class="col-lg-3 col-form-label" for="db_pass"><?php echo $escape($text('PASSWORD')); ?></label>
                                <div class="col-lg-9 col-xxl-8">
                                    <input class="form-control" type="password" value="" name="db_pass" id="db_pass" autocomplete="new-password">
                                    <div class="field-notice text-danger" rel="db_pass"></div>
                                </div>
                            </div>

                            <div class="mb-3 mt-4 d-grid">
                                <button class="btn btn-secondary" type="submit" value="" name="install"><i class="fa-light fa-fw fa-rocket" aria-hidden="true"></i> <?php echo $escape($text('SETUP_INSTALL')); ?></button>
                            </div>

                            <?php
                        }else{ ?>

                            <br><a class="btn btn-secondary" href="module=login"><?php echo $escape($text('LOGIN')); ?></a>

                            <?php
                        } ?>
                    </div>

                    <footer class="text-center pb-3 pt-3 text-muted">
                        &copy; <a href="https://ivancarl.dev" target="_blank" rel="noopener">DevCarl</a> 2024-<?php echo date('Y'); ?> - <?php echo $escape($text('ALL_RIGHTS_RESERVED')); ?>
                    </footer>
                </form>
            </div>
        </div>
    </div>
    <script>
        $(function(){
            $('#db_name').bind('blur keyup', function(){
                if($('#db_user').val() === '') {
                    $('#db_user').val($(this).val());
                }
            });
            const fieldNotices = <?php echo json_encode((array) $field_notice, $jsonFlags); ?>;
            Object.keys(fieldNotices).forEach(function (field) {
                $('.field-notice').filter(function () {
                    return $(this).attr('rel') === field;
                }).text(String(fieldNotices[field]))
                    .fadeIn('slow')
                    .parent()
                    .addClass('error')
                    .find('.form-control, .form-select')
                    .addClass('is-invalid');
            });
        });
    </script>
</body>
