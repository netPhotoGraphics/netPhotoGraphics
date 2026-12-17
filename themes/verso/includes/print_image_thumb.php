<div class="tile-grid tile-grid--images">
    <?php
    while (next_image()) {
        ?>
        <a class="tile" href="<?php echo html_encode(getImageURL()); ?>" title="<?php echo html_encode(getBareImageTitle()); ?>">
            <span class="tile__media">
                <?php
                printCustomSizedImage(getBareImageTitle(), array('width' => 480, 'height' => 360, 'cw' => 480, 'ch' => 360, 'thumb' => true), 'tile__image');
                ?>
            </span>
            <span class="tile__title"><?php printBareImageTitle(); ?></span>
        </a>
    <?php } ?>
</div>
