<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Site_themes extends BackEndController
{
	public function __construct()
	{
		parent::__construct(__CLASS__);
		$this->load->model('site_themes_model');
		$this->data['title'] = 'Атмосфера сайта';
	}

	public function index()
	{
		$this->data['migration_required'] = !$this->site_themes_model->isInstalled();
		$this->data['theme_presets'] = $this->site_themes_model->getThemePresets();
		$this->data['theme_settings'] = $this->site_themes_model->getThemeSettings();
		$this->data['active_theme_key'] = $this->site_themes_model->getActiveThemeKey($this->data['theme_settings']);
		$this->data['black_friday_settings_installed'] = $this->site_themes_model->isBlackFridaySettingsInstalled();
		$this->data['inner_view'] = 'dashboard/site_themes/index';

		$this->load->vars($this->data);
		$this->load->view($this->main_layout);
	}

	public function raffle_settings()
	{
		$this->data['theme_settings'] = $this->site_themes_model->getThemeSettings();
		$this->data['box_raffle_installed'] = $this->site_themes_model->isInstalled()
			&& $this->db->field_exists('box_raffle_settings', 'site_theme_settings');
		$this->renderRafflePage('raffle_settings', 'Настройки розыгрыша');
	}

	public function raffle_participants()
	{
		$rawDay = $this->input->get('raffle_day');
		$rawMonth = $this->input->get('raffle_month');
		$rawTicket = $this->input->get('raffle_ticket');
		$ticket = is_string($rawTicket) ? strtoupper(trim($rawTicket)) : '';
		$day = $this->parseRaffleFilter($rawDay, 'Y-m-d');
		$month = $this->parseRaffleFilter($rawMonth, 'Y-m');
		$error = '';
		if (($rawDay !== null && $rawDay !== '' && !$day) || ($rawMonth !== null && $rawMonth !== '' && !$month)) {
			$error = 'Укажите корректный день или месяц заказа.';
		} elseif ($day && $month && $day->format('Y-m') !== $month->format('Y-m')) {
			$error = 'Выбранный день должен входить в указанный месяц.';
		} elseif (($rawTicket !== null && !is_string($rawTicket)) || ($ticket !== '' && !preg_match('/^(?:[0-9]{6}|[A-F0-9]{24})$/D', $ticket))) {
			$error = 'Введите шестизначный номер или полный код билета.';
		}

		$page = filter_var($this->input->get('raffle_page'), FILTER_VALIDATE_INT,
			array('options' => array('min_range' => 1, 'max_range' => 1000000))) ?: 1;
		$installed = $this->db->field_exists('box_raffle_ticket', 'orders');
		if ($this->input->get('export') === 'txt' && $installed && $error === '') {
			$this->exportRaffleTickets($day, $month, $ticket);
			return;
		}
		$this->data['raffle_participants_installed'] = $installed;
		$this->data['raffle_filter_error'] = $error;
		$this->data['raffle_filters'] = array(
			'raffle_day' => $day ? $day->format('Y-m-d') : '',
			'raffle_month' => $month ? $month->format('Y-m') : '',
			'raffle_ticket' => $ticket,
		);
		$this->data['raffle_page'] = $page;
		$this->data['raffle_participants'] = $installed && $error === ''
			? $this->site_themes_model->getBoxRaffleParticipants($day, $month, $page, $ticket)
			: array();
		$this->renderRafflePage('raffle_participants', 'Участники розыгрыша');
	}

	private function renderRafflePage($view, $title)
	{
		$this->data['title'] = $title;
		$this->data['inner_view'] = 'dashboard/site_themes/' . $view;
		$this->load->vars($this->data);
		$this->load->view($this->main_layout);
	}

	private function exportRaffleTickets($day, $month, $ticket)
	{
		if (!$this->db->table_exists('box_raffle_ticket_numbers')) {
			show_error('Для выгрузки примените SQL-патч 2026-12-08-add-raffle-ticket-numbers.sql.', 409);
			return;
		}
		$numbers = array();
		foreach ($this->site_themes_model->getBoxRaffleParticipants($day, $month, null, $ticket) as $entry) {
			$number = !empty($entry->display_number)
				? sprintf('%06d', $entry->display_number)
				: $this->site_themes_model->getBoxRaffleDisplayNumber($entry->box_raffle_ticket);
			if (!preg_match('/^[0-9]{6}$/D', $number)) {
				show_error('Не удалось получить шестизначный номер одного из билетов.', 409);
				return;
			}
			$numbers[$number] = $number;
		}
		$this->output->set_content_type('text/plain', 'utf-8')
			->set_header('Cache-Control: no-store, private')
			->set_header('Content-Disposition: attachment; filename="raffle-tickets.txt"')
			->set_output($numbers ? implode("\n", $numbers) . "\n" : '');
	}

	private function parseRaffleFilter($value, $format)
	{
		if (!is_string($value) || $value === '') {
			return null;
		}
		$date = DateTimeImmutable::createFromFormat('!' . $format, $value);
		return $date && $date->format($format) === $value ? $date : null;
	}

	public function save()
	{
		check_if_POST();

		$themeKey = trim((string) $this->input->post('theme_key', true));

		try {
			if (!$this->site_themes_model->isInstalled()) {
				throw new Exception('Сначала примените SQL-патч database/patches/2026-10-21-create-site-theme-settings.sql.');
			}

			$blackFridaySettings = array();
			if (in_array($themeKey, array('black_friday', 'red_friday'), true)) {
				if (!$this->site_themes_model->isBlackFridaySettingsInstalled()) {
					throw new Exception('Для тем Black Friday и Red Friday сначала примените database/patches/2026-11-16-black-friday-theme-settings.sql.');
				}

				$timezone = new DateTimeZone('Europe/Bucharest');
				$startsAt = $this->parseCampaignDateTime($this->input->post('black_friday_starts_at', true), $timezone);
				$endsAt = $this->parseCampaignDateTime($this->input->post('black_friday_ends_at', true), $timezone);
				if ($startsAt === null || $endsAt === null || $endsAt <= $startsAt) {
					throw new Exception('Укажите корректные даты начала и окончания акции. Окончание должно быть позже начала.');
				}

				$textRu = trim((string) $this->input->post('black_friday_text_ru', true));
				$textRo = trim((string) $this->input->post('black_friday_text_ro', true));
				if (
					$textRu === ''
					|| $textRo === ''
					|| $this->unicodeLength($textRu) > 255
					|| $this->unicodeLength($textRo) > 255
				) {
					throw new Exception('Введите текст объявления на русском и румынском (до 255 символов каждый).');
				}

				$blackFridaySettings = array(
					'starts_at' => $startsAt->format('Y-m-d H:i:s'),
					'ends_at' => $endsAt->format('Y-m-d H:i:s'),
					'text_ru' => $textRu,
					'text_ro' => $textRo,
				);
			}

			if (!$this->site_themes_model->saveThemeSettings($themeKey, $blackFridaySettings)) {
				throw new Exception('Выберите одну из подготовленных тем.');
			}

			$_SESSION['success'] = in_array($themeKey, array('black_friday', 'red_friday'), true)
				? 'Тема и настройки таймера сохранены.'
				: 'Атмосфера сайта сохранена.';
		} catch (Exception $e) {
			log_message('error', 'Site theme save error: ' . $e->getMessage());
			$_SESSION['error'] = array($e->getMessage());
		}

		redirect('/' . ADM_CONTROLLER . '/site_themes/');
	}

	public function save_box_raffle()
	{
		check_if_POST();
		if (!$this->site_themes_model->isInstalled() || !$this->db->field_exists('box_raffle_settings', 'site_theme_settings')) {
			$_SESSION['error'] = array('Примените SQL-патч настроек розыгрыша.');
			redirect('/' . ADM_CONTROLLER . '/raffle_settings');
			return;
		}

		$timezone = new DateTimeZone('Europe/Chisinau');
		$settings = array('enabled' => (bool) $this->input->post('enabled'));
		foreach (array('starts_at', 'ends_at', 'min_total', 'winners', 'reply_days', 'rules_ru', 'rules_ro',
			'image', 'title_ru', 'title_ro', 'description_ru', 'description_ro') as $field) {
			$settings[$field] = trim((string) $this->input->post($field));
		}
		$start = $this->parseCampaignDateTime($settings['starts_at'], $timezone);
		$end = $this->parseCampaignDateTime($settings['ends_at'], $timezone);
		$valid = $start && $end && $end > $start
			&& ($settings['image'] === '' || preg_match('~^(?:https://[^/\s]+/|/(?!/))[^\s\\\\]+$~iD', $settings['image']))
			&& preg_match('/^\d{1,8}$/D', $settings['min_total'])
			&& filter_var($settings['winners'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)))
			&& filter_var($settings['reply_days'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)))
			&& $settings['rules_ru'] !== '' && $settings['rules_ro'] !== ''
			&& $this->unicodeLength($settings['rules_ru']) <= 4000
			&& $this->unicodeLength($settings['rules_ro']) <= 4000;
		$json = json_encode($settings, JSON_UNESCAPED_UNICODE);
		if (!$valid || $json === false) {
			$_SESSION['error'] = array('Проверьте даты, числа и правила на обоих языках.');
		} elseif (!$this->db->where('id', 1)->update('site_theme_settings', array('box_raffle_settings' => $json))) {
			$_SESSION['error'] = array('Не удалось сохранить настройки розыгрыша.');
		} else {
			$_SESSION['success'] = 'Настройки розыгрыша сохранены.';
		}
		redirect('/' . ADM_CONTROLLER . '/raffle_settings');
	}

	private function parseCampaignDateTime($value, DateTimeZone $timezone)
	{
		$value = trim((string) $value);
		if ($value === '') {
			return null;
		}

		$date = DateTime::createFromFormat('!Y-m-d\\TH:i', $value, $timezone);
		$errors = DateTime::getLastErrors();
		if (
			$date === false
			|| ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
			|| $date->format('Y-m-d\\TH:i') !== $value
		) {
			return null;
		}

		return $date;
	}

	private function unicodeLength($value)
	{
		$length = preg_match_all('/./us', (string) $value, $matches);
		return $length === false ? PHP_INT_MAX : $length;
	}
}
