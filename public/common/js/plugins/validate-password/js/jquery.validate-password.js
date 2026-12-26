/*
 * jQuery Minimun Password Requirements 1.1
 * http://elationbase.com
 * Copyright 2014, elationbase
 * Check Minimun Password Requirements
 * Free to use under the MIT license.
 * http://www.opensource.org/licenses/mit-license.php
 *
 * DevCarl CMS: the box shows only the rule the server enforces, the length of
 * the password, and the script writes no words. The page gives the rule in
 * the language of the site, in the data-password-rule attribute of the field
 * (no attribute, no box). The length is the minlength of the field, else the
 * numCharacters option. While the box shows, it describes the field
 * (aria-describedby), so that screen readers read the rule with it.
 */

(function($){
    // Number of the fields with a box: each rule has an id of its own.
    var ruleCount = 0;

    $.fn.extend({
        passwordRequirements: function(options) {

            var o = $.extend({
                numCharacters: 12,
                style: 'light', // light or dark
                fadeTime: 300 // fade in and out, in milliseconds
            }, options);

            return this.each(function() {
                var $field = $(this),
                    rule = $field.attr('data-password-rule') || '',
                    minLength = parseInt($field.attr('minlength'), 10) || o.numCharacters,
                    $box = null;

                if (rule === '') {
                    return;
                }
                var ruleId = 'pr-rule-' + (++ruleCount);

                // The rule describes the field while it shows, beside the descriptions the field already has.
                var describe = function (shown) {
                    var ids = $.grep(($field.attr('aria-describedby') || '').split(/\s+/), function (id) {
                        return id !== '' && id !== ruleId;
                    });
                    if (shown) {
                        ids.push(ruleId);
                    }
                    if (ids.length) {
                        $field.attr('aria-describedby', ids.join(' '));
                    } else {
                        $field.removeAttr('aria-describedby');
                    }
                };

                // The box of this field, under it.
                var showBox = function () {
                    if ($box === null) {
                        $box = $('<div id="pr-box"><i></i><div id="pr-box-inner"><p></p></div></div>');
                        $box.find('p').attr('id', ruleId).text(rule);
                        $box.addClass(o.style).appendTo('body');
                        $box.css({
                            top: $field.offset().top + $field.innerHeight(),
                            left: $field.offset().left
                        }).fadeIn(o.fadeTime);
                        describe(true);
                    }
                };
                var hideBox = function () {
                    if ($box !== null) {
                        describe(false);
                        // The box that fades out leaves its id to the next one.
                        var $leaving = $box.find('p').removeAttr('id').end();
                        $box = null;
                        $leaving.stop(true).fadeOut(o.fadeTime, function () {
                            $leaving.remove();
                        });
                    }
                };
                // Characters counted as the server counts them: an emoji is one.
                var check = function () {
                    if (Array.from($field.val() || '').length >= minLength) {
                        hideBox();
                    } else {
                        showBox();
                    }
                };

                $field.on('focus keyup input', check);
                $field.on('blur', hideBox);
            });
        }
    });
})(jQuery);
