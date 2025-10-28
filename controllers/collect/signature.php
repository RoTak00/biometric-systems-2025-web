<?php

class CollectSignatureController extends BaseController
{


    public function index()
    {
        $data = [];

        // Allow resetting the user's GUID and submitting a new entry.
        if (!empty($this->request->get['reset']) && $this->request->get['reset'] == 'yes') {
            setcookie('guid', '', time() - 3600, '/', '', true, true);
            unset($_COOKIE['guid']);
        }



        $this->loadModel('collect/signature');

        $uaIsMobile = $this->model_collect_signature->isMobileUA();
        $preload_guid = null;
        if ($uaIsMobile) {


            // Mobile unlock params (from QR)
            $guid = $this->request->get['guid'] ?? null;
            $m = $this->request->get['m'] ?? null;
            $exp = $this->request->get['exp'] ?? null;
            $sig = $this->request->get['sig'] ?? null;

            $mobileUnlockOk = $this->model_collect_signature->isValidMobileUnlock($guid, $exp, $sig);


            // check if the set cookie matches the guid 
            if (isset($_COOKIE['guid'])) {
                // remove the "mobile" from the cookie 
                $cookie_guid = substr($_COOKIE['guid'], 0, -7);
                if ($guid == $cookie_guid) {
                    $this->response->redirect('collect/thankyou/id/' . $_COOKIE['guid']);
                    return;
                }
            }


            if (!$mobileUnlockOk || $m != '1') {
                $this->response->redirect('collect/signature/mobile_info');
                return;
            }

            setcookie('guid', '', time() - 3600, '/', '', true, true);
            unset($_COOKIE['guid']);
            $preload_guid = $guid . '-mobile';
        }

        // if GUID is set, redirect to thank you, mark that the page was accessed by this redirect
        if (isset($_COOKIE['guid'])) {
            $this->response->redirect('collect/thankyou/id/' . $_COOKIE['guid'] . '&redirected=yes');
            return;
        }


        $this->response->addStyle('/resources/css/common/canvas.css');

        global $VERSION;
        $this->response->localiseScripts([
            'php_target_samples' => 5,
            'php_line_color' => '#000000',
            'php_line_width' => 2.2,
            'php_speed_thinning' => true,
            'preload_guid' => $preload_guid,
            'appVersion' => $VERSION,
        ]);

        $this->response->addScript("/resources/scripts/signature-collect.js");

        $data['info_url'] = $this->url->link('collect/signature/info');
        $data['footer'] = $this->loadController('common/footer');


        $head_settings = ['page_title' => 'Signature Detection Research'];
        $data['head'] = $this->loadController('common/head', $head_settings);
        return $this->loadView('collect/index.php', $data);
    }

    public function info()
    {
        $data = [];

        $data['footer'] = $this->loadController('common/footer');

        if (!empty($this->request->get['from']) && $this->request->get['from'] == 'thank_you_page') {
            $data['from_thank_you'] = true;
        }


        $head_settings = ['page_title' => 'Signature Detection Research'];
        $data['head'] = $this->loadController('common/head', $head_settings);
        return $this->loadView('collect/info.php', $data);
    }

    public function mobile_info()
    {
        $data = [];

        $data['footer'] = $this->loadController('common/footer');

        $head_settings = ['page_title' => 'Signature Detection Research'];
        $data['head'] = $this->loadController('common/head', $head_settings);
        return $this->loadView('collect/mobile_info.php', $data);
    }

    public function submit()
    {
        header('Content-Type: application/json; charset=UTF-8');

        $json = [];
        if ($this->request->server['REQUEST_METHOD'] != 'POST') {
            http_response_code(405);
            $json['error'] = "Method not allowed";
            echo json_encode($json);
            return;
        }

        // 2) Read + parse JSON
        $content = file_get_contents('php://input');
        $data = json_decode($content, true);

        if (!is_array($data) || empty($data['samples'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON body or missing samples']);
            return;
        }

        // 3) Generate GUID (URL-safe hex)
        $guid = bin2hex(random_bytes(16));

        if (!empty($data['preload_guid'])) {
            $guid = $data['preload_guid'];
        }

        // 4) Storage locations (adjust paths to your project)
        $baseDir = __DIR__ . '/../../system/storage/signatures';
        if (!is_dir($baseDir)) {
            if (!@mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to create storage directory']);
                return;
            }
        }

        // check if files with this guid already exist 
        $files = glob($baseDir . '/' . $guid . '*');
        if (count($files) > 0) {
            http_response_code(400);
            echo json_encode(['error' => 'GUID already exists ' . $guid]);
            return;
        }

        $this->loadModel('collect/signature');
        // Generate image for each sample
        foreach ($data['samples'] as $i => &$sample) {
            $imgGuid = $guid . '-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $imgPath = $baseDir . '/' . $imgGuid . '.png';
            try {
                $this->model_collect_signature->renderSignaturePng(['samples' => [$sample]], $imgPath, 1024, 512, 20);
                $sample['image'] = basename($imgPath); // add image file name to JSON
                $imageFiles[] = basename($imgPath);
            } catch (Throwable $e) {
                $sample['image_error'] = $e->getMessage();
            }
        }

        // Save full JSON including image references
        $jsonPath = $baseDir . '/' . $guid . '.json';
        file_put_contents($jsonPath, json_encode($data, JSON_PRETTY_PRINT));

        // set cookie 
        setcookie('guid', $guid, time() + (86400 * 30 * 30), "/"); // 86400 = 1 day

        echo json_encode([
            'guid' => $guid,
            'json_file' => basename($jsonPath),
            'image_files' => $imageFiles,
            'redirect' => '/collect/thankyou/id/' . $guid
        ]);

    }


}