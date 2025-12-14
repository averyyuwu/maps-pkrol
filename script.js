document.addEventListener("DOMContentLoaded", () => {
    // Leaflet setup
    const map = L.map("map").setView([51.505, -0.09], 13); // Default view (London)

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    // Try to center on the user's current location
    if ("geolocation" in navigator) {
        navigator.geolocation.getCurrentPosition((position) => {
            map.setView(
                [position.coords.latitude, position.coords.longitude],
                13
            );
        });
    }

    // In-memory state
    let markers = [];
    let currentTempMarker = null;
    let currentUser = null;

    // Cached DOM nodes
    const sidebarContent = document.getElementById("sidebar-content");
    const addPlaceTemplate = document.getElementById("add-place-template");
    const placeDetailsTemplate = document.getElementById(
        "place-details-template"
    );
    const authTemplate = document.getElementById("auth-template");
    const authStatusDiv = document.getElementById("auth-status");
    const citySearchInput = document.getElementById("city-search");
    const searchBtn = document.getElementById("search-btn");

    // Initial data/UI fetches
    checkAuth();
    loadPlaces();

    // --- Search Logic ---
    function searchCity() {
        const query = citySearchInput.value.trim();
        if (!query) return;

        fetch(
            `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(
                query
            )}`
        )
            .then((res) => res.json())
            .then((data) => {
                if (data && data.length > 0) {
                    const { lat, lon } = data[0];
                    map.setView([lat, lon], 13);
                } else {
                    alert("City not found");
                }
            })
            .catch((err) => console.error("Search error:", err));
    }

    searchBtn.addEventListener("click", searchCity);
    citySearchInput.addEventListener("keypress", (e) => {
        if (e.key === "Enter") searchCity();
    });

    // --- Auth Logic ---
    function checkAuth() {
        fetch("api.php?action=check_auth")
            .then((res) => res.json())
            .then((data) => {
                if (data.authenticated) {
                    currentUser = data.user;
                    updateAuthUI();
                } else {
                    currentUser = null;
                    updateAuthUI();
                }
            });
    }

    function updateAuthUI() {
        if (currentUser) {
            authStatusDiv.innerHTML = `
                <span style="font-size: 12px; margin-right: 5px;">Hi, ${currentUser.username}</span>
                <button id="logout-btn" class="btn-small">Logout</button>
            `;
            document
                .getElementById("logout-btn")
                .addEventListener("click", logout);
        } else {
            authStatusDiv.innerHTML = `<button id="login-btn" class="btn-small">Login</button>`;
            document
                .getElementById("login-btn")
                .addEventListener("click", () => showAuthForm("login"));
        }
    }

    function logout() {
        fetch("api.php?action=logout", { method: "POST" })
            .then((res) => res.json())
            .then((data) => {
                if (data.success) {
                    currentUser = null;
                    updateAuthUI();
                    resetSidebar();
                }
            });
    }

    function showAuthForm(mode = "login") {
        const clone = authTemplate.content.cloneNode(true);
        sidebarContent.innerHTML = "";
        sidebarContent.appendChild(clone);

        const form = document.getElementById("auth-form");
        const title = document.getElementById("auth-title");
        const submitBtn = document.getElementById("submit-auth");
        const switchText = document.getElementById("auth-switch-text");
        const switchLink = document.getElementById("auth-switch-link");

        if (mode === "login") {
            title.textContent = "Login";
            submitBtn.textContent = "Login";
            switchText.textContent = "Don't have an account?";
            switchLink.textContent = "Register";
            switchLink.onclick = (e) => {
                e.preventDefault();
                showAuthForm("register");
            };
        } else {
            title.textContent = "Register";
            submitBtn.textContent = "Register";
            switchText.textContent = "Already have an account?";
            switchLink.textContent = "Login";
            switchLink.onclick = (e) => {
                e.preventDefault();
                showAuthForm("login");
            };
        }

        document
            .getElementById("cancel-auth")
            .addEventListener("click", resetSidebar);

        form.addEventListener("submit", (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            const action = mode === "login" ? "login" : "register";

            fetch(`api.php?action=${action}`, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(data),
            })
                .then((res) => res.json())
                .then((result) => {
                    if (result.success) {
                        currentUser = result.user;
                        updateAuthUI();
                        resetSidebar();
                    } else {
                        alert(result.error || "Authentication failed");
                    }
                });
        });
    }

    // --- Map & Places Logic ---
    map.on("click", (e) => {
        if (!currentUser) {
            alert("Please login to add places!");
            showAuthForm("login");
            return;
        }

        const { lat, lng } = e.latlng;

        if (currentTempMarker) {
            map.removeLayer(currentTempMarker);
        }

        currentTempMarker = L.marker([lat, lng], { opacity: 0.7 }).addTo(map);
        showAddForm(lat, lng);
    });

    function loadPlaces() {
        fetch("api.php?action=get_places")
            .then((res) => res.json())
            .then((places) => {
                markers.forEach((m) => map.removeLayer(m));
                markers = [];

                places.forEach((place) => {
                    const marker = L.marker([place.lat, place.lng]).addTo(map);
                    marker.on("click", () => showPlaceDetails(place));
                    markers.push(marker);
                });

                renderPlacesList(places);
            })
            .catch((err) => console.error("Error loading places:", err));
    }

    // Render top-rated places into the sidebar list
    function renderPlacesList(places) {
        const listEl = document.getElementById("places-list");
        if (!listEl) return;

        if (!places || places.length === 0) {
            listEl.innerHTML = `<p style="color:#777;">No places yet. Click on the map to add one.</p>`;
            return;
        }

        const sorted = [...places].sort(
            (a, b) => parseFloat(b.avg_rating) - parseFloat(a.avg_rating)
        );
        const top = sorted.slice(0, 5);

        listEl.innerHTML = top
            .map(
                (place) => `
                <div class="place-item" data-id="${place.id}">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <h4>${place.name}</h4>
                            <span class="badge">${place.category}</span>
                        </div>
                        <div style="text-align:right;">
                            <div style="color:#f39c12;font-weight:bold;">${parseFloat(
                                place.avg_rating
                            ).toFixed(1)} ★</div>
                            <small style="color:#888;">${
                                place.rating_count
                            } ratings</small>
                        </div>
                    </div>
                </div>
            `
            )
            .join("");

        listEl.querySelectorAll(".place-item").forEach((item) => {
            item.addEventListener("click", () => {
                const id = item.getAttribute("data-id");
                const place = places.find((p) => String(p.id) === String(id));
                if (place) {
                    showPlaceDetails(place);
                    map.setView([place.lat, place.lng], 15);
                }
            });
        });
    }

    // Show add-place form for a clicked coordinate
    function showAddForm(lat, lng) {
        const clone = addPlaceTemplate.content.cloneNode(true);
        sidebarContent.innerHTML = "";
        sidebarContent.appendChild(clone);

        document.getElementById("input-lat").value = lat;
        document.getElementById("input-lng").value = lng;

        document.getElementById("cancel-add").addEventListener("click", () => {
            if (currentTempMarker) {
                map.removeLayer(currentTempMarker);
                currentTempMarker = null;
            }
            resetSidebar();
        });

        document
            .getElementById("add-place-form")
            .addEventListener("submit", (e) => {
                e.preventDefault();
                const formData = new FormData(e.target);
                const data = Object.fromEntries(formData.entries());

                fetch("api.php?action=add_place", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(data),
                })
                    .then((res) => res.json())
                    .then((result) => {
                        if (result.success) {
                            if (currentTempMarker) {
                                map.removeLayer(currentTempMarker);
                                currentTempMarker = null;
                            }
                            loadPlaces();
                            resetSidebar();
                        } else {
                            alert(result.error || "Error adding place");
                        }
                    });
            });
    }

    // Display details and rating UI for a place
    function showPlaceDetails(place) {
        const clone = placeDetailsTemplate.content.cloneNode(true);
        sidebarContent.innerHTML = "";
        sidebarContent.appendChild(clone);

        document.getElementById("detail-name").textContent = place.name;
        document.getElementById("detail-category").textContent = place.category;
        document.getElementById("detail-description").textContent =
            place.description;

        const avgRating = parseFloat(place.avg_rating).toFixed(1);
        document.getElementById("detail-rating-val").textContent =
            avgRating > 0 ? avgRating : "No ratings";
        document.getElementById("detail-rating-count").textContent =
            place.rating_count;

        document
            .getElementById("back-to-list")
            .addEventListener("click", resetSidebar);

        const stars = document.querySelectorAll("#star-rating span");
        stars.forEach((star) => {
            star.addEventListener("click", () => {
                if (!currentUser) {
                    alert("Please login to rate!");
                    showAuthForm("login");
                    return;
                }
                const rating = star.dataset.value;
                submitRating(place.id, rating);
            });

            star.addEventListener("mouseover", () => {
                const val = star.dataset.value;
                highlightStars(val);
            });
        });

        document
            .getElementById("star-rating")
            .addEventListener("mouseleave", () => {
                highlightStars(0);
            });
    }

    // Simple hover/highlight helper for star UI
    function highlightStars(rating) {
        const stars = document.querySelectorAll("#star-rating span");
        stars.forEach((star) => {
            if (star.dataset.value <= rating) {
                star.style.color = "#FF9800";
            } else {
                star.style.color = "#ddd";
            }
        });
    }

    // Send rating to backend, then refresh list/details
    function submitRating(placeId, rating) {
        fetch("api.php?action=rate_place", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ place_id: placeId, rating: rating }),
        })
            .then((res) => res.json())
            .then((result) => {
                if (result.success) {
                    alert("Thanks for rating!");
                    loadPlaces();
                    resetSidebar();
                } else {
                    alert(result.error || "Error rating place");
                }
            });
    }

    // Restore default sidebar welcome card
    function resetSidebar() {
        sidebarContent.innerHTML = `
            <div class="intro-card">
                <h3>Welcome!</h3>
                <p>Click anywhere on the map to add a new favorite place.</p>
                <p>Click on a marker to view details and rate it.</p>
            </div>
        `;
    }
});
