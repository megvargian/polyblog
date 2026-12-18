<?php
/**
 * HomePage message from editor Block Template
 */

$message_from_deitor_fields = get_fields();
?>
<section class="message-for-editor-section">
    <img class="w-100 d-lg-block d-none" src="<?php echo esc_url($message_from_deitor_fields['main_image']); ?>" alt="<?php echo esc_attr(polyblog_image_alt($message_from_deitor_fields['main_image'], 'A message from the editor | رسالة من رئيس التحرير')); ?>" loading="lazy">
    <div class="container-fluid py-4 px-5">
        <div class="row justify-content-between d-flex d-lg-none">
            <div class="col d-flex justify-content-start align-items-center">
                <div class="d-flex justify-content-end align-items-center message-editor-mobile-lang-switcher">
                    <div class="mx-1 languages ar-regular active" data-lang="ar" role="button" tabindex="0" aria-label="Switch to Arabic" aria-pressed="true">
                    ع
                    </div>
                    <div class="mx-1 languages en-regular" data-lang="en" role="button" tabindex="0" aria-label="Switch to English" aria-pressed="false">
                    En
                    </div>
                </div>
            </div>
            <div class="col text-right">
                <h4 class="en-bold">A Message from <br> the editor</h4>
            </div>
        </div>
        <?php
        // One copy of each text: desktop shows EN | photo | AR, mobile shows the
        // selected language (Arabic first) next to the photo.
        $editor_photo_alt = polyblog_image_alt($message_from_deitor_fields['middle_profile_image'], 'The editor | رئيس التحرير');
        ?>
        <div class="row">
            <div class="col-lg col-md-9 col-7 order-1 justify-content-center align-items-center d-flex message-editor-text-col message-editor-hide-mobile" data-lang="en">
               <p class="en" lang="en">
                    <?php echo $message_from_deitor_fields['en_text']; ?>
               </p>
            </div>
            <div class="col-lg-3 col-md-3 col-5 order-2 justify-content-center d-flex">
                <img src="<?php echo esc_url($message_from_deitor_fields['middle_profile_image']); ?>" alt="<?php echo esc_attr($editor_photo_alt); ?>" loading="lazy">
            </div>
            <div class="col-lg col-md-9 col-7 order-1 order-lg-3 justify-content-center align-items-center d-flex message-editor-text-col" data-lang="ar">
               <p class="ar" lang="ar">
                    <?php echo $message_from_deitor_fields['ar_text']; ?>
               </p>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var mobileBreakpoint = window.matchMedia('(max-width: 991.98px)');
    if (!mobileBreakpoint.matches) {
        return;
    }

    var block = document.querySelector('.message-for-editor-section');
    if (!block) {
        return;
    }

    var switcher = block.querySelector('.message-editor-mobile-lang-switcher');
    var buttons = block.querySelectorAll('.message-editor-mobile-lang-switcher .languages');
    var texts = block.querySelectorAll('.message-editor-text-col');

    if (!switcher || !buttons.length || !texts.length) {
        return;
    }

    var setActiveLanguage = function (lang) {
        buttons.forEach(function (button) {
            var isActive = button.getAttribute('data-lang') === lang;
            button.classList.toggle('active', isActive);
            button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });

        texts.forEach(function (text) {
            var isMatch = text.getAttribute('data-lang') === lang;
            text.classList.toggle('message-editor-hide-mobile', !isMatch);
        });
    };

    setActiveLanguage('ar');

    switcher.addEventListener('click', function (event) {
        var langButton = event.target.closest('.languages');
        if (!langButton) {
            return;
        }

        var selectedLang = langButton.getAttribute('data-lang');
        if (!selectedLang) {
            return;
        }

        setActiveLanguage(selectedLang);
    });

    switcher.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }

        var langButton = event.target.closest('.languages');
        if (!langButton) {
            return;
        }

        event.preventDefault();
        var selectedLang = langButton.getAttribute('data-lang');
        if (selectedLang) {
            setActiveLanguage(selectedLang);
        }
    });
});
</script>