<?= $head ?>

<section class="thankyou">
    <h1>Thank you for your submission!</h1>


    <p>Your submission ID:</p>
    <div class="submission-id"><?= htmlspecialchars($id) ?></div>

    <?php if (!empty($mobile_link)) { ?>
        <h2 class="qr-title">Continue on your phone</h2>
        <p class="qr-help">Open your camera and scan this code to capture signatures on your mobile device.</p>
        <div class="qr-box">
            <img src="<?= htmlspecialchars($mobile_qr_img_src) ?>" alt="QR code to open on mobile" />
            <p class="qr-url">
                <a href="<?= htmlspecialchars($mobile_link) ?>"><?= htmlspecialchars($mobile_link) ?></a>
            </p>
        </div>
    <?php } ?>

    <?php if (!empty($is_mobile)) { ?>
        <h2 class="qr-title">That's all! Thank you!</h2>
        <p>Have any questions, or want your data removed from the dataset? Contact me at robert.takacs.503[at]gmail.com</p>
        <br>
    <?php } ?>

    <?php if (!empty($json_download_href)) { ?>
        <a href="<?= $json_download_href ?>" download="<?= htmlspecialchars($json_filename ?? ($id . '.json')) ?>"
            class="btn-download">
            Download the data I’ve submitted (JSON)
        </a>
    <?php } ?>

    <?php if (!empty($images)) { ?>
        <h2>Your Signature Images</h2>
        <div class="images">
            <?php foreach ($images as $img) { ?>
                <figure>
                    <img src="<?= $img['dataUri'] ?>" alt="<?= htmlspecialchars($img['name']) ?>" />
                    <figcaption><?= htmlspecialchars($img['name']) ?></figcaption>
                </figure>
            <?php } ?>
        </div>
    <?php } else { ?>
        <p class="no-images">No signature images were found for this submission yet.</p>
    <?php } ?>

    <p>Find out more information about the project <a href="/collect/signature/info?from=thank_you_page">here</a>.</p>

    <?php if (!empty($from_redirect)) { ?>
        <p>You have already submitted a signature. We kindly ask you to not resubmit the same signature to the model.
        </p>
        <p> If someone else wants to submit their signature from this device, please click <a
                href="/collect/signature?reset=yes" class="btn">Submit Another Signature</a></p>
    <?php } ?>
</section>

<?= $footer ?>