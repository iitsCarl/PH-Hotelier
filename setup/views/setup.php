<?php

use DevCarl\Common\Utils\HtmlUtils;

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
    <style>
        #setup {
            border: 1px solid rgba(22, 36, 61, 0.08);
            border-radius: 1.25rem;
            box-shadow: 0 20px 50px rgba(15, 37, 87, 0.1) !important;
        }
        .setup-steps {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin: 0.5rem 0 1.75rem;
            padding: 0;
            list-style: none;
            position: relative;
        }
        .setup-steps::before {
            content: "";
            position: absolute;
            top: 18px;
            left: 16.66%;
            right: 16.66%;
            height: 2px;
            background: #e5eaf3;
            z-index: 0;
        }
        .setup-steps__progress {
            position: absolute;
            top: 18px;
            left: 16.66%;
            height: 2px;
            width: 0;
            background: #f59e2d;
            z-index: 1;
            transition: width 260ms ease;
        }
        .setup-steps > li {
            flex: 1;
            display: flex;
            justify-content: center;
        }
        .setup-step-ind {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.4rem;
            flex: 1;
            background: transparent;
            border: 0;
            padding: 0;
            cursor: default;
        }
        .setup-step-ind__num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 9999px;
            background: #ffffff;
            border: 2px solid #d7deeb;
            color: #6b768d;
            font-weight: 700;
            font-size: 0.9rem;
            transition: all 220ms ease;
        }
        .setup-step-ind__label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #6b768d;
            transition: color 220ms ease;
        }
        .setup-step-ind.is-active .setup-step-ind__num {
            background: #16243d;
            border-color: #16243d;
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(22, 36, 61, 0.24);
        }
        .setup-step-ind.is-active .setup-step-ind__label {
            color: #16243d;
            font-weight: 700;
        }
        .setup-step-ind.is-done {
            cursor: pointer;
        }
        .setup-step-ind.is-done .setup-step-ind__num {
            background: #f59e2d;
            border-color: #f59e2d;
            color: #ffffff;
        }
        .setup-step-ind.is-done .setup-step-ind__label {
            color: #b45309;
        }
        .setup-pane {
            display: none;
        }
        .setup-pane.is-active {
            display: block;
            animation: setupPaneIn 220ms ease-out;
        }
        @keyframes setupPaneIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .setup-pane__title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #16243d;
            margin-bottom: 0.2rem;
        }
        .setup-pane__desc {
            font-size: 0.9rem;
            color: #6b768d;
            margin-bottom: 1.25rem;
        }
        .setup-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-top: 1.75rem;
            padding-top: 1.25rem;
            border-top: 1px solid #eef1f7;
        }
        .setup-nav .btn {
            min-width: 120px;
            border-radius: 9999px;
            font-weight: 600;
            padding: 0.65rem 1.4rem;
        }
        .setup-btn-next {
            background: #16243d !important;
            border-color: #16243d !important;
            color: #ffffff !important;
        }
        .setup-btn-next:hover {
            background: #223557 !important;
            border-color: #223557 !important;
        }
        .setup-btn-install {
            background: #f59e2d !important;
            border-color: #f59e2d !important;
            color: #ffffff !important;
            box-shadow: 0 8px 20px rgba(245, 158, 45, 0.3);
        }
        .setup-btn-install:hover {
            background: #d97706 !important;
            border-color: #d97706 !important;
        }
    </style>

    <div id="overlay"><div class="loader"></div></div>
    <div class="container">
        <div class="row justify-content-center min-vh-100 py-3 py-sm-5 align-items-center">
            <div class="col-sm-10 col-md-9 col-lg-8 col-xl-7">
                <form id="form" class="form-horizontal" role="form" action="module=setup&amp;action=install&amp;lang=<?php echo $escape($language); ?>" method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $escape($csrf_token); ?>">
                    <div id="setup" class="card pt-4 pb-4 px-3 px-sm-5 shadow-sm">

                        <?php
                        // On a phone or a tablet, the logo above the welcome: beside it, the title left the card. ?>
                        <div class="mb-3 d-lg-flex align-items-center text-center text-lg-start">
                            <div>
                                <img src="assets/images/logo-admin.png" alt="PH Hotelier" class="gogo-brand-logo me-lg-4 mt-2">
                            </div>
                            <div class="mt-2">
                                <h1 class="mb-1"><?php echo $escape($text('SETUP_WELCOME')); ?></h1>
                                <p class="mb-0 text-muted"><?php echo $escape($text('SETUP_INTRO')); ?></p>
                            </div>
                        </div>

                        <div class="alert-container">
                            <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                            <div class="alert alert-info alert-dismissible fade show" role="alert"></div>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
                        </div>

                        <?php
                        if (!$installed) { ?>

                            <ol class="setup-steps" aria-label="Setup steps">
                                <div class="setup-steps__progress" id="setup-progress"></div>
                                <li>
                                    <button type="button" class="setup-step-ind is-active" data-step-ind="1">
                                        <span class="setup-step-ind__num">1</span>
                                        <span class="setup-step-ind__label">Site Details</span>
                                    </button>
                                </li>
                                <li>
                                    <button type="button" class="setup-step-ind" data-step-ind="2">
                                        <span class="setup-step-ind__num">2</span>
                                        <span class="setup-step-ind__label">Admin Account</span>
                                    </button>
                                </li>
                                <li>
                                    <button type="button" class="setup-step-ind" data-step-ind="3">
                                        <span class="setup-step-ind__num">3</span>
                                        <span class="setup-step-ind__label">Database</span>
                                    </button>
                                </li>
                            </ol>

                            <!-- Step 1: Site Details -->
                            <section class="setup-pane is-active" data-step-pane="1">
                                <h2 class="setup-pane__title">Site Details</h2>
                                <p class="setup-pane__desc">Configure your hotel name, public address, and contact e-mail.</p>

                                <div class="mb-3 row">
                                    <label class="col-lg-3 col-form-label" for="site_title"><?php echo $escape($text('SITE_TITLE')); ?></label>
                                    <div class="col-lg-9">
                                        <input class="form-control" type="text" value="<?php echo $escape($config_tmp['pms_site_title']); ?>" name="site_title" id="site_title" placeholder="PH Hotelier">
                                        <div class="field-notice text-danger" rel="site_title"></div>
                                    </div>
                                </div>

                                <div class="mb-3 row">
                                    <label class="col-lg-3 col-form-label" for="canonical_url"><?php echo $escape($text('CANONICAL_URL')); ?> <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <input class="form-control" type="url" value="<?php echo $escape($config_tmp['pms_canonical_url'] ?? ''); ?>" name="canonical_url" id="canonical_url" required aria-describedby="canonical_url_notice">
                                        <div class="field-notice text-danger" rel="canonical_url"></div>
                                        <div class="form-text text-muted" id="canonical_url_notice"><?php echo $escape($text('CANONICAL_URL_NOTICE')); ?></div>
                                    </div>
                                </div>

                                <div class="mb-2 row">
                                    <label class="col-lg-3 col-form-label" for="email"><?php echo $escape($text('EMAIL')); ?></label>
                                    <div class="col-lg-9">
                                        <input class="form-control" type="email" value="<?php echo $escape($config_tmp['pms_email']); ?>" name="email" id="email" placeholder="hello@yourhotel.com">
                                        <div class="field-notice text-danger" rel="email"></div>
                                    </div>
                                </div>
                            </section>

                            <!-- Step 2: Administrator Account -->
                            <section class="setup-pane" data-step-pane="2">
                                <h2 class="setup-pane__title">Administrator Account</h2>
                                <p class="setup-pane__desc">Create the login credentials you will use to manage PH Hotelier.</p>

                                <div class="mb-3 row">
                                    <label class="col-lg-3 col-form-label" for="user"><?php echo $escape($text('USERNAME')); ?> <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <input class="form-control" type="text" value="<?php echo $escape($user_data['login']); ?>" name="user" id="user" required autocomplete="username">
                                        <div class="field-notice text-danger" rel="user"></div>
                                    </div>
                                </div>

                                <div class="mb-2 row">
                                    <label class="col-lg-3 col-form-label" for="password"><?php echo $escape($text('PASSWORD')); ?> <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <div class="input-group">
                                                    <input type="password" class="form-control pr-password" value="" name="password" id="password" placeholder="<?php echo $escape($text('PASSWORD_NOTICE')); ?>" autocomplete="new-password" minlength="12" data-password-rule="<?php echo $escape($text('PASSWORD_NOTICE')); ?>">
                                                    <button type="button" class="input-group-text toggle-password" aria-label="<?php echo $escape($text('SHOW_PASSWORD')); ?>" data-hide-label="<?php echo $escape($text('HIDE_PASSWORD')); ?>"></button>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <input class="form-control" type="password" value="" name="password2" id="password2" placeholder="<?php echo $escape($text('PASSWORD_CONFIRM')); ?>" aria-label="<?php echo $escape($text('PASSWORD_CONFIRM')); ?>" autocomplete="new-password" minlength="12">
                                            </div>
                                        </div>
                                        <div class="field-notice text-danger" rel="password"></div>
                                    </div>
                                </div>
                            </section>

                            <!-- Step 3: Database Connection -->
                            <section class="setup-pane" data-step-pane="3">
                                <h2 class="setup-pane__title">Database Connection</h2>
                                <p class="setup-pane__desc">Connect PH Hotelier to your MySQL or MariaDB database.</p>

                                <div class="mb-3 row">
                                    <label class="col-lg-3 col-form-label" for="db_name"><?php echo $escape($text('NAME')); ?> <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <input class="form-control" type="text" value="<?php echo $escape($config_tmp['pms_db_name']); ?>" name="db_name" id="db_name" required>
                                        <div class="field-notice text-danger" rel="db_name"></div>
                                    </div>
                                </div>
                                <div class="mb-3 row">
                                    <label class="col-lg-3 col-form-label" for="db_host"><?php echo $escape($text('HOST')); ?> <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <input class="form-control" type="text" value="<?php echo $escape($config_tmp['pms_db_host']); ?>" name="db_host" id="db_host" required>
                                        <div class="field-notice text-danger" rel="db_host"></div>
                                    </div>
                                </div>
                                <div class="mb-3 row">
                                    <label class="col-lg-3 col-form-label" for="db_port"><?php echo $escape($text('PORT')); ?> <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <input class="form-control" type="text" value="<?php echo $escape($config_tmp['pms_db_port']); ?>" name="db_port" id="db_port" required>
                                        <div class="field-notice text-danger" rel="db_port"></div>
                                    </div>
                                </div>
                                <div class="mb-3 row">
                                    <label class="col-lg-3 col-form-label" for="db_user"><?php echo $escape($text('USER')); ?> <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <input class="form-control" type="text" value="<?php echo $escape($config_tmp['pms_db_user']); ?>" name="db_user" id="db_user" required>
                                        <div class="field-notice text-danger" rel="db_user"></div>
                                    </div>
                                </div>
                                <div class="mb-2 row">
                                    <label class="col-lg-3 col-form-label" for="db_pass"><?php echo $escape($text('PASSWORD')); ?></label>
                                    <div class="col-lg-9">
                                        <input class="form-control" type="password" value="" name="db_pass" id="db_pass" autocomplete="new-password" placeholder="Optional for local root">
                                        <div class="field-notice text-danger" rel="db_pass"></div>
                                    </div>
                                </div>
                            </section>

                            <div class="setup-nav">
                                <button type="button" class="btn btn-outline-secondary" id="setup-prev" style="visibility: hidden;">
                                    <i class="fa-light fa-arrow-left me-1" aria-hidden="true"></i> Back
                                </button>
                                <div class="ms-auto d-flex gap-2">
                                    <button type="button" class="btn setup-btn-next" id="setup-next">
                                        Next <i class="fa-light fa-arrow-right ms-1" aria-hidden="true"></i>
                                    </button>
                                    <button class="btn setup-btn-install d-none" type="submit" value="" name="install" id="setup-submit">
                                        <i class="fa-light fa-fw fa-rocket me-1" aria-hidden="true"></i> <?php echo $escape($text('SETUP_INSTALL')); ?>
                                    </button>
                                </div>
                            </div>

                            <?php
                        } else { ?>

                            <div class="mt-3">
                                <a class="btn setup-btn-next rounded-pill px-4" href="module=login"><?php echo $escape($text('LOGIN')); ?></a>
                            </div>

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
        $(function () {
            var currentStep = 1;
            var totalSteps = 3;
            var stepFields = {
                1: ['site_title', 'canonical_url', 'email'],
                2: ['user', 'password', 'password2'],
                3: ['db_name', 'db_host', 'db_port', 'db_user', 'db_pass']
            };

            function clearError(field) {
                $('.field-notice[rel="' + field + '"]').text('').hide();
                $('#' + field).removeClass('is-invalid');
                if (field === 'password') {
                    $('#password2').removeClass('is-invalid');
                }
            }

            function showError(field, msg) {
                $('.field-notice[rel="' + field + '"]').text(msg).fadeIn(150);
                $('#' + field).addClass('is-invalid');
            }

            function updateProgress() {
                var pct = ((currentStep - 1) / (totalSteps - 1)) * 66.666;
                $('#setup-progress').css('width', pct + '%');
            }

            function goToStep(step) {
                currentStep = Math.max(1, Math.min(totalSteps, step));
                $('.setup-pane').removeClass('is-active');
                $('.setup-pane[data-step-pane="' + currentStep + '"]').addClass('is-active');

                $('.setup-step-ind').each(function () {
                    var s = parseInt($(this).attr('data-step-ind'), 10);
                    $(this).toggleClass('is-active', s === currentStep);
                    $(this).toggleClass('is-done', s < currentStep);
                    $(this).find('.setup-step-ind__num').html(s < currentStep ? '<i class="fa-light fa-check"></i>' : String(s));
                });

                $('#setup-prev').css('visibility', currentStep > 1 ? 'visible' : 'hidden');
                $('#setup-next').toggleClass('d-none', currentStep === totalSteps);
                $('#setup-submit').toggleClass('d-none', currentStep < totalSteps);

                updateProgress();
            }

            function validateStep(step) {
                var ok = true;
                (stepFields[step] || []).forEach(clearError);

                if (step === 1) {
                    var url = $.trim($('#canonical_url').val());
                    if (!url || !/^https?:\/\/.+/i.test(url)) {
                        showError('canonical_url', 'Please enter a valid public site URL (including http:// or https://).');
                        ok = false;
                    }
                    var email = $.trim($('#email').val());
                    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                        showError('email', 'Please enter a valid e-mail address.');
                        ok = false;
                    }
                } else if (step === 2) {
                    var user = $.trim($('#user').val());
                    if (!user) {
                        showError('user', 'Please enter an administrator username.');
                        ok = false;
                    }
                    var p1 = $('#password').val();
                    var p2 = $('#password2').val();
                    if (!p1 || p1.length < 12) {
                        showError('password', 'Password must be at least 12 characters long.');
                        ok = false;
                    } else if (p1 !== p2) {
                        showError('password', 'Passwords do not match.');
                        $('#password2').addClass('is-invalid');
                        ok = false;
                    }
                } else if (step === 3) {
                    ['db_name', 'db_host', 'db_port', 'db_user'].forEach(function (f) {
                        if (!$.trim($('#' + f).val())) {
                            showError(f, 'This field is required.');
                            ok = false;
                        }
                    });
                }
                return ok;
            }

            $('#setup-next').on('click', function () {
                if (validateStep(currentStep)) {
                    goToStep(currentStep + 1);
                }
            });

            $('#setup-prev').on('click', function () {
                goToStep(currentStep - 1);
            });

            $('.setup-step-ind').on('click', function () {
                var target = parseInt($(this).attr('data-step-ind'), 10);
                if (target < currentStep) {
                    goToStep(target);
                }
            });

            $('#form').on('keydown', 'input', function (e) {
                if (e.key === 'Enter' && currentStep < totalSteps) {
                    e.preventDefault();
                    $('#setup-next').trigger('click');
                }
            });

            $('#form').on('submit', function (e) {
                if (!validateStep(3)) {
                    e.preventDefault();
                }
            });

            $('#db_name').on('blur keyup', function () {
                if ($('#db_user').val() === '') {
                    $('#db_user').val($(this).val());
                }
            });

            $(window).on('resize', updateProgress);

            var fieldNotices = <?php echo json_encode((array) $field_notice, $jsonFlags); ?>;
            var errorKeys = Object.keys(fieldNotices);
            errorKeys.forEach(function (field) {
                $('.field-notice').filter(function () {
                    return $(this).attr('rel') === field;
                }).text(String(fieldNotices[field]))
                    .fadeIn('slow')
                    .parent()
                    .addClass('error')
                    .find('.form-control, .form-select')
                    .addClass('is-invalid');
            });

            // Jump straight to the first step containing a server-side validation error.
            var firstErrorStep = 1;
            if (errorKeys.length) {
                for (var s = 1; s <= totalSteps; s++) {
                    if (stepFields[s].some(function (f) { return errorKeys.indexOf(f) !== -1; })) {
                        firstErrorStep = s;
                        break;
                    }
                }
                goToStep(firstErrorStep);
            } else {
                goToStep(1);
            }
        });
    </script>
</body>
