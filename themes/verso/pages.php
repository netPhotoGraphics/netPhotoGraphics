<?php include('includes/header.php'); ?>

<article class="article page-article">
    <header class="article__head">
        <h1 class="article__title"><?php printPageTitle(); ?></h1>
    </header>

    <?php if (hasPages()) { verso_printSubPages(); } ?>

    <div class="article__content prose">
        <?php printPageContent(); ?>
        <?php printCodeblock(1); ?>
    </div>
    <?php if (getPageExtraContent()) { ?>
        <aside class="extra-content prose"><?php printPageExtraContent(); ?></aside>
    <?php } ?>
</article>

<?php if (extensionEnabled('comment_form')) { include('includes/print_comment.php'); } ?>

<?php include('includes/footer.php'); ?>
