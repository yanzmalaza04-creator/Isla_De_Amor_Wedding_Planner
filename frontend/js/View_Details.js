const serviceData = {
    "beach": {
        category: "venue",
        title: "Beachside Bliss",
        price: "₱45,000",
        tagline: "Where Ocean Meets Romance",
        images: [
            "../../images/beach_bless_wedding.jpg",
            "../../images/beachside_bliss1.jpg",
            "../../images/beachside_bliss2.jpg",
            "../../images/beachside_bliss3.jpg",
        ],
        desc: "A pristine beachfront sanctuary with powdery sand, crystal waters, and breathtaking sunset vistas. Perfect for barefoot ceremonies and romantic celebrations under the stars.",
        experience: "Fresh ocean breeze, blooming tropical flowers, and fairy-light evening romance.",
        guests: "Up to 200 Guests",
        wine: "Premium Wine Selection",
        flowers: "Tropical Garden Set",
        features: ["Private Beach Access", "Sunset Ceremony Area", "Luxury Tent Setup", "Bridal Suite", "Ocean View Reception"],
        freebies: [
            { name: "Complimentary Welcome Drinks", img: "../../images/catering_service.jpg" },
            { name: "Sunset Photo Session", img: "../../images/inspiration1.jpg" }
        ]
    },
    "garden": {
        category: "venue",
        title: "Garden Estate",
        price: "₱25,000",
        tagline: "Lush & Enchanting Garden Paradise",
        images: [
            "../../images/garden_estate.jpg",
            "../../images/garden_estate1.jpg",
            "../../images/garden_estate2.jpg",
            "../../images/garden_estate3.jpg",
            "../../images/garden_estate4.jpg"
        ],
        desc: "A lush, green sanctuary with manicured landscapes and blooming flowers. Perfect for an intimate outdoor celebration surrounded by nature's beauty.",
        experience: "Fresh air, blooming flowers, and fairy-light evening romance.",
        guests: "Up to 150 Guests",
        wine: "Sparkling Wine",
        flowers: "Rustic Garden Set",
        features: ["Manicured Landscape", "Evening Fairy Lights", "Backup Tent", "Bridal Suite", "Garden Lounge Area"],
        freebies: [
            { name: "Flower Crown Accessory", img: "../../images/garden_estate.jpg" },
            { name: "Garden Photo Shoot", img: "../../images/garden_estate1.jpg" }
        ]
    },

    "ballroom": {
        category: "venue",
        title: "Royal Ballroom",
        price: "₱30,000",
        tagline: "Timeless Elegance & Grandeur",
        images: [
            "../../images/royal_ballroom.jpg",
            "../../images/royal_ballroom1.jpg",
            "../../images/royal_ballroom2.jpg",
            "../../images/royal_ballroom3.jpg",
            "../../images/royal_ballroom4.jpg"
        ],
        desc: "Grandeur and elegance in a luxury ballroom with crystal chandeliers and marble floors. Experience royal celebration vibes with every detail perfectly orchestrated.",
        experience: "Crystal chandeliers, grand entrance, and royal celebration vibes.",
        guests: "Up to 300 Guests",
        wine: "Premium Wine Selection",
        flowers: "Classic Lilies & Orchids",
        features: ["Crystal Chandeliers", "Red Carpet Entrance", "Dance Floor", "LED Wall Ready", "Private Lounge"],
        freebies: [
            { name: "Champagne Toast", img: "../../images/premium_buffet.jpg" },
            { name: "VIP Lounge Access", img: "../../images/royal_ballroom.jpg" }
        ]
    },

    "classic_gown": {
        category: "gown",
        title: "Classic Bridal Gown",
        price: "₱12,500",
        tagline: "Timeless Elegance & Romance",
        images: [
            "../../images/classic_bridal_gown.jpg",
            "../../images/classic_bridal_gown1.jpg",
            "../../images/classic_bridal_gown2.jpg",
            "../../images/classic_bridal_gown3.jpg",
            "../../images/classic_bridal_gown4.jpg"
        ],
        desc: "Timeless A-line silhouette crafted from premium silk. A masterpiece that exudes grace, elegance, and timeless beauty on your special day.",
        experience: "Feel elegant, graceful, and timeless in a gown designed for perfection.",
        guests: "Custom Fitting Available",
        wine: "Bridal Champagne",
        flowers: "White Bridal Bouquet",
        features: ["Premium Silk Fabric", "Long Veil Included", "Free Alterations", "Wedding Gown Box", "Preservation Service"],
        specs: ["Sizes: 2 - 18 (custom fit)", "Bust: 32 - 42 in", "Waist: 24 - 34 in", "Floor length silhouette"],
        freebies: [
            { name: "Bridal Shoes", img: "../../images/classic_bridal_gown.jpg" },
            { name: "Wedding Day Makeup Kit", img: "../../images/classic_bridal_gown1.jpg" }
        ]
    },

    "garden_gown": {
        category: "gown",
        title: "Garden Ceremony Gown",
        price: "₱16,500",
        tagline: "Lightweight & Effortlessly Beautiful",
        images: [
            "../../images/garden_ceremony_gown.jpg",
            "../../images/garden_ceremony_gown1.jpg",
            "../../images/garden_ceremony_gown2.jpg",
            "../../images/garden_ceremony_gown3.jpg",
            "../../images/garden_ceremony_gown4.jpg"
        ],
        desc: "Lightweight gown perfect for outdoor weddings with breathable fabric and delicate lace details. Comfortable yet stunningly beautiful.",
        experience: "Comfortable, breathable, and effortlessly beautiful in nature's setting.",
        guests: "All Sizes Available",
        wine: "Garden Fresh Wine",
        flowers: "Flower Crown Option",
        features: ["Breathable Fabric", "Lace Details", "Removable Sleeves", "Easy Movement", "Lightweight Design"],
        specs: ["Sizes: XS - XL", "Waist: 24 - 36 in", "Light, breathable lace", "Perfect for outdoor ceremonies"],
        freebies: [
            { name: "Flower Crown", img: "../../images/garden_estate.jpg" },
            { name: "Garden Photoshoot", img: "../../images/garden_estate1.jpg" }
        ]
    },

    "modern_lace": {
        category: "gown",
        title: "Modern Lace Gown",
        price: "₱15,000",
        tagline: "Chic, Bold & Captivating",
        images: [
            "../../images/modern_lace_gown.jpg",
            "../../images/modern_lace_gown1.jpg",
            "../../images/modern_lace_gown2.jpg",
            "../../images/modern_lace_gown3.jpg",
            "../../images/modern_lace_gown4.jpg"
        ],
        desc: "Sophisticated mermaid cut with modern lace details. Chic, bold, and figure-flattering—designed to make a stunning impression.",
        experience: "Chic, bold, and figure-flattering elegance that turns heads.",
        guests: "Custom Fit",
        wine: "Premium Wine",
        flowers: "Lace Matching Flowers",
        features: ["Mermaid Cut", "Invisible Zipper", "Body-hugging Design", "Detailed Back", "Luxe Lace"],
        specs: ["Sizes: 2 - 14", "Waist: 24 - 34 in", "Custom fitting included", "Studio measurement service"],
        freebies: [
            { name: "Bridal Accessories Pack", img: "../../images/modern_lace_gown.jpg" },
            { name: "Professional Styling", img: "../../images/decoration_styling.jpg" }
        ]
    },

    "classic_suit": {
        category: "suit",
        title: "Classic Black Suit",
        price: "₱10,000",
        tagline: "Sharp & Sophisticated Style",
        images: [
            "../../images/classic_black_suit.jpg",
            "../../images/classic_black_suit1.jpg",
            "../../images/classic_black_suit2.jpg",
            "../../images/classic_black_suit3.jpg",
            "../../images/classic_black_suit4.jpg"
        ],
        desc: "Timeless groom suit in elegant black. Sharp, clean, and exuding confidence for the perfect wedding day look.",
        experience: "Sharp, clean, and confident look perfect for any venue.",
        guests: "All Sizes",
        wine: "Groom's Toast Wine",
        flowers: "Rose Boutonnière",
        features: ["Wool Blend", "Single Breasted", "White Shirt Included", "Black Bowtie", "Custom Tailoring"],
        specs: ["Chest: 38 - 46 in", "Waist: 30 - 40 in", "Jacket size: 36 - 46", "Tailoring available"],
        freebies: [
            { name: "Cufflinks Set", img: "../../images/classic_black_suit.jpg" },
            { name: "Pocket Watch", img: "../../images/classic_black_suit1.jpg" }
        ]
    },

    "gray_suit": {
        category: "suit",
        title: "Modern Gray Suit",
        price: "₱10,000",
        tagline: "Minimalist & Trendy Vibes",
        images: [
            "../../images/modern_gray_suit.jpg",
            "../../images/modern_gray_suit1.jpg",
            "../../images/modern_gray_suit2.jpg",
            "../../images/modern_gray_suit3.jpg",
            "../../images/modern_gray_suit4.jpg"
        ],
        desc: "Versatile and modern suit in sophisticated gray. Minimalist, stylish, and trendy—perfect for contemporary grooms.",
        experience: "Minimalist, stylish, and trendy vibe for the modern groom.",
        guests: "Slim/Regular Fit",
        wine: "Premium Gray Wine",
        flowers: "Modern Boutonnière",
        features: ["Breathable Material", "3-piece Set", "Adjustable Waist", "Skinny Tie", "Premium Finish"],
        specs: ["Chest: 38 - 46 in", "Waist: 30 - 40 in", "Relaxed fit with modern cut", "Ideal for indoor/outdoor events"],
        freebies: [
            { name: "Designer Tie", img: "../../images/modern_gray_suit.jpg" },
            { name: "Dress Shoes", img: "../../images/modern_gray_suit1.jpg" }
        ]
    },

    "blue_suit": {
        category: "suit",
        title: "Royal Blue Suit",
        price: "₱12,000",
        tagline: "Bold & Elegant Confidence",
        images: [
            "../../images/royal_blue_suit.jpg",
            "../../images/royal_blue_suit1.jpg",
            "../../images/royal_blue_suit2.jpg",
            "../../images/royal_blue_suit3.jpg",
            "../../images/royal_blue_suit4.jpg"
        ],
        desc: "Bold and elegant suit in royal blue. Stand out with a confident and regal presence that commands attention.",
        experience: "Stand out with a confident and royal presence.",
        guests: "Custom Tailored",
        wine: "Premium Aperitif",
        flowers: "White Boutonnière",
        features: ["Glossy Finish", "Silk Lining", "Unique Color", "Lapel Pin Included", "Luxury Tailoring"],
        specs: ["Chest: 38 - 46 in", "Waist: 30 - 40 in", "Royal blue statement style", "Custom tailoring included"],
        freebies: [
            { name: "Silk Pocket Square", img: "../../images/royal_blue_suit.jpg" },
            { name: "Royal Lapel Pin", img: "../../images/royal_blue_suit1.jpg" }
        ]
    },

    "premium_buffet": {
        category: "food",
        title: "Premium Buffet",
        price: "₱2,998.00/pax",
        tagline: "International Luxury Dining",
        images: [
            "../../images/premium_buffet.jpg",
            "../../images/premium_buffet1.jpg",
            "../../images/premium_buffet2.jpg",
            "../../images/premium_buffet3.jpg",
            "../../images/premium_buffet4.jpg"
        ],
        desc: "Luxury international buffet with fine dining excellence. Experience premium flavors curated by award-winning chefs with live stations.",
        experience: "Fine dining, live stations, and premium flavors from around the world.",
        guests: "Min 50 Pax",
        wine: "Unlimited Premium Wine",
        flowers: "Gourmet Table Centerpieces",
        features: ["5 Main Courses", "Roast Beef Station", "Unlimited Drinks", "Dessert Bar", "Chef's Specials"],
        specs: ["Minimum 50 pax", "Price per pax: ₱2,998", "Optional deluxe beverage add-ons"],
        freebies: [
            { name: "Champagne Toast", img: "../../images/premium_buffet.jpg" },
            { name: "Premium Wedding Cake", img: "../../images/foodpackages1.jpg" }
        ]
    },

    "filipino_set": {
        category: "food",
        title: "Classic Filipino Set",
        price: "₱2,998.00/pax",
        tagline: "Authentic Filipino Heritage",
        images: [
            "../../images/classic_filipino_set.jpg",
            "../../images/classic_filipino_set1.jpg",
            "../../images/classic_filipino_set2.jpg",
            "../../images/classic_filipino_set3.jpg",
            "../../images/classic_filipino_set4.jpg"
        ],
        desc: "Traditional Filipino cuisine celebrating heritage and comfort. Festive dishes that bring families together with authentic flavors.",
        experience: "Comfort food with a festive Filipino touch that warms the heart.",
        guests: "Min 30 Pax",
        wine: "Local Fruit Wine",
        flowers: "Native Floral Decor",
        features: ["Lechon Belly", "Kare-Kare", "Unlimited Rice", "Halo-Halo", "Pinoy Desserts"],
        specs: ["Minimum 30 pax", "Price per pax: ₱2,998", "Classic Filipino banquet menu"],
        freebies: [
            { name: "Lechon Presentation", img: "../../images/classic_filipino_set.jpg" },
            { name: "Special Filipino Desserts", img: "../../images/classic_filipino_set1.jpg" }
        ]
    },

    "nuptials": {
    category: "food",
    title: "Nuptials",
    price: "₱2,998.00/pax",
    tagline: "Elegant Wedding Feast",
    images: [
        "../../images/nuptials.jpg",
        "../../images/nuptials1.jpg",
        "../../images/nuptials2.jpg",
        "../../images/nuptials3.jpg",
        "../../images/nuptials4.jpg"
    ],
    desc: "Celebrate your wedding day with a luxurious nuptial dining experience featuring exquisite international dishes, beautifully crafted presentations, and exceptional service designed to make your special day unforgettable.",
    experience: "A refined wedding banquet crafted to create cherished memories with family and friends.",
    guests: "Min 50 Pax",
    wine: "Premium Wedding Wine Selection",
    flowers: "Romantic Floral Arrangements",
    features: [
        "International Buffet",
        "Live Carving Station",
        "Premium Seafood Selection",
        "Wedding Dessert Corner",
        "Signature Mocktails"
    ],
    specs: [
        "Minimum 50 pax",
        "Price per pax: ₱2,998",
        "Complete wedding banquet setup",
        "Professional catering service"
    ],
    freebies: [
        {
            name: "Luxury Wedding Cake",
            img: "../../images/foodpackages1.jpg"
        },
        {
            name: "Champagne Toast for the Couple",
            img: "../../images/premium_buffet1.jpg"
        }
    ]
},

    "international": {
        category: "food",
        title: "International Cuisine",
        price: "₱2,998.00/pax",
        tagline: "Global Culinary Fusion",
        images: [
            "../../images/international_cuisine.jpg",
            "../../images/international_cuisine1.jpg",
            "../../images/international_cuisine2.jpg",
            "../../images/international_cuisine3.jpg",
            "../../images/international_cuisine4.jpg"
        ],
        desc: "Fusion of global cuisines celebrating culinary diversity. Taste the world in one unforgettable celebration of flavors.",
        experience: "Taste the world in one celebration with international flair.",
        guests: "Min 50 Pax",
        wine: "Assorted Premium Wines",
        flowers: "Modern Fusion Decor",
        features: ["Pasta Station", "Sushi Bar", "Sliders", "Fresh Juices", "Fusion Desserts"],
        specs: ["Minimum 50 pax", "Price per pax: ₱2,998", "Global menu with chef-curated stations"],
        freebies: [
            { name: "Signature Cocktail Bar", img: "../../images/international_cuisine.jpg" },
            { name: "Global Pastry Selection", img: "../../images/international_cuisine1.jpg" }
        ]
    }
};

// GLOBAL VARIABLES
let currentImgIndex = 0;
let photoList = [];

window.showViewDetailsPhoto = function showViewDetailsPhoto(src, alt, title) {
    const dialog = document.getElementById('viewDetailsPhotoModal');
    const image = document.getElementById('viewDetailsPhotoPreview');
    const heading = document.getElementById('viewDetailsPhotoTitle');
    if (!dialog || !image) return;
    image.src = src || '../../images/hero/placeholder.svg';
    image.alt = alt || 'Wedding photo preview';
    if (heading) heading.textContent = title || 'Wedding photo preview';
    if (typeof dialog.showModal === 'function') {
        if (!dialog.open) dialog.showModal();
    } else {
        dialog.setAttribute('open', '');
        dialog.style.display = 'block';
    }
    document.getElementById('viewDetailsPhotoClose')?.focus();
};

window.closeViewDetailsPhoto = function closeViewDetailsPhoto() {
    const dialog = document.getElementById('viewDetailsPhotoModal');
    if (!dialog) return;
    if (typeof dialog.close === 'function') dialog.close();
    else {
        dialog.removeAttribute('open');
        dialog.style.display = 'none';
    }
};

function normalizeAdminService(service) {
    const images = Array.isArray(service.images) && service.images.length
        ? service.images
        : service.image
            ? [service.image]
            : ['../../images/beach_bless_wedding.jpg'];
    const freebies = Array.isArray(service.freebies)
        ? service.freebies
        : String(service.freebies || "")
            .split(",")
            .map(item => item.trim())
            .filter(Boolean);

    return {
        category: service.category || 'services',
        isAvailable: service.isAvailable !== false,
        title: service.name || 'Wedding Service',
        price: service.price || 'Contact for price',
        tagline: service.desc || 'Beautiful wedding service package.',
        images: images.slice(0, 5),
        desc: service.desc || 'Book this service to create your dream wedding.',
        experience: service.desc || '',
        guests: service.guests || 'Contact us for capacity details',
        wine: service.wine || '',
        flowers: service.flowers || '',
        features: Array.isArray(service.inclusions) ? service.inclusions : (service.features || []),
        inclusionImages: service.inclusionImages && typeof service.inclusionImages === 'object'
            ? service.inclusionImages
            : {},
        specs: service.specs || [],
        freebies: freebies.filter(name => typeof name === 'string').map(name => ({ name, img: images[0] || '' }))
    };
}

// GET SERVICE ID FROM URL
const urlParams = new URLSearchParams(window.location.search);
const serviceId = window.islaDatabaseService?.id;
const data = window.islaDatabaseService
    ? normalizeAdminService({...serviceData[urlParams.get('id')], ...window.islaDatabaseService})
    : null;

if (data) {
    // SET BASIC INFO
    document.getElementById('service-title').innerText = data.title;
    document.getElementById('hero-title').innerText = data.title;
    document.getElementById('service-price').innerText = data.price;
    document.getElementById('service-desc').innerText = data.desc;
    document.getElementById('service-tagline').innerText = data.tagline;
    document.getElementById('hero-copy').innerText = data.experience;
    document.getElementById('stat-guest').innerText = data.guests;
    document.getElementById('stat-wine').innerText = data.wine;
    document.getElementById('stat-flower').innerText = data.flowers;

    // SET CATEGORY LABEL (venue, gown, suit, food)
    const categoryLabel = document.getElementById('service-category');
    const categoryText = {
        "venue": "📍 Wedding Venue",
        "gown": "👗 Bridal Collection",
        "suit": "🎩 Groom Collection",
        "food": "🍽️ Catering Service",
        "packages": "💍 Wedding Package"
    };
    categoryLabel.innerText = categoryText[data.category] || "Wedding Service";

    const availabilityBadge = document.getElementById('service-availability');
    if (availabilityBadge) {
        availabilityBadge.classList.toggle('is-unavailable', !data.isAvailable);
        availabilityBadge.innerHTML = data.isAvailable
            ? '<i class="fas fa-check-circle" aria-hidden="true"></i> Available for Booking'
            : '<i class="fas fa-ban" aria-hidden="true"></i> Not available for booking';
    }

    // RENDER FREEBIES WITH MODAL FUNCTIONALITY
    const freebiesContainer = document.querySelector('.freebies');
    freebiesContainer.innerHTML = ''; // clear previous content

    data.freebies.forEach(item => {
        const div = document.createElement('div');
        div.className = "free-item";
        div.onclick = () => showFreebie(item.name, item.img);
        const icon = document.createElement('i');
        icon.className = 'fas ' + (item.name.includes('Wine') ? 'fa-wine-glass' : 'fa-birthday-cake');
        div.append(icon, document.createTextNode(' ' + item.name));
        freebiesContainer.appendChild(div);
    });

    // SERVICE SPECS (sizes / package details)
    const specsContainer = document.getElementById('service-specs');
    if (data.specs && specsContainer) {
        specsContainer.innerHTML = `
            <div class="spec-head"><strong>Detail Specs</strong></div>
            <div class="spec-grid"></div>`;
        const grid = specsContainer.querySelector('.spec-grid');
        for (const spec of data.specs) {
            const cell = document.createElement('div');
            cell.className = 'spec-item';
            cell.textContent = spec;
            grid.append(cell);
        }
    }

    // CONFIRM BOOKING SHOULD CARRY THE SERVICE SELECTION
    const bookLink = document.querySelector('.btn-book');
    if (bookLink) {
        if (!data.isAvailable) {
            bookLink.removeAttribute('href');
            bookLink.setAttribute('aria-disabled', 'true');
            bookLink.classList.add('service-unavailable');
            bookLink.textContent = 'Not available for booking';
        } else if (data.category === 'packages' && window.islaDatabaseService) {
            bookLink.href = `Book_Now.php?package=${encodeURIComponent(data.title)}`;
        } else if (bookLink instanceof HTMLAnchorElement) {
            bookLink.href = `Book_Now.php?service=${encodeURIComponent(serviceId)}`;
            bookLink.addEventListener('click', () => {
                try {
                    localStorage.setItem('selectedService', JSON.stringify({
                        id: serviceId,
                        name: data.title,
                        category: data.category,
                        price: data.price,
                        timestamp: Date.now()
                    }));
                } catch (error) {
                    // The URL still carries the selection when storage is unavailable.
                }
            });
        }
    }

    // IMAGE SLIDER / MORPH GALLERY — uses the selected DB/admin service image array.
    photoList = (Array.isArray(data.images) ? data.images : [])
        .filter(image => typeof image === 'string' && image.trim() !== '');
    if (!photoList.length) photoList = ['../../images/beach_bless_wedding.jpg'];
    currentImgIndex = 0;
    const imgElement = document.getElementById('service-img');
    const galleryRoot = document.querySelector('[data-isla-morph-slider]');
    const thumbnailsRoot = document.getElementById('galleryThumbnails');
    const indicatorsRoot = document.getElementById('morphIndicators');
    const counterElement = document.getElementById('galleryCounter');
    const captionElement = document.getElementById('galleryCaption');
    const photoDialogClose = document.getElementById('viewDetailsPhotoClose');
    const photoDialog = document.getElementById('viewDetailsPhotoModal');

    if (photoDialogClose) {
        photoDialogClose.onclick = window.closeViewDetailsPhoto;
    }
    if (photoDialog) {
        photoDialog.onclick = function (event) {
            if (event.target === photoDialog) window.closeViewDetailsPhoto();
        };
    }
    if (imgElement) {
        imgElement.ondblclick = function () {
            window.showViewDetailsPhoto(
                imgElement.currentSrc || imgElement.src,
                imgElement.alt,
                data.title || 'Wedding photo preview'
            );
        };
        imgElement.title = 'Double-click to view full photo';
        imgElement.style.cursor = 'zoom-in';
    }

    function renderGallery() {
        if (!imgElement) return;
        const imagePath = photoList[currentImgIndex];
        imgElement.alt = `${data.title || 'Wedding service'} — gallery image ${currentImgIndex + 1}`;
        imgElement.onerror = function () {
            this.onerror = null;
            this.src = '../../images/hero/placeholder.svg';
            this.alt = 'Wedding gallery image unavailable';
        };
        imgElement.src = imagePath;
        imgElement.style.opacity = '1';
        if (counterElement) counterElement.textContent =
            `${String(currentImgIndex + 1).padStart(2, '0')} / ${String(photoList.length).padStart(2, '0')}`;
        if (captionElement) captionElement.textContent =
            `${data.title || 'Isla De Amor Collection'} · ${currentImgIndex + 1} of ${photoList.length}`;
        if (thumbnailsRoot) {
            thumbnailsRoot.innerHTML = '';
            photoList.forEach((src, index) => {
                const thumb = document.createElement('button');
                thumb.type = 'button';
                thumb.className = 'gallery-thumbnail';
                thumb.setAttribute('aria-label', `Show gallery image ${index + 1}`);
                thumb.setAttribute('aria-current', index === currentImgIndex ? 'true' : 'false');
                const image = document.createElement('img');
                image.src = src;
                image.alt = '';
                image.loading = 'lazy';
                image.onerror = function () { this.style.visibility = 'hidden'; };
                image.title = 'Double-click to view full photo';
                image.style.cursor = 'zoom-in';
                thumb.addEventListener('dblclick', function () {
                    window.showViewDetailsPhoto(
                        image.currentSrc || image.src,
                        `${data.title || 'Wedding service'} thumbnail`,
                        data.title || 'Wedding photo preview'
                    );
                });
                thumb.appendChild(image);
                thumb.addEventListener('click', () => goToGalleryImage(index));
                thumbnailsRoot.appendChild(thumb);
            });
        }
        if (indicatorsRoot) {
            indicatorsRoot.innerHTML = '';
            photoList.forEach((_, index) => {
                const dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'isla-morph-indicator';
                dot.setAttribute('aria-label', `Go to image ${index + 1}`);
                dot.setAttribute('aria-current', index === currentImgIndex ? 'true' : 'false');
                dot.addEventListener('click', () => goToGalleryImage(index));
                indicatorsRoot.appendChild(dot);
            });
        }
    }
    renderGallery();
    if (galleryRoot) {
        galleryRoot.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                window.changeImage(-1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                window.changeImage(1);
            }
        });
    }

    const autoplayToggle = document.getElementById('galleryAutoplayToggle');
    let autoplayTimer = 0;
    let autoplayPaused = Boolean(
        window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
    let galleryHovered = false;
    if (autoplayToggle && galleryRoot) {
        autoplayToggle.hidden = photoList.length < 2;
        const syncAutoplay = () => {
            window.clearInterval(autoplayTimer);
            autoplayTimer = 0;
            autoplayToggle.setAttribute('aria-pressed', String(autoplayPaused));
            autoplayToggle.setAttribute(
                'aria-label',
                autoplayPaused ? 'Play slideshow' : 'Pause slideshow'
            );
            autoplayToggle.innerHTML = `<i class="fas fa-${autoplayPaused ? 'play' : 'pause'}" aria-hidden="true"></i>`;
            if (photoList.length > 1 && !autoplayPaused && !galleryHovered && !document.hidden) {
                autoplayTimer = window.setInterval(() => window.changeImage(1), 6500);
            }
        };
        autoplayToggle.addEventListener('click', () => {
            autoplayPaused = !autoplayPaused;
            syncAutoplay();
        });
        galleryRoot.addEventListener('pointerenter', () => {
            galleryHovered = true;
            syncAutoplay();
        });
        galleryRoot.addEventListener('pointerleave', () => {
            galleryHovered = false;
            syncAutoplay();
        });
        galleryRoot.addEventListener('focusin', () => {
            if (!autoplayPaused) {
                autoplayPaused = true;
                syncAutoplay();
            }
        });
        document.addEventListener('visibilitychange', syncAutoplay);
        window.addEventListener('pagehide', () => window.clearInterval(autoplayTimer));
        window.addEventListener('pageshow', syncAutoplay);
        syncAutoplay();
    }

    function goToGalleryImage(index) {
        if (!photoList.length) return;
        currentImgIndex = ((index % photoList.length) + photoList.length) % photoList.length;
        if (imgElement) {
            imgElement.classList.remove('gallery-image-fade');
            void imgElement.offsetWidth;
            imgElement.classList.add('gallery-image-fade');
        }
        renderGallery();
    }

    // FEATURES / INCLUSIONS (with pictures)
    const featuresList = document.getElementById('service-features');
    if (featuresList) {
        featuresList.innerHTML = '';
        const normalizeInclusionName = name => String(name || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
        const inclusionAvailability = data.inclusionAvailability || {};
        const pickImage = (name, index) => {
            const normalizedName = normalizeInclusionName(name);
            const uploadedImage = Object.entries(data.inclusionImages).find(([includedName, src]) =>
                normalizeInclusionName(includedName) === normalizedName && typeof src === 'string' && src.trim() !== ''
            );
            if (uploadedImage) return uploadedImage[1];
            const lower = String(name || '').toLowerCase();
            const rules = [
                [/(flower girl|girls?.*(gown|dress))/, '../../images/garden_ceremony_gown.jpg'],
                [/(boys?|ring bearer|young gentlemen)/, '../../images/classic_black_suit.jpg'],
                [/(garden estate)/, '../../images/garden_estate.jpg'],
                [/(wedding car|bridal car|transportation|transport|car)/, '../../images/beachside_bliss1.jpg'],
                [/(beach|seaside|shore)/, '../../images/beach_bless_wedding.jpg'],
                [/(venue|reception|hall)/, '../../images/garden_estate.jpg'],
                [/(garden|lawn)/, '../../images/garden_estate1.jpg'],
                [/(decor|decoration|styling|setup)/, '../../images/decoration_styling.jpg'],
                [/(bouquet|boutonniere|flower|floral)/, '../../images/decoration_styling2.jpg'],
                [/(catering|buffet|menu|dinner|lunch|feast|food)/, '../../images/catering_service.jpg'],
                [/(cake|dessert)/, '../../images/premium_buffet1.jpg'],
                [/(photo|photography|videography|coverage)/, '../../images/photography_videography.jpg'],
                [/(coordination|coordinator|planning|planner)/, '../../images/on_the_day_coordination1.jpg'],
                [/(sound|music|dj|light|lighting)/, '../../images/services.jpg'],
                [/(bridal suite|suite|room)/, '../../images/garden_estate3.jpg'],
                [/(gown|bridal|bride|dress)/, '../../images/classic_bridal_gown.jpg'],
                [/(suit|groom|tuxedo|attire|barong)/, '../../images/classic_black_suit.jpg'],
                [/(make ?up|hair)/, '../../images/classic_bridal_gown3.jpg'],
                [/(invitation|stationery)/, '../../images/services.jpg'],
                [/(souvenir|giveaway|gift)/, '../../images/classic_filipino_set.jpg'],
                [/(wine|toast|drink)/, '../../images/premium_buffet.jpg'],
                [/(table)/, '../../images/decoration_styling2.jpg'],
                [/(chair|seating)/, '../../images/decoration_styling3.jpg'],
                [/(tent|canopy)/, '../../images/garden_estate2.jpg'],
                [/(accessory|accessories|jewelry|ring)/, '../../images/classic_bridal_gown2.jpg'],
            ];
            for (const [pattern, src] of rules) {
                if (pattern.test(lower)) return src;
            }
            const gallery = Array.isArray(data.images) ? data.images.filter(Boolean) : [];
            if (gallery.length) return gallery[index % gallery.length];
            return '../../images/hero/placeholder.svg';
        };
        data.features.forEach((f, index) => {
            const item = document.createElement('li');
            item.className = 'inclusion-card';
            const img = document.createElement('img');
            img.className = 'inclusion-card-img';
            img.src = pickImage(f, index);
            img.style.display = 'block';
            img.alt = String(f);
            img.loading = 'lazy';
            img.onerror = function () {
                this.onerror = null;
                this.src = '../../images/hero/placeholder.svg';
                this.alt = `${String(f)} photo unavailable; ask the planner to upload an image`;
            };
            const body = document.createElement('div');
            body.className = 'inclusion-card-body';
            const icon = document.createElement('i');
            const availabilityEntry = Object.entries(inclusionAvailability).find(([includedName]) =>
                normalizeInclusionName(includedName) === normalizeInclusionName(f)
            );
            const unavailable = availabilityEntry && availabilityEntry[1] === false;
            icon.className = `fas ${unavailable ? 'fa-ban' : 'fa-check-circle'}`;
            icon.setAttribute('aria-hidden', 'true');
            const text = document.createElement('span');
            text.textContent = String(f);
            body.append(icon, text);
            if (unavailable) {
                item.classList.add('is-unavailable');
                const status = document.createElement('span');
                status.className = 'inclusion-availability-status';
                status.textContent = 'Not available';
                body.appendChild(status);
            }
            img.tabIndex = 0;
            img.setAttribute('role', 'button');
            img.setAttribute('aria-label', `View picture of ${String(f)}`);
            const showPicture = () =>
                window.showFreebie(String(f), img.currentSrc || img.src, img);
            img.addEventListener('click', showPicture);
            img.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    showPicture();
                }
            });
            item.append(img, body);
            featuresList.appendChild(item);
        });
    }

} else if (/^\d+$/.test(serviceId || '')) {
    document.getElementById('service-title').textContent = 'Service unavailable';
    document.getElementById('hero-title').textContent = 'Service unavailable';
    document.getElementById('service-desc').textContent =
        'This service is no longer published or available. Return to the Services page to browse current offerings.';
    document.querySelector('.btn-book')?.setAttribute('hidden', 'hidden');
} else {
    document.getElementById('details-content').innerHTML = `
        <h2 style='padding:50px; text-align:center;'>Service Not Found</h2>
    `;
}

// SLIDER FUNCTION
window.changeImage = function(dir) {
    if (!Array.isArray(photoList) || photoList.length <= 1) return;
    const nextIndex = currentImgIndex + Number(dir || 0);
    const boundedIndex = ((nextIndex % photoList.length) + photoList.length) % photoList.length;
    const image = document.getElementById('service-img');
    if (image) {
        image.classList.remove('gallery-image-fade');
        void image.offsetWidth;
        image.classList.add('gallery-image-fade');
    }
    currentImgIndex = boundedIndex;
    if (image) {
        image.onerror = function () {
            this.onerror = null;
            this.src = '../../images/hero/placeholder.svg';
            this.alt = 'Wedding gallery image unavailable';
        };
        image.src = photoList[currentImgIndex];
        image.alt = `Wedding service gallery image ${currentImgIndex + 1}`;
    }
    const counter = document.getElementById('galleryCounter');
    if (counter) counter.textContent = `${String(currentImgIndex + 1).padStart(2, '0')} / ${String(photoList.length).padStart(2, '0')}`;
    const caption = document.getElementById('galleryCaption');
    if (caption) caption.textContent = `${data?.title || 'Isla De Amor Collection'} · ${currentImgIndex + 1} of ${photoList.length}`;
    document.querySelectorAll('#galleryThumbnails button').forEach((button, index) => {
        button.setAttribute('aria-current', String(index === currentImgIndex));
    });
    document.querySelectorAll('#morphIndicators button').forEach((button, index) => {
        button.setAttribute('aria-current', String(index === currentImgIndex));
    });
};

// Inclusion photo preview modal.
let freebieReturnFocus = null;
const freebieModal = document.getElementById('freebie-modal');
window.showFreebie = function(name, imgSrc, trigger) {
    if (!freebieModal) return;
    freebieReturnFocus = trigger || document.activeElement;
    document.getElementById('modal-title').textContent = String(name || 'Wedding inclusion');
    document.getElementById('modal-description').textContent =
        `${String(name || 'This item')} is included with this wedding service.`;
    const image = document.getElementById('modal-img');
    image.alt = `${String(name || 'Wedding inclusion')} photo`;
    image.classList.remove('preview-image-reveal');
    image.onload = function() {
        image.onload = null;
        image.classList.add('preview-image-reveal');
    };
    image.onerror = function() {
        image.onerror = null;
        this.src = '../../images/hero/placeholder.svg';
        this.alt = `${String(name || 'Wedding inclusion')} photo unavailable; ask the planner to upload an image`;
    };
    image.src = imgSrc || '../../images/hero/placeholder.svg';
    freebieModal.classList.add('active');
    freebieModal.setAttribute('aria-hidden', 'false');
    window.setTimeout(() =>
        freebieModal.querySelector('.close-modal')?.focus(),
        0
    );
};

window.closeFreebie = function() {
    if (!freebieModal || !freebieModal.classList.contains('active')) return;
    freebieModal.classList.remove('active');
    freebieModal.setAttribute('aria-hidden', 'true');
    if (freebieReturnFocus?.isConnected) freebieReturnFocus.focus();
    freebieReturnFocus = null;
};

if (freebieModal) {
    freebieModal.addEventListener('click', event => {
        const target = event.target instanceof Element ? event.target : null;
        if (target === freebieModal || target?.closest('[data-close-freebie]')) {
            window.closeFreebie();
        }
    });
    document.addEventListener('keydown', event => {
        if (!freebieModal.classList.contains('active')) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            window.closeFreebie();
        } else if (event.key === 'Tab') {
            event.preventDefault();
            freebieModal.querySelector('.close-modal')?.focus();
        }
    });
}


/* jQuery theme switch shared through the islaTheme preference key. */
(function($,window){
 "use strict";
 $(function(){
  const key="islaTheme:user-"+(localStorage.getItem("currentUserId")||"guest"),$body=$("body"),$toggle=$("#pageThemeToggle");
  function getTheme(){try{return window.localStorage.getItem(key)==="dark"?"dark":"light"}catch(error){return "light"}}
  function applyTheme(theme,save){
   const dark=theme==="dark";
   $body.toggleClass("dark-mode",dark).toggleClass("light-mode",!dark);
   $toggle.attr("aria-pressed",String(dark)).attr("aria-label",dark?"Switch to light mode":"Switch to dark mode");
   $toggle.find(".page-theme-icon").html(dark?'<i class="fa-regular fa-sun" aria-hidden="true"></i>':'<i class="fa-regular fa-moon" aria-hidden="true"></i>');
   $("meta[name=theme-color]").attr("content",dark?"#071c2b":"#fffaf7");
   if(save){try{window.localStorage.setItem(key,dark?"dark":"light")}catch(error){}}
  }
  applyTheme(getTheme(),false);
  $toggle.off("click.islaThemeSwitch").on("click.islaThemeSwitch",function(){applyTheme($body.hasClass("dark-mode")?"light":"dark",true)});
  $(window).off("storage.islaThemeSwitch").on("storage.islaThemeSwitch",function(event){if(event.originalEvent.key===key)applyTheme(getTheme(),false)});
 });
})(window.jQuery,window);

/* ============================================================
   MERGED: Frontend_Polish.js — jQuery scroll reveals
   ============================================================ */
/* Shared jQuery scroll reveals and interactive polish for customer pages. */
(function ($, window, document) {
  'use strict';
  if (window.__idaFrontendPolishReady) return;
  window.__idaFrontendPolishReady = true;
  $(function () {
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion) return;
    var selectors = [
      'main > section', 'main > .container > section',
      '.quick-tool-card', '.feature-card', '.package-card', '.experience-card',
      '.contact-info.card', '.contact-form.card', '.profile-card', '.settings-card',
      '.stat-card', '.details-card', '.related-card', '.rsvp-card', '.form-card',
      '.logout-card', '.favorites-bottom-cta', '.package-promotion', '.booking-assistance'
    ].join(',');
    var seen = new WeakSet();
    var observer = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('ida-visible');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0, rootMargin: '0px 0px -24px 0px' }) : null;

    function register(root) {
      if (!root || !root.querySelectorAll) return;
      var nodes = [];
      if (root.matches && root.matches(selectors)) nodes.push(root);
      nodes = nodes.concat(Array.prototype.slice.call(root.querySelectorAll(selectors)));
      nodes.forEach(function (node, index) {
        if (seen.has(node) || node.classList.contains('ida-reveal') || node.hidden || node.classList.contains('d-none') || node.getClientRects().length === 0) return;
        seen.add(node);
        node.classList.add('ida-scroll-reveal');
        node.style.setProperty('--ida-delay', Math.min(index % 4, 3) * 65 + 'ms');
        if (observer) observer.observe(node); else node.classList.add('ida-visible');
      });
      Array.prototype.forEach.call(root.querySelectorAll('main img:not([class*="icon"]):not([class*="logo"])'), function (image) {
        if (seen.has(image) || image.classList.contains('ida-reveal') || image.hidden || image.getClientRects().length === 0) return;
        seen.add(image);
        image.classList.add('ida-media-reveal');
        if (observer) observer.observe(image); else image.classList.add('ida-visible');
      });
    }

    document.documentElement.classList.add('ida-motion-ready');
    register(document);
    if ('MutationObserver' in window) {
      var mutations = new MutationObserver(function (records) {
        records.forEach(function (record) {
          Array.prototype.forEach.call(record.addedNodes, function (node) {
            if (node.nodeType === 1) register(node);
          });
        });
      });
      mutations.observe(document.body, { childList: true, subtree: true });
    }
    if (!window.__idaMotionReady) $(document).on('click', 'a[href^="#"]', function (event) {
      var target = $(this).attr('href');
      if (!target || target === '#') return;
      var section;
      try { section = document.getElementById(decodeURIComponent(target.slice(1))); }
      catch (error) { return; }
      if (!section) return;
      event.preventDefault();
      section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });
})(jQuery, window, document);

/* ============================================================
   MERGED: Isla_Motion.js — scroll choreography and micro-interactions
   ============================================================ */
/* Isla De Amor — scroll choreography and micro-interactions */
(() => {
  'use strict';
  if (window.__idaMotionReady) return;
  window.__idaMotionReady = true;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Electric logo glow: activate only while the original logo is in view.
  // CSS provides the animation; this observer pauses off-screen logos and
  // respects reduced-motion and tab visibility without touching navigation.
  const electricLogos = [...document.querySelectorAll(
    '[data-electric-logo], [data-electric-logo-lockup], [data-electric-logo-text]'
  )];
  if (electricLogos.length && !reduced) {
    const setLogoMotion = (element, active) => {
      element.classList.toggle('ida-electric-ready', active && !document.hidden);
    };
    if ('IntersectionObserver' in window) {
      const logoObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => setLogoMotion(entry.target, entry.isIntersecting));
      }, { threshold: 0.08 });
      electricLogos.forEach(element => logoObserver.observe(element));
      document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
          electricLogos.forEach(element => element.classList.remove('ida-electric-ready'));
          return;
        }
        electricLogos.forEach(element => {
          const rect = element.getBoundingClientRect();
          setLogoMotion(element, rect.bottom > 0 && rect.top < window.innerHeight);
        });
      }, { passive: true });
    } else {
      electricLogos.forEach(element => setLogoMotion(element, true));
    }
  }

  const progress = document.createElement('div');
  progress.className = 'ida-scroll-progress';
  progress.setAttribute('aria-hidden', 'true');
  document.body.appendChild(progress);

  const updateProgress = () => {
    const max = document.documentElement.scrollHeight - window.innerHeight;
    const ratio = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
    progress.style.width = `${ratio * 100}%`;
  };
  window.addEventListener('scroll', updateProgress, { passive: true });
  window.addEventListener('resize', updateProgress, { passive: true });
  updateProgress();

  const revealSelectors = [
    'main > section', '.service-section', '.section-heading', '.card',
    '.package-card', '.stat-card', '.extra-service-card', '.benefit-item',
    '.contact-grid > *', '.contact-intro', '.map-section', '.contact-cta',
    '.footer-container > *', '.details-card', '.details-hero .hero-content',
    '.admin-card', '.dashboard-card', '.message-card', '.service-item',
    '.booking-card', '.gallery-item', '.table-responsive', '.page-header'
  ].join(',');
  const candidates = [...document.querySelectorAll(revealSelectors)]
    .filter(el => !el.closest('.ida-no-reveal') && !el.classList.contains('ida-reveal'));
  candidates.forEach((el, i) => {
    el.classList.add('ida-reveal');
    if (el.matches('.contact-grid > :first-child, .footer-container > :nth-child(odd)')) el.classList.add('ida-reveal-left');
    else if (el.matches('.contact-grid > :last-child, .footer-container > :nth-child(even)')) el.classList.add('ida-reveal-right');
    else if (el.matches('.card, .package-card, .stat-card, .admin-card')) el.classList.add('ida-reveal-scale');
    el.style.setProperty('--ida-reveal-delay', `${Math.min(i % 5, 4) * 65}ms`);
  });

  if (reduced || !('IntersectionObserver' in window)) {
    candidates.forEach(el => el.classList.add('ida-visible'));
  } else {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('ida-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0, rootMargin: '0px 0px -45px 0px' });
    candidates.forEach(el => observer.observe(el));
  }

  // Reveal content inserted later by filters, search, or admin-side rendering.
  if ('MutationObserver' in window && !reduced) {
    const liveObserver = new MutationObserver(records => {
      records.forEach(record => record.addedNodes.forEach(node => {
        if (!(node instanceof HTMLElement)) return;
        const targets = [];
        if (node.matches?.(revealSelectors)) targets.push(node);
        targets.push(...(node.querySelectorAll?.(revealSelectors) || []));
        targets.forEach(el => {
          if (el.classList.contains('ida-reveal')) return;
          el.classList.add('ida-reveal');
          el.style.setProperty('--ida-reveal-delay', '0ms');
          requestAnimationFrame(() => el.classList.add('ida-visible'));
        });
      }));
    });
    liveObserver.observe(document.body, { childList: true, subtree: true });
  }

  document.querySelectorAll('a[href^="#"]').forEach(link => {
    link.addEventListener('click', event => {
      const id = link.getAttribute('href');
      if (!id || id === '#') return;
      const target = document.querySelector(id);
      if (!target) return;
      event.preventDefault();
      target.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
      if (history.replaceState) history.replaceState(null, '', id);
    });
  });

  document.querySelectorAll('.back-to-top, #backToTop').forEach(button => {
    button.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' }));
  });
})();
/* Isla De Amor — customer notification center (kept in this page script). */
(() => {
  if (window.IslaGlobalNotifications) return;

  const api = '../../api/notifications.php';
  let csrf = '';
  let currentView = 'inbox';
  let baseline = true;
  let lastIds = new Set();
  let busy = false;

  const style = document.createElement('style');
  style.textContent = `
    .ida-notif-bell{position:fixed;right:24px;bottom:84px;z-index:1080;width:54px;height:54px;border:0;border-radius:50%;background:#d94f7d;color:#fff;box-shadow:0 8px 24px #b53a6240;font-size:20px;cursor:pointer}
    .ida-notif-count{position:absolute;top:-4px;right:-3px;min-width:20px;height:20px;padding:0 5px;border-radius:20px;background:#7b263f;color:#fff;font:700 11px/20px system-ui}
    .ida-notif-panel{position:fixed;right:24px;bottom:146px;z-index:1080;display:none;width:min(390px,calc(100vw - 28px));max-height:min(65vh,620px);overflow:auto;padding:16px;border:1px solid #f1c9d6;border-radius:18px;background:#fffaf8;color:#513642;box-shadow:0 18px 48px #4c23302b}
    .ida-notif-panel.open{display:block}.ida-notif-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px}.ida-notif-head strong{font-size:16px}.ida-notif-head button,.ida-notif-tabs button,.ida-notif-actions button{border:0;border-radius:8px;padding:7px 10px;background:#f8e8ed;color:#8f3655;font:600 12px system-ui;cursor:pointer}
    .ida-notif-tabs{display:flex;gap:8px;margin-bottom:10px}.ida-notif-tabs button[aria-selected="true"]{background:#d94f7d;color:#fff}
    .ida-notif-status{margin:8px 0;color:#a12635;font-size:12px}.ida-notif-card{margin:8px 0;padding:11px;border:1px solid #f2dce2;border-radius:12px;background:#fff}.ida-notif-card.unread{border-color:#e9a7bd;background:#fff3f7}
    .ida-notif-card[data-tone="danger"],.ida-notif-toast[data-tone="danger"]{border-color:#dc3545;background:#fff0f0;color:#842029}.ida-notif-card[data-tone="success"],.ida-notif-toast[data-tone="success"]{border-color:#198754;background:#edfff3;color:#146c43}.ida-notif-card[data-tone="message"],.ida-notif-toast[data-tone="message"]{border-color:#0d6efd;background:#eef7ff;color:#084298}
    .ida-notif-open{display:block;width:100%;padding:0;border:0;background:transparent;color:inherit;text-align:left;cursor:pointer}.ida-notif-open strong{display:block;font-size:13px}.ida-notif-open span{display:block;margin-top:4px;font-size:12px;line-height:1.45;opacity:.82}
    .ida-notif-actions{display:flex;justify-content:flex-end;gap:7px;margin-top:9px}.ida-notif-actions button{padding:6px 9px}.ida-notif-actions .delete{background:#fde7e7;color:#a12635}
    .ida-notif-empty{padding:22px;text-align:center;color:#927783;font-size:13px}.ida-notif-toast{position:fixed;right:24px;bottom:146px;z-index:1090;width:min(390px,calc(100vw - 28px));padding:14px 16px;border:1px solid #f0c4d3;border-left:5px solid #d94f7d;border-radius:15px;background:#fffaf8;color:#513642;box-shadow:0 14px 36px #5a2d3929;opacity:0;transform:translateY(14px);transition:.25s;cursor:pointer}.ida-notif-toast.show{transform:translateY(0);opacity:1}.ida-notif-toast strong{display:block;margin-bottom:4px}.ida-notif-toast small{display:block;line-height:1.45}
    @media(max-width:575px){.ida-notif-bell,.ida-notif-panel,.ida-notif-toast{right:14px}.ida-notif-bell{bottom:84px}.ida-notif-panel,.ida-notif-toast{bottom:146px}}
  `;
  document.head.appendChild(style);

  const bell = document.createElement('button');
  bell.className = 'ida-notif-bell';
  bell.type = 'button';
  bell.setAttribute('aria-label', 'Open notifications');
  bell.setAttribute('aria-expanded', 'false');
  bell.innerHTML = '♡<span class="ida-notif-count" hidden>0</span>';

  const panel = document.createElement('section');
  panel.className = 'ida-notif-panel';
  panel.setAttribute('aria-label', 'Notification center');
  panel.innerHTML = `
    <div class="ida-notif-head">
      <strong>Notifications</strong>
      <button type="button" class="ida-notif-read">Mark all read</button>
    </div>
    <div class="ida-notif-tabs" role="tablist" aria-label="Notification folders">
      <button type="button" data-view="inbox" role="tab" aria-selected="true">Inbox</button>
      <button type="button" data-view="archived" role="tab" aria-selected="false">Archived</button>
    </div>
    <p class="ida-notif-status" role="status" hidden></p>
    <div class="ida-notif-list"></div>`;
  document.body.append(bell, panel);

  const count = bell.querySelector('.ida-notif-count');
  const list = panel.querySelector('.ida-notif-list');
  const status = panel.querySelector('.ida-notif-status');

  function showError(message) {
    status.textContent = message;
    status.hidden = false;
  }

  function clearError() {
    status.textContent = '';
    status.hidden = true;
  }

  function toneFor(notification) {
    const text = `${notification.type || ''} ${notification.title || ''} ${notification.body || ''}`.toLowerCase();
    if (/cancel|declin|reject|failed|refund|delet/.test(text)) return 'danger';
    if (/accept|confirm|approv|paid|complete|success/.test(text)) return 'success';
    if (/message|reply|inquiry|contact/.test(text)) return 'message';
    return 'general';
  }

  function openNotification(notification) {
    if (notification.link) window.location.href = notification.link;
  }

  function showToast(notification) {
    if (!window.IslaWeddingNotificationSound) window.IslaWeddingNotificationSound = function () {
      const AudioContextClass = window.AudioContext || window.webkitAudioContext;
      if (!AudioContextClass) return;
      let context = window.__islaWeddingNoticeContext;
      try {
        if (!context) {
          context = window.__islaWeddingNoticeContext = new AudioContextClass();
          const unlock = () => { if (context.state === 'suspended') context.resume().catch(() => {}); };
          window.addEventListener('pointerdown', unlock, { once: true, passive: true });
          window.addEventListener('keydown', unlock, { once: true });
        }
        const play = () => [784, 988, 1175].forEach((frequency, index) => {
          const start = context.currentTime + index * 0.12;
          const oscillator = context.createOscillator(), volume = context.createGain();
          oscillator.type = 'sine'; oscillator.frequency.value = frequency;
          volume.gain.setValueAtTime(0.0001, start);
          volume.gain.exponentialRampToValueAtTime(0.045, start + 0.025);
          volume.gain.exponentialRampToValueAtTime(0.0001, start + 0.28);
          oscillator.connect(volume); volume.connect(context.destination);
          oscillator.start(start); oscillator.stop(start + 0.3);
        });
        if (context.state === 'running') play();
        else context.resume().then(play).catch(() => {});
      } catch (_) {}
    };
    if (notification && typeof notification === 'object' && (notification.id || notification.notification_id)) window.IslaWeddingNotificationSound();
    const toast = document.createElement('div');
    toast.className = 'ida-notif-toast';
    toast.dataset.tone = toneFor(notification);
    const title = document.createElement('strong');
    title.textContent = notification.title || 'Notification';
    const body = document.createElement('small');
    body.textContent = notification.body || '';
    toast.append(title, body);
    document.body.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add('show'));
    toast.addEventListener('click', () => openNotification(notification), { once: true });
    window.setTimeout(() => {
      toast.classList.remove('show');
      window.setTimeout(() => toast.remove(), 300);
    }, 7000);
  }

  function render(rows) {
    list.innerHTML = '';
    if (!rows.length) {
      const empty = document.createElement('div');
      empty.className = 'ida-notif-empty';
      empty.textContent = currentView === 'archived' ? 'No archived notifications.' : 'No notifications yet.';
      list.appendChild(empty);
      return;
    }

    rows.forEach(notification => {
      const card = document.createElement('article');
      card.className = `ida-notif-card${Number(notification.is_read) ? '' : ' unread'}`;
      card.dataset.tone = toneFor(notification);

      const openButton = document.createElement('button');
      openButton.type = 'button';
      openButton.className = 'ida-notif-open';
      const title = document.createElement('strong');
      title.textContent = notification.title || 'Notification';
      const body = document.createElement('span');
      body.textContent = [notification.body || '', notification.created_at || ''].filter(Boolean).join(' · ');
      openButton.append(title, body);
      openButton.addEventListener('click', () => handleOpen(notification));

      const actions = document.createElement('div');
      actions.className = 'ida-notif-actions';
      const archiveButton = document.createElement('button');
      archiveButton.type = 'button';
      archiveButton.dataset.action = currentView === 'archived' ? 'restore' : 'archive';
      archiveButton.dataset.id = String(notification.id);
      archiveButton.textContent = currentView === 'archived' ? 'Restore' : 'Archive';
      const deleteButton = document.createElement('button');
      deleteButton.type = 'button';
      deleteButton.className = 'delete';
      deleteButton.dataset.action = 'delete';
      deleteButton.dataset.id = String(notification.id);
      deleteButton.textContent = 'Delete';
      actions.append(archiveButton, deleteButton);
      card.append(openButton, actions);
      list.appendChild(card);
    });
  }

  async function postAction(action, id) {
    const data = new FormData();
    data.append('action', action);
    if (id !== undefined) data.append('id', String(id));
    const response = await fetch(api, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
      body: data
    });
    const result = await response.json();
    if (!response.ok || !result.success) {
      throw new Error(result.message || 'The notification action could not be completed.');
    }
    return result;
  }

  async function handleOpen(notification) {
    try {
      clearError();
      if (!Number(notification.is_read)) {
        await postAction('read', notification.id);
        await refresh();
      }
      openNotification(notification);
    } catch (error) {
      showError(error.message);
    }
  }

  async function handleAction(button) {
    const action = button.dataset.action;
    try {
      if (action === 'delete' && !await window.IslaDeleteConfirm.confirm({
        title: 'Delete notification?',
        description: 'This notification will be permanently removed.',
        requireWord: false,
        confirmLabel: 'Delete permanently',
        dangerClass: 'danger'
      })) return;
      button.disabled = true;
      clearError();
      await postAction(action, button.dataset.id);
      await refresh();
    } catch (error) {
      showError(error.message);
      button.disabled = false;
    }
  }

  async function refresh() {
    if (busy || document.hidden) return;
    busy = true;
    try {
      const response = await fetch(`${api}?view=${encodeURIComponent(currentView)}`, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
      });
      const data = await response.json();
      if (!response.ok || !data.success) {
        throw new Error(data.message || 'Notifications could not be loaded.');
      }
      if (!data.signed_in) {
        bell.hidden = true;
        panel.hidden = true;
        return;
      }
      bell.hidden = false;
      panel.hidden = false;
      csrf = data.csrf_token || csrf;
      count.textContent = Number(data.unread) > 99 ? '99+' : String(Number(data.unread) || 0);
      count.hidden = Number(data.unread) === 0;
      const rows = Array.isArray(data.notifications) ? data.notifications : [];
      render(rows);
      clearError();
      if (currentView === 'inbox') {
        if (baseline) {
          lastIds = new Set(rows.map(item => String(item.id)));
          baseline = false;
        } else {
          rows.slice().reverse().forEach(notification => {
            const id = String(notification.id);
            if (!lastIds.has(id)) {
              lastIds.add(id);
              showToast(notification);
            }
          });
          if (lastIds.size > 100) lastIds = new Set(rows.map(item => String(item.id)));
        }
      }
    } catch (error) {
      showError(error.message);
    } finally {
      busy = false;
    }
  }

  bell.addEventListener('click', () => {
    const isOpen = panel.classList.toggle('open');
    bell.setAttribute('aria-expanded', String(isOpen));
    if (isOpen) refresh();
  });
  panel.querySelectorAll('.ida-notif-tabs [data-view]').forEach(button => {
    button.addEventListener('click', () => {
      currentView = button.dataset.view;
      panel.querySelectorAll('.ida-notif-tabs [data-view]').forEach(tab => {
        tab.setAttribute('aria-selected', String(tab === button));
      });
      panel.querySelector('.ida-notif-read').hidden = currentView !== 'inbox';
      refresh();
    });
  });
  panel.querySelector('.ida-notif-read').addEventListener('click', async () => {
    try {
      clearError();
      await postAction('read_all');
      await refresh();
    } catch (error) {
      showError(error.message);
    }
  });
  panel.addEventListener('click', event => {
    const button = event.target.closest('[data-action]');
    if (button && panel.contains(button)) handleAction(button);
  });
  document.addEventListener('click', event => {
    if (!panel.contains(event.target) && !bell.contains(event.target)) {
      panel.classList.remove('open');
      bell.setAttribute('aria-expanded', 'false');
    }
  });

  refresh();
  window.setInterval(refresh, 15000);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) refresh();
  });
  window.IslaGlobalNotifications = { refresh };
})();

/* ============================================================
   END OF VIEW_DETAILS.JS (with Frontend_Polish.js + Isla_Motion.js merged)
   ============================================================
*/
/* Isla De Amor — smooth theme switch motion. Kept inside existing page JS. */
(function(){
  if (window.__idaSmoothThemeMotionInstalled) return;
  window.__idaSmoothThemeMotionInstalled = true;
  var timer = 0;
  document.addEventListener('click', function(event){
    var toggle = event.target && event.target.closest && event.target.closest('#themeToggle, #pageThemeToggle, #guestThemeToggle, .theme-toggle, [data-theme-toggle]');
    if (!toggle) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.body.classList.add('theme-transitioning');
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function(){ document.body.classList.remove('theme-transitioning'); timer = 0; }, 760);
  }, true);
  window.addEventListener('storage', function(event){
    if (event.key !== 'adminTheme' && !event.key?.startsWith('islaTheme:user-')) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.body.classList.add('theme-transitioning');
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function(){ document.body.classList.remove('theme-transitioning'); timer = 0; }, 760);
  });
})();
