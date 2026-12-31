<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Common\Utils\UrlUtils;

$mapLocations = [];
foreach ($locations as $location) {
    $mapLocations[] = [
        (string) $location->name,
        (string) $location->address,
        is_numeric($location->lat) ? (float) $location->lat : null,
        is_numeric($location->lng) ? (float) $location->lng : null
    ];
}

$contactPhone = defined('PMS_PHONE') ? trim((string) PMS_PHONE) : '';
$contactMobile = defined('PMS_MOBILE') ? trim((string) PMS_MOBILE) : '';
$contactEmail = defined('PMS_EMAIL') ? trim((string) PMS_EMAIL) : '';
$contactAddress = defined('PMS_ADDRESS') ? trim((string) PMS_ADDRESS) : '';
$contactOwner = defined('PMS_OWNER') ? trim((string) PMS_OWNER) : '';
$contactSocials = is_array($siteContext->socials ?? null) ? $siteContext->socials : [];
$hasContactDetails = $contactPhone !== '' || $contactMobile !== '' || $contactEmail !== '' || $contactAddress !== '' || $contactSocials !== [];

$hasServerSuccess = !empty($msg_success);
$hasServerError = !empty($msg_error);
$fieldNotices = is_array($field_notice ?? null) ? $field_notice : [];
?>
<section id="page" class="mr-contact-page">

    <?php
    require_once UrlUtils::getFromTemplate('views/partials/page_header.php', false);

    //-----------------------------------
    // Widgets before the main content
    $myPage->renderWidgets('main_before'); ?>

    <div class="content section-padding mr-contact-section">
        <div class="container">

            <?php if (!empty($myPage->text)) { ?>
                <div class="mr-contact-intro text-center"><?php echo $myPage->text; ?></div>
            <?php } ?>

            <div class="mr-contact-shell<?php echo $hasContactDetails ? '' : ' is-single'; ?>">

                <?php if ($hasContactDetails) { ?>
                    <aside class="mr-contact-info" itemscope itemtype="https://schema.org/Hotel">
                        <?php if ($contactOwner !== '') { ?>
                            <meta itemprop="name" content="<?php echo HtmlUtils::escape($contactOwner); ?>">
                        <?php } ?>

                        <div class="mr-contact-info__top">
                            <span class="mr-contact-eyebrow">Concierge &amp; Reservations</span>
                            <h2 class="mr-contact-info__title">We&rsquo;d love to hear from you</h2>
                            <p class="mr-contact-info__lead">
                                Have a question about our rooms, upcoming stays, private events, or special requests? Our team is ready to assist you.
                            </p>
                        </div>

                        <div class="mr-contact-items">
                            <?php if ($contactPhone !== '' || $contactMobile !== '') { ?>
                                <div class="mr-contact-item">
                                    <span class="mr-contact-item__icon" aria-hidden="true">
                                        <i class="fa-light fa-phone"></i>
                                    </span>
                                    <div class="mr-contact-item__body">
                                        <span class="mr-contact-item__label">Phone</span>
                                        <?php if ($contactPhone !== '') { ?>
                                            <a href="tel:<?php echo HtmlUtils::escape(preg_replace('/[^0-9+]/', '', $contactPhone)); ?>" class="mr-contact-item__value" itemprop="telephone" dir="ltr"><?php echo HtmlUtils::escape($contactPhone); ?></a>
                                        <?php } ?>
                                        <?php if ($contactMobile !== '' && $contactMobile !== $contactPhone) { ?>
                                            <a href="tel:<?php echo HtmlUtils::escape(preg_replace('/[^0-9+]/', '', $contactMobile)); ?>" class="mr-contact-item__value" itemprop="telephone" dir="ltr"><?php echo HtmlUtils::escape($contactMobile); ?></a>
                                        <?php } ?>
                                    </div>
                                </div>
                            <?php } ?>

                            <?php if ($contactEmail !== '') { ?>
                                <div class="mr-contact-item">
                                    <span class="mr-contact-item__icon" aria-hidden="true">
                                        <i class="fa-light fa-envelope"></i>
                                    </span>
                                    <div class="mr-contact-item__body">
                                        <span class="mr-contact-item__label">Email</span>
                                        <a href="<?php echo HtmlUtils::url('mailto:' . $contactEmail); ?>" class="mr-contact-item__value" itemprop="email" dir="ltr"><?php echo HtmlUtils::escape($contactEmail); ?></a>
                                    </div>
                                </div>
                            <?php } ?>

                            <?php if ($contactAddress !== '') { ?>
                                <div class="mr-contact-item">
                                    <span class="mr-contact-item__icon" aria-hidden="true">
                                        <i class="fa-light fa-location-dot"></i>
                                    </span>
                                    <div class="mr-contact-item__body">
                                        <span class="mr-contact-item__label">Location</span>
                                        <span class="mr-contact-item__value" itemprop="address"><?php echo nl2br(HtmlUtils::escape($contactAddress)); ?></span>
                                    </div>
                                </div>
                            <?php } ?>

                            <div class="mr-contact-item">
                                <span class="mr-contact-item__icon" aria-hidden="true">
                                    <i class="fa-light fa-clock"></i>
                                </span>
                                <div class="mr-contact-item__body">
                                    <span class="mr-contact-item__label">Front Desk</span>
                                    <span class="mr-contact-item__value">Open 24/7 for check-in &amp; guest assistance</span>
                                </div>
                            </div>
                        </div>

                        <div class="mr-contact-info__foot">
                            <?php if ($contactSocials !== []) { ?>
                                <div class="mr-contact-socials">
                                    <?php foreach ($contactSocials as $s) { ?>
                                        <a href="<?php echo HtmlUtils::url($s['url']); ?>" target="_blank" rel="noopener noreferrer" class="mr-contact-social" aria-label="<?php echo HtmlUtils::escape($s['type']); ?>" title="<?php echo HtmlUtils::escape(ucfirst((string) $s['type'])); ?>">
                                            <i class="fa-brands fa-<?php echo HtmlUtils::classNames($s['type']); ?>" aria-hidden="true"></i>
                                        </a>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                            <div class="mr-contact-note">
                                <i class="fa-light fa-circle-check" aria-hidden="true"></i>
                                <span>Typical reply within a few hours</span>
                            </div>
                        </div>
                    </aside>
                <?php } ?>

                <div class="mr-contact-card">
                    <div class="mr-contact-card__head">
                        <h3 class="mr-contact-card__title">Send us a message</h3>
                        <p class="mr-contact-card__sub">Share a few details below and we&rsquo;ll get back to you promptly.</p>
                    </div>

                    <form method="post" action="<?php echo HtmlUtils::url($myPage->path); ?>" class="mr-contact-form">
                        <input type="hidden" name="csrf_token" value="<?php echo HtmlUtils::escape($csrf_token); ?>">
                        <input type="hidden" name="captchaHoney" value="" class="hide">

                        <div class="alert alert-success mr-contact-alert"<?php echo $hasServerSuccess ? '' : ' style="display:none;"'; ?>>
                            <?php if ($hasServerSuccess) { ?>
                                <i class="fa-light fa-circle-check me-2" aria-hidden="true"></i><?php echo HtmlUtils::escape($msg_success); ?>
                            <?php } ?>
                        </div>
                        <div class="alert alert-danger mr-contact-alert"<?php echo $hasServerError ? '' : ' style="display:none;"'; ?>>
                            <?php if ($hasServerError) { ?>
                                <i class="fa-light fa-circle-exclamation me-2" aria-hidden="true"></i><?php echo HtmlUtils::escape($msg_error); ?>
                            <?php } ?>
                        </div>

                        <div class="row g-3 g-md-4">
                            <div class="col-md-6">
                                <div class="mr-field">
                                    <label for="contact-name" class="mr-field__label">
                                        <i class="fa-light fa-user" aria-hidden="true"></i>
                                        <span>Full name <span class="mr-req">*</span></span>
                                    </label>
                                    <input
                                        type="text"
                                        id="contact-name"
                                        class="form-control mr-field__input<?php echo !empty($fieldNotices['name']) ? ' is-invalid' : ''; ?>"
                                        name="name"
                                        value="<?php echo htmlspecialchars($contactForm->name, ENT_QUOTES, 'UTF-8'); ?>"
                                        placeholder="e.g. Juan Dela Cruz"
                                        autocomplete="name"
                                    >
                                    <div class="field-notice" rel="name"<?php echo !empty($fieldNotices['name']) ? ' style="display:block;"' : ''; ?>><?php echo !empty($fieldNotices['name']) ? HtmlUtils::escape($fieldNotices['name']) : ''; ?></div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mr-field">
                                    <label for="contact-email" class="mr-field__label">
                                        <i class="fa-light fa-envelope" aria-hidden="true"></i>
                                        <span><?php echo HtmlUtils::escape($siteContext->texts['EMAIL'] ?? 'Email'); ?> <span class="mr-req">*</span></span>
                                    </label>
                                    <input
                                        type="email"
                                        id="contact-email"
                                        class="form-control mr-field__input<?php echo !empty($fieldNotices['email']) ? ' is-invalid' : ''; ?>"
                                        name="email"
                                        value="<?php echo htmlspecialchars($contactForm->email, ENT_QUOTES, 'UTF-8'); ?>"
                                        placeholder="you@example.com"
                                        autocomplete="email"
                                    >
                                    <div class="field-notice" rel="email"<?php echo !empty($fieldNotices['email']) ? ' style="display:block;"' : ''; ?>><?php echo !empty($fieldNotices['email']) ? HtmlUtils::escape($fieldNotices['email']) : ''; ?></div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mr-field">
                                    <label for="contact-phone" class="mr-field__label">
                                        <i class="fa-light fa-phone" aria-hidden="true"></i>
                                        <span><?php echo HtmlUtils::escape($siteContext->texts['PHONE'] ?? 'Phone'); ?></span>
                                    </label>
                                    <input
                                        type="tel"
                                        id="contact-phone"
                                        class="form-control mr-field__input<?php echo !empty($fieldNotices['phone']) ? ' is-invalid' : ''; ?>"
                                        name="phone"
                                        value="<?php echo htmlspecialchars($contactForm->phone, ENT_QUOTES, 'UTF-8'); ?>"
                                        placeholder="+63 9XX XXX XXXX"
                                        autocomplete="tel"
                                    >
                                    <div class="field-notice" rel="phone"<?php echo !empty($fieldNotices['phone']) ? ' style="display:block;"' : ''; ?>><?php echo !empty($fieldNotices['phone']) ? HtmlUtils::escape($fieldNotices['phone']) : ''; ?></div>
                                </div>
                            </div>

                            <?php
                            $subjectOptions = [
                                'Room Reservation & Availability',
                                'Modify or Cancel a Booking',
                                'Wedding, Conference or Event Venue',
                                'Dining & Restaurant Inquiry',
                                'Group or Corporate Rates',
                                'Airport Transfer & Special Requests',
                                'Feedback or Compliment',
                            ];
                            $currentSubject = trim((string) ($contactForm->subject ?? ''));
                            $isOtherSubject = $currentSubject !== '' && !in_array($currentSubject, $subjectOptions, true);
                            ?>
                            <div class="col-md-6">
                                <div class="mr-field">
                                    <label for="contact-subject-select" class="mr-field__label">
                                        <i class="fa-light fa-tag" aria-hidden="true"></i>
                                        <span><?php echo HtmlUtils::escape($siteContext->texts['SUBJECT'] ?? 'Subject'); ?></span>
                                    </label>
                                    <select
                                        id="contact-subject-select"
                                        class="form-select mr-field__input<?php echo !empty($fieldNotices['subject']) ? ' is-invalid' : ''; ?>"
                                    >
                                        <option value=""><?php echo HtmlUtils::escape('Select an inquiry type...'); ?></option>
                                        <?php foreach ($subjectOptions as $opt): ?>
                                            <option value="<?php echo HtmlUtils::escape($opt); ?>"<?php echo $currentSubject === $opt ? ' selected' : ''; ?>><?php echo HtmlUtils::escape($opt); ?></option>
                                        <?php endforeach; ?>
                                        <option value="__other__"<?php echo $isOtherSubject ? ' selected' : ''; ?>>Other</option>
                                    </select>
                                    <input
                                        type="hidden"
                                        id="contact-subject"
                                        name="subject"
                                        value="<?php echo htmlspecialchars($currentSubject, ENT_QUOTES, 'UTF-8'); ?>"
                                    >
                                    <div class="field-notice" rel="subject"<?php echo !empty($fieldNotices['subject']) ? ' style="display:block;"' : ''; ?>><?php echo !empty($fieldNotices['subject']) ? HtmlUtils::escape($fieldNotices['subject']) : ''; ?></div>
                                </div>
                            </div>

                            <div class="col-12" id="contact-subject-other-wrap"<?php echo $isOtherSubject ? '' : ' style="display:none;"'; ?>>
                                <div class="mr-field">
                                    <label for="contact-subject-other" class="mr-field__label">
                                        <i class="fa-light fa-pen" aria-hidden="true"></i>
                                        <span>Specify your inquiry <span class="mr-req">*</span></span>
                                    </label>
                                    <input
                                        type="text"
                                        id="contact-subject-other"
                                        class="form-control mr-field__input"
                                        value="<?php echo $isOtherSubject ? htmlspecialchars($currentSubject, ENT_QUOTES, 'UTF-8') : ''; ?>"
                                        placeholder="Please tell us what kind of inquiry you have..."
                                        maxlength="180"
                                        <?php echo $isOtherSubject ? 'required' : ''; ?>
                                    >
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="mr-field">
                                    <label for="contact-address" class="mr-field__label">
                                        <i class="fa-light fa-location-dot" aria-hidden="true"></i>
                                        <span>Address <span class="mr-opt">(optional)</span></span>
                                    </label>
                                    <textarea
                                        id="contact-address"
                                        class="form-control mr-field__input mr-field__input--compact<?php echo !empty($fieldNotices['address']) ? ' is-invalid' : ''; ?>"
                                        name="address"
                                        rows="1"
                                        placeholder="Street, city, postal code"
                                    ><?php echo htmlspecialchars($contactForm->address, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                    <div class="field-notice" rel="address"<?php echo !empty($fieldNotices['address']) ? ' style="display:block;"' : ''; ?>><?php echo !empty($fieldNotices['address']) ? HtmlUtils::escape($fieldNotices['address']) : ''; ?></div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="mr-field">
                                    <label for="contact-msg" class="mr-field__label">
                                        <i class="fa-light fa-comments" aria-hidden="true"></i>
                                        <span><?php echo HtmlUtils::escape($siteContext->texts['MESSAGE'] ?? 'Message'); ?> <span class="mr-req">*</span></span>
                                    </label>
                                    <textarea
                                        id="contact-msg"
                                        class="form-control mr-field__input mr-field__textarea<?php echo !empty($fieldNotices['msg']) ? ' is-invalid' : ''; ?>"
                                        name="msg"
                                        rows="4"
                                        placeholder="Tell us about your preferred dates, number of guests, or how we can help..."
                                    ><?php echo htmlspecialchars($contactForm->msg, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                    <div class="field-notice" rel="msg"<?php echo !empty($fieldNotices['msg']) ? ' style="display:block;"' : ''; ?>><?php echo !empty($fieldNotices['msg']) ? HtmlUtils::escape($fieldNotices['msg']) : ''; ?></div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="mr-contact-consent">
                                    <div class="form-check mb-0">
                                        <input
                                            class="form-check-input mr-contact-check"
                                            type="checkbox"
                                            id="contact-privacy-agreement"
                                            name="privacy_agreement"
                                            value="1"<?php if ($contactForm->privacy_agreement) echo ' checked="checked"'; ?>
                                        >
                                        <label class="form-check-label" for="contact-privacy-agreement"><?php echo $siteContext->linkPrivacyPolicy(HtmlUtils::sanitizeRichText($siteContext->texts['PRIVACY_POLICY_AGREEMENT'] ?? '')); ?></label>
                                    </div>
                                    <div class="field-notice" rel="privacy_agreement"<?php echo !empty($fieldNotices['privacy_agreement']) ? ' style="display:block;"' : ''; ?>><?php echo !empty($fieldNotices['privacy_agreement']) ? HtmlUtils::escape($fieldNotices['privacy_agreement']) : ''; ?></div>
                                </div>
                            </div>

                            <input type="hidden" id="g-recaptcha-response" name="g-recaptcha-response">
                            <?php echo \DevCarl\Common\Services\ProofOfWork::field(); ?>
                            <div class="col-12">
                                <div class="field-notice" rel="captcha"<?php echo !empty($fieldNotices['captcha']) ? ' style="display:block;"' : ''; ?>><?php echo !empty($fieldNotices['captcha']) ? HtmlUtils::escape($fieldNotices['captcha']) : ''; ?></div>
                            </div>

                            <div class="col-12">
                                <div class="mr-contact-actions">
                                    <span class="mr-contact-req-note">
                                        <span class="mr-req">*</span> <?php echo HtmlUtils::escape($siteContext->texts['REQUIRED_FIELD'] ?? 'Required field'); ?>
                                    </span>
                                    <button type="submit" class="btn mr-contact-submit" name="send" value="1">
                                        <i class="fa-light fa-paper-plane" aria-hidden="true"></i>
                                        <span><?php echo HtmlUtils::escape($siteContext->texts['SEND'] ?? 'Send message'); ?></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

            </div>

            <?php if (!empty($locations) && PMS_GMAPS_API_KEY) { ?>
                <div class="mr-contact-map-card">
                    <div id="contact-map-wrap"></div>
                    <div id="map-marker"></div>
                </div>
            <?php } ?>

        </div>
    </div>
</section>

<script>
    const pms_locations = <?php echo json_encode($mapLocations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    (function () {
        var selectEl = document.getElementById('contact-subject-select');
        var otherWrap = document.getElementById('contact-subject-other-wrap');
        var otherInput = document.getElementById('contact-subject-other');
        var hiddenInput = document.getElementById('contact-subject');
        if (!selectEl || !otherWrap || !otherInput || !hiddenInput) return;

        var form = selectEl.closest('form');

        function syncSubject() {
            if (selectEl.value === '__other__') {
                otherWrap.style.display = '';
                otherInput.required = true;
                hiddenInput.value = otherInput.value.trim();
            } else {
                otherWrap.style.display = 'none';
                otherInput.required = false;
                otherInput.setCustomValidity('');
                hiddenInput.value = selectEl.value;
            }
        }

        selectEl.addEventListener('change', function () {
            syncSubject();
            if (selectEl.value === '__other__') {
                otherInput.focus();
            }
        });

        otherInput.addEventListener('input', function () {
            otherInput.setCustomValidity('');
            if (selectEl.value === '__other__') {
                hiddenInput.value = otherInput.value.trim();
            }
        });

        if (form) {
            form.addEventListener('submit', function (e) {
                syncSubject();
                if (selectEl.value === '__other__' && otherInput.value.trim() === '') {
                    otherInput.setCustomValidity('Please specify the type of inquiry.');
                    otherInput.reportValidity();
                    e.preventDefault();
                }
            });
        }

        syncSubject();
    })();
</script>
