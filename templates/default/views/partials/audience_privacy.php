<?php

use DevCarl\Common\Services\AudienceMeasurement;
use DevCarl\Common\Utils\HtmlUtils;

//-----------------------------------
// The audience measurement in the privacy policy, after what the site really does (Settings › Audience): the tools,
// whether they wait for the consent of the visitor and, for Matomo when it runs without waiting, the box that lets
// the visitor object to it (opt-out of the Matomo tracker, kept in a cookie of the site). Each sentence is a text of
// the Texts module, which the site may change.

$audience = isset($privacyAudience) && $privacyAudience instanceof AudienceMeasurement ? $privacyAudience : AudienceMeasurement::current();
$google = $audience->google() !== '';
$matomo = $audience->matomo();
if (!$google && !$matomo) {
    return;
}
$audienceContext = $siteContext ?? DevCarl\Services\SiteContext::get();
$audienceText = static function (string $name, array $defaults) use ($audienceContext): string {
    return $audienceContext->text($name, $defaults);
};
$tools = [
    'google' => 'Google Analytics',
    'matomo' => 'Matomo',
    'both' => $audienceText('PRIVACY_AUDIENCE_TOOLS_BOTH', ['fr' => 'Google Analytics et Matomo', 'en' => 'Google Analytics and Matomo', 'ar' => 'Google Analytics وMatomo'])
];
// The tools that wait for the visitor, or that run at once on a site without the cookie banner.
$withConsent = $matomo && !$audience->matomoExempt() ? ($google ? 'both' : 'matomo') : ($google ? 'google' : '');
$paragraphs = [];
if ($withConsent !== '') {
    $sentence = $audience->banner()
        ? $audienceText('PRIVACY_AUDIENCE_CONSENT', [
            'fr' => 'Nous mesurons la fréquentation de ce site avec %s, seulement si vous acceptez les cookies statistiques. Vous pouvez changer d\'avis à tout moment avec le bouton « Cookies » en bas de page.',
            'en' => 'We measure the traffic of this website with %s, only if you accept the statistics cookies. You can change your mind at any time with the “Cookies” button at the bottom of the page.',
            'ar' => 'نقيس عدد زوار هذا الموقع باستخدام %s، فقط إذا قبلتم ملفات تعريف الارتباط الإحصائية. يمكنكم تغيير رأيكم في أي وقت عبر زر «ملفات تعريف الارتباط» أسفل الصفحة.'
        ])
        : $audienceText('PRIVACY_AUDIENCE_PLAIN', [
            'fr' => 'Nous mesurons la fréquentation de ce site avec %s.',
            'en' => 'We measure the traffic of this website with %s.',
            'ar' => 'نقيس عدد زوار هذا الموقع باستخدام %s.'
        ]);
    $paragraphs[] = str_replace('%s', $tools[$withConsent], $sentence);
}
if ($audience->matomoExempt()) {
    $paragraphs[] = $audienceText('PRIVACY_AUDIENCE_EXEMPT', [
        'fr' => 'Nous mesurons la fréquentation de ce site avec Matomo, réglé pour ne produire que des statistiques anonymes : votre adresse IP est tronquée, les données ne servent qu\'à ce site et ne sont ni croisées avec d\'autres ni transmises, les cookies de mesure, s\'il y en a, durent 13 mois au plus et les statistiques sont gardées 25 mois au plus. Cette mesure ne demande pas votre accord, mais vous pouvez vous y opposer ci-dessous.',
        'en' => 'We measure the traffic of this website with Matomo, set up to produce anonymous statistics only: your IP address is shortened, the data are used for this website alone and are never combined with other data or passed on, any measurement cookie lasts 13 months at most and the statistics are kept for 25 months at most. This measurement does not need your consent, but you can object to it below.',
        'ar' => 'نقيس عدد زوار هذا الموقع باستخدام Matomo، المضبوط لإنتاج إحصائيات مجهولة الهوية فقط: يُختصر عنوان IP الخاص بكم، وتُستخدم البيانات لهذا الموقع وحده دون دمجها مع بيانات أخرى أو نقلها، ولا تتجاوز مدة ملفات تعريف الارتباط الخاصة بالقياس، إن وُجدت، 13 شهرًا، وتُحفظ الإحصائيات 25 شهرًا على الأكثر. لا يتطلب هذا القياس موافقتكم، ولكن يمكنكم الاعتراض عليه أدناه.'
    ]);
} elseif ($audience->matomoOptOut()) {
    $paragraphs[] = $audienceText('PRIVACY_AUDIENCE_OBJECT', [
        'fr' => 'Vous pouvez vous opposer ci-dessous à la mesure de Matomo.',
        'en' => 'You can object to the Matomo measurement below.',
        'ar' => 'يمكنكم الاعتراض على قياس Matomo أدناه.'
    ]);
} ?>

<section class="privacy-audience" id="audience-measurement">
    <h2><?php echo HtmlUtils::escape($audienceText('PRIVACY_AUDIENCE_TITLE', ['fr' => 'Mesure d\'audience', 'en' => 'Audience measurement', 'ar' => 'قياس عدد الزوار'])); ?></h2>
    <?php foreach ($paragraphs as $paragraph) { ?>
        <p><?php echo HtmlUtils::escape($paragraph); ?></p>
    <?php }
    if ($audience->matomoOptOut()) {
        $optOutTexts = [
            'on' => $audienceText('PRIVACY_AUDIENCE_OPTOUT_ON', [
                'fr' => 'Vos visites sont comptées. Décochez la case pour qu\'elles ne le soient plus.',
                'en' => 'Your visits are counted. Untick the box to stop it.',
                'ar' => 'زياراتكم محتسبة. ألغوا تحديد المربع لإيقاف ذلك.'
            ]),
            'off' => $audienceText('PRIVACY_AUDIENCE_OPTOUT_OFF', [
                'fr' => 'Vos visites ne sont plus comptées dans ce navigateur.',
                'en' => 'Your visits are no longer counted in this browser.',
                'ar' => 'لم تعد زياراتكم تُحتسب في هذا المتصفح.'
            ]),
            'blocked' => $audienceText('PRIVACY_AUDIENCE_OPTOUT_BLOCKED', [
                'fr' => 'Votre navigateur bloque la mesure : vos visites ne sont pas comptées.',
                'en' => 'Your browser blocks the measurement: your visits are not counted.',
                'ar' => 'يحظر متصفحكم القياس: لا تُحتسب زياراتكم.'
            ])
        ]; ?>
        <div class="privacy-audience__optout" data-matomo-optout>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="matomo-optout" checked disabled>
                <label class="form-check-label" for="matomo-optout"><?php echo HtmlUtils::escape($audienceText('PRIVACY_AUDIENCE_OPTOUT_LABEL', [
                    'fr' => 'Compter mes visites dans les statistiques',
                    'en' => 'Include my visits in the statistics',
                    'ar' => 'احتساب زياراتي في الإحصائيات'
                ])); ?></label>
            </div>
            <p class="privacy-audience__status" aria-live="polite"></p>
        </div>
        <script>
            (function () {
                // The opt-out of the Matomo tracker the page loads: it keeps the choice in a cookie of this site.
                var box = document.getElementById('matomo-optout');
                var status = document.querySelector('[data-matomo-optout] .privacy-audience__status');
                var texts = <?php echo json_encode($optOutTexts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
                var ready = false;
                function show(counted) {
                    box.checked = counted;
                    status.textContent = counted ? texts.on : texts.off;
                }
                window._paq = window._paq || [];
                window._paq.push([function () {
                    var tracker = this;
                    ready = true;
                    box.disabled = false;
                    show(!tracker.isUserOptedOut());
                    box.addEventListener('change', function () {
                        window._paq.push([box.checked ? 'forgetUserOptOut' : 'optUserOut']);
                        show(box.checked);
                    });
                }]);
                // A blocker that stops the tracker also stops the measurement: the page says so.
                window.addEventListener('load', function () {
                    setTimeout(function () {
                        if (!ready) {
                            box.checked = false;
                            status.textContent = texts.blocked;
                        }
                    }, 3000);
                });
            })();
        </script>
    <?php } ?>
</section>
