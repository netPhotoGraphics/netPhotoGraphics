<?php include('includes/header.php'); ?>

<?php include('includes/print_breadcrumb.php'); ?>

<header class="page-header">
    <h1 class="page-title"><?php echo html_encode(getBareAlbumTitle()); ?></h1>
    <?php if (getAlbumDesc()) { ?>
        <div class="page-description prose"><?php printAlbumDesc(); ?></div>
    <?php } ?>
    <?php $_verso_n = (int) $_current_album->getNumImages(); if ($_verso_n > 0) { ?>
        <p class="page-meta"><?php printf(ngettext('%u image', '%u images', $_verso_n), $_verso_n); ?></p>
    <?php } ?>
</header>

<?php
if (isAlbumPage()) {
    include('includes/print_album_thumb.php');
}
if (isImagePage()) {
    include('includes/print_image_thumb.php');
}
include('includes/print_pagination.php');
?>

<?php if (npg_loggedin() && extensionEnabled('favoritesHandler')) { ?>
    <div class="favorites"><?php printAddToFavorites($_current_album); ?></div>
<?php } ?>

<?php if (extensionEnabled('comment_form')) { include('includes/print_comment.php'); } ?>

<?php include('includes/footer.php'); ?>
