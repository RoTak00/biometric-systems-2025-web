<?php

class CommonErrorController extends BaseController
{

    public function index()
    {
        $data = [];

        $this->response->redirect('collect/signature');
        return;
    }
}