<?php
/**
 * support functions for Admin
 *
 * @author Stephen Billard (sbillard)
 *
 * @package admin
 */
// force UTF-8 Ø
require_once(__DIR__ . '/functions.php');

/**
 * Print the header for all admin pages. Starts at <DOCTYPE> but does not include the </head> tag,
 * in case there is a need to add something further.
 *
 * @param string $tab the album page
 * @param string $subtab the sub-tab if any
 */
function printAdminHeader($tab, $subtab = NULL) {
	global $_Script_processing_timer, $_admin_tab, $_admin_subtab, $_gallery, $_admin_menu, $_RTL_css, $tabtext, $subtabtext;
	$_admin_tab = $tab;
	if (isset($_GET['tab'])) {
		$_admin_subtab = sanitize($_GET['tab'], 3);
	} else {
		$_admin_subtab = $subtab;
	}
	$tabtext = ucfirst($_admin_tab);
	$tabrow = NULL;
	foreach ($_admin_menu as $key => $tabrow) {
		if ($key == $_admin_tab) {
			$tabtext = ucfirst($tabrow['text']);
			break;
		}
		$tabrow = NULL;
	}
	if (empty($_admin_subtab) && $tabrow && isset($tabrow['default'])) {
		$_admin_subtab = $_admin_menu[$_admin_tab]['default'];
	}
	$subtabtext = '';
	if ($_admin_subtab && $tabrow && array_key_exists('subtabs', $tabrow) && $tabrow['subtabs']) {
		foreach ($tabrow['subtabs'] as $key => $link) {
			preg_match('~tab=(.*?)(&|$)~', $link, $matches);
			if (isset($matches[1])) {
				if ($matches[1] == $_admin_subtab) {
					$subtabtext = '-' . ucfirst($key);
					break;
				}
			}
		}
	}

	$multi = getOption('multi_lingual');
	header('Content-Type: text/html; charset=' . LOCAL_CHARSET);
	header("Content-Security-Policy: default-src " . FULLWEBPATH . "/ 'unsafe-inline' 'unsafe-eval'; img-src 'self'");
	header('X-Frame-Options: deny');
	header('X-Content-Type-Options: nosniff');
	header('Referrer-Policy: origin');

	if (npg_loggedin()) {
		header("Cache-Control: private; max-age=60; must-revalidate;"); // HTTP 1.1.
	} else {
		//	try to prevent browser, etc. from caching login form
		header("Cache-Control: no-cache; private; no-store; must-revalidate"); // HTTP 1.1.
		header("Pragma: no-cache"); // HTTP 1.0.
		header("Expires: 0"); // Proxies.
	}
	npgFilters::apply('admin_headers');
	?>
	<!DOCTYPE html>
	<html<?php i18n::htmlLanguageCode(); ?>>
		<head>
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<link rel="icon" type="image/x-icon" href="<?php echo FULLWEBPATH; ?>/favicon.ico">
			<?php
			printStandardMeta();
			load_jQuery_CSS();
			scriptLoader(CORE_SERVERPATH . 'admin.css');
			scriptLoader(CORE_SERVERPATH . 'button.css');
			scriptLoader(CORE_SERVERPATH . 'loginForm.css');

			if ($_RTL_css) {
				scriptLoader(CORE_SERVERPATH . 'admin-rtl.css');
			}
			if ($multi) {
				scriptLoader(CORE_SERVERPATH . 'js/msdropdown/dd.css');
			}
			?>

			<title><?php echo sprintf(gettext('%1$s %2$s: %3$s%4$s'), html_encode($_gallery->getTitle()), gettext('Admin'), html_encode(strip_tags($tabtext)), html_encode(strip_tags($subtabtext))); ?></title>
			<?php
			load_jQuery_scripts('admin');
			scriptLoader(CORE_SERVERPATH . 'js/admin.js', 'async');
			scriptLoader(CORE_SERVERPATH . 'js/admin-menu.js', 'async');
			scriptLoader(CORE_SERVERPATH . 'js/jquery.scrollTo.min.js', 'async');

			if (extensionEnabled('touchPunch')) {
				scriptLoader(CORE_SERVERPATH . 'js/jquery.ui.touch-punch.min.js', 'async');
			}
			if ($multi) {
				scriptLoader(CORE_SERVERPATH . 'js/msdropdown/jquery.dd.min.js', 'async');
			}
			if (getOption('dirtyform_enable')) {
				scriptLoader(CORE_SERVERPATH . 'js/dirtyforms/jquery.dirtyforms.min.js');
			}
			?>
			<script>

				function setClean(id) {
					$('form#' + id).removeClass('tinyDirty');
				}
	<?php
	if ($multi) {
		?>
					function lsclick(key, id) {
						$('.lbx-' + id).hide();
						$('#lb' + key + '-' + id).show();
						$('.lbt-' + id).removeClass('selected');
						$('#lbt-' + key + '-' + id).addClass('selected');
					}
		<?php
	}
	?>
				jQuery(function ($) {
					$(".fade-message").fadeTo(5000, 1).fadeOut(1000);
				});
				window.addEventListener('load', function () {
					var high = $('.navigation').height() - 65;
					$('#container').css('min-height', high);
					$('.tabbox').css('min-height', high);
	<?php
	if (npgFilters::has_filter('admin_head', 'colorbox::css')) {
		?>
						$("a.colorbox").colorbox({
							maxWidth: "98%",
							maxHeight: "98%",
							close: '<?php echo addslashes(gettext("close")); ?>'
						});
		<?php
	}
	if ($multi) {
		?>
						try {
							$('.languageSelector').msDropDown();
						} catch (e) {
							alert(e.message);
						}
		<?php
	}
	if (getOption('dirtyform_enable')) {
		?>
						$.DirtyForms.ignoreClass = 'ignoredirty';
						$('form.dirtylistening').dirtyForms({debug: true});
		<?php
	}
	?>

				}, false);
			</script>
			<?php
			npgFilters::apply('admin_head');
			$_Script_processing_timer["preamble($tab)"] = microtime(true);
		}

		function printSortableHead() {
			scriptLoader(CORE_SERVERPATH . 'js/jquery.mjs.nestedSortable.js', 'async')
			?>
			<!--Nested Sortables-->
			<script>
				//<!-- <![CDATA[
				window.addEventListener('load', function () {

					$('ul.page-list').nestedSortable({
						disableNesting: 'no-nest',
						forcePlaceholderSize: true,
						handle: 'div',
						items: 'li',
						opacity: .6,
						placeholder: 'placeholder',
						tabSize: 25,
						tolerance: 'intersect',
						toleranceElement: '> div',
						listType: 'ul',
						change: function (event, ui) {
							$('#sortableListForm').addClass('dirty');
						}
					});
					$('.serialize').click(function () {
						serialized = $('ul.page-list').nestedSortable('serialize');
						if (serialized != original_order) {
							$('#serializeOutput').html('<input type="hidden" name="order" size="30" maxlength="1000" value="' + serialized + '" />');
						}
					})
					var original_order = $('ul.page-list').nestedSortable('serialize');
				}, false);
			</script>
			<!--Nested Sortables End-->
			<?php
		}

		function printSortableDirections($lead) {
			?>
		<p>
			<?php echo $lead; ?>
			<span onclick="$('#dragInstructions').toggle();" style="cursor: pointer;"><?php echo INFORMATION_BLUE; ?></span>
		</p>
		<p id="dragInstructions" style="display: none;">
			<?php echo gettext('To move a sub-item out from its list you must drag it out via the bottom of the list. That is drag it to past the last item in the sub-list then drag it left and drop it. Then you can move it into to another sub-list. If you are moving out multiple levels you must repeat the move process for each level.'); ?>
		</p>
		<?php
	}

	/**
	 * Print the footer <div> for the bottom of all admin pages.
	 *
	 * @param string $addl additional text to output on the footer.
	 * @author Todd Papaioannou (lucky@luckyspin.org)
	 * @since  1.0.0
	 */
	function printAdminFooter($addl = '') {
		global $_Script_processing_timer, $_server_timezone;
		?>
		<div id="footer">
			<span id="footer_left">
				<?php printLanguageSelector(true); ?>
			</span>
			<span id="footer_right">
				<?php
				echo '<span class="npglogo"><a href="https://netPhotoGraphics.org" title="' . gettext('A simpler media content management system') . '">' . swLogo() . '</a></span> ' . sprintf(gettext('version %1$s'), NETPHOTOGRAPHICS_VERSION_CONCISE);

				if (!empty($addl)) {
					echo ' | ' . $addl;
				}
				?>
				| <a href="<?php echo getAdminLink('license.php'); ?>" title="<?php echo gettext('netPhotoGraphics license'); ?>"><?php echo gettext('License'); ?></a>
				| <a href="https://<?php echo GITHUB; ?>/discussions" title="<?php echo gettext('netPhotoGraphics Discussions'); ?>"><?php echo gettext('Discussions'); ?></a>
				| <a href="https://<?php echo GITHUB; ?>/issues" title="<?php echo gettext('Support'); ?>"><?php echo gettext('Support'); ?></a>
				| <a href="https://<?php echo GITHUB; ?>/commits/master" title="<?php echo gettext('View Change log'); ?>"><?php echo gettext('Change log'); ?></a>
				| <?php
				//	we assume no  use of formatted dates past this point as we are done generating the admin page
				date_default_timezone_set($_server_timezone);
				printf(gettext('Server date: %s %2$s'), date('Y-m-d H:i:s'), $_server_timezone);
				?>
			</span>
		</div>
		<script>
			startingPosition = $('.navigation').position().top + 10;
			// ===== Scroll to Top ====
			$(window).scroll(function () {
				var scroll = $(this).scrollTop();
				if (scroll > startingPosition) {
					$('.navigation').offset({top: scroll});
				} else {
					$('.navigation').offset({top: startingPosition});
				}

				if (scroll >= 50) {        // If page is scrolled more than 50px
					$('#return-to-top').fadeIn(200); // Fade in the arrow
				} else {
					$('#return-to-top').fadeOut(200); // Else fade out the arrow
				}
			});
			$('#return-to-top').click(function () {      // When arrow is clicked
				$('body,html').animate({
					scrollTop: 0                       // Scroll to top of body
				}, 400);
			});</script>
		<?php
		npgFilters::apply('admin_close');
		db_close(); //	close the database as we are done
		$_Script_processing_timer['admin_body'] = microtime(true);

		if (TEST_RELEASE) {
			echo "\n";
			$first = $last = array_shift($_Script_processing_timer);
			foreach ($_Script_processing_timer as $step => $cur) {
				printf("<!-- " . gettext('Script processing %1$s: %2$.6f seconds') . " -->\n", $step, $cur - $last);
				$last = $cur;
			}
			if (count($_Script_processing_timer) > 1) {
				printf("<!-- " . gettext('Script processing total: %.6f seconds') . " -->\n", $last - $first);
			}
		}
	}

	function datepickerJS() {
		global $_current_locale;
		$lang = str_replace('_', '-', $_current_locale);
		if (!file_exists(CORE_SERVERPATH . 'js/jqueryui/i18n/datepicker-' . $lang . '.js')) {
			$lang = substr($lang, 0, 2);
			if (!file_exists(CORE_SERVERPATH . 'js/jqueryui/i18n/datepicker-' . $lang . '.js')) {
				$lang = '';
			}
		}
		if (!empty($lang)) {
			scriptLoader(CORE_SERVERPATH . 'js/jqueryui/i18n/datepicker-' . $lang . '.js');
		}
	}

	function applyButton($options = array()) {
		if (isset($options['buttonClass'])) {
			$options['buttonClass'] .= ' submitbutton';
		} else {
			$options['buttonClass'] = 'submitbutton';
		}
		npgButton('submit', CHECKMARK_GREEN . ' ' . gettext("Apply"), $options);
	}

	function resetButton($options = array()) {
		if (isset($options['buttonClass'])) {
			$options['buttonClass'] .= ' resetbutton';
		} else {
			$options['buttonClass'] = 'resetbutton';
		}
		npgButton('reset', CROSS_MARK_RED . '	' . gettext("Reset"), $options);
	}

	function backButton($options = array()) {
		if (isset($options['buttonClass'])) {
			$options['buttonClass'] .= ' backbutton';
		} else {
			$options['buttonClass'] = 'backbutton';
		}
		npgButton('button', BACK_ARROW_BLUE . ' ' . gettext("Back"), $options);
	}

	function viewButton($options = array()) {
		if (isset($options['buttonClass'])) {
			$options['buttonClass'] .= ' viewbutton';
		} else {
			$options['buttonClass'] = 'viewbutton';
		}
		npgButton('button', BULLSEYE_BLUE . ' ' . gettext('View'), $options);
	}

	function get_npgButton($buttonType, $buttonText, $options = array()) {
		ob_start();
		npgButton($buttonType, $buttonText, $options);
		$button = ob_get_clean();
		return $button;
	}

	/**
	 * Print the html required to display the logo and links in the top section of the admin page.
	 *
	 * @author Todd Papaioannou (lucky@luckyspin.org)
	 * @since  1.0.0
	 */
	function printLogoAndLinks() {
		global $_current_admin_obj, $_admin_tab, $_admin_subtab, $_gallery, $tabtext, $subtabtext;
		?>
		<div id="admin_head">
			<span id="administration">
				<?php printSiteLogoImage(sprintf(gettext('%1$s Administration'), html_encode($_gallery->getTitle())), sprintf(gettext('%1$s administration:%2$s%3$s'), html_encode($_gallery->getTitle()), html_encode($tabtext), html_encode($subtabtext))); ?>
			</span>
			<span id="links">
				<?php
				if (is_object($_current_admin_obj) && !$_current_admin_obj->reset) {
					$last = $_current_admin_obj->getLastlogon();
					?>

					<?php
					if (empty($last)) {
						$msg = gettext('Logged in as %1$s');
					} else {
						$msg = gettext('Logged in as %1$s (last login %2$s)');
					}
					$user = $_current_admin_obj->getUser();
					printf($msg, '<a href = "' . getAdminLink('admin-tabs/users.php') . '?user=' . $user . '&page=admin&tab=users" title = "' . gettext('go to user profile') . '">' . $user . '</a>', $last);
					?>
					</a>
					<?php
					if ($_current_admin_obj->logout_link) {
						$link = getAdminLink('admin.php') . '?logout=1';
						?>
						&nbsp; | &nbsp; <a href="<?php echo $link; ?>" id="admin_logout"><?php echo gettext("Log Out"); ?></a> &nbsp; | &nbsp;
						<?php
					}
				}
				?>
				<a href="<?php echo FULLWEBPATH; ?>/">
					<?php
					$t = $_gallery->getTitle();
					if (!empty($t)) {
						printf(gettext("View <em>%s</em>"), $t);
					} else {
						echo gettext("View gallery index");
					}
					?>
				</a>
			</span>
		</div>
		<a href="javascript:" id="return-to-top" class="ignoredirty" title="<?php echo gettext('return to top'); ?>"></a>
		<?php
	}

	function printSetupWarning() {
		list($versionDiff, $needs, $restore, $found) = checkSignature(0);
		$found = array_diff($found, $restore, array('setup-functions.php', 'icon.php', 'setup.css'));
		if (npg_loggedin(ADMIN_RIGHTS)) {
			if (!empty($found)) {
				?>
				<div class="warningbox">
					<h2><?php echo gettext('Your Setup scripts are not protected.'); ?></h2>
					<?php
					echo gettext('The Setup environment is not totally secure, you should protect the scripts to thwart hackers.') . ' ';
					if (npgFunctions::hasPrimaryScripts()) {
						echo '<a href="' . getAdminLink('admin.php') . '?action=protect_setup&XSRFToken=' . getXSRFToken('protect_setup') . '">' . gettext('Protect the scripts.') . '</a>';
					} else {
						$clone = clonedFrom();
						$base = substr(SERVERPATH, 0, strlen(SERVERPATH) - strlen(WEBPATH));
						if (strpos($base, $clone) == 0) {
							$base = substr($clone, strlen($base));
							$link = $base . '/' . CORE_FOLDER . '/admin.php';
							$source = '<a href="' . $link . '">' . $_SERVER['HTTP_HOST'] . $base . '</a>';
						} else {
							$source = $clone;
						}
						echo sprintf(gettext('You must protect the scripts from %1$s'), $source);
					}
					?>
				</div>
				<?php
				return 2;
			}
			return 1;
		}
		return empty($found) ? 0 : 2;
	}

	/**
	 * Print the nav tabs for the admin section. We determine which tab should be highlighted
	 * from the $_GET['page']. If none is set, we default to "home".
	 *
	 * @author Todd Papaioannou (lucky@luckyspin.org)
	 * @since  1.0.0
	 */
	function printTabs($tab = NULL) {
		global $_admin_menu, $_admin_tab;
		$_SESSION['navigation_tabs'] = $_admin_menu; //	mostly for refresh_metadata which cannot load plugins
		?>
		<div class="navigation">
			<ul>
				<?php
				$bottom = count($_admin_menu);
				$loc = -1;
				foreach ($_admin_menu as $key => $atab) {
					if (isset($atab['link'])) {
						if (strpos($atab['link'], FULLHOSTPATH) === false) {
							$atab['link'] = FULLHOSTPATH . $atab['link'];
						}
						if (array_key_exists('alert', $_admin_menu[$key])) {
							$alert = $_admin_menu[$key]['alert'];
						} else {
							$alert = array();
						}
						$class = '';
						$activeTab = $_admin_tab == $key;
						if ($activeTab) {
							$class .= 'active';
						}
						if (!empty($alert)) {
							$class .= ' nav-alert';
						}

						$class = ' class="' . $class . '"';
						$subtabs = $_admin_menu[$key]['subtabs'];
						$hasSubtabs = !empty($subtabs) && is_array($subtabs);
						$loc++;
						?>
						<li<?php if ($hasSubtabs) echo ' class="has-sub"'; ?>>
							<a href="<?php echo html_encode($atab['link']); ?>" <?php echo $class; ?>><?php echo html_encodeTagged(ucfirst($atab['text'])); ?></a>
							<?php
							if ($hasSubtabs) { // don't print <ul> if there is nothing
								if (!(isset($atab['ordered']) && $atab['ordered'])) {
									ksort($subtabs, SORT_NATURAL);
								}
								$high = count($subtabs);
								if ($high > 2) {
									$_top = $loc - floor(0.5 * $high);
									$_bottom = $loc + ceil(0.5 * $high);
									if ($_top >= 0 && $_bottom <= $bottom) { //	fits within the bounds
										$position = floor(0.5 * $high);
									} else {
										if ($_bottom > $bottom) { //	overflows at bottom
											if ($loc - $high + 1 > 0) { //	won't overflow at top
												$position = $high - 1; //	align to the bottom
											} else {
												$position = $loc; //	align to top and let the bottom overflow
											}
										} else { //	overflows at the top only
											$position = $loc; //	align to the top
										}
									}
								} else {
									$position = 0; //	align to self
								}
								?>
								<ul<?php if ($position) echo ' style = "margin-top: -' . ($position * 28) . 'px;"' ?>>
									<?php
									if ($activeTab) {
										if (isset($_GET['tab'])) {
											$subtab = sanitize($_GET['tab']);
										} else {
											if (isset($_admin_menu[$key]['default'])) {
												$subtab = $_admin_menu[$key]['default'];
											} else {
												$subtab = NULL;
											}
										}
									}

									foreach ($subtabs as $subkey => $link) {
										$subclass = '';
										if ($activeTab) {
											preg_match('~tab =(.*?)(&|$)~  ', $link, $matches);
											if (isset($matches[1])) {
												if ($matches[1] == $subtab) {
													$subclass = 'active ';
												}
											}
										}
										if ($link) {
											switch ($link[0]) {
												case '?':
													$request = mb_parse_url(getRequestURI());
													if (isset($request['query'])) {
														$link .= '&' . $request['query'];
													}
													$link = ' href = "' . getAdminLink($request['path']) . html_encode($link) . '"';
													break;
												case'/':
													if (strpos($link, CORE_FOLDER) == 1) {
														//	shouldn' t have been coded that way, but oh, well!
														$link = str_replace('/' . CORE_FOLDER . '/', '', $link);
													} else {
														$link = ' href="' . FULLWEBPATH . html_encode($link) . '"';
														break;
													}
												default:
													$parts = explode('?', $link);
													$path = $parts[0];
													if (isset($parts[1])) {
														$q = '?' . $parts[1];
													} else {
														$q = '';
													}
													$link = ' href="' . getAdminLink($path) . html_encode($q) . '"';
													break;
											}

											if (in_array($subkey, $alert)) {
												$subclass = ' class="' . $subclass . 'nav-alert"';
											} else if ($subclass) {
												$subclass = ' class="' . trim($subclass) . '"';
											}
											?>
											<li>
												<a<?php echo $link; ?><?php echo $subclass; ?>>
													<?php echo html_encodeTagged(ucfirst($subkey)); ?>
												</a>
											</li>
											<?php
										} else {
											?>
											<li>
												<?php echo $subkey; ?>
											</li>
											<?php
										}
									} // foreach end
									?>
								</ul>
								<?php
							} // subtabs
							?>
						</li>
						<?php
					}
				}
				?>
			</ul>
		</div>
		<br class="clearall" /><!-- needed so the nav sits correctly -->
		<?php
	}

	function getTabName($page, $tab) {
		global $_admin_menu;
		foreach ($_admin_menu[$page]['subtabs'] as $text => $link) {
			if (strpos($link, 'tab=' . $tab) !== false) {
				return $text;
			}
		}
		return str_replace('_', ' ', $tab);
	}

	function getTabLink($page, $tab) {
		global $_admin_menu;
		foreach ($_admin_menu[$page]['subtabs'] as $text => $link) {
			if (strpos($link, 'tab=' . $tab) !== false) {
				return $link;
			}
		}
		return false;
	}

	function getCurrentTab() {
		global $_admin_menu, $_admin_tab, $_admin_subtab;
		if ($_admin_tab && isset($_admin_menu[$_admin_tab]['subtabs'])) {
			$tabs = $_admin_menu[$_admin_tab]['subtabs'];
		} else {
			$tabs = NULL;
		}
		if (!is_array($tabs))
			return $_admin_subtab;

		$current = $_admin_subtab;
		if (isset($_GET['tab'])) {
			$test = sanitize($_GET['tab']);
			foreach ($tabs as $link) {
				preg_match('~tab=(.*?)(&|$)~', $link, $matches);
				if (isset($matches[1])) {
					if ($test == $matches[1]) {
						$current = $test;
						break;
					}
				}
			}
		}
		if (empty($current)) {
			if (isset($_admin_menu[$_admin_tab]['default'])) {
				$current = $_admin_menu[$_admin_tab]['default'];
			} else if (empty($_admin_subtab)) {
				$current = reset($tabs);
				$i = strrpos($current, 'tab=');
				$amp = strrpos($current, '&');
				if ($i === false) {
					$current = '';
				} else {
					if ($amp > $i) {
						$current = substr($current, 0, $amp);
					}
					$current = substr($current, $i + 4);
				}
			} else {
				$current = $_admin_subtab;
			}
		}
		return $current;
	}

	function setAlbumSubtabs($album) {
		global $_admin_menu;
		$albumlink = '?page=edit&album=' . urlencode($album->name);
		$default = '';
		$_admin_menu['edit']['subtabs'] = array();
		$subrights = $album->subRights();
		if (isset($_GET['tab'])) {
			$tab = sanitize($_GET['tab']);
		} else {
			$tab = false;
		}

		if (!$album->isDynamic()) {
			if ($c = $album->getNumImages()) {
				if ($subrights & (MANAGED_OBJECT_RIGHTS_UPLOAD || MANAGED_OBJECT_RIGHTS_EDIT)) {
					$_admin_menu['edit']['subtabs'] = array_merge(
									array(gettext('Images') => 'admin-tabs/edit.php' . $albumlink . '&tab=imageinfo'), $_admin_menu['edit']['subtabs']
					);
					$default = 'imageinfo';
				}
				if ($c > 1 && $subrights & MANAGED_OBJECT_RIGHTS_EDIT) {
					$_admin_menu['edit']['subtabs'] = array_merge(
									array(gettext('Image order') => 'admin-tabs/albumsort.php' . $albumlink . '&tab=sort'), $_admin_menu['edit']['subtabs']
					);
				}
			}
			$subalbums = $album->getAlbums();
			if (!empty($subalbums)) {
				$add[gettext('Subalbums')] = 'admin-tabs/edit.php' . $albumlink . '&tab=subalbuminfo';
				if ($tab == 'subalbuminfo' && count($subalbums) > 1 || $tab == 'massedit') {
					$add[gettext('Mass-edit subalbums')] = 'admin-tabs/edit.php' . $albumlink . '&tab=massedit';
				}
				$_admin_menu['edit']['subtabs'] = array_merge($add, $_admin_menu['edit']['subtabs']);
				$default = 'subalbuminfo';
			}
		}
		if ($subrights & MANAGED_OBJECT_RIGHTS_EDIT) {
			$_admin_menu['edit']['subtabs'] = array_merge(
							array(gettext('Album') => 'admin-tabs/edit.php' . $albumlink . '&tab=albuminfo'), $_admin_menu['edit']['subtabs']
			);
			$default = 'albuminfo';
		}

		$_admin_menu['edit']['default'] = $default;
		if (isset($_GET['tab'])) {
			return sanitize($_GET['tab']);
		}
		if ($tab) {
			return $tab;
		}
		return $default;
	}

	/**
	 * Used for checkbox and radiobox form elements to compare the $checked value with the $current.
	 * Echos the attribute `checked="checked`
	 * @param mixed $checked
	 * @param mixed $current
	 */
	function checked($checked, $current) {
		if ($checked == $current)
			echo ' checked="checked"';
	}

	function getJavaCookie($cookie) {
		if (isset($_COOKIE[$cookie])) {
			return $_COOKIE[$cookie];
		} else {
			return NULL;
		}
	}

	/**
	 * checks the java cookie of an edit selector to see if it is enabled
	 * Used in saves to leave the state unchanged it the selector is disabled
	 *
	 * @param string $selector
	 * @return bool true if the selector is enabled
	 */
	function editSelectorEnabled($selector) {
		if (isset($_COOKIE[$selector])) {
			return strtolower($_COOKIE[$selector]) == 'true';
		} else {
			return true;
		}
	}

	/**
	 * generates a list of albums that are authorized by the rights.
	 * Note: dynamic albums do not grant upload rights so are not returned if
	 * UPLOAD rights are requested.
	 *
	 * @global obj $_gallery
	 * @param obj $curAlbum Optional object of the album to start with
	 * @param int $rights Rights constant to filter album access by.
	 *
	 * @return array list of albums
	 */
	function genAlbumList($curAlbum = NULL, $rights = UPLOAD_RIGHTS | MANAGED_OBJECT_RIGHTS_UPLOAD) {
		global $_gallery;
		$returnDynamic = !($rights & (UPLOAD_RIGHTS | MANAGED_OBJECT_RIGHTS_UPLOAD));

		$list = array();
		if (is_null($curAlbum)) {
			$albums = array();
			$albumsprime = $_gallery->getAlbums(0);
			foreach ($albumsprime as $album) { // check for rights
				$albumobj = newAlbum($album);
				if ($albumobj->isMyItem($rights)) {
					$albums[] = $album;
				}
			}
		} else {
			$albums = $curAlbum->getAlbums(0);
		}

		if (is_array($albums)) {
			foreach ($albums as $folder) {
				$album = newAlbum($folder);
				if ($album->isDynamic()) {
					if ($returnDynamic) {
						$list[$album->getFileName()] = $album->getTitle();
					}
				} else {
					$list[$album->getFileName()] = $album->getTitle();
					$list = array_merge($list, genAlbumList($album, $rights)); /* generate for subalbums */
				}
			}
		}
		return $list;
	}

	/**
	 * Returns the move_copy_remove album list
	 *
	 * @staticvar array $list
	 * @return arrau
	 */
	function mcr_albumlist() {
		static $list = [];
		if (empty($list)) {
			// one time generation of this list.
			$list = genAlbumList();
		}
		return $list;
	}

	/**
	 *
	 * @param string $text
	 * @param string $key
	 * @param int $min
	 * @param int $max
	 * @param int $v current value
	 */
	function putSlider($text, $postkey, $min, $max, $v, $showValue = true, $onChange = null, $form = null) {
		?>
		<style>
			#<?php echo $postkey; ?>-handle {
				width: 3em;
				height: 1.6em;
				top: 50%;
				margin-top: -.8em;
				text-align: center;
				line-height: 1.6em;
			}
		</style>
		<span id="slider_display-<?php echo $postkey; ?>" class="slider">
			<?php echo $text; ?>
			<input type="hidden" id="<?php echo $postkey; ?>" name="<?php echo $postkey; ?>" size="2" value="<?php echo $v; ?>" />
		</span>

		<script>
			var resetVal<?php echo $postkey; ?> = $("#<?php echo $postkey; ?>").val();

	<?php
	if ($form) {
		?>
				$('form#form_options').attr("onreset", $('form#form_options').attr("onreset") + '$("#slider-<?php echo $postkey; ?>").slider("value", resetVal<?php echo $postkey; ?>);');
		<?php
		if ($showValue) {
			?>
					$('form#form_options').attr("onreset", $('form#form_options').attr("onreset") + '$("#<?php echo $postkey; ?>-handle").text(resetVal<?php echo $postkey; ?>);');
			<?php
		}
	}
	?>
			$(function () {
				var handle = $("#<?php echo $postkey; ?>-handle");
				$("#slider-<?php echo $postkey; ?>").slider({
					startValue: <?php echo (int) $v; ?>,
					value: <?php echo (int) $v; ?>,
					min: <?php echo (int) $min; ?>,
					max: <?php echo (int) $max; ?>,
					create: function () {
	<?php
	if ($showValue) {
		?>
							handle.text($(this).slider("value"));
		<?php
	}
	?>
					},
					slide: function (event, ui) {
	<?php
	if ($showValue) {
		?>
							handle.text(ui.value);
		<?php
	}
	if ($form) {
		?>
							$('form#<?php echo $form; ?>').addClass("dirty");
		<?php
	}
	?>
						$("#<?php echo $postkey; ?>").val(ui.value);
	<?php
	if ($onChange) {
		echo "$onChange(ui.value);\n";
	}
	?>
					}
				});
				$("#<?php echo $postkey; ?>").val($("#slider-<?php echo $postkey; ?>").slider("value"));
			});
		</script>
		<div style="padding-top: 6px;">
			<div id="slider-<?php echo $postkey; ?>">
				<div id="<?php echo $postkey; ?>-handle" class="ui-slider-handle"></div>
			</div>
		</div>
		<br />
		<?php
	}

	define('CUSTOM_OPTION_PREFIX', '_CUSTOM_');
	/**
	 * Generates the HTML for custom options (e.g. theme options, plugin options, etc.)
	 * Note: option names may not contain '.', '+', nor '%' as PHP POST handling will replace
	 * these with an underscore.
	 *
	 * @param object $optionHandler the object to handle custom options
	 * @param string $indent used to indent the option for nested options
	 * @param object $album if not null, the album to which the option belongs
	 * @param bool $hide set to true to hide the output (used by the plugin-options folding
	 * $paran array $supportedOptions pass these in if you already have them
	 * @param bool $theme set true if dealing with theme options
	 * @param string $initial initila show/hide state
	 *
	 * Custom options:
	 *    OPTION_TYPE_TEXTBOX:							A textbox
	 *    OPTION_TYPE_PASSWORD:							A passowrd textbox
	 *    OPTION_TYPE_CLEARTEXT:						A textbox, but no sanitization on save
	 * 		OPTION_TYPE_NUMBER:								A small textbox for numbers. NOTE: the default allows only positive integers
	 * 																				(i.e. 'step' defaults to 1.) If you need	other values supply a "limits" element, e.g:
	 * 																				'limits' => array('min' => -25, 'max'=> 25, 'step' => 0.5)
	 * 		OPTION_TYPE_SLIDER								A number but with a slider that changes the value
	 *    OPTION_TYPE_CHECKBOX:							A checkbox
	 *    OPTION_TYPE_CUSTOM:								Handled by $optionHandler->handleOption()
	 *    OPTION_TYPE_TEXTAREA:							A textarea
	 *    OPTION_TYPE_RICHTEXT:							A textarea with WYSIWYG editor attached
	 * 		OPTION_TYPE_CLEATTEXTAREA:				A "cleartext" textarea
	 * 		OPTION_TYPE_RADIO:								Radio buttons (button names are in the 'buttons' index of the supported options array)
	 *    OPTION_TYPE_SELECTOR:							Selector (selection list is in the 'selections' index of the supported options array
	 * 																				null_selection contains the text for the empty selection. If not present there
	 * 																				will be no empty selection)
	 *    OPTION_TYPE_CHECKBOX_ARRAY:				Checkbox array (checkbox list is in the 'checkboxes' index of the supported options array.)
	 * 		OPTION_TYPE_CHECKBOX_ARRAYLIST:		Same as OPTION_TYPE_CHECKBOX_ARRAY but the set values will be stored as an array
	 *    OPTION_TYPE_CHECKBOX_UL:					Checkbox UL (checkbox list is in the 'checkboxes' index of the supported options array.)
	 * 		OPTION_TYPE_CHECKBOX_ULLIST:			Same as OPTION_TYPE_CHECKBOX_UL but the set values will be stored as an array
	 *    OPTION_TYPE_COLOR_PICKER:					Color picker
	 *    OPTION_TYPE_NOTE:									Places a note in the options area. The note will span all three columns
	 *
	 */
	$c = 0;
	define('OPTION_TYPE_CUSTOM', $c++);
	define('OPTION_TYPE_TEXTBOX', $c++);
	define('OPTION_TYPE_TEXTAREA', $c++);
	define('OPTION_TYPE_CLEARTEXT', $c++);
	define('OPTION_TYPE_CLEARTEXTAREA', $c++);
	define('OPTION_TYPE_RICHTEXT', $c++);
	define('OPTION_TYPE_RADIO', $c++);
	define('OPTION_TYPE_SELECTOR', $c++);
	define('OPTION_TYPE_ORDERED_SELECTOR', $c++);
	define('OPTION_TYPE_COLOR_PICKER', $c++);
	define('OPTION_TYPE_NOTE', $c++);
	define('OPTION_TYPE_VALUE_NOTE', $c++);
	define('OPTION_TYPE_PASSWORD', $c++);
	define('OPTION_TYPE_NUMBER', $c++);
	define('OPTION_TYPE_SLIDER', $c++);
	define('OPTION_TYPE_CHECKBOX', $c++);
	define('OPTION_TYPE_CHECKBOX_UL', $c++);
	define('OPTION_TYPE_CHECKBOX_ARRAY', $c++);
	define('OPTION_TYPE_CHECKBOX_ARRAYLIST', $c++);
	define('OPTION_TYPE_CHECKBOX_ARRAY_UL', $c++);
	define('OPTION_TYPE_CHECKBOX_ULLIST', $c++);
	define('OPTION_TYPE_HIDDEN', $c++);

	function customOptions($optionHandler, $indent = "", $album = NULL, $showhide = false, $supportedOptions = NULL, $theme = false, $initial = 'none', $plugin = NULL) {
		if (is_null($supportedOptions)) {
			$supportedOptions = $optionHandler->getOptionsSupported();
		}

		if (count($supportedOptions) > 0) {
			$whom = get_class($optionHandler);
			$option = current($supportedOptions);
			if (isset($option['order'])) {
				if (is_numeric($option['order'])) {
					$order = 'numeric';
				} else {
					$order = $option['order'];
				}
			} else {
				$order = 'as_defined';
			}

			switch ($order) {
				default:
				case 'natural':
					$options = array_keys($supportedOptions);
					natcasesort($options);
					break;
				case 'as_defined':
					$options = array_keys($supportedOptions);
					break;
				case 'numeric':
					$options = sortMultiArray($supportedOptions, ['order' => false], true, false, true);
					$options = array_keys($options);
					break;
			}

			if (method_exists($optionHandler, 'handleOptionSave')) {
				?>
				<input type="hidden" name="<?php echo CUSTOM_OPTION_PREFIX; ?>save-<?php echo $whom; ?>" value="<?php echo $plugin; ?>" />
				<?php
			}

			foreach ($options as $option) {
				$descending = $ul = NULL;
				$row = $supportedOptions[$option];

				if (false !== $i = stripos($option, chr(0))) {
					$option = substr($option, 0, $i);
				}

				$type = $row['type'];
				if (isset($row['key'])) {
					$key = $row['key'];
				} else {
					$key = rand(); //	so there are no duplicate IDs
				}
				$postkey = postIndexEncode($key);
				$optionID = $whom . '_' . $key;

				if (isset($row['desc']) && $row['desc']) {
					$desc = $row['desc'];
				} else {
					unset($desc);
				}

				if (isset($row['multilingual'])) {
					$multilingual = $row['multilingual'];
				} else {
					$multilingual = $type == OPTION_TYPE_TEXTAREA;
				}

				if ($type == OPTION_TYPE_RICHTEXT || isset($row['texteditor']) && $row['texteditor']) {
					$editor = 'texteditor';
				} else {
					$editor = '';
				}

				if (isset($row['disabled']) && $row['disabled']) {
					$disabled = ' disabled="disabled"';
				} else {
					$disabled = '';
				}

				if (isset($row['deprecated']) && $option) {
					$option = '<a title=' . gettext('Deprecated') . '><s>' . $option . '</s></a>';
				}

				if (isset($row['value'])) {
					$v = $row['value'];
				} else if ($theme) {
					$v = getThemeOption($key, $album, $theme);
				} else {
					if (empty($key)) {
						$v = false; //	no need to query
					} else {
						$sql = "SELECT `value` FROM " . prefix('options') . " WHERE `name`=" . db_quote($key);
						$db = query_single_row($sql);
						if ($db) {
							$v = $db['value'];
						} else {
							$v = false;
						}
					}
				}

				if ($showhide) {
					?>
					<tr id="tr_<?php echo $optionID; ?>" class="<?php echo $showhide; ?>extrainfo" style="display:<?php echo $initial; ?>">
						<?php
					} else {
						?>
					<tr id="tr_<?php echo $optionID; ?>">
						<?php
					}
					if ($type != OPTION_TYPE_NOTE && $type != OPTION_TYPE_VALUE_NOTE && $type != OPTION_TYPE_HIDDEN) {
						?>
						<td class="option_name">
							<?php if ($option) echo $indent . $option; ?>
						</td>
						<?php
					}
					switch ($type) {
						case OPTION_TYPE_HIDDEN:
							?>
							<td class="hidden">
								<input type="hidden" id="__<?php echo $key; ?>" name="<?php echo $postkey; ?>" value="<?php echo html_encode($v); ?>" />
							</td>
							<?php
							unset($desc); //	supress the "info" icon
							break;
						case OPTION_TYPE_VALUE_NOTE:
							?>
							<td class="option_name"></td>
							<td class="option_value">
								<?php echo $desc; ?>
							</td>
							<?php
							unset($desc); //	supress the "info" icon
							break;
						case OPTION_TYPE_NOTE:
							?>
							<td colspan="100%">
								<?php echo $desc; ?>
							</td>
							<?php
							unset($desc); //	supress the "info" icon
							break;
						case OPTION_TYPE_NUMBER:
						case OPTION_TYPE_CLEARTEXT:
						case OPTION_TYPE_CLEARTEXTAREA:
						case OPTION_TYPE_PASSWORD:
						case OPTION_TYPE_TEXTBOX:
						case OPTION_TYPE_TEXTAREA:
						case OPTION_TYPE_RICHTEXT:
							$clear = '';
							$wide = 'width: 100%';
							switch ($type) {
								case OPTION_TYPE_CLEARTEXT:
								case OPTION_TYPE_CLEARTEXTAREA:
									$clear = 'clear';
									$multilingual = false;
								default:
									$inputtype = 'text';
									break;
								case OPTION_TYPE_PASSWORD:
									$inputtype = 'password" autocomplete="off';
									$multilingual = false;
									break;
								case OPTION_TYPE_NUMBER:
									$multilingual = false;
									$clear = 'numeric';
									if (!$v || !is_numeric(str_replace(',', '.', $v)))
										$v = 0;
									$wide = 'width: 100px';
									if (isset($row['limits'])) {
										$inputtype = 'number';
										if (isset($row['limits']['min']))
											$inputtype .= '" min="' . $row['limits']['min'];
										if (isset($row['limits']['max']))
											$inputtype .= '" max="' . $row['limits']['max'];
										if (isset($row['limits']['step'])) {
											$inputtype .= '" step="' . $row['limits']['step'];
										} else {
											$inputtype .= '" step="1';
										}
									} else {
										$inputtype = 'number" min="0" step="1';
									}
									break;
							}
							?>
							<td class="option_value">
								<input type="hidden" name="<?php echo CUSTOM_OPTION_PREFIX . $clear . 'text-' . $postkey; ?>" value="1" />
								<?php
								if ($multilingual) {
									print_language_string_list($v, $postkey, $type, NULL, $editor, '100%');
								} else {
									if ($type == OPTION_TYPE_TEXTAREA || $type == OPTION_TYPE_RICHTEXT || $type == OPTION_TYPE_CLEARTEXTAREA) {
										$v = get_language_string($v); // just in case....
										?>
										<textarea id="__<?php echo $key; ?>"<?php if ($type == OPTION_TYPE_RICHTEXT) echo ' class="texteditor"'; ?> name="<?php echo $postkey; ?>" cols="<?php echo TEXTAREA_COLUMNS; ?>"	 rows="6"<?php echo $disabled; ?>><?php echo html_encode($v); ?></textarea>
										<?php
									} else {
										?>
										<input type="<?php echo $inputtype; ?>" id="__<?php echo $key; ?>" name="<?php echo $postkey; ?>" style="<?php echo $wide; ?>" value="<?php echo html_encode($v); ?>"<?php echo $disabled; ?> />
										<?php
									}
								}
								?>
							</td>
							<?php
							break;
						case OPTION_TYPE_CHECKBOX:
							?>
							<td class="option_value">
								<input type="hidden" name="<?php echo CUSTOM_OPTION_PREFIX . 'chkbox-' . $postkey; ?>" value="1" />
								<input type="checkbox" id="__<?php echo $key; ?>" name="<?php echo $postkey; ?>" value="1" <?php checked('1', $v); ?><?php echo $disabled; ?> />
							</td>
							<?php
							break;
						case OPTION_TYPE_CUSTOM:
							?>
							<td class="option_value">
								<input type="hidden" name="<?php echo CUSTOM_OPTION_PREFIX . 'custom-' . $postkey; ?>" value="0" />
								<?php $optionHandler->handleOption($key, $v); ?>
							</td>
							<?php
							break;
						case OPTION_TYPE_RADIO:
							$behind = (isset($row['behind']) && $row['behind']);
							?>
							<td class="option_value">
								<input type="hidden" name="<?php echo CUSTOM_OPTION_PREFIX . 'radio-' . $postkey; ?>" value="1"<?php echo $disabled; ?> />
								<?php generateRadiobuttonsFromArray($v, $row['buttons'], $postkey, $key, $behind, 'checkboxlabel', $disabled); ?>
							</td>
							<?php
							break;
						case OPTION_TYPE_SELECTOR:
							$descending = false;
						case OPTION_TYPE_ORDERED_SELECTOR:
							?>
							<td class="option_value">
								<input type="hidden" name="<?php echo CUSTOM_OPTION_PREFIX . 'selector-' . $postkey ?>" value="1" />
								<select id="__<?php echo $key; ?>" name="<?php echo $postkey; ?>"<?php echo $disabled; ?> >
									<?php
									if (array_key_exists('null_selection', $row)) {
										?>
										<option value=""<?php if (empty($v)) echo ' selected="selected"'; ?> style="background-color:LightGray;"><?php echo $row['null_selection']; ?></option>
										<?php
									}
									$list = array();
									foreach ($row['selections'] as $rowkey => $rowvalue) {
										$list[$rowkey] = $rowvalue;
									}
									generateListFromArray(array($v), $list, $descending, true);
									?>
								</select>
							</td>
							<?php
							break;
						case OPTION_TYPE_CHECKBOX_ARRAY:
							$behind = (isset($row['behind']) && $row['behind']);
							?>
							<td class="option_value">
								<div class="checkbox_array">
									<?php
									foreach (array(1, 0) as $checked) {
										foreach ($row['checkboxes'] as $display => $checkbox) {
											if ($theme) {
												$v = getThemeOption($checkbox, $album, $theme);
											} else {
												$sql = "SELECT `value` FROM " . prefix('options') . " WHERE `name`=" . db_quote($checkbox);
												$db = query_single_row($sql);
												if ($db) {
													$v = (int) $db['value'];
												} else {
													$v = (int) 0;
												}
											}
											if ($v == $checked) {
												if (is_numeric($display)) {
													$display = $checkbox;
												}
												$display = str_replace(' ', '&nbsp;', $display);
												?>
												<input type="hidden" name="<?php echo CUSTOM_OPTION_PREFIX . 'chkbox-' . postIndexEncode($checkbox); ?>" value="1" />
												<label class="checkboxlabel">
													<?php if ($behind) echo($display); ?>
													<input type="checkbox" id="__<?php echo $checkbox; ?>" name="<?php echo postIndexEncode($checkbox); ?>" value="1"<?php
													checked('1', $v);
													echo $disabled;
													?> />
																 <?php if (!$behind) echo($display); ?>
												</label>
												<?php
											}
										}
									}
									?>
								</div>
							</td>
							<?php
							break;
						case OPTION_TYPE_CHECKBOX_ARRAY_UL:
							$ul = true;
						case OPTION_TYPE_CHECKBOX_ARRAYLIST:
							$behind = (isset($row['behind']) && $row['behind']);
							if ($ul) {
								$labelClass = 'displayinline';
							} else {
								$labelClass = 'checkboxlabel';
							}
							?>
							<td class="option_value">
								<div class="checkbox_array">
									<input type="hidden" name="<?php echo CUSTOM_OPTION_PREFIX . 'array-' . $postkey; ?>" value="1" />
									<?php
									$setOptions = getSerializedArray($v);
									if ($ul) {
										$first = array();
										foreach ($row['checkboxes'] as $display => $checkbox) {
											if (in_array($checkbox, $setOptions)) {
												$first[$display] = $checkbox;
												unset($row['checkboxes'][$display]);
											}
										}
										$row['checkboxes'] = $first + $row['checkboxes'];
										?>
										<ul class="customchecklist">
											<?php
										}
										foreach ($row['checkboxes'] as $display => $checkbox) {
											$checked = in_array($checkbox, $setOptions);
											if (is_numeric($display)) {
												$display = $checkbox;
											}
											$display = str_replace(' ', '&nbsp;', $display);
											if ($ul) {
												?>
												<li>
													<?php
												}
												?>
												<label class="<?php echo $labelClass; ?>">
													<?php if ($behind) echo($display); ?>
													<input type="checkbox" id="__<?php echo $checkbox; ?>" name="<?php echo $postkey; ?>[]" value="<?php echo $checkbox; ?>"<?php if ($checked) echo ' checked="checked"'; ?> class="all_<?php echo $key; ?>"<?php echo $disabled; ?>/>
													<?php if (!$behind) echo($display); ?>
												</label>
												<?php
												if ($ul) {
													?>
												</li>
												<?php
											}
										}
										if ($ul) {
											?>
										</ul>
										<script>

											function <?php echo $key; ?>_all() {
												var check = $('#all_<?php echo $key; ?>').prop('checked');
												$('.all_<?php echo $key; ?>').prop('checked', check);
											}

										</script>
										<label class="floatright">
											<input type="checkbox" name="all_<?php echo $key; ?>" id="all_<?php echo $key; ?>" class="all_<?php echo $key; ?>" onclick="<?php echo $key; ?>_all();" />
											<?php echo gettext('all'); ?>
										</label>
										<?php
									}
									?>
								</div>
							</td>
							<?php
							break;
						case OPTION_TYPE_CHECKBOX_UL:
							?>
							<td class="option_value">
								<?php
								$all = true;
								$rest = $cvarray = array();
								foreach ($row['checkboxes'] as $display => $checkbox) {
									if (is_numeric($display)) {
										$display = $checkbox;
									}
									?>
									<input type = "hidden" name = "<?php echo CUSTOM_OPTION_PREFIX . 'chkbox-' . postIndexEncode($checkbox); ?>" value = "1" / >
									<?php
									if ($theme) {
										$v = getThemeOption($checkbox, $album, $theme);
									} else {
										$sql = "SELECT `value` FROM " . prefix('options') . " WHERE `name`=" . db_quote($checkbox);
										$db = query_single_row($sql);
										if ($db) {
											$v = $db['value'];
										} else {
											$v = 0;
										}
									}
									if ($v) {
										$cvarray[$display] = $checkbox;
									} else {
										$rest[$display] = $checkbox;
										$all = false;
									}
								}
								?>
								<ul class="customchecklist" >
									<?php
									generateUnorderedListFromArray($cvarray, $cvarray, '', '', true, true, 'all_' . $key);
									generateUnorderedListFromArray(array(), $rest, '', '', true, true, 'all_' . $key);
									?>
								</ul>
								<script>

									function <?php echo $key; ?>_all() {
										var check = $('#all_<?php echo $key; ?>').prop('checked');
										$('.all_<?php echo $key; ?>').prop('checked', check);
									}

								</script>
								<label class="floatright">
									<input type="checkbox" name="all_<?php echo $key; ?>" id="all_<?php echo $key; ?>" class="all_<?php echo $key; ?>" onclick="<?php echo $key; ?>_all();" <?php if ($all) echo ' checked="checked"'; ?>/>
									<?php echo gettext('all'); ?>
								</label>
							</td>
							<?php
							break;
						case OPTION_TYPE_CHECKBOX_ULLIST:
							?>
							<td class="option_v								a						 lue">
								<input type="hidden" name="<?php echo CUSTOM_OPTION_PREFIX . 'array-' . $postkey; ?>" value="1" />
								<?php
								$setOptions = getSerializedArray($v);
								$all = empty($setOptions);
								?>
								<input type="hidden" name="<?php echo CUSTOM_OPTION_PREFIX . 'array-' . $postkey; ?>" value = "1" />
								<ul class="customchecklist">
									<?php
									foreach ($row['checkboxes'] as $display => $checkbox) {
										if (is_numeric($display)) {
											$display = $checkbox;
										}
										$display = str_replace(' ', '&nbsp;', $display);
										?>
										<li>
											<label class="displayinline">
												<input type="checkbox" id="__<?php echo $checkbox; ?>" class="all_<?php echo $key; ?>" name="<?php echo $postkey; ?>[]" value="<?php echo $checkbox; ?>"<?php if (in_array($checkbox, $setOptions)) echo ' checked="checked"'; ?><?php echo $disabled; ?> />
												<?php echo($display); ?>
											</label				>
										</li>
										<?php
									}
									?>
								</ul>
								<script>

									function <?php echo $key; ?>_all() {
										var check = $('#all_<?php echo $key; ?>').prop('checked');
										$('.all_<?php echo $key; ?>').prop('checked', check);
									}

								</script>
								<label class="floatright">
									<input type="checkbox" name="all_<?php echo $key; ?>" id="all_<?php echo $key; ?>" class="all_<?php echo $key; ?>" onclick="<?php echo $key; ?>_all();" <?php if ($all) echo ' checked="checked"'; ?>/>
									<?php echo gettext('all'); ?>
								</label>
							</td>
							<?php
							break;
						case OPTION_TYPE_COLOR_PICKER:
							if (empty($v)) {
								$v = '#000000';
							}
							?>
							<td class="option_value">
								<input type="hidden" name="<?php echo CUSTOM_OPTION_PREFIX . 'text-' . $postkey; ?>" value="1" />
								<script>

									window.addEventListener('load', function () {
										$('#__<?php echo $key; ?>').spectrum({
											preferredFormat: "hex",
											color: $('#__<?php echo $key; ?>').val()
										});
									}, false);
								</script>
								<input type="text" id="__<?php echo $key; ?>" name="<?php echo $postkey; ?>"	value="<?php echo $v; ?>" />
							</td>
							<?php
							break;
						case OPTION_TYPE_SLIDER:
							if (array_key_exists('limits', $row)) {
								$min = $row['limits']['min'];
								$max = $row['limits']['max'];
							} else {
								$min = $row['min'];
								$max = $row['max'];
							}
							if (isset($row['onChange'])) {
								$onChange = $row['onChange'];
							} else {
								$onChange = null;
							}
							if (isset($row['showValue'])) {
								$showValue = $row['showValue'];
							} else {
								$showValue = true;
							}
							?>
							<td class="option_value" style="margin:0; padding:0">
								<input type="hidden" name="<?php echo CUSTOM_OPTION_PREFIX . 'slider-' . $postkey; ?>" value="1" />
								<?php putSlider('', $postkey, $min, $max, $v, $showValue, $onChange, 'form_options'); ?>
							</td>
							<?php
							break;
					}
					if (isset($desc)) {
						?>
						<td class="option_desc">
							<span class="option_info">
								<?php echo INFORMATION_BLUE; ?>
								<div class="option_desc_hidden">
									<?php echo $desc; ?>
								</div>
							</span>
						</td>
						<?php
					}
					?>
				</tr>
				<?php
			}
		}
	}

	/**
	 * Helper tool to fetch a post entry for a custom option
	 * Specially useful for OPTION_TYPE_HIDDEN
	 *
	 * @param string $name
	 * @return mixed
	 */
	function getOptionPost($name) {
		return $_POST[postIndexEncode($name)];
	}

	function processCustomOptionSave($returntab, $themename = NULL, $themealbum = NULL) {
		$customHandlers = array();
		foreach ($_POST as $posted => $value) {
			if (preg_match('/^' . CUSTOM_OPTION_PREFIX . '/', $posted)) { // custom option!
				$key = $postkey = substr($posted, strpos($posted, '-') + 1);
				$l = strlen($postkey);
				if (!($l % 2) && preg_match('/[0-9a-f]{' . strlen($postkey) . '}/i', $postkey)) {
					$key = postIndexDecode($postkey);
				}
				$switch = explode('-', $posted);
				$switch = substr($switch[0], strlen(CUSTOM_OPTION_PREFIX));
				switch ($switch) {
					case 'text':
						$value = process_language_string_save($postkey, 1);
						break;
					case'numerictext':
						if (isset($_POST[$postkey])) {
							if (is_numeric(str_replace(',', '.', $_POST[$postkey]))) {
								$value = $_POST[$postkey];
							} else {
								$value = NULL;
							}
						} else {
							$value = NULL;
						}
						break;
					case 'cleartext':
						if (isset($_POST[$postkey])) {
							$value = sanitize($_POST[$postkey], 0);
						} else {
							$value = NULL;
						}
						break;
					case 'chkbox':
						$value = (int) isset($_POST[$postkey]);
						break;
					case 'array':
						if (isset($_POST[$postkey])) {
							$value = serialize($_POST[$postkey]);
						} else {
							$value = serialize(array());
						}
						break;
					case 'save':
						$customHandlers[] = array('whom' => $key, 'extension' => sanitize_path($_POST[$posted]));
						continue 2;
					default:
						if (isset($_POST[$postkey])) {
							$value = sanitize($_POST[$postkey], 1);
						} else if (isset($_POST[$key])) {
							$value = sanitize($_POST[$key], 1);
						} else {
							$value = NULL;
						}
						if (is_string($value)) {
							break;
						}
						continue 2;
				}
				if (isset($value)) {
					if ($themename) {
						setThemeOption($key, $value, $themealbum, $themename);
					} else {
						setOption($key, $value);
					}
				}
			} else {
				if (strpos($posted, 'show-') === 0) {
					if ($value)
						$returntab .= '&' . $posted;
				}
			}
		}
		foreach ($customHandlers as $custom) {
			if (($extension = $custom['extension'] . '.php') != '.php') {
				if ($extension = getPlugin($extension)) {
					require_once($extension);
				}
				if (class_exists($custom['whom'])) {
					$whomobj = new $custom['whom']();
					$returntab = $whomobj->handleOptionSave($themename, $themealbum) . $returntab;
				}
			}
		}
		return $returntab;
	}

	/**
	 *
	 * Set defaults for standard theme options incase the theme has not done so
	 * @param string $theme
	 * @param int $albumid zero or the album "owning" the theme
	 */
	function standardThemeOptions($theme, $album) {
		global $_npgMutex;
		setThemeOption('albums_per_page', 8, $album, $theme, true);
		setThemeOption('images_per_page', 20, $album, $theme, true);
		setThemeOption('images_per_row', 5, $album, $theme, true);
		setThemeOption('image_size', 595, $album, $theme, true);
		setThemeOption('image_use_side', 'longest', $album, $theme, true);
		setThemeOption('thumb_size', 100, $album, $theme, true);
		setThemeOption('thumb_crop_width', 100, $album, $theme, true);
		setThemeOption('thumb_crop_height', 100, $album, $theme, true);
		setThemeOption('thumb_crop', 1, $album, $theme, true);
		setThemeOption('thumb_transition', 1, $album, $theme, true);

		$_npgMutex->lock();
		$knownThemes = getSerializedArray(getOptionFromDB('known_themes'));
		if (!isset($knownThemes[$theme])) {
			if (extensionEnabled('themeSwitcher')) {
				$enabled = getSerializedArray(getOption('themeSwitcher_list'));
				$enabled[$theme] = $theme;
				setOption('themeSwitcher_list', serialize($enabled));
			}
			$knownThemes[$theme] = $theme;
			setOption('known_themes', serialize($knownThemes));
		}
		$_npgMutex->unlock();
	}

	/**
	 * Encodes for use as a $_POST index
	 *
	 * @param string $str
	 */
	function postIndexEncode($str) {
		return bin2hex($str);
	}

	/**
	 * Decodes encoded $_POST index
	 *
	 * @param string $str
	 * @return string
	 */
	function postIndexDecode($str) {
		return hex2bin($str);
	}

	/**
	 * Prints radio buttons from an array
	 *
	 * @param string $currentvalue The current selected value
	 * @param string $list the array of the list items form is localtext => buttonvalue
	 * @param string $option the name of the option for the input field name
	 * @param string $radioid the base ID value for the radio buttons
	 * @param bool $behind set true to have the "text" before the button
	 */
	function generateRadiobuttonsFromArray($currentvalue, $list, $option, $radioid, $behind = false, $class = 'checkboxlabel', $disabled = NULL) {
		foreach ($list as $text => $value) {
			$checked = "";
			if ($value == $currentvalue) {
				$checked = ' checked="checked" '; //the checked() function uses quotes the other way round...
			}
			?>
			<label<?php if ($class) echo ' class="' . $class . '"'; ?>>
				<?php if ($behind) echo $text; ?>
				<input type="radio" name="<?php echo $option; ?>" id="__<?php echo $radioid . '-' . $value; ?>" value="<?php echo $value; ?>"<?php echo $checked . $disabled; ?> />
				<?php if (!$behind) echo $text; ?>
			</label>
			<?php
		}
	}

	/**
	 * Creates the body of an unordered list with checkbox label/input fields (scrollable sortables)
	 *
	 * @param array $currentValue list of items to be flagged as checked
	 * @param array $list the elements of the select list
	 * @param string $prefix prefix of the input item
	 * @param string $alterrights are the items changeable.
	 * @param bool $sort true for sorted list
	 * @param string $class optional class for items
	 * @param bool $localize true if the list local key is text for the item
	 * @param int $postArray how the list items are "named" 0: simple name; 1: an array; 2: an array element
	 */
	function generateUnorderedListFromArray($currentValue, $list, $prefix, $alterrights, $sort, $localize, $class = false, $extra = NULL, $postArray = 0) {
		if (is_null($extra))
			$extra = array();
		if (!empty($class))
			$class = ' class="' . $class . '" ';
		if ($sort) {
			if ($localize) {
				$list = array_flip($list);
				localeSort($list);
				$list = array_flip($list);
			} else {
				localeSort($list);
			}
		}
		$cv = array_flip($currentValue);
		foreach ($list as $key => $item) {
			$listitem = preg_replace('~[\[\]]~', '_', $prefix) . postIndexEncode($item);
			if ($localize && !is_numeric($key)) {
				$display = $key;
			} else {
				$display = $item;
			}
			switch ((int) $postArray) {
				case 0:
					$namechecked = $name = $listitem;
					break;
				case 1:
					$namechecked = $name = $prefix . 'list[]';
					break;
				case 2:
					$name = $prefix . '[' . postIndexEncode($item) . ']';
					$namechecked = $name . '[checked]';
					break;
			}
			if (isset($cv[$item])) {
				$checked = ' checked="checked"';
			} else {
				$checked = '';
			}
			?>
			<li id="<?php echo $listitem; ?>_element">
				<label class="displayinline">
					<input id="<?php echo $listitem; ?>"<?php echo $class; ?> name="<?php echo $namechecked; ?>" type="checkbox"<?php echo $checked; ?> value="<?php echo $item; ?>" <?php echo $alterrights; ?>
								 onclick="
												 if ($('#<?php echo $listitem; ?>').is(':checked')) {
													 $('.<?php echo $listitem; ?>_checked').attr('checked', 'checked');
												 } else {
													 $('.<?php echo $listitem; ?>_extra').removeAttr('checked');
												 }
								 "/>
								 <?php echo html_encode($display); ?>
				</label>
				<?php
				if (array_key_exists($item, $extra)) {
					$unique = '';
					foreach (array_reverse($extra[$item]) as $box) {
						if ($box['display']) {
							if (isset($box['disable'])) {
								$disable = ' disabled="disabled"';
							} else {
								$disable = $alterrights;
							}
							if (isset($box['type'])) {
								$type = $box['type'];
								if ($type == 'radio')
									$unique++;
							} else {
								$type = 'checkbox';
							}
							if ($class) {
								$classes = substr($class, 0, -2);
							} else {
								$classes = ' class="';
							}
							if (!$disable) {
								$classes .= ' ' . $listitem . '_extra';
							}
							if ($box['checked']) {
								$classes .= ' ' . $listitem . '_checked" ';
								if ($checked) {
									$checkit = ' checked="checked"';
								} else {
									$checkit = '';
								}
							} else {
								$classes .= '"';
								$checkit = '';
							}
							?>
							<label class="displayinlineright">
								<input type="<?php echo $type; ?>" id="<?php echo strtolower($listitem) . '_' . $box['name'] . $unique; ?>"<?php echo $classes; ?> name="<?php echo $name . '[' . $box['name'] . ']'; ?>"
											 value="<?php echo html_encode($box['value']); ?>"
											 <?php echo $checkit; ?>
											 <?php echo $disable; ?> /> <?php echo $box['display']; ?>
							</label>
							<?php
						} else {
							?>
							<input type="hidden" id="<?php echo strtolower($listitem . '_' . $box['name']); ?>" name="<?php echo $name . '[' . $box['name'] . ']'; ?>"<?php echo $class; ?>
										 value="<?php echo html_encode($box['value']); ?>" />
										 <?php
									 }
								 }
								 ?>
					<br clear="right">
					<?php
				}
				?>
			</li>
			<?php
		}
	}

	function addTags($tags, $obj) {
		$mytags = array_unique(array_merge($tags, $obj->getTags(false)));
		$obj->setTags($mytags);
	}

	/**
	 * returns an array of language flag images
	 *
	 * @return array
	 */
	function getLanguageFlags() {
		static $_language_flags;
		if (is_null($_language_flags)) {
			$_language_flags = array('' => WEBPATH . '/' . CORE_FOLDER . '/locale/UN.png');
			foreach (i18n::generateLanguageList('all') as $dirname) {
				$_language_flags[$dirname] = getLanguageFlag($dirname);
			}
		}
		return $_language_flags;
	}

	/**
	 * Creates sorted tag list(s)
	 *
	 * @global type $_admin_ordered_taglist
	 * @param type $tagsort
	 * @return array
	 */
	function sortTagList($tagsort = 'alpha') {
		global $_admin_ordered_taglist, $_admin_ordered_taglist_order;
		if (npg_loggedin(TAGS_RIGHTS)) {
			$private = '';
		} else {
			$private = ' AND (tags.private=0)';
		}

		if (is_null($_admin_ordered_taglist) || $tagsort != $_admin_ordered_taglist_order) {
			$_admin_ordered_taglist_order = $tagsort;
			switch ($tagsort) {
				case 'language':
					$order = '`language` DESC,`name` COLLATE ' . UTF8MB4_AS_DISPLAY_COLLATION;
					$field = ['language' => 'true'];
					break;
				case 'recent':
					$order = '`id` DESC';
					$field = null;
					break;
				case 'mostused':
					$order = '`count` DESC';
					$field = null;
					break;
				case 'private':
					$order = '`private` DESC, `name` COLLATE ' . UTF8MB4_AS_DISPLAY_COLLATION;
					$field = ['private' => true, 'tag' => false];
					break;
				default:
					$order = '`name` COLLATE ' . UTF8MB4_AS_DISPLAY_COLLATION;
					$field = ['tag' => false];
					break;
			}
			$masters = $translations = $_admin_ordered_taglist = $languages = array();
			$sql = "SELECT DISTINCT tags.id, tags.name, tags.masterid, tags.language, tags.private, (SELECT COUNT(*) FROM " . prefix('obj_to_tag') .
							' as object WHERE (object.tagid=tags.id)' . $private . ') AS count FROM ' . prefix('tags') . " as tags ORDER BY $order , `masterid`";
			$tagresult = query($sql);
			if ($tagresult) {
				while ($tag = db_fetch_assoc($tagresult)) {
					$tagname = mb_strtolower($tag['name']);
					$lang = $tag['language'];
					$_admin_ordered_taglist[$lang . $tagname] = array('tag' => $tag['name'], 'lang' => $lang, 'count' => $tag['count'], 'subtags' => NULL, 'private' => $tag['private']);
					if (is_null($tag['masterid'])) {
						$masters[$tag['id']] = $lang . $tagname;
					} else {
						$translations[$tag['masterid']][$lang] = $tagname;
					}
				}
				db_free_result($tagresult);

				foreach ($translations as $master => $list) {
					$subtags = array();
					foreach ($list as $lang => $tagname) {
						$subtags[$lang] = $_admin_ordered_taglist[$lang . $tagname];
						unset($_admin_ordered_taglist[$lang . $tagname]);
					}
					if (!isset($masters[$master])) {
						//	missing master tag record, fix it and insert result at the beginning of the list
						$i = '__' . $master . '__';
						$_admin_ordered_taglist = array($i => array('tag' => $i, 'lang' => '', 'count' => 0, 'private' => 1, 'subtags' => $subtags)) + $_admin_ordered_taglist;
						$sql = 'INSERT INTO ' . prefix('tags') . " (`id`,`masterid`,`name`,`language`,`private`) VALUES ('$master',NULL,'$i','','1')";
						query($sql);
					} else {
						$_admin_ordered_taglist[$masters[$master]]['subtags'] = $subtags;
					}
				}
			}
			if ($field) {
				$_admin_ordered_taglist = sortMultiArray($_admin_ordered_taglist, $field);
			}
		}

		return $_admin_ordered_taglist;
	}

	function tagListElement($postit, $class, $tagLC, $item, $lang, $private, $count, $indent, $checked = false) {
		global $_tagListIndex;
		$listitem = $postit . postIndexEncode($item);
		$flag = getLanguageFlag($lang);
		?>
		<li id="<?php echo $listitem; ?>_element">
			<label class="displayinline">
				<?php
				if ($indent) {
					echo '&nbsp;
			&nbsp';
					$indent = ' ' . $indent;
				}
				if (empty($indent)) {
					$auto = ' onclick = "$(\'.' . 'subto_' . $listitem . '\').prop(\'checked\', $(\'#' . $listitem . '\').prop(\'checked\'));"';
				} else {
					$auto = '';
				}
				?>
				<input id="<?php echo $listitem . '_' . (int) $_tagListIndex; ?>" class="<?php echo $class . $indent; ?>" name="<?php echo 'tag_list_' . $postit . '[' . ++$_tagListIndex . ']'; ?>" type="checkbox" value="<?php echo html_encode($item); ?>"<?php
				echo $auto;
				if ($checked) {
					echo ' checked = "checked";
			';
				}
				?> />
							 <?php
							 if ($lang) {
								 ?>
					<input type="hidden" name="<?php echo 'lang_list_' . $postit . '[' . $_tagListIndex . ']'; ?>" value="<?php echo html_encode($lang); ?>" />
					<?php
				}
				if (!$checked && $lang) {
					?>
					<img src="<?php echo $flag; ?>" height="10" width="15" title="<?php echo locale::getDisplayName($lang); ?>" />
					<?php
				}

				if ($private) {
					echo '<span class="privatetag">' . html_encode($item) . '</span>';
				} else {
					echo html_encode($item);
				}
				if ($count !== false) {
					echo ' {' . $count . '}';
				}
				?>
			</label>
		</li>
		<?php
	}

	/**
	 * Creates an unordered checklist of the tags
	 *
	 * @param object $that Object for which to get the tags
	 * @param string $postit prefix to prepend for posting
	 * @param bool $showCounts set to true to get tag count displayed
	 * @param string $tagsort set true to sort alphabetically
	 * @param bool $addnew true enables adding tags, ==2 for "additive" tags
	 * @param bool $resizeable set true to allow the box to be resized
	 * @param string $class class of the selections
	 */
	function tagSelector($that, $postit, $showCounts = false, $tagsort = 'alpha', $addnew = true, $resizeable = false, $class = 'checkTagsAuto') {
		$admin = npg_loggedin(TAGS_RIGHTS);
		if ((int) $addnew == 2) {
			$them = array();
		} else {
			$them = sortTagList($tagsort);
		}
		$flags = getLanguageFlags();

		if (is_null($that)) {
			$tags = array();
		} else {
			$tags = readTags($that->getID(), $that->table, false, true);
			$tags = sortMultiArray($tags, ['name' => false]);
		}

		if (count($tags) > 0) {
			$them = array_diff_key($them, $tags);
		}
		$total = count($tags) + count($them);
		if ($resizeable) {
			if ($total > 0) {
				$tagclass = 'resizeable_tagchecklist';
			} else {
				$tagclass = 'resizeable_empty_tagchecklist';
			}
			if (is_bool($resizeable)) {
				$tagclass .= ' resizeable_tagchecklist_fixed_width';
			}
			?>
			<script>
				$(function () {
					$("#resizable_<?php echo $postit; ?>").resizable({
						minHeight: 120,
						resize: function (event, ui) {
							$(this).css("width", '');
							$('#list_<?php echo $postit;
		?>').height($('#resizable_<?php echo $postit; ?>').height());
						}
					})
				});
			</script>
			<?php
		} else {
			$tagclass = 'tagchecklist';
		}
		if ($addnew) {
			?>
			<span class="new_tag displayinline" >
				<a onclick="addNewTag('<?php echo $postit; ?>');" title="<?php echo gettext('add tag'); ?>">
					<?php echo PLUS_ICON; ?>
				</a>
				<span class="tagSuggestContainer">
					<input class="tagsuggest <?php echo $class; ?>" type="text" value="" name="newtag_<?php echo $postit; ?>" id="newtag_<?php echo $postit; ?>" />
				</span>
			</span>
			<?php
			if ((int) $addnew == 2) {
				?>
				<input type="hidden" value="1" name="additive_<?php echo $postit; ?>" id="additive_<?php echo $postit; ?>" />
				<?php
			}
		}
		?>
		<div id="resizable_<?php echo $postit; ?>" class="tag_div">
			<ul id="list_<?php echo $postit; ?>" class="<?php echo $tagclass; ?>">
				<?php
				if (count($tags) > 0) {
					foreach ($tags as $tag) {
						if ($admin || empty($tag['private'])) {
							tagListElement($postit, $class, mb_strtolower($tag['name']), $tag['name'], '', $tag['private'], false, false, true);
						}
					}
					?>
					<li><hr /></li>
					<?php
				}
				foreach ($them as $tagitem) {
					$item = $tagitem['tag'];
					if ($admin || empty($tagitem['private'])) {
						$tagLC = mb_strtolower($item);
						tagListElement($postit, $class, $tagLC, $item, $tagitem['lang'], $tagitem['private'], $showCounts ? $tagitem['count'] : false, false);
						if (is_array($tagitem['subtags'])) {
							$itemarray = $tagitem['subtags'];
							ksort($itemarray);
							foreach ($itemarray as $lang => $tagitem) {
								$tag = $tagitem['tag'];
								$LCtag = mb_strtolower($tag);
								tagListElement($postit, $class, $LCtag, $tag, $lang, $tagitem['private'], $showCounts ? $tagitem['count'] : false, 'subto_' . $postit . postIndexEncode($item));
							}
						}
					}
				}
				?>
			</ul>
		</div>
		<?php
	}

	function dbFieldSelector($table, $currentValue, $prefix = '') {
		if ($currentValue) {
			$fields = explode(',', strtolower($currentValue));
		} else {
			$fields = array();
		}
		$dbfields = db_list_fields($table);
		foreach ($dbfields as $key => $row) {
			$display = $row['Field'];
			$key = strtolower($display);
			$checked = in_array($key, $fields);
			?>
			<li>
				<label>
					<input type="checkbox" class="custom<?php echo $table; ?>sort<?php echo $prefix; ?>" name="<?php echo $prefix; ?>custom<?php echo $table; ?>sort[]" value="<?php echo $key; ?>"<?php if ($checked) echo ' checked="checked"'; ?> />
					<?php echo($display); ?>
				</label>
			</li>
			<?php
		}
	}

	/**
	 *
	 * @param string $whom the calling location
	 * @param array $what list of selectables
	 */
	function printEditSelector($whom, $stuff, $toggle = '') {
		$edit = array();
		foreach ($stuff as $item => $name) {
			$edit[$item] = 1;
		}
		foreach ($_COOKIE as $cookie => $value) {
			if (strpos($cookie, $whom . '_') === 0) {
				$item = str_replace($whom . '_', '', $cookie);
				$set = '$edit[\'' . $item . '\']=' . (int) (strtolower($value) == 'true') . ';';
				eval($set);
			}
		}
		if (($cookiepath = WEBPATH) == '') {
			$cookiepath = '/';
		}
		?>
		<script>
			function toggle_stuff(stuff) {
				state = $('#' + stuff + '_box').prop('checked')
				$('.' + stuff + '_stuff').toggle();
				$('.' + stuff + '_stuff :input').prop('disabled', !state);
				$('.initial_disabled').prop('disabled', true);
				setCookie('<?php echo $whom; ?>_' + stuff, state, 2, '<?php echo $cookiepath ?>');
			}

			function setEditState() {
	<?php
	foreach ($edit as $item => $state) {
		if (!$state) {
			?>
						$('.<?php echo $item; ?>_stuff').hide();
						$('.<?php echo $item; ?>_stuff :input').prop('disabled', true);
						setCookie('<?php echo $whom . '_' . $item; ?>', 'false', 2, '<?php echo $cookiepath ?>');
			<?php
		}
	}
	?>
				$('.initial_disabled').prop('disabled', true);
			}
			window.addEventListener('load', function () {
				$('input:disabled').addClass('initial_disabled');
				setEditState();
			}, false);
		</script>
		<div id="menu_selector_button">
			<div id="menu_button">
				<a onclick="$('#menu_selections').show();
							$('#menu_button').hide();<?php echo $toggle; ?>" class="floatright" title="<?php echo gettext('Select what shows on page'); ?>"><?php echo '&nbsp;&nbsp;' . MENU_SYMBOL; ?></a>
			</div>
			<div id="menu_selections" style="display: none;">
				<a onclick="$('#menu_selections').hide();
							$('#menu_button').show();" class="floatright" title="<?php echo gettext('Select what shows on page'); ?>"><?php echo '&nbsp;&nbsp;' . MENU_SYMBOL; ?></a>
				<div class="floatright">
					<?php
					foreach ($stuff as $item => $name) {
						?>
						<label>
							<input id="<?php echo $item; ?>_box" type="checkbox" value="1" <?php if ($edit[$item]) echo 'checked="checked"' ?> onclick="toggle_stuff('<?php echo $item; ?>');"><?php echo $name; ?>
						</label>
						<br />
						<?php
					}
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * emits the html for editing album information
	 * called in edit album and mass edit
	 * @param string $index the index of the entry in mass edit or '0' if single album
	 * @param object $album the album object
	 * @param bool $buttons set true for "apply" buttons
	 * @since 1.1.3
	 */
	function printAlbumEditForm($index, $album, $buttons = true) {
		global $_sortby, $_gallery, $_albumthumb_selector, $_current_admin_obj;
		$isPrimaryAlbum = '';
		if (!npg_loggedin(MANAGE_ALL_ALBUM_RIGHTS)) {
			$myalbum = $_current_admin_obj->getAlbum();
			if ($myalbum && $album->getID() == $myalbum->getID()) {
				$isPrimaryAlbum = ' disabled="disabled"';
			}
		}
		$tagsort = 'alpha';

		if ($index == 0) {
			$suffix = $prefix = '';
		} else {
			$prefix = "$index-";
			$suffix = "_$index";
		}
		if (isset($_GET['subpage'])) {
			?>
			<input type="hidden" name="subpage" value="<?php echo html_encode(sanitize($_GET['subpage'])); ?>" />
			<?php
		}
		?>
		<input type="hidden" name="<?php echo $prefix; ?>folder" value="<?php echo $album->name; ?>" />
		<input type="hidden" name="tagsort" value="<?php echo html_encode($tagsort); ?>" />
		<input type="hidden" name="password_enabled<?php echo $suffix; ?>" id="password_enabled<?php echo $suffix; ?>" value="0" />
		<?php
		if ($buttons) {
			$parent = dirname($album->name);
			if ($parent == '/' || $parent == '.' || empty($parent)) {
				$parent = '';
			} else {
				$parent = '&amp;album=' . $parent . '&tab=subalbuminfo';
			}
			if (isset($_GET['subpage']) && !is_numeric($_GET['subpage'])) {
				if (isset($_GET['i'])) {
					$image = newImage($album, sanitize($_GET['i']));
					$backbutton = $image->getLink();
				} else {
					$backbutton = $album->getLink();
				}
			} else {
				$backbutton = getAdminLink('admin-tabs/edit.php') . '?page=edit' . $parent;
			}
			applyButton(array('buttonClass' => 'serialize'));
			resetButton(array('buttonClick' => "$('.deletemsg').hide();"));
			?>
			<div class="floatright">
				<?php
				if (!$album->isDynamic()) {
					npgButton('button', FOLDER_ICON . ' ' . gettext('New subalbum'), array('buttonClick' => "newAlbumJS('" . pathurlencode($album->name) . "', false);"));
					if (!$album->isDynamic()) {
						npgButton('button', FOLDER_ICON . ' ' . gettext('New dynamic subalbum'), array('buttonClick' => "newAlbumJS('" . pathurlencode($album->name) . "', false);", addslashes(gettext('New dynamic subalbum'))));
					}
				}
				viewButton(array('buttonLink' => $album->getLink()));
				?>
			</div>
			<br class="clearall" />
			<br />
			<?php
		}
		$bglevels = array('#fff', '#f8f8f8', '#efefef', '#e8e8e8', '#dfdfdf', '#d8d8d8', '#cfcfcf', '#c8c8c8');
		?>
		<div class="formlayout">
			<div class="floatleft">
				<div>
					<table class="width100percent">
						<tr>
							<td class="leftcolumn">
								<?php echo gettext("Album Title"); ?>
							</td>
							<td class="middlecolumn">
								<?php print_language_string_list($album->getTitle('all'), $prefix . "albumtitle", false, null, '', '100%'); ?>
							</td>
						</tr>
						<tr>
							<td class="leftcolumn">
								<span class="floatright">
									<?php echo linkPickerIcon($album, 'pick_link'); ?>
								</span>
							</td>
							<td class="middlecolumn">
								<?php echo linkPickerItem($album, 'pick_link'); ?>
							</td>
						</tr>
						<?php
						if ($album->isDynamic()) {
							?>
							<tr>
								<td align="left" valign="top" width="150"><em><?php echo get_class($album); ?></em></td>
								<td class="noinput">
									<?php
									switch ($album->isDynamic()) {
										case 'alb':
											echo html_encode(strtr(urldecode($album->getSearchParams()), array(',' => ', ', '&' => ' & ')));
											break;
										case'fav':
											echo html_encode($album->owner);
											if ($album->instance) {
												echo ' [' . html_encode($album->instance) . ']';
											}
											break;
									}
									$images = $album->getImages();
									?>
								</td>
							</tr>
							<?php
						}
						?>
						<tr class="description_stuff">
							<td class="leftcolumn">
								<?php echo gettext("Album Description"); ?>
							</td>
							<td>
								<?php print_language_string_list($album->getDesc('all'), $prefix . "albumdesc", true, NULL, 'texteditor', '100%'); ?>
							</td>
						</tr>

						<?php
						if (GALLERY_SECURITY == 'public') {
							?>
							<tr class="password<?php echo $suffix; ?>extrashow">
								<td class="leftcolumn">
									<a onclick="toggle_passwords('<?php echo $suffix; ?>', true);">
										<?php echo gettext("Album password"); ?>
									</a>
								</td>
								<td class="middlecolumn">
									<?php
									$x = $album->getPassword();
									if (empty($x)) {
										?>
										<a onclick="toggle_passwords('<?php echo $suffix; ?>', true);">
											<?php echo LOCK_OPEN; ?>
											<?php echo gettext('No album password is currently set. Click to set one.'); ?>
										</a>
										<?php
									} else {
										$info = password_get_info($x);
										$x = '          ';
										?>
										<a onclick="resetPass('<?php echo $suffix; ?>');" title="<?php echo addslashes(gettext('clear password')); ?>">
											<?php echo LOCK; ?>
											<?php echo gettext('An album password is currently set. Click to clear or change the password.'); ?>
										</a>
										<?php
										if (!$info['algo']) {
											?>
											<a title="<?php echo gettext('Password is encrypted with a deprecated password hashing algorithm.'); ?>"><?php echo WARNING_SIGN_ORANGE; ?>											</a>
											<?php
										}
									}
									?>
								</td>
							</tr>
							<tr class="password<?php echo $suffix; ?>extrahide" style="display:none" >
								<td class="leftcolumn">
									<a onclick="toggle_passwords('<?php echo $suffix; ?>', false);">
										<?php echo gettext("Album guest user"); ?>
									</a>
								</td>
								<td>
									<input type="text"
												 class="passignore<?php echo $suffix; ?> ignoredirty" autocomplete="off"
												 size="<?php echo TEXT_INPUT_SIZE; ?>"
												 onkeydown="passwordClear('<?php echo $suffix; ?>');"
												 id="user_name<?php echo $suffix; ?>" name="user<?php echo $suffix; ?>"
												 value="<?php echo $album->getUser(); ?>" />
								</td>
							</tr>
							<tr class="password<?php echo $suffix; ?>extrahide" style="display:none" >
								<td class="leftcolumn">
									<p>
										<span id="strength<?php echo $suffix; ?>"><?php echo gettext("Album password"); ?></span>
										<br />
										<span id="match<?php echo $suffix; ?>" class="password_field_<?php echo $suffix; ?>">
											<?php echo gettext("repeat password"); ?>
										</span>
									</p>
									<p>
										<?php echo gettext("Password hint"); ?>
									</p>
								</td>
								<td>
									<p>
										<input type="password"
													 class="passignore<?php echo $suffix; ?> ignoredirty" autocomplete="off"
													 id="pass<?php echo $suffix; ?>" name="pass<?php echo $suffix; ?>"
													 onkeydown="passwordClear('<?php echo $suffix; ?>');"
													 onkeyup="passwordStrength('<?php echo $suffix; ?>');"
													 value="<?php echo $x; ?>" />
										<label>
											<input type="checkbox"
														 name="disclose_password<?php echo $suffix; ?>"
														 id="disclose_password<?php echo $suffix; ?>"
														 onclick="passwordClear('<?php echo $suffix; ?>');
																		 togglePassword('<?php echo $suffix; ?>');" />
														 <?php echo addslashes(gettext('Show')); ?>
										</label>

										<br />
										<span class="password_field_<?php echo $suffix; ?>">
											<input type="password"
														 class="passignore<?php echo $suffix; ?> ignoredirty" autocomplete="off"
														 id="pass_r<?php echo $suffix; ?>" name="pass_r<?php echo $suffix; ?>" disabled="disabled"
														 onkeydown="passwordClear('<?php echo $suffix; ?>');"
														 onkeyup="passwordMatch('<?php echo $suffix; ?>');"
														 value="<?php echo $x; ?>" />
										</span>
									</p>
									<p>
										<?php print_language_string_list($album->getPasswordHint('all'), "hint" . $suffix, false, NULL, 'hint', '100%'); ?>
									</p>
								</td>
							</tr>
							<?php
						}

						$sort = $_sortby;
						if ($class = $album->isDynamic()) {
							if ($class == 'fav') {
								$sort[gettext('Order added')] = 'favoritesorder';
							}
						} else {
							$sort[gettext('Manual')] = 'manual';
						}
						$sort[gettext('Custom')] = 'custom';
						/*
						 * not recommended--screws with peoples minds during pagination!
						  $sort[gettext('Random')] = 'random';
						 */
						?>
						<tr class="sort_stuff">
							<td class="leftcolumn"><?php echo gettext("Sort subalbums by"); ?> </td>
							<td>
								<span class="nowrap">
									<select id="albumsortselect<?php echo $prefix; ?>" name="<?php echo $prefix; ?>subalbumsortby" onchange="update_direction(this, 'album_direction_div<?php echo $suffix; ?>', 'album_custom_div<?php echo $suffix; ?>');">
										<?php
										if (is_null($album->getParent())) {
											$globalsort = gettext("*gallery album sort order");
										} else {
											$globalsort = gettext("*parent album subalbum sort order");
										}
										echo "\n<option value =''>$globalsort</option>";
										$cvt = $type = strtolower(strval($album->get('subalbum_sort_type')));
										if ($type && !in_array($type, $sort)) {
											$cv = array('custom');
										} else {
											$cv = array($type);
										}
										generateListFromArray($cv, $sort, false, true);
										?>
									</select>
									<?php
									if (($type == 'manual') || ($type == 'random') || ($type == '')) {
										$dsp = 'none';
									} else {
										$dsp = 'inline';
									}
									?>
									<label id="album_direction_div<?php echo $suffix; ?>" style="display:<?php echo $dsp; ?>;white-space:nowrap;">
										<?php echo gettext("Descending"); ?>
										<input type="checkbox" name="<?php echo $prefix; ?>album_sortdirection" value="1" <?php
										if ($album->getSortDirection('album')) {
											echo ' checked="checked"';
										}
										?> />
									</label>
								</span>
								<?php
								$flip = array_flip($sort);
								if (empty($type) || isset($flip[$type])) {
									$dsp = 'none';
								} else {
									$dsp = 'block';
								}
								?>
								<span id="album_custom_div<?php echo $suffix; ?>" class="customText" style="display:<?php echo $dsp; ?>;white-space:nowrap;">
									<br />
									<?php echo gettext('custom fields') ?>
									<span class="tagSuggestContainer">
										<ul class="searchchecklist">
											<?php dbFieldSelector('albums', $cvt, $prefix); ?>
										</ul>
									</span>
								</span>
							</td>
						</tr>

						<tr class="sort_stuff">
							<td class="leftcolumn"><?php echo gettext("Sort images by"); ?> </td>
							<td>
								<span class="nowrap">
									<select id="imagesortselect<?php echo $prefix; ?>" name="<?php echo $prefix; ?>sortby" onchange="update_direction(this, 'image_direction_div<?php echo $suffix; ?>', 'image_custom_div<?php echo $suffix; ?>')">
										<?php
										if (is_null($album->getParent())) {
											$globalsort = gettext("*gallery image sort order");
										} else {
											$globalsort = gettext("*parent album image sort order");
										}
										?>
										<option value =""><?php echo $globalsort; ?></option>
										<?php
										$cvt = $type = strtolower(strval($album->get('sort_type')));
										if ($type && !in_array($type, $sort)) {
											$cv = array('custom');
										} else {
											$cv = array($type);
										}
										generateListFromArray($cv, $sort, false, true);
										?>
									</select>
									<?php
									if (($type == 'manual') || ($type == 'random') || ($type == '')) {
										$dsp = 'none';
									} else {
										$dsp = 'inline';
									}
									?>
									<label id="image_direction_div<?php echo $suffix; ?>" style="display:<?php echo $dsp; ?>;white-space:nowrap;">
										<?php echo gettext("Descending"); ?>
										<input type="checkbox" name="<?php echo $prefix; ?>image_sortdirection" value="1"
										<?php
										if ($album->getSortDirection('image')) {
											echo ' checked="checked"';
										}
										?> />
									</label>
								</span>
								<?php
								$flip = array_flip($sort);
								if (empty($type) || isset($flip[$type])) {
									$dsp = 'none';
								} else {
									$dsp = 'block';
								}
								?>
								<span id="image_custom_div<?php echo $suffix; ?>" class="customText" style="display:<?php echo $dsp; ?>;white-space:nowrap;">
									<br />
									<?php echo gettext('custom fields') ?>
									<span class="tagSuggestContainer">
										<ul class="searchchecklist">
											<?php dbFieldSelector('images', $cvt, $prefix); ?>
										</ul>
									</span>
								</span>
							</td>
						</tr>

						<?php
						if (is_null($album->getParent())) {
							?>
							<tr class="theme_stuff">
								<td class="leftcolumn"><?php echo gettext("Album theme"); ?> </td>
								<td>
									<select id="album_theme" class="album_theme" name="<?php echo $prefix; ?>album_theme"	<?php if (!npg_loggedin(THEMES_RIGHTS)) echo 'disabled="disabled" '; ?>	>
										<?php
										$themes = $_gallery->getThemes();
										$oldtheme = $album->getAlbumTheme();
										if (empty($oldtheme)) {
											$selected = 'selected="selected"';
										} else {
											$selected = '';
										}
										?>
										<option value="" style="background-color:LightGray" <?php echo $selected; ?> ><?php echo gettext('*gallery theme'); ?></option>
										<?php
										foreach ($themes as $theme => $themeinfo) {
											if ($oldtheme == $theme) {
												$selected = 'selected="selected"';
											} else {
												$selected = '';
											}
											?>
											<option value = "<?php echo $theme; ?>" <?php echo $selected; ?> ><?php echo $themeinfo['name']; ?></option>
											<?php
										}
										?>
									</select>
								</td>
							</tr>
							<?php
						}
						if (!$album->isDynamic()) {
							?>
							<tr class="watermark_stuff">
								<td class="leftcolumn"><?php echo gettext("Album watermarks"); ?> </td>
								<td>
									<?php $current = $album->getWatermark(); ?>
									<select id="album_watermark<?php echo $suffix; ?>" name="<?php echo $prefix; ?>album_watermark">
										<option value="<?php echo NO_WATERMARK; ?>" <?php if ($current == NO_WATERMARK) echo ' selected="selected"' ?> style="background-color:LightGray"><?php echo gettext('*no watermark'); ?></option>
										<option value="" <?php if (empty($current)) echo ' selected="selected"' ?> style="background-color:LightGray"><?php echo gettext('*default'); ?></option>
										<?php
										$watermarks = getWatermarks();
										generateListFromArray(array($current), $watermarks, false, false);
										?>
									</select>
									<em><?php echo gettext('Images'); ?></em>
								</td>
							</tr>
							<tr class="watermark_stuff">
								<td class="leftcolumn"></td>
								<td>
									<?php $current = $album->getWatermarkThumb(); ?>
									<select id="album_watermark_thumb<?php echo $suffix; ?>" name="<?php echo $prefix; ?>album_watermark_thumb">
										<option value="<?php echo NO_WATERMARK; ?>" <?php if ($current == NO_WATERMARK) echo ' selected="selected"' ?> style="background-color:LightGray"><?php echo gettext('*no watermark'); ?></option>
										<option value="" <?php if (empty($current)) echo ' selected="selected"' ?> style="background-color:LightGray"><?php echo gettext('*default'); ?></option>
										<?php
										$watermarks = getWatermarks();
										generateListFromArray(array($current), $watermarks, false, false);
										?>
									</select>
									<em><?php echo gettext('Thumbnails'); ?></em>
								</td>
							</tr>
							<?php
						}
						if ($index == 0) { // suppress for mass-edit
							$showThumb = $_gallery->getThumbSelectImages();
							$album->getAlbumThumbImage(); //	prime the thumbnail since we will get the field below
							$thumb = $album->get('thumb');
							$selections = array();
							$selected = array();
							foreach ($_albumthumb_selector as $key => $selection) {
								$selections[$selection['desc']] = $key;
								if ($key == $thumb) {
									$selected[] = $key;
								}
							}
							?>
							<tr>
								<td class="leftcolumn"><?php echo gettext("Thumbnail"); ?> </td>
								<td>
									<?php
									if ($showThumb) {
										?>
										<script type="text																	/javascript">
											// <																	!-- <![CDATA[
											updateThumbPreview(document.getElementById('th																umbselect'));

										</script>
										<?php
									}
									?>
									<select style="width:320px" <?php if ($showThumb) { ?>class="thumbselect" onchange="updateThumbPreview(this);" <?php } ?> name="<?php echo $prefix; ?>thumb">
										<?php
										generateListFromArray($selected, $selections, false, true);
										$imagelist = $album->getImages(0);
										$subalbums = $album->getAlbums(0);
										foreach ($subalbums as $folder) {
											$newalbum = newAlbum($folder);
											if ($images = $_gallery->getSecondLevelThumbs()) {
												$images = $newalbum->getImages(0);
												foreach ($images as $filename) {
													if (is_array($filename)) {
														$imagelist[] = $filename;
													} else {
														$imagelist[] = '/' . $folder . '/' . $filename;
													}
												}
											}
											if (empty($images)) {
												$t = $newalbum->getAlbumThumbImage();
												if (strtolower(get_class($t)) !== 'transientimage' && $t->exists) {
													$imagelist[] = '/' . $t->getAlbumName() . '/' . $t->filename;
												}
											}
										}

										if ($thumb && !is_numeric($thumb)) {
											// check for current thumb being in the list. If not, add it
											$target = $thumb;
											$targetA = array('folder' => dirname($thumb), 'filename' => basename($thumb));
											if (!in_array($target, $imagelist) && !in_array($targetA, $imagelist)) {
												array_unshift($imagelist, $target);
											}
										}
										if (!empty($imagelist)) {
											// there are some images to choose from
											foreach ($imagelist as $imagename) {
												if (is_array($imagename)) {
													$image = newImage($imagename);
													$imagename = '/' . $imagename['folder'] . '/' . $imagename['filename'];
													$filename = basename($imagename);
												} else {
													$albumname = trim(dirname($imagename), '/');
													if (empty($albumname) || $albumname == '.') {
														$thumbalbum = $album;
													} else {
														$thumbalbum = newAlbum($albumname);
													}
													$filename = basename($imagename);
													$image = newImage($thumbalbum, $filename);
												}
												$selected = ($imagename == $thumb);
												if (Gallery::imageObjectClass($filename) == 'Image' || !is_null($image->objectsThumb)) {
													echo "\n<option";
													if ($_gallery->getThumbSelectImages()) {
														echo " class=\"thumboption\"";
														echo " style=\"background-image: url(" . html_encode(getAdminThumb($image, 'medium')) . "); background-repeat: no-repeat;\"";
													}
													echo " value=\"" . $imagename . "\"";
													if ($selected) {
														echo " selected=\"selected\"";
													}
													echo ">" . $image->getTitle();
													if ($filename != $image->getTitle()) {
														echo " ($filename)";
													}
													echo "</option>";
												}
											}
										}
										?>
									</select>
								</td>
							</tr>
							<?php
						}
						echo $custom = npgFilters::apply('edit_album_custom', '', $album, $prefix);
						?>
					</table>
				</div>
			</div>
			<div class="floatleft">
				<div class="rightcolumn" valign="top">
					<h2 class="h2_bordered_edit general_stuff"><?php echo gettext("General"); ?></h2>
					<div class="box-edit general_stuff">
						<label class="checkboxlabel">
							<input type="checkbox"
										 name="<?php echo $prefix; ?>Published"
										 value="1" <?php if ($album->getShow()) echo ' checked="checked"'; ?>
										 onclick="$('#<?php echo $prefix; ?>publishdate').val('');
													 $('#<?php echo $prefix; ?>expirationdate').val('');
													 $('#<?php echo $prefix; ?>publishdate').css('color', 'black');
													 $('.<?php echo $prefix; ?>expire').html('');"
										 />
										 <?php echo gettext("Published"); ?>
						</label>
						<?php
						$publishdate = $album->getPublishDate();
						$expirationdate = $album->getExpireDate();
						?>
						<script>

							$(function () {
								$("#<?php echo $prefix; ?>publishdate,#<?php echo $prefix; ?>expirationdate").datepicker({
									dateFormat: 'yy-mm-dd',
									showOn: 'button',
									buttonImage: '<?php echo CALENDAR; ?>',
									buttonText: '<?php echo addslashes(gettext("calendar")); ?>',
									buttonImageOnly: true
								});
								$('#<?php echo $prefix; ?>publishdate').change(function () {
									var today = new Date();
									var pub = $('#<?php echo $prefix; ?>publishdate').datepicker('getDate');
									if (pub.getTime() > today.getTime()) {
										$("<?php echo $prefix; ?>Published").prop('checked', false);
										$('#<?php echo $prefix; ?>publishdate').css('color', 'blue');
									} else {
										$("<?php echo $prefix; ?>Published").prop('checked', true);
										$('#<?php echo $prefix; ?>publishdate').css('color', 'black');
									}
								});
								$('#<?php echo $prefix; ?>expirationdate').change(function () {
									var today = new Date();
									var expiry = $('#<?php echo $prefix; ?>expirationdate').datepicker('getDate');
									if (expiry.getTime() > today.getTime()) {
										$(".<?php echo $prefix; ?>expire").html('');
									} else {
										$(".<?php echo $prefix; ?>expire").html('<br /><?php echo addslashes(gettext('Expired!')); ?>');
									}
								});
							});
						</script>
						<br class="clearall">
						<p>
							<label for="<?php echo $prefix; ?>publishdate"><?php echo gettext('Publish date'); ?> <small>(YYYY-MM-DD)</small></label>
							<br /><input value="<?php echo $publishdate; ?>" type="text" size="20" maxlength="30" name="publishdate-<?php echo $prefix; ?>" id="<?php echo $prefix; ?>publishdate" <?php if ($publishdate > date('Y-m-d H:i:s')) echo 'style="color:blue"'; ?> />
						</p>
						<p>
							<label for="<?php echo $prefix; ?>expirationdate"><?php echo gettext('Expiration date'); ?> <small>(YYYY-MM-DD)</small></label>
							<br /><input value="<?php echo $expirationdate; ?>" type="text" size="20" maxlength="30" name="expirationdate-<?php echo $prefix; ?>" id="<?php echo $prefix; ?>expirationdate" />
							<strong class="<?php echo $prefix; ?>expire" style="color:red">
								<?php
								if (!empty($expirationdate) && ($expirationdate <= date('Y-m-d H:i:s'))) {
									echo '<br />' . gettext('Expired!');
								}
								?>
							</strong>
						</p>
						<?php
						if ($album->getlastchangeuser()) {
							?>
							<p>
								<?php printLastChange($album); ?>
							</p>
							<?php
						}
						?>
						<p>
							<?php printChangeOwner($album, UPLOAD_RIGHTS | ALBUM_RIGHTS, gettext("Owner"), $prefix); ?>
						</p>
						<?php
						if (extensionEnabled('comment_form')) {
							?>
							<p class="checkbox">
								<label class="checkboxlabel">
									<input type="checkbox" name="<?php echo $prefix . 'allowcomments'; ?>" value="1" <?php
									if ($album->getCommentsAllowed()) {
										echo ' checked="checked"';
									}
									?> />
												 <?php echo gettext("Comments on"); ?>
								</label>
							</p>
							<?php
						}
						if (extensionEnabled('hitcounter')) {
							$hc = $album->get('hitcounter');
							if (empty($hc)) {
								$hc = '0';
							}
							?>
							<p class="checkbox">
								<label class="checkboxlabel">
									<input type="checkbox" name="reset_hitcounter<?php echo $prefix; ?>"<?php if (!$hc) echo ' disabled="disabled"'; ?> />
									<?php echo sprintf(ngettext("Reset hit counter (%u hit)", "Reset hit counter (%u hits)", $hc), $hc); ?>
								</label>
							</p>
							<?php
						}
						if (extensionEnabled('rating')) {
							$tv = $album->get('total_value');
							$tc = $album->get('total_votes');

							if ($tc > 0) {
								$hc = $tv / $tc;
								?>
								<p class="checkbox">
									<label class="checkboxlabel">
										<input type="checkbox" id="reset_rating<?php echo $suffix; ?>" name="<?php echo $prefix; ?>reset_rating" value="1" />
										<?php printf(gettext('Reset rating (%u stars)'), $hc); ?>
									</label>
								</p>
								<?php
							} else {
								?>
								<p class="checkbox">
									<label class="checkboxlabel">
										<input type="checkbox" name="<?php echo $prefix; ?>reset_rating" value="1" disabled="disabled"/>
										<?php echo gettext('Reset rating (unrated)'); ?>
									</label>
								</p>
								<?php
							}
						}
						?>
						<br clear="all">
					</div>
					<!-- **************** Move/Copy/Rename ****************** -->
					<h2 class="h2_bordered_edit utilities_stuff"><?php echo gettext("Utilities"); ?></h2>
					<div class="box-edit utilities_stuff">

						<label class="checkboxlabel">
							<input type="radio" id="a-<?php echo $prefix; ?>move" name="a-<?php echo $prefix; ?>MoveCopyRename" value="move"
										 onclick="toggleAlbumMCR('<?php echo $prefix; ?>', 'move');"<?php echo $isPrimaryAlbum; ?> />
										 <?php echo gettext("Move"); ?>
						</label>

						<label class="checkboxlabel">
							<input type="radio" id="a-<?php echo $prefix; ?>copy" name="a-<?php echo $prefix; ?>MoveCopyRename" value="copy"
										 onclick="toggleAlbumMCR('<?php echo $prefix; ?>', 'copy');"/>
										 <?php echo gettext("Copy"); ?>
						</label>

						<label class="checkboxlabel">
							<input type="radio" id="a-<?php echo $prefix; ?>rename" name="a-<?php echo $prefix; ?>MoveCopyRename" value="rename"
										 onclick="toggleAlbumMCR('<?php echo $prefix; ?>', 'rename');" <?php echo $isPrimaryAlbum; ?> />
										 <?php echo gettext("Rename Folder"); ?>
						</label>

						<label class="checkboxlabel">
							<input type="radio" id="Delete-<?php echo $prefix; ?>" name="a-<?php echo $prefix; ?>MoveCopyRename" value="delete"
							<?php
							if ($isPrimaryAlbum) {
								?>
											 disabled="disabled"
											 <?php
										 } else {
											 ?>
											 onclick="toggleAlbumMCR('<?php echo $prefix; ?>', '');
															 deleteConfirm('Delete-<?php echo $prefix; ?>', '<?php echo $prefix; ?>', deleteAlbum1);"
											 <?php
										 }
										 ?> />
										 <?php echo gettext("Delete album"); ?>
						</label>

						<br class="clearall" />
						<div class="deletemsg" id="deletemsg<?php echo $prefix; ?>" class="resetHide"	style="padding-top: .5em; padding-left: .5em; color: red; display: none">
							<?php echo gettext('Album will be deleted when changes are applied.'); ?>

							<p>
								<?php npgButton('button', CROSS_MARK_RED . ' ' . gettext("Cancel"), array('buttonClick' => "toggleAlbumMCR('" . $prefix . "', '');")); ?>
							</p>
						</div>
						<div id="a-<?php echo $prefix; ?>movecopydiv" class="resetHide" style="padding-top: .5em; padding-left: .5em; display: none;">
							<?php echo gettext("to:"); ?>
							<select id="a-<?php echo $prefix; ?>albumselectmenu" name="a-<?php echo $prefix; ?>albumselect" onchange="">
								<?php
								$exclude = $album->name;
								if (count(explode('/ ', $exclude)) > 1 && npg_loggedin(MANAGE_ALL_ALBUM_RIGHTS)) {
									?>
									<option value="" selected="selected">/</option>
									<?php
								}
								foreach (mcr_albumlist() as $fullfolder => $albumtitle) {
									// don't allow copy in place or to subalbums
									if ($fullfolder == dirname($exclude) || $fullfolder == $exclude || strpos($fullfolder, $exclude . '/') === 0) {
										$disabled = ' disabled="disabled"';
									} else {
										$disabled = '';
									}
									// Get rid of the slashes in the subalbum, while also making a subalbum prefix for the menu.
									$singlefolder = $fullfolder;
									$saprefix = '';
									$salevel = 0;

									while (strstr($singlefolder, '/') !== false) {
										$singlefolder = substr(strstr($singlefolder, '/'), 1);
										$saprefix = "&nbsp; &nbsp;&nbsp;" . $saprefix;
										$salevel = ($salevel + 1) % 8;
									}
									echo '<option value="' . $fullfolder . '"' . ($salevel > 0 ? ' style="background-color: ' . $bglevels[$salevel] . ';"' : '')
									. "$disabled>" . $saprefix . $singlefolder . "</option>\n";
								}
								?>
							</select>

							<p>
								<?php npgButton('button', CROSS_MARK_RED . ' ' . gettext("Cancel"), array('buttonClick' => "toggleAlbumMCR('" . $prefix . "', '');")); ?>
							</p>
						</div>
						<div id="a-<?php echo $prefix; ?>renamediv" class="resetHide" style="padding-top: .5em; padding-left: .5em; display: none;">
							<?php echo gettext("to:"); ?>
							<input name="a-<?php echo $prefix; ?>renameto" type="text" value="<?php echo basename($album->name); ?>"/>
							<p>
								<?php npgButton('button', CROSS_MARK_RED . ' ' . gettext("Cancel"), array('buttonClick' => "toggleAlbumMCR('" . $prefix . "', '');")); ?>
							</p>
						</div>
						<br clear="all">
						<?php
						if ($pluginoutput = npgFilters::apply('edit_album_utilities', '', $album, $prefix)) {
							echo $pluginoutput;
						}
						printAlbumButtons($album);
						?>
						<br clear="all">
					</div>
				</div>
			</div>
		</div>

		<br class="clearall" />
		<br />
		<?php
		if ($buttons) {

			applyButton();
			resetButton(array('buttonClick' => "$('.deletemsg').hide();"));
			?>
			<div class="floatright">
				<?php
				if (!$album->isDynamic()) {
					npgButton('button', FOLDER_ICON . ' ' . gettext('New subalbum'), array('buttonClick' => "newAlbumJS('" . pathurlencode($album->name) . "', false);"));
					if (!$album->isDynamic()) {
						npgButton('button', FOLDER_ICON . ' ' . gettext('New dynamic subalbum'), array('buttonClick' => "newAlbumJS('" . pathurlencode($album->name) . "', false);", addslashes(gettext('New dynamic subalbum'))));
					}
				}
				viewButton(array('buttonLink' => $album->getLink()));
				?>
			</div>
			<br class="clearall" />
			<?php
		}
		?>
		<?php
	}

	/**
	 * puts out the maintenance buttons for an album
	 *
	 * @param object $album is the album being emitted
	 */
	function printAlbumButtons($album) {
		if (!$album->isDynamic() && npg_loggedin(UPLOAD_RIGHTS)) {
			npgButton('button', ARROW_UP_GREEN . ' ' . gettext('Upload to album'), array('buttonLink' => getAdminLink('admin-tabs/upload.php') . '?album=' . $album->name, 'buttonTitle' => gettext("Upload"), 'buttonClass' => 'fixedwidth'));
			?>
			<br /><br />
			<?php
		}
		$albumLink = pathurlencode($album->name);
		if ($imagcount = $album->getNumImages() > 0) {
			if (!$album->isDynamic()) {
				npgButton('button', WASTEBASKET . ' ' . gettext('Clear album image cache'),
								array('buttonLink' => getAdminLink('admin-tabs/edit.php') . '?action=clear_cache&amp;album=' . $albumLink . '&amp;XSRFToken=' . getXSRFToken('clear_cache'),
										'buttonTitle' => gettext("Clears the album’s cached images."),
										'buttonClass' => 'fixedwidth'));
				?>
				<br /><br />
				<?php
			}
			if (extensionEnabled('hitcounter')) {
				npgButton('button', RECYCLE_ICON . ' ' . gettext('Reset album hit counters'),
								array('buttonLink' => getAdminLink('admin-tabs/edit.php') . '?action=reset_hitcounters&amp;album=' . $albumLink . '&amp;albumid=' . $album->getID() . '&amp;XSRFToken=' . getXSRFToken('hitcounter'),
										'buttonTitle' => gettext("Resets album’s hit counters."),
										'buttonClass' => 'fixedwidth'));
				?>
				<br /><br />
				<?php
			}
		}
		if ($imagcount || (!$album->isDynamic() && $album->getNumAlbums())) {
			npgButton('button', CIRCLED_BLUE_STAR . ' ' . gettext('Refresh album metadata'), array('buttonLink' => getAdminLink('utilities/refresh-metadata.php') . '?album=' . $albumLink . '&amp;return=' . $albumLink . '&amp;XSRFToken=' . getXSRFToken('refresh'), 'buttonTitle' => gettext("Refreshes the metadata for the album."), 'buttonClass' => 'fixedwidth'));
		}
	}

	function printAlbumLegend() {
		?>
		<ul class="iconlegend-l">
			<li>
				<?php echo PICTURE_FOLDER; ?>
				<?php echo gettext("Albums"); ?>
			</li>
			<li>
				<?php echo IMAGE_FOLDER; ?>
				<?php echo gettext("Images"); ?>
			</li>
			<li>
				<?php echo PICTURE_FOLDER_DYNAMIC; ?>
				<?php echo gettext("Albums (dynamic)"); ?>
			</li>
			<li>
				<?php echo IMAGE_FOLDER_DYNAMIC; ?>
				<?php echo gettext("Images (dynamic)"); ?>
			</li>
		</ul>
		<ul class="iconlegend">
			<?php
			if (GALLERY_SECURITY == 'public') {
				?>
				<li>
					<?php echo LOCK; ?>
					<?php echo LOCK_OPEN; ?>
					<?php echo gettext("has/does not have password"); ?></li>
				<?php
			}
			?>
			<li>
				<?php echo CLIPBOARD . ' ' . gettext("pick source"); ?>
			</li>
			<li>
				<?php echo CHECKMARK_GREEN; ?>
				<?php echo EXCLAMATION_RED; ?>
				<?php echo CLOCKFACE . '&nbsp;'; ?>
				<?php echo gettext("published/not published/scheduled for publishing"); ?>
			</li>
			<?php
			if (extensionEnabled('comment_form')) {
				?>
				<li>
					<?php echo BULLSEYE_GREEN; ?>
					<?php echo BULLSEYE_RED; ?>
					<?php echo gettext("comments on/off"); ?>
				</li>
				<?php
			}
			?>
			<li>
				<?php echo BULLSEYE_BLUE; ?>
				<?php echo gettext("view the album"); ?>
			</li>
			<li>
				<?php echo CLOCKWISE_OPEN_CIRCLE_ARROW_GREEN; ?>
				<?php echo gettext("refresh metadata"); ?>
			</li>
			<?php
			if (extensionEnabled('hitcounter')) {
				?>
				<li>
					<?php echo RECYCLE_ICON; ?>
					<?php echo gettext("reset hit counters"); ?>
				</li>
				<?php
			}
			?>
			<li>
				<?php echo WASTEBASKET; ?>
				<?php echo gettext("delete"); ?>
			</li>
		</ul>
		<?php
	}

	/**
	 * puts out a row in the edit album table
	 *
	 * @param object $album is the album being emitted
	 * @param bool $show_thumb set to false to show thumb standin image rather than album thumb
	 * @param object $owner the parent album (or NULL for gallery)
	 * @param bool $toodeep set true if nesting level is too deep
	 *
	 * */
	function printAlbumEditRow($album, $show_thumb, $owner, $toodeep) {
		global $_current_admin_obj;
		$enableEdit = $album->subRights() & MANAGED_OBJECT_RIGHTS_EDIT;
		if (is_null($owner)) {
			$owner = '';
		} else if (is_object($owner)) {
			$owner = $owner->name;
		}
		if ($toodeep) {
			$handle = DRAG_HANDLE_ALERT;
		} else {
			$handle = DRAG_HANDLE;
		}
		?>
		<div class="page-list_row">
			<div class="page-list_handle">
				<?php echo $handle; ?>
			</div>
			<div class="page-list_albumthumb">
				<?php
				if ($show_thumb) {
					$thumbimage = $album->getAlbumThumbImage();
					$thumb = getAdminThumb($thumbimage, 'small');
				} else {
					$thumb = WEBPATH . '/' . CORE_FOLDER . '/images/thumb_standin.png';
				}
				if ($enableEdit) {
					?>
					<a href="?page=edit&amp;album=<?php echo pathurlencode($album->name); ?>" title="<?php echo sprintf(gettext('Edit this album: %s'), $album->name); ?>">
						<?php
					}
					?>
					<img src="<?php echo html_encode($thumb); ?>" width="<?php echo ADMIN_THUMB_SMALL; ?>" height="<?php echo ADMIN_THUMB_SMALL; ?>" alt="" title="album thumb" />
					<?php
					if ($enableEdit) {
						?>
					</a>
					<?php
				}
				?>
			</div>
			<div class="page-list_albumtitle">
				<?php
				if ($enableEdit) {
					?>
					<a href="?page=edit&amp;album=<?php echo pathurlencode($album->name); ?>" title="<?php echo sprintf(gettext('Edit this album: %s'), $album->name); ?>">
						<?php
					}
					echo html_encode(shortenContent(getBare($album->getTitle()), 100, '...'));
					if ($enableEdit) {
						?>
					</a>
					<?php
				}
				?>
			</div>
			<?php
			if ($album->isDynamic()) {
				$imgi = '<span title="' . gettext('images') . '">' . IMAGE_FOLDER_DYNAMIC . '</span>';
				$imga = '<span title="' . gettext('albums') . '">' . PICTURE_FOLDER_DYNAMIC . '</span>';
			} else {
				$imgi = '<span title="' . gettext('images') . '">' . IMAGE_FOLDER . '</span>';
				$imga = '<span title="' . gettext('albums') . '">' . PICTURE_FOLDER . '</span>';
			}
			$ci = count($album->getImages());
			$si = sprintf('%1$s <span>(%2$u)</span>', $imgi, $ci);
			if ($ci > 0 && !$album->isDynamic()) {
				$si = preg_replace('~ title=".*?"~', '', $si);
				$si = '<a href="?page=edit&amp;album=' . pathurlencode($album->name) . '&amp;tab=imageinfo" title="' . gettext('Images') . '">' . $si . '</a>';
			}
			$ca = $album->getNumAlbums();
			$sa = sprintf('%1$s <span>(%2$u)</span>', $imga, $ca);
			if ($ca > 0 && !$album->isDynamic()) {
				$sa = preg_replace('~ title=".*?"~', '', $sa);
				$sa = '<a href="?page=edit&amp;album=' . pathurlencode($album->name) . '&amp;tab=subalbuminfo" title="' . gettext('Subalbum List') . '">' . $sa . '</a>';
			}
			?>
			<div class="page-list_iconwrapper">
				<div class="page-list_icon">
					<?php
					$pwd = $album->getPassword();
					if (empty($pwd)) {
						?>
						<a title="<?php echo gettext('un-protected'); ?>">
							<?php echo LOCK_OPEN; ?>
						</a>
						<?php
					} else {
						?>
						<a title="<?php echo gettext('password protected'); ?>">
							<?php echo LOCK; ?>
						</a>
						<?php
					}
					?>
				</div>
				<div class="page-list_icon">
					<?php
					echo linkPickerIcon($album);
					?>
				</div>
				<div class="page-list_icon">
					<?php
					if ($album->getShow()) {
						if ($enableEdit) {
							?>
							<a href="?action=publish&amp;value=0&amp;album=<?php echo pathurlencode($album->name); ?>&amp;return=*<?php echo pathurlencode($owner); ?>&amp;XSRFToken=<?php echo getXSRFToken('albumedit') ?>" title="<?php echo sprintf(gettext('Un-publish the album %s'), $album->name); ?>" >
								<?php
							}
							?>
							<?php echo CHECKMARK_GREEN; ?>
							<?php
							if ($enableEdit) {
								?>
							</a>
							<?php
						}
					} else {
						if ($enableEdit) {
							?>
							<a href="?action=publish&amp;value=1&amp;album=<?php echo pathurlencode($album->name); ?>&amp;return=*<?php echo pathurlencode($owner); ?>&amp;XSRFToken=<?php echo getXSRFToken('albumedit') ?>" title="<?php echo sprintf(gettext('Publish the album %s'), $album->name); ?>">
								<?php
							}
							if ($album->getPublishDate() > date('Y-m-d H:i:s')) {
								?>
								<?php echo CLOCKFACE; ?>
								<?php
							} else {
								?>
								<?php echo EXCLAMATION_RED; ?>
								<?php
							}
							if ($enableEdit) {
								?>
							</a>
							<?php
						}
					}
					?>
				</div>
				<?php
				if (extensionEnabled('comment_form')) {
					?>
					<div class="page-list_icon">
						<?php
						if ($album->getCommentsAllowed()) {
							if ($enableEdit) {
								?>
								<a href="?action=comments&amp;commentson=0&amp;album=<?php echo html_encode($album->getFileName()); ?>&amp;return=*<?php echo pathurlencode($owner); ?>&amp;XSRFToken=<?php echo getXSRFToken('albumedit') ?>" title="<?php echo gettext('Disable comments'); ?>">
									<?php
								}
								?>
								<?php echo BULLSEYE_GREEN; ?>
								<?php
								if ($enableEdit) {
									?>
								</a>
								<?php
							}
						} else {
							if ($enableEdit) {
								?>
								<a href="?action=comments&amp;commentson=1&amp;album=<?php echo html_encode($album->getFileName()); ?>&amp;return=*<?php echo pathurlencode($owner); ?>&amp;XSRFToken=<?php echo getXSRFToken('albumedit') ?>" title="<?php echo gettext('Enable comments'); ?>">
									<?php
								}
								?>
								<?php echo BULLSEYE_RED; ?>
								<?php
								if ($enableEdit) {
									?>
								</a>
								<?php
							}
						}
						?>
					</div>
					<?php
				}
				?>
				<div class="page-list_icon">
					<a href="<?php echo $album->getLink(); ?>" title="<?php echo gettext("View album"); ?>">
						<?php echo BULLSEYE_BLUE; ?>
					</a>
				</div>
				<div class="page-list_icon">
					<?php
					if ($album->isDynamic() || !$enableEdit) {
						echo PLACEHOLDER_ICON;
					} else {
						?>
						<a class="warn" href="<?php echo getAdminLink('utilities/refresh-metadata.php'); ?>?page=edit&amp;album=<?php echo pathurlencode($album->name); ?>&amp;return=*<?php echo pathurlencode($owner); ?>&amp;XSRFToken=<?php echo getXSRFToken('refresh') ?>" title="<?php echo sprintf(gettext('Refresh metadata for the album %s'), $album->name); ?>">
							<?php echo CLOCKWISE_OPEN_CIRCLE_ARROW_GREEN; ?>
						</a>
						<?php
					}
					?>
				</div>
				<?php
				if (extensionEnabled('hitcounter')) {
					?>
					<div class="page-list_icon">
						<?php
						if (!$enableEdit) {
							echo PLACEHOLDER_ICON;
						} else {
							?>
							<a class="reset" href="?action=reset_hitcounters&amp;albumid=<?php echo $album->getID(); ?>&amp;album=<?php echo pathurlencode($album->name); ?>&amp;subalbum=true&amp;return=*<?php echo pathurlencode($owner); ?>&amp;XSRFToken=<?php echo getXSRFToken('hitcounter') ?>" title="<?php echo sprintf(gettext('Reset hit counters for album %s'), $album->name); ?>">
								<?php echo RECYCLE_ICON; ?>
							</a>
							<?php
						}
						?>
					</div>
					<?php
				}
				?>
				<div class="page-list_icon">
					<?php
					$myalbum = $_current_admin_obj->getAlbum();
					$supress = !npg_loggedin(MANAGE_ALL_ALBUM_RIGHTS) && $myalbum && $album->getID() == $myalbum->getID();
					if (!$enableEdit || $supress) {
						echo PLACEHOLDER_ICON;
					} else {
						?>
						<a class="delete" href="javascript:confirmDeleteAlbum('?page=edit&amp;action=deletealbum&amp;album=<?php echo urlencode(pathurlencode($album->name)); ?>&amp;return=<?php echo urlencode(pathurlencode($owner)); ?>&amp;XSRFToken=<?php echo getXSRFToken('delete') ?>');" title="<?php echo sprintf(gettext("Delete the album %s"), js_encode($album->name)); ?>">
							<?php echo WASTEBASKET; ?>
						</a>
						<?php
					}
					?>
				</div>
				<?php
				if ($enableEdit) {
					?>
					<div class="page-list_icon">
						<input class="checkbox" type="checkbox" name="ids[]" value="<?php echo $album->getFileName(); ?>"<?php if ($supress) echo ' disabled="disabled"'; ?> />
					</div>
					<?php
				}
				?>
			</div>
			<?php
			if ($sa || $si) {
				?>
				<div class="page-list_extra page-list_right">
					<?php echo $si; ?>
				</div>
				<div class="page-list_extra page-list_right">
					<?php echo $sa; ?>
				</div>
				<?php
			}
			?>
		</div>

		<?php
	}

	function printImageEditRow($album, $show_thumb, $owner, $count) {
		global $_current_admin_obj;
		$enableEdit = $album->subRights() & MANAGED_OBJECT_RIGHTS_EDIT;
		if (is_object($owner)) {
			$owner = $owner->name;
		}
		?>
		<div class="page-list_row">
			<div class="page-list_handle">

			</div>
			<div class="page-list_albumthumb">
				<?php
				if ($show_thumb) {
					$thumbimage = $album->getAlbumThumbImage();
					$thumb = getAdminThumb($thumbimage, 'small');
				} else {
					$thumb = WEBPATH . '/' . CORE_FOLDER . '/images/thumb_standin.png';
				}
				$imgi = '<span title="' . gettext('images') . '">' . IMAGE_FOLDER . '</span>';
				$ci = $count;
				$si = sprintf('%1$s <span>(%2$u)</span>', $imgi, $ci);
				if ($ci) {
					?>
					<a href="?page=images&amp;album=<?php echo pathurlencode($album->name) . '&amp;tab=imageinfo" title="' . sprintf(ngettext('Edit %1$s image', 'Edit %1$s images', $ci), $ci); ?>">
						<?php
					}
					?>
					<img src="<?php echo pathurlencode($thumb); ?>" width="<?php echo ADMIN_THUMB_SMALL; ?>" height="<?php echo ADMIN_THUMB_SMALL; ?>" alt="album thumb" />
					<?php
					if ($ci) {
						?>
					</a>
					<?php
				}
				?>
			</div>
			<div class = "page-list_albumtitle">
				<?php
				if ($ci) {
					?>
					<a href="?page=images&amp;album=<?php echo pathurlencode($album->name) . '&amp;tab=imageinfo" title="' . sprintf(ngettext('Edit %1$s image', 'Edit %1$s images', $ci), $ci); ?>">
						<?php
					}
					echo html_encode(getBare($album->getTitle()));
					if ($ci) {
						echo ' (' . $ci . ')';
						?>
					</a>
					<?php
				}
				?>
			</div>
		</div>

		<?php
	}

	/**
	 * processes the post from the above
	 * @param int $index the index of the entry in mass edit or 0 if single album
	 * @param object $album the album object
	 * @param string $redirectto used to redirect page refresh on move/copy/rename
	 * @return string error flag if passwords don't match
	 * @since 1.1.3
	 */
	function processAlbumEdit($index, &$album, &$redirectto) {
		global $_current_admin_obj;
		$redirectto = NULL; // no redirection required
		if ($index == 0) {
			$prefix = $suffix = '';
		} else {
			$prefix = "$index-";
			$suffix = "_$index";
		}
		$notify = '';
		$album->setTitle(process_language_string_save($prefix . 'albumtitle', 2));

		if (!$index || editSelectorEnabled('albums_edit_description')) {
			/* single image or the General box is enabled
			 * needed to be sure we don't reset these values because the input was disabled
			 */
			$album->setDesc(process_language_string_save($prefix . 'albumdesc', EDITOR_SANITIZE_LEVEL));
		}

		if (isset($_POST[$prefix . 'owner'])) {
			$album->setOwner(sanitize($_POST[$prefix . 'owner']));
		}
		if (isset($_POST['tag_list_tags_' . $prefix])) {
			$tags = array_map('trim', sanitize($_POST['tag_list_tags_' . $prefix]));
		} else {
			$tags = array();
		}
		$tags = array_unique($tags);
		$album->setTags($tags);
		if (isset($_POST[$prefix . 'thumb'])) {
			$album->setThumb(sanitize($_POST[$prefix . 'thumb']));
		}

		if (isset($_POST[$prefix . 'sortby'])) {
			$sorttype = strtolower(sanitize($_POST[$prefix . 'sortby'], 3));
			if ($sorttype == 'custom') {
				if (isset($_POST[$prefix . 'customimagessort'])) {
					$sorttype = implode(',', sanitize($_POST[$prefix . 'customimagessort']));
				} else {
					$sorttype = '';
				}
			}
			$album->setSortType($sorttype, 'image');
			if (($sorttype == 'manual') || ($sorttype == 'random')) {
				$album->setSortDirection(false, 'image');
			} else {
				if (empty($sorttype)) {
					$direction = false;
				} else {
					$direction = isset($_POST[$prefix . 'image_sortdirection']);
				}
				$album->setSortDirection($direction, 'image');
			}
			$sorttype = strtolower(sanitize($_POST[$prefix . 'subalbumsortby'], 3));
			if ($sorttype == 'custom') {
				if (isset($_POST[$prefix . 'customalbumssort'])) {
					$sorttype = implode(',', sanitize($_POST[$prefix . 'customalbumssort']));
				} else {
					$sorttype = '';
				}
			}
			$album->setSortType($sorttype, 'album');
			if (($sorttype == 'manual') || ($sorttype == 'random')) {
				$album->setSortDirection(false, 'album');
			} else {
				$album->setSortDirection(isset($_POST[$prefix . 'album_sortdirection']), 'album');
			}
		}
		if (isset($_POST['reset_hitcounter' . $prefix])) {
			$album->set('hitcounter', 0);
		}
		if (isset($_POST[$prefix . 'reset_rating'])) {
			$album->set('total_value', 0);
			$album->set('total_votes', 0);
			$album->set('used_ips', NULL);
		}
		if (isset($_POST['publishdate-' . $prefix])) {
			$pubdate = $album->setPublishDate(sanitize($_POST['publishdate-' . $prefix]));
			$album->setExpireDate(sanitize($_POST['expirationdate-' . $prefix]));
		}
		$fail = '';
		processCredentials($album, $suffix);
		$oldtheme = $album->getAlbumTheme();
		if (isset($_POST[$prefix . 'album_theme'])) {
			$newtheme = sanitize($_POST[$prefix . 'album_theme']);
			if ($oldtheme != $newtheme) {
				$album->setAlbumTheme($newtheme);
			}
		}
		if (isset($_POST[$prefix . 'album_watermark'])) {
			$album->setWatermark(sanitize($_POST[$prefix . 'album_watermark'], 3));
			$album->setWatermarkThumb(sanitize($_POST[$prefix . 'album_watermark_thumb'], 3));
		}

		if (!$index || editSelectorEnabled('albums_edit_general')) {
			/* single album or the General box is enabled
			 * needed to be sure we don't reset these values because the input was disabled
			 */
			$album->setShow(isset($_POST[$prefix . 'Published']));
			$album->setCommentsAllowed(isset($_POST[$prefix . 'allowcomments']));
		}

		npgFilters::apply('save_album_data', $album, $prefix);
		if ($album->save() == 2) {
			$notify = '&noaction';
		}

// Move/Copy/Rename the album after saving.
		$movecopyrename_action = '';
		if (isset($_POST['a-' . $prefix . 'MoveCopyRename'])) {
			$movecopyrename_action = sanitize($_POST['a-' . $prefix . 'MoveCopyRename'], 3);
		}

		if ($movecopyrename_action == 'delete') {
			$dest = dirname($album->name);
			if ($album->remove()) {
				if ($dest == '/' || $dest == '.')
					$dest = '';
				$redirectto = $dest;
			} else {
				$notify = "&mcrerr=7";
			}
		}
		if ($movecopyrename_action == 'move') {
			$dest = sanitize_path($_POST['a' . $prefix . '-albumselect']);
			// Append the album name.
			$dest = ($dest ? $dest . '/' : '') . (strpos($album->name, '/') === FALSE ? $album->name : basename($album->name));
			if ($dest && $dest != $album->name) {
				if ($suffix = $album->isDynamic()) { // be sure there is a .alb suffix
					if (substr($dest, -4) != '.' . $suffix) {
						$dest .= '.' . suffix;
					}
				}
				if ($e = $album->move($dest)) {
					$notify = "&mcrerr=" . $e;
				} else {
					$redirectto = $dest;
				}
			} else {
				// Cannot move album to same album.
				$notify = "&mcrerr=3";
			}
		} else if ($movecopyrename_action == 'copy') {
			$dest = sanitize_path($_POST['a' . $prefix . '-albumselect']);
			if ($dest && $dest != $album->name) {
				if ($e = $album->copy($dest)) {
					$notify = "&mcrerr=" . $e;
				}
			} else {
				// Cannot copy album to existing album.
				// Or, copy with rename?
				$notify = '&mcrerr=3';
			}
		} else if ($movecopyrename_action == 'rename') {
			$renameto = sanitize_path($_POST['a' . $prefix . '-renameto']);
			$renameto = str_replace(array('/', '\\'), '', $renameto);
			if (dirname($album->name) != '.') {
				$renameto = dirname($album->name) . '/' . $renameto;
			}
			if ($renameto != $album->name) {
				if ($suffix = $album->isDynamic()) { // be sure there is a .alb suffix
					if (substr($renameto, -4) != '.' . $suffix) {
						$renameto .= '.' . $suffix;
					}
				}
				if ($e = $album->rename($renameto)) {
					$notify = "&mcrerr=" . $e;
				} else {
					$redirectto = $renameto;
				}
			} else {
				$notify = "&mcrerr=3";
			}
		}
		return $notify;
	}

	function printImagePagination($album, $image, $singleimage, $allimagecount, $totalimages, $pagenum, $totalpages, $filter) {
		if ($singleimage) {
			$images = $album->getImages(0);
			if ($count = count($images) > 1) {
				?>
				<span class="floatright">
					<?php
					$i = array_search($image->filename, $images);
					if ($i > 0) {
						?>
						<a href="?page=edit&tab=imageinfo&album=<?php echo pathurlencode($image->album->name); ?>&singleimage=<?php echo html_encode($images[$i - 1]); ?>"><?php echo gettext('prev image'); ?></a>
						<?php
					}
					if (array_key_exists($i + 1, $images)) {
						if ($i > 0)
							echo ' | ';
						?>
						<a href="?page=edit&tab=imageinfo&album=<?php echo pathurlencode($image->album->name); ?>&singleimage=<?php echo html_encode($images[$i + 1]); ?>"><?php echo gettext('next image'); ?></a>
						<?php
					}
					?>
				</span>
				<?php
			}
		} else {
			if ($allimagecount != $totalimages) { // need pagination links
				?>
				<span align="center">					<?php adminPageNav($pagenum, $totalpages, 'admin-tabs/edit.php', '?page=edit&amp;album=' . pathurlencode($album->name), '&amp;tab=imageinfo&amp;filter=' . $filter); ?>				</span>
				<?php
			}
		}
	}

	function adminPageNav($pagenum, $totalpages, $adminpage, $parms, $tab = '') {
		if ($totalpages <= 1) {
			return;
		}

		if (empty($parms)) {
			$url = '?';
		} else {
			$url = $parms . '&amp;';
		}
		echo '<ul class="pagelist"><li class="prev">';
		if ($pagenum > 1) {
			echo '<a href="' . $url . 'subpage=' . ($p = $pagenum - 1) . $tab . '" title="' . sprintf(gettext('page %u'), $p) . '">' . '&laquo; ' . gettext("Previous page") . '</a>';
		} else {
			echo '<span class="disabledlink">&laquo; ' . gettext("Previous page") . '</span>';
		}
		echo "</li>";
		$start = max(1, $pagenum - 7);
		$total = min($start + 15, $totalpages + 1);
		if ($start != 1) {
			echo "\n <li><a href=" . $url . 'subpage=' . ($p = max($start - 8, 1)) . $tab . ' title="' . sprintf(gettext('page %u'), $p) . '">. . .</a></li>';
		}
		for ($i = $start; $i < $total; $i++) {
			if ($i == $pagenum) {
				echo "<li class=\"current\">" . $i . '</li>';
			} else {
				echo '<li><a href="' . $url . 'subpage=' . $i . $tab . '" title="' . sprintf(gettext('page %u'), $i) . '">' . $i . '</a></li>';
			}
		}
		if ($i < $totalpages) {
			echo "\n <li><a href=" . $url . 'subpage=' . ($p = min($pagenum + 22, $totalpages + 1)) . $tab . ' title="' . sprintf(gettext('page %u'), $p) . '">. . .</a></li>';
		}
		echo "<li class=\"next\">";
		if ($pagenum < $totalpages) {
			echo '<a href="' . $url . 'subpage=' . ($p = $pagenum + 1) . $tab . '" title="' . sprintf(gettext('page %u'), $p) . '">' . gettext("Next page") . ' &raquo;' . '</a>';
		} else {
			echo '<span class="disabledlink">' . gettext("Next page") . ' &raquo;</span>';
		}
		echo '</li></ul>';
	}

	/**
	 * Generates an editable list of language strings
	 *
	 * @param string $dbstring either a serialized languag string array or a single string
	 * @param string $name the prefix for the label, id, and name tags
	 * @param bool $textbox set to true for a textbox rather than a text field
	 * @param string $locale optional locale of the translation desired
	 * @param string $edit optional class
	 * @param int $wide column size. true or false for the standard or short sizes. Or pass a column size
	 * @param int $rows set to the number of rows to show.
	 * @param deprecated xrows %ulclass parameter was deprecated promoting rows to that positon. This allows for migration
	 */
	function print_language_string_list($dbstring, $name, $textbox = false, $locale = NULL, $edit = '', $wide = TEXT_INPUT_SIZE, $rows = 6, $xrows = 6) {
		global $_active_languages, $_current_locale, $_lsInstance;
		if (!is_numeric($rows)) { //	deprecation of $ulclass parameter
			if (class_exists('deprecated_functions')) {
				deprecated_functions::notify(gettext("The \$ulclass parameter is deprecated. You should remove '$rows' from your print_language_string_list() function calls."));
			}
			$rows = $xrows;
		}
		$dbstring = npgFunctions::unTagURLs($dbstring);
		if (!empty($edit))
			$edit = ' class="' . $edit . '"';
		if (is_null($locale)) {
			$locale = i18n::getUserLocale();
		}
		$strings = getSerializedArray($dbstring);
		if (count($strings) == 1) {
			$keys = array_keys($strings);
			$lang = reset($keys);
			if (!is_string($lang)) {
				$strings = array($locale => reset($strings));
			}
		}
		$activelang = i18n::generateLanguageList();
		$allLang = array_flip(i18n::generateLanguageList('all'));
		$multi = getOption('multi_lingual');
		foreach ($strings as $lang => $v) {
			if (!array_key_exists($lang, $activelang)) {
				if (!isset($allLang[$lang])) {
					$allLang[$lang] = i18n::getDisplayName($lang);
				}
				$activelang[$allLang[$lang]] = $lang;
			}
		}

		if ($textbox) {
			$class = 'box';
			if (strpos($wide, '%') === false) {
				$width = ' cols="' . $wide . '"';
			} else {
				$width = ' style="width:' . ((int) $wide - (int) ($multi && !empty($activelang))) . '%;"';
			}
		} else {
			$class = '';
			if (strpos($wide, '%') === false) {
				$width = ' size="' . $wide . '"';
			} else {
				$width = ' style="width:' . ((int) $wide) . '%;"';
			}
		}

		if ($multi && !empty($activelang)) {
			// put the language list in perferred order
			$preferred = array();
			if ($_current_locale) {
				$preferred[] = $_current_locale;
			}
			foreach (i18n::parseHttpAcceptLanguage() as $lang) {
				$preferred[] = str_replace('-', '_', $lang['fullcode']);
			}
			$preferred = array_unique($preferred);
			$emptylang = array();

			foreach ($preferred as $lang) {
				foreach ($activelang as $key => $active) {
					if ($active == $lang) {
						$emptylang[$active] = $key;
						unset($activelang[$key]);
						continue 2;
					}
				}
				if (strlen($lang) == 2) { //	"wild card language"
					foreach ($activelang as $key => $active) {
						if (substr($active, 0, 2) == $lang) {
							$emptylang[$active] = $key;
						}
					}
				}
			}

			foreach ($activelang as $key => $active) {
				$emptylang[$active] = $key;
			}
			asort($emptylang);
			?>
			<div id="ls_<?php echo ++$_lsInstance; ?>">
				<select class="languageSelector ignoredirty" onchange="lsclick(this.value,<?php echo $_lsInstance; ?>);">
					<?php
					foreach ($emptylang as $key => $lang) {
						$flag = getLanguageFlag($key);
						?>
						<option value="<?php echo $key; ?>" data-image="<?php echo $flag; ?>" alt="<?php echo $key; ?>" width="24" height="16"<?php if ($key == $locale) echo ' selected="selected"' ?>>
							<?php echo $lang; ?>
						</option>
						<?php
					}
					?>
				</select>

				<?php
				foreach ($emptylang as $key => $lang) {
					if (isset($strings[$key])) {
						$string = $strings[$key];
					} else {
						$string = '';
					}
					?>

					<div id="lb<?php echo $key . '-' . $_lsInstance ?>" class="lbx-<?php echo $_lsInstance ?>"<?php if ($key != $locale) echo ' style="display:none;"' ?>>
						<?php
						if ($textbox) {
							?>
							<textarea name="<?php echo $name . '_' . $key ?>"<?php echo $edit . $width; ?>	rows="<?php echo $rows ?>"><?php echo html_encode($string); ?></textarea>
							<?php
						} else {
							?>
							<input name="<?php echo $name . '_' . $key ?>"<?php echo $edit . $width; ?> type="text" value="<?php echo html_encode($string); ?>"  />
							<?php
						}
						?>
					</div>
					<?php
				}
				?>
			</div>
			<?php
		} else {
			if (empty($locale)) {
				$locale = 'en_US';
			}
			if (isset($strings[$locale])) {
				$dbstring = $strings[$locale];
				unset($strings[$locale]);
			} else {
				$dbstring = array_shift($strings);
			}
			if ($textbox) {
				echo '<textarea name="' . $name . '_' . $locale . '"' . $edit . $width . '	rows="' . $rows . '">' . html_encode($dbstring) . '</textarea>';
			} else {
				echo '<input name="' . $name . '_' . $locale . '"' . $edit . ' type="text" value="' . html_encode($dbstring) . '"' . $width . ' />';
			}
			foreach ($strings as $key => $dbstring) {
				if (!empty($dbstring)) {
					?>
					<input type="hidden" name="<?php echo $name . '_' . $key; ?>" value="<?php echo html_encode($dbstring); ?>" />
					<?php
				}
			}
		}
	}

	/**
	 * process the post of a language string form
	 *
	 * @param string $name the prefix for the label, id, and name tags
	 * @param $sanitize_level the type of sanitization required
	 * @return string
	 */
	function process_language_string_save($name, $sanitize_level = 3) {
		$languages = i18n::generateLanguageList('all');
		$l = strlen($name) + 1;
		$strings = array();
		foreach ($_POST as $key => $value) {
			if (preg_match('/^' . $name . '_[a-z]{2}_[A-Z]{2}$/', $key)) {
				$key = substr($key, $l);
				if (in_array($key, $languages)) {
					$value = sanitize($value, $sanitize_level);
					if (!empty($value))
						$strings[$key] = $value;
				}
			}
		}
		switch (count($strings)) {
			case 0:
				if (isset($_POST[$name])) {
					return sanitize($_POST[$name], $sanitize_level);
				} else {
					return '';
				}
			case 1:
				if (!getOption('multi_lingual')) {
					return reset($strings);
				}
			default:
				return serialize($strings);
		}
	}

	/**
	 * Returns the desired tagsort order (0 for alphabetic, 1 for most used)
	 *
	 * @return int
	 */
	function getTagOrder() {
		if (isset($_REQUEST['tagsort'])) {
			$tagsort = sanitize($_REQUEST['tagsort']);
			setOption('tagsort', $tagsort);
		} else {
			$tagsort = getOption('tagsort');
		}
		return $tagsort;
	}

	/**
	 * Outputs a file for zip download
	 * @param string $zipname name of the zip file
	 * @param string $file the file to zip
	 */
	function putZip($zipname, $file) {
		//we are dealing with file system items, convert the names
		$fileFS = internalToFilesystem($file);
		if (class_exists('ZipArchive')) {
			$zipfileFS = tempnam(sys_get_temp_dir(), 'zip');
			@unlink($zipfileFS); //	zipArchive wants there not to be a file
			$zip = new ZipArchive;
			$zip->open($zipfileFS, ZipArchive::CREATE);
			$zip->addFile($fileFS, basename($fileFS));
			$zip->close();
			@ob_end_clean();
			header("Pragma: public");
			header("Expires: 0");
			header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
			header("Cache-Control: private", false);
			header("Content-Type: application/zip");
			header("Content-Disposition: attachment; filename=" . basename($zipname) . ";");
			header("Content-Transfer-Encoding: binary");
			header("Content-Length: " . filesize($zipfileFS));
			readfile($zipfileFS);
			// remove zip file from temp path
			unlink($zipfileFS);
		} else {
			include_once(CORE_SERVERPATH . 'lib-zipStream.php');
			$zip = new ZipStream(internalToFilesystem(basename($zipname)));
			$zip->add_file_from_path(basename($fileFS), $fileFS);
			$zip->finish();
		}
	}

	/**
	 * Unzips an image archive
	 *
	 * @param file $file the archive
	 * @param string $dir where the images go
	 */
	function unzip($file, $dir, $list = NULL) {
		if (class_exists('ZipArchive')) {
			$zip = new ZipArchive;
			if ($result = $zip->open($file)) {
				if (is_null($list)) {
					$result = $zip->extractTo($dir);
				} else {
					$result = $zip->extractTo($dir, $list);
				}
				$zip->close();
				return $result;
			}
		} else {
			require_once(__DIR__ . '/lib-pclzip.php');
			$zip = new PclZip($file);
			$result = $zip->extract(PCLZIP_OPT_PATH, $dir, PCLZIP_OPT_REMOVE_ALL_PATH) == 0;
		}
		return $result;
	}

	/**
	 * Checks for a zip file
	 *
	 * @param string $filename name of the file
	 * @return bool
	 */
	function is_zip($filename) {
		$ext = getSuffix($filename);
		return ($ext == "zip");
	}

	/**
	 * Extracts and returns a 'statement' from a PHP script so that it may be 'evaled'
	 *
	 * @param string $target the assignment variable to match on
	 * @param string $str the PHP script
	 * @return string
	 */
	function isolate($target, $str) {
		if (preg_match('|' . preg_quote($target) . '\s*?=*(.+?);|s', $str, $matches)) {
			return $matches[0];
		}
		return false;
	}

	/**
	 * Returns the "value" for a statement from a PHP script.
	 *
	 * @param type $target variable to match
	 * @param type $str the PHP script
	 */
	function getDocBlockValue($target, $str) {
		if (preg_match('|' . preg_quote($target) . '(.*?)\n|su', $str, $matches)) {
			if (isset($matches[1])) {
				return trim($matches[1]);
			}
			return '';
		}
		return false;
	}

	/**
	 * Return an array of files from a directory and sub directories
	 *
	 * This is a non recursive function that digs through a directory. More info here:
	 * @link https://planetozh.com/blog/2005/12/php-non-recursive-function-through-directories/
	 *
	 * @param string $dir directory
	 * @return array
	 * @author Ozh
	 * @since 1.3
	 */
	function listDirectoryFiles($dir) {
		$file_list = array();
		$stack[] = $dir;
		while ($stack) {
			$current_dir = array_pop($stack);
			if ($dh = opendir($current_dir)) {
				while (($file = readdir($dh)) !== false) {
					if ($file !== '.' AND $file !== '..') {
						$current_file = "{$current_dir}/{$file}";
						if (is_file($current_file) && is_readable($current_file)) {
							$file_list[] = "{$current_dir}/{$file}";
						} elseif (is_dir($current_file)) {
							$stack[] = $current_file;
						}
					}
				}
			}
		}
		return $file_list;
	}

	/**
	 * Check if a theme is editable (ie not a bundled theme)
	 *
	 * @param $theme theme to check
	 * @return bool
	 * @since 1.3
	 */
	function themeIsEditable($theme) {
		if (function_exists('readlink')) {
			$link = is_link(SERVERPATH . '/' . THEMEFOLDER . '/' . $theme);
		} else {
			$link = FALSE;
		}

		if ($link) {
			return false;
		} else {
			return !protectedTheme($theme);
		}
	}

	/**
	 * Returns true if the theme is part of t;he distribution
	 * @global array $_distributed_themes
	 * @param string $theme
	 * @return bool
	 */
	function protectedTheme($theme) {
		static $_distributed_themes;
		if (is_null($_distributed_themes)) {
			$package = file_get_contents(CORE_SERVERPATH . 'netPhotoGraphics.package');
			preg_match_all('~' . THEMEFOLDER . '/(.*)/theme_description.php~', $package, $matches);
			$_distributed_themes = $matches[1];
		}
		return(in_array($theme, $_distributed_themes));
	}

	/**
	 * Returns true if the USER_PLUGINS_FOLDER plugin is part of the distribution
	 * NOTE: plugins in the PLUGIN_FOLDER should be presumed to be distributed plugins,
	 * not checked by this function
	 *
	 * @global array $_npg_plugins
	 * @param string $plugin
	 * @return bool
	 */
	function distributedPlugin($plugin) {
		static $_npg_plugins;
		if (is_null($_npg_plugins)) {
			$package = file_get_contents(CORE_SERVERPATH . 'netPhotoGraphics.package');
			preg_match_all('~' . USER_PLUGIN_FOLDER . '/([^/]*).php~', $package, $matches);
			$_npg_plugins = $matches[1];
		}
		return(in_array($plugin, $_npg_plugins));
	}

	/**
	 * Copy a theme directory to create a new custom theme
	 *
	 * @param $source source directory
	 * @param $target target directory
	 * @return bool|string either true or an error message
	 * @author Ozh
	 * @since 1.3
	 */
	function copyThemeDirectory($source, $target, $newname) {
		global $_current_admin_obj;
		$message = true;
		$source = SERVERPATH . '/themes/' . internalToFilesystem($source);
		$target = SERVERPATH . '/themes/' . internalToFilesystem($target);

// If the target theme already exists, nothing to do.
		if (is_dir($target)) {
			return gettext('Cannot create new theme.') . ' ' . sprintf(gettext('Directory “%s” already exists!'), basename($target));
		}

		if (copyDirectory($source, $target)) {
			// Rewrite the theme header.
			if (file_exists($target . '/theme_description.php')) {
				$theme_description = array();
				require($target . '/theme_description.php');
				$theme_description['desc'] = sprintf(gettext('Your theme, based on theme %s'), $theme_description['name']);
			} else {
				$theme_description['desc'] = gettext('Your theme');
			}
			$theme_description['name'] = $newname;
			$theme_description['author'] = $_current_admin_obj->getUser();
			$theme_description['version'] = '1.0';
			$theme_description['date'] = date('Y-m-d H:i:s', time());

			$description = sprintf('<' . '?php
				// Theme definition file
				$theme_description["name"] = "%s";
				$theme_description["author"] = "%s";
				$theme_description["version"] = "%s";
				$theme_description["date"] = "%s";
				$theme_description["desc"] = "%s";
				?' . '>', html_encode($theme_description['name']), html_encode($theme_description['author']), html_encode($theme_description['version']), html_encode($theme_description['date']), html_encode($theme_description['desc']));

			$f = fopen($target . '/theme_description.php', 'w');
			if ($f !== FALSE) {
				fwrite($f, $description);
				fclose($f);
				$message = gettext('New custom theme created successfully!');
			} else {
				$message = gettext('New custom theme created, but its description could not be updated');
			}

			// Make a slightly custom theme image
			if (file_exists("$target/theme.png"))
				$themeimage = "$target/theme.png";
			else if (file_exists("$target/theme.gif"))
				$themeimage = "$target/theme.gif";
			else if (file_exists("$target/theme.jpg"))
				$themeimage = "$target/theme.jpg";
			else
				$themeimage = false;
			if ($themeimage) {
				if ($im = gl_imageGet($themeimage)) {
					$x = gl_imageWidth($im) / 2 - 45;
					$y = gl_imageHeight($im) / 2 - 10;
					$text = "CUSTOM COPY";
					$font = gl_imageLoadFont();
					$ink = gl_colorAllocate($im, 0x0ff, 0x0ff, 0x0ff);
					// create a blueish overlay
					$overlay = gl_createImage(gl_imageWidth($im), gl_imageHeight($im));
					$back = gl_colorAllocate($overlay, 0x060, 0x060, 0x090);
					gl_imageFill($overlay, 0, 0, $back);
					// Merge theme image and overlay
					gl_imageMerge($im, $overlay, 0, 0, 0, 0, gl_imageWidth($im), gl_imageHeight($im), 45);
					// Add text
					gl_writeString($im, $font, $x - 1, $y - 1, $text, $ink);
					gl_writeString($im, $font, $x + 1, $y + 1, $text, $ink);
					gl_writeString($im, $font, $x, $y, $text, $ink);
					// Save new theme image
					gl_imageOutput($im, 'png', $themeimage);
				}
			}
		} else {
			$message = sprintf(gettext("An error occurred while copying files. Please delete manually the new theme directory “%s” and retry or copy files manually."), basename($target));
		}
		return $message;
	}

	function copyDirectory($source, $destination) {
		if (is_dir($source)) {
			$result = true;
			$handle = opendir($source);
			if (mkdir($destination)) {
				chmod($destination, FOLDER_MOD);
				while (false !== ($filename = readdir($handle))) {
					$fullname = $source . '/' . $filename;
					$fullDest = $destination . '/' . $filename;
					if (is_dir($fullname)) {
						if (($filename != '.') && ($filename != '..')) {
							$result = $result && copyDirectory($fullname, $fullDest);
						}
					} else {
						if (file_exists($fullname)) {
							$result = $result && copy($fullname, $fullDest);
							chmod($fullDest, fileperms($fullname));
						}
					}
				}
				closedir($handle);
				return $result;
			}
		}
		return false;
	}

	function deleteDirectory($source) {
		if (is_dir($source)) {
			$result = true;
			$handle = opendir($source);
			while (false !== ($filename = readdir($handle))) {
				$fullname = $source . '/' . $filename;
				if (is_dir($fullname)) {
					if (($filename != '.') && ($filename != '..')) {
						$result = $result && deleteDirectory($fullname);
					}
				} else {
					if (file_exists($fullname)) {
						chmod($fullname, 0777);
						$result = $result && unlink($fullname);
					}
				}
			}
			closedir($handle);
			$result = $result && rmdir($source);
			return $result;
		}
		return false;
	}

	/**
	 * Return URL of current admin page
	 *
	 * @return string current URL
	 * @author Ozh
	 * @since 1.3
	 *
	 * @param string $source the script file
	 */
	function currentRelativeURL() {
		$source = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']);
		$source = str_replace(CORE_SERVERPATH, '', $source);
		$source = getAdminLink($source);
		if (empty($_GET)) {
			$q = '';
		} else {
			$q = '?' . http_build_query($_GET);
		}
		return pathurlencode($source) . $q;
	}

	/**
	 * Returns an array of the names of the parents of the current album.
	 *
	 * @param object $album optional album object to use inseted of the current album
	 * @return array
	 */
	function getParentAlbumsAdmin($album) {
		$parents = array();
		while (!is_null($album = $album->getParent())) {
			array_unshift($parents, $album);
		}
		return $parents;
	}

	function getAlbumBreadcrumbAdmin($album) {
		$link = '';
		$parents = getParentAlbumsAdmin($album);
		foreach ($parents as $parent) {
			$link .= "<a href='" . getAdminLink('admin-tabs/edit.php') . '?page=edit&amp;album=' . pathurlencode($parent->name) . "'>" . basename($parent->name) . "</a>/";
		}
		return $link;
	}

	/**
	 * Outputs the rights checkbox table for admin
	 *
	 * @param $id int record id for the save
	 * @param string $background background color
	 * @param string $alterrights are the items changeable
	 * @param bit $rights rights of the admin
	 */
	function printAdminRightsTable($id, $background, $alterrights, $rights) {
		$rightslist = sortMultiArray(npg_Authority::getRights(), array('sort' => false, 'value' => false));
		$element = 3;
		$activeset = false;
		$format = 'user[%2$s][%1$s]';
		?>
		<div class="box-rights rights_stuff">
			<div>
				<span class="bold">
					<?php echo gettext("Rights:"); ?>
				</span>
				<span style="float: right; padding-right: 12px;">
					<label title="<?php echo gettext('check/uncheck all'); ?>">
						<input type="checkbox" name="all_<?php echo $id; ?>" id="all-<?php echo $id; ?>" class="user-<?php echo $id; ?>" value="<?php echo $rightslist['ADMIN_RIGHTS']['value']; ?>"<?php
						if ($rights & $rightslist['ADMIN_RIGHTS']['value'])
							echo ' checked="checked"';
						echo $alterrights;
						?> onclick="$('.user-<?php echo $id; ?>').prop('checked', $('#all-<?php echo $id; ?>').prop('checked'));"/>
									 <?php echo gettext('All rights'); ?>
					</label>
				</span>
			</div>
			<input type="hidden" name="<?php printf($format, 'rightsenabled', $id); ?>" class="user-<?php echo $id; ?>" value="1" checked="checked" <?php echo $alterrights; ?> />

			<?php
			foreach ($rightslist as $rightselement => $right) {
				if (!empty($right['set'])) {
					if ($right['display'] && (($right['set'] != gettext('Pages') && $right['set'] != gettext('News')) || class_exists('CMS'))) {
						if ($activeset != $right['set']) {
							if ($activeset) {
								?>
							</fieldset>
							<?php
						}
						$activeset = $right['set'];
						?>
						<fieldset><legend><?php echo $activeset; ?></legend>
							<?php
						}
						?>

						<label style="padding-right: 15px;" title="<?php echo html_encode(get_language_string($right['hint'])); ?>">
							<input type="checkbox" name="<?php printf($format, $rightselement, $id); ?>" id="<?php echo $rightselement . '-' . $id; ?>" class="user-<?php echo $id; ?>" value="<?php echo $right['value']; ?>"<?php
							if ($rights & $right['value'])
								echo ' checked="checked"';
							echo $alterrights;
							?> />
										 <?php echo $right['name']; ?>
						</label>
						<?php
					}
				}
			}
			?>
		</fieldset>
	</div>
	<?php
}

/**
 * Creates the managed album table for Admin
 *
 * @param string $type the kind of list
 * @param array $objlist list of objects
 * @param string $alterrights are the items changable
 * @param object $userobj the user
 * @param int $prefix the admin row
 * @param string $kind user, group, or template
 * @param array $flat items to be flagged with an asterix
 */
function printManagedObjects($type, $objlist, $alterrights, $userobj, $prefix_id, $kind, $flag) {
	$rest = $extra = $extra2 = array();
	$rights = $userobj->getRights();
	$full = $userobj->getObjects();

	$legend = '';

	switch ($type) {
		case 'albums':
			if ($rights & (MANAGE_ALL_ALBUM_RIGHTS | ADMIN_RIGHTS)) {
				$cv = $objlist;
				$alterrights = ' disabled="disabled"';
			} else {
				$cv = $extra = $extra2 = array();
				if (!empty($flag)) {
					$legend .= '* ' . gettext('Primary album') . ' ';
				}
				$legend .= PENCIL_ICON . ' ' . gettext('edit') . ' ';
				if ($rights & UPLOAD_RIGHTS)
					$legend .= ARROW_UP_GREEN . ' ' . gettext('upload') . ' ';
				if (!($rights & VIEW_UNPUBLISHED_RIGHTS))
					$legend .= EXCLAMATION_RED . ' ' . gettext('view unpublished');
				foreach ($full as $item) {
					if ($item['type'] == 'albums') {
						if (in_array($item['data'], $flag)) {
							$note = '*';
						} else {
							$note = '';
						}
						$cv[$item['name'] . $note] = $item['data'];
						$extra[$item['data']][] = array('name' => 'edit', 'value' => MANAGED_OBJECT_RIGHTS_EDIT, 'display' => PENCIL_ICON, 'checked' => $item['edit'] & MANAGED_OBJECT_RIGHTS_EDIT);
						if (($rights & UPLOAD_RIGHTS)) {
							if (hasDynamicAlbumSuffix($item['data']) && !is_dir(ALBUM_FOLDER_SERVERPATH . $item['data'])) {
								$extra[$item['data']][] = array('name' => 'upload', 'value' => MANAGED_OBJECT_RIGHTS_UPLOAD, 'display' => ARROW_UP_GRAY, 'checked' => 0, 'disable' => true);
							} else {
								$extra[$item['data']][] = array('name' => 'upload', 'value' => MANAGED_OBJECT_RIGHTS_UPLOAD, 'display' => ARROW_UP_GREEN, 'checked' => $item['edit'] & MANAGED_OBJECT_RIGHTS_UPLOAD);
							}
						}
						if (!($rights & VIEW_UNPUBLISHED_RIGHTS)) {
							$extra[$item['data']][] = array('name' => 'view', 'value' => MANAGED_OBJECT_RIGHTS_VIEW, 'display' => EXCLAMATION_RED, 'checked' => $item['edit'] & MANAGED_OBJECT_RIGHTS_VIEW);
						}
					}
				}
				$rest = array_diff($objlist, $cv);
				foreach ($rest as $unmanaged) {
					$extra2[$unmanaged][] = array('name' => 'edit', 'value' => MANAGED_OBJECT_RIGHTS_EDIT, 'display' => PENCIL_ICON, 'checked' => 1);
					if (($rights & UPLOAD_RIGHTS)) {
						if (hasDynamicAlbumSuffix($unmanaged) && !is_dir(ALBUM_FOLDER_SERVERPATH . $unmanaged)) {
							$extra2[$unmanaged][] = array('name' => 'upload', 'value' => MANAGED_OBJECT_RIGHTS_UPLOAD, 'display' => ARROW_UP_GRAY, 'checked' => 0, 'disable' => true);
						} else {
							$extra2[$unmanaged][] = array('name' => 'upload', 'value' => MANAGED_OBJECT_RIGHTS_UPLOAD, 'display' => ARROW_UP_GREEN, 'checked' => 1);
						}
					}
					if (!($rights & VIEW_UNPUBLISHED_RIGHTS)) {
						$extra2[$unmanaged][] = array('name' => 'view', 'value' => MANAGED_OBJECT_RIGHTS_VIEW, 'display' => EXCLAMATION_RED, 'checked' => 1);
					}
				}
			}
			$text = gettext("Managed albums:");
			$simplename = $objectname = gettext('Albums');
			break;
		case 'news_categories':
			if ($rights & (MANAGE_ALL_NEWS_RIGHTS | ADMIN_RIGHTS)) {
				$cv = $objlist;
				$rest = array();
				$alterrights = ' disabled="disabled"';
			} else {
				$cv = $extra = $extra2 = array();
				$legend = PENCIL_ICON . ' ' . gettext('edit') . ' ' . EXCLAMATION_RED . ' ' . gettext('view unpublished');

				foreach ($full as $item) {
					if ($item['type'] == 'news_categories') {
						$cv[$item['name']] = $item['data'];
						$extra[$item['data']][] = array('name' => 'edit', 'value' => MANAGED_OBJECT_RIGHTS_EDIT, 'display' => PENCIL_ICON, 'checked' => $item['edit'] & MANAGED_OBJECT_RIGHTS_EDIT);
						$extra[$item['data']][] = array('name' => 'view', 'value' => MANAGED_OBJECT_RIGHTS_VIEW, 'display' => EXCLAMATION_RED, 'checked' => $item['edit'] & MANAGED_OBJECT_RIGHTS_VIEW);
					}
				}
				$rest = array_diff($objlist, $cv);
				foreach ($rest as $unmanaged) {
					$extra2[$unmanaged][] = array('name' => 'edit', 'value' => MANAGED_OBJECT_RIGHTS_EDIT, 'display' => PENCIL_ICON, 'checked' => 1);
					$extra2[$unmanaged][] = array('name' => 'view', 'value' => MANAGED_OBJECT_RIGHTS_VIEW, 'display' => EXCLAMATION_RED, 'checked' => 1);
				}
			}
			$text = gettext("Managed news categories:");
			$simplename = gettext('News');
			$objectname = gettext('News categories');
			break;
		case 'pages':
			if ($rights & (MANAGE_ALL_PAGES_RIGHTS | ADMIN_RIGHTS)) {
				$cv = $objlist;
				$rest = array();
				$alterrights = ' disabled="disabled"';
			} else {
				$cv = $extra = $extra2 = array();
				$legend = PENCIL_ICON . ' ' . gettext('edit') . ' ' . EXCLAMATION_RED . ' ' . gettext('view unpublished');
				foreach ($full as $item) {
					if ($item['type'] == 'pages') {
						$cv[$item['name']] = $item['data'];
						$extra[$item['data']][] = array('name' => 'edit', 'value' => MANAGED_OBJECT_RIGHTS_EDIT, 'display' => PENCIL_ICON, 'checked' => $item['edit'] & MANAGED_OBJECT_RIGHTS_EDIT);
						$extra[$item['data']][] = array('name' => 'view', 'value' => MANAGED_OBJECT_RIGHTS_VIEW, 'display' => EXCLAMATION_RED, 'checked' => $item['edit'] & MANAGED_OBJECT_RIGHTS_VIEW);
					}
				}
				$rest = array_diff($objlist, $cv);
				foreach ($rest as $unmanaged) {
					$extra2[$unmanaged][] = array('name' => 'edit', 'value' => MANAGED_OBJECT_RIGHTS_EDIT, 'display' => PENCIL_ICON, 'checked' => 1);
					$extra2[$unmanaged][] = array('name' => 'view', 'value' => MANAGED_OBJECT_RIGHTS_VIEW, 'display' => EXCLAMATION_RED, 'checked' => 1);
				}
			}
			$text = gettext("Managed pages:");
			$simplename = $objectname = gettext('Pages');

			break;
	}
	$prefix = 'managed_' . $type . '_list_' . $prefix_id . '_';
	if (empty($alterrights)) {
		$hint = sprintf(gettext('Select one or more %1$s for the %2$s to manage.'), $simplename, $kind) . ' ';
		if ($kind == gettext('user')) {
			$hint .= sprintf(gettext('Users with "Admin" or "Manage all %1$s" rights can manage all %2$s. All others may manage only those that are selected.'), $simplename, $objectname);
		}
	} else {
		$hint = sprintf(gettext('You may manage these %s subject to the above rights.'), $simplename);
	}
	if (count($cv) > 0) {
		$itemcount = ' (' . count($cv) . ')';
	} else {
		$itemcount = '';
	}

	if (empty($alterrights) && (!empty($rest) || !empty($cv))) {
		?>
		<div class="box-albums-unpadded objects_stuff">
			<h2 class="h2_bordered_albums">
				<a onclick="$('#<?php echo $prefix ?>').toggle();" title="<?php echo html_encode($hint); ?>" ><?php echo $text . $itemcount; ?></a>
			</h2>
			<div id="<?php echo $prefix ?>" style="display:none;">
				<ul class="albumchecklist">
					<?php
					generateUnorderedListFromArray($cv, $cv, 'user[' . $prefix_id . '][managed][' . $type . ']', $alterrights, true, true, 'user-' . $prefix_id, $extra, 2);
					if (empty($alterrights)) {
						generateUnorderedListFromArray(array(), $rest, 'user[' . $prefix_id . '][managed][' . $type . ']', $alterrights, true, true, 'user-' . $prefix_id, $extra2, 2);
					}
					?>
				</ul>
				<span class="floatright"><?php echo str_replace('font_icon', 'font_icon_basic', $legend); ?>&nbsp;&nbsp;&nbsp;&nbsp;</span>
				<br class="clearall" />
			</div>
		</div>
		<?php
	}
}

function displayRights($his_rights) {
	$display = [];
	$rightsList = npg_Authority::getRights();
	foreach ($rightsList as $key => $right) {
		if ($his_rights & $right['value']) {
			$display[] = $key;
		}
	}
	return $display;
}

/**
 * processes the post of administrator rights
 *
 * @param int $i the admin row number
 * @return bit
 */
function processRights($i) {
	$userdata = $_POST['user'][$i];
	if (isset($userdata['confirmed'])) {
		$rights = NO_RIGHTS;
	} else {
		$rights = 0;
	}
	foreach (npg_Authority::getRights() as $name => $right) {
		if (isset($userdata[$name])) {
			$rights = $rights | $right['value'] | NO_RIGHTS;
		}
	}

	if (($rights & ~HIDDEN_RIGHTS) == (ALL_RIGHTS & ~HIDDEN_RIGHTS)) {
		$rights = $rights | ADMIN_RIGHTS;
	}

	if ($rights & MANAGE_ALL_ALBUM_RIGHTS) { // these are lock-step linked!
		$rights = $rights | ALL_ALBUMS_RIGHTS | ALBUM_RIGHTS;
	}
	if ($rights & MANAGE_ALL_NEWS_RIGHTS) { // these are lock-step linked!
		$rights = $rights | ALL_NEWS_RIGHTS | ZENPAGE_NEWS_RIGHTS;
	}
	if ($rights & MANAGE_ALL_PAGES_RIGHTS) { // these are lock-step linked!
		$rights = $rights | ALL_PAGES_RIGHTS | ZENPAGE_PAGES_RIGHTS;
	}
	return $rights;
}

/**
 * Compares two lists of objects
 *
 * @param type $objectsA
 * @param type $objectsB
 * @return boolean true if they are the same list
 */
function compareObjects($objectsA, $objectsB) {
	if (is_array($objectsA) & is_array($objectsB)) {
		if (count($objectsA) == count($objectsB)) {
			$objectsA = sortMultiArray($objectsA, array('type' => false, 'data' => false, 'name' => false), true, false, false);
			$objectsB = sortMultiArray($objectsB, array('type' => false, 'data' => false, 'name' => false), true, false, false);
			return $objectsA == $objectsB;
		}
	}

	return false;
}

function processManagedObjects($i, &$rights) {
	$objects = array();

	$albums = array();
	$pages = array();
	$news_categories = array();

	if (isset($_POST['user'][$i]['managed'])) {
		$managedlist = $_POST['user'][$i]['managed'];
		foreach (array('albums', 'pages', 'news_categories') as $class) {
			$container = array();
			if (isset($managedlist[$class])) {
				foreach ($managedlist[$class] as $postkey => $managed) {
					if (isset($managed['checked'])) {
						$key = postIndexDecode($postkey);

						$container[$key] = array('data' => $key, 'name' => $managed['checked'], 'type' => $class, 'edit' => MANAGED_OBJECT_MEMBER);
						if (array_key_exists('edit', $managed)) {
							$container[$key]['edit'] = $container[$key]['edit'] | MANAGED_OBJECT_RIGHTS_EDIT;
						}
						if (array_key_exists('upload', $managed)) {
							$container[$key]['edit'] = $container[$key]['edit'] | MANAGED_OBJECT_RIGHTS_UPLOAD;
						}
						if (array_key_exists('view', $managed)) {
							$container[$key]['edit'] = $container[$key]['edit'] | MANAGED_OBJECT_RIGHTS_VIEW;
						}
					}
				}
			}

			switch ($class) {
				case 'albums':
					$albums = $container;
					break;
				case 'pages':
					$pages = $container;
					break;
				case 'news_categories':
					$news_categories = $container;
					break;
			}
		}

		foreach ($albums as $key => $analbum) {
			unset($albums[$key]);
			$albums[] = $analbum;
		}
		if (empty($albums)) {
			if (!($rights & MANAGE_ALL_ALBUM_RIGHTS)) {
				$rights = $rights & ~ALBUM_RIGHTS;
			}
		} else {
			$rights = $rights | ALBUM_RIGHTS;
			if ($rights & (MANAGE_ALL_ALBUM_RIGHTS | ADMIN_RIGHTS)) {
				$albums = array();
			}
		}
		if (empty($pages)) {
			if (!($rights & MANAGE_ALL_PAGES_RIGHTS)) {
				$rights = $rights & ~ZENPAGE_PAGES_RIGHTS;
			}
		} else {
			$rights = $rights | ZENPAGE_PAGES_RIGHTS;
			if ($rights & (MANAGE_ALL_PAGES_RIGHTS | ADMIN_RIGHTS)) {
				$pages = array();
			}
		}

		if (empty($news_categories)) {
			if (!($rights & MANAGE_ALL_NEWS_RIGHTS)) {
				$rights = $rights & ~ZENPAGE_NEWS_RIGHTS;
			}
		} else {
			$rights = $rights | ZENPAGE_NEWS_RIGHTS;
			if ($rights & (MANAGE_ALL_NEWS_RIGHTS | ADMIN_RIGHTS)) {
				$news_categories = array();
			}
		}

		$objects = array_merge($albums, $pages, $news_categories);
	}
	return $objects;
}

/**
 * Returns the value of a checkbox form item
 *
 * @param string $id the $_REQUEST index
 * @return int (0 or 1)
 */
function getCheckboxState($id) {
	if (isset($_REQUEST[$id]))
		return 1;
	else
		return 0;
}

/**
 * Returns an array of "standard" theme scripts. This list is
 * normally used to exclude these scripts form various option selectors.
 *
 * @param array $optional set to override register and contact or to add to the list
 *
 * @return array
 */
function standardScripts($optional = array('register', 'contact')) {
	$standardlist = array_merge($optional, array(
			'404',
			'album',
			'archive',
			'favorites',
			'footer',
			'functions',
			'gallery',
			'header',
			'image',
			'index',
			'password',
			'slideshow',
			'search',
			'sidebar',
			'summary',
			'theme_description',
			'themeoptions'
	));
	if (class_exists('CMS')) {
		$standardlist = array_merge($standardlist, array(
				'news',
				'pages'
		));
	}
	return $standardlist;
}

/**
 * Returns a merged list of available watermarks
 *
 * @return array
 */
function getWatermarks() {
	$list = array();
	$curdir = getcwd();
	chdir($basepath = CORE_SERVERPATH . 'watermarks/');
	$filelist = safe_glob('*.png');
	foreach ($filelist as $file) {
		$list[filesystemToInternal(substr(basename($file), 0, -4))] = $basepath . $file;
	}
	$basepath = USER_PLUGIN_SERVERPATH . 'watermarks/';
	if (is_dir($basepath)) {
		chdir($basepath);
		$filelist = safe_glob('*.png');
		foreach ($filelist as $file) {
			$list[filesystemToInternal(substr(basename($file), 0, -4))] = $basepath . $file;
		}
	}
	chdir($curdir);
	$watermarks = array_keys($list);
	return $watermarks;
}

/**
 * Processes the serialized array from tree sort.
 * Returns an array in the form [$id=>array(sort orders), $id=>array(sort orders),...]
 *
 * @param $orderstr the serialzied tree sort order
 * @return array
 */
function processOrder($orderstr) {
	$order = $result = array();
	parse_str($orderstr, $order);
	$order = array_shift($order);

	$parents = $curorder = array();
	$curowner = '';
	foreach ($order as $id => $parent) { // get the root elements
		if ($parent != $curowner) {
			if (($key = array_search($parent, $parents)) === false) { //	a child
				array_push($parents, $parent);
				array_push($curorder, -1);
			} else { //	roll back to parent
				$parents = array_slice($parents, 0, $key + 1);
				$curorder = array_slice($curorder, 0, $key + 1);
			}
		}
		$l = count($curorder) - 1;
		$curorder[$l] = sprintf('%03u', $curorder[$l] + 1);
		$result[$id] = $curorder;
	}
	return $result;
}

/**
 * POST handler for album tree sorts
 *
 * @param int $parentid id of owning album
 *
 */
function postAlbumSort($parentid) {
	if (isset($_POST['order']) && !empty($_POST['order'])) {
		$order = processOrder(sanitize($_POST['order']));
		$sortToID = array();
		foreach ($order as $id => $orderlist) {
			$id = (int) str_replace('id_', '', $id);
			$sortToID[implode('-', $orderlist)] = $id;
		}
		foreach ($order as $item => $orderlist) {
			$item = (int) str_replace('id_', '', $item);
			$currentalbum = query_single_row('SELECT `parentid`, `folder` FROM ' . prefix('albums') . ' WHERE `id`=' . $item);
			$sortorder = array_pop($orderlist);
			if (count($orderlist) > 0) {
				$newparent = $sortToID[implode('-', $orderlist)];
			} else {
				$newparent = (int) $parentid;
			}
			if ($newparent == $currentalbum['parentid']) {
				$sql = 'UPDATE ' . prefix('albums') . ' SET `sort_order`=' . db_quote(sprintf('%03u', $sortorder)) . ' WHERE `id`=' . $item;
				query($sql);
			} else { // have to do a move
				$albumname = $currentalbum['folder'];
				$album = newAlbum($albumname);
				if (strpos($albumname, '/') !== false) {
					$albumname = basename($albumname);
				}
				if (is_null($newparent)) {
					$dest = $albumname;
				} else {
					$parent = query_single_row('SELECT `folder` FROM ' . prefix('albums') . ' WHERE `id`=' . $newparent);
					$dest = $parent['folder'] . '/' . $albumname;
				}
				if ($e = $album->move($dest)) {
					return "&mcrerr=" . $e;
				} else {
					$album->setSortOrder(sprintf('%03u', $sortorder));
					$album->save();
				}
			}
		}
		return true;
	}
	return false;
}

/**
 * Prints the sortable nested albums list
 * returns true if nesting levels exceede the database container
 *
 * @param array $pages The array containing all pages
 * @param bool $show_thumb set false to use thumb standin image.
 * @param object $owner the album object of the owner or NULL for the gallery
 *
 * @return bool
 */
function printNestedAlbumsList($albums, $show_thumb, $owner) {
	$indent = 1;
	$open = array(1 => 0);
	$rslt = false;
	foreach ($albums as $album) {
		$order = $album['sort_order'];
		$level = max(1, count($order));
		if ($toodeep = $level > 1 && $order[$level - 1] === '') {
			$rslt = true;
		}
		if ($level > $indent) {
			echo "\n" . str_pad("\t", $indent, "\t") . "<ul class=\"page-list\">\n";
			$indent++;
			$open[$indent] = 0;
		} else if ($level < $indent) {
			while ($indent > $level) {
				$open[$indent]--;
				$indent--;
				echo "</li>\n" . str_pad("\t", $indent, "\t") . "</ul>\n";
			}
		} else { // indent == level
			if ($open[$indent]) {
				echo str_pad("\t", $indent, "\t") . "</li>\n";
				$open[$indent]--;
			} else {
				echo "\n";
			}
		}
		if ($open[$indent]) {
			echo str_pad("\t", $indent, "\t") . "</li>\n";
			$open[$indent]--;
		}
		$albumobj = newAlbum($album['name']);
		if ($albumobj->isDynamic()) {
			$nonest = ' class="no-nest"';
		} else {
			$nonest = '';
		}
		echo str_pad("\t", $indent - 1, "\t") . "<li id=\"id_" . $albumobj->getID() . "\"$nonest >";
		printAlbumEditRow($albumobj, $show_thumb, $owner, $rslt);
		$open[$indent]++;
	}
	while ($indent > 1) {
		echo "</li>\n";
		$open[$indent]--;
		$indent--;
		echo str_pad("\t", $indent, "\t") . "</ul>";
	}
	if ($open[$indent]) {
		echo "</li>\n";
	} else {
		echo "\n";
	}
	return $rslt;
}

function printNestedImageList($albums, $show_thumb, $owner) {

	$indent = 1;
	$open = array(1 => 0);
	$rslt = false;
	foreach ($albums as $album) {
		$order = $album['sort_order'];
		$level = max(1, count($order));

		if ($level > $indent) {
			echo "\n" . str_pad("\t", $indent, "\t") . "<ul class=\"page-list\">\n";
			$indent++;
			$open[$indent] = 0;
		} else if ($level < $indent) {
			while ($indent > $level) {
				$open[$indent]--;
				$indent--;
				echo "</li>\n" . str_pad("\t", $indent, "\t") . "</ul>\n";
			}
		} else { // indent == level
			if ($open[$indent]) {
				echo str_pad("\t", $indent, "\t") . "</li>\n";
				$open[$indent]--;
			} else {
				echo "\n";
			}
		}
		if ($open[$indent]) {
			echo str_pad("\t", $indent, "\t") . "</li>\n";
			$open[$indent]--;
		}
		$albumobj = newAlbum($album['name']);
		if ($albumobj->isDynamic()) {
			$nonest = ' class="no-nest"';
		} else {
			$nonest = '';
		}
		echo str_pad("\t", $indent - 1, "\t") . "<li id=\"id_" . $albumobj->getID() . "\"$nonest >";
		printImageEditRow($albumobj, $show_thumb, $owner, $album['image_count']);
		$open[$indent]++;
	}
	while ($indent > 1) {
		echo "</li>\n";
		$open[$indent]--;
		$indent--;
		echo str_pad("\t", $indent, "\t") . "</ul>";
	}
	if ($open[$indent]) {
		echo "</li>\n";
	} else {
		echo "\n";
	}
}

/**
 * Prints the dropdown menu for the nesting level depth for the album sorting
 *
 */
function printEditDropdown($subtab, $nestinglevels, $nesting, $query = NULL) {
	$page = getAdminLink('admin-tabs/edit.php');
	switch ($subtab) {
		case '':
			$link = '?selection=';
			break;
		case 'subalbuminfo':
			$link = '?page=edit&amp;album=' . html_encode($_GET['album']) . '&amp;tab=subalbuminfo&amp;selection=';
			break;
		case 'imageinfo':
			if (isset($_GET['tagsort'])) {
				$tagsort = '&tagsort=' . sanitize($_GET['tagsort']);
			} else {
				$tagsort = '';
			}
			$link = '?page=edit&amp;album=' . html_encode($_GET['album']) . '&amp;tab=imageinfo' . html_encode($tagsort) . '&amp;selection=';
			break;
		case 'userinfo':
			$page = getAdminLink('admin-tabs/users.php');
			$link = '?page=admin&amp;tab=users&amp;selection=';
			break;
		case 'plugininfo':
			$page = getAdminLink('admin-tabs/plugins.php');
			$link = '?page=plugins&amp;selection=';
			break;
		case 'pluginOptionInfo':
			$page = getAdminLink('admin-tabs/options.php');
			$link = '?page=options&amp;selection=';
			break;
		case 'groupinfo':
			$page = getAdminLink(PLUGIN_FOLDER . '/user_groups/user_groups-tab.php');
			$link = '?page=admin&amp;selection=';
			break;
	}
	?>
	<form name="AutoListBox2" style="float: right;padding-right: 14px;" action="#" >
		<select name="ListBoxURL" size="1" onchange="npg_gotoLink(this.form);">
			<?php
			$highest = count($nestinglevels) - 1;
			foreach ($nestinglevels as $key => $level) {
				if ($nesting == $level || $key == $highest) {
					$selected = 'selected="selected"';
					$highest = -1;
				} else {
					$selected = "";
				}
				echo '<option ' . $selected . ' value="' . $page . $link . $level . $query . '">';
				switch ($subtab) {
					case '':
					case 'subalbuminfo':
						printf(ngettext('Show %u album level', 'Show %u album levels', $level), $level);
						break;
					case 'imageinfo':
						printf(ngettext('%u image per page', '%u images per page', $level), $level);
						break;
					case 'userinfo':
						printf(ngettext('%u user per page', '%u users per page', $level), $level);
						break;
					case 'pluginOptionInfo':
					case 'plugininfo':
						printf(ngettext('%u plugin per page', '%u plugins per page', $level), $level);
						break;
					case 'groupinfo':
						$which = str_replace('&amp;tab=', '', $query);
						switch ($which) {
							case 'assignment':
								printf(ngettext('%u user per page', '%u users per page', $level), $level);
								break;
							case 'group':
								printf(ngettext('%u group per page', '%u groups per page', $level), $level);
								break;
							case 'template':
								printf(ngettext('%u template per page', '%u templates per page', $level), $level);
								break;
						}
						break;
				}
				echo '</option>';
			}
			?>
		</select>
	</form>
	<?php
}

function processEditSelection($subtab) {
	global $subalbum_nesting, $album_nesting, $imagesTab_imageCount;
	if (isset($_GET['selection'])) {
		switch ($subtab) {
			case '':
				$album_nesting = max(1, sanitize_numeric($_GET['selection']));
				setNPGCookie('album_nesting', $album_nesting, 3600 * 24 * 365 * 10);
				break;
			case 'subalbuminfo':
				$subalbum_nesting = max(1, sanitize_numeric($_GET['selection']));
				setNPGCookie('subalbum_nesting', $subalbum_nesting, 3600 * 24 * 365 * 10);
				break;
			case 'imageinfo':
				$imagesTab_imageCount = max(ADMIN_IMAGES_STEP, sanitize_numeric($_GET['selection']));
				setNPGCookie('imagesTab_imageCount', $imagesTab_imageCount, 3600 * 24 * 365 * 10);
				break;
		}
	} else {
		switch ($subtab) {
			case '':
				$count = getNPGCookie('album_nesting');
				if ($count)
					$album_nesting = $count;
				break;
			case 'subalbuminfo':
				$count = getNPGCookie('subalbum_nesting');
				if ($count)
					$subalbum_nesting = $count;
				break;
			case 'imageinfo':
				$count = getNPGCookie('imagesTab_imageCount');
				if ($count)
					$imagesTab_imageCount = $count;
				break;
		}
	}
}

/**
 * Edit tab bulk actions drop-down
 * @param array $checkarray the list of actions
 * @param bool $checkAll set true to include check all box
 */
function printBulkActions($checkarray, $checkAll = false) {
	$customInfo = $colorboxBookmark = array();

	foreach ($checkarray as $key => $value) {
		if (is_array($value)) {
			$checkarray[$key] = $value['name'];
			switch ($action = $value['action']) {
				case 'mass_customTextarea_data':
					$data['size'] = -1;
				case 'mass_customText_data':
					$customInfo[$value['name']] = $value;
					$action = 'mass_' . $value['name'] . '_data';
					break;
			}
			$colorboxBookmark[$value['name']] = $action;
		}
	}

	if (!empty($colorboxBookmark)) {
		?>
		<script>
			//<!-- <![CDATA[
			function checkFor(obj) {
				var sel = obj.options[obj.selectedIndex].value;
				var mark;
				switch (sel) {
		<?php
		foreach ($colorboxBookmark as $key => $mark) {
			?>
					case '<?php echo $key; ?>':
					mark = '<?php echo $mark; ?>';
									break;
			<?php
		}
		?>
				default:
				mark = false;
								break;
			}
			if (mark) {
				$.colorbox({
					href: '#' + mark,
					inline: true,
					open: true,
					close: '<?php echo gettext("ok"); ?>'
				});
				}
			}

		</script>
		<?php
	}
	?>
	<span style="float:right">
		<select class="ignoredirty" name="checkallaction" id="checkallaction" size="1" onchange="checkFor(this);" >
			<?php generateListFromArray(array('noaction'), $checkarray, false, true); ?>
		</select>
		<?php
		if ($checkAll) {
			?>
			<br />
			<label>
				<span style="float:right">
					<?php echo gettext("Check All"); ?>
					<input class="ignoredirty" type="checkbox" name="allbox" id="allbox" onclick="checkAll(this.form, 'ids[]', this.checked);" />
			</label>
		</span>
		<?php
	}
	?>
	</span>
	<?php
	foreach ($customInfo as $key => $data) {
		?>
		<div id="mass_<?php echo $key; ?>" style="display:none;
				 ">
			<div id="mass_<?php echo $key; ?>_data">
				<?php
				printf('Value for %s:', $data['desc']);
				if ($data['action'] == 'mass_customText_data') {
					if (isset($data['size']) && $data['size'] >= 0) {
						$size = max(5, min($data['size'], 200));
					} else {
						$size = 100;
					}
					?>
					<input type="text" name="<?php echo $key; ?>" size="<?php echo $size; ?>" value="">
					<?php
				} else {
					?>
					<textarea name="<?php echo $key; ?>" cols="<?php echo TEXTAREA_COLUMNS; ?>"	style="width: 320px" rows="6"></textarea>
					<?php
				}
				?>
			</div>
		</div>
		<?php
	}

	if (in_array('mass_tags_data', $colorboxBookmark)) {
		?>
		<div id="mass_tags" style="display:none;">
			<div id="mass_tags_data">
				<?php
				$tagsort = 'alpha';
				tagSelector(NULL, 'mass_tags_', false, $tagsort, true, false, 'checkTagsAuto ignoredirty');
				?>
			</div>
		</div>
		<?php
	}
	if (in_array('mass_cats_data', $colorboxBookmark)) {
		?>
		<div id="mass_cats" style="display:none;">
			<div id="mass_cats_data">
				<?php
				echo gettext('New categories:');
				?>
				<ul>
					<?php
					printNestedItemsList('cats-checkboxlist', '', 'all', 'ignoredirty');
					?>
				</ul>
			</div>
		</div>
		<?php
	}
	if ($whom = array_search('mass_owner_data', $colorboxBookmark)) {
		$what = array_search($whom, $checkarray);
		if ($what == gettext('Change author')) {
			$what = gettext('New author:');
			$rights = ZENPAGE_NEWS_RIGHTS | ZENPAGE_PAGES_RIGHTS;
		} else {
			$what = gettext('New owner:');
			$rights = UPLOAD_RIGHTS | ALBUM_RIGHTS;
		}
		?>
		<div id="mass_owner" style="display:none;">
			<div id="mass_owner_data">
				<?php echo $what; ?>
				<select class="ignoredirty" id="massownermenu" name="massownerselect" onchange="" size='1'>
					<?php
					echo admin_owner_list(NULL, $rights);
					?>
				</select>

			</div>
		</div>
		<?php
	}

	if (in_array('mass_movecopy_data', $colorboxBookmark)) {
		global $album;
		$bglevels = array('#fff', '#f8f8f8', '#efefef', '#e8e8e8', '#dfdfdf', '#d8d8d8', '#cfcfcf', '#c8c8c8');
		?>
		<div id="mass_movecopy_copy" style="display:none;">
			<div id="mass_movecopy_data">
				<input type="hidden" name="massfolder" value="<?php echo $album->name; ?>" />
				<?php
				echo gettext('Destination');
				?>
				<select class="ignoredirty" id="massalbumselectmenu" name="massalbumselect" onchange="">
					<?php
					foreach (mcr_albumlist() as $fullfolder => $albumtitle) {
						$singlefolder = $fullfolder;
						$saprefix = "";
						$salevel = 0;
						$selected = "";
						if ($album->name == $fullfolder) {
							$selected = " selected=\"selected\" ";
						}
						// Get rid of the slashes in the subalbum, while also making a subalbum prefix for the menu.
						while (strstr($singlefolder, '/') !== false) {
							$singlefolder = substr(strstr($singlefolder, '/'), 1);
							$saprefix = "&nbsp; &nbsp;&nbsp;" . $saprefix;
							$salevel++;
						}
						echo '<option value="' . $fullfolder . '"' . ($bglevels && $salevel > 0 ? ' style="background-color: ' . $bglevels[$salevel] . ';"' : '')
						. "$selected>" . $saprefix . $singlefolder . "</option>\n";
					}
					?>
				</select>
			</div>
		</div>
		<?php
	}
}

/**
 * Process the bulk tags
 *
 * @return array
 */
function bulkTags() {
	if (isset($_POST['tag_list_mass_tags_'])) {
		$tags = sanitize($_POST['tag_list_mass_tags_']);
	} else {
		$tags = array();
	}
	foreach ($tags as $key => $tag) {
		$tags[$key] = trim($tag);
	}
	$tags = array_unique($tags);
	return $tags;
}

/**
 * Processes the check box bulk actions for albums
 *
 */
function processAlbumBulkActions() {
	if (isset($_POST['ids'])) {
		$ids = sanitize($_POST['ids']);
		$action = sanitize($_POST['checkallaction']);
		$result = npgFilters::apply('processBulkAlbumsSave', NULL, $action);
		if ($action != 'noaction' && count($ids) > 0) {
			switch ($action) {
				case 'addtags' :
				case 'alltags':
					$tags = bulkTags();
					break;
				case 'changeowner':
					$newowner = sanitize($_POST['massownerselect']);
					break;
			}
			$fail = $action;
			foreach ($ids as $albumname) {
				$albumobj = newAlbum($albumname);
				if (is_null($result)) {
					switch ($action) {
						case 'deleteallalbum':
							$albumobj->remove();
							break;
						case 'showall':
							$albumobj->setShow(1);
							break;
						case 'hideall':
							$albumobj->setShow(0);
							break;
						case 'commentson':
							$albumobj->setCommentsAllowed(1);
							break;
						case 'commentsoff':
							$albumobj->setCommentsAllowed(0);
							break;
						case 'resethitcounter':
							$albumobj->set('hitcounter', 0);
							break;
						case 'addtags':
							addTags($tags, $albumobj);
							break;
						case 'cleartags':
							$albumobj->setTags(array());
							break;
						case 'alltags':
							$images = $albumobj->getImages();
							foreach ($images as $imagename) {
								$imageobj = newImage($albumobj, $imagename);
								addTags($tags, $imageobj);
								$imageobj->save();
							}
							break;
						case 'clearalltags':
							$images = $albumobj->getImages();
							foreach ($images as $imagename) {
								$imageobj = newImage($albumobj, $imagename);
								$imageobj->setTags(array());
								$imageobj->save();
							}
							break;
						case 'changeowner':
							$albumobj->setOwner($newowner);
							break;
						default:
							$fail = call_user_func($action, $albumobj);
							break;
					}
				} else {
					$albumobj->set($action, $result);
				}
				$albumobj->save();
			}
			return $fail;
		}
	}
	return false;
}

/**
 * Handles Image bulk actions
 * @param $album
 */
function processImageBulkActions($album) {
	$action = sanitize($_POST['checkallaction']);
	$result = npgFilters::apply('processBulkImageSave', NULL, $action, $album);

	$ids = sanitize($_POST['ids']);
	if ($action != 'noaction' && count($ids) > 0) {
		switch ($action) {
			case 'addtags':
				$tags = bulkTags();
				break;
			case 'moveimages':
			case 'copyimages':
				$dest = sanitize($_POST['massalbumselect']);
				$folder = sanitize($_POST['massfolder']);
				if (!$dest || $dest == $folder) {
					return "&mcrerr=2";
				}
				break;
			case 'changeowner':
				$newowner = sanitize($_POST['massownerselect']);
				break;
		}
		$fail = 0;
		foreach ($ids as $filename) {
			$imageobj = newImage($album, $filename);
			if (is_null($result)) {
				switch ($action) {
					case 'deleteall':
						$imageobj->remove();
						break;
					case 'showall':
						$imageobj->setShow(1);
						break;
					case 'hideall':
						$imageobj->setShow(0);
						break;
					case 'commentson':
						$imageobj->set('commentson', 1);
						break;
					case 'commentsoff':
						$imageobj->set('commentson', 0);
						break;
					case 'resethitcounter':
						$imageobj->set('hitcounter', 0);
						break;
					case 'addtags':
						addTags($tags, $imageobj);
						break;
					case 'cleartags':
						$imageobj->setTags(array());
						break;
					case 'copyimages':
						if ($e = $imageobj->copy($dest)) {
							$fail = "&mcrerr=" . $e;
						}
						break;
					case 'moveimages':
						if ($e = $imageobj->move($dest)) {
							$fail = "&mcrerr=" . $e;
						}
						break;
					case 'changeowner':
						$imageobj->setOwner($newowner);
						break;
					case 'refresh_metadata':
						$imageobj->updateMetaData(); // extract info from image
						$imageobj->updateDimensions(); // deal with rotation issues

						break;
					default:
						$fail = call_user_func($action, $imageobj);
						break;
				}
			} else {
				$imageobj->set($action, $result);
			}
			$imageobj->save();
		}
		return $fail;
	}
	return false;
}

/**
 * Processes the check box bulk actions for comments
 *
 */
function processCommentBulkActions() {
	if (isset($_POST['ids'])) { // these is actually the folder name here!
		$action = sanitize($_POST['checkallaction']);
		$result = npgFilters::apply('processBulkCommentSave', NULL, $action);
		if ($action != 'noaction') {
			$ids = sanitize($_POST['ids']);
			if (count($ids) > 0) {
				foreach ($ids as $id) {
					$comment = new Comment(sanitize_numeric($id));
					if (is_null($result)) {
						switch ($action) {
							case 'deleteall':
								$comment->remove();
								break;
							case 'spam':
								if (!$comment->getInModeration()) {
									$comment->setInModeration(1);
									npgFilters::apply('comment_disapprove', $comment);
								}
								break;
							case 'approve':
								if ($comment->getInModeration()) {
									$comment->setInModeration(0);
									npgFilters::apply('comment_approve', $comment);
								}
								break;
						}
					} else {
						$comment->set($action, $result);
					}
					$comment->save();
				}
				return $action;
			}
		}
	}
	return false;
}

/**
 * strips out tablerow stuff created by old edit_amin_custm_data plugins
 * replaces it with appropriate DIV structure
 *
 * @param string $custom the custom html from plugins
 * @return type
 */
function stripTableRows($custom) {
//remove the table row stuff since we are in a DIV and replace with user_right class DIVs
	$custom = preg_replace('~<tr[^>]*>~i', '', $custom);
	$custom = preg_replace('~<td[^>]*>~i', 'div class="user_right">', $custom);
	$custom = preg_replace('~</td[^>]*>~i', '</div>', $custom);
	$custom = preg_replace('~</tr[^>]*>~i', '<br class="clearall" />', $custom);
	return $custom;
}

/**
 * Codeblock tabs JavaScript code
 *
 */
function codeblocktabsJS() {
	?>
	<script charset="utf-8">

		$(function () {
			var tabContainers = $('div.tabs > div');
			$('.first').addClass('selected');
		});
		function cbclick(num, id) {
			$('.cbx-' + id).hide();
			$('#cb' + num + '-' + id).show();
			$('.cbt-' + id).removeClass('selected');
			$('#cbt' + num + '-' + id).addClass('selected');
		}

		function cbadd(id, offset) {
			var num = $('#cbu-' + id + ' li').length - offset;
			$('li:last', $('#cbu-' + id)).remove();
			$('#cbu-' + id).append('<li><a class="cbt-' + id + '" id="cbt' + num + '-' + id + '" onclick="cbclick(' + num + ',' + id + ');" title="' + '<?php echo gettext('codeblock %u'); ?>'.replace(/%u/, num) + '">&nbsp;&nbsp;' + num + '&nbsp;&nbsp;</a></li>');
			$('#cbu-' + id).append('<li><a id="cbp-' + id + '" onclick="cbadd(' + id + ',' + offset + ');" title="<?php echo gettext('add codeblock'); ?>">&nbsp;&nbsp;+&nbsp;&nbsp;</a></li>');
			$('#cbd-' + id).append('<div class="cbx-' + id + '" id="cb' + num + '-' + id + '" style="display:none">' +
							'<textarea name="codeblock' + num + '-' + id + '" class="codeblock" id="codeblock' + num + '-' + id + '" rows="40" cols="60"></textarea>' +
							'</div>');
			cbclick(num, id);
		}

	</script>
	<?php
}

/**
 *
 * prints codeblock edit boxes
 * @param object $obj
 * @param int $id
 */
function printCodeblockEdit($obj, $id, $hint = TRUE) {
	$codeblock = getSerializedArray($obj->getCodeblock());
	$keys = array_keys($codeblock);
	array_push($keys, 1);
	$codeblockCount = max($keys) + 1;

	if (array_key_exists(0, $codeblock) && !empty($codeblock)) {
		$start = 0;
	} else {
		$start = (int) getOption('codeblock_first_tab');
	}
	if (isImageClass($obj)) {
		$script = 'image.php';
	} else if (isAlbumClass($obj)) {
		$script = 'album.php';
	} else { //	news and pages
		$script = $obj->table . '.php';
	}
	$hintText = sprintf(gettext('To display a codeblock place a function call on <code>printCodeBlocks(</code><em>block number</em><code>)</code> at the appropriate place in your <em>%1$s</em> script.'), $script);
	if ($hint) {
		?>

		<span class="info_info floatright">
			<?php echo INFORMATION_BLUE; ?>
			<div class="option_desc_hidden">
				<?php echo $hintText ?>
			</div>
		</span>
		<?php
	}
	?>
	<div id="cbd-<?php echo $id; ?>" class="tabs">
		<ul id="<?php echo 'cbu' . '-' . $id; ?>" class="tabNavigation">
			<?php
			for ($i = $start; $i < $codeblockCount; $i++) {
				?>
				<li><a class="<?php if ($i == 1) echo 'first '; ?>cbt-<?php echo $id; ?>" id="<?php echo 'cbt' . $i . '-' . $id; ?>" onclick="cbclick(<?php echo $i . ',' . $id; ?>);" title="<?php printf(gettext('codeblock %u'), $i); ?>">&nbsp;&nbsp;<?php echo $i; ?>&nbsp;&nbsp;</a></li>
				<?php
			}
			if (npg_loggedin(CODEBLOCK_RIGHTS)) {
				$disabled = '';
				?>
				<li><a id="<?php echo 'cbp' . '-' . $id; ?>" onclick="cbadd(<?php echo $id; ?>,<?php echo 1 - $start; ?>);" title="<?php echo gettext('add codeblock'); ?>">&nbsp;&nbsp;+&nbsp;&nbsp;</a></li>
				<?php
			} else {
				$disabled = ' disabled="disabled"';
			}
			?>
		</ul>

		<?php
		for ($i = $start; $i < $codeblockCount; $i++) {
			?>
			<div class="cbx-<?php echo $id; ?>" id="cb<?php echo $i . '-' . $id; ?>"<?php if ($i != 1) echo ' style="display:none"'; ?>>
				<?php
				if (!$i) {
					?>
					<span class="notebox"><?php echo gettext('Codeblock 0 is deprecated.') ?></span>
					<?php
				}
				if (isset($codeblock[$i])) {
					$block = $codeblock[$i];
				} else {
					$block = '';
				}
				?>
				<textarea name="codeblock<?php echo $i; ?>-<?php echo $id; ?>" class="codeblock" id="codeblock<?php echo $i; ?>-<?php echo $id; ?>" rows="40" cols="60"<?php echo $disabled; ?>><?php echo html_encode($block); ?></textarea>
			</div>
			<?php
		}
		?>
	</div>
	<?php
	return $hintText;
}

/**
 *
 * handles saveing of codeblock edits
 * @param object $object
 * @param int $id
 * @return string
 */
function processCodeblockSave($id, $obj) {
	$codeblock = array();
	$found = false;
	$i = (int) !isset($_POST['codeblock0-' . $id]);
	while (isset($_POST['codeblock' . $i . '-' . $id])) {
		$found = true;
		$v = sanitize($_POST['codeblock' . $i . '-' . $id], 0);
		if ($v) {
			$codeblock[$i] = $v;
		}
		$i++;
	}
	if ($found) {
		$obj->setCodeblock(serialize($codeblock));
	}
}

/**
 * Standard admin pages checks
 * @param bit $rights
 * @param string $return--where to go after login
 */
function admin_securityChecks($rights, $return) {
	global $_current_admin_obj, $_loggedin;
	checkInstall();
	if (is_null($rights)) {
		$rights = ADMIN_RIGHTS;
	}
	if ($_current_admin_obj) {
		if ($_current_admin_obj->reset) {
			$_loggedin = USER_RIGHTS;
		}
	}
	$returnurl = urldecode(strval($return));
	$rights = npgFilters::apply('admin_allow_access', $rights, $returnurl);
	if (!($rights & $_loggedin)) {
		// prevent nefarious access to this page.
		npg_session_destroy();
		$uri = mb_parse_url($returnurl);
		$redirect = getAdminLink('admin.php') . '?from=' . $uri['path'];
		header("HTTP/1.0 302 Found");
		header("Status: 302 Found");
		header('Location: ' . $redirect);
		exit();
	}
}

/**
 * Checks for Cross Site Request Forgeries
 * @param string $action
 * @param string $modifier optional extra data. Used, for instance to include
 * 																							parts of URL being used for more security
 */
function XSRFdefender($action, $modifier = NULL) {
	$token = getXSRFToken($action, $modifier);
	if (!isset($_REQUEST['XSRFToken']) || $_REQUEST['XSRFToken'] !== $token) {
		npgFilters::apply('admin_XSRF_access', false, $action);
		npg_session_destroy(); //	sometimes sessions get screwed up in the browser.
		header("HTTP/1.0 302 Found");
		header("Status: 302 Found");
		header('Location: ' . getAdminLink('admin.php') . '?action=external&error&msg=' . sprintf(gettext('“%s” Cross Site Request Forgery blocked.'), $action));
		exit();
	}
	unset($_REQUEST['XSRFToken']);
	unset($_POST['XSRFToken']);
	unset($_GET['XSRFToken']);
	setOption('last_admin_action', time());
}

/**
 * getPageSelector "diff" function
 *
 * returns the shortest string difference
 * @param string $string1
 * @param string2 $string2
 */
function minDiff($string1, $string2) {
	if ($string1 == $string2) {
		return $string2;
	}
	if (empty($string1)) {
		return substr($string2, 0, 10);
	}
	if (empty($string2)) {
		return substr($string1, 0, 10);
	}
	if (strlen($string2) > strlen($string1)) {
		$base = $string2;
	} else {
		$base = $string1;
	}
	for ($i = 0; $i < min(strlen($string1), strlen($string2)); $i++) {
		if ($string1[$i] != $string2[$i]) {
			$base = substr($string2, 0, max($i + 1, 10));
			break;
		}
	}
	return rtrim($base, '-_');
}

/**
 * getPageSelector "diff" function
 *
 * Used when you want getPgeSelector to show the full text of the items
 * @param string $string1
 * @param string $string2
 * @return string
 */
function fullText($string1, $string2) {
	return $string2;
}

/**
 * getPageSelector "diff" function
 *
 * returns the shortest "date" difference
 * @param string $date1
 * @param string $date2
 * @param int $page the page of $date1
 * @return string
 */
function dateDiff($date1, $date2, $page) {
	$separators = array('', '-', '-', ' ', ':', ':');
	preg_match('/(.*)-(.*)-(.*) (.*):(.*):(.*)/', strval($date1), $matches1);
	preg_match('/(.*)-(.*)-(.*) (.*):(.*):(.*)/', strval($date2), $matches2);
	if (empty($matches1)) {
		$matches1 = array(0, 0, 0, 0, 0, 0, 0);
	}
	if (empty($matches2)) {
		$matches2 = array(0, 0, 0, 0, 0, 0, 0);
	}

	$date = '';
	for ($i = 1; $i <= 6; $i++) {
		if (!isset($matches1[$i]) || !isset($matches2[$i]) || $matches1[$i] != $matches2[$i]) {
			break;
		}
	}
	switch ($i) {
		case 7:
		case 6:
			$date = ':' . $matches2[6];
		case 5:
		case 4:
			$date = ' ' . $matches2[4] . ':' . $matches2[5] . $date;
		default:
			$date = $matches2[1] . '-' . $matches2[2] . '-' . $matches2[3] . $date;
	}

	if ($date == '0-0-0 0:0:0') {
		return '&mdash;' . ($page + 1) . '&mdash;';
	}

	return rtrim($date, ':-');
}

/**
 * Converts a floating point geo coordinate into hrs mins sec ref format
 *
 * @param float $geoString
 * @param int $isLatitude
 * @return string
 */
function parseDMS($geoString, $isLatitude) {
	$geo = preg_replace('~[:\s°\'"]+~', ':', trim(str_replace(',', '.', $geoString)));
	$matches = explode(':', $geo);
	if (empty($matches[0])) {
		return NULL;
	}
	$ref = 1;
	if (in_array($r = strtolower(end($matches)), array('n', 'e', 's', 'w'))) {
		array_pop($matches);
		if (in_array($r, array('s', 'w'))) {
			$ref = -1;
		}
	}
	$g = $matches[0];
	if (isset($matches[1])) {
		//	in degree:min:second form

		if ($g < 0 || !is_numeric($matches[1]) || $matches[1] < 0) {
			return NULL;
		}

		$g = $g + $matches[1] / 60;
		if (isset($matches[2])) {
			if (!is_numeric($matches[2]) || $matches[2] < 0) {
				return NULL;
			}
			$g = $g + $matches[2] / 3600;
		}
		if (isset($matches[3])) {
			return NULL;
		}
		$g = $g * $ref;
	}

	if (abs($g) > ($isLatitude ? 90 : 180)) {
		return NULL; //	invalild coordinate
	}

	return (float) $g;
}

/**
 * changes CMS titlelink suffixes from $old to $new
 *
 * @param type $old
 * @param type $new
 */
function migrateTitleLinks($old, $new) {
	if ($old) {
		$sql2 = ' WHERE `titlelink` LIKE ' . db_quote('%' . db_LIKE_escape($old));
	} else {
		$sql2 = ' WHERE `titlelink` NOT LIKE ' . db_quote('%' . db_LIKE_escape($new));
	}
	$count = 0;
	foreach (array('pages', 'news') as $table) {
		$sql = 'SELECT `id`,`titlelink` FROM ' . prefix($table) . $sql2;
		$result = query($sql);
		if ($result) {
			while ($row = db_fetch_assoc($result)) {
				$oldlink = $titlelink = $row['titlelink'];
				$titlelink = substr($titlelink, 0, strlen($titlelink) - strlen($old)) . $new;
				$sql = 'UPDATE ' . prefix($table) . ' SET `titlelink`=' . db_quote($titlelink) . ' WHERE `id`=' . $row['id'];
				if (query($sql, false)) {
					$count++;
				} else {
					//there may be duplicated titlelinks, if so no change
					debugLog(sprintf(gettext('%1$s:%2$s not changed to %3$s (duplicate titlelink.)'), $table, $oldlink, $titlelink));
				}
			}
			db_free_result($result);
		}
	}
	return $count;
}

/**
 * returns a selector list based on the "names" of the list items
 *
 *
 * @param array $list
 * @param int $itmes_per_page
 * @param string $diff
 * 									"fullText" for the complete names
 * 									"minDiff" for a truncated string showing just the unique characters of the names
 * 									"dateDiff" it the "names" are really dates.
 * @return array
 */
function getPageSelector($list, $itmes_per_page, $diff = 'fullText') {
	$rangeset = array();
	$pages = round(ceil(count($list) / (int) $itmes_per_page));
	$list = array_values($list);
	if ($pages > 1) {
		$ranges = array();
		for ($page = 0; $page < $pages; $page++) {
			$ranges[$page]['start'] = strtolower($list[$page * $itmes_per_page]);
			$last = (int) ($page * $itmes_per_page + $itmes_per_page - 1);
			if (array_key_exists($last, $list)) {
				$ranges[$page]['end'] = strtolower($list[$last]);
			} else {
				if (!empty($list)) {
					$ranges[$page]['end'] = strtolower(array_pop($list));
				} else {
					$ranges[$page]['end'] = NULL;
				}
			}
		}
		$last = '';
		foreach ($ranges as $page => $range) {
			if (isset($ranges[$page + 1]['start'])) {
				$next = $ranges[$page + 1]['start'];
			} else {
				$next = '';
			}
			$rangeset[$page] = $diff($last, $range['start'], $page);
			if ($itmes_per_page > 1) {
				$rangeset[$page] .= ' » ' . $diff($next, $range['end'], $page + 1);
			}
			$last = $range['end'];
		}
	}
	return $rangeset;
}

function printPageSelector($subpage, $rangeset, $script, $queryParams) {
	global $instances;
	if ($pages = count($rangeset)) {
		$jump = $query = '';
		foreach ($queryParams as $param => $value) {
			$query .= html_encode($param) . '=' . html_encode($value) . '&amp;';
			$jump .= "'" . html_encode($param) . "=" . html_encode($value) . "',";
		}
		$query = '?' . $query;
		if ($subpage > 0) {
			?>
			<a href="<?php echo getAdminLink($script) . $query; ?>subpage=<?php echo ($subpage - 1); ?>" >« <?php echo gettext('prev'); ?></a>
			<?php
		}
		if ($pages > 2) {
			if ($subpage > 0) {
				?>
				|
				<?php
			}
			?>
			<select name="subpage" class="ignoredirty" id="subpage<?php echo $instances; ?>" onchange="launchScript('<?php echo getAdminLink($script); ?>', [<?php echo $jump; ?>'subpage=' + $('#subpage<?php echo $instances; ?>').val()]);" >
				<?php
				foreach ($rangeset as $page => $range) {
					?>
					<option value="<?php echo $page; ?>" <?php if ($page == $subpage) echo ' selected="selected"'; ?>><?php echo $range; ?></option>
					<?php
				}
				?>
			</select>
			<?php
		}
		if ($pages > $subpage + 1) {
			if ($pages > 2) {
				?>
				|
			<?php }
			?>
			<a href="<?php echo getAdminLink($script) . $query; ?>subpage=<?php echo ($subpage + 1); ?>" ><?php echo gettext('next'); ?> »</a>
			<?php
		}
		$instances++;
	}
}

/**
 * Strips off quotes from the strng
 * @param $string
 */
function unQuote($string) {
	$string = trim($string);
	$q = $string[0];
	if ($q == '"' || $q == "'") {
		$string = trim($string, $q);
	}
	return $string;
}

/**
 * Returns an option list of administrators who can own albums or images
 * @param string $owner
 * @param bit $rightsNeeded the rights that a user must have to appear in the selector
 * @return string
 */
function admin_owner_list($owner, $rightsNeeded) {
	global $_authority;
	$adminlist = '';
	$rightsNeeded = $rightsNeeded | ADMIN_RIGHTS;
	$admins = $_authority->getAdministrators();
	foreach ($admins as $user) {
		if ($user['rights'] & $rightsNeeded) {
			$adminlist .= '<option value="' . $user['user'] . '"';
			if ($owner == $user['user']) {
				$adminlist .= ' SELECTED="SELECTED"';
			}
			if ($user['name']) {
				$adminlist .= ' title="' . $user['name'] . '"';
			}
			$adminlist .= '>' . $user['user'] . "</option>\n";
		}
	}
	return $adminlist;
}

/**
 * prints the date and user who last changed the object
 *
 * @param object $obj the object changed
 */
function printLastChange($obj) {
	$name = '';
	$user = $obj->getlastchangeuser();
	if ($user) {
		$userobj = new npg_Administrator($user, 1);
		$name = $userobj->getName();
	}
	printf(gettext('Last changed %1$s by %2$s'), $obj->getLastchange() . '<br /><span title="' . $name . '">', $obj->getlastchangeuser() . '</span>');
}

/**
 * Prints the change owner selector
 *
 * @param object $obj the object owned
 * @param bool $rightsDesired the rights filter for the list
 * @param string $called the "name" of the element
 */
function printChangeOwner($obj, $rightsDesired, $called, $unique = NULL) {
	if (npg_loggedin(MANAGE_ALL_ALBUM_RIGHTS)) {
		echo $called;
		?>
		<select name="<?php echo $unique; ?>owner" size='1'>
			<?php echo admin_owner_list($obj->getOwner(), $rightsDesired); ?>
		</select>
		<?php
	} else {
		$name = '';
		$owner = $obj->getOwner();
		if ($owner) {
			$userobj = new npg_Administrator($owner, 1);
			$name = $userobj->getName();
		}
		echo '<span title="' . $name . '">';
		printf(gettext('Owner: %1$s'), $owner);
		echo '</span>';
	}
}

/**
 * Figures out which log tabs to display
 */
function getLogTabs() {
	$new = $subtabs = array();
	$default_viewed = $default = NULL;
	$localizer = array('setup' => gettext('setup'), 'security' => gettext('security'), 'debug' => gettext('debug'), 'deprecated' => gettext('deprecated'));
	$filelist = safe_glob(SERVERPATH . "/" . DATA_FOLDER . '/*.log');
	if (count($filelist) > 0) {
		if (isset($_GET['tab'])) {
			$tab = sanitize($_GET['tab'], 3);
		} else {
			$tab = false;
		}
		foreach ($filelist as $logfile) {
			$log = substr(basename($logfile), 0, -4);
			if (filemtime($logfile) > getOption('logviewed_' . $log)) {
				$new[$log] = $log;
			}
			if ($log == $tab) {
				$default = $tab;
			}

			preg_match('~(.*)_(.*)~', $log, $matches);
			if (isset($matches[2])) {
				$log = $matches[1];
				$num = ' ' . $matches[2];
			} else {
				$num = NULL;
			}


			if (array_key_exists($log, $localizer)) {
				$logfiletext = $localizer[$log];
			} else {
				$logfiletext = str_replace('_', ' ', $log);
			}

			$subtabs = array_merge($subtabs, array($logfiletext . $num => 'admin-tabs/logs.php?page=logs&tab=' . $log));
			if (filesize($logfile) > 0 && empty($default)) {
				$default_viewed = $log;
			}
		}
		if (empty($default)) {
			if (empty($new)) {
				$default = $default_viewed;
			} else {
				$default = reset($new);
			}
		}
	}

	$names = array_flip($subtabs);
	natcasesort($names);
	$subtabs = array_flip($names);
	return array($subtabs, $default, $new);
}

/**
 * Figures out which plugin tabs to display
 */
function getPluginTabs() {
	/* categories */
	$pluginCategoryNames = array(
			'admin' => gettext('admin support'),
			'development' => gettext('development'),
			'example' => gettext('example'),
			'mail' => gettext('mail'),
			'media' => gettext('media'),
			'misc' => gettext('misc'),
			'netphotographics' => gettext('netPhotoGraphics'),
			'security' => gettext('Security'),
			'theme' => gettext('theme support'),
			'tools' => gettext('tools'),
			'users' => gettext('users')
	);
	$classXlate = array(
			'all' => gettext('all'),
			'thirdparty' => gettext('<em>3rd party</em>'),
			'enabled' => gettext('<em>Enabled</em>'),
			'disabled' => gettext('<em>Disabled</em>'),
			'deprecated' => gettext('<em>Deprecated</em>'),
			'class_plugin' => gettext('<em>Class</em>'),
			'feature_plugin' => gettext('<em>Feature</em>'),
			'admin_plugin' => gettext('<em>Admin</em>'),
			'theme_plugin' => gettext('<em>Theme</em>')
	);

	$adminPlugin = getAdminLink('admin-tabs/plugins.php', '');
	$classLinks = array(
			'enabled' => $adminPlugin . '?page=plugins&tab=enabled',
			'disabled' => $adminPlugin . '?page=plugins&tab=disabled',
			'deprecated' => $adminPlugin . '?page=plugins&tab=deprecated',
			'thirdparty' => $adminPlugin . '?page=plugins&tab=thirdparty',
			'class_plugin' => $adminPlugin . '?page=plugins&tab=class_plugin',
			'feature_plugin' => $adminPlugin . '?page=plugins&tab=feature_plugin',
			'admin_plugin' => $adminPlugin . '?page=plugins&tab=admin_plugin',
			'theme_plugin' => $adminPlugin . '?page=plugins&tab=theme_plugin'
	);

	$Xlate = array_merge($classXlate, $pluginCategoryNames);

	$plugin_lc = array();
	$paths = getPluginFiles('*.php');

	$details = $enabled = $disabled = $deprecated = $classes = $member = $thirdparty = array();
	foreach ($paths as $plugin => $path) {
		if (!isset($plugin_lc[strtolower($plugin)])) {
			$plugin_lc[strtolower($plugin)] = true;
			$p = file_get_contents($path);

			if ($str = isolate('$plugin_description', $p)) {
				$details[$plugin]['plugin_description'] = $str;
			}

			if ($str = isolate('$plugin_notice', $p)) {
				$details[$plugin]['plugin_notice'] = $str;
			}

			if ($str = isolate('$plugin_version', $p)) {
				$details[$plugin]['plugin_version'] = $str;
			}

			if ($str = isolate('$plugin_disable', $p)) {
				$details[$plugin]['plugin_disable'] = $str;
			}

			$details[$plugin]['option_interface'] = isolate('$option_interface', $p);

			$plugin_is_filter = 1 | THEME_PLUGIN;
			if ($str = isolate('$plugin_is_filter', $p)) {
				eval($str);
			}
			$details[$plugin]['plugin_is_filter'] = $plugin_is_filter;
			if ($plugin_is_filter & THEME_PLUGIN) {
				$theme_plugin[$plugin] = $path;
			}
			if ($plugin_is_filter & ADMIN_PLUGIN) {
				$admin_plugin[$plugin] = $path;
			}
			if ($plugin_is_filter & CLASS_PLUGIN) {
				$class_plugin[$plugin] = $path;
			}
			if ($plugin_is_filter & FEATURE_PLUGIN) {
				$feature_plugin[$plugin] = $path;
			}
			unset($plugin_is_filter);

			//	doc block items
			preg_match('~/\*\*(.*?)\*/~s', $p, $matches);
			if (isset($matches[1])) {
				$d = $matches[1];

				$package = getDocBlockValue('@package', $d);
				if (!empty($package)) {
					$details[$plugin]['package'] = $package;
				}

				$author = getDocBlockValue('@author', $d);
				if (!empty($author)) {
					$details[$plugin]['author'] = $author;
				}

				$key = strtolower(getDocBlockValue('@pluginCategory', $d));
				if (empty($key)) {
					$key = 'misc';
				}
				$details[$plugin]['category'] = $key;
				$classes[$key][] = $plugin;
				if (array_key_exists($key, $Xlate)) {
					$local = $Xlate[$key];
				} else {
					$Xlate[$key] = $local = gettext(ucfirst($key));
				}
				$member[$plugin] = $local;

				$isDeprecated = getDocBlockValue('@deprecated', $d);
				if ($isDeprecated !== false) {
					if (!$isDeprecated) {
						$isDeprecated = 'deprecated';
					}
					$details[$plugin]['deprecated'] = $isDeprecated;
					$deprecated[$plugin] = $path;
				}
			}
			if (!isset($details[$plugin]['package'])) {
				$Xlate['docblock'] = $member[$plugin] = gettext('Missing DocBlock');
				$details[$plugin]['category'] = 'docblock';
				$classes['docblock'][] = $plugin;
			}

			if (extensionEnabled($plugin)) {
				$enabled[$plugin] = $path;
			} else {
				$disabled[$plugin] = $path;
			}
			$tpp = 0;
			if (strpos($path, USER_PLUGIN_SERVERPATH) === 0) {
				$tpp = 2;
				$thirdparty[$plugin] = $path;
				if (distributedPlugin($plugin)) {
					$tpp = 1;
					unset($thirdparty[$plugin]);
				}
			}
			$details[$plugin]['thirdparty'] = $tpp;
		}
	}


	$hr = false;
	if (isset($_GET['tab']) && ($cat = sanitize($_GET['tab'])) && $cat != 'all') {
		$default = $cat;
		$currentlist = array();
	} else {
		$default = 'all';
		$currentlist = array_keys($paths);
	}

	foreach ($classLinks as $class => $list) {
		if (empty($$class)) {
			if ($class == $default) {
				$currentlist = array();
			}
		} else {
			$hr = true;
			$tabs[$Xlate[$class]] = $adminPlugin . '?page=plugins&tab=' . $class;
			if ($class == $default) {
				$currentlist = array_keys($$class);
			}
		}
	}
	if ($hr) {
		$tabs['<hr /><span class="navigation_small_text">&nbsp;&nbsp;' . gettext('CATEGORY') . '</span>'] = '';
		$tabs = array_merge(array('<span class="navigation_small_text">&nbsp;&nbsp;' . gettext('CLASS') . '</span>' => ''), $tabs);
	}

	$categorys = array();
	foreach ($classes as $class => $list) {
		$categorys[$Xlate[$class]] = $adminPlugin . '?page=plugins&tab=' . $class;
		if ($class == $default) {
			$currentlist = $list;
		}
	}

	ksort($categorys, SORT_NATURAL | SORT_FLAG_CASE);
	return array(array_merge($tabs, $categorys), $default, $currentlist, $paths, $member, $Xlate, $details);
}

function getAdminThumb($image, $size) {
	switch ($size) {
		case 'medium':
			return $image->getCustomImage(array('size' => ADMIN_THUMB_MEDIUM, 'cw' => ADMIN_THUMB_MEDIUM, 'ch' => ADMIN_THUMB_MEDIUM, 'thumb' => -1));
		case 'large':
			return $image->getCustomImage(array('size' => ADMIN_THUMB_LARGE, 'cw' => ADMIN_THUMB_LARGE, 'ch' => ADMIN_THUMB_LARGE, 'thumb' => -1));
		default:
			return $image->getCustomImage(array('size' => ADMIN_THUMB_SMALL, 'cw' => ADMIN_THUMB_SMALL, 'ch' => ADMIN_THUMB_SMALL, 'thumb' => -1));
		case 'large-uncropped':
			$uncroppedSize = ADMIN_THUMB_LARGE;
		case 'medium-uncropped':
			if (!isset($uncroppedSize)) {
				$uncroppedSize = ADMIN_THUMB_MEDIUM;
			}
		case 'small-uncropped':
			if (!isset($uncroppedSize)) {
				$uncroppedSize = ADMIN_THUMB_SMALL;
			}
			$thumbsize = $width = $height = NULL;
			$orientation = $image->getWidth() - $image->getHeight();

			if ($orientation >= 0) { //	landscape or square
				$width = $uncroppedSize;
			} else { //	portrait
				$height = $uncroppedSize;
			}
			return $image->getCustomImage(array('width' => $width, 'height' => $height, 'thumb' => -1));
			break;
	}
}

/**
 *
 * handles save of user/password
 * @param object $object
 */
function processCredentials($object, $suffix = '') {
	$notify = '';
	if (isset($_POST['password_enabled' . $suffix]) && $_POST['password_enabled' . $suffix]) {
		if (is_object($object)) {
			$olduser = $object->getUser();
		} else {
			$olduser = getOption($object . '_user');
		}
		$newuser = trim(sanitize($_POST['user' . $suffix], 3));
		$pwd = trim(sanitize($_POST['pass' . $suffix]));
		if (isset($_POST['disclose_password' . $suffix])) {
			$pass2 = $pwd;
		} else {
			if (isset($_POST['pass_r' . $suffix])) {
				$pass2 = trim(sanitize($_POST['pass_r' . $suffix]));
			} else {
				$pass2 = '';
			}
		}
		$fail = '';
		if ($olduser != $newuser) {
			if (!empty($newuser) && strlen($_POST['pass' . $suffix]) == 0) {
				$fail = '?mismatch=user';
			}
		}
		if (!$fail && $pwd == $pass2) {
			if (is_object($object)) {
				$object->setUser($newuser);
			} else {
				setOption($object . '_user', $newuser);
			}
			if (empty($pwd)) {
				if (strlen($_POST['pass' . $suffix]) == 0) {
					// clear the  password
					if (is_object($object)) {
						$object->setPassword(NULL);
					} else {
						setOption($object . '_password', NULL);
					}
				}
			} else {
				if (is_object($object)) {
					$object->setPassword(npg_Authority::passwordHash($newuser, $pwd));
				} else {
					setOption($object . '_password', npg_Authority::passwordHash($newuser, $pwd));
				}
			}
		} else {
			if (empty($fail)) {
				$notify = '?mismatch';
			} else {
				$notify = $fail;
			}
		}
		$hint = process_language_string_save('hint' . $suffix, 3);
		if (is_object($object)) {
			$object->setPasswordHint($hint);
		} else {
			setOption($object . '_hint', $hint);
		}
	}
	return $notify;
}

function consolidatedEditMessages($subtab) {
	global $messagebox, $errorbox, $notebox;
	if (isset($_GET['ndeleted'])) {
		$ntdel = sanitize_numeric($_GET['ndeleted']);
		if ($ntdel <= 2) {
			$msg = gettext("Image");
		} else {
			$msg = gettext("Album");
			$ntdel = $ntdel - 2;
		}
		if ($ntdel == 2) {
			$errorbox[] = sprintf(gettext("%s failed to delete."), $msg);
		} else {
			$messagebox[] = sprintf(gettext("%s deleted successfully."), $msg);
		}
	}
	if (isset($_GET['mismatch'])) {
		if ($_GET['mismatch'] == 'user') {
			$errorbox[] = gettext("You must supply a password.");
		} else {
			$errorbox[] = gettext("Your passwords did not match.");
		}
	}
	if (isset($_GET['edit_error'])) {
		$errorbox[] = html_encode(sanitize($_GET['edit_error']));
	}
	if (isset($_GET['post_error'])) {
		$errorbox[] = gettext('The image edit form submission has been truncated. Try displaying fewer images on a page.');
	}
	if (isset($_GET['counters_reset'])) {
		$messagebox[] = gettext("Hit counters have been reset.");
	}
	if (isset($_GET['cleared']) || isset($_GET['action']) && $_GET['action'] == 'clear_cache') {
		$messagebox[] = gettext("Cache has been purged.");
	}
	if (isset($_GET['uploaded'])) {
		$messagebox[] = gettext('Your files have been uploaded.');
	}
	if (isset($_GET['exists'])) {
		$errorbox[] = sprintf(gettext("<em>%s</em> already exists."), sanitize($_GET['exists']));
	}
	if (isset($_GET['saved'])) {
		$messagebox[] = gettext("Changes applied");
	}
	if (isset($_GET['noaction'])) {
		$messagebox[] = gettext("Nothing changed");
	}
	if (isset($_GET['bulkmessage'])) {
		$action = sanitize($_GET['bulkmessage']);
		switch ($action) {
			case 'deleteallalbum':
			case 'deleteall':
				$messagebox[] = gettext('Selected items deleted');
				break;
			case 'showall':
				$messagebox[] = gettext('Selected items published');
				break;
			case 'hideall':
				$messagebox[] = gettext('Selected items unpublished');
				break;
			case 'commentson':
				$messagebox[] = gettext('Comments enabled for selected items');
				break;
			case 'commentsoff':
				$messagebox[] = gettext('Comments disabled for selected items');
				break;
			case 'resethitcounter':
				$messagebox[] = gettext('Hitcounter for selected items');
				break;
			case 'addtags':
				$messagebox[] = gettext('Tags added for selected items');
				break;
			case 'cleartags':
				$messagebox[] = gettext('Tags cleared for selected items');
				break;
			case 'alltags':
				$messagebox[] = gettext('Tags added for images of selected items');
				break;
			case 'clearalltags':
				$messagebox[] = gettext('Tags cleared for images of selected items');
				break;
			case 'changeowner':
				$messagebox[] = gettext('Owner changed for selected items');
				break;
			default:
				$messagebox[] = $action;
				break;
		}
	}
	if (isset($_GET['dms'])) {
		$errorbox[] = sprintf(gettext("Invalid %s."), $_GET['dms']);
	}
	if (isset($_GET['mcrerr'])) {
		switch (sanitize_numeric($_GET['mcrerr'])) {
			case 2:
				$errorbox[] = gettext("Image already exists.");
				break;
			case 3:
				$errorbox[] = gettext("Album already exists.");
				break;
			case 4:
				$errorbox[] = gettext("Cannot move, copy, or rename to a subalbum of this album.");
				break;
			case 5:
				$errorbox[] = gettext("Cannot move, copy, or rename to a dynamic album.");
				break;
			case 6:
				$errorbox[] = gettext('Cannot rename an image to a different suffix');
				break;
			case 7:
				$errorbox[] = gettext('Album delete failed');
				break;
			default:
				$errorbox[] = sprintf(gettext("There was an error #%d with a move, copy, or rename operation."), sanitize_numeric($_GET['mcrerr']));
				break;
		}
	}
	if (!empty($errorbox)) {
		?>
		<div class="errorbox fade-message">
			<?php echo implode('<br />', $errorbox); ?>
		</div>
		<?php
	}
	if (!empty($notebox)) {
		?>
		<div class="notebox fade-message">
			<?php echo implode('<br />', $notebox); ?>
		</div>
		<?php
	}
	if (!empty($messagebox)) {
		?>
		<div class="messagebox fade-message">
			<?php echo implode('<br />', $messagebox); ?>
		</div>
		<?php
	}
}

/**
 * returns an array of the theme scripts not in the exclude array
 * @param array $exclude those scripts to ignore
 * @return array
 */
function getThemeFiles($exclude) {
	global $_gallery;
	$files = array();
	foreach (array_keys($_gallery->getThemes()) as $theme) {
		$curdir = getcwd();
		$root = SERVERPATH . '/' . THEMEFOLDER . '/' . $theme . '/';
		chdir($root);
		$filelist = safe_glob('*.php');
		$list = array();
		foreach ($filelist as $file) {
			if (!in_array($file, $exclude)) {
				$files[$theme][] = filesystemToInternal($file);
			}
		}
		chdir($curdir);
	}
	return $files;
}

/**
 * Updates the imagelist global used on dynamic album editing
 *
 * @global string $imagelist
 * @global obj $_gallery
 * @param type $folder the starting album
 */
function getSubalbumImages($folder) {
	global $imagelist, $_gallery;
	$album = newAlbum($folder);
	if ($album->isDynamic())
		return;
	$images = $album->getImages();
	foreach ($images as $image) {
		$imagelist[] = '/' . $folder . '/' . $image;
	}
	$albums = $album->getAlbums();
	foreach ($albums as $folder) {
		getSubalbumImages($folder);
	}
}

/**
 *
 * Checks for bad parentIDs from old move/copy bug
 * @param unknown_type $albumname
 * @param unknown_type $id
 */
function checkAlbumParentid($albumname, $id, $recorder) {
	$album = newAlbum($albumname);
	$oldid = $album->getParentID();
	if ($oldid != $id) {
		$album->set('parentid', $id);
		$album->save();
		if (is_null($oldid))
			$oldid = '<em>NULL</em>';
		if (is_null($id))
			$id = '<em>NULL</em>';
		$msg = sprintf('Fixed album <strong>%1$s</strong>: parentid was %2$s should have been %3$s<br />', $albumname, $oldid, $id);
		$recorder($msg, true);
	}
	$id = $album->getID();
	if (!$album->isDynamic()) {
		$albums = $album->getAlbums();
		foreach ($albums as $albumname) {
			checkAlbumParentid($albumname, $id, $recorder);
		}
	}
}

function clonedFrom() {
	if (PRIMARY_INSTALLATION) {
		return false;
	} else {
		$master = str_replace('\\', '/', readlink(SERVERPATH . '/' . CORE_FOLDER));
		return dirname($master);
	}
}

function pickSource($obj) {
	$params = '';
	switch ($obj->table) {
		case 'albums':
			$params = 'pick[album]=' . pathurlencode($obj->getFileName());
			break;
		case 'images':
			$params = 'pick[album]=' . pathurlencode($obj->album->getFileName()) . '&pick[image]=' . urlencode($obj->getFileName());
			break;
		default:
			$params = 'pick[' . $obj->table . ']=' . urlencode($obj->getTitleLink());
			break;
	}
	return $params;
}

function linkPickerItem($obj, $id) {
	?>
	<input type="text" name="<?php echo $id; ?>" id="<?php echo $id; ?>" value="<?php echo FULLHOSTPATH . $obj->getLink(); ?>" READONLY title="<?php echo gettext('You can also copy the link to your clipboard to paste elsewhere'); ?>" style="width:95%;" />
	<?php
}

function linkPickerPick($obj, $id = NULL, $extra = NULL) {
	?>$.ajax({
	type: 'POST',
	cache: false,
	data: '<?php echo addslashes(pickSource($obj)); ?>'<?php echo $extra; ?>,
	url: '<?php echo getAdminLink('pickSource.php'); ?>'
	});	<?php
}

function linkPickerIcon($obj, $id = NULL, $extra = NULL) {
	$iconid = uniqid();
	if ($id) {
		$clickid = "$('#$id').select();";
	} else {
		$clickid = '';
	}
	?>
	<a onclick="<?php echo $clickid; ?>$('.pickedObject').removeClass('pickedObject');
				$('#<?php echo $iconid; ?>').addClass('pickedObject');<?php linkPickerPick($obj, $id, $extra); ?>" title="<?php echo gettext('pick source'); ?>">
			 <?php echo CLIPBOARD; ?>
	</a>
	<?php
}

function tags_subtab($tabs) {
	if (npg_loggedin(TAGS_RIGHTS)) {
		$tabs['admin']['subtabs'][gettext('tags')] = 'admin-tabs/tags.php?page=admin&tab=tags';
	}
	return $tabs;
}

function backup_subtab($tabs) {
	$tabs['admin']['subtabs'][gettext('Backup')] = 'utilities/backup_restore.php?tab=backup';
	return $tabs;
}

function refresh_subtabs($tabs) {
	global $_loggedin;
	if ($_loggedin & ADMIN_RIGHTS) {
		$tabs['admin']['subtabs'][gettext('Refresh database')] = 'utilities/refresh-metadata.php?tab=prune&XSRFToken=' . getXSRFToken('refresh');
	}

	if ($_loggedin & MANAGE_ALL_ALBUM_RIGHTS) {
		$tabs['admin']['subtabs'][gettext('Refresh metadata')] = 'utilities/refresh-metadata.php?tab=refresh&XSRFToken=' . getXSRFToken('refresh');
		$tabs['admin']['subtabs'][gettext('Reset album thumbs')] = 'utilities/reset_albumthumbs.php?tab=resetthumbs';
	}
	return $tabs;
}

/**
 * Parses a byte size from a size value (eg: 100M) for comparison.
 */
function parse_size($size) {
	$suffixes = array(
			'' => 1,
			'k' => 1024,
			'm' => 1048576, // 1024 * 1024
			'g' => 1073741824, // 1024 * 1024 * 1024
	);
	if (preg_match('/([0-9]+)\s*(k|m|g)?(b?(ytes?)?)/i', $size, $match)) {
		return $match[1] * $suffixes[strtolower($match[2])];
	}
}

function convert_size($size, $round = 0) {
	$unit = array('b', 'kb', 'mb', 'gb', 'tb', 'pb');
	return round($size / pow(1024, ($i = floor(log($size, 1024)))), $round) . ' ' . $unit[$i];
}

/**
 * Use to fetch files from a remote website (e.g. GitHub)
 *
 * @param type $source URL to the remote file
 * @param type $dest folder where you want it locally
 * @return string error message if any
 */
function getRemoteFile($source, $dest) {
	$msg = NULL;
	if (CURL_ENABLED) {
		try {
			$msg = curlDL($source, $dest);
		} catch (Exception $ex) {
			$msg = $ex->getMessage();
			if (file_exists($dest . '/' . basename($source))) {
				unlink($dest . '/' . basename($source));
			}
		}
	} else if (ini_get('allow_url_fopen')) {
		try {
			$msg = url_fopenDL($source, $dest);
		} catch (Exception $ex) {
			$msg = $ex->getMessage();
			if (file_exists($dest . '/' . basename($source))) {
				unlink($dest . '/' . basename($source));
			}
		}
	} else {
		$msg = gettext('Either the PHP <code>curl</code> extension or the PHP ini setting <code>allow_url_fopen</code> must be enabled.');
	}
	if ($msg) {
		$msg = sprintf(gettext('netPhotoGraphics could not download %1$s.'), basename($source)) . '<br />' . $msg;
	}
	return $msg;
}

/**
 * download a file via curl
 * requires curl to be enabled
 *
 * @param string $fileUrl The resource that we want to download.
 * @param string $saveTo The path to save to.
 *
 */
function curlDL($fileUrl, $saveTo) {
	$fp = fopen($saveTo . '/' . basename($fileUrl), 'w+');
	if ($fp === false) {
		throw new Exception(sprintf(gettext('Could not create: %1$s'), $saveTo . '/' . basename($fileUrl)));
	}

//Create a cURL handle.
	$ch = curl_init($fileUrl);
	curl_setopt_array($ch, array(
			CURLOPT_FILE => $fp, //Pass file handle to cURL.
			CURLOPT_TIMEOUT => 50, //Timeout if the file doesn't download.
			CURLOPT_SSL_VERIFYPEER => false, //Allow insecure connections.
			CURLOPT_FOLLOWLOCATION => true //Follow redirects.
	));
	//Execute the request.
	curl_exec($ch);

	//If there was an error, throw an Exception
	if (curl_errno($ch)) {
		throw new Exception(sprintf(gettext('Curl returned the error: %1$s'), curl_error($ch)));
	}

	//Get the HTTP status code.
	$statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

	//Close the file handle.
	fclose($fp);

	if ($statusCode != 200) {
		return sprintf(gettext('Curl received the HTTP status code %1$s'), $statusCode);
	}

	return NULL;
}

/**
 * download a file via the copy function
 *
 * requires allow_url_fopen to be set
 *
 * @param string $fileUrl The resource that we want to download.
 * @param string $saveTo The path to save to.
 *
 */
function url_fopenDL($fileUrl, $saveTo) {
	$msg = NULL;
	error_clear_last();
	if (!copy($fileUrl, $saveTo . '/' . basename($fileUrl))) {
		if ($m = error_get_last()) {
			$msg = sprintf(gettext('PHP <code>copy(%1$s)</code> failed: %2$s'), $fileUrl, $m['message']);
		} else {
			$msg = sprintf(gettext('PHP <code>copy(%1$s)</code> failed'), $fileUrl);
		}
	}
	return $msg;
}

function phpWarn() {
	?>
	<div class="errorbox">
		<h2><?php printf('The version of PHP you are running (%1$s) has reached <a href="https://www.php.net/eol.php">end of life</a>. You should upgrade to a <a href="https://www.php.net/supported-versions.php">supported version</a>.', PHP_VERSION); ?></h2>
	</div>
	<?php
}

use Milo\Github;
use Milo\Github\Http;

function fetchGithubLatest($owner, $repro, $option, $required = true) {
	global $__githubError;
	if (version_compare(PHP_VERSION, 8.0, '<')) {
		$__githubError = sprintf(gettext('Could not determine the %s latest release. '), $repro) . gettext('PHP version 8.0 opr higher requires.');
		debugLog($__githubError);
		npgFilters::register('admin_note', 'githubWarn');
		return;
	}
	try {
		$client = extension_loaded('curl') ?
						new Http\CurlClient(getOption('GitHub_SSL_OPT')) :
						new Http\StreamClient(getOption('GitHub_SSL_OPT'));
		$api = new Milo\Github\Api($client);
		$fullRepoResponse = $api->get('/repos/:owner/:repo/releases/latest', array('owner' => $owner, 'repo' => $repro));
		$fullRepoData = $api->decode($fullRepoResponse);
		$assets = $fullRepoData->assets;
		if (empty($assets)) {
			if ($required) {
				throw new Exception(gettext('GitHub reported no assets.'));
			}
		} else {
			$item = array_pop($assets);
			setOption($option, $item->browser_download_url);
		}
	} catch (Exception $e) {
		$__githubError = sprintf(gettext('Could not determine the %s latest release. '), $repro) . $e->getMessage();
		debugLog($__githubError);
		npgFilters::register('admin_note', 'githubWarn');
	}
}

function githubWarn() {
	global $__githubError;
	?>
	<div class="errorbox  fade-message">
		<h2><?php echo $__githubError; ?></h2>
	</div>
	<?php
}
