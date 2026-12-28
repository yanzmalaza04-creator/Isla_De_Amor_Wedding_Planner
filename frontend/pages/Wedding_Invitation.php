<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/session.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>

<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Create and share your digital wedding invitation with <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>.">
    <meta name="theme-color" content="#fffaf7">
    <title>Wedding Invitation | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=DM+Sans:wght@400;500;600;700&family=Great+Vibes&family=Playfair+Display:wght@400;600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/Wedding_Invitation.css?v=20261228-gallery-frames">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

<body class="invitation-editor-view" data-theme-user-id="<?= (int)($_SESSION['user']['id'] ?? 0) ?>">

    <header class="topbar no-print">
        <div class="container-fluid px-3 d-flex justify-content-between align-items-center">
            <div>
                <div class="brand"><i class="fa-regular fa-envelope"></i> <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></div>
                <small>Wedding Invitation Creator</small>
            </div>
            <div class="topbar-actions">
                <a href="Wedding_Invitation_RSVP.php?manage=1" class="btn btn-outline-custom" id="topInvitationRsvpLink">
                    <i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i> RSVP
                </a>
                <a href="Home_page.php" class="btn btn-outline-custom">
                    <i class="fa-solid fa-house" aria-hidden="true"></i> Home
                </a>
                <button type="button" id="pageThemeToggle" class="nav-icon-btn theme-toggle page-theme-toggle" aria-label="Switch to dark mode" aria-pressed="false"><span class="page-theme-icon" aria-hidden="true"><i class="fa-regular fa-moon"></i></span></button>
            </div>
        </div>
    </header>

    <main class="container-fluid editor-shell">

        <div id="sharedNotice" class="invitation-guest-toolbar d-none no-print">
            <span>You're viewing a private celebration shared with you.</span>
            <div class="guest-toolbar-controls">
                <button type="button" id="invitationMusicToggle" class="guest-control-btn" aria-label="Play invitation music" title="Play invitation music" aria-pressed="false"><i class="fa-solid fa-music" aria-hidden="true"></i><span>Music Off</span></button>
                <button type="button" id="guestThemeToggle" class="guest-control-btn" aria-label="Switch theme" aria-pressed="false"><span class="guest-theme-icon"><i class="fa-regular fa-moon"></i></span></button>
            </div>
        </div>

        <div class="row g-4">

            <!-- INVITATION EDITOR -->
            <div class="col-lg-5 no-print" id="editorColumn">
                <section class="editor-panel">
                    <h4>Create Your Invitation</h4>
                    <p class="text-muted small">Edit your details and see the changes instantly.</p>

                    <form id="invitationForm">
                        <div class="editor-section">
                            <h6 class="section-title">Couple's Names</h6>
                            <label class="form-label" for="brideName">Bride's Name</label>
                            <input class="form-control mb-3" id="brideName" maxlength="100" required>

                            <label class="form-label" for="groomName">Groom's Name</label>
                            <input class="form-control" id="groomName" maxlength="100" required>
                        </div>

                        <div class="editor-section">
                            <h6 class="section-title">Wedding Entourage & Family</h6>
                            <p class="text-muted small">Add the names you want guests to see. Put one person or couple on each line (up to 20 entries per role). Leave any role blank to hide it from the invitation.</p>

                            <div class="entourage-editor-group">
                                <h6>Couple's Parents</h6>
                                <div class="entourage-editor-grid">
                                    <div>
                                        <label class="form-label" for="brideParents">Bride's Parents</label>
                                        <textarea class="form-control" id="brideParents" rows="2" maxlength="2400" placeholder="One person or couple per line"></textarea>
                                    </div>
                                    <div>
                                        <label class="form-label" for="groomParents">Groom's Parents</label>
                                        <textarea class="form-control" id="groomParents" rows="2" maxlength="2400" placeholder="One person or couple per line"></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="entourage-editor-group">
                                <h6>Sponsors</h6>
                                <div class="entourage-editor-grid">
                                    <div>
                                        <label class="form-label" for="principalSponsors">Principal Sponsors</label>
                                        <textarea class="form-control" id="principalSponsors" rows="3" maxlength="2400" placeholder="One person or couple per line"></textarea>
                                    </div>
                                    <div>
                                        <label class="form-label" for="secondarySponsors">Secondary Sponsors</label>
                                        <textarea class="form-control" id="secondarySponsors" rows="3" maxlength="2400" placeholder="One person or couple per line"></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="entourage-editor-group">
                                <h6>Wedding Party</h6>
                                <div class="entourage-editor-grid">
                                    <div>
                                        <label class="form-label" for="maidOfHonor">Maid / Matron of Honor</label>
                                        <textarea class="form-control" id="maidOfHonor" rows="2" maxlength="2400" placeholder="One name per line"></textarea>
                                    </div>
                                    <div>
                                        <label class="form-label" for="bestMan">Best Man</label>
                                        <textarea class="form-control" id="bestMan" rows="2" maxlength="2400" placeholder="One name per line"></textarea>
                                    </div>
                                    <div>
                                        <label class="form-label" for="bridesmaids">Bridesmaids</label>
                                        <textarea class="form-control" id="bridesmaids" rows="3" maxlength="2400" placeholder="One name per line"></textarea>
                                    </div>
                                    <div>
                                        <label class="form-label" for="groomsmen">Groomsmen</label>
                                        <textarea class="form-control" id="groomsmen" rows="3" maxlength="2400" placeholder="One name per line"></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="entourage-editor-group">
                                <h6>Ceremony Roles</h6>
                                <div class="entourage-editor-grid">
                                    <div>
                                        <label class="form-label" for="flowerGirls">Flower Girls</label>
                                        <textarea class="form-control" id="flowerGirls" rows="2" maxlength="2400" placeholder="One name per line"></textarea>
                                    </div>
                                    <div>
                                        <label class="form-label" for="ringBearer">Ring Bearer</label>
                                        <textarea class="form-control" id="ringBearer" rows="2" maxlength="2400" placeholder="One name per line"></textarea>
                                    </div>
                                    <div>
                                        <label class="form-label" for="coinBearer">Coin Bearer</label>
                                        <textarea class="form-control" id="coinBearer" rows="2" maxlength="2400" placeholder="One name per line"></textarea>
                                    </div>
                                    <div>
                                        <label class="form-label" for="bibleBearer">Bible Bearer</label>
                                        <textarea class="form-control" id="bibleBearer" rows="2" maxlength="2400" placeholder="One name per line"></textarea>
                                    </div>
                                    <div>
                                        <label class="form-label" for="candleSponsors">Candle Sponsors</label>
                                        <textarea class="form-control" id="candleSponsors" rows="2" maxlength="2400" placeholder="One person or couple per line"></textarea>
                                    </div>
                                    <div>
                                        <label class="form-label" for="veilSponsors">Veil Sponsors</label>
                                        <textarea class="form-control" id="veilSponsors" rows="2" maxlength="2400" placeholder="One person or couple per line"></textarea>
                                    </div>
                                    <div>
                                        <label class="form-label" for="cordSponsors">Cord Sponsors</label>
                                        <textarea class="form-control" id="cordSponsors" rows="2" maxlength="2400" placeholder="One person or couple per line"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="editor-section">
                            <h6 class="section-title">Wedding Date & Venue</h6>
                            <label class="form-label" for="weddingDate">Wedding Date</label>
                            <input type="date" class="form-control mb-3" id="weddingDate" required>

                            <label class="form-label" for="weddingTime">Wedding Time</label>
                            <input type="time" class="form-control mb-3" id="weddingTime" value="16:00" required>

                            <label class="form-label" for="venueName">Venue Name</label>
                            <input class="form-control mb-3" id="venueName" maxlength="160" required>

                            <label class="form-label" for="venueAddress">Venue Address</label>
                            <input class="form-control mb-3" id="venueAddress" maxlength="200">
                            <label class="form-label" for="receptionVenue">Reception Venue (optional)</label>
                            <input class="form-control mb-3" id="receptionVenue" maxlength="180" placeholder="Reception venue name">
                            <label class="form-label" for="receptionAddress">Reception Address (optional)</label>
                            <input class="form-control mb-3" id="receptionAddress" maxlength="200" placeholder="Address or location">
                            <fieldset class="dress-code-editor mb-3">
                                <legend class="form-label mb-1">Dress Code Colors (optional)</legend>
                                <small class="form-text d-block mb-2">Choose the colors guests may wear. Only color swatches will appear on the invitation.</small>
                                <div class="dress-code-choice-grid">
                                    <label class="dress-code-choice"><input type="checkbox" name="dressCodeColors" value="blush"><span class="dress-code-choice-swatch" style="--dress-code-color:#e8a6b8"></span><span>Blush</span></label>
                                    <label class="dress-code-choice"><input type="checkbox" name="dressCodeColors" value="rose"><span class="dress-code-choice-swatch" style="--dress-code-color:#c45b76"></span><span>Rose</span></label>
                                    <label class="dress-code-choice"><input type="checkbox" name="dressCodeColors" value="burgundy"><span class="dress-code-choice-swatch" style="--dress-code-color:#7a263a"></span><span>Burgundy</span></label>
                                    <label class="dress-code-choice"><input type="checkbox" name="dressCodeColors" value="champagne"><span class="dress-code-choice-swatch" style="--dress-code-color:#e8d3a5"></span><span>Champagne</span></label>
                                    <label class="dress-code-choice"><input type="checkbox" name="dressCodeColors" value="terracotta"><span class="dress-code-choice-swatch" style="--dress-code-color:#c87852"></span><span>Terracotta</span></label>
                                    <label class="dress-code-choice"><input type="checkbox" name="dressCodeColors" value="sage"><span class="dress-code-choice-swatch" style="--dress-code-color:#a3b18a"></span><span>Sage</span></label>
                                    <label class="dress-code-choice"><input type="checkbox" name="dressCodeColors" value="emerald"><span class="dress-code-choice-swatch" style="--dress-code-color:#1b6b50"></span><span>Emerald</span></label>
                                    <label class="dress-code-choice"><input type="checkbox" name="dressCodeColors" value="dusty-blue"><span class="dress-code-choice-swatch" style="--dress-code-color:#7897b5"></span><span>Dusty blue</span></label>
                                    <label class="dress-code-choice"><input type="checkbox" name="dressCodeColors" value="lavender"><span class="dress-code-choice-swatch" style="--dress-code-color:#b7a1d4"></span><span>Lavender</span></label>
                                    <label class="dress-code-choice"><input type="checkbox" name="dressCodeColors" value="navy"><span class="dress-code-choice-swatch" style="--dress-code-color:#23395b"></span><span>Navy</span></label>
                                </div>
                            </fieldset>
                            <label class="form-label" for="mapUrl">Google Maps Link (optional)</label>
                            <input class="form-control" id="mapUrl" maxlength="500" type="url" placeholder="https://maps.google.com/...">
                        </div>

                        <div class="editor-section">
                            <h6 class="section-title">Invitation Text</h6>
                            <label class="form-label" for="invitationMessage">Invitation Message</label>
                            <textarea class="form-control mb-3" id="invitationMessage" rows="3" maxlength="800">Together with our families, we joyfully invite you to celebrate our wedding. Your presence will make our day more special.</textarea>

                            <label class="form-label" for="loveStory">Our Love Story</label>
                            <textarea class="form-control mb-3" id="loveStory" rows="4" maxlength="1500" placeholder="Write your love story..."></textarea>

                            <label class="form-label" for="closingText">Closing Message</label>
                            <input class="form-control" id="closingText" maxlength="200" value="We can't wait to celebrate with you!">
                        </div>

                        <div class="editor-section">
                            <h6 class="section-title">Design & Colors</h6>

                            <label class="form-label" for="primaryColor">Names / Text Color</label>
                            <input type="color" class="form-control form-control-color w-100 mb-3" id="primaryColor" value="#b85c78">

                            <label class="form-label" for="accentColor">Accent / Border Color</label>
                            <input type="color" class="form-control form-control-color w-100 mb-3" id="accentColor" value="#c5a46d">

                            <label class="form-label" for="paperColor">Paper Color</label>
                            <input type="color" class="form-control form-control-color w-100 mb-3" id="paperColor" value="#fffaf7">

                            <label class="form-label" for="fontStyle">Font Style</label>
                            <select class="form-select mb-3" id="fontStyle">
                                <option value='"Playfair Display", serif'>Elegant Serif</option>
                                <option value="Georgia, serif">Classic</option>
                                <option value="Arial, sans-serif">Modern Sans Serif</option>
                                <option value='"Times New Roman", serif'>Traditional</option>
                            </select>

                            <label class="form-label" for="designStyle">Choose your inside invitation design</label>
                            <select class="form-select" id="designStyle" aria-describedby="designStyleHelp">
                                <option value="design-floral">Romantic Floral</option>
                                <option value="design-classic">Classic Elegant</option>
                                <option value="design-modern">Modern Minimalist</option>
                                <option value="design-rose">Rose Romance</option>
                                <option value="design-ocean">Ocean Romance</option>
                                <option value="design-gold">Golden Luxe</option>
                                <option value="design-garden">Garden Botanical</option>
                                <option value="design-vintage">Vintage Lace</option>
                                <option value="design-royal">Royal Navy &amp; Gold</option>
                                <option value="design-sunset">Tropical Sunset</option>
                            </select>
                            <small id="designStyleHelp" class="d-block text-muted mt-2">Choose a wedding design to update the invitation card and photo frames. Your text and colors stay editable.</small>
                            <div id="designStyleChoices" class="design-style-gallery" role="group" aria-label="Choose from ten wedding card designs"></div>

                            <label class="form-label mt-3" for="photoFrame">Photo frame</label>
                            <select class="form-select" id="photoFrame">
                                <option value="">Default (rounded)</option>
                                <option value="frame-circle">Circle</option>
                                <option value="frame-oval">Oval</option>
                                <option value="frame-arch">Arch</option>
                                <option value="frame-heart">Heart</option>
                                <option value="frame-hexagon">Hexagon</option>
                                <option value="frame-diamond">Diamond</option>
                                <option value="frame-squircle">Squircle</option>
                                <option value="frame-polaroid">Polaroid</option>
                                <option value="frame-ring">Ring</option>
                                <option value="frame-leaf">Leaf</option>
                            </select>

                            <label class="form-label mt-3" for="coverDesign">Choose your wedding cover card</label>
                            <select class="form-select" id="coverDesign" aria-describedby="coverDesignHelp">
                                <option value="blush-garden">Blush Garden</option>
                                <option value="ivory-heirloom">Ivory Heirloom</option>
                                <option value="champagne-pearl">Champagne Pearl</option>
                                <option value="sage-estate">Sage Estate</option>
                                <option value="midnight-gold">Midnight Gold</option>
                                <option value="black-tie">Black Tie</option>
                                <option value="botanical-vows">Botanical Vows</option>
                                <option value="french-romance">French Romance</option>
                                <option value="terracotta-sunset">Terracotta Sunset</option>
                                <option value="modern-minimal">Modern Minimal</option>
                            </select>
                            <small id="coverDesignHelp" class="d-block text-muted mt-2">Choose the first card guests see before opening your invitation. Your choice is saved and shared with your RSVP link.</small>
                            <div id="coverDesignPreview" class="recipient-cover-card cover-design-editor-preview cover-design-blush-garden" aria-label="Live wedding invitation cover preview">
                                <span class="recipient-cover-flower" aria-hidden="true">✿</span>
                                <p class="recipient-cover-eyebrow">A LITTLE NOTE FROM OUR HEARTS</p>
                                <div class="recipient-cover-seal" id="coverDesignPreviewSeal" aria-hidden="true">B &amp; G</div>
                                <h2 class="recipient-cover-title">You're invited</h2>
                                <p class="recipient-cover-subtitle">to celebrate our love</p>
                                <p class="recipient-cover-names" id="coverDesignPreviewNames">BRIDE &amp; GROOM</p>
                                <span class="recipient-cover-open">Open Invitation ♡</span>
                                <small>Please open our invitation with love</small>
                            </div>
                        </div>

                        <div class="editor-section">
                            <h6 class="section-title">Background Music</h6>
                            <label class="form-label" for="invitationMusicFile">Music for your guests</label>
                            <input type="file" class="form-control mb-2" id="invitationMusicFile" accept="audio/mpeg,audio/ogg,audio/mp4,audio/aac,audio/wav,.mp3,.ogg,.m4a,.aac,.wav">
                            <button type="button" class="btn btn-sm btn-outline-custom mb-2" id="uploadInvitationMusic"><i class="fa-solid fa-upload me-1"></i>Upload Music</button>
                            <input type="url" class="form-control mb-2" id="musicUrl" readonly aria-label="Uploaded invitation music URL" placeholder="No music uploaded yet">
                            <button type="button" class="btn btn-sm btn-outline-custom mb-2" id="invitationMusicPreviewToggle" aria-label="Play music preview" title="Play music preview" aria-pressed="false" hidden disabled><i class="fa-solid fa-music" aria-hidden="true"></i> <span>Preview Music</span></button>
                            <button type="button" class="btn btn-sm btn-outline-custom" id="removeInvitationMusic">Remove Music</button>
                            <small class="d-block text-muted mt-2">MP3, OGG, M4A, AAC, or WAV; maximum 5 MB. Guests tap Music to play it because browsers block automatic audio.</small>
                        </div>

                        <div class="editor-section">
                            <h6 class="section-title">Upload Photos</h6>

                            <label class="form-label" for="couplePhoto">Couple Photo</label>
                            <input type="file" class="form-control mb-2" id="couplePhoto" accept="image/jpeg,image/png,image/webp">
                            <img id="couplePhotoThumb" class="upload-thumb mb-2 invitation-image-view-trigger" alt="Couple photo preview; click to view full-size" tabindex="0" role="button" title="Click to view full-size" hidden>
                            <button type="button" class="btn btn-sm btn-outline-custom mb-3" id="removeCouplePhoto">Remove Couple Photo</button>

                            <label class="form-label" for="storyPhoto">Love Story Photo</label>
                            <input type="file" class="form-control mb-2" id="storyPhoto" accept="image/jpeg,image/png,image/webp">
                            <img id="storyPhotoThumb" class="upload-thumb mb-2 invitation-image-view-trigger" alt="Love story photo preview; click to view full-size" tabindex="0" role="button" title="Click to view full-size" hidden>
                            <button type="button" class="btn btn-sm btn-outline-custom" id="removeStoryPhoto">Remove Story Photo</button>
                            <small class="d-block text-muted mt-2">These photos appear on your shared invitation. Click or tap a photo to view it full-size. Use compressed photos under 1 MB for better saving and sharing.</small>

                            <label class="form-label mt-3" for="galleryFiles">Extra gallery photos (up to 6)</label>
                            <input type="file" class="form-control mb-2" id="galleryFiles" accept="image/jpeg,image/png,image/webp" multiple>
                            <div id="galleryThumbs" class="invitation-gallery-thumbs" aria-label="Selected gallery photos"></div>
                            <small id="galleryCount" class="d-block text-muted" aria-live="polite">0/6 photos</small>
                            <small class="d-block text-muted mt-1">Photos are resized to 1000px and saved with your invitation.</small>
                        </div>

                        <div class="editor-section">
                            <button type="submit" class="btn btn-primary-custom w-100" id="saveInvitation">
                                <i class="fa-regular fa-floppy-disk me-2"></i>Save Invitation
                            </button>
                            <p id="editorStatus" class="status-message" role="status"></p>
                        </div>
                    </form>
                </section>
            </div>

            <!-- INVITATION PREVIEW -->
            <div class="col-lg-7" id="previewColumn">
                <section class="preview-panel">
                    <div class="preview-heading no-print">
                        <div>
                            <h4>Live Preview</h4>
                            <small class="text-muted">Your invitation updates automatically.</small>
                        </div>

                        <div class="action-row invitation-owner-controls">
                            <label class="publish-switch-wrap" for="invitationPublishToggle"><span id="publishStatusLabel">Public link is unavailable</span><input type="checkbox" id="invitationPublishToggle" role="switch" aria-checked="false"></label>
                            <a class="btn btn-outline-custom" id="manageRSVPsLink" href="Wedding_Invitation_RSVP.php?manage=1">
                                <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i> RSVP Responses
                            </a>
                            <button class="btn btn-outline-custom" type="button" id="copyInvitationLink">
                                <i class="fa-solid fa-link"></i> Copy Link
                            </button>
                            <button class="btn btn-outline-custom" type="button" id="shareInvitation">
                                <i class="fa-solid fa-share-nodes"></i> Share
                            </button>
                            <button class="btn btn-outline-custom" type="button" id="downloadPdf">
                                <i class="fa-solid fa-file-pdf"></i> Print / PDF
                            </button>
                        </div>
                    </div>

                    <nav class="invitation-section-nav" aria-label="Invitation sections">
                        <a href="#invitationCard">The Invitation</a><a href="#invitationStory">Our Story</a><a href="#invitationDetails">Details</a><a id="invitationRSVPLink" href="Wedding_Invitation_RSVP.php?manage=1">RSVP</a>
                    </nav>
                    <article id="invitationCard" class="invitation-card design-floral">
                        <p class="invitation-kicker">Together with our families</p>

                        <p id="previewMessage" class="invitation-intro"></p>
                        <img id="previewCouplePhoto" class="couple-photo invitation-image-view-trigger" alt="Couple portrait; click to view full-size" tabindex="0" role="button" title="Click to view full-size" hidden>

                        <div id="previewBride" class="couple-names">Bride's Name</div>
                        <div class="ampersand">and</div>
                        <div id="previewGroom" class="couple-names">Groom's Name</div>

                        <div class="invitation-details" id="invitationDetails">
                            <div class="detail-item">
                                <i class="fa-regular fa-calendar"></i>
                                <span class="detail-label">Wedding Date</span>
                                <span id="previewDate" class="detail-value">Choose a date</span>
                            </div>
                            <div class="detail-item">
                                <i class="fa-regular fa-clock"></i>
                                <span class="detail-label">Wedding Time</span>
                                <span id="previewTime" class="detail-value">4:00 PM</span>
                            </div>
                            <div class="detail-item">
                                <i class="fa-solid fa-location-dot"></i>
                                <span class="detail-label">Venue</span>
                                <span id="previewVenue" class="detail-value">Your wedding venue</span>
                                <small id="previewAddress"></small>
                            </div>
                        </div>

                        <section class="invitation-extra-details" id="invitationExtraDetails">
                            <h3 class="story-heading">Reception & Celebration</h3>
                            <div id="previewReception" class="extra-detail-text"></div>
                            <section id="previewDressCodeSection" class="invitation-dress-code" hidden>
                                <h3 class="story-heading">Dress Code Colors</h3>
                                <div id="previewDressCodeColors" class="dress-code-color-palette" role="list" aria-label="Dress code color swatches"></div>
                            </section>
                            <a id="previewMapLink" class="invitation-map-link" target="_blank" rel="noopener noreferrer" hidden><i class="fa-solid fa-map-location-dot"></i> View Location on Google Maps</a>
                        </section>
                        <section class="invitation-party" id="invitationParty" hidden>
                            <h3 class="story-heading">The Entourage</h3>
                            <div id="previewPartyGroups"></div>
                        </section>
                        <h3 class="story-heading" id="invitationStory">Our Love Story</h3>
                        <img id="previewStoryPhoto" class="story-photo invitation-image-view-trigger" alt="Our love story; click to view full-size" tabindex="0" role="button" title="Click to view full-size" hidden>
                        <p id="previewStory" class="story-text"></p>
                        <section class="invitation-gallery" id="invitationGallery">
                            <h3 class="story-heading">A Few Moments</h3>
                            <div class="invitation-gallery-grid"><img id="galleryCouplePhoto" class="invitation-image-view-trigger" alt="Couple portrait; click to view full-size" tabindex="0" role="button" title="Click to view full-size" hidden><img id="galleryStoryPhoto" class="invitation-image-view-trigger" alt="A moment from our story; click to view full-size" tabindex="0" role="button" title="Click to view full-size" hidden></div>
                        </section>

                        <h3 class="countdown-title">Countdown to Our Wedding</h3>
                        <div class="countdown">
                            <div class="count-box"><strong id="countDays">0</strong><span>Days</span></div>
                            <div class="count-box"><strong id="countHours">00</strong><span>Hours</span></div>
                            <div class="count-box"><strong id="countMinutes">00</strong><span>Minutes</span></div>
                            <div class="count-box"><strong id="countSeconds">00</strong><span>Seconds</span></div>
                        </div>
                        <p id="countdownStatus" class="small"></p>

                        <a id="invitationCardRSVPButton" class="invitation-rsvp-button no-print" href="#" hidden>
                            <i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i> RSVP Now
                        </a>
                        <p id="previewClosing" class="closing-message"></p>
                        <div class="invitation-footer">
                            <div class="heart">♥</div>
                            <div>With love,</div>
                            <strong id="previewSignature"></strong>
                            <img class="invitation-brand-logo" src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> logo">
                            <div class="mt-2 small"><?= htmlspecialchars(mb_strtoupper(app_site_name(), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </article>

                    <p id="previewStatus" class="status-message no-print" role="status"></p>
                </section>
            </div>
        </div>

    </main>

    <footer class="site-footer no-print">Made with love by <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></footer>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/Wedding_Invitation.js?v=20261228-gallery-frames" defer></script>
</body>

</html>
