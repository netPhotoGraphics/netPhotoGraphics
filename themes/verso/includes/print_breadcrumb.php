<nav class="breadcrumb" aria-label="<?php echo gettext('Breadcrumb'); ?>">
    <?php
    printGalleryIndexURL(' » ', gettext('Gallery'));
    printParentBreadcrumb('', ' » ', ' » ');
    if ($_gallery_page == 'image.php') {
        printAlbumBreadcrumb('', ' » ');
        printBareImageTitle();
    } else {
        printAlbumTitle();
    }
    ?>
</nav>
