<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Matryoshka extends BackEndController
{
	public function __construct()
	{
		parent::__construct(__CLASS__);
		$this->load->model('matryoshka_model');
		$this->data['title'] = 'Матрёшка';
	}

	public function index()
	{
		$this->load->model('brands_model');
		$this->load->model('categories_model');

		$this->data['migration_required'] = !$this->matryoshka_model->isInstalled();
		$this->data['settings'] = $this->matryoshka_model->getSettings();
		$this->data['brands'] = $this->brands_model->get_brands();
		$this->data['categories'] = $this->categories_model->getCategories('RU');
		$this->data['inner_view'] = 'dashboard/matryoshka/index';

		$this->load->vars($this->data);
		$this->load->view($this->main_layout);
	}

	public function save()
	{
		check_if_POST();

		try {
			if (!$this->matryoshka_model->isInstalled()) {
				throw new Exception('Сначала примените SQL-патч database/patches/2026-12-09-create-matryoshka-settings.sql.');
			}

			$this->load->model('brands_model');
			$this->load->model('categories_model');
			$brands = $this->brands_model->get_brands();
			$categories = $this->categories_model->getCategories('RU');
			$allowedBrandIds = array_map(function ($brand) {
				return (int) $brand->id;
			}, $brands);
			$allowedCategoryIds = array_map(function ($category) {
				return (int) $category->id;
			}, $categories);

			$includeBrands = $this->normalizeIds($this->input->post('include_brand_ids'), $allowedBrandIds);
			$includeCategories = $this->normalizeIds($this->input->post('include_category_ids'), $allowedCategoryIds);
			$excludeBrands = $this->normalizeIds($this->input->post('exclude_brand_ids'), $allowedBrandIds);
			$excludeCategories = $this->normalizeIds($this->input->post('exclude_category_ids'), $allowedCategoryIds);
			$scopeMode = empty($includeBrands) && empty($includeCategories) ? 'all' : 'selected';

			$quantities = $this->input->post('tier_quantity');
			$percents = $this->input->post('tier_percent');
			if (!is_array($quantities) || !is_array($percents) || count($quantities) !== count($percents)) {
				throw new Exception('Добавьте корректные ступени скидки.');
			}
			if (count($quantities) < 1 || count($quantities) > 30) {
				throw new Exception('Добавьте от 1 до 30 ступеней скидки.');
			}

			$tiers = array();
			foreach ($quantities as $index => $rawQuantity) {
				$rawPercent = $percents[$index] ?? null;
				if (!is_scalar($rawQuantity) || !preg_match('/^[1-9][0-9]{0,5}$/D', (string) $rawQuantity)) {
					throw new Exception('Количество товаров в каждой ступени должно быть целым числом больше нуля.');
				}
				if (!is_scalar($rawPercent) || !is_numeric($rawPercent)) {
					throw new Exception('Укажите процент скидки для каждой ступени.');
				}
				$percent = (float) $rawPercent;
				if (!is_finite($percent) || $percent <= 0 || $percent > 100) {
					throw new Exception('Процент каждой ступени должен быть больше 0 и не превышать 100%.');
				}
				$tiers[] = array(
					'quantity' => (int) $rawQuantity,
					'percent' => round($percent, 2),
				);
			}

			usort($tiers, function ($left, $right) {
				return $left['quantity'] <=> $right['quantity'];
			});
			$previousQuantity = 0;
			$previousPercent = 0;
			foreach ($tiers as $tier) {
				if ($tier['quantity'] <= $previousQuantity || $tier['percent'] <= $previousPercent) {
					throw new Exception('В каждой следующей ступени количество товаров и скидка должны быть выше предыдущей.');
				}
				$previousQuantity = $tier['quantity'];
				$previousPercent = $tier['percent'];
			}

			$settings = array(
				'enabled' => $this->input->post('enabled') === '1',
				'scope_mode' => $scopeMode,
				'include_match' => 'all',
				'include_brand_ids' => $includeBrands,
				'include_category_ids' => $includeCategories,
				'exclude_brand_ids' => $excludeBrands,
				'exclude_category_ids' => $excludeCategories,
				'tiers' => $tiers,
			);

			if (!$this->matryoshka_model->saveSettings($settings)) {
				throw new Exception('Не удалось сохранить настройки матрёшки.');
			}

			$_SESSION['success'] = 'Настройки матрёшки сохранены.';
		} catch (Exception $e) {
			log_message('error', 'Matryoshka settings save error: ' . $e->getMessage());
			$_SESSION['error'] = array($e->getMessage());
		}

		redirect('/' . ADM_CONTROLLER . '/matryoshka/');
	}

	private function normalizeIds($values, array $allowedIds)
	{
		if (!is_array($values) || empty($allowedIds)) {
			return array();
		}

		$allowed = array_fill_keys($allowedIds, true);
		$normalized = array();
		foreach ($values as $value) {
			if (!is_scalar($value) || !preg_match('/^[1-9][0-9]*$/D', (string) $value)) {
				continue;
			}
			$id = (int) $value;
			if (isset($allowed[$id])) {
				$normalized[$id] = $id;
			}
		}

		return array_values($normalized);
	}
}
