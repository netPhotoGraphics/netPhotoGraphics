<?php include('includes/header.php'); ?>

<header class="page-header">
    <h1 class="page-title"><?php echo gettext('Archive View'); ?></h1>
</header>

<div class="archive-grid">
    <?php if ($_zenpage_news_enabled) { ?>
        <section id="newsarchives">
            <h2 class="section-title"><?php echo html_encode(NEWS_LABEL); ?></h2>
            <?php printNewsArchive('date-list', 'year', 'month', null, false, 'desc'); ?>
        </section>
    <?php } ?>
    <section id="archives">
        <h2 class="section-title"><?php echo gettext('Gallery archive'); ?></h2>
        <?php printAllDates('date-list', 'year', 'month', 'desc'); ?>
    </section>
</div>

<?php include('includes/footer.php'); ?>
