<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Matryoshka_model extends CI_Model
{
	private $table = 'matryoshka_settings';
	private $storefrontSettings;
	private $storefrontCategoryLinks;

	// The storefront uses the same category projections as the cart.
	public function getStorefrontOffer($productId, $brandId, $categoryId)
	{
		if ($this->storefrontSettings === null) {
			$this->storefrontSettings = $this->getSettings();
		}
		$s = $this->storefrontSettings;
		if (empty($s['enabled']) || !$productId || in_array((int) $brandId, $s['exclude_brand_ids'], true)
			|| ($s['include_brand_ids'] && !in_array((int) $brandId, $s['include_brand_ids'], true))) {
			return null;
		}
		$filterIds = array_values(array_unique(array_merge($s['include_category_ids'], $s['exclude_category_ids'])));
		if ($this->storefrontCategoryLinks === null) {
			$this->storefrontCategoryLinks = array();
			if ($filterIds && $this->db->table_exists('product_categories')) {
				$links = $this->db->select('product_id, category_id')->where_in('category_id', $filterIds)
					->get('product_categories')->result();
				foreach ($links as $link) {
					$this->storefrontCategoryLinks[(int) $link->product_id][] = (int) $link->category_id;
				}
			}
		}
		$categories = $this->storefrontCategoryLinks[(int) $productId] ?? array();
		$categories[] = (int) $categoryId;
		if (($s['include_category_ids'] && !array_intersect($categories, $s['include_category_ids']))
			|| array_intersect($categories, $s['exclude_category_ids'])) {
			return null;
		}
		$best = null;
		$minimum = null;
		foreach ($s['tiers'] as $tier) {
			if ($tier['quantity'] > 0 && $tier['percent'] > 0 && $tier['percent'] <= 100) {
				if (!$minimum || $tier['percent'] < $minimum['percent']
					|| ($tier['percent'] == $minimum['percent'] && $tier['quantity'] < $minimum['quantity'])) {
					$minimum = array('quantity' => (int) $tier['quantity'], 'percent' => (float) $tier['percent']);
				}
				if (!$best || $tier['percent'] > $best['percent']
					|| ($tier['percent'] == $best['percent'] && $tier['quantity'] < $best['quantity'])) {
					$best = array('quantity' => (int) $tier['quantity'], 'percent' => (float) $tier['percent']);
				}
			}
		}
		if ($best) {
			$best['minimum'] = $minimum;
		}
		return $best;
	}

	public static function storefrontPreview($offer, $price, $discountPrice, $inStock)
	{
		$price = ceil((float) $price);
		$discountPrice = ceil((float) $discountPrice);
		if (!$offer || !$inStock || $price <= 0 || ($discountPrice > 0 && $discountPrice < $price)) {
			return null;
		}
		$offer['price'] = $price - ceil($price * $offer['percent'] / 100);
		$offer['minimum_price'] = $price - ceil($price * $offer['minimum']['percent'] / 100);
		return $offer;
	}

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
