<?php

declare(strict_types=1);
/**
 * SPDX-FileCopyrightText: 2022 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Theming\Themes;

use OCA\Theming\ImageManager;
use OCA\Theming\ITheme;
use OCA\Theming\IThemeVariant;
use OCA\Theming\ThemingDefaults;
use OCA\Theming\Util;
use OCP\App\IAppManager;
use OCP\IConfig;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Server;

class DefaultTheme extends BaseTheme {

	public function __construct(
		public Util $util,
		public ThemingDefaults $themingDefaults,
		public IUserSession $userSession,
		public IURLGenerator $urlGenerator,
		public ImageManager $imageManager,
		public IConfig $config,
		public IL10N $l,
		public IAppManager $appManager,
		private ?IRequest $request,
	) {
	}

	#[\Override]
	public function getId(): string {
		return 'default';
	}

	#[\Override]
	public function getType(): int {
		return ITheme::TYPE_THEME;
	}

	#[\Override]
	public function getTitle(): string {
		return $this->l->t('System default theme');
	}

	#[\Override]
	public function getEnableLabel(): string {
		return $this->l->t('Enable the system default');
	}

	#[\Override]
	public function getDescription(): string {
		return $this->l->t('Using the default system appearance.');
	}

	#[\Override]
	public function getMediaQuery(): string {
		return '';
	}

	#[\Override]
	public function getMeta(): array {
		// https://html.spec.whatwg.org/multipage/semantics.html#meta-color-scheme
		return [[
			'name' => 'color-scheme',
			'content' => 'light',
		]];
	}


	/**
	 * One stylesheet for every color appearance.
	 * Color schema and high contrast select rules in this file.
	 */
	#[\Override]
	public function getStylesheet(bool $plain = false): string {
		$lightTheme = Server::get(DefaultThemeVariant::class);
		$darkTheme = Server::get(DarkTheme::class);
		$lightHighContrastTheme = Server::get(HighContrastTheme::class);
		$darkHighContrastTheme = Server::get(DarkHighContrastTheme::class);

		$css = $this->rule(':root', $lightTheme, true, 'light');
		$css .= $this->rule('[data-theme-highcontrast]', $lightHighContrastTheme, false, 'light');
		$css .= $this->rule('[data-theme-light]', $lightTheme, false, 'light');
		$css .= $this->rule('[data-theme-light-highcontrast]', $lightHighContrastTheme, false, 'light');
		$css .= $this->rule('[data-theme-dark]', $darkTheme, false, 'dark');
		$css .= $this->rule('[data-theme-dark-highcontrast]', $darkHighContrastTheme, false, 'dark');
		// The attribute is on the body. The viewport follows the root element.
		$css .= ':root:has(> body[data-theme-dark]), :root:has(> body[data-theme-dark-highcontrast]) { color-scheme:dark; }';
		$css .= '@media (prefers-color-scheme: dark) {';
		$css .= $this->rule(':root:not(:has(> body[data-theme-light])):not(:has(> body[data-theme-light-highcontrast]))', $darkTheme, false, 'dark');
		$css .= $this->rule('[data-theme-default]', $darkTheme, false, 'dark');
		$css .= $this->rule('[data-theme-highcontrast]', $darkHighContrastTheme, false, 'dark');
		$css .= ':root:has(> body[data-theme-default]), :root:has(> body[data-theme-highcontrast]) { color-scheme:dark; }';
		$css .= '}';

		return $css;
	}

	private function rule(string $selector, IThemeVariant $theme, bool $includeFontFace, string $colorScheme): string {
		return $selector . ' { ' . $this->declarations($theme, $includeFontFace) . 'color-scheme:' . $colorScheme . '; ' . $theme->getCustomCss() . ' }';
	}

	/**
	 * @return string CSS declarations without a selector
	 */
	private function declarations(IThemeVariant $theme, bool $includeFontFace): string {
		$variables = $theme->getCSSVariables();
		if (!$includeFontFace) {
			unset($variables['--font-face']);
		}

		$css = '';
		foreach ($variables as $variable => $value) {
			$css .= $variable . ':' . $value . '; ';
		}

		return $css;
	}
}
