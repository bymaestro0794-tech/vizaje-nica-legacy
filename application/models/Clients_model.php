<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Clients_model extends BaseModel
{
    protected $tblname = 'clients';

    public function __construct()
    {
        parent::__construct();
    }

    public function pagination($limit, $current = 1, $xml_success)
    {

        $this->db->where('code', 1);
        if (!empty($_GET['sorder'])){
            $this->db->order_by($_GET['sorder'].', id DESC');
        } else {
            $this->db->order_by('sorder ASC, id DESC');
        }

        $offset = ($current * $limit) - $limit;
        if (!empty($xml_success)) {
            $query = $this->db->order_by('sorder ASC, id DESC')->from($this->tblname);
        } else {
            $query = $this->db->order_by('sorder ASC, id DESC')->from($this->tblname);
        }

        $total = clone $query;
        $total = $total->count_all_results();


        if (!empty($_GET['sorder'])){
            $this->db->order_by($_GET['sorder'].', id DESC');
        } else {
            $this->db->order_by('sorder ASC, id DESC');
        }
        $items = $query->limit($limit)->offset($offset)->get()->result();

        return ['data' => $items, 'count' => $total];
    }


    public function get_clients_active($search = false){
        $this->db->select("*");
        $this->db->where('code', 1);
        if (!empty($search)) {
            $this->db->group_start();
        $this->db->or_like('name', $search);
        $this->db->or_like('surname', $search);
        $this->db->or_like('email',$search);

        $this->db->or_like('phone',$search);

        $this->db->group_end();
        }
        $this->db->order_by("id DESC");
        return $this->db->get($this->tblname)->result();
    }
    public function find_active(){
        $this->db->select("*");
        $this->db->where('code', 1);
        $this->db->order_by("id DESC");
        return $this->db->get($this->tblname)->result();
    }
    public function get_address($id){
        $this->db->select("*");
        $this->db->where("client_id",$id);
        return  $this->db->get('clients_addresses')->row();
    }
    public function login($phone, $password){
        $this->db->select("*");
        $this->db->where('phone', $phone);
        $this->db->where('password', $password);
        $this->db->where('code', 1);
        return $this->db->get($this->tblname)->row();
    }
    public function login_code($phone, $login_code){
        $this->db->select("*");
        $this->db->where('phone', $phone);
        $this->db->where('code', $login_code);
        return $this->db->get($this->tblname)->row();
    }
    public function registration_email($email){
        $this->db->select("id,active,email");
        $this->db->where('email', $email);
        $this->db->where('code', 1);
        $this->db->order_by('id', 'DESC');
        return $this->db->get($this->tblname)->row();
    }

    public function registration_phone($phone){
        $this->db->select("id");
        $this->db->where('phone', $phone);
        $this->db->where('code', 1);
        return $this->db->get($this->tblname)->row();
    }
    public function check_email($email){
        $this->db->select(" id, email, password");
        $this->db->where('email', $email);
        $this->db->where('code', 1);
        return $this->db->get($this->tblname)->row();
    }
    public function check_number($phone){
        $this->db->select(" id, email, password");
        $this->db->where('phone', $phone);
        $this->db->where('code', 1);
        return $this->db->get($this->tblname)->row();
    }

    public function recovery($email){
        $this->db->select(" id ");
        $this->db->where('email', $email);
        $this->db->where('code', 1);
        return $this->db->get($this->tblname)->row();
    }

    public function get_client($id = null)
    {
        if ($id == null) return false;
        $this->db->where('id', $id);
        $this->db->where('active', 1);
        return $this->db->get($this->tblname)->row();
    }

    public function get_client_login($id)
    {
        $creatorField = $this->db->field_exists('is_creator', $this->tblname)
            ? 'is_creator'
            : '0';
        $widgetField = $this->db->field_exists('creator_widget_enabled', $this->tblname)
            ? 'creator_widget_enabled'
            : '1';
        $creatorB2cField = $this->db->field_exists('creator_b2c_mode', $this->tblname)
            ? 'creator_b2c_mode'
            : '0';
        $phoneVerifiedField = $this->db->field_exists('phone_verified_at', $this->tblname)
            ? 'phone_verified_at'
            : 'NULL';
        $workappCodeField = $this->db->field_exists('workapp_customer_code', $this->tblname)
            ? 'workapp_customer_code'
            : 'NULL';
        $avatarField = $this->db->field_exists('avatar_id', $this->tblname)
            ? 'avatar_id'
            : '1';
        $creatorPreferencesSupported = $this->db->field_exists('creator_widget_enabled', $this->tblname)
            && $this->db->field_exists('creator_b2c_mode', $this->tblname);
        $this->db->select("
            id as id,
            name as name,
            surname as surname,
            email as email,
            phone as phone, 
            Discount as discount, 
            Bonus as Bonus, 
            address as address,  
            welcome_offer_started_at as welcome_offer_started_at,
            welcome_offer_expires_at as welcome_offer_expires_at,
            {$creatorField} as is_creator,
            {$widgetField} as creator_widget_enabled,
            {$creatorB2cField} as creator_b2c_mode,
            {$phoneVerifiedField} as phone_verified_at,
            {$workappCodeField} as workapp_customer_code,
            {$avatarField} as avatar_id,
            " . ($creatorPreferencesSupported ? '1' : '0') . " as creator_preferences_supported
        ");
        $this->db->where('id', $id);
        return $this->db->get($this->tblname)->row();
    }


}
