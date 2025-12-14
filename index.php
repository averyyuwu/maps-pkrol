<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mapy - Favorite Places</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div id="map-container">
            <div id="search-container">
                <input type="text" id="city-search" placeholder="Search for a city...">
                <button id="search-btn">Search</button>
            </div>
            <div id="map"></div>
        </div>
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="header-top">
                    <h1>Mapy</h1>
                    <div id="auth-status">
                        <button id="login-btn" class="btn-small">Login</button>
                    </div>
                </div>
                <p>Discover & Share Favorite Places</p>
            </div>
            <div id="sidebar-content">
                <div class="intro-card">
                    <h3>Welcome!</h3>
                    <p>Click anywhere on the map to add a new favorite place.</p>
                    <p>Click on a marker to view details and rate it.</p>
                </div>
                <div id="places-list" class="places-list"></div>
            </div>
        </div>
    </div>

    <template id="auth-template">
        <div class="form-container">
            <h3 id="auth-title">Login</h3>
            <form id="auth-form">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancel-auth">Cancel</button>
                    <button type="submit" class="btn-primary" id="submit-auth">Login</button>
                </div>
                <p class="auth-switch">
                    <span id="auth-switch-text">Don't have an account?</span>
                    <a href="#" id="auth-switch-link">Register</a>
                </p>
            </form>
        </div>
    </template>

    <template id="add-place-template">
        <div class="form-container">
            <h3>Add New Place</h3>
            <form id="add-place-form">
                <input type="hidden" name="lat" id="input-lat">
                <input type="hidden" name="lng" id="input-lng">

                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="name" required placeholder="e.g. Best Coffee Shop">
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <select name="category" required>
                        <option value="Food">Food</option>
                        <option value="Park">Park</option>
                        <option value="Entertainment">Entertainment</option>
                        <option value="Shopping">Shopping</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" placeholder="Why do you like this place?"></textarea>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancel-add">Cancel</button>
                    <button type="submit" class="btn-primary">Save Place</button>
                </div>
            </form>
        </div>
    </template>

    <template id="place-details-template">
        <div class="place-details">
            <button class="back-btn" id="back-to-list">← Back</button>
            <h2 id="detail-name"></h2>
            <span class="badge" id="detail-category"></span>
            <div class="rating-display">
                <span id="detail-rating-val"></span> ★ (<span id="detail-rating-count"></span> ratings)
            </div>
            <p id="detail-description"></p>

            <div class="rate-section">
                <h4>Rate this place</h4>
                <div class="stars" id="star-rating">
                    <span data-value="1">★</span>
                    <span data-value="2">★</span>
                    <span data-value="3">★</span>
                    <span data-value="4">★</span>
                    <span data-value="5">★</span>
                </div>
            </div>
        </div>
    </template>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="script.js"></script>
</body>
</html>
