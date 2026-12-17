<?php
// force UTF-8 Ø
if (!defined('WEBPATH')) {
    die();
}

// page title
$_verso_title = '';
switch ($_gallery_page) {
    case 'index.php':
        $_verso_title = '';
        break;
    case '404.php':
        $_verso_title = gettext('Object not found');
        break;
    case 'album.php':
        $_verso_title = getBareAlbumTitle() . ($_current_page > 1 ? ' [' . $_current_page . ']' : '');
        break;
    case 'archive.php':
        $_verso_title = gettext('Archive View');
        break;
    case 'summary.php':
        $_verso_title = gettext('Daily summary');
        break;
    case 'contact.php':
        $_verso_title = gettext('Contact');
        break;
    case 'favorites.php':
        $_verso_title = gettext('My favorites') . ($_current_page > 1 ? ' [' . $_current_page . ']' : '');
        break;
    case 'gallery.php':
        $_verso_title = gettext('Gallery') . ($_current_page > 1 ? ' [' . $_current_page . ']' : '');
        break;
    case 'image.php':
        $_verso_title = getBareAlbumTitle() . ' | ' . getBareImageTitle();
        break;
    case 'news.php':
        if (is_NewsArticle()) {
            $_verso_title = getBareNewsTitle();
        } else if (is_NewsCategory() && is_object($_CMS_current_category)) {
            $_verso_title = $_CMS_current_category->getTitle() . ($_current_page > 1 ? ' [' . $_current_page . ']' : '');
        } else if ($_current_page > 1 || !verso_homeIsNews()) {
            $_verso_title = NEWS_LABEL . ($_current_page > 1 ? ' [' . $_current_page . ']' : '');
        }
        break;
    case 'pages.php':
        $_verso_title = getBarePageTitle();
        break;
    case 'password.php':
        $_verso_title = gettext('Password Required...');
        break;
    case 'register.php':
        $_verso_title = gettext('Register');
        break;
    case 'search.php':
        $_verso_title = gettext('Search') . ($_current_page > 1 ? ' [' . $_current_page . ']' : '');
        break;
}
$_verso_mode = getOption('verso_mode');
$_verso_homeNews = verso_homeIsNews();
$_verso_custom_menu = extensionEnabled('menu_manager') && getOption('verso_custom_menu');
$_verso_nosidebar = in_array($_gallery_page, array('gallery.php', 'album.php', 'image.php', 'favorites.php'));
$_verso_is_news = ($_gallery_page == 'news.php' || ($_gallery_page == 'index.php' && $_verso_homeNews));
?>
<!DOCTYPE html>
<html<?php i18n::htmlLanguageCode(); ?><?php echo in_array($_verso_mode, array('light', 'dark')) ? ' data-theme="' . $_verso_mode . '"' : ''; ?>>
    <head>
        <meta charset="<?php echo getOption('charset'); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <?php
        // plugins (e.g. html_meta_tags) may print their own <title>; keep only the theme's one
        ob_start();
        npgFilters::apply('theme_head');
        echo preg_replace('~<title>.*?</title>\s*~is', '', ob_get_clean());
        ?>
        <title><?php echo html_encode($_verso_title !== '' ? $_verso_title . ' | ' . verso_siteName() : verso_siteName()); ?></title>
        <?php
        if (extensionEnabled('rss')) {
            if ($_zenpage_news_enabled && getOption('RSS_articles')) {
                printRSSHeaderLink('News', NEWS_LABEL);
            } else if (getOption('RSS_album_image')) {
                printRSSHeaderLink('Gallery', gettext('Latest images RSS'));
            }
        }
        // the file's change time keeps browsers from using an outdated stylesheet after an update
        echo '<link rel="stylesheet" href="' . html_encode($_themeroot . '/css/verso.css?v=' . @filemtime(__DIR__ . '/../css/verso.css')) . '">' . "\n";
        ?>
    </head>

    <body class="page-<?php echo basename($_gallery_page, '.php'); ?>">
        <?php npgFilters::apply('theme_body_open'); ?>
        <a class="skip-link" href="#main"><?php echo gettext('Skip to content'); ?></a>

        <header class="site-header">
            <div class="site-header__inner">
                <a class="site-logo" href="<?php echo html_encode(getGalleryIndexURL()); ?>"><?php echo html_encode(verso_siteName()); ?></a>

                <?php // on a phone the menu opens from this button: the HTML popover attribute, no script is needed ?>
                <button class="nav-toggle" type="button" popovertarget="site-nav"><?php echo verso_icon('menu', 20); ?><span><?php echo gettext('Menu'); ?></span></button>

                <nav class="site-nav" id="site-nav" popover aria-label="<?php echo html_encode(gettext('Menu')); ?>">
                    <button class="nav-close" type="button" popovertarget="site-nav" popovertargetaction="hide" aria-label="<?php echo html_encode(gettext('Close')); ?>"><?php echo verso_icon('close', 22); ?></button>
                    <ul>
                        <?php if ($_verso_custom_menu) { ?>
                            <?php
                            // the list of the theme is already open: only the items are printed, without the <ul> of the menu
                            // all levels are printed: the sub-levels are shown as a drop-down (see verso.css)
                            printCustomMenu('verso', 'list', '', 'active', 'site-nav__sub', 'active', true, false, false);
                            ?>
                        <?php } else { ?>
                            <?php if ($_zenpage_news_enabled) { ?>
                                <li<?php echo $_verso_is_news ? ' class="active"' : ''; ?>>
                                    <?php
                                    if ($_verso_homeNews) {
                                        echo '<a href="' . html_encode(getGalleryIndexURL()) . '">' . html_encode(NEWS_LABEL) . '</a>';
                                    } else {
                                        printNewsIndexURL();
                                    }
                                    ?>
                                </li>
                            <?php } ?>
                            <?php if ($_verso_homeNews || !$_zenpage_news_enabled) { ?>
                                <li<?php echo in_array($_gallery_page, array('gallery.php', 'album.php', 'image.php')) || ($_gallery_page == 'index.php' && !$_verso_homeNews) ? ' class="active"' : ''; ?>>
                                    <?php printCustomPageURL(gettext('Gallery'), 'gallery'); ?>
                                </li>
                            <?php } ?>
                            <?php if ($_zenpage_pages_enabled) { ?>
                                <?php printPageMenu('list-top', '', 'active', '', '', '', 0, false); ?>
                            <?php } ?>
                            <?php if (npg_loggedin() && extensionEnabled('favoritesHandler')) { ?>
                                <li<?php echo $_gallery_page == 'favorites.php' ? ' class="active"' : ''; ?>>
                                    <?php verso_printFavoritesMenu(); ?>
                                </li>
                            <?php } ?>
                            <?php if (extensionEnabled('contact_form')) { ?>
                                <li<?php echo $_gallery_page == 'contact.php' ? ' class="active"' : ''; ?>>
                                    <?php printCustomPageURL(gettext('Contact'), 'contact'); ?>
                                </li>
                            <?php } ?>
                        <?php } ?>
                        <?php if (extensionEnabled('dynamic-locale')) { ?>
                            <li class="site-nav__lang"><?php printLanguageSelector(); ?></li>
                        <?php } ?>
                    </ul>
                </nav>
            </div>
        </header>

        <div class="site-layout<?php echo $_verso_nosidebar ? ' site-layout--full' : ''; ?>">
            <main class="site-main" id="main" tabindex="-1">
