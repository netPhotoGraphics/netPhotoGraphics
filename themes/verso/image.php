<?php include('includes/header.php'); ?>

<?php include('includes/print_breadcrumb.php'); ?>

<article class="photo">
    <h1 class="page-title"><?php printBareImageTitle(); ?></h1>

    <div class="photo__stage">
        <?php printDefaultSizedImage(getBareImageTitle(), 'photo__image'); ?>
    </div>

    <nav class="photo-pager" aria-label="<?php echo html_encode(gettext('Images')); ?>">
        <?php if (hasPrevImage()) { ?>
            <a class="button" rel="prev" href="<?php echo html_encode(getPrevImageURL()); ?>" title="<?php echo html_encode(gettext('Previous Image')); ?>">← <?php echo gettext('prev'); ?></a>
        <?php } else { ?>
            <span class="button is-disabled">← <?php echo gettext('prev'); ?></span>
        <?php } ?>
        <span class="photo-pager__pos"><?php echo imageNumber(); ?> / <?php echo getNumImages(); ?></span>
        <?php if (hasNextImage()) { ?>
            <a class="button" rel="next" href="<?php echo html_encode(getNextImageURL()); ?>" title="<?php echo html_encode(gettext('Next Image')); ?>"><?php echo gettext('next'); ?> →</a>
        <?php } else { ?>
            <span class="button is-disabled"><?php echo gettext('next'); ?> →</span>
        <?php } ?>
    </nav>

    <?php if (trim(strip_tags(getImageDesc()))) { ?>
        <div class="photo__desc prose"><?php printImageDesc(); ?></div>
    <?php } ?>

    <p class="photo__album"><?php echo verso_icon('image', 16); ?> <a href="<?php echo html_encode(getAlbumURL()); ?>"><?php echo html_encode(getBareAlbumTitle()); ?></a>
        · <a href="<?php echo html_encode(getFullImageURL()); ?>"><?php echo gettext('View full size'); ?></a></p>

    <?php if (getTags()) { ?>
        <div class="article__foot"><?php printTags('links', NULL, 'tag-list', NULL); ?></div>
    <?php } ?>

    <?php
    $exif = getImageMetaData($_current_image, true);
    if ($exif) {
        ?>
        <section class="exif-block">
            <h2 class="side-block__title"><?php echo html_encode(gettext('Image Info')); ?></h2>
            <dl class="exif">
                <?php foreach ($exif as $field => $value) { ?>
                    <div><dt><?php echo html_encode($_exifvars[$field][METADATA_DISPLAY_TEXT]); ?></dt><dd><?php echo html_encode(strval($value)); ?></dd></div>
                <?php } ?>
            </dl>
        </section>
    <?php } ?>

    <?php if (extensionEnabled('rating')) { ?>
        <div class="rating"><?php printRating(); ?></div>
    <?php } ?>

    <?php if (npg_loggedin() && extensionEnabled('favoritesHandler')) { ?>
        <div class="favorites"><?php printAddToFavorites($_current_image); ?></div>
    <?php } ?>
</article>

<?php if (extensionEnabled('comment_form')) { include('includes/print_comment.php'); } ?>

<?php include('includes/footer.php'); ?>
