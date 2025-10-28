<?php

class CollectThankyouController extends BaseController
{


    public function id($setting)
    {
        $data = [];

        $id = isset($setting[0]) ? (string) $setting[0] : '';

        if (!empty($_COOKIE['guid'])) {
            $id = $_COOKIE['guid'];
        }

        if (!preg_match('/^[a-f0-9]{32}(?:-mobile)?$/i', $id)) {
            setcookie('guid', '', time() - 3600, '/', '', true, true);
            $this->response->redirect('collect/signature');
            return;
        }

        $data['id'] = $id;
        $data['is_mobile'] = substr($id, -7) == '-mobile';


        // 2) Resolve storage path
        $baseDir = realpath(__DIR__ . '/../../system/storage/signatures');

        if ($baseDir === false) {
            setcookie('guid', '', time() - 3600, '/', '', true, true);
            $this->response->redirect('collect/signature');
            return;
        }

        $jsonPath = $baseDir . DIRECTORY_SEPARATOR . $id . '.json';

        if (!is_file($jsonPath)) {
            setcookie('guid', '', time() - 3600, '/', '', true, true);
            $this->response->redirect('collect/signature');
            return;
        }

        $jsonRaw = file_get_contents($jsonPath);
        $jsonRaw = json_encode(json_decode($jsonRaw, true), JSON_PRETTY_PRINT);

        $jsonB64 = base64_encode($jsonRaw);
        $data['json_download_href'] = 'data:application/json;charset=utf-8;base64,' . $jsonB64;
        $data['json_filename'] = $id . '.json';

        // 4) Collect images {id}-NN.png as data-URIs (so no public path needed)
        $images = glob($baseDir . DIRECTORY_SEPARATOR . $id . '-*.png');
        sort($images, SORT_NATURAL); // ensure 00,01,02 ordering
        $data['images'] = [];

        foreach ($images as $imgPath) {
            // Read and embed as data URI
            $imgData = @file_get_contents($imgPath);
            if ($imgData === false)
                continue;
            $imgB64 = base64_encode($imgData);
            $data['images'][] = [
                'name' => basename($imgPath),
                'dataUri' => 'data:image/png;base64,' . $imgB64,
            ];
        }

        $data['from_redirect'] = !empty($_GET['redirected']) && $_GET['redirected'] == 'yes';

        if (!$data['is_mobile']) {
            $this->loadModel('collect/signature');
            // After you've validated the $id exists and loaded files...
            $mobileLink = $this->model_collect_signature->makeMobileLink($id, 3600); // valid 1h
            $data['mobile_link'] = $mobileLink;

            // Simple QR image (no deps). You can swap to a local QR library later.
            $data['mobile_qr_img_src'] = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($mobileLink);
        }

        $data['footer'] = $this->loadController('common/footer');


        $head_settings = ['page_title' => 'Signature Detection Research'];
        $data['head'] = $this->loadController('common/head', $head_settings);
        return $this->loadView('collect/thankyou.php', $data);
    }
}