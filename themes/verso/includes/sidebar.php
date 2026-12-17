<?php
// force UTF-8 Ø
if (!defined('WEBPATH')) {
    die();
}
?>
<aside class="site-sidebar" aria-label="<?php echo html_encode(gettext('Sidebar')); ?>">
    <?php
    if (verso_option('verso_show_search', true)) {
        ?>
        <section class="side-block side-block--search">
            <h2 class="visually-hidden"><?php echo gettext('Search'); ?></h2>
            <?php verso_printSearchForm(); ?>
        </section>
        <?php
    }
    if (verso_option('verso_show_about', true)) {
        verso_printAbout();
    }
    if (verso_option('verso_show_categories', true)) {
        verso_printCategories();
    }
    if (verso_option('verso_show_tags', true)) {
        verso_printTags();
    }
    if (verso_option('verso_show_links', true)) {
        verso_printLinks();
    }
    if (verso_option('verso_show_rss', true)) {
        verso_printRSS();
    }
    if (getOption('verso_show_login')) {
        ?>
        <p class="side-login">
            <?php if (npg_loggedin()) { ?>
                <a href="<?php echo getLogoutLink(array('logout' => 3)); ?>" rel="nofollow"><?php echo gettext('Logout'); ?></a>
            <?php } else { ?>
                <a href="<?php echo html_encode(WEBPATH . '/' . CORE_FOLDER . '/admin.php'); ?>" rel="nofollow"><?php echo gettext('Login'); ?></a>
            <?php } ?>
        </p>
    <?php } ?>
</aside>
