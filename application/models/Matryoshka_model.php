<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Matryoshka_model extends CI_Model
{
	private $table = 'matryoshka_settings';

	public function isInstalled()
	{
		return $this->db->table_exists($this->table);
	}

	public function getSettings()
	{
		$settings = array(
			'enabled' => 0,
			'scope_mode' => 'all',
			'include_match' => 'any',
			'include_brand_ids' => array(),
			'include_category_ids' => array(),
			'exclude_brand_ids' => array(),
			'exclude_category_ids' => array(),
			'tiers' => array(
				array('quantity' => 1, 'percent' => 10),
				array('quantity' => 2, 'percent' => 20),
			),
		);

		if (!$this->isInstalled()) {
			return $settings;
		}

		$row = $this->db->where('id', 1)->get($this->table)->row_array();
		if (empty($row)) {
			return $settings;
		}

		$settings['enabled'] = (int) ($row['enabled'] ?? 0);
		$settings['scope_mode'] = in_array(($row['scope_mode'] ?? ''), array('all', 'selected'), true)
			? $row['scope_mode']
			: 'all';
		$settings['include_match'] = in_array(($row['include_match'] ?? ''), array('any', 'all'), true)
			? $row['include_match']
			: 'any';

		foreach (array('include_brand_ids', 'include_category_ids', 'exclude_brand_ids', 'exclude_category_ids') as $field) {
			$settings[$field] = $this->decodeIds($row[$field . '_json'] ?? '');
		}

		$tiers = json_decode((string) ($row['tiers_json'] ?? ''), true);
		if (is_array($tiers)) {
			$normalized = array();
			foreach ($tiers as $tier) {
				if (!is_array($tier) || !isset($tier['quantity'], $tier['percent'])) {
					continue;
				}
				$normalized[] = array(
					'quantity' => (int) $tier['quantity'],
					'percent' => (float) $tier['percent'],
				);
			}
			if (!empty($normalized)) {
				$settings['tiers'] = $normalized;
			}
		}

		return $settings;
	}

	public function saveSettings(array $settings)
	{
		if (!$this->isInstalled()) {
			return false;
		}

		$row = array(
			'id' => 1,
			'enabled' => !empty($settings['enabled']) ? 1 : 0,
			'scope_mode' => $settings['scope_mode'],
			'include_match' => $settings['include_match'],
			'include_brand_ids_json' => json_encode($settings['include_brand_ids']),
			'include_category_ids_json' => json_encode($settings['include_category_ids']),
			'exclude_brand_ids_json' => json_encode($settings['exclude_brand_ids']),
			'exclude_category_ids_json' => json_encode($settings['exclude_category_ids']),
			'tiers_json' => json_encode($settings['tiers']),
		);

		foreach ($row as $value) {
			if ($value === false) {
				return false;
			}
		}

		return $this->db->replace($this->table, $row) !== false;
	}

	private function decodeIds($json)
	{
		$ids = json_decode((string) $json, true);
		if (!is_array($ids)) {
			return array();
		}

		$ids = array_values(array_unique(array_filter(array_map('intval', $ids), function ($id) {
			return $id > 0;
		})));

		return $ids;
	}
}
