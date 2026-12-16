<?php
defined('BASEPATH') or exit;

class Delivery_bridge extends CI_Controller
{
    public function receive()
    {
        $code = 200;
        try {
            if ($this->input->method(true)!=='POST') throw new RuntimeException('',405);
            if (!is_https()) throw new RuntimeException('',403);
            if (($_SERVER['CONTENT_LENGTH'] ?? 0)>16384) throw new RuntimeException('',413);
            $this->load->model('Dispatch_model','bridge');
            $raw = file_get_contents('php://input',false,null,0,16385);
            if (strlen($raw)>16384) throw new RuntimeException('',413);
            $result=$this->bridge->receive($raw,$_SERVER);
        } catch (Throwable $e) {
            $code=in_array($e->getCode(),[400,401,403,405,409,413],true)?$e->getCode():503;
            $result=['accepted'=>false];
        }
        $this->output->set_status_header($code)->set_content_type('application/json')->set_output(json_encode($result));
    }

    public function drain()
    {
        if (PHP_SAPI!=='cli') show_404();
        try {
            $this->load->model('Dispatch_model','bridge');
            $this->bridge->drain();
        } catch (Throwable $e) {
            fwrite(STDERR,"Delivery worker unavailable\n");
            exit(1);
        }
    }
}
