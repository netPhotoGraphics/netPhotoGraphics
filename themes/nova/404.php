<?php include('includes/header.php'); ?>

<header class="page-header">
    <h1 class="page-title"><?php echo gettext('Object not found'); ?></h1>
    <nav class="breadcrumb"><?php printGalleryIndexURL(' » ', getGalleryTitle()); ?></nav>
</header>
<p><?php print404status(); ?></p>

<?php include('includes/footer.php'); ?>
