<?php

/*
 * Verso - a light, text-first blog theme for netPhotoGraphics
 * Author: Martin Kroul
 * Built on the tested structure of the Nova and Atelier themes and on the ideas of Zenpage.
 * Developed in collaboration with Claude (AI assistant by Anthropic).
 * Released under the GNU General Public License, version 2 or later,
 * like netPhotoGraphics.
 */

// force UTF-8 Ø

/**
 * Is the home page the blog (news list)? Theme option "Home page": news (default) or gallery.
 */
function verso_homeIsNews() {
    return class_exists('CMS') && getOption('verso_home') !== 'gallery' && hasNews();
}

/**
 * Page validity: the home page shows the news, so its page numbers are news pages.
 */
function verso_checkPageValidity($request, $gallery_page, $page) {
    switch ($gallery_page) {
        case 'gallery.php':
            $gallery_page = 'index.php'; // same as an album gallery index
            break;
        case 'index.php':
            if (verso_homeIsNews()) {
                $gallery_page = 'news.php'; // really a news page
            }
            break;
        case 'news.php':
        case 'album.php':
        case 'favorites.php':
        case 'search.php':
            break;
        default:
            if ($page != 1) {
                return false;
            }
    }
    return checkPageValidity($request, $gallery_page, $page);
}

/**
 * Makes the link of the first news page lead to the home page (the news are the home page).
 */
function verso_newsOnIndex($link, $obj, $page) {
    if (is_string($obj) && $obj == 'news.php') {
        if (MOD_REWRITE) {
            if (preg_match('~' . _NEWS_ . '[/\d/]*$~', $link)) {
                $link = WEBPATH . '/';
                if ($page > 1) {
                    $link .= _PAGE_ . '/' . $page;
                }
            }
        } else {
            if (strpos($link, 'category=') === false && strpos($link, 'title=') === false) {
                $link = str_replace('?&', '?', rtrim(str_replace('p=news', '', $link), '?'));
            }
        }
    }
    return $link;
}

if (!OFFSET_PATH) {

    // options forced by the theme (avoid conflicts with plugins)
    setOption('comment_form_toggle', false, true);
    setOption('comment_form_pagination', false, true);

    // thumbnail sizes (runtime only, not stored in the database)
    setOption('thumb_size', 480, false);
    setOption('thumb_crop', 1, false);
    setOption('verso_thumb_width', 480, false);
    setOption('verso_thumb_height', 360, false);

    $verso_shorten_title_size = 50;

    $_current_page_check = 'verso_checkPageValidity';
    if (verso_homeIsNews()) {
        npgFilters::register('getLink', 'verso_newsOnIndex');
    }

    $_zenpage_news_enabled = class_exists('CMS') && hasNews();
    $_zenpage_pages_enabled = class_exists('CMS') && hasPages();
}

/**
 * Boolean theme option with a fallback: options introduced in a newer version of the theme
 * have no stored value until the theme options page has been saved once.
 */
function verso_option($key, $default = true) {
    $value = getOption($key);
    return ($value === NULL) ? $default : (bool) $value;
}

/** Site name: the gallery name from the options, else the gallery title, else the host name. */
function verso_siteName() {
    $n = trim((string) getMainSiteName());
    if ($n === '') {
        $n = trim(strip_tags((string) getBareGalleryTitle()));
    }
    if ($n === '') {
        $n = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'Verso';
    }
    return $n;
}

/**
 * Inline SVG icon (stroke style, inherits currentColor).
 */
function verso_icon($name, $size = 18) {
    $paths = array(
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/>',
        'comment' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
        'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'up' => '<path d="M6 15l6-6 6 6"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
    );
    if (!isset($paths[$name])) {
        return '';
    }
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}

/* ==================================================================
 * Text helpers
 * ================================================================== */

/** First <img> of an HTML text: array(src, alt) or NULL. */
function verso_firstImage($html) {
    if (!is_string($html) || !preg_match('~<img\b[^>]*>~i', $html, $m)) {
        return NULL;
    }
    $tag = $m[0];
    $src = '';
    foreach (array('src', 'data-src', 'data-lazy-src', 'data-original') as $attr) {
        if (preg_match('~\b' . preg_quote($attr, '~') . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $tag, $s)) {
            $v = trim($s[1] !== '' ? $s[1] : ($s[2] !== '' ? $s[2] : $s[3]));
            if ($v !== '' && strpos($v, 'data:') !== 0) {
                $src = $v;
                break;
            }
        }
    }
    if ($src === '') {
        return NULL;
    }
    $alt = '';
    if (preg_match('~\balt\s*=\s*["\']([^"\']*)["\']~i', $tag, $a)) {
        $alt = html_entity_decode($a[1], ENT_QUOTES, 'UTF-8');
    }
    return array(html_entity_decode($src, ENT_QUOTES, 'UTF-8'), $alt);
}

/** Plain text excerpt of an HTML text, cut at a word boundary. */
function verso_excerpt($html, $length = 190) {
    $text = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags(preg_replace('~<(/?)(p|h[1-6]|li|br|div|blockquote|tr|td|th)\b~i', ' <$1$2', (string) $html)), ENT_QUOTES, 'UTF-8')));
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    $cut = mb_substr($text, 0, $length);
    $sp = mb_strrpos($cut, ' ');
    return rtrim(($sp !== false && $sp > $length * 0.6) ? mb_substr($cut, 0, $sp) : $cut, " ,.;:-–") . '…';
}

/** Number of words -> reading time in minutes (200 words per minute). */
function verso_readingTime($html) {
    $words = preg_split('~\s+~u', trim(strip_tags((string) $html)), -1, PREG_SPLIT_NO_EMPTY);
    return max(1, (int) ceil(count($words) / 200));
}

/* ==================================================================
 * Blog cards
 * ================================================================== */

/**
 * One article in a list.
 * @param object $obj article
 * @param string $size 'large' (the latest article, big picture on top) | 'row' (picture on the left)
 */
function verso_printStoryCard($obj, $size = 'row') {
    $content = $obj->getContent();
    $img = verso_firstImage($content);
    $cats = array();
    foreach (sortByMultilingual($obj->getCategories(), 'title', false) as $cat) {
        $c = newCategory($cat['titlelink']);
        $cats[] = array($c->getTitle(), $c->getLink());
    }
    $date = formattedDate(DATE_FORMAT, strtotime($obj->getDateTime()));
    $isLarge = ($size === 'large');
    $length = $isLarge ? 300 : max(80, (int) getOption('verso_excerpt_length'));
    ?>
    <article class="story story--<?php echo $size; ?><?php echo $img ? '' : ' story--noimage'; ?>">
        <?php if ($img) { ?>
            <a class="story__media" href="<?php echo html_encode($obj->getLink()); ?>" tabindex="-1" aria-hidden="true">
                <img loading="lazy" decoding="async" src="<?php echo html_encode($img[0]); ?>" alt="">
            </a>
        <?php } ?>
        <div class="story__body">
            <?php if ($isLarge) { ?>
                <p class="story__label"><?php echo gettext('Latest article'); ?><?php echo $cats ? ' · ' . html_encode($cats[0][0]) : ''; ?></p>
            <?php } ?>
            <p class="story__meta">
                <?php if (!$isLarge && $cats) { ?><a class="story__cat" href="<?php echo html_encode($cats[0][1]); ?>"><?php echo html_encode($cats[0][0]); ?></a> · <?php } ?>
                <time datetime="<?php echo html_encode(date('c', strtotime($obj->getDateTime()))); ?>"><?php echo html_encode($date); ?></time>
                · <?php printf(gettext('%u min read'), verso_readingTime($content)); ?>
            </p>
            <h2 class="story__title"><a href="<?php echo html_encode($obj->getLink()); ?>"><?php echo html_encode($obj->getTitle()); ?></a></h2>
            <p class="story__excerpt"><?php echo html_encode(verso_excerpt($content, $length)); ?></p>
            <?php if ($isLarge) { ?>
                <a class="button" href="<?php echo html_encode($obj->getLink()); ?>"><?php echo gettext('Read more'); ?></a>
            <?php } ?>
        </div>
    </article>
    <?php
}

/* ==================================================================
 * Sidebar blocks
 * ================================================================== */

/**
 * Search form. In a news category it searches that category only.
 */
function verso_printSearchForm() {
    global $_CMS_current_category;
    if (is_NewsCategory() && is_object($_CMS_current_category)) {
        $catlist = array('news' => array($_CMS_current_category->getTitlelink()), 'albums' => '0', 'images' => '0', 'pages' => '0');
        printSearchForm(NULL, 'search', false, '', NULL, NULL, $catlist, NULL, gettext('Search in the category'));
    } else {
        printSearchForm(NULL, 'search', false, '', NULL, NULL, NULL, NULL, gettext('What are you looking for?'));
    }
}

/** Heading of the "About" block, by the theme option. */
function verso_aboutTitle() {
    switch (getOption('verso_about_title')) {
        case 'blog':
            return gettext('About the blog');
        case 'custom':
            $t = trim((string) getOption('verso_about_custom_title'));
            return $t !== '' ? $t : gettext('About');
        default:
            return gettext('About me');
    }
}

/**
 * The "About" block: the beginning of a Zenpage page (by its titlelink), else the text from the options.
 */
function verso_printAbout() {
    $link = trim((string) getOption('verso_about_page'));
    $text = '';
    $more = '';
    if ($link !== '' && class_exists('CMS')) {
        $page = newPage($link);
        if ($page && $page->exists && $page->checkAccess()) {
            $text = verso_excerpt($page->getContent(), 260);
            $more = $page->getLink();
        }
    }
    if ($text === '') {
        $text = trim(strip_tags((string) getOption('verso_about_text')));
    }
    if ($text === '') {
        return;
    }
    ?>
    <section class="side-block side-block--about">
        <h2 class="side-block__title"><?php echo html_encode(verso_aboutTitle()); ?></h2>
        <p><?php echo html_encode($text); ?></p>
        <?php if ($more !== '') { ?>
            <a class="side-block__more" href="<?php echo html_encode($more); ?>"><?php echo gettext('Read more'); ?> »</a>
        <?php } ?>
    </section>
    <?php
}

/**
 * News categories as a list.
 */
function verso_printCategories() {
    global $_CMS, $_CMS_current_category;
    if (!class_exists('CMS')) {
        return;
    }
    $items = $_CMS->getAllCategories();
    if (empty($items)) {
        return;
    }
    $lines = array();
    foreach ($items as $item) {
        $cat = newCategory($item['titlelink']);
        if (!count($cat->getArticles())) {
            continue;
        }
        $active = is_object($_CMS_current_category) && $_CMS_current_category->getTitlelink() == $item['titlelink'];
        $lines[] = '<li><a href="' . html_encode($cat->getLink()) . '"' . ($active ? ' aria-current="page"' : '') . '>' . html_encode($cat->getTitle()) . '</a></li>';
    }
    if (!$lines) {
        return;
    }
    ?>
    <section class="side-block">
        <h2 class="side-block__title"><?php echo gettext('Categories'); ?></h2>
        <ul class="side-list"><?php echo implode('', $lines); ?></ul>
    </section>
    <?php
}

/**
 * Most used tags (cached 6 hours, separately for guests and logged in users).
 */
function verso_getTags($limit = 20) {
    $key = npg_loggedin() ? 'user' : 'guest';
    $cache = getOption('verso_tagcloud_cache');
    $cache = $cache ? @unserialize($cache) : array();
    if (!is_array($cache)) {
        $cache = array();
    }
    if (isset($cache[$key]) && $cache[$key]['t'] > time() - 21600) {
        return $cache[$key]['tags'];
    }
    $tags = getAllTagsUnique(NULL, 1, true);
    $tags = is_array($tags) ? $tags : array();
    arsort($tags);
    $tags = array_slice($tags, 0, $limit, true);
    $cache[$key] = array('t' => time(), 'tags' => $tags);
    setOption('verso_tagcloud_cache', serialize($cache));
    return $tags;
}

/** The most used tags as small pills. */
function verso_printTags($limit = 20) {
    $tags = verso_getTags($limit);
    if (!$tags) {
        return;
    }
    $keys = array_keys($tags);
    localeSort($keys);
    ?>
    <section class="side-block">
        <h2 class="side-block__title"><?php echo gettext('Tags'); ?></h2>
        <ul class="tag-list">
            <?php
            foreach ($keys as $tag) {
                $link = SearchEngine::getURL(SearchEngine::searchQuote($tag), '', 'tags', 0, array('albums' => NULL));
                ?>
                <li><a href="<?php echo html_encode($link); ?>" rel="nofollow"><?php echo html_encode($tag); ?></a></li>
            <?php } ?>
        </ul>
    </section>
    <?php
}

/**
 * Own links ("blogroll"): one link per line in the theme option, "Name | https://address".
 * A line with only an address shows the address as the name.
 */
function verso_getLinks() {
    $links = array();
    foreach (preg_split('~\R~u', (string) getOption('verso_links')) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $parts = array_map('trim', explode('|', $line, 2));
        if (count($parts) == 2) {
            list($name, $url) = $parts;
        } else {
            $name = $url = $parts[0];
        }
        if (!preg_match('~^(https?://|/)~i', $url)) {
            continue; // only web addresses and addresses on this site
        }
        $links[] = array($name !== '' ? $name : $url, $url);
    }
    return $links;
}

function verso_printLinks() {
    $links = verso_getLinks();
    if (!$links) {
        return;
    }
    ?>
    <section class="side-block">
        <h2 class="side-block__title"><?php echo gettext('Links'); ?></h2>
        <ul class="side-list">
            <?php foreach ($links as $l) { ?>
                <li><a href="<?php echo html_encode($l[1]); ?>"<?php echo preg_match('~^https?://~i', $l[1]) ? ' rel="noopener"' : ''; ?>><?php echo html_encode($l[0]); ?></a></li>
            <?php } ?>
        </ul>
    </section>
    <?php
}

function verso_printRSS() {
    global $_zenpage_news_enabled;
    if (!extensionEnabled('rss')) {
        return;
    }
    $has = false;
    ob_start();
    if ($_zenpage_news_enabled && getOption('RSS_articles')) {
        printRSSLink('News', '', gettext('Subscribe by RSS') . ' »', '', false, 'rss');
        $has = true;
    } else if (getOption('RSS_album_image')) {
        printRSSLink('Gallery', '', gettext('Subscribe by RSS') . ' »', '', false, 'rss');
        $has = true;
    }
    $html = ob_get_clean();
    if (!$has || trim($html) === '') {
        return;
    }
    ?>
    <section class="side-block side-block--rss">
        <h2 class="side-block__title"><?php echo gettext('News by RSS'); ?></h2>
        <p><?php echo gettext('New articles come to your feed reader.'); ?></p>
        <?php echo $html; ?>
    </section>
    <?php
}

/**
 * Sub pages of the current page as one row.
 */
function verso_printSubPages() {
    ob_start();
    printPageMenu('list-sub', '', '', 'pages-list', 'active');
    $html = trim(ob_get_clean());
    if ($html === '') {
        return;
    }
    $html = preg_replace('~</?ul[^>]*>~i', '', $html);
    echo '<nav class="sub-pages" aria-label="' . html_encode(gettext('Pages')) . '"><ul>' . $html . '</ul></nav>';
}

/**
 * Menu entry for the favorites (the plugin prints nothing for the list that is displayed).
 */
function verso_printFavoritesMenu() {
    global $_myFavorites, $_gallery_page;
    if ($_gallery_page == 'favorites.php' && is_object($_myFavorites)) {
        $text = get_language_string(getOption('favorites_linktext'));
        $instance = $_myFavorites->instance;
        $display = $text . ($instance ? '[' . $instance . ']' : '');
        echo '<a href="' . html_encode($_myFavorites->getLink(NULL, $instance)) . '" class="favorite_link">' . html_encode($display) . '</a>';
    }
    printFavoritesURL();
}
