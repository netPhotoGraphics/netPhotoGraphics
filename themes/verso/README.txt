Verso - a light, text-first blog theme for netPhotoGraphics
===========================================================

Author: Martin Kroul. Built on the structure of the Nova and Atelier themes.
Developed in collaboration with Claude (AI assistant by Anthropic). GPL v2 or later.

Status: first version (skeleton), syntax checked, NOT yet tested on a running site.

Install: copy the folder "verso" to /themes/, select it in Admin > Gallery > Themes
and save the theme options once (this creates the defaults and the "verso" menu).

Features
- the blog (Zenpage news) is the home page; the latest article is shown big, the others as a list
  (the gallery can be the home page instead: option "Home page")
- a sidebar on every page: search, About (me / the blog / own heading; text of a Zenpage page or
  a text from the options), categories, most used tags, own links (Name | https://address), RSS
- article: category, author, date, reading time, tags, share links (scriptless-socialsharing),
  previous/next, related articles (related_items), comments
- gallery pages (albums, images, search, favorites, archive) in the same look
- no JavaScript at all; light / dark colours follow the device (or are forced in the options)
- responsive: on a phone the sidebar goes below the content and the menu opens from a "Menu" button
  (up to 600 px wide; the HTML popover attribute, no script. Browsers without popover just show the menu in the header)

Plugins used when enabled: rss, comment_form, contact_form, scriptless-socialsharing, related_items,
html_meta_tags (the og: tags), menu_manager (option "Use custom menu"; sub-levels open as a drop-down), favoritesHandler, daily-summary.

Not included (they need JavaScript): a dark-mode button, a lightbox.
