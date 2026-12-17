<?php include('includes/header.php'); ?>

<header class="page-header">
    <h1 class="page-title"><?php echo getGalleryTitle() ? html_encode(getBareGalleryTitle()) : gettext('Gallery'); ?></h1>
    <?php if (getGalleryDesc()) { ?>
        <div class="page-description prose"><?php printGalleryDesc(); ?></div>
    <?php } ?>
</header>

<?php if (isAlbumPage()) { include('includes/print_album_thumb.php'); } ?>
<?php include('includes/print_pagination.php'); ?>

<?php include('includes/footer.php'); ?>
