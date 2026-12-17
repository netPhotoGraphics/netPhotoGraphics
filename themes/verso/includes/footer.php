<?php
// force UTF-8 Ø
if (!defined('WEBPATH')) {
    die();
}
?>
            </main>

            <?php if (empty($_verso_nosidebar)) { include(__DIR__ . '/sidebar.php'); } ?>
        </div>

        <footer class="site-footer">
            <div class="site-footer__inner">
                <span class="site-footer__name">© <?php echo date('Y'); ?> <?php echo html_encode(verso_siteName()); ?></span>
                <ul class="site-footer__menu">
                    <?php if (extensionEnabled('daily-summary')) { ?>
                        <li><?php printDailySummaryLink(gettext('Daily summary'), '', '', ''); ?></li>
                    <?php } ?>
                    <li><a href="<?php echo html_encode(getCustomPageURL('archive')); ?>"><?php echo gettext('Archive View'); ?></a></li>
                </ul>
                <span class="site-footer__sw"><?php print_SW_Link(); ?></span>
            </div>
        </footer>

        <?php npgFilters::apply('theme_body_close'); ?>
    </body>
</html>
