<?php

// force UTF-8 Ø

if (!defined('WEBPATH')) {
    die();
}

if (verso_homeIsNews()) {
    // the blog is the home page: the news list
    include('news.php');
} else {
    include('gallery.php');
}
