<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Site_themes_model extends CI_Model
{
	public function getThemePresets()
	{
		return array(
			'default' => array(
				'name' => 'Обычная тема',
				'description' => 'Светлый небесно-голубой градиент с мягким свечением.',
				'preview' => 'Небесно-голубой + лазурный',
			),
			'new_year' => array(
				'name' => 'Новый год',
				'description' => 'Ночное зимнее небо, мягкий снег и ледяные акценты.',
				'preview' => 'Ночной синий + лёд и шампань',
			),
			'halloween' => array(
				'name' => 'Хэллоуин',
				'description' => 'Тёплый оранжевый акцент и небольшие тематические детали.',
				'preview' => 'Оранжевый + графитовый',
			),
			'black_friday' => array(
				'name' => 'Black Friday',
				'description' => 'Чёрная верхняя плашка, жёлтые акценты и таймер акции.',
				'preview' => 'Чёрный + #FFE600',
			),
			'red_friday' => array(
				'name' => 'Red Friday',
				'description' => 'Оформление Black Friday с насыщенными красными акцентами.',
				'preview' => 'Чёрный + красный',
			),
		);
	}

	public function isInstalled()
	{
		return $this->db->table_exists('site_theme_settings');
	}

	public function isBlackFridaySettingsInstalled()
	{
		if (!$this->isInstalled()) {
			return false;
		}

		$fieldNames = array();
		foreach ((array) $this->db->field_data('site_theme_settings') as $field) {
			if (isset($field->name)) {
				$fieldNames[$field->name] = true;
			}
		}

		foreach (array(
			'black_friday_starts_at',
			'black_friday_ends_at',
			'black_friday_text_ru',
			'black_friday_text_ro',
		) as $field) {
			if (!isset($fieldNames[$field])) {
				return false;
			}
		}

		return true;
	}

	public function getThemeSettings()
	{
		$settings = array(
			'theme_key' => 'default',
			'box_raffle_settings' => '',
			'black_friday_starts_at' => '',
			'black_friday_ends_at' => '',
			'black_friday_text_ru' => '',
			'black_friday_text_ro' => '',
		);

		if (!$this->isInstalled()) {
			return $settings;
		}

		$row = $this->db
			->where('id', 1)
			->get('site_theme_settings')
			->row();

		if (empty($row)) {
			return $settings;
		}

		foreach (array_keys($settings) as $field) {
			if (isset($row->$field)) {
				$settings[$field] = (string) $row->$field;
			}
		}

		return $settings;
	}

	public function getBoxRaffleParticipants($day, $month, $page, $ticket = '')
	{
		$hasNumbers = $this->db->table_exists('box_raffle_ticket_numbers');
		if (!$hasNumbers && strlen($ticket) === 6) {
			return array();
		}

		$query = $this->db->select('orders.id, orders.order_id, orders.added, orders.box_raffle_ticket')
			->where('orders.status', 'finished')
			->where("orders.box_raffle_ticket REGEXP '^[A-F0-9]{24}$'", null, false);
		if ($hasNumbers) {
			$query->select('ticket_numbers.number AS display_number')
				->join('box_raffle_ticket_numbers ticket_numbers', 'ticket_numbers.ticket = orders.box_raffle_ticket', 'left');
		}
		if ($ticket !== '') {
			if (strlen($ticket) === 6) {
				$query->where('ticket_numbers.number', (int) $ticket);
			} else {
				$query->where('orders.box_raffle_ticket', $ticket);
			}
		}
		foreach (array('+1 day' => $day, '+1 month' => $month) as $period => $start) {
			if ($start !== null) {
				$query->where('orders.added >=', $start->format('Y-m-d'))
					->where('orders.added <', $start->modify($period)->format('Y-m-d'));
			}
		}
		$query->order_by('orders.added', 'DESC')->order_by('orders.id', 'DESC');
		if ($page !== null) {
			$query->limit(51, ($page - 1) * 50);
		}
		return $query->get('orders')->result();
	}

	public function getActiveBoxRaffle()
	{
		$settings = $this->getThemeSettings();
		$raffle = json_decode($settings['box_raffle_settings'], true);
		$now = (new DateTimeImmutable('now', new DateTimeZone('Europe/Chisinau')))->format('Y-m-d\TH:i');
		if (empty($raffle['enabled']) || $now < $raffle['starts_at'] || $now >= $raffle['ends_at']) {
			return array();
		}
		return $raffle;
	}

	public function getBoxRaffleEligibleTotal(array $rows)
	{
		$total = null;
		foreach ($rows as $row) {
			if (!empty($row['is_gift']) || (int) ($row['max_quantity'] ?? 0) <= 0) {
				continue;
			}
			$total = ($total ?? 0) + (float) ($row['final_total'] ?? 0);
		}
		return $total;
	}

	public function getBoxRaffleDisplayNumber($ticket)
	{
		$table = 'box_raffle_ticket_numbers';
		if (!$this->db->table_exists($table)) {
			return '';
		}

		$row = $this->db->select('number')->get_where($table, array('ticket' => $ticket))->row();
		if (!$row) {
			$identifier = $this->db->protect_identifiers($table, true);
			$this->db->query(
				"INSERT INTO " . $identifier . " (ticket) VALUES (?) ON DUPLICATE KEY UPDATE ticket = VALUES(ticket)",
				array($ticket)
			);
			$row = $this->db->select('number')->get_where($table, array('ticket' => $ticket))->row();
		}

		$number = (int) ($row->number ?? 0);
		return $number > 0 && $number <= 999999 ? sprintf('%06d', $number) : '';
	}

	public function getBoxRaffleTicket(array $raffle, array $rows)
	{
		if (!$raffle || !$this->db->field_exists('box_raffle_ticket', 'orders')) {
			return null;
		}
		$total = $this->getBoxRaffleEligibleTotal($rows);
		if ($total === null || $total < (float) $raffle['min_total']) {
			return null;
		}
		$campaign = $raffle['starts_at'] . '/' . $raffle['ends_at'];
		if (($_SESSION['box_raffle_campaign'] ?? '') !== $campaign || empty($_SESSION['box_raffle_ticket'])) {
			$_SESSION['box_raffle_campaign'] = $campaign;
			$_SESSION['box_raffle_ticket'] = strtoupper(bin2hex(random_bytes(12)));
		}
		return $_SESSION['box_raffle_ticket'];
	}

	public function getActiveThemeKey(array $settings = null)
	{
		$presets = $this->getThemePresets();
		$settings = $settings === null ? $this->getThemeSettings() : $settings;
		$themeKey = trim((string) ($settings['theme_key'] ?? 'default'));

		return isset($presets[$themeKey]) ? $themeKey : 'default';
	}

	public function getActiveBlackFridayCampaign(array $settings = null)
	{
		$settings = $settings === null ? $this->getThemeSettings() : $settings;
		if (!in_array(($settings['theme_key'] ?? ''), array('black_friday', 'red_friday'), true)) {
			return null;
		}
		if (!$this->isBlackFridaySettingsInstalled()) {
			return null;
		}

		$timezone = new DateTimeZone('Europe/Bucharest');
		$startsAt = $this->parseStoredDateTime($settings['black_friday_starts_at'], $timezone);
		$endsAt = $this->parseStoredDateTime($settings['black_friday_ends_at'], $timezone);
		$now = new DateTime('now', $timezone);
		$textRu = trim($settings['black_friday_text_ru']);
		$textRo = trim($settings['black_friday_text_ro']);

		if (
			$startsAt === null
			|| $endsAt === null
			|| $textRu === ''
			|| $textRo === ''
			|| $endsAt <= $startsAt
			|| $now < $startsAt
			|| $now >= $endsAt
		) {
			return null;
		}

		return array(
			'text_ru' => $textRu,
			'text_ro' => $textRo,
			'starts_at' => $startsAt->getTimestamp(),
			'ends_at' => $endsAt->getTimestamp(),
		);
	}

	private function parseStoredDateTime($value, DateTimeZone $timezone)
	{
		$value = trim((string) $value);
		if ($value === '') {
			return null;
		}

		$date = DateTime::createFromFormat('!Y-m-d H:i:s', $value, $timezone);
		$errors = DateTime::getLastErrors();
		if (
			$date === false
			|| ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
		) {
			return null;
		}

		return $date;
	}

	public function saveActiveThemeKey($themeKey)
	{
		return $this->saveThemeSettings($themeKey);
	}

	public function saveThemeSettings($themeKey, array $blackFridaySettings = array())
	{
		$presets = $this->getThemePresets();
		$themeKey = trim((string) $themeKey);

		if (!$this->isInstalled() || !isset($presets[$themeKey])) {
			return false;
		}

		$update = array(
			'theme_key' => $themeKey,
			'updated_at' => gmdate('Y-m-d H:i:s'),
		);

		if (in_array($themeKey, array('black_friday', 'red_friday'), true)) {
			if (!$this->isBlackFridaySettingsInstalled()) {
				return false;
			}

			foreach (array('starts_at', 'ends_at', 'text_ru', 'text_ro') as $field) {
				if (!isset($blackFridaySettings[$field]) || trim((string) $blackFridaySettings[$field]) === '') {
					return false;
				}
			}

			$update['black_friday_starts_at'] = $blackFridaySettings['starts_at'];
			$update['black_friday_ends_at'] = $blackFridaySettings['ends_at'];
			$update['black_friday_text_ru'] = trim((string) $blackFridaySettings['text_ru']);
			$update['black_friday_text_ro'] = trim((string) $blackFridaySettings['text_ro']);
		}

		return $this->db
			->where('id', 1)
			->update('site_theme_settings', $update);
	}
}
