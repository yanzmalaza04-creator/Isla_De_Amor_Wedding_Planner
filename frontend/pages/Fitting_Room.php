<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/session.php';

$fittingUserId = filter_var(
    $_SESSION['user']['id'] ?? ($_SESSION['user_id'] ?? null),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
if ($fittingUserId === false || $fittingUserId === null) {
    header('Location: Login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fffaf7">
    <title>Virtual Fitting Room | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <link rel="stylesheet" href="../css/Fitting_Room.css?v=20261223-responsive-animated">
</head>
<body class="light-mode" data-theme-user-id="<?= (int)$fittingUserId ?>">
    <header class="fit-header">
        <a class="fit-brand" href="Home_page.php">
            <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="">
            <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>
        </a>
        <div class="d-flex align-items-center gap-2">
            <a class="fit-btn" href="Services.php"><i class="fa-solid fa-arrow-left"></i><span class="d-none d-sm-inline">Services</span></a>
            <button type="button" class="fit-theme" id="fittingThemeToggle" aria-label="Switch to dark mode" aria-pressed="false"><i class="fa-regular fa-moon"></i></button>
        </div>
    </header>

    <main class="fit-main">
        <section class="fit-title">
            <span class="fit-eyebrow">A private preview, just for you</span>
            <h1>Virtual Fitting Room</h1>
            <p>Preview available wedding gowns and suits with your camera. Your live video stays on this device and is never sent to our servers.</p>
        </section>

        <div class="fit-layout">
            <section class="fit-panel" aria-labelledby="cameraTitle">
                <h2 id="cameraTitle">Try on an outfit</h2>
                <div class="camera-consent">
                    <i class="fa-solid fa-shield-heart" aria-hidden="true"></i>
                    <div><strong>Camera permission is optional.</strong> When you choose “Enable camera,” the browser uses your camera only for this live preview. We do not record or upload the stream. The camera estimates pose and size; it does not identify gender. “Take photo” keeps a temporary snapshot in this page; “Save photo” downloads it to your device.</div>
                </div>
                <div class="fit-category-picker">
                    <span class="fit-footnote">Choose the outfit type you want the camera to recommend:</span>
                    <div class="outfit-filters" role="group" aria-label="Choose gown or suit">
                        <button type="button" class="outfit-filter" data-filter="gowns" aria-pressed="false">Gowns</button>
                        <button type="button" class="outfit-filter" data-filter="suits" aria-pressed="false">Suits</button>
                        <button type="button" class="outfit-filter active" data-filter="all" aria-pressed="true">Show all</button>
                    </div>
                </div>
                <div class="camera-placeholder" id="cameraPlaceholder">
                    <div><i class="fa-solid fa-camera d-block"></i><strong>Ready when you are</strong><div class="small mt-1">Tap Enable camera to start. Your browser will ask for permission.</div></div>
                </div>
                <div class="fit-stage" id="fitStage">
                    <video id="cameraVideo" playsinline muted></video>
                    <img class="photo-preview" id="photoPreview" alt="Uploaded fitting photo preview" hidden>
                    <canvas id="poseCanvas" aria-hidden="true"></canvas>
                </div>
                <p class="overlay-requirement" id="overlayRequirement" role="status" aria-live="polite" hidden></p>
                <div class="fit-actions">
                    <button class="fit-btn primary" type="button" id="enableCamera"><i class="fa-solid fa-camera"></i> Enable camera</button>
                    <button class="fit-btn" type="button" id="stopCamera" disabled><i class="fa-solid fa-stop"></i> Stop camera</button>
                    <button class="fit-btn" type="button" id="takePhoto" disabled><i class="fa-solid fa-camera-retro"></i> Take photo</button>
                    <button class="fit-btn" type="button" id="choosePhoto"><i class="fa-regular fa-image"></i> Use a photo</button>
                    <input id="photoInput" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" hidden>
                </div>
                <div class="fit-overlay-controls" id="overlayControls" hidden>
                    <p class="fit-footnote">Drag the outfit on your photo. Adjust its size and angle below. If pose detection misses, place it manually.</p>
                    <label for="overlayScale">Outfit size
                        <input id="overlayScale" type="range" min="0.5" max="2" step="0.01" value="1">
                    </label>
                    <label for="overlayRotation">Outfit angle
                        <input id="overlayRotation" type="range" min="-45" max="45" step="1" value="0">
                    </label>
                    <button class="fit-btn" type="button" id="resetOverlay">Reset placement</button>
                </div>
                <p class="fit-footnote mt-2">When your full body is detected, the camera preview freezes so you can review outfits. Use a front-facing JPG, PNG, or WebP up to 5 MB for photo mode; it is analyzed in this browser and is not uploaded.</p>
                <p class="fit-status" id="cameraStatus" role="status" aria-live="polite">Choose Gowns or Suits below to auto-select the first available item. Enter your height for a size estimate; on-body preview requires a transparent fitting PNG.</p>
                <div class="privacy-note"><strong><i class="fa-solid fa-lock"></i> On-device preview:</strong> Pose landmarks and snapshots are processed in this browser tab only. Nothing is uploaded.</div>

                <div class="outfit-heading"><h2>Available outfits</h2><small>Swipe to browse</small></div>
                <p class="fit-footnote">Choose Gowns or Suits to auto-select the first available item in that category; you can change the outfit anytime. Once your full body is detected, the room automatically recommends a size using camera proportions and your entered height. Weight is optional and typed in, not measured. The camera does not identify gender. Items without a transparent fitting PNG can still be selected and booked, but cannot be overlaid on your body. If the Services editor has no sizes configured, the listed sizes are estimates only; confirm actual size availability with the planner. A fitting preview does not reserve an item.</p>
                <div class="outfit-list" id="outfitList" aria-live="polite"><p class="fit-footnote">Loading available gowns and suits…</p></div>
                <div class="fit-controls">
                    <label for="outfitSize">Selected outfit size
                        <select id="outfitSize" disabled><option value="">Choose an outfit first</option></select>
                    </label>
                    <label for="heightCm">Your height (cm)
                        <input id="heightCm" type="number" min="80" max="250" step="0.1" inputmode="decimal" placeholder="e.g. 165">
                    </label>
                    <label for="weightKg">Your weight (kg)
                        <input id="weightKg" type="number" min="10" max="350" step="0.1" inputmode="decimal" placeholder="e.g. 60">
                    </label>
                    <div class="fit-footnote align-self-end">Height is needed to scale the camera estimate. Weight is optional and entered by you; the camera does not measure it.</div>
                </div>
                <div class="estimate" id="sizeEstimate" aria-live="polite">
                    <strong>Recommended size: —</strong>
                    <div class="fit-recommendation" id="outfitRecommendation">Choose Gowns or Suits, enter your height, and allow full-body detection for an outfit and size suggestion.</div>
                    <div class="fit-footnote mt-1">Enter your height and allow pose detection for an automatic estimate. Weight can refine the estimate if you choose to enter it. Camera distance, pose, and clothing can affect results; this is not a measurement or tailoring guarantee.</div>
                    <div class="estimate-grid"><span>Shoulder width: —</span><span>Waist/hip width: —</span></div>
                </div>
                <table class="size-chart" aria-label="Approximate size guide">
                    <thead><tr><th>Size</th><th>Shoulder width* (cm)</th><th>Waist width* (cm)</th></tr></thead>
                    <tbody><tr><td>XS</td><td>36–38</td><td>28–30</td></tr><tr><td>S</td><td>39–41</td><td>31–33</td></tr><tr><td>M</td><td>42–44</td><td>34–36</td></tr><tr><td>L</td><td>45–47</td><td>37–39</td></tr><tr><td>XL</td><td>48–50</td><td>40–42</td></tr><tr><td>XXL</td><td>51–54</td><td>43–46</td></tr></tbody>
                </table>
                <p class="fit-footnote mt-2">*Illustrative size guide only. Camera-based shoulder and waist/hip width estimates are approximate. Always confirm the chosen size with the planner or tailor.</p>
            </section>

            <aside class="fit-panel">
                <h2>Your fitting photos</h2>
                <p class="fit-footnote mt-2">Photos stay in this page's memory until you leave. Save photo downloads a copy to your device; it is not uploaded.</p>
                <div class="gallery-grid" id="photoGallery"></div>
                <div class="compare-grid" id="compareGrid" aria-label="Outfit comparison"></div>
                <div class="book-actions">
                    <button class="fit-btn" type="button" id="cancelFitting">Cancel</button>
                    <button class="fit-btn primary" type="button" id="bookFitting">Book Now</button>
                </div>
                <p class="fit-footnote mt-3">Your selected gowns, suits, size estimate, height and weight can be carried into the booking form. You can edit them there.</p>
            </aside>
        </div>
    </main>

    <script type="module" src="../js/Fitting_Room.js?v=20261222-photo-overlay"></script>
</body>
</html>
