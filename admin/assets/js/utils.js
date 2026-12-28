$(document).ready(function(){
	'use strict';

    /* =================================================================
     * WORDS OF THE LIBRARIES, in the language of the administration (texts given by head.php)
     * =================================================================
     */
    var adminTexts = {};
    try {
        adminTexts = JSON.parse($('#admin-texts').text() || '{}') || {};
    } catch (e) {
        adminTexts = {};
    }
    var escapeHtml = function (value) {
        return String(value).replace(/[&<>"']/g, function (character) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[character];
        });
    };
    if ($.magnificPopup) {
        // The photo viewer puts its words in its markup: escaped.
        var popupDefaults = $.magnificPopup.defaults;
        if (adminTexts.close) {
            // The button shows a cross: it is named by its title.
            popupDefaults.tClose = escapeHtml(adminTexts.close);
            popupDefaults.closeMarkup = '<button title="%title%" aria-label="' + popupDefaults.tClose + '" type="button" class="mfp-close">&#215;</button>';
        }
        if (adminTexts.loading) {
            popupDefaults.tLoading = escapeHtml(adminTexts.loading);
        }
        if (adminTexts.loadError) {
            $.each(['image', 'ajax'], function (index, type) {
                if (popupDefaults[type]) {
                    popupDefaults[type].tError = escapeHtml(adminTexts.loadError);
                }
            });
            if (popupDefaults.inline) {
                popupDefaults.inline.tNotFound = escapeHtml(adminTexts.loadError);
            }
        }
        if (popupDefaults.gallery) {
            if (adminTexts.prev && adminTexts.next) {
                popupDefaults.gallery.tPrev = escapeHtml(adminTexts.prev);
                popupDefaults.gallery.tNext = escapeHtml(adminTexts.next);
            }
            popupDefaults.gallery.tCounter = '%curr% / %total%';
        }
    }

    var tooltipTriggerList = [].slice.call(document.querySelectorAll('a[title], button[title]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    })
        
    $(window).on('resize', function(){
        var h = $(this).height() - 50;
        $('.side-nav').css('max-height', h);
    });
    $(window).trigger('resize');

    /**
     * Thumbnails in the listing of a module
     */
    $('.wrap-img img').each(function() {
        var MW = 160, MH = 36;

        function fitThumb($img) {
            var img = $img[0];

            if (!img.complete || !img.naturalWidth) {
                $img.off('.thumb')
                    .one('load.thumb', function () { fitThumb($img); });
                return;
            }

            var iw = img.naturalWidth,
                ih = img.naturalHeight;

            $img.css({ width:'', height:'', left:'', top:'', position:'absolute' });

            if (iw <= MW && ih <= MH) {
                $img.css({
                    width: iw,
                    height: ih,
                    left: (MW - iw) / 2 + 'px',
                    top: (MH - ih) / 2 + 'px'
                });
            } else {
                var scale = Math.max(MW / iw, MH / ih);
                var w = Math.round(iw * scale);
                var h = Math.round(ih * scale);
                var l = Math.round((MW - w) / 2);
                var t = Math.round((MH - h) / 2);

                $img.css({
                    width: w,
                    height: h,
                    left: l + 'px',
                    top: t + 'px'
                });
            }
        }

        $('.wrap-img img').each(function () { fitThumb($(this)); });
    });

    /**
     * Overlay toggling
     */
    const resetOverlay = function () {
        if (window.adminPreloader && typeof window.adminPreloader.hide === 'function') {
            window.adminPreloader.hide();
        } else {
            $('#overlay').stop(true, true).removeClass('loading').addClass('is-hidden');
        }
    };
    window.addEventListener('pageshow', function (ev) {
        if (ev.persisted) {
            resetOverlay();
        }
    });

    $(document).on('submit', 'form', function(event){
        const submitter = event.originalEvent && event.originalEvent.submitter;
        if (event.isDefaultPrevented && event.isDefaultPrevented()) {
            return;
        }
        if (submitter && submitter.hasAttribute('data-no-overlay')) {
            return;
        }
        if (typeof window.gogoCanNoLoadSave === 'function' && window.gogoCanNoLoadSave(this, submitter)) {
            return;
        }
        if (window.adminPreloader && typeof window.adminPreloader.show === 'function') {
            window.adminPreloader.show();
        } else {
            $('#overlay').removeClass('is-hidden').addClass('loading');
        }
    });

    /**
     * Switch controls management
     */
    const initFormSwitches = function () {
        $('.form-switch .form-check-input').each(function () {
            if (this.dataset.gogoSwitchInit === '1') {
                return;
            }
            this.dataset.gogoSwitchInit = '1';
            const hiddenCheckbox = $('<input>')
                .attr('type', 'checkbox')
                .attr('name', $(this).attr('name'))
                .val('0')
                .hide();

            $(this).before(hiddenCheckbox);

            $(this).on('change', function () {
                if ($(this).is(':checked')) {
                    hiddenCheckbox.prop('checked', false);
                } else {
                    hiddenCheckbox.prop('checked', true);
                }
            }).trigger('change');
        });
    };
    initFormSwitches();
    document.addEventListener('admin:content-updated', initFormSwitches);

    /* =================================================================
     * MAGNIFIC POPUP
     * =================================================================
     */
	if($('a.image-link').length){
        $('a.image-link').magnificPopup({
            type:'image',
            mainClass: 'mfp-with-zoom',
            gallery:{
                enabled: true 
            },
            zoom: {
                enabled: true
            }
        });
	}
    if($('.ajax-popup-link').length){
        $('.ajax-popup-link').each(function(){
            $(this).magnificPopup({
                type: 'ajax',
                ajax: {
                    settings: {
                        method: 'POST',
                        data: $(this).data('params')
                    }
                }
            });
        });
    }
    
    /* =================================================================
     * ALERT
     * =================================================================
     */ 
	$('.alert').delegate('button', 'click', function(){
		$(this).parent().fadeOut('fast');
	});

	/* =================================================================
     * PATH COPY
     * =================================================================
     */
    function copyText(text) {
        if (navigator.clipboard) {
            return navigator.clipboard.writeText(text);
        } else {
            const textarea = document.createElement("textarea");
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand("copy");
            document.body.removeChild(textarea);
            return Promise.resolve();
        }
    }

    $(document).on('click', '.copy-file-path', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        const $link = $(this);
        const path = $link.data('path');

        if (!path) return;

        copyText(path).then(function() {

            const $icon = $link.find('i');
            $icon.removeClass('fa-link').addClass('fa-check');
            const el = $link[0];
            let tooltip = bootstrap.Tooltip.getInstance(el);
            if (!tooltip) {
                tooltip = new bootstrap.Tooltip(el);
            }
            $link.attr('data-bs-original-title', 'Lien copié !');
            tooltip.show();
            setTimeout(function() {
                $icon.removeClass('fa-check').addClass('fa-link');
                $link.attr('data-bs-original-title', 'Copier le lien du fichier');
                tooltip.hide();
            }, 1500);

        });
        return false;
    });
});
