<?php include('includes/header.php'); ?>

<header class="page-header">
    <h1 class="page-title"><?php echo gettext('Password Required...'); ?></h1>
</header>
<div class="form-card">
    <?php printPasswordForm(isset($hint) ? $hint : '', isset($show) ? $show : false); ?>
</div>

<?php include('includes/footer.php'); ?>
