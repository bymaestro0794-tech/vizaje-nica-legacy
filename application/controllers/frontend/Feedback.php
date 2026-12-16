<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Feedback extends CI_Controller
{
    public function submit()
    {
        // The public feedback form is disabled. Never read or persist its payload.
        return $this->output
            ->set_status_header(410)
            ->set_content_type('application/json', 'UTF-8')
            ->set_output(json_encode(array('accepted' => false, 'error' => 'Feedback is disabled')));
    }
}
