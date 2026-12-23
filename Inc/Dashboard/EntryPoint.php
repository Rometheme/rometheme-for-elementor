<?php
namespace RTMKit\Dashboard;

defined('ABSPATH') || exit;

use RTMKit\Dashboard\Admin\Assets;
use RTMKit\Dashboard\Admin\Page;
use RTMKit\Dashboard\Forms\EntryTracker;
use RTMKit\Dashboard\Forms\FormEntryService;
use RTMKit\Dashboard\Forms\FormService;
use RTMKit\Dashboard\Forms\FormSettingsService;
use RTMKit\Dashboard\MegaMenu\MegaMenuService;
use RTMKit\Dashboard\Popup\PopupService;
use RTMKit\Dashboard\Rest\Routes;
use RTMKit\Dashboard\Services\CacheService;
use RTMKit\Dashboard\Services\ExtensionService;
use RTMKit\Dashboard\Services\OverviewService;
use RTMKit\Dashboard\Services\ReviewService;
use RTMKit\Dashboard\Services\WidgetService;
use RTMKit\Dashboard\TemplateKits\KitTemplateService;
use RTMKit\Dashboard\TemplateKits\TemplateKitService;
use RTMKit\Dashboard\ThemeBuilder\ThemeBuilderService;
use RTMKit\Dashboard\ThemeBuilder\TranslationRedirect;
use RTMKit\Dashboard\Changelog\ChangelogService;

use RTMKit\Dashboard\Manager\ManagerEntryPoint;
use WP_REST_Request;

/**
 * Facade: single entry point for admin hooks and all REST endpoints.
 * Services are lazily instantiated and remain decoupled from one another.
 */
final class EntryPoint
{

	private static $instance = null;

	private $services = array();

	private $booted = false;

	public static function instance()
	{
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct()
	{
	}

	public function init()
	{
		if ($this->booted) {
			return;
		}
		$this->booted = true;

		(new EntryTracker())->register();
		(new Page())->register();
		(new Assets())->register();
		(new TranslationRedirect())->register();
		(new Routes($this))->register();
		(new ManagerEntryPoint)->init();

		add_action('save_post', array(FormService::class, 'clear_placements_cache'));
		add_action('deleted_post', array(FormService::class, 'clear_placements_cache'));
		add_action('elementor/editor/after_save', array(FormService::class, 'clear_placements_cache'));
		add_action('elementor/editor/after_save', array(ReviewService::class, 'on_elementor_save'), 10, 2);
		add_action('admin_init', array(ReviewService::class, 'ensure_timestamps'));
	}

	private function service($class)
	{
		if (!isset($this->services[$class])) {
			$this->services[$class] = new $class();
		}
		return $this->services[$class];
	}

	/* Overview & cache */

	public function overview()
	{
		return $this->service(OverviewService::class)->get();
	}

	public function clearCache()
	{
		return $this->service(CacheService::class)->clear();
	}

	public function review()
	{
		return $this->service(ReviewService::class)->get();
	}

	public function saveReview(WP_REST_Request $request)
	{
		return $this->service(ReviewService::class)->save($request);
	}

	/* Widgets & extensions */

	public function widgets()
	{
		return $this->service(WidgetService::class)->get();
	}

	public function saveWidgets(WP_REST_Request $request)
	{
		return $this->service(WidgetService::class)->save($request);
	}

	public function extensions()
	{
		return $this->service(ExtensionService::class)->get();
	}

	public function saveExtensions(WP_REST_Request $request)
	{
		return $this->service(ExtensionService::class)->save($request);
	}

	/* Template kits */

	public function templatekits(WP_REST_Request $request)
	{
		return $this->service(TemplateKitService::class)->get($request);
	}

	public function installTemplatekit(WP_REST_Request $request)
	{
		return $this->service(TemplateKitService::class)->install($request);
	}

	public function uploadTemplatekit(WP_REST_Request $request)
	{
		return $this->service(TemplateKitService::class)->upload($request);
	}

	public function saveGlobalKit(WP_REST_Request $request)
	{
		return $this->service(TemplateKitService::class)->save_global($request);
	}

	public function deleteTemplatekit(WP_REST_Request $request)
	{
		return $this->service(TemplateKitService::class)->delete($request);
	}

	public function templatekit(WP_REST_Request $request)
	{
		return $this->service(KitTemplateService::class)->get($request);
	}

	public function importKitTemplate(WP_REST_Request $request)
	{
		return $this->service(KitTemplateService::class)->import($request);
	}

	public function deleteKitTemplate(WP_REST_Request $request)
	{
		return $this->service(KitTemplateService::class)->delete($request);
	}

	/* Theme builder */

	public function themebuilder(WP_REST_Request $request)
	{
		return $this->service(ThemeBuilderService::class)->get($request);
	}

	public function saveThemebuilder(WP_REST_Request $request)
	{
		return $this->service(ThemeBuilderService::class)->save($request);
	}

	public function themebuilderActive(WP_REST_Request $request)
	{
		return $this->service(ThemeBuilderService::class)->active($request);
	}

	public function themebuilderBulk(WP_REST_Request $request)
	{
		return $this->service(ThemeBuilderService::class)->bulk($request);
	}

	public function themebuilderLookup(WP_REST_Request $request)
	{
		return $this->service(ThemeBuilderService::class)->lookup($request);
	}

	/* Mega menu */

	public function megamenus()
	{
		return $this->service(MegaMenuService::class)->get();
	}

	public function saveMegamenu(WP_REST_Request $request)
	{
		return $this->service(MegaMenuService::class)->save($request);
	}

	public function megamenuBulk(WP_REST_Request $request)
	{
		return $this->service(MegaMenuService::class)->bulk($request);
	}

	/* Popup builder */

	public function popups()
	{
		return $this->service(PopupService::class)->get();
	}

	public function savePopup(WP_REST_Request $request)
	{
		return $this->service(PopupService::class)->save($request);
	}

	public function popupBulk(WP_REST_Request $request)
	{
		return $this->service(PopupService::class)->bulk($request);
	}

	/* Forms */

	public function forms()
	{
		return $this->service(FormService::class)->get();
	}

	public function saveForm(WP_REST_Request $request)
	{
		return $this->service(FormService::class)->save($request);
	}

	public function formsBulk(WP_REST_Request $request)
	{
		return $this->service(FormService::class)->bulk($request);
	}

	public function formEntries()
	{
		return $this->service(FormEntryService::class)->get_all();
	}

	public function formEntry(WP_REST_Request $request)
	{
		return $this->service(FormEntryService::class)->get_one($request);
	}

	public function formEntriesBulk(WP_REST_Request $request)
	{
		return $this->service(FormEntryService::class)->bulk($request);
	}

	public function markEntryRead(WP_REST_Request $request)
	{
		return $this->service(FormEntryService::class)->mark_read($request);
	}

	public function exportFormEntries(WP_REST_Request $request)
	{
		return $this->service(FormEntryService::class)->export_form($request);
	}

	public function exportAllEntries(WP_REST_Request $request)
	{
		return $this->service(FormEntryService::class)->export_all($request);
	}

	public function formSettings()
	{
		return $this->service(FormSettingsService::class)->get();
	}

	public function saveFormSettings(WP_REST_Request $request)
	{
		return $this->service(FormSettingsService::class)->save($request);
	}

	public function changelog(WP_REST_Request $request)
	{
		return $this->service(ChangelogService::class)->get($request);
	}
}
