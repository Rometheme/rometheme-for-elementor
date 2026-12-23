<?php
namespace RTMKit\Dashboard\Forms;

defined('ABSPATH') || exit;

use RTMKit\Dashboard\Support\BulkActions;
use WP_Error;
use WP_Post;
use WP_REST_Request;

final class FormEntryService
{

	private function values($entry_id)
	{
		$raw = (string) get_post_meta($entry_id, 'rform-entri-data', true);
		$data = json_decode($raw, true);
		if (!is_array($data)) {
			$data = json_decode(stripslashes($raw), true);
		}

		return is_array($data) ? $data : array();
	}

	/**
	 * Normalize a form entry field value.
	 *
	 * - array => kept as an array (structure and keys preserved)
	 * - other => cast to string
	 *
	 * @param mixed $value Raw field value.
	 * @return string|array
	 */
	private function value_text($value)
	{
		$value = $this->plain_value($value);

		return is_array($value) ? $value : (string) $value;
	}

	/**
	 * Recursively convert objects into arrays or strings.
	 * Scalar types inside arrays (int, bool, etc.) are left unchanged.
	 *
	 * @param mixed $value Raw value.
	 * @return mixed
	 */
	private function plain_value($value)
	{
		if (is_object($value)) {
			$value = method_exists($value, '__toString')
				? (string) $value
				: get_object_vars($value);
		}

		return is_array($value)
			? array_map(array($this, 'plain_value'), $value)
			: $value;
	}

	private function status(WP_Post $entry)
	{
		return RTMKIT_DASHBOARD_SPAM === $entry->post_status ? 'spam' : $entry->post_status;
	}

	private function is_read($entry_id)
	{
		return '1' === (string) get_post_meta($entry_id, '_rtmkit_entry_read', true);
	}

	private function referer($entry_id)
	{
		$page_id = absint(json_decode((string) get_post_meta($entry_id, 'rform-entri-referal', true)));

		return $page_id
			? array(
				'id' => $page_id,
				'title' => html_entity_decode(get_the_title($page_id), ENT_QUOTES),
				'url' => (string) get_permalink($page_id),
			)
			: null;
	}

	private function csv($form_id, $filename)
	{
		$args = array(
			'post_type' => 'romethemeform_entry',
			'post_status' => array('publish', 'draft'),
			'posts_per_page' => -1,
			'orderby' => 'ID',
			'order' => 'ASC',
		);
		if ($form_id) {
			$args['meta_key'] = 'rform-entri-form-id';
			$args['meta_value'] = (string) $form_id;
		}

		$with_form = !$form_id;
		$columns = array();
		$records = array();
		foreach (get_posts($args) as $entry) {
			$values = $this->values($entry->ID);
			foreach (array_keys($values) as $key) {
				$columns[$key] = true;
			}
			$records[] = array($entry, $values);
		}

		$columns = array_keys($columns);
		$rows = array();
		foreach ($records as $record) {
			list($entry, $values) = $record;
			$row = array(html_entity_decode(get_the_title($entry), ENT_QUOTES));
			if ($with_form) {
				$row[] = html_entity_decode(get_the_title(absint(get_post_meta($entry->ID, 'rform-entri-form-id', true))), ENT_QUOTES);
			}
			$row[] = $entry->post_date;
			$row[] = (string) get_post_meta($entry->ID, '_rtmkit_entry_ip', true);
			foreach ($columns as $key) {
				$row[] = $this->value_text($values[$key] ?? '');
			}
			$rows[] = $row;
		}

		$headers = $with_form ? array('Entry', 'Form', 'Date', 'IP Address') : array('Entry', 'Date', 'IP Address');

		return array(
			'filename' => $filename,
			'headers' => array_merge($headers, $columns),
			'rows' => $rows,
		);
	}

	public function export_form(WP_REST_Request $request)
	{
		$ready = FormContext::ready();
		if (is_wp_error($ready)) {
			return $ready;
		}

		$form_id = absint($request['id']);
		$form = get_post($form_id);
		if (!$form || 'romethemeform_form' !== $form->post_type) {
			return new WP_Error('rtmkit_dashboard_not_found', __('Form not found.', 'rometheme-for-elementor'), array('status' => 404));
		}

		return rest_ensure_response(
			$this->csv($form_id, sanitize_file_name(sanitize_title($form->post_title) . '-' . $form_id . '.csv'))
		);
	}

	public function export_all(WP_REST_Request $request)
	{
		$ready = FormContext::ready();
		if (is_wp_error($ready)) {
			return $ready;
		}

		$form_id = absint($request['form']);
		$name = $form_id ? sanitize_title(get_the_title($form_id)) . '-' . $form_id : 'all-submissions';

		return rest_ensure_response($this->csv($form_id, sanitize_file_name($name . '-' . gmdate('Y-m-d') . '.csv')));
	}

	public function mark_read(WP_REST_Request $request)
	{
		$entry = get_post(absint($request['id']));
		if (!$entry || 'romethemeform_entry' !== $entry->post_type) {
			return new WP_Error('rtmkit_dashboard_not_found', __('Entry not found.', 'rometheme-for-elementor'), array('status' => 404));
		}

		if ($request['read']) {
			update_post_meta($entry->ID, '_rtmkit_entry_read', '1');
		} else {
			delete_post_meta($entry->ID, '_rtmkit_entry_read');
		}

		return rest_ensure_response(
			array(
				'id' => $entry->ID,
				'read' => (bool) $request['read'],
			)
		);
	}

	public function get_all()
	{
		$base = FormContext::base();
		if (!$base['formReady']) {
			return rest_ensure_response(
				$base + array(
					'forms' => array(),
					'items' => array(),
				)
			);
		}

		$forms = array();
		foreach (get_posts(
			array(
				'post_type' => 'romethemeform_form',
				'post_status' => array('publish', 'draft', 'trash'),
				'posts_per_page' => -1,
				'orderby' => 'title',
				'order' => 'ASC',
			)
		) as $form) {
			$forms[$form->ID] = html_entity_decode(get_the_title($form), ENT_QUOTES);
		}

		$entries = get_posts(
			array(
				'post_type' => 'romethemeform_entry',
				'post_status' => array('publish', 'draft', 'trash', RTMKIT_DASHBOARD_SPAM),
				'posts_per_page' => -1,
				'orderby' => 'date',
				'order' => 'DESC',
			)
		);

		$items = array();
		foreach ($entries as $entry) {
			$form_id = absint(get_post_meta($entry->ID, 'rform-entri-form-id', true));
			$items[] = array(
				'id' => $entry->ID,
				'title' => html_entity_decode(get_the_title($entry), ENT_QUOTES),
				'status' => $this->status($entry),
				'read' => $this->is_read($entry->ID),
				'formId' => $form_id,
				'formTitle' => $forms[$form_id] ?? __('(deleted form)', 'rometheme-for-elementor'),
				'referer' => $this->referer($entry->ID),
			) + BulkActions::post_dates($entry);
		}

		$form_list = array();
		foreach ($forms as $id => $title) {
			$form_list[] = array(
				'id' => $id,
				'title' => $title,
			);
		}

		return rest_ensure_response(
			$base + array(
				'forms' => $form_list,
				'items' => $items,
			)
		);
	}

	public function get_one(WP_REST_Request $request)
	{
		$entry = get_post(absint($request['id']));
		if (!$entry || 'romethemeform_entry' !== $entry->post_type) {
			return new WP_Error('rtmkit_dashboard_not_found', __('Entry not found.', 'rometheme-for-elementor'), array('status' => 404));
		}

		$fields = array();
		foreach ($this->values($entry->ID) as $key => $value) {
			$fields[] = array(
				'key' => (string) $key,
				'label' => ucwords(str_replace(array('-', '_'), ' ', (string) $key)),
				'value' => $this->value_text($value),
			);
		}

		$form_id = absint(get_post_meta($entry->ID, 'rform-entri-form-id', true));
		$timestamp = get_post_timestamp($entry);

		return rest_ensure_response(
			array(
				'id' => $entry->ID,
				'title' => html_entity_decode(get_the_title($entry), ENT_QUOTES),
				'status' => $this->status($entry),
				'read' => $this->is_read($entry->ID),
				'formTitle' => $form_id ? html_entity_decode(get_the_title($form_id), ENT_QUOTES) : '',
				'referer' => $this->referer($entry->ID),
				'ip' => (string) get_post_meta($entry->ID, '_rtmkit_entry_ip', true),
				'submittedAt' => $timestamp
					? sprintf(
						/* translators: 1: date, 2: time */
						__('%1$s at %2$s', 'rometheme-for-elementor'),
						wp_date(get_option('date_format'), $timestamp),
						wp_date(get_option('time_format'), $timestamp)
					)
					: $entry->post_date,
				'fields' => $fields,
			)
		);
	}

	public function bulk(WP_REST_Request $request)
	{
		$ready = FormContext::ready();
		if (is_wp_error($ready)) {
			return $ready;
		}

		$processed = BulkActions::run('romethemeform_entry', $request['action'], (array) $request['ids']);
		$data = $this->get_all()->get_data();
		$data['processed'] = $processed;

		return rest_ensure_response($data);
	}
}
