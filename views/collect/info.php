<?= $head ?>

<section class="info">
    <h1>About This Project</h1>
    <p>
        This project focuses on <strong>biometric recognition of handwritten digital signatures</strong>, with a
        specific focus on attempting to find invariances between signatures performed with a mouse or trackpad,
        on the computer, and signatures performed on mobile devices.
    </p>
    <p>The project is performed by student Robert Takacs as an exam project for the Biometric Systems course held by
        Maria de Marsico of
        Università La Sapienza di Roma.</p>

    <h2>How It Works</h2>
    <p>
        Initially, participants will be chosen from a restricted group of individuals close to the student, and asked to
        perform their signature 5 times on the application and then submit it. In case not enough data is collected, the
        student will send the website to an uncontrolled group to collect data entries. A minimum of 50 data points are
        required for this project to be feasible.
    </p>
    <p>The system measures using a high frequency (given by, if available, the pointerrawupdate event, or the
        pointermove update), the points of the signature and also the timestamp of each signature point. The same
        signature is asked 5 times to ensure invariance to usual differences in signing. Ideally, one person would run
        the application twice, once on their computer and once on their mobile device. The system also recreates the
        signatures as png images for visualisation purposes and stores them.</p>
    <p>If they wish to, the user may then download the .json file containing all the information provided by them.</p>

    <div class="highlight">
        Data is used only for research and analysis in the context of signature dynamics. The data may be published as a
        dataset for further research.
    </div>

    <h2>Privacy & Data Handling</h2>
    <p>
        No identifying information is stored after your use of the web application. Your IP address is not stored. The
        only information related to your device is the user agent in order to differentiate between mobile and computer
        devices.
    </p>
    <p>This website saves one single cookie,
    <pre>guid</pre>, to your browser, in order to show you your submission when you re-enter the website. The cookie is
    valid for 30 days.</p>

    <?php if (empty($from_thank_you)) { ?>
        <div class="cta">
            <a href="/collect/signature" class="btn">Participate in the Study</a>
        </div>
    <?php } else { ?>
        <div class="cta">
            <a href="/collect/thankyou/id" class="btn">See your submission</a>
        </div>
    <?php } ?>
</section>

<?= $footer ?>