<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Checkout_drafts extends CI_Controller
{
    public function purge()
    {
        if (!$this->input->is_cli_request()) {
            show_404();
            return;
        }

        $this->load->database();
        $this->load->model('checkout_draft_model');
        if ($this->checkout_draft_model->available()) {
            $this->checkout_draft_model->purge();
        }
    }
}
