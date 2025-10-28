<?php

class CommonHomeController extends BaseController
{


    public function index()
    {
        $data = [];


        $this->response->localiseScripts([]);

        $data['footer'] = $this->loadController('common/footer');


        $head_settings = ['page_title' => 'Signature Detection Research'];
        $data['head'] = $this->loadController('common/head', $head_settings);
        return $this->loadView('common/home.php', $data);
    }
}