<?php

use MediaWiki\Html\Html;
use MediaWiki\Linker\Linker;
use MediaWiki\Parser\Sanitizer;

/**
 * Material
 *
 * @file
 * @ingroup Skins
 * @author Samantha Nguyen
 * @author MtmNC
 * @author Jack Phoenix
 * @author George Barnick
 */

// BaseTemplate class
class MaterialTemplate extends BaseTemplate {

	/**
	 * Backwards compatibility method to get personal tools the "classic way" that doesn't trigger
	 * deprecation warnings (T422975).
	 *
	 * @return array
	 */
	private function getPersonalToolsClassic() {
		$cNav = $this->get( 'content_navigation' );
		$personalTools = array_merge(
			$cNav['user-interface-preferences'],
			$cNav['user-page'],
			$cNav['notifications'],
			$cNav['user-menu']
		);

		return $this->getSkin()->getPersonalToolsForMakeListItem( $personalTools );
	}

	/**
	 * Backwards compatibility method to get content actions the "classic way" that doesn't trigger
	 * deprecation warnings (T423303).
	 *
	 * @return array
	 */
	private function getContentActionsClassic() {
		$cNav = $this->get( 'content_navigation' );
		$contentActions = [];
		$menus = $this->getSkin()->getOptions()['menus'];
		$contentActionMenus = array_diff( $menus, [
			'user-menu', 'notifications', 'user-interface-preferences', 'user-page'
		] );
		foreach ( $contentActionMenus as $key ) {
			$contentActions = array_merge( $contentActions, $cNav[$key] );
		}
		return $contentActions;
	}

	public function execute() {
		global $wgVersion;
		?>
		<header id="mw-md-ui-component-header" role="group">
			<a href="<?php echo htmlspecialchars( $this->data['nav_urls']['mainpage']['href'] ); ?>" <?php echo Html::expandAttributes( Linker::tooltipAndAccesskeyAttribs( 'mw-logo-link' ) ) ?>> <!-- logo link -->
				<img id="mw-logo-image" role="banner" src="<?php $this->text( 'logopath' ); ?>" alt="<?php $this->text( 'sitename' ) ?>" />
			</a>
			<form class="mw-search" role="search" id="searchform" action="<?php $this->text( 'wgScript' ); ?>">
				<input type="hidden" name="title" value="<?php $this->text( 'searchtitle' ) ?>" />
				<?php
					echo $this->getSkin()->makeSearchInput( array( 'class' => 'mw-search-input', 'placeholder' => 'Search the Wiki' ) );
					echo $this->getSkin()->makeSearchButton( 'image',
						[
							'src' => $this->getSkin()->getConfig()->get( 'StylePath' ) . '/Material/images/magnifying-glass.svg',
							'alt' => 'search button'
						]
					);
				?>
			</form>
			<?php // language links
				if ( $this->data['language_urls'] ) {
					echo '<ul id="mw-language-links" role="menu">';
					foreach ( $this->data['language_urls'] as $key => $langLink ) {
						echo $this->makeListItem( $key, $langLink );
					}
					echo '</ul>';
				}
			?>
			<nav id="nav-user" role="navigation">
				<span class="username-wrapper">
					<?php
						$materialUsername = htmlspecialchars( $this->getSkin()->getUser()->getName(), ENT_QUOTES );
						$materialGuest = $this->getSkin()->msg( 'material-guest' )->text();
						if ( class_exists( 'wAvatar' ) && $this->data['loggedin'] ) { //socialProfile:T and logged in:T
							$materialSPAvatar = new wAvatar( $this->getSkin()->getUser()->getId(), 'l' );
							$materialSPAvatarImg = $materialSPAvatar->getAvatarURL( array( 'height' => ' 40px', 'class' => 'avatar-img' ) );
							?>
							<span class="avatar"><?php echo $materialSPAvatar ?></span>
							<span class="username"><?php echo $materialUsername ?></span>
						<?php
						} elseif ( class_exists( 'wAvatar' ) && !$this->data['loggedin'] ) { //socialProfile:T and logged in:F
							?>
							<span class="avatar"><i class="material-icons">account_circle</i></span>
							<span class="username"><?php echo $materialGuest ?></span>
						<?php
						} elseif ( !class_exists( 'wAvatar' ) && $this->data['loggedin'] ) { //socialProfile:F and logged in:T
							?>
							<span class="avatar"><i class="material-icons">account_circle</i></span>
							<span class="username"><?php echo $materialUsername ?></span>
						<?php
						} elseif ( !class_exists( 'wAvatar' ) && !$this->data['loggedin'] ) { //socialProfile:F and logged in:F
							?>
							<span class="avatar"><i class="material-icons">account_circle</i></span>
							<span class="username"><?php echo $materialGuest ?></span>
						<?php
						}
					?>
				</span>
				<ul>
					<?php
						foreach ( $this->getPersonalToolsClassic() as $key => $item ) {
							echo $this->makeListItem( $key, $item );
						}
					?>
				</ul>
			</nav>
		</header>
		<nav id="nav-menu" role="navigation">
			<span class="menu" aria-label="menu button"><!-- some icon for a menu --></span>
			<?php foreach ( $this->getSidebar() as $boxName => $box ) { ?>
				<div id="<?php echo htmlspecialchars( Sanitizer::escapeIdForAttribute( $box['id'] ), ENT_QUOTES ) ?>" class="sidebar-group" <?php echo Linker::tooltip( $box['id'] ) ?>>
				<?php
				if ( is_array( $box['content'] ) ) { ?>
					<div class="sidebar-header"><?php echo $boxName ?></div>
						<ul>
						<?php
						foreach ( $box['content'] as $key => $item ) {
							echo $this->makeListItem( $key, $item );
						} ?>
						</ul>
				<?php
				} else {
					echo $box['content'];
				} ?>
				</div>
				<?php
			} ?>
		</nav>
		<?php //if ( $this->data['newtalk'] ) { ?>
			<div class="new-talk md-tile" role="dialog" aria-live="polite">
				<?php $this->html( 'newtalk' ); ?>
			</div>
		<?php //} ?>
		<?php if ( $this->data['sitenotice'] ) { ?>
			<div id="site-notice" class="md-tile" role="alert" aria-live="polite">
				<?php $this->html( 'sitenotice' ); ?>
			</div>
		<?php } ?>
		<main class="mw-body-content md-tile">
			<?php if ( $this->data['title'] != '' ) { ?>
				<section id="title-section">
					<?php // page status indicators
						$oldVersion = version_compare( $wgVersion, '1.25', '<=' );
						if ( $oldVersion ) {
							if ( method_exists( $this, 'getIndicators' ) ) {
								echo $this->getIndicators();
							}
						}
					?>
					<h1 class="first-heading"><?php $this->html( 'title' ); ?></h1>
					<?php
						if( isset( $_GET["printable"] ) && trim( $_GET["printable"] ) === 'yes' ){
							?><div id="site-sub"><?php $this->msg( 'tagline' ); ?></div>
						<?php
						}
					?>
					<?php if ( $this->data['subtitle'] || $this->data['undelete'] ) { ?>
						<div id="content-sub">
							<?php $this->html( 'subtitle' ); $this->html( 'undelete' ); ?>
						</div>
					<?php } ?>
					<ul class="content-tabs">
						<?php
							foreach ( $this->getContentActionsClassic() as $key => $tab ) {
								echo $this->makeListItem( $key, $tab );
							}
						?>
					</ul>
				</section>
			<?php } ?>

			<?php $this->html( 'bodytext' ) ?>
			<?php
				$this->html( 'catlinks' );
				if ( $this->data['dataAfterContent'] ) {
					$this->html( 'dataAfterContent' );
				}
			?>
		</main>
		<footer id="mw-md-ui-component-footer" role="contentinfo">
			<?php foreach ( $this->getFooterLinks() as $category => $links ) { ?>
				<nav id="nav-footer" role="navigation">
					<ul>
					<?php foreach ( $links as $key ) { ?>
						<li><?php $this->html( $key ) ?></li>
					<?php } ?>
					</ul>
				</nav>
			<?php } ?>
		</footer>
		<?php
	}
}
