<?php
/**
 * HomePage Bg Image Block Template
 */

$bg_img_block = get_fields();
    if(!isMob()){
?>

<section class="our-production-block">
    <section class="d-lg-block d-none position-relative">
        <?php if($bg_img_block['main_image_url']) {?>
        <a href="<?php echo $bg_img_block['main_image_url'] ?>">
            <img class="w-100 d-block" src="<?php echo $bg_img_block['main_image']; ?>"
                alt="<?php echo esc_attr(polyblog_image_alt($bg_img_block['main_image'], isset($bg_img_block['title']) ? $bg_img_block['title'] : '')); ?>">
            <img class="position-absolute cursor-gif-class"
                src="<?php echo get_template_directory_uri(); ?>/inc/assets/images/cursor.gif" alt="" aria-hidden="true">
        </a>
        <?php } else { ?>
        <img class="w-100 d-block" src="<?php echo $bg_img_block['main_image']; ?>"
            alt="<?php echo esc_attr(polyblog_image_alt($bg_img_block['main_image'], isset($bg_img_block['title']) ? $bg_img_block['title'] : '')); ?>">
        <?php } ?>
    </section>
    <?php } else { ?>
    <section class="d-lg-none d-block">
        <?php if($bg_img_block['main_image_url_mobile']) {?>
        <a href="<?php echo $bg_img_block['main_image_url'] ?>">
            <img class="w-100 d-block" src="<?php echo $bg_img_block['main_image_mobile']; ?>"
                alt="<?php echo esc_attr(polyblog_image_alt($bg_img_block['main_image_mobile'], isset($bg_img_block['title']) ? $bg_img_block['title'] : '')); ?>">
        </a>
        <?php } else { ?>
        <img class="w-100 d-block" src="<?php echo $bg_img_block['main_image_mobile']; ?>"
            alt="<?php echo esc_attr(polyblog_image_alt($bg_img_block['main_image_mobile'], isset($bg_img_block['title']) ? $bg_img_block['title'] : '')); ?>">
        <?php } ?>
    </section>
    <?php } ?>
    <section class="our-production-block-content py-5">
        <div class="container">
            <div class="row justify-content-between">
                <div class="col-lg-2 col-12">
                    <img class="w-100" src="<?php echo $bg_img_block['logo'] ?>" alt="<?php echo esc_attr(polyblog_image_alt($bg_img_block['logo'], $bg_img_block['title'])); ?>">
                </div>
                <div class="col-lg-5 col-12 text-left">
                    <h2 class="en-bold mb-4">
                        <?php echo $bg_img_block['title_en'] ?>
                    </h2>
                    <p>
                        <?php echo $bg_img_block['content_en'] ?>
                    </p>
                </div>
                <div class="col-lg-5 col-12 text-right">
                    <h2 class="en-bold mb-4">
                        <?php echo $bg_img_block['title_ar'] ?>
                    </h2>
                    <p>
                        <?php echo $bg_img_block['content_ar'] ?>
                    </p>
                </div>
            </div>
        </div>
    </section>
</section>
