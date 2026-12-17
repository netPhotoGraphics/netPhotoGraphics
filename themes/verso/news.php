<?php include('includes/header.php'); ?>

<?php if (is_NewsArticle()) { ?>

    <?php $_verso_cats = getNewsCategories(); ?>
    <article class="article">
        <nav class="breadcrumb" aria-label="<?php echo html_encode(gettext('Breadcrumb')); ?>">
            <?php
            if ($_verso_homeNews) {
                echo '<a href="' . html_encode(getGalleryIndexURL()) . '">' . html_encode(NEWS_LABEL) . '</a>';
            } else {
                printNewsIndexURL();
            }
            if ($_verso_cats) {
                $_firstCat = reset($_verso_cats); // the array is not guaranteed to have an index 0
                $_c = newCategory($_firstCat['titlelink']);
                echo ' » <a href="' . html_encode($_c->getLink()) . '">' . html_encode($_c->getTitle()) . '</a>';
            }
            ?>
        </nav>

        <header class="article__head">
            <h1 class="article__title"><?php printNewsTitle(); ?></h1>
            <p class="article__meta">
                <?php if (verso_option('verso_show_author', true) && getNewsAuthor(true)) { ?>
                    <span class="article__author"><?php echo html_encode(getNewsAuthor(true)); ?></span> ·
                <?php } ?>
                <time datetime="<?php echo html_encode(date('c', strtotime($_CMS_current_article->getDateTime()))); ?>"><?php printNewsDate(); ?></time>
                · <?php printf(gettext('%u min read'), verso_readingTime($_CMS_current_article->getContent())); ?>
            </p>
        </header>

        <div class="article__content prose">
            <?php
            printNewsContent();
            printCodeblock(1);
            ?>
        </div>

        <?php if (getNewsExtraContent()) { ?>
            <aside class="extra-content prose"><?php printNewsExtraContent(); ?></aside>
        <?php } ?>

        <?php
        $_verso_tags = getTags();
        if ($_verso_tags) {
            ?>
            <footer class="article__foot"><?php printTags('links', '', 'tag-list', NULL); ?></footer>
        <?php } ?>
    </article>

    <?php if (verso_option('verso_show_share', true) && class_exists('ScriptlessSocialSharing')) { ?>
        <section class="share">
            <h2 class="share__title"><?php echo gettext('Share'); ?></h2>
            <?php ScriptlessSocialSharing::printButtons('', NULL, false); ?>
        </section>
    <?php } ?>

    <?php if (getPrevNewsURL() || getNextNewsURL()) { ?>
        <nav class="post-nav" aria-label="<?php echo html_encode(gettext('Other articles')); ?>">
            <?php if (getPrevNewsURL()) { $article_url = getPrevNewsURL(); ?>
                <a class="post-nav__item post-nav__item--prev" rel="prev" href="<?php echo html_encode($article_url['link']); ?>">
                    <small>← <?php echo gettext('Previous'); ?></small>
                    <span><?php echo html_encode(shortenContent($article_url['title'], $verso_shorten_title_size, ' (...)')); ?></span>
                </a>
            <?php } else { ?><span></span><?php } ?>
            <?php if (getNextNewsURL()) { $article_url = getNextNewsURL(); ?>
                <a class="post-nav__item post-nav__item--next" rel="next" href="<?php echo html_encode($article_url['link']); ?>">
                    <small><?php echo gettext('Next'); ?> →</small>
                    <span><?php echo html_encode(shortenContent($article_url['title'], $verso_shorten_title_size, ' (...)')); ?></span>
                </a>
            <?php } ?>
        </nav>
    <?php } ?>

    <?php if (verso_option('verso_show_related', true) && function_exists('printRelatedItems')) { ?>
        <section class="related"><?php printRelatedItems(3, 'news', NULL, NULL, false, true); ?></section>
    <?php } ?>

    <?php if (extensionEnabled('comment_form')) { include('includes/print_comment.php'); } ?>

<?php } else { ?>

    <?php
    $_verso_isIndex = ($_gallery_page == 'index.php' || (!is_NewsCategory() && !is_NewsArchive()));
    $_verso_grid = (getOption('verso_category_layout') === 'grid');
    ?>
    <?php if (!($_verso_homeNews && $_gallery_page == 'index.php' && $_current_page == 1)) { ?>
        <header class="page-header">
            <h1 class="page-title"><?php
                if (is_NewsCategory() && is_object($_CMS_current_category)) {
                    echo html_encode($_CMS_current_category->getTitle());
                } else {
                    echo html_encode(NEWS_LABEL);
                    printCurrentNewsArchive(' | ');
                }
                ?></h1>
            <?php if (is_NewsCategory() && is_object($_CMS_current_category) && trim(strip_tags($_CMS_current_category->getDesc()))) { ?>
                <div class="page-description prose"><?php echo $_CMS_current_category->getDesc(); ?></div>
            <?php } ?>
        </header>
    <?php } ?>

    <div class="story-list<?php echo $_verso_grid ? ' story-list--grid' : ''; ?>">
        <?php
        $_verso_i = 0;
        while (next_news()) {
            // the latest article is big, but only on the first page of the blog's front page
            $size = ($_verso_i === 0 && $_current_page == 1 && $_verso_isIndex) ? 'large' : 'row';
            verso_printStoryCard($_CMS_current_article, $size);
            $_verso_i++;
        }
        ?>
    </div>

    <nav class="pagination-wrapper" aria-label="<?php echo html_encode(gettext('Pagination')); ?>"><?php printNewsPageListWithNav('»', '«', true, 'pagination', true, 7); ?></nav>

<?php } ?>

<?php include('includes/footer.php'); ?>
