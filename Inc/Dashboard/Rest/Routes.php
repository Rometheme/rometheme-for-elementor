<?php
namespace RTMKit\Dashboard\Rest;

defined('ABSPATH') || exit;

use RTMKit\Dashboard\EntryPoint;
use RTMKit\Dashboard\Support\Permissions;

/**
 * REST route registration. All callbacks delegate to the Dashboard facade.
 */
final class Routes
{

	const NAMESPACE_V1 = 'rtmkit/v1';

	private $dashboard;

	public function __construct(EntryPoint $dashboard)
	{
		$this->dashboard = $dashboard;
	}

	public function register()
	{
		add_action('rest_api_init', array($this, 'register_routes'));
	}

	private function endpoint($methods, $handler, $args = array(), $permission = 'can_manage')
	{
		$endpoint = array(
			'methods' => $methods,
			'callback' => array($this->dashboard, $handler),
			'permission_callback' => array(Permissions::class, $permission),
		);

		if ($args) {
			$endpoint['args'] = $args;
		}

		return $endpoint;
	}

	private function add($route, ...$endpoints)
	{
		register_rest_route(self::NAMESPACE_V1, $route, 1 === count($endpoints) ? $endpoints[0] : $endpoints);
	}

	private static function req($type, $required = true)
	{
		return $required ? array(
			'type' => $type,
			'required' => true,
		) : array('type' => $type);
	}

	public function register_routes()
	{
		$items_arg = array('items' => self::req('object'));
		$bulk_args = array(
			'action' => array(
				'type' => 'string',
				'required' => true,
				'enum' => array('publish', 'draft', 'trash', 'restore', 'delete', 'spam', 'unspam'),
			),
			'ids' => array(
				'type' => 'array',
				'required' => true,
				'items' => array('type' => 'integer'),
			),
		);

		$this->add('/dashboard', $this->endpoint('GET', 'overview'));

		$this->add(
			'/widgets',
			$this->endpoint('GET', 'widgets'),
			$this->endpoint('POST', 'saveWidgets', $items_arg)
		);

		$this->add(
			'/extensions',
			$this->endpoint('GET', 'extensions'),
			$this->endpoint('POST', 'saveExtensions', $items_arg)
		);

		$this->register_templatekits();
		$this->register_themebuilder($bulk_args);
		$this->register_megamenu($bulk_args);
		$this->register_popups($bulk_args);
		$this->register_forms($bulk_args);

		$this->add(
			'/changelog',
			$this->endpoint(
				'GET',
				'changelog',
				array(
					'version' => self::req('string', false),
					'limit' => self::req('integer', false),
				)
			)
		);

		$this->add('/cache/clear', $this->endpoint('POST', 'clearCache'));
		$this->add(
			'/review',
			$this->endpoint('GET', 'review'),
			$this->endpoint(
				'POST',
				'saveReview',
				array(
					'action' => array(
						'type' => 'string',
						'required' => true,
						'enum' => array('reviewed', 'snoozed', 'declined', 'triggered'),
					),
					'snoozedUntil' => self::req('number', false),
					'triggers' => self::req('array', false),
				)
			)
		);
	}

	private function register_templatekits()
	{
		$hash = array('hash' => self::req('string'));

		$this->add('/templatekits', $this->endpoint('GET', 'templatekits', array('refresh' => self::req('boolean', false))));
		$this->add('/templatekits/install', $this->endpoint('POST', 'installTemplatekit', array('id' => self::req('string'))));
		$this->add('/templatekits/upload', $this->endpoint('POST', 'uploadTemplatekit'));
		$this->add('/templatekits/global', $this->endpoint('POST', 'saveGlobalKit', array('kit' => self::req('integer'))));
		$this->add('/templatekits/kit', $this->endpoint('GET', 'templatekit', $hash));
		$this->add(
			'/templatekits/import',
			$this->endpoint(
				'POST',
				'importKitTemplate',
				array(
					'hash' => self::req('string'),
					'index' => self::req('integer'),
					'asPage' => self::req('boolean', false),
					'images' => self::req('boolean', false),
				)
			)
		);
		$this->add(
			'/templatekits/template/delete',
			$this->endpoint(
				'POST',
				'deleteKitTemplate',
				array(
					'hash' => self::req('string'),
					'id' => self::req('integer'),
				)
			)
		);
		$this->add('/templatekits/delete', $this->endpoint('POST', 'deleteTemplatekit', $hash));
	}

	private function register_themebuilder($bulk_args)
	{
		$page = array('page' => self::req('string', false));

		$this->add('/themebuilder', $this->endpoint('GET', 'themebuilder', $page));
		$this->add(
			'/themebuilder/save',
			$this->endpoint(
				'POST',
				'saveThemebuilder',
				$page + array(
					'id' => self::req('integer', false),
					'title' => self::req('string'),
					'type' => self::req('string'),
					'active' => self::req('boolean', false),
					'conditions' => self::req('object', false),
					'meta' => self::req('object', false),
				)
			)
		);
		$this->add(
			'/themebuilder/active',
			$this->endpoint(
				'POST',
				'themebuilderActive',
				array(
					'id' => self::req('integer'),
					'active' => self::req('boolean'),
				)
			)
		);

		$tb_bulk = $bulk_args;
		$tb_bulk['action'] = array(
			'type' => 'string',
			'required' => true,
			'enum' => array('publish', 'draft', 'trash', 'restore', 'delete'),
		);
		$this->add('/themebuilder/bulk', $this->endpoint('POST', 'themebuilderBulk', $page + $tb_bulk));
		$this->add('/themebuilder/lookup', $this->endpoint('GET', 'themebuilderLookup', array('kind' => self::req('string'))));
	}

	private function register_megamenu($bulk_args)
	{
		$this->add('/megamenu', $this->endpoint('GET', 'megamenus'));
		$this->add(
			'/megamenu/save',
			$this->endpoint(
				'POST',
				'saveMegamenu',
				array(
					'id' => self::req('integer', false),
					'title' => self::req('string'),
					'active' => array(
						'type' => 'boolean',
						'default' => true,
					),
				)
			)
		);
		$this->add('/megamenu/bulk', $this->endpoint('POST', 'megamenuBulk', $bulk_args));
	}

	private function register_popups($bulk_args)
	{
		$this->add('/popups', $this->endpoint('GET', 'popups'));
		$this->add(
			'/popups/save',
			$this->endpoint(
				'POST',
				'savePopup',
				array(
					'id' => self::req('integer'),
					'title' => self::req('string'),
					'active' => array(
						'type' => 'boolean',
						'default' => true,
					),
				)
			)
		);
		$this->add('/popups/bulk', $this->endpoint('POST', 'popupBulk', $bulk_args));
	}

	private function register_forms($bulk_args)
	{
		$this->add('/forms/entries/export', $this->endpoint('GET', 'exportAllEntries', array('form' => self::req('integer', false))));
		$this->add(
			'/forms/entries/(?P<id>\d+)/read',
			$this->endpoint(
				'POST',
				'markEntryRead',
				array(
					'read' => array(
						'type' => 'boolean',
						'default' => true,
					),
				)
			)
		);
		$this->add('/forms', $this->endpoint('GET', 'forms'));
		$this->add(
			'/forms/save',
			$this->endpoint(
				'POST',
				'saveForm',
				array(
					'id' => self::req('integer', false),
					'title' => self::req('string'),
					'settings' => self::req('object'),
				)
			)
		);
		$this->add('/forms/bulk', $this->endpoint('POST', 'formsBulk', $bulk_args));
		$this->add('/forms/(?P<id>\d+)/export', $this->endpoint('GET', 'exportFormEntries'));
		$this->add('/forms/entries', $this->endpoint('GET', 'formEntries'));
		$this->add('/forms/entries/(?P<id>\d+)', $this->endpoint('GET', 'formEntry'));
		$this->add('/forms/entries/bulk', $this->endpoint('POST', 'formEntriesBulk', $bulk_args));
		$this->add(
			'/forms/settings',
			$this->endpoint('GET', 'formSettings'),
			$this->endpoint(
				'POST',
				'saveFormSettings',
				array(
					'version' => array(
						'type' => 'string',
						'required' => true,
						'enum' => array('v2', 'v3'),
					),
					'keys' => self::req('object'),
				)
			)
		);
	}
}
