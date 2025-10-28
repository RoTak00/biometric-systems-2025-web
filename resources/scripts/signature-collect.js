$(function () {
  // ===== jQuery document-ready =====
  // ====== Config ======
  const TARGET_SAMPLES = window.php_target_samples; // change if needed
  const LINE_COLOR = window.php_line_color; // black ink
  const BASE_WIDTH = window.php_line_width; // base line width (px at DPR=1)
  const SPEED_THINNING = window.php_speed_thinning; // make fast strokes slightly thinner

  // ====== State ======
  const $canvas = $("#canvas");
  const canvas = $canvas[0];
  const ctx = canvas.getContext("2d");
  const $counter = $("#counter");
  const $target = $("#target");
  const $toast = $("#toast");
  const $btnSave = $("#btnSave");
  const $btnClear = $("#btnClear");
  const $btnExport = $("#btnExport");
  $target.text(TARGET_SAMPLES);

  let dpr = Math.max(1, window.devicePixelRatio || 1);
  let drawing = false;

  // Data model
  // samples = [ { startedAt, strokes: [ { points:[{x,y,t}], width } ] } ]
  const samples = [];
  let currentSample = newSample();
  let lastPoint = null; // {x,y,t}
  let lastVelocity = 0; // px/ms
  let lastMid = null; // midpoint for smooth quadratic segments

  // ====== Helpers ======
  function newSample() {
    return { startedAt: performance.now(), strokes: [] };
  }

  function showToast(msg, ms = 1200) {
    $toast.text(msg).addClass("show");
    clearTimeout(showToast._t);
    showToast._t = setTimeout(() => $toast.removeClass("show"), ms);
  }

  function resize() {
    const img = snapshotCanvas();
    dpr = Math.max(1, window.devicePixelRatio || 1);
    canvas.width = Math.floor(window.innerWidth * dpr);
    canvas.height = Math.floor(window.innerHeight * dpr);
    canvas.style.width = "100vw";
    canvas.style.height = "100vh";
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.scale(dpr, dpr);
    clearCanvas();
    if (img) restoreSnapshot(img);
  }

  function clearCanvas() {
    ctx.save();
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.fillStyle = "#fff";
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.restore();
  }

  function snapshotCanvas() {
    try {
      return ctx.getImageData(0, 0, canvas.width / dpr, canvas.height / dpr);
    } catch (e) {
      return null;
    }
  }
  function restoreSnapshot(img) {
    const tmp = document.createElement("canvas");
    tmp.width = img.width;
    tmp.height = img.height;
    const tctx = tmp.getContext("2d");
    tctx.putImageData(img, 0, 0);
    ctx.drawImage(tmp, 0, 0, canvas.width / dpr, canvas.height / dpr);
  }

  function redrawFromModel() {
    clearCanvas();
    for (const stroke of currentSample.strokes) {
      drawFullStroke(stroke.points, stroke.width);
    }
  }

  function cssToCanvasPoint(e) {
    const rect = canvas.getBoundingClientRect();
    const x = e.clientX - rect.left;
    const y = e.clientY - rect.top;
    return { x, y };
  }

  function currentTime() {
    return performance.now() - currentSample.startedAt;
  }

  function velocity(p) {
    if (!lastPoint) return 0;
    const dx = p.x - lastPoint.x;
    const dy = p.y - lastPoint.y;
    const dist = Math.hypot(dx, dy);
    const dt = Math.max(1, p.t - lastPoint.t); // ms
    return dist / dt; // px per ms
  }

  function widthForVelocity(v) {
    if (!SPEED_THINNING) return BASE_WIDTH;
    const mul = Math.max(0.6, 1.0 - Math.min(0.8, v * 0.35));
    return BASE_WIDTH * mul;
  }

  function midpoint(a, b) {
    return { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2, t: b.t };
  }

  function beginStroke(p) {
    const w = widthForVelocity(0);
    const stroke = { points: [p], width: w };
    currentSample.strokes.push(stroke);

    ctx.lineCap = "round";
    ctx.lineJoin = "round";
    ctx.strokeStyle = LINE_COLOR;
    ctx.lineWidth = w;

    ctx.beginPath();
    ctx.moveTo(p.x, p.y);

    lastPoint = p;
    lastVelocity = 0;
    lastMid = p;
  }

  function extendStroke(p) {
    const v = velocity(p);
    const w = widthForVelocity(v);
    const stroke = currentSample.strokes[currentSample.strokes.length - 1];
    stroke.points.push(p);
    stroke.width = w;

    const m = midpoint(lastPoint, p);
    ctx.lineWidth = w;
    ctx.quadraticCurveTo(lastPoint.x, lastPoint.y, m.x, m.y);
    ctx.stroke();

    lastPoint = p;
    lastVelocity = v;
    lastMid = m;
  }

  function endStroke() {
    const stroke = currentSample.strokes[currentSample.strokes.length - 1];
    if (stroke && stroke.points.length === 1) {
      ctx.beginPath();
      ctx.arc(
        stroke.points[0].x,
        stroke.points[0].y,
        BASE_WIDTH / 2,
        0,
        Math.PI * 2
      );
      ctx.fillStyle = LINE_COLOR;
      ctx.fill();
    } else if (stroke && lastPoint && lastMid) {
      ctx.lineWidth = stroke.width;
      ctx.quadraticCurveTo(lastPoint.x, lastPoint.y, lastPoint.x, lastPoint.y);
      ctx.stroke();
    }
    lastPoint = null;
    lastVelocity = 0;
    lastMid = null;
  }

  function drawFullStroke(points, width) {
    if (!points || points.length === 0) return;
    ctx.lineCap = "round";
    ctx.lineJoin = "round";
    ctx.strokeStyle = LINE_COLOR;
    ctx.lineWidth = width || BASE_WIDTH;
    ctx.beginPath();
    ctx.moveTo(points[0].x, points[0].y);
    for (let i = 1; i < points.length; i++) {
      const a = points[i - 1];
      const b = points[i];
      const m = midpoint(a, b);
      ctx.quadraticCurveTo(a.x, a.y, m.x, m.y);
    }
    ctx.stroke();
  }

  // ====== Pointer Events via jQuery ======
  $canvas.on("pointerdown", function (e) {
    e.preventDefault();
    canvas.setPointerCapture &&
      canvas.setPointerCapture(e.originalEvent.pointerId);
    drawing = true;
    const { x, y } = cssToCanvasPoint(e.originalEvent);
    const p = { x, y, t: currentTime() };
    beginStroke(p);
  });

  const SUPPORTS_RAW = "onpointerrawupdate" in window;

  if (SUPPORTS_RAW) {
    $canvas.on("pointerrawupdate", function (e) {
      if (!drawing) return;
      e.preventDefault();
      const { x, y } = cssToCanvasPoint(e.originalEvent);
      const p = { x, y, t: currentTime() };
      extendStroke(p);
    });
  } else {
    $canvas.on("pointermove", function (e) {
      if (!drawing) return;
      e.preventDefault();
      const { x, y } = cssToCanvasPoint(e.originalEvent);
      const p = { x, y, t: currentTime() };
      extendStroke(p);
    });
  }

  function pointerUp(e) {
    if (!drawing) return;
    e.preventDefault();
    drawing = false;
    endStroke();
  }
  $canvas.on("pointerup pointercancel pointerleave", pointerUp);

  // ====== Controls (jQuery) ======

  $btnClear.on("click", function () {
    currentSample.strokes = [];
    redrawFromModel();
  });

  $btnSave.on("click", function () {
    if (!currentSample.strokes.length) {
      showToast("Nothing to save.");
      return;
    }

    if (samples.length >= TARGET_SAMPLES) {
      openConsentModal();
      return;
    }
    samples.push(currentSample);
    $counter.text(samples.length);
    showToast(`Saved sample ${samples.length}/${TARGET_SAMPLES}`);
    if (samples.length >= TARGET_SAMPLES) {
      $btnSave.prop("disabled", true);
      $btnExport.prop("disabled", false);
      openConsentModal();
    }
    currentSample = newSample();
    clearCanvas();
  });

  $btnExport.on("click", function () {
    const blob = new Blob([JSON.stringify(payload, null, 2)], {
      type: "application/json",
    });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = `signatures_${Date.now()}.json`;
    a.click();
    URL.revokeObjectURL(url);
    showToast("JSON exported.");
  });

  // Keyboard shortcuts
  $(document).on("keydown", function (e) {
    if (e.key === "Enter") {
      e.preventDefault();
      $btnSave.click();
    }

    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
      e.preventDefault();
      $btnClear.click();
    }
  });

  // ====== Init ======
  $(window).on("resize", resize);
  resize();
  clearCanvas();

  showToast(
    "Draw your signature. Use Undo/Clear if needed. Press Enter to save this sample."
  );

  window.openConsentModal = function (opts) {
    const cfg = Object.assign(
      {
        postUrl: "/collect/signature/submit",
        payload: {
          createdAt: new Date().toISOString(),
          appVersion: window.appVersion,
          device: {
            userAgent: navigator.userAgent,
            screen: {
              w: window.screen.width,
              h: window.screen.height,
              dpr: dpr,
            },
            supportsRawPointerUpdate: SUPPORTS_RAW,
          },
          targetSamples: TARGET_SAMPLES,
          samples,
          preload_guid: window.preload_guid,
        },
        title: "Submit your signature",
        policyText: `By clicking "Agree & Submit", you agree that the data you have anonymously submitted will be used in a university research study of student
                Robert Takacs of Universita La Sapienza Roma. The data may be made public if the study is published. If you wish to withdraw your consent at any time,
                or prefer that your submitted data not be published in any form, please send an e-mail to robert.takacs.503[at]gmail.com`,
        policyCheckboxText:
          "I have read and agree to the above-mentioned data collection terms, and I consent to them.",
        submitText: "Agree & Submit",
        onSuccess: () => showToast("Submitted."),
        onError: () => showToast("Submission failed"),
      },
      opts || {}
    );

    // Build DOM
    const $overlay = $(
      '<div class="sr-overlay" role="dialog" aria-modal="true"></div>'
    );
    const $modal = $('<div class="sr-modal" tabindex="-1"></div>');
    const $title = $("<h2></h2>").text(cfg.title);
    const $desc = $("<p></p>").text(cfg.policyText);

    const $row = $('<label class="sr-row"></label>');
    const $chk = $('<input type="checkbox" id="sr-consent">');
    const $lbl = $("<span></span>").text(cfg.policyCheckboxText);
    $row.append($chk, $lbl);

    const $error = $(
      '<div class="sr-error">Please accept the privacy policy to continue.</div>'
    );

    const $actions = $('<div class="sr-actions"></div>');
    const $cancel = $('<button type="button">Cancel</button>');
    const $submit = $(
      '<button type="button" class="sr-primary" disabled></button>'
    ).text(cfg.submitText);
    $actions.append($cancel, $submit);

    $modal.append($title, $desc, $row, $error, $actions);
    $overlay.append($modal);
    $("body").append($overlay);

    // Focus handling
    $modal.focus();
    function close() {
      $overlay.remove();
    }

    // Enable/disable submit
    $chk.on("change", function () {
      $submit.prop("disabled", !this.checked);
      $error.hide();
    });

    // Cancel
    $cancel.on("click", function () {
      close();
    });

    // Submit
    $submit.on("click", function () {
      if (!$chk.prop("checked")) {
        $error.show();
        return;
      }
      $submit.prop("disabled", true).text("Submitting...");
      $.ajax({
        url: cfg.postUrl,
        method: "POST",
        contentType: "application/json; charset=UTF-8",
        data: JSON.stringify(cfg.payload),
      })
        .done(function (res) {
          cfg.onSuccess && cfg.onSuccess(res);
          localStorage.setItem("signatures", res.guid);
          window.location = res.redirect;
          close();
        })
        .fail(function (xhr) {
          cfg.onError && cfg.onError(xhr);
          $submit.prop("disabled", false).text(cfg.submitText);
          $error.text("Submission failed. Please try again.").show();
        });
    });

    // Dismiss on ESC
    $(document).on("keydown.srmodal", function (e) {
      if (e.key === "Escape") {
        close();
        $(document).off("keydown.srmodal");
      }
    });

    // Block background scroll
    $("body").css("overflow", "hidden");
    $overlay.on("remove", function () {
      $("body").css("overflow", "");
    });
  };
}); // end document-ready
