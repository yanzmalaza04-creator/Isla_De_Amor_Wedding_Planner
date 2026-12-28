(() => {
      "use strict";
      const api = "../../api/fitting_room.php";
      const userThemeKey = "islaTheme:user-" + (document.body.dataset.themeUserId || "guest");
      const outfitList = document.getElementById("outfitList");
      const video = document.getElementById("cameraVideo");
      const canvas = document.getElementById("poseCanvas");
      const context = canvas.getContext("2d");
      const stage = document.getElementById("fitStage");
      const placeholder = document.getElementById("cameraPlaceholder");
      const photoPreview = document.getElementById("photoPreview");
      const photoInput = document.getElementById("photoInput");
      const overlayControls = document.getElementById("overlayControls");
      const overlayScaleInput = document.getElementById("overlayScale");
      const overlayRotationInput = document.getElementById("overlayRotation");
      const status = document.getElementById("cameraStatus");
      const sizeSelect = document.getElementById("outfitSize");
      const gallery = document.getElementById("photoGallery");
      const compareGrid = document.getElementById("compareGrid");
      const snapshots = [];
      const selectedByType = { gowns: null, suits: null };
      const manualOutfitByType = { gowns: false, suits: false };
      let activeOutfit = null;
      let outfits = [];
      let filter = "all";
      let stream = null;
      let landmarker = null;
      let frameRequest = 0;
      let uploadedPhotoCanvas = null;
      let cameraFrozen = false;
      let fullBodyFrameCount = 0;
      let poseReady = false;
      let latestMeasures = null;
      let overlayAdjustment = { offsetX: 0, offsetY: 0, scale: 1, rotation: 0 };
      let overlayPointer = null;
      let selectedForCompare = new Set();
      const manualSizeByType = { gowns: false, suits: false };
      let trackingStatus = false;
      let detectionErrorReported = false;
      let busy = false;

      function setStatus(message, kind = "") {
        status.textContent = message;
        status.className = "fit-status" + (kind ? " " + kind : "");
      }

      function setTheme(theme) {
        const dark = theme === "dark";
        document.body.classList.toggle("dark-mode", dark);
        document.body.classList.toggle("light-mode", !dark);
        const button = document.getElementById("fittingThemeToggle");
        button.setAttribute("aria-pressed", String(dark));
        button.setAttribute("aria-label", dark ? "Switch to light mode" : "Switch to dark mode");
        button.innerHTML = dark ? '<i class="fa-regular fa-sun" aria-hidden="true"></i>' : '<i class="fa-regular fa-moon" aria-hidden="true"></i>';
        const themeColor = document.querySelector('meta[name="theme-color"]');
        const background = getComputedStyle(document.body).getPropertyValue("--theme-background").trim();
        if (themeColor && background) themeColor.content = background;
      }
      function savedTheme() {
        try {
          return localStorage.getItem(userThemeKey) || localStorage.getItem("islaTheme") || "light";
        } catch (error) {
          return "light";
        }
      }

      function refreshThemeStylesheet() {
        const stylesheet = document.getElementById("islaThemeStylesheet");
        if (!stylesheet) {
          setStatus("The latest site theme could not be applied because its stylesheet is missing.", "error");
          return;
        }
        const url = new URL(stylesheet.href, location.href);
        url.searchParams.set("refresh", String(Date.now()));
        stylesheet.addEventListener("load", () => {
          const meta = document.querySelector('meta[name="theme-color"]');
          const background = getComputedStyle(document.body).getPropertyValue("--theme-background").trim();
          if (meta && background) meta.content = background;
        }, { once: true });
        stylesheet.addEventListener("error", () => {
          setStatus("The site theme could not be refreshed. The fitting room is still available with the last loaded theme.", "error");
        }, { once: true });
        stylesheet.href = url.toString();
      }

      setTheme(savedTheme());
      document.getElementById("fittingThemeToggle").addEventListener("click", () => {
        const next = document.body.classList.contains("dark-mode") ? "light" : "dark";
        try {
          localStorage.setItem("islaTheme", next);
          localStorage.setItem(userThemeKey, next);
        } catch (error) {
          setStatus("Theme preference could not be saved in this browser.");
        }
        setTheme(next);
      });
      window.addEventListener("storage", event => {
        if (event.key === "islaThemeSettingsUpdated") {
          refreshThemeStylesheet();
        } else if (event.key === "islaTheme" || event.key === userThemeKey) setTheme(savedTheme());
      });

      function safeImagePath(path) {
        return typeof path === "string" && /^uploads\/(?:gowns|suits)\/[a-z0-9_-]+\.png$/i.test(path)
          ? "../../" + path
          : "";
      }

      function safeCatalogImagePath(path, type) {
        if (typeof path !== "string") return "";
        const validImage = /^images\/[a-z0-9_-]+\.(?:png|jpe?g|webp|gif)$/i.test(path);
        const validUpload = new RegExp(`^uploads/${type}/[a-z0-9_-]+\\.(?:png|jpe?g|webp|gif)$`, "i").test(path);
        return validImage || validUpload ? "../../" + path : "";
      }

      function setOverlayRequirement(message) {
        const notice = document.getElementById("overlayRequirement");
        if (!notice) return;
        notice.textContent = message;
        notice.hidden = !message;
      }

      function sizeOptions(outfit, selected = "") {
        const sizes = Array.isArray(outfit?.sizes) ? outfit.sizes : [];
        sizeSelect.replaceChildren(new Option("Choose a size", ""));
        sizes.forEach(size => sizeSelect.add(new Option(size, size)));
        sizeSelect.disabled = sizes.length === 0;
        if (selected && sizes.includes(selected)) sizeSelect.value = selected;
        else sizeSelect.value = "";
      }

      function renderOutfits() {
        outfitList.replaceChildren();
        const visible = outfits.filter(outfit => filter === "all" || outfit.type === filter);
        if (!visible.length) {
          const empty = document.createElement("p");
          empty.className = "fit-footnote";
          empty.textContent = outfits.length
            ? "No outfits in this category are available right now."
            : "No published, available gowns or suits are in Services right now.";
          outfitList.appendChild(empty);
          return;
        }
        visible.forEach(outfit => {
          const card = document.createElement("button");
          card.type = "button";
          card.className = "outfit-card" + (activeOutfit?.id === outfit.id ? " selected" : "");
          card.setAttribute("aria-pressed", String(activeOutfit?.id === outfit.id));
          const imageFrame = document.createElement("span");
          imageFrame.className = "outfit-thumb";
          const imagePath = safeImagePath(outfit.overlay) || safeCatalogImagePath(outfit.image, outfit.type);
          if (imagePath) {
            const image = document.createElement("img");
            image.src = imagePath;
            image.alt = "";
            image.loading = "lazy";
            imageFrame.appendChild(image);
          } else {
            imageFrame.textContent = outfit.type === "gowns" ? "Gown preview unavailable" : "Suit preview unavailable";
          }
          const info = document.createElement("span");
          info.className = "outfit-info";
          const title = document.createElement("strong");
          title.textContent = outfit.name;
          const sizes = document.createElement("small");
          sizes.textContent = outfit.sizes_configured
            ? `${outfit.type === "gowns" ? "Gown" : "Suit"} · ${outfit.sizes.join(", ")}`
            : `${outfit.type === "gowns" ? "Gown" : "Suit"} · estimated sizes`;
          info.append(title, sizes);
          card.append(imageFrame, info);
          card.addEventListener("click", () => selectOutfit(outfit, true));
          outfitList.appendChild(card);
        });
      }

      function selectOutfit(outfit, manuallyChosen = false, skipRecommendation = false) {
        const previous = selectedByType[outfit.type];
        if (manuallyChosen) manualOutfitByType[outfit.type] = true;
        if (!previous || previous.id !== outfit.id) manualSizeByType[outfit.type] = false;
        if (activeOutfit?.id !== outfit.id) resetOverlayAdjustment();
        const nextSize = previous?.id === outfit.id ? previous.size : "";
        selectedByType[outfit.type] = { ...outfit, size: nextSize || "" };
        activeOutfit = outfit;
        const overlayPath = safeImagePath(outfit.overlay);
        outfit.fittingImage = null;
        setOverlayRequirement(overlayPath
          ? ""
          : `${outfit.name} is selected, but no transparent front-view fitting PNG is configured for this service. Your camera/photo is the person image; it does not include the suit or gown asset. Ask an admin to upload this service's fitting overlay.`);
        if (overlayPath) {
          const overlayImage = new Image();
          overlayImage.onload = () => {
            outfit.fittingImage = overlayImage;
            drawOverlay();
          };
          overlayImage.onerror = () => {
            setOverlayRequirement(`The fitting PNG for ${outfit.name} could not be loaded. Ask an admin to check the overlay file in Services.`);
            setStatus("The transparent outfit overlay could not be loaded. Please try another outfit.", "error");
          };
          overlayImage.src = overlayPath;
        }
        sizeOptions(outfit, nextSize || "");
        renderOutfits();
        drawOverlay();
        if (poseReady && !skipRecommendation) recommendSize();
        if (!poseReady) {
          const recommendation = document.getElementById("outfitRecommendation");
          if (recommendation) {
            recommendation.textContent = `Selected ${outfit.name}. Full-body detection and your height will generate a size suggestion.`;
          }
        }
        setStatus(
          overlayPath
            ? `${outfit.name} selected. Sizes: ${outfit.sizes.join(", ")}.`
            : `${outfit.name} selected for booking. Add a transparent PNG overlay in Services to enable the on-body preview.`,
          overlayPath ? "" : "notice"
        );
      }

      document.querySelectorAll(".outfit-filter").forEach(button => {
        button.addEventListener("click", () => {
          filter = button.dataset.filter;
          document.querySelectorAll(".outfit-filter").forEach(item => {
            const active = item === button;
            item.classList.toggle("active", active);
            item.setAttribute("aria-pressed", String(active));
          });
          if (filter === "gowns" || filter === "suits") {
            const preferred = selectedByType[filter] || outfits.find(item => item.type === filter);
            if (preferred) selectOutfit(preferred);
          }
          renderOutfits();
        });
      });
      sizeSelect.addEventListener("change", () => {
        if (activeOutfit && selectedByType[activeOutfit.type]) {
          selectedByType[activeOutfit.type].size = sizeSelect.value;
          manualSizeByType[activeOutfit.type] = Boolean(sizeSelect.value);
        }
      });

      async function loadOutfits() {
        try {
          const response = await fetch(api, { credentials: "same-origin", headers: { Accept: "application/json" } });
          const data = await response.json();
          if (!response.ok || !data.success) throw new Error(data.message || "Available outfits could not be loaded.");
          outfits = (Array.isArray(data.outfits) ? data.outfits : []).filter(item =>
            Number.isInteger(Number(item.id)) && ["gowns", "suits"].includes(item.type)
            && Array.isArray(item.sizes) && item.sizes.length
          );
          renderOutfits();
          const requestedId = new URLSearchParams(location.search).get("outfit_id");
          const requested = requestedId && outfits.find(item => String(item.id) === requestedId);
          if (requested) selectOutfit(requested, true);
          else if (requestedId) setStatus("That item is not enabled for virtual fitting right now. You can still browse other available outfits.", "error");
        } catch (error) {
          const message = document.createElement("p");
          message.className = "fit-footnote";
          message.textContent = error.message || "Fitting room inventory could not be loaded.";
          outfitList.replaceChildren(message);
        }
      }

      function distance(a, b, width, height) {
        return Math.hypot((a.x - b.x) * width, (a.y - b.y) * height);
      }

      function mappedLandmark(point) {
        return { x: point.x * canvas.width, y: point.y * canvas.height };
      }

      function drawOverlay() {
        if (!context || !canvas.width || !canvas.height) return;
        context.clearRect(0, 0, canvas.width, canvas.height);
        const photoMode = stage.classList.contains("photo-mode");
        const fittingImage = activeOutfit?.fittingImage;
        const canAdjust = photoMode && Boolean(fittingImage?.naturalWidth);
        stage.classList.toggle("overlay-interactive", canAdjust);
        overlayControls.hidden = !canAdjust;
        canvas.tabIndex = canAdjust ? 0 : -1;
        canvas.setAttribute("aria-hidden", String(!canAdjust));
        if (!activeOutfit || !fittingImage?.naturalWidth) return;

        let centerX;
        let centerY;
        let width;
        let height;
        if (poseReady && latestMeasures) {
          const { landmarks, shoulderWidthPx, ankleY, shoulderY, kneeY } = latestMeasures;
          const hipWidthPx = distance(landmarks[23], landmarks[24], canvas.width, canvas.height);
          const hipY = (landmarks[23].y + landmarks[24].y) / 2 * canvas.height;
          const midShoulder = (landmarks[11].x + landmarks[12].x) / 2 * canvas.width;
          const targetWidth = Math.max(shoulderWidthPx * 2.25, hipWidthPx * 2.1);
          const targetHeight = Math.max(shoulderWidthPx * 2.5, ankleY - shoulderY);
          const waistAnchor = (shoulderY + hipY) / 2;
          const verticalAnchors = [
            { imageRatio: 0.08, bodyY: shoulderY },
            { imageRatio: 0.47, bodyY: waistAnchor },
            { imageRatio: 0.76, bodyY: kneeY }
          ];
          const averageRatio = verticalAnchors.reduce((sum, anchor) => sum + anchor.imageRatio, 0) / verticalAnchors.length;
          const averageBodyY = verticalAnchors.reduce((sum, anchor) => sum + anchor.bodyY, 0) / verticalAnchors.length;
          const ratioVariance = verticalAnchors.reduce((sum, anchor) => sum + (anchor.imageRatio - averageRatio) ** 2, 0);
          const anchorHeight = verticalAnchors.reduce(
            (sum, anchor) => sum + (anchor.imageRatio - averageRatio) * (anchor.bodyY - averageBodyY),
            0
          ) / ratioVariance;
          height = Math.max(1, Math.min(
            anchorHeight,
            targetHeight,
            targetWidth * fittingImage.naturalHeight / fittingImage.naturalWidth
          ));
          width = fittingImage.naturalWidth * height / fittingImage.naturalHeight;
          centerX = midShoulder;
          centerY = averageBodyY + (0.5 - averageRatio) * height;
        } else if (photoMode && uploadedPhotoCanvas) {
          const imageScale = Math.min(
            canvas.width * 0.48 / fittingImage.naturalWidth,
            canvas.height * 0.62 / fittingImage.naturalHeight
          );
          width = fittingImage.naturalWidth * imageScale;
          height = fittingImage.naturalHeight * imageScale;
          centerX = canvas.width / 2;
          centerY = canvas.height * 0.5;
        } else {
          return;
        }

        centerX += overlayAdjustment.offsetX;
        centerY += overlayAdjustment.offsetY;
        context.globalAlpha = 0.92;
        context.save();
        context.translate(centerX, centerY);
        context.rotate(overlayAdjustment.rotation * Math.PI / 180);
        context.scale(overlayAdjustment.scale, overlayAdjustment.scale);
        context.drawImage(fittingImage, -width / 2, -height / 2, width, height);
        context.restore();
        context.globalAlpha = 1;
      }

      function resetOverlayAdjustment() {
        overlayAdjustment = { offsetX: 0, offsetY: 0, scale: 1, rotation: 0 };
        overlayScaleInput.value = "1";
        overlayRotationInput.value = "0";
        drawOverlay();
      }

      function canvasPoint(event) {
        const rect = canvas.getBoundingClientRect();
        const scale = Math.min(rect.width / canvas.width, rect.height / canvas.height);
        const contentWidth = canvas.width * scale;
        const contentHeight = canvas.height * scale;
        const offsetX = (rect.width - contentWidth) / 2;
        const offsetY = (rect.height - contentHeight) / 2;
        return {
          x: (event.clientX - rect.left - offsetX) / scale,
          y: (event.clientY - rect.top - offsetY) / scale
        };
      }

      canvas.addEventListener("pointerdown", event => {
        if (!stage.classList.contains("overlay-interactive")) return;
        event.preventDefault();
        overlayPointer = canvasPoint(event);
        canvas.setPointerCapture(event.pointerId);
      });
      canvas.addEventListener("pointermove", event => {
        if (!overlayPointer) return;
        const point = canvasPoint(event);
        overlayAdjustment.offsetX += point.x - overlayPointer.x;
        overlayAdjustment.offsetY += point.y - overlayPointer.y;
        overlayPointer = point;
        drawOverlay();
      });
      canvas.addEventListener("pointerup", () => { overlayPointer = null; });
      canvas.addEventListener("pointercancel", () => { overlayPointer = null; });
      canvas.addEventListener("keydown", event => {
        const step = event.shiftKey ? 10 : 2;
        if (event.key === "ArrowLeft") overlayAdjustment.offsetX -= step;
        else if (event.key === "ArrowRight") overlayAdjustment.offsetX += step;
        else if (event.key === "ArrowUp") overlayAdjustment.offsetY -= step;
        else if (event.key === "ArrowDown") overlayAdjustment.offsetY += step;
        else return;
        event.preventDefault();
        drawOverlay();
      });
      overlayScaleInput.addEventListener("input", () => {
        overlayAdjustment.scale = Number(overlayScaleInput.value);
        drawOverlay();
      });
      overlayRotationInput.addEventListener("input", () => {
        overlayAdjustment.rotation = Number(overlayRotationInput.value);
        drawOverlay();
      });
      document.getElementById("resetOverlay").addEventListener("click", resetOverlayAdjustment);

      function hasFullBody(landmarks) {
        return [0, 11, 12, 23, 24, 25, 26, 27, 28, 31, 32].every(index => {
          const point = landmarks[index];
          return point
            && Number(point.visibility ?? 1) >= 0.35
            && point.x >= 0 && point.x <= 1
            && point.y >= 0 && point.y <= 1;
        });
      }

      function clearPoseMeasurements() {
        poseReady = false;
        latestMeasures = null;
        document.getElementById("takePhoto").disabled = true;
        const values = document.querySelectorAll("#sizeEstimate .estimate-grid span");
        values[0].textContent = "Shoulder width: —";
        values[1].textContent = "Waist/hip width: —";
        recommendSize();
        drawOverlay();
      }

      function updateMeasures(landmarks) {
        const shoulders = [landmarks[11], landmarks[12]];
        const hips = [landmarks[23], landmarks[24]];
        const knees = [landmarks[25], landmarks[26]];
        const ankles = [landmarks[27], landmarks[28]];
        if (!hasFullBody(landmarks) || [...shoulders, ...hips, ...knees, ...ankles].some(point => Number(point.visibility ?? 1) < 0.35)) {
          clearPoseMeasurements();
          return false;
        }
        const shoulderWidthPx = distance(shoulders[0], shoulders[1], canvas.width, canvas.height);
        const hipWidthPx = distance(hips[0], hips[1], canvas.width, canvas.height);
        const shoulderY = ((shoulders[0].y + shoulders[1].y) / 2) * canvas.height;
        const kneeY = ((knees[0].y + knees[1].y) / 2) * canvas.height;
        const ankleY = ((ankles[0].y + ankles[1].y) / 2) * canvas.height;
        const headY = landmarks[0].y * canvas.height;
        const fullBodyHeightPx = Math.max(1, ankleY - headY);
        const heightCm = Number(document.getElementById("heightCm").value);
        const weightKg = Number(document.getElementById("weightKg").value);
        const shoulderCm = heightCm >= 80 && heightCm <= 250 ? shoulderWidthPx / fullBodyHeightPx * heightCm : null;
        const waistCm = heightCm >= 80 && heightCm <= 250 ? hipWidthPx / fullBodyHeightPx * heightCm : null;
        latestMeasures = { landmarks, shoulderWidthPx, shoulderY, kneeY, ankleY, shoulderCm, waistCm, heightCm, weightKg };
        poseReady = true;
        document.getElementById("takePhoto").disabled = false;
        const values = document.querySelectorAll("#sizeEstimate .estimate-grid span");
        values[0].textContent = `Shoulder width (approx.): ${shoulderCm ? shoulderCm.toFixed(1) + " cm" : "enter height"}`;
        values[1].textContent = `Waist/hip width (approx.): ${waistCm ? waistCm.toFixed(1) + " cm" : "enter height"}`;
        recommendSize();
        drawOverlay();
        return true;
      }

      function recommendSize() {
        const output = document.querySelector("#sizeEstimate strong");
        const recommendation = document.getElementById("outfitRecommendation");
        const selected = activeOutfit && selectedByType[activeOutfit.type]?.size;
        if (!activeOutfit) {
          output.textContent = `Recommended size: —${selected ? ` · selected: ${selected}` : ""}`;
          if (recommendation) recommendation.textContent = "Choose Gowns or Suits to get a recommendation from available Services.";
          return;
        }
        if (!latestMeasures?.shoulderCm || !latestMeasures?.waistCm) {
          output.textContent = `Recommended size: —${selected ? ` · selected: ${selected}` : ""}`;
          if (recommendation) {
            recommendation.textContent = `Selected ${activeOutfit.name}. Enter your height and allow full-body detection for a size suggestion.`;
          }
          return;
        }
        const hasWeight = Number.isFinite(latestMeasures.weightKg)
          && latestMeasures.weightKg > 0
          && latestMeasures.weightKg <= 350;
        const categoryOutfits = outfits.filter(item => item.type === activeOutfit.type);
        const configuredOutfits = categoryOutfits.filter(item => item.sizes_configured);
        const fittingOutfits = manualOutfitByType[activeOutfit.type]
          ? [activeOutfit]
          : configuredOutfits.length ? configuredOutfits : categoryOutfits;
        const fittingSizes = [...new Set(fittingOutfits.flatMap(item => item.sizes))];
        const reference = [
          { size: "XS", shoulder: 37, waist: 29, weight: 45 },
          { size: "S", shoulder: 40, waist: 32, weight: 52 },
          { size: "M", shoulder: 43, waist: 35, weight: 61 },
          { size: "L", shoulder: 46, waist: 38, weight: 72 },
          { size: "XL", shoulder: 49, waist: 41, weight: 84 },
          { size: "XXL", shoulder: 52, waist: 45, weight: 98 }
        ].filter(row => fittingSizes.includes(row.size));
        if (!reference.length) {
          if (recommendation) recommendation.textContent = `No standard size options are listed for ${activeOutfit.name}. Please ask the planner to confirm sizing.`;
          return;
        }
        const best = reference.reduce((current, option) => {
          const score = Math.abs(latestMeasures.shoulderCm - option.shoulder) / option.shoulder
            + Math.abs(latestMeasures.waistCm - option.waist) / option.waist
            + (hasWeight ? Math.abs(latestMeasures.weightKg - option.weight) / option.weight * 0.2 : 0);
          return !current || score < current.score ? { size: option.size, score } : current;
        }, null);
        const matchSize = manualSizeByType[activeOutfit.type] && selected ? selected : best.size;
        if (!manualOutfitByType[activeOutfit.type]) {
          const matchingOutfit = fittingOutfits.find(item => item.sizes.includes(matchSize));
          if (matchingOutfit && matchingOutfit.id !== activeOutfit.id) {
            const keepManualSize = manualSizeByType[activeOutfit.type];
            selectOutfit(matchingOutfit, false, true);
            if (keepManualSize) {
              manualSizeByType[activeOutfit.type] = true;
              selectedByType[activeOutfit.type].size = matchSize;
              sizeSelect.value = matchSize;
            }
          }
        }
        output.textContent = `Recommended size: ${best.size} (estimate)`;
        const select = document.getElementById("outfitSize");
        if (!manualSizeByType[activeOutfit.type] && select && activeOutfit.sizes.includes(best.size)) {
          select.value = best.size;
          if (selectedByType[activeOutfit.type]) selectedByType[activeOutfit.type].size = best.size;
        }
        if (manualSizeByType[activeOutfit.type] && selected) {
          output.textContent += ` · selected: ${selected}`;
        }
        if (recommendation) {
          const typeLabel = activeOutfit.type === "gowns" ? "gown" : "suit";
          const hasConfiguredSizes = manualOutfitByType[activeOutfit.type]
            ? activeOutfit.sizes_configured
            : configuredOutfits.length > 0;
          recommendation.textContent = hasConfiguredSizes
            ? `${manualOutfitByType[activeOutfit.type] ? "Selected" : "Best available"} ${typeLabel}: ${activeOutfit.name} · size ${matchSize}.`
            : `Suggested available ${typeLabel}: ${activeOutfit.name} · estimated size ${matchSize}. Actual sizes are not configured; confirm with the planner.`;
        }
      }

      async function loadPoseModel() {
        if (landmarker) return landmarker;
        setStatus("Loading the on-device pose model…");
        const vision = await import("https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.35/vision_bundle.mjs");
        const files = await vision.FilesetResolver.forVisionTasks("https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.35/wasm");
        const options = {
          baseOptions: {
            modelAssetPath: "https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_lite/float16/1/pose_landmarker_lite.task",
            delegate: "GPU"
          },
          runningMode: "VIDEO",
          numPoses: 1
        };
        try {
          landmarker = await vision.PoseLandmarker.createFromOptions(files, options);
        } catch (gpuError) {
          options.baseOptions.delegate = "CPU";
          landmarker = await vision.PoseLandmarker.createFromOptions(files, options);
        }
        return landmarker;
      }

      function freezeCamera() {
        if (!stream || cameraFrozen) return;
        cameraFrozen = true;
        fullBodyFrameCount = 0;
        if (frameRequest) cancelAnimationFrame(frameRequest);
        frameRequest = 0;
        video.pause();
        stream.getTracks().forEach(track => track.stop());
        stream = null;
        document.getElementById("stopCamera").disabled = true;
        const enableButton = document.getElementById("enableCamera");
        enableButton.innerHTML = '<i class="fa-solid fa-camera"></i> Try another pose';
        enableButton.disabled = false;
        setStatus("Your full body is in view, so the preview is frozen. Choose an available gown or suit, review the size estimate, or take a photo.", "success");
      }

      function poseFrame() {
        if (cameraFrozen || !stream) {
          frameRequest = 0;
          return;
        }
        if (video.readyState < HTMLMediaElement.HAVE_CURRENT_DATA) {
          frameRequest = requestAnimationFrame(poseFrame);
          return;
        }
        if (canvas.width !== video.videoWidth || canvas.height !== video.videoHeight) {
          canvas.width = video.videoWidth;
          canvas.height = video.videoHeight;
        }
        try {
          const result = landmarker.detectForVideo(video, performance.now());
          detectionErrorReported = false;
          const landmarks = result.landmarks?.[0];
          if (landmarks && updateMeasures(landmarks)) {
            if (!trackingStatus) {
              setStatus("Full body detected. Hold still briefly while the fitting preview freezes.", "success");
              trackingStatus = true;
            }
            fullBodyFrameCount += 1;
            if (fullBodyFrameCount >= 6) freezeCamera();
          } else {
            fullBodyFrameCount = 0;
            if (trackingStatus) setStatus("Move back until your full body, including your feet, is visible.");
            trackingStatus = false;
            if (!landmarks) {
              clearPoseMeasurements();
              context.clearRect(0, 0, canvas.width, canvas.height);
              setStatus("Move back until your full body, from head to feet, is visible.");
            } else {
              setStatus("Move back until your full body, including your feet, is visible.");
            }
          }
        } catch (error) {
          fullBodyFrameCount = 0;
          if (!detectionErrorReported) setStatus("Pose detection paused. Keep the camera view steady and try again.", "error");
          detectionErrorReported = true;
        }
        if (!cameraFrozen) frameRequest = requestAnimationFrame(poseFrame);
      }

      async function startCamera() {
        if (busy || stream) return;
        if (!window.isSecureContext && !["localhost", "127.0.0.1", "::1"].includes(location.hostname)) {
          setStatus("Camera access requires HTTPS. Open this site securely to use the fitting room.", "error");
          return;
        }
        if (!navigator.mediaDevices?.getUserMedia) {
          setStatus("This browser does not support camera access. Try a current version of Chrome or Safari.", "error");
          return;
        }
        busy = true;
        let loadingPoseModel = false;
        const enableButton = document.getElementById("enableCamera");
        enableButton.disabled = true;
        try {
          setStatus("Requesting camera permission…");
          cameraFrozen = false;
          fullBodyFrameCount = 0;
          clearPoseMeasurements();
          trackingStatus = false;
          uploadedPhotoCanvas = null;
          photoPreview.removeAttribute("src");
          photoPreview.hidden = true;
          stage.classList.remove("photo-mode", "overlay-interactive");
          resetOverlayAdjustment();
          context.clearRect(0, 0, canvas.width, canvas.height);
          enableButton.innerHTML = '<i class="fa-solid fa-camera"></i> Enable camera';
          stream = await navigator.mediaDevices.getUserMedia({
            audio: false,
            video: { facingMode: { ideal: "user" }, width: { ideal: 1280 }, height: { ideal: 720 } }
          });
          video.srcObject = stream;
          await video.play();
          stage.classList.add("active");
          placeholder.hidden = true;
          document.getElementById("stopCamera").disabled = false;
          loadingPoseModel = true;
          await loadPoseModel();
          loadingPoseModel = false;
          enableButton.disabled = true;
          setStatus("Camera on. Move back until your full body, from head to feet, is visible.");
          frameRequest = requestAnimationFrame(poseFrame);
        } catch (error) {
          stopCamera();
          const message = error?.name === "NotAllowedError"
            ? "Camera permission was denied. Allow camera access in your browser settings, then try again."
            : error?.name === "NotFoundError"
              ? "No camera was found on this device."
              : error?.name === "NotReadableError"
                ? "The camera is busy in another app. Close that app and try again."
                : loadingPoseModel
                  ? "The fitting-room model could not be loaded. Check your internet connection and try again."
                  : (error?.message || "The camera could not be started. You can still browse outfits.");
          setStatus(message, "error");
          placeholder.hidden = false;
        } finally {
          busy = false;
          enableButton.disabled = Boolean(stream);
        }
      }

      function stopCamera() {
        if (frameRequest) cancelAnimationFrame(frameRequest);
        frameRequest = 0;
        if (stream) stream.getTracks().forEach(track => track.stop());
        stream = null;
        cameraFrozen = false;
        fullBodyFrameCount = 0;
        video.pause();
        video.srcObject = null;
        uploadedPhotoCanvas = null;
        photoPreview.removeAttribute("src");
        photoPreview.hidden = true;
        stage.classList.remove("active", "photo-mode", "overlay-interactive");
        resetOverlayAdjustment();
        placeholder.hidden = false;
        clearPoseMeasurements();
        trackingStatus = false;
        detectionErrorReported = false;
        document.getElementById("stopCamera").disabled = true;
        const enableButton = document.getElementById("enableCamera");
        enableButton.innerHTML = '<i class="fa-solid fa-camera"></i> Enable camera';
        enableButton.disabled = false;
        setStatus("Camera stopped. Your camera feed was not uploaded.");
      }

      function loadLocalImage(url) {
        return new Promise((resolve, reject) => {
          const image = new Image();
          image.onload = () => resolve(image);
          image.onerror = () => reject(new Error("The selected photo could not be opened."));
          image.src = url;
        });
      }

      async function useUploadedPhoto() {
        const file = photoInput.files?.[0];
        if (!file) return;
        const extension = file.name.split(".").pop()?.toLowerCase();
        const acceptedMimeTypes = ["image/jpeg", "image/png", "image/webp"];
        const acceptedExtensions = ["jpg", "jpeg", "png", "webp"];
        if (!acceptedMimeTypes.includes(file.type) && !acceptedExtensions.includes(extension)) {
          setStatus("Choose a JPG, PNG, or WebP image for the fitting preview.", "error");
          photoInput.value = "";
          return;
        }
        if (file.size > 5 * 1024 * 1024) {
          setStatus("Choose a photo no larger than 5 MB.", "error");
          photoInput.value = "";
          return;
        }
        let nextPhotoUrl = "";
        try {
          setStatus("Preparing your photo on this device…");
          nextPhotoUrl = URL.createObjectURL(file);
          const image = await loadLocalImage(nextPhotoUrl);
          stopCamera();
          await loadPoseModel();
          resetOverlayAdjustment();
          const scale = Math.min(1, 1800 / Math.max(image.naturalWidth, image.naturalHeight));
          const photoCanvas = document.createElement("canvas");
          photoCanvas.width = Math.round(image.naturalWidth * scale);
          photoCanvas.height = Math.round(image.naturalHeight * scale);
          const photoContext = photoCanvas.getContext("2d");
          if (!photoContext) throw new Error("The fitting photo could not be prepared.");
          photoContext.drawImage(image, 0, 0, photoCanvas.width, photoCanvas.height);
          uploadedPhotoCanvas = photoCanvas;
          photoPreview.src = photoCanvas.toDataURL("image/jpeg", 0.92);
          photoPreview.hidden = false;
          placeholder.hidden = true;
          stage.classList.add("active", "photo-mode");
          canvas.width = photoCanvas.width;
          canvas.height = photoCanvas.height;
          context.clearRect(0, 0, canvas.width, canvas.height);
          const landmarks = landmarker.detect(photoCanvas).landmarks?.[0];
          if (!landmarks) {
            clearPoseMeasurements();
            document.getElementById("takePhoto").disabled = false;
            const message = activeOutfit && safeImagePath(activeOutfit.overlay)
              ? "We could not detect your full body. You can still drag and adjust the selected outfit manually on your photo."
              : "We could not detect your full body. Your photo stays available; manual outfit placement needs a transparent fitting PNG for the selected service.";
            setStatus(message, "notice");
          } else if (updateMeasures(landmarks)) {
            if (activeOutfit && !safeImagePath(activeOutfit.overlay)) {
              setStatus(`${activeOutfit.name} is selected and your photo was analyzed, but this service has no transparent fitting PNG to show on your body.`, "notice");
            } else if (activeOutfit) {
              setStatus(`${activeOutfit.name} is selected. Your photo was analyzed and the on-device fitting preview is ready.`, "success");
            } else {
              setStatus("Photo analyzed on this device. Choose an available gown or suit to preview it, then review the size estimate.", "success");
            }
          } else {
            document.getElementById("takePhoto").disabled = false;
            const message = activeOutfit && safeImagePath(activeOutfit.overlay)
              ? "Photo opened, but full-body landmarks were not clear. Manually place the outfit, or try a front-facing photo showing your head through your feet."
              : "Photo opened, but full-body landmarks were not clear. A transparent fitting PNG is required to place an outfit manually.";
            setStatus(message, "notice");
          }
        } catch (error) {
          setStatus(error?.message || "The fitting model could not be loaded. Check your internet connection and try again.", "error");
        } finally {
          if (nextPhotoUrl) URL.revokeObjectURL(nextPhotoUrl);
          photoInput.value = "";
        }
      }

      function capturePhoto() {
        const photoMode = stage.classList.contains("photo-mode");
        if ((!poseReady && !photoMode) || (!stream && !cameraFrozen && !photoMode)) return;
        const source = photoMode ? uploadedPhotoCanvas : video;
        if (!source) return;
        const photo = document.createElement("canvas");
        photo.width = canvas.width;
        photo.height = canvas.height;
        const photoContext = photo.getContext("2d");
        if (!photoMode) {
          photoContext.translate(photo.width, 0);
          photoContext.scale(-1, 1);
        }
        photoContext.drawImage(source, 0, 0, photo.width, photo.height);
        photoContext.drawImage(canvas, 0, 0, photo.width, photo.height);
        snapshots.unshift({
          id: `${Date.now()}-${Math.random().toString(16).slice(2)}`,
          outfit: activeOutfit?.name || "Your fitting photo",
          dataUrl: photo.toDataURL("image/jpeg", 0.9)
        });
        snapshots.splice(8);
        renderGallery();
        setStatus("Photo captured in this page only. Choose Save photo to download it to your device.", "success");
      }

      function renderGallery() {
        gallery.replaceChildren();
        snapshots.forEach(snapshot => {
          const card = document.createElement("article");
          card.className = "snapshot";
          const image = document.createElement("img");
          image.src = snapshot.dataUrl;
          image.alt = `Fitting room photo with ${snapshot.outfit}`;
          const actions = document.createElement("div");
          actions.className = "snapshot-actions";
          const compareLabel = document.createElement("label");
          compareLabel.className = "small";
          const compare = document.createElement("input");
          compare.type = "checkbox";
          compare.checked = selectedForCompare.has(snapshot.id);
          compare.setAttribute("aria-label", `Compare ${snapshot.outfit}`);
          compare.addEventListener("change", () => {
            if (compare.checked && selectedForCompare.size >= 2) {
              compare.checked = false;
              setStatus("Choose up to two photos to compare.", "error");
              return;
            }
            if (compare.checked) selectedForCompare.add(snapshot.id);
            else selectedForCompare.delete(snapshot.id);
            renderCompare();
          });
          compareLabel.append(compare, document.createTextNode(" Compare"));
          const save = document.createElement("button");
          save.type = "button";
          save.textContent = "Save photo";
          save.addEventListener("click", () => {
            const link = document.createElement("a");
            link.href = snapshot.dataUrl;
            link.download = `isla-fitting-${snapshot.id}.jpg`;
            link.click();
          });
          actions.append(compareLabel, save);
          card.append(image, actions);
          gallery.appendChild(card);
        });
        renderCompare();
      }

      function renderCompare() {
        compareGrid.replaceChildren();
        snapshots.filter(snapshot => selectedForCompare.has(snapshot.id)).forEach(snapshot => {
          const figure = document.createElement("figure");
          const image = document.createElement("img");
          image.src = snapshot.dataUrl;
          image.alt = `Comparison photo: ${snapshot.outfit}`;
          const caption = document.createElement("figcaption");
          caption.className = "fit-footnote";
          caption.textContent = snapshot.outfit;
          figure.append(image, caption);
          compareGrid.appendChild(figure);
        });
      }

      document.getElementById("heightCm").addEventListener("input", () => { if (poseReady) updateMeasures(latestMeasures.landmarks); });
      document.getElementById("weightKg").addEventListener("input", () => { if (poseReady) updateMeasures(latestMeasures.landmarks); });
      document.getElementById("enableCamera").addEventListener("click", startCamera);
      document.getElementById("stopCamera").addEventListener("click", stopCamera);
      document.getElementById("takePhoto").addEventListener("click", capturePhoto);
      document.getElementById("choosePhoto").addEventListener("click", () => photoInput.click());
      photoInput.addEventListener("change", useUploadedPhoto);

      document.getElementById("bookFitting").addEventListener("click", () => {
        if (!selectedByType.gowns && !selectedByType.suits) {
          setStatus("Choose at least one gown or suit before continuing.", "error");
          return;
        }
        const heightCm = document.getElementById("heightCm").value;
        const weightKg = document.getElementById("weightKg").value;
        if (heightCm && (Number(heightCm) < 80 || Number(heightCm) > 250)) {
          setStatus("Enter a height between 80 and 250 cm.", "error");
          return;
        }
        if (weightKg && (Number(weightKg) < 10 || Number(weightKg) > 350)) {
          setStatus("Enter a weight between 10 and 350 kg.", "error");
          return;
        }
        const selection = {
          gownId: selectedByType.gowns?.id || "",
          gownSize: selectedByType.gowns?.size || "",
          suitId: selectedByType.suits?.id || "",
          suitSize: selectedByType.suits?.size || "",
          heightCm,
          weightKg
        };
        try {
          sessionStorage.setItem("islaFittingSelection", JSON.stringify(selection));
          stopCamera();
          location.href = "Book_Now.php?fitting=1";
        } catch (error) {
          setStatus("Your browser could not pass the fitting selection to the booking page. Please allow session storage and try again.", "error");
        }
      });

      document.getElementById("cancelFitting").addEventListener("click", () => {
        try { sessionStorage.removeItem("islaFittingSelection"); } catch (error) { /* storage can be disabled */ }
        stopCamera();
        const previous = document.referrer;
        if (previous && new URL(previous).origin === location.origin && history.length > 1) history.back();
        else location.href = "Home_page.php";
      });

      window.addEventListener("pagehide", stopCamera, { once: true });
      loadOutfits();
    })();
