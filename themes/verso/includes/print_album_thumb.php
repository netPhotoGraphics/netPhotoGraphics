<div class="tile-grid tile-grid--albums">
    <?php
    while (next_album()) {
        $n = (int) $_current_album->getNumImages();
        ?>
        <a class="tile" href="<?php echo html_encode(getAlbumURL()); ?>" title="<?php echo html_encode(getBareAlbumTitle()); ?>">
            <span class="tile__media">
                <?php
                printCustomAlbumThumbImage(getBareAlbumTitle(), array(
                    'width' => 480, 'height' => 360, 'cw' => 480, 'ch' => 360), 'tile__image');
                ?>
            </span>
            <span class="tile__title"><?php echo html_encode(getBareAlbumTitle()); ?></span>
            <?php if ($n > 0) { ?><span class="tile__count"><?php printf(ngettext('%u image', '%u images', $n), $n); ?></span><?php } ?>
        </a>
    <?php } ?>
</div>
