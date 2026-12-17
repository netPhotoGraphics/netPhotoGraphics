<?php

/* Theme options for Verso */

require_once(SERVERPATH . '/' . CORE_FOLDER . '/admin-functions.php');

class ThemeOptions {

    function __construct() {

        $me = basename(__DIR__);
        setThemeOptionDefault('albums_per_page', 6);
        setThemeOptionDefault('images_per_row', 4);
        setThemeOptionDefault('images_per_page', 24);
        setThemeOptionDefault('thumb_size', 480);
        setThemeOptionDefault('thumb_crop', 1);
        purgeOption('image_size', $me);
        setThemeOptionDefault('image_size', 1200);
        setThemeOptionDefault('image_use_side', 'longest');
        setThemeOptionDefault('custom_index_page', 'gallery');

        // blog
        setThemeOptionDefault('verso_home', 'news');
        setThemeOptionDefault('verso_excerpt_length', 190);
        setThemeOptionDefault('verso_category_layout', 'list');
        setThemeOptionDefault('verso_mode', 'auto');
        setThemeOptionDefault('verso_custom_menu', false);
        setThemeOptionDefault('verso_show_login', false);

        // sidebar
        setThemeOptionDefault('verso_show_search', true);
        setThemeOptionDefault('verso_show_about', true);
        setThemeOptionDefault('verso_about_title', 'me');
        setThemeOptionDefault('verso_about_custom_title', '');
        setThemeOptionDefault('verso_about_page', '');
        setThemeOptionDefault('verso_about_text', '');
        setThemeOptionDefault('verso_show_categories', true);
        setThemeOptionDefault('verso_show_tags', true);
        setThemeOptionDefault('verso_show_links', true);
        setThemeOptionDefault('verso_links', '');
        setThemeOptionDefault('verso_show_rss', true);

        // article
        setThemeOptionDefault('verso_show_related', true);
        setThemeOptionDefault('verso_show_share', true);
        setThemeOptionDefault('verso_show_author', true);

        if (class_exists('cacheManager')) {
            cacheManager::deleteCacheSizes($me);
        }

        if (class_exists('menu_manager')) {
            $menuitems = array(
                array('type' => 'siteindex', 'title' => gettext('Home'), 'link' => '', 'show' => 1, 'nesting' => 0),
                array('type' => 'albumindex', 'title' => gettext('Gallery'), 'link' => '', 'show' => 1, 'nesting' => 0),
                array('type' => 'menufunction', 'title' => gettext('Pages'), 'link' => 'printPageMenu("list-top", "", "active", "", "", "", 0, false);', 'show' => 1, 'nesting' => 0),
            );
            createMenuIfNotExists($menuitems, 'verso');
        }
    }

    function getOptionsDisabled() {
        return array('thumb_size', 'image_size', 'custom_index_page', 'thumb_crop');
    }

    function getOptionsSupported() {
        return array(
            gettext('Home page') => array('order' => 0, 'key' => 'verso_home', 'type' => OPTION_TYPE_SELECTOR,
                'selections' => array(gettext('Blog (latest articles)') => 'news', gettext('Gallery') => 'gallery'),
                'desc' => gettext('What the front page of the site shows. The blog needs the Zenpage news.')),
            gettext('Colours') => array('order' => 0.1, 'key' => 'verso_mode', 'type' => OPTION_TYPE_SELECTOR,
                'selections' => array(gettext('According to the device') => 'auto', gettext('Always light') => 'light', gettext('Always dark') => 'dark'),
                'desc' => gettext('Light or dark colours. "According to the device" follows the setting of the visitor. No script is used.')),
            gettext('Excerpt length') => array('order' => 0.2, 'key' => 'verso_excerpt_length', 'type' => OPTION_TYPE_NUMBER,
                'desc' => gettext('Number of characters of the article excerpt in the lists (the latest article has a longer one).')),
            gettext('Category page layout') => array('order' => 0.3, 'key' => 'verso_category_layout', 'type' => OPTION_TYPE_SELECTOR,
                'selections' => array(gettext('List') => 'list', gettext('Grid of cards') => 'grid'),
                'desc' => gettext('How the articles of a category and the archive are listed.')),
            gettext('Use custom menu') => array('order' => 0.4, 'key' => 'verso_custom_menu', 'type' => OPTION_TYPE_CHECKBOX,
                'desc' => gettext('Use the "menu_manager" menu named "verso" instead of the standard menu.')),
            gettext('Login link in the sidebar') => array('order' => 0.5, 'key' => 'verso_show_login', 'type' => OPTION_TYPE_CHECKBOX,
                'desc' => gettext('Show a login (logout) link at the end of the sidebar. A page without scripts cannot open a login window, so the link leads to the login page.')),

            gettext('Sidebar: search') => array('order' => 1, 'key' => 'verso_show_search', 'type' => OPTION_TYPE_CHECKBOX,
                'desc' => gettext('Show the search box.')),
            gettext('Sidebar: about') => array('order' => 1.1, 'key' => 'verso_show_about', 'type' => OPTION_TYPE_CHECKBOX,
                'desc' => gettext('Show the "About" block.')),
            gettext('About: heading') => array('order' => 1.2, 'key' => 'verso_about_title', 'type' => OPTION_TYPE_SELECTOR,
                'selections' => array(gettext('About me') => 'me', gettext('About the blog') => 'blog', gettext('Own heading') => 'custom'),
                'desc' => gettext('The heading of the block.')),
            gettext('About: own heading') => array('order' => 1.3, 'key' => 'verso_about_custom_title', 'type' => OPTION_TYPE_TEXTBOX,
                'desc' => gettext('Used with "Own heading".')),
            gettext('About: page') => array('order' => 1.4, 'key' => 'verso_about_page', 'type' => OPTION_TYPE_TEXTBOX,
                'desc' => gettext('Titlelink of a Zenpage page (the address of the page without the domain). The block shows its beginning and a link to the whole page. Empty = the text below.')),
            gettext('About: text') => array('order' => 1.5, 'key' => 'verso_about_text', 'type' => OPTION_TYPE_TEXTAREA,
                'desc' => gettext('A short text (plain text, no HTML) used when no page is set.')),
            gettext('Sidebar: categories') => array('order' => 1.6, 'key' => 'verso_show_categories', 'type' => OPTION_TYPE_CHECKBOX,
                'desc' => gettext('Show the news categories.')),
            gettext('Sidebar: tags') => array('order' => 1.7, 'key' => 'verso_show_tags', 'type' => OPTION_TYPE_CHECKBOX,
                'desc' => gettext('Show the most used tags (cached for 6 hours).')),
            gettext('Sidebar: links') => array('order' => 1.8, 'key' => 'verso_show_links', 'type' => OPTION_TYPE_CHECKBOX,
                'desc' => gettext('Show your own links.')),
            gettext('Own links') => array('order' => 1.9, 'key' => 'verso_links', 'type' => OPTION_TYPE_TEXTAREA,
                'desc' => gettext('One link per line: Name | https://address. Only web addresses (http, https) and addresses on this site (starting with /) are used.')),
            gettext('Sidebar: RSS') => array('order' => 2, 'key' => 'verso_show_rss', 'type' => OPTION_TYPE_CHECKBOX,
                'desc' => gettext('Show the RSS box (needs the rss plugin).')),

            gettext('Article: share buttons') => array('order' => 3, 'key' => 'verso_show_share', 'type' => OPTION_TYPE_CHECKBOX,
                'desc' => gettext('Show the share links below the article (needs the scriptless-socialsharing plugin; no scripts, no tracking).')),
            gettext('Article: related articles') => array('order' => 3.1, 'key' => 'verso_show_related', 'type' => OPTION_TYPE_CHECKBOX,
                'desc' => gettext('Show related articles below the article (needs the related_items plugin).')),
            gettext('Article: author') => array('order' => 3.2, 'key' => 'verso_show_author', 'type' => OPTION_TYPE_CHECKBOX,
                'desc' => gettext('Show the author of the article.')),
        );
    }

    function handleOption($option, $currentValue) {
    }

}
